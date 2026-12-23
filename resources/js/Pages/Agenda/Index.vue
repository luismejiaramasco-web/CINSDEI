<script setup>
import { ref, onMounted, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import FullCalendar from '@fullcalendar/vue3';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';
import esLocale from '@fullcalendar/core/locales/es';
import axios from 'axios';

const props = defineProps({
    clients: Array,
    users: Array,
});

const activeTypes = ref({
    appointment: true,
    corte: true,
    pago: true,
    credito_automotriz: true,
});

const toggleEventType = (typeKey) => {
    activeTypes.value[typeKey] = !activeTypes.value[typeKey];
    refreshCalendar();
};

const shortPersonName = (fullName) => {
    const parts = String(fullName || '').trim().split(/\s+/).filter(Boolean);
    if (parts.length <= 2) return parts.join(' ');
    return `${parts[0]} ${parts[parts.length - 2]}`;
};

const calendarOptions = ref({
    plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
    initialView: 'dayGridMonth',
    headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: 'dayGridMonth,dayGridWeek,timeGridDay'
    },
    views: {
        dayGridMonth: {
            dayMaxEvents: 4,
            moreLinkText: (n) => `+${n} más`,
        },
        dayGridWeek: {
            dayMaxEvents: false,
            buttonText: 'Semana',
        },
        timeGridDay: {
            slotMinTime: '07:00:00',
            slotMaxTime: '21:00:00',
            allDaySlot: true,
        },
    },
    height: 'auto',
    editable: true,
    selectable: true,
    selectMirror: true,
    dayMaxEvents: 4,
    eventDisplay: 'block',
    eventOrder: 'type,title',
    events: fetchEvents,
    select: handleDateSelect,
    eventClick: handleEventClick,
    eventDrop: handleEventDrop,
    locale: esLocale,
});

const fullCalendarRef = ref(null);
const isModalOpen = ref(false);
const isEditing = ref(false);
const selectedEventId = ref(null);

const isRouteModalOpen = ref(false);
const routeStops = ref([]);
const mapsUrl = ref('');
const isLoadingRoute = ref(false);

const selectedAutoCreditEvent = ref(null);
const selectedBankEvent = ref(null);
const copiedField = ref('');

const copyBankText = async (value, key) => {
    if (!value) return;
    try {
        await navigator.clipboard.writeText(String(value));
        copiedField.value = key;
        setTimeout(() => { if (copiedField.value === key) copiedField.value = ''; }, 1600);
    } catch {
        // Silencioso
    }
};

const formatMoney = (val) => Number(val || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const form = useForm({
    title: '',
    description: '',
    start_time: '',
    end_time: '',
    client_id: '',
    assigned_user_id: '',
});

async function fetchEvents(info, successCallback, failureCallback) {
    try {
        const response = await axios.get('/agenda/events', {
            params: {
                start: info.startStr,
                end: info.endStr
            }
        });
        const events = response.data
            .filter(event => activeTypes.value[event.type || 'appointment'] !== false)
            .map(event => {
                const type = event.type || 'appointment';
                const isAllDay = type !== 'appointment';
                const bd = event.bank_details || null;
                const cd = event.credit_details || null;
                let displayTitle = event.title;
                if ((type === 'corte' || type === 'pago') && bd) {
                    const tag = type === 'pago' ? 'Pago' : 'Corte';
                    displayTitle = `${tag} · ${bd.banco || 'TDC'} · ${shortPersonName(bd.afiliado)}`;
                } else if (type === 'credito_automotriz' && cd && cd.afiliado) {
                    displayTitle = `Auto · ${shortPersonName(cd.afiliado)}`;
                }

                const textColors = {
                    corte: '#92400E',
                    pago: '#991B1B',
                    credito_automotriz: '#5B21B6',
                    appointment: '#1D4ED8',
                };

                return {
                    id: event.id,
                    title: displayTitle,
                    allDay: isAllDay,
                    start: isAllDay ? String(event.start_time).slice(0, 10) : event.start_time,
                    end: isAllDay ? undefined : event.end_time,
                    editable: type === 'appointment',
                    classNames: ['fc-cinsdei-event', `fc-cinsdei-${type}`],
                    extendedProps: {
                        full_title: event.title,
                        description: event.description,
                        client_id: event.client_id,
                        assigned_user_id: event.assigned_user_id,
                        client_name: event.client ? event.client.razon_social : null,
                        assigned_name: event.assigned_user ? event.assigned_user.name : null,
                        type,
                        credit_details: cd,
                        bank_details: bd,
                    },
                    textColor: textColors[type] || '#1D4ED8',
                };
            });
        successCallback(events);
    } catch (error) {
        console.error('Error fetching events:', error);
        failureCallback(error);
    }
}

function handleDateSelect(selectInfo) {
    let start = selectInfo.start;
    let end = selectInfo.end;
    
    if (selectInfo.allDay) {
        start.setHours(9, 0, 0);
        end = new Date(start.getTime() + 60 * 60 * 1000);
    }

    form.reset();
    form.start_time = toLocalISOString(start).slice(0, 16);
    form.end_time = toLocalISOString(end).slice(0, 16);
    
    isEditing.value = false;
    isModalOpen.value = true;
    
    selectInfo.view.calendar.unselect();
}

function openNewEventModal() {
    const start = new Date();
    start.setMinutes(0, 0, 0);
    const end = new Date(start.getTime() + 60 * 60 * 1000);
    
    form.reset();
    form.start_time = toLocalISOString(start).slice(0, 16);
    form.end_time = toLocalISOString(end).slice(0, 16);
    
    isEditing.value = false;
    isModalOpen.value = true;
}

function handleEventClick(clickInfo) {
    const event = clickInfo.event;
    if (event.extendedProps.type === 'credito_automotriz') {
        selectedAutoCreditEvent.value = {
            title: event.title,
            date: event.start ? toLocalISOString(event.start).slice(0, 10) : '',
            client_id: event.extendedProps.client_id,
            ...(event.extendedProps.credit_details || {}),
        };
        return;
    }
    if (event.extendedProps.type === 'corte' || event.extendedProps.type === 'pago') {
        selectedBankEvent.value = {
            type: event.extendedProps.type,
            title: event.title,
            description: event.extendedProps.description || '',
            date: event.start ? toLocalISOString(event.start).slice(0, 10) : '',
            client_id: event.extendedProps.client_id,
            afiliado: event.extendedProps.client_name || '',
            ...(event.extendedProps.bank_details || {}),
        };
        return;
    }

    selectedEventId.value = event.id;
    
    form.title = event.title;
    form.description = event.extendedProps.description || '';
    form.start_time = toLocalISOString(event.start).slice(0, 16);
    form.end_time = event.end ? toLocalISOString(event.end).slice(0, 16) : form.start_time;
    form.client_id = event.extendedProps.client_id || '';
    form.assigned_user_id = event.extendedProps.assigned_user_id || '';
    
    isEditing.value = true;
    isModalOpen.value = true;
}

function handleEventDrop(dropInfo) {
    const event = dropInfo.event;
    if (event.extendedProps.type === 'corte' || event.extendedProps.type === 'pago' || event.extendedProps.type === 'credito_automotriz') {
        dropInfo.revert();
        return;
    }
    router.put(`/agenda/${event.id}`, {
        title: event.title,
        start_time: toLocalISOString(event.start).replace('T', ' ').slice(0, 19),
        end_time: event.end ? toLocalISOString(event.end).replace('T', ' ').slice(0, 19) : toLocalISOString(event.start).replace('T', ' ').slice(0, 19),
    }, {
        preserveScroll: true,
        onSuccess: () => {
            const calendarApi = dropInfo.view.calendar;
            calendarApi.refetchEvents();
        }
    });
}

function toLocalISOString(date) {
    const tzoffset = (new Date()).getTimezoneOffset() * 60000;
    return (new Date(date - tzoffset)).toISOString().slice(0, -1);
}

function submit() {
    form.transform((data) => ({
        ...data,
        client_id: data.client_id ? Number(data.client_id) : null,
        assigned_user_id: data.assigned_user_id ? Number(data.assigned_user_id) : null,
        start_time: data.start_time ? data.start_time.replace('T', ' ') + (data.start_time.length === 16 ? ':00' : '') : '',
        end_time: data.end_time ? data.end_time.replace('T', ' ') + (data.end_time.length === 16 ? ':00' : '') : '',
    }));

    if (isEditing.value) {
        form.put(`/agenda/${selectedEventId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                refreshCalendar();
            }
        });
    } else {
        form.post('/agenda', {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                refreshCalendar();
            }
        });
    }
}

function deleteEvent() {
    if (confirm('¿Estás seguro de que deseas eliminar esta cita?')) {
        router.delete(`/agenda/${selectedEventId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                refreshCalendar();
            }
        });
    }
}

function closeModal() {
    isModalOpen.value = false;
    form.reset();
}

function refreshCalendar() {
    if (fullCalendarRef.value) {
        const calendarApi = fullCalendarRef.value.getApi();
        if (calendarApi) {
            calendarApi.refetchEvents();
            return;
        }
    }
    router.reload({ only: ['events'] });
}

async function generateRoute() {
    try {
        isLoadingRoute.value = true;
        let dateStr = new Date().toISOString().slice(0, 10);
        const response = await axios.get('/agenda/route', { params: { date: dateStr } });
        const stops = response.data;
        
        routeStops.value = stops;
        
        if (stops.length > 0) {
            let url = 'https://www.google.com/maps/dir/?api=1';
            if (stops.length === 1) {
                url += `&destination=${encodeURIComponent(stops[0].address)}`;
            } else {
                const destination = stops[stops.length - 1].address;
                url += `&destination=${encodeURIComponent(destination)}`;
                
                const waypoints = stops.slice(0, stops.length - 1).map(s => encodeURIComponent(s.address)).join('|');
                url += `&waypoints=${waypoints}`;
            }
            mapsUrl.value = url;
        } else {
            mapsUrl.value = '';
        }
        
        isRouteModalOpen.value = true;
    } catch (e) {
        console.error('Error fetching route:', e);
        alert('Hubo un error al generar la ruta.');
    } finally {
        isLoadingRoute.value = false;
    }
}

function closeRouteModal() {
    isRouteModalOpen.value = false;
}
</script>

<template>
    <Head title="Agenda y Calendario" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header TailAdmin -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Agenda y Calendario</h1>
                    <p class="text-sm text-gray-500 mt-1">Organiza tus citas, visitas y genera el itinerario del día.</p>
                </div>
                <div class="grid grid-cols-2 gap-2 w-full sm:w-auto sm:flex sm:items-center">
                    <button @click="generateRoute" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#12B76A] px-3 sm:px-4 py-2.5 text-xs sm:text-sm font-medium text-white shadow-theme-xs hover:bg-[#0e9a59] transition-colors w-full sm:w-auto">
                        <svg v-if="isLoadingRoute" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <svg v-else class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        Ruta del Día
                    </button>
                    <AppButton @click="openNewEventModal" variant="primary" class="w-full sm:w-auto justify-center text-xs sm:text-sm">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Nueva Cita
                    </AppButton>
                </div>
            </div>

            <!-- Calendar Card TailAdmin -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs space-y-4">
                <!-- Leyenda interactiva (clic para filtrar por tipo) -->
                <div class="flex flex-wrap items-center gap-2 text-xs pb-3 border-b border-gray-100">
                    <span class="font-semibold text-gray-500 mr-1">Mostrar:</span>
                    <button
                        v-for="item in [
                            { key: 'appointment', label: 'Citas y Visitas', dot: 'bg-[#465FFF]', activeCls: 'bg-[#ECF3FF] border-[#465FFF]/30 text-[#465FFF]' },
                            { key: 'corte', label: 'Cortes TDC', dot: 'bg-[#F59E0B]', activeCls: 'bg-amber-50 border-amber-300 text-amber-800' },
                            { key: 'pago', label: 'Pagos TDC', dot: 'bg-[#EF4444]', activeCls: 'bg-rose-50 border-rose-300 text-rose-700' },
                            { key: 'credito_automotriz', label: 'Créditos Automotrices', dot: 'bg-[#7C3AED]', activeCls: 'bg-violet-50 border-violet-300 text-violet-700' },
                        ]"
                        :key="item.key"
                        type="button"
                        @click="toggleEventType(item.key)"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border font-medium transition-all"
                        :class="activeTypes[item.key] ? item.activeCls : 'bg-white border-gray-200 text-gray-400 line-through opacity-70 hover:opacity-100'"
                    >
                        <span class="size-2.5 rounded-full" :class="item.dot"></span>
                        <span>{{ item.label }}</span>
                    </button>
                </div>

                <FullCalendar ref="fullCalendarRef" :options="calendarOptions" />
            </div>
        </div>

        <!-- Modal Detalle Fecha de Corte / Pago TDC o Crédito -->
        <div v-if="selectedBankEvent" class="fixed z-50 inset-0 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" aria-hidden="true" @click="selectedBankEvent = null"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div
                    class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-theme-lg border transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full"
                    :class="selectedBankEvent.type === 'pago' ? 'border-rose-200' : 'border-amber-200'"
                >
                    <div
                        class="h-1.5 w-full"
                        :class="selectedBankEvent.type === 'pago' ? 'bg-rose-500' : 'bg-amber-500'"
                    ></div>
                    <div class="p-6 space-y-4">
                        <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-3.5">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                                        :class="selectedBankEvent.type === 'pago' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800'"
                                    >
                                        {{ selectedBankEvent.type === 'pago' ? 'Fecha Límite de Pago' : 'Fecha de Corte' }}
                                    </span>
                                    <span v-if="selectedBankEvent.categoria" class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[10px] font-semibold uppercase">
                                        {{ selectedBankEvent.categoria }}
                                    </span>
                                </div>
                                <h3 class="text-lg font-bold text-gray-900 mt-1.5">
                                    {{ selectedBankEvent.banco || 'Tarjeta / Crédito' }}
                                    <span v-if="selectedBankEvent.producto" class="text-sm font-medium text-gray-500">· {{ selectedBankEvent.producto }}</span>
                                </h3>
                                <p class="text-xs text-gray-600 mt-0.5">
                                    <span v-if="selectedBankEvent.clave" class="font-mono font-bold text-[#465FFF]">{{ selectedBankEvent.clave }}</span>
                                    <span v-if="selectedBankEvent.clave"> — </span>
                                    <span class="font-semibold">{{ selectedBankEvent.afiliado }}</span>
                                </p>
                            </div>
                            <button type="button" @click="selectedBankEvent = null" class="text-gray-400 hover:text-gray-700 text-xl font-bold leading-none">&times;</button>
                        </div>

                        <!-- Fechas clave -->
                        <div class="grid grid-cols-3 gap-2.5 text-xs">
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                <span class="text-[11px] text-gray-400 block">Evento</span>
                                <span class="font-mono font-bold text-gray-900 mt-0.5 block">{{ selectedBankEvent.date }}</span>
                            </div>
                            <div class="rounded-xl border border-amber-200/70 bg-amber-50/50 p-3">
                                <span class="text-[11px] text-amber-700 block">Día de Corte</span>
                                <span class="font-bold text-amber-900 mt-0.5 block">
                                    {{ selectedBankEvent.fecha_corte_exacta || (selectedBankEvent.fecha_corte ? `Día ${selectedBankEvent.fecha_corte}` : '—') }}
                                </span>
                            </div>
                            <div class="rounded-xl border border-rose-200/70 bg-rose-50/50 p-3">
                                <span class="text-[11px] text-rose-700 block">Día de Pago</span>
                                <span class="font-bold text-rose-900 mt-0.5 block">
                                    {{ selectedBankEvent.fecha_pago_exacta || (selectedBankEvent.fecha_pago ? `Día ${selectedBankEvent.fecha_pago}` : '—') }}
                                </span>
                            </div>
                        </div>

                        <!-- Montos -->
                        <div
                            v-if="selectedBankEvent.adeudo_pago != null || selectedBankEvent.pago_minimo != null || selectedBankEvent.limite != null || selectedBankEvent.disponible != null || selectedBankEvent.saldo != null"
                            class="grid grid-cols-2 gap-3 text-xs bg-gray-50 p-3.5 rounded-xl border border-gray-100"
                        >
                            <div v-if="selectedBankEvent.adeudo_pago != null && selectedBankEvent.adeudo_pago !== ''">
                                <span class="text-gray-400 block">Adeudo / Pago</span>
                                <span class="font-mono font-bold text-rose-600 text-sm">${{ formatMoney(selectedBankEvent.adeudo_pago) }}</span>
                            </div>
                            <div v-if="selectedBankEvent.pago_minimo != null && selectedBankEvent.pago_minimo !== ''">
                                <span class="text-gray-400 block">Pago Mínimo</span>
                                <span class="font-mono font-semibold text-gray-800 text-sm">${{ formatMoney(selectedBankEvent.pago_minimo) }}</span>
                            </div>
                            <div v-if="selectedBankEvent.limite != null && selectedBankEvent.limite !== ''">
                                <span class="text-gray-400 block">Límite de Crédito</span>
                                <span class="font-mono font-semibold text-gray-800">${{ formatMoney(selectedBankEvent.limite) }}</span>
                            </div>
                            <div v-if="selectedBankEvent.disponible != null && selectedBankEvent.disponible !== ''">
                                <span class="text-gray-400 block">Disponible</span>
                                <span class="font-mono font-semibold text-emerald-700">${{ formatMoney(selectedBankEvent.disponible) }}</span>
                            </div>
                            <div v-if="selectedBankEvent.saldo != null && selectedBankEvent.saldo !== ''">
                                <span class="text-gray-400 block">Saldo Cuenta</span>
                                <span class="font-mono font-semibold text-emerald-700">${{ formatMoney(selectedBankEvent.saldo) }}</span>
                            </div>
                        </div>

                        <!-- Datos de pago (CLABE / Cuenta / Terminación) -->
                        <div
                            v-if="selectedBankEvent.cuenta_clabe || selectedBankEvent.numero_cuenta || selectedBankEvent.tarjeta_last4"
                            class="space-y-2 text-xs rounded-xl border border-gray-200 bg-white p-3.5"
                        >
                            <div v-if="selectedBankEvent.cuenta_clabe" class="flex items-center justify-between gap-2">
                                <span class="text-gray-400">CLABE</span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-semibold text-gray-800">{{ selectedBankEvent.cuenta_clabe }}</span>
                                    <button type="button" @click="copyBankText(selectedBankEvent.cuenta_clabe, 'clabe')" class="text-[11px] font-semibold text-[#465FFF] hover:underline">
                                        {{ copiedField === 'clabe' ? 'Copiada' : 'Copiar' }}
                                    </button>
                                </div>
                            </div>
                            <div v-if="selectedBankEvent.numero_cuenta && selectedBankEvent.numero_cuenta !== selectedBankEvent.cuenta_clabe" class="flex items-center justify-between gap-2">
                                <span class="text-gray-400">Cuenta</span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-semibold text-gray-800">{{ selectedBankEvent.numero_cuenta }}</span>
                                    <button type="button" @click="copyBankText(selectedBankEvent.numero_cuenta, 'cta')" class="text-[11px] font-semibold text-[#465FFF] hover:underline">
                                        {{ copiedField === 'cta' ? 'Copiada' : 'Copiar' }}
                                    </button>
                                </div>
                            </div>
                            <div v-if="selectedBankEvent.tarjeta_last4" class="flex items-center justify-between gap-2">
                                <span class="text-gray-400">Tarjeta</span>
                                <span class="font-mono font-semibold text-gray-800">•••• {{ selectedBankEvent.tarjeta_last4 }}</span>
                            </div>
                        </div>

                        <p v-if="selectedBankEvent.observaciones" class="text-xs text-gray-600 bg-gray-50 rounded-lg px-3 py-2 border border-gray-100">
                            {{ selectedBankEvent.observaciones }}
                        </p>

                        <div class="flex justify-end pt-2 border-t border-gray-100">
                            <button
                                type="button"
                                @click="selectedBankEvent = null"
                                class="px-4 py-2 rounded-lg bg-[#465FFF] text-xs font-semibold text-white hover:bg-[#3641F5]"
                            >
                                Cerrar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Detalle Pago Crédito Automotriz -->
        <div v-if="selectedAutoCreditEvent" class="fixed z-50 inset-0 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" aria-hidden="true" @click="selectedAutoCreditEvent = null"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-theme-lg border border-violet-200 transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="p-6 space-y-4">
                        <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-3">
                            <div>
                                <span class="inline-block px-2 py-0.5 rounded-full bg-violet-100 text-violet-800 text-[11px] font-bold">
                                    Crédito Automotriz · {{ selectedAutoCreditEvent.concepto }}
                                </span>
                                <h3 class="text-lg font-bold text-gray-900 mt-1">
                                    {{ selectedAutoCreditEvent.secuencia ? `${selectedAutoCreditEvent.secuencia} - ` : '' }}{{ selectedAutoCreditEvent.afiliado }}
                                </h3>
                            </div>
                            <button type="button" @click="selectedAutoCreditEvent = null" class="text-gray-400 hover:text-gray-700 text-xl font-bold">&times;</button>
                        </div>

                        <div class="grid grid-cols-2 gap-3 text-xs bg-gray-50 p-3.5 rounded-xl border border-gray-100">
                            <div>
                                <span class="text-gray-400 block">Fecha de Pago</span>
                                <span class="font-bold text-gray-800">{{ selectedAutoCreditEvent.date }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block">Importe</span>
                                <span class="font-bold text-violet-700 text-sm">
                                    {{ selectedAutoCreditEvent.importe != null ? '$' + Number(selectedAutoCreditEvent.importe).toLocaleString('es-MX', { minimumFractionDigits: 2 }) : '-' }}
                                </span>
                            </div>
                            <div class="col-span-2">
                                <span class="text-gray-400 block">Vehículo</span>
                                <span class="font-semibold text-gray-800">{{ selectedAutoCreditEvent.vehiculo }}</span>
                                <span v-if="selectedAutoCreditEvent.serie" class="block font-mono text-[11px] text-gray-500">Serie: {{ selectedAutoCreditEvent.serie }}</span>
                            </div>
                            <div class="col-span-2">
                                <span class="text-gray-400 block">Acreedor</span>
                                <span class="font-semibold text-gray-800">{{ selectedAutoCreditEvent.acreedor }}</span>
                            </div>
                        </div>

                        <div v-if="(selectedAutoCreditEvent.instituciones_pago || []).length" class="space-y-1.5 text-xs">
                            <p class="font-semibold text-gray-700">Instituciones y Referencias de Pago:</p>
                            <p
                                v-for="(inst, idx) in selectedAutoCreditEvent.instituciones_pago"
                                :key="idx"
                                class="bg-violet-50/70 border border-violet-200 rounded-lg px-3 py-2 text-gray-800"
                            >
                                {{ inst }}
                            </p>
                        </div>

                        <div class="flex justify-end pt-3 border-t border-gray-100">
                            <button
                                type="button"
                                @click="selectedAutoCreditEvent = null"
                                class="px-4 py-2 rounded-lg bg-[#465FFF] text-xs font-semibold text-white hover:bg-[#3641F5]"
                            >
                                Cerrar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal for Create/Edit/View Event -->
        <div v-if="isModalOpen" class="fixed z-50 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" aria-hidden="true" @click="closeModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-theme-lg border border-gray-200 transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <form @submit.prevent="submit">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-800" id="modal-title">
                                {{ isEditing ? 'Ver / Editar Cita' : 'Nueva Cita' }}
                            </h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Título</label>
                                    <input type="text" v-model="form.title" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Descripción (Opcional)</label>
                                    <textarea v-model="form.description" rows="3" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10"></textarea>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Inicio</label>
                                        <input type="datetime-local" v-model="form.start_time" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" required>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Fin</label>
                                        <input type="datetime-local" v-model="form.end_time" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" required>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Afiliado Asociado (Opcional)</label>
                                    <select v-model="form.client_id" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10">
                                        <option value="">Ninguno</option>
                                        <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Asignar a otro usuario (Opcional)</label>
                                    <select v-model="form.assigned_user_id" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10">
                                        <option value="">Solo yo</option>
                                        <option v-for="user in users" :key="user.id" :value="user.id">{{ user.name }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50/75 border-t border-gray-100 px-6 py-4 flex flex-col sm:flex-row-reverse gap-3">
                            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5]" :disabled="form.processing">
                                Guardar Cita
                            </button>
                            <button v-if="isEditing" type="button" @click="deleteEvent" class="inline-flex items-center justify-center rounded-lg bg-[#F04438] px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-red-700">
                                Eliminar
                            </button>
                            <button type="button" @click="closeModal" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                                Cancelar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Route Modal -->
        <div v-if="isRouteModalOpen" class="fixed z-50 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" aria-hidden="true" @click="closeRouteModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-theme-lg border border-gray-200 transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="p-6">
                        <div class="flex items-start gap-4">
                            <div class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-[#ECF3FF] text-[#465FFF]">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-800" id="modal-title">
                                    Itinerario de Hoy
                                </h3>
                                <div class="mt-4">
                                    <div v-if="routeStops.length === 0" class="text-sm text-gray-500">
                                        No hay citas con dirección asignada para el día de hoy.
                                    </div>
                                    <ul v-else class="divide-y divide-gray-100">
                                        <li v-for="(stop, index) in routeStops" :key="stop.id" class="py-3 flex">
                                            <div>
                                                <p class="text-sm font-semibold text-gray-800">{{ index + 1 }}. {{ stop.time }} - {{ stop.client_name }}</p>
                                                <p class="text-xs text-gray-500">{{ stop.address }}</p>
                                                <p class="text-xs text-[#465FFF] font-medium mt-0.5">{{ stop.title }}</p>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50/75 border-t border-gray-100 px-6 py-4 flex flex-col sm:flex-row-reverse gap-3">
                        <a v-if="mapsUrl" :href="mapsUrl" target="_blank" class="inline-flex items-center justify-center rounded-lg bg-[#12B76A] px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#0e9a59]">
                            Abrir en Google Maps
                        </a>
                        <button type="button" @click="closeRouteModal" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                            Cerrar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style>
/* TailAdmin FullCalendar Overrides */
.fc .fc-toolbar {
    margin-bottom: 1.5rem !important;
}
.fc .fc-toolbar-title {
    font-size: 1.25rem !important;
    font-weight: 700 !important;
    color: #1F2A37 !important;
}
.fc .fc-button {
    background-color: #FFFFFF !important;
    border: 1px solid #E5E7EB !important;
    color: #374151 !important;
    border-radius: 0.5rem !important;
    font-weight: 500 !important;
    font-size: 0.8125rem !important;
    padding: 0.5rem 0.875rem !important;
    box-shadow: 0 1px 2px 0 rgba(16, 24, 40, 0.05) !important;
    text-transform: capitalize !important;
    transition: all 0.15s ease-in-out !important;
}
.fc .fc-button:hover:not(:disabled) {
    background-color: #F9FAFB !important;
    border-color: #D1D5DB !important;
    color: #111827 !important;
}
.fc .fc-button-primary:not(:disabled):active,
.fc .fc-button-primary:not(:disabled).fc-button-active {
    background-color: #465FFF !important;
    border-color: #465FFF !important;
    color: #FFFFFF !important;
    box-shadow: 0 1px 2px 0 rgba(70, 95, 255, 0.2) !important;
}
.fc-theme-standard th {
    background-color: #F9FAFB !important;
    border-color: #F2F4F7 !important;
    padding: 0.75rem 0.5rem !important;
    font-weight: 500 !important;
    font-size: 0.75rem !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    color: #667085 !important;
}
.fc-theme-standard td, .fc-theme-standard .fc-scrollgrid {
    border-color: #F2F4F7 !important;
}
.fc .fc-daygrid-day-number {
    font-size: 0.8125rem !important;
    font-weight: 500 !important;
    color: #344054 !important;
    padding: 0.5rem !important;
}
.fc .fc-day-today {
    background-color: rgba(70, 95, 255, 0.04) !important;
}
.fc .fc-day-today .fc-daygrid-day-number {
    color: #465FFF !important;
    font-weight: 700 !important;
}
.fc-event {
    cursor: pointer;
    border-radius: 0.45rem !important;
    padding: 3px 7px !important;
    font-size: 0.72rem !important;
    font-weight: 600 !important;
    line-height: 1.25 !important;
    box-shadow: 0 1px 2px 0 rgba(16, 24, 40, 0.06) !important;
    transition: transform 0.1s ease, filter 0.15s ease !important;
}
.fc .fc-daygrid-event-harness {
    margin-bottom: 4px !important;
}
.fc .fc-dayGridWeek-view .fc-daygrid-event {
    white-space: normal !important;
    padding: 5px 8px !important;
}
.fc .fc-dayGridWeek-view .fc-daygrid-day-frame {
    min-height: 220px !important;
    padding: 4px !important;
}
.fc .fc-dayGridWeek-view .fc-event-title {
    white-space: normal !important;
    word-break: break-word !important;
}
.fc-cinsdei-event .fc-event-main,
.fc-cinsdei-event .fc-event-title,
.fc-cinsdei-event .fc-event-time {
    color: inherit !important;
}
.fc-cinsdei-corte {
    background-color: #FFFBEB !important;
    border: 1px solid #FCD34D !important;
    border-left: 3px solid #F59E0B !important;
    color: #92400E !important;
}
.fc-cinsdei-pago {
    background-color: #FEF2F2 !important;
    border: 1px solid #FECACA !important;
    border-left: 3px solid #EF4444 !important;
    color: #991B1B !important;
}
.fc-cinsdei-credito_automotriz {
    background-color: #F5F3FF !important;
    border: 1px solid #DDD6FE !important;
    border-left: 3px solid #7C3AED !important;
    color: #5B21B6 !important;
}
.fc-cinsdei-appointment {
    background-color: #ECF3FF !important;
    border: 1px solid #C7D7FE !important;
    border-left: 3px solid #465FFF !important;
    color: #1D4ED8 !important;
}
.fc-event:hover {
    transform: translateY(-1px);
    filter: brightness(0.97);
}

@media (max-width: 640px) {
    .fc .fc-toolbar {
        flex-direction: column !important;
        gap: 0.75rem !important;
        align-items: stretch !important;
    }
    .fc .fc-toolbar-title {
        font-size: 1.1rem !important;
        text-align: center !important;
    }
    .fc .fc-toolbar-chunk {
        display: flex !important;
        justify-content: center !important;
        flex-wrap: wrap !important;
        gap: 0.25rem !important;
    }
    .fc .fc-button-group {
        display: inline-flex !important;
        flex-wrap: nowrap !important;
    }
    .fc .fc-button {
        padding: 0.375rem 0.625rem !important;
        font-size: 0.75rem !important;
    }
}
</style>
