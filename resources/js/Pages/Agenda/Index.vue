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

const searchQuery = ref('');
const sideTab = ref('upcoming'); // 'today' | 'upcoming' | 'period'
const rawEvents = ref([]);
const visibleRange = ref({ start: '', end: '' });
let cachedRangeKey = '';

const toggleEventType = (typeKey) => {
    activeTypes.value[typeKey] = !activeTypes.value[typeKey];
    refreshCalendar(false);
};

const shortPersonName = (fullName) => {
    const parts = String(fullName || '').trim().split(/\s+/).filter(Boolean);
    if (parts.length <= 2) return parts.join(' ');
    return `${parts[0]} ${parts[parts.length - 2]}`;
};

const formatCompactMoney = (val) => {
    const n = Number(val || 0);
    if (!n || Number.isNaN(n)) return '';
    if (n >= 10000) return `$${(n / 1000).toFixed(1).replace(/\.0$/, '')}k`;
    return `$${Math.round(n).toLocaleString('es-MX')}`;
};

const toDateKey = (dateLike) => {
    if (!dateLike) return '';
    if (typeof dateLike === 'string') return dateLike.slice(0, 10);
    return toLocalISOString(dateLike).slice(0, 10);
};

const todayKey = () => toLocalISOString(new Date()).slice(0, 10);

const addDaysKey = (days) => {
    const d = new Date();
    d.setDate(d.getDate() + days);
    return toLocalISOString(d).slice(0, 10);
};

const formatDateHeading = (isoDate) => {
    if (!isoDate) return '';
    const t = todayKey();
    const tomorrow = addDaysKey(1);
    const [y, m, d] = isoDate.split('-').map(Number);
    const dt = new Date(y, m - 1, d);
    const label = dt.toLocaleDateString('es-MX', { weekday: 'short', day: 'numeric', month: 'short' });
    if (isoDate === t) return `Hoy · ${label}`;
    if (isoDate === tomorrow) return `Mañana · ${label}`;
    return label.charAt(0).toUpperCase() + label.slice(1);
};

const matchesSearch = (event, q) => {
    if (!q) return true;
    const bd = event.bank_details || {};
    const cd = event.credit_details || {};
    const haystack = [
        event.title,
        event.description,
        event.client?.razon_social,
        bd.afiliado,
        bd.clave,
        bd.banco,
        bd.producto,
        cd.afiliado,
        cd.vehiculo,
        cd.acreedor,
        cd.concepto,
    ].filter(Boolean).join(' ').toLowerCase();
    return haystack.includes(q);
};

const getEventAmount = (event) => {
    const type = event.type || 'appointment';
    if (type === 'pago' || type === 'corte') {
        const val = Number(event.bank_details?.adeudo_pago || 0);
        return Number.isFinite(val) && val > 0 ? val : 0;
    }
    if (type === 'credito_automotriz') {
        const val = Number(event.credit_details?.importe || 0);
        return Number.isFinite(val) && val > 0 ? val : 0;
    }
    return 0;
};

const eventsInVisibleRange = computed(() => {
    const { start, end } = visibleRange.value;
    const q = searchQuery.value.trim().toLowerCase();
    return rawEvents.value.filter((ev) => {
        const d = toDateKey(ev.start_time);
        if (start && d < start) return false;
        if (end && d >= end) return false;
        return matchesSearch(ev, q);
    });
});

const periodStats = computed(() => {
    const stats = {
        pago: { count: 0, amount: 0 },
        corte: { count: 0, amount: 0 },
        credito_automotriz: { count: 0, amount: 0 },
        appointment: { count: 0, amount: 0 },
    };
    for (const ev of eventsInVisibleRange.value) {
        const type = ev.type || 'appointment';
        if (!stats[type]) continue;
        stats[type].count += 1;
        stats[type].amount += getEventAmount(ev);
    }
    return stats;
});

const sideAgendaGroups = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    const today = todayKey();
    const limit7 = addDaysKey(7);
    const { start, end } = visibleRange.value;

    const filtered = rawEvents.value.filter((ev) => {
        const type = ev.type || 'appointment';
        if (activeTypes.value[type] === false) return false;
        if (!matchesSearch(ev, q)) return false;
        const d = toDateKey(ev.start_time);
        if (sideTab.value === 'today') return d === today;
        if (sideTab.value === 'upcoming') return d >= today && d <= limit7;
        if (start && d < start) return false;
        if (end && d >= end) return false;
        return true;
    });

    const priority = { pago: 1, credito_automotriz: 2, corte: 3, appointment: 4 };
    filtered.sort((a, b) => {
        const da = toDateKey(a.start_time);
        const db = toDateKey(b.start_time);
        if (da !== db) return da.localeCompare(db);
        const pa = priority[a.type || 'appointment'] || 9;
        const pb = priority[b.type || 'appointment'] || 9;
        if (pa !== pb) return pa - pb;
        return String(a.title || '').localeCompare(String(b.title || ''));
    });

    const grouped = [];
    const map = new Map();
    for (const ev of filtered) {
        const d = toDateKey(ev.start_time);
        if (!map.has(d)) {
            const group = { date: d, heading: formatDateHeading(d), items: [] };
            map.set(d, group);
            grouped.push(group);
        }
        map.get(d).items.push(ev);
    }
    return grouped;
});

const sideTotalCount = computed(() =>
    sideAgendaGroups.value.reduce((acc, g) => acc + g.items.length, 0)
);

const onSearchInput = () => {
    refreshCalendar(false);
};

const clearSearch = () => {
    searchQuery.value = '';
    refreshCalendar(false);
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
        const rangeKey = `${info.startStr}|${info.endStr}`;
        visibleRange.value = {
            start: String(info.startStr).slice(0, 10),
            end: String(info.endStr).slice(0, 10),
        };

        if (rangeKey !== cachedRangeKey) {
            const response = await axios.get('/agenda/events', {
                params: {
                    start: info.startStr,
                    end: info.endStr
                }
            });
            rawEvents.value = Array.isArray(response.data) ? response.data : [];
            cachedRangeKey = rangeKey;
        }

        const q = searchQuery.value.trim().toLowerCase();
        const events = rawEvents.value
            .filter(event => activeTypes.value[event.type || 'appointment'] !== false && matchesSearch(event, q))
            .map(event => {
                const type = event.type || 'appointment';
                const isAllDay = type !== 'appointment';
                const bd = event.bank_details || null;
                const cd = event.credit_details || null;
                let displayTitle = event.title;
                let primaryLabel = event.title;
                let secondaryLabel = event.client ? shortPersonName(event.client.razon_social) : '';
                let badgeLabel = 'Cita';

                if ((type === 'corte' || type === 'pago') && bd) {
                    badgeLabel = type === 'pago' ? 'Pago' : 'Corte';
                    primaryLabel = bd.banco || 'TDC';
                    secondaryLabel = `${bd.clave ? bd.clave + ' · ' : ''}${shortPersonName(bd.afiliado)}`;
                    displayTitle = `${badgeLabel} · ${primaryLabel} · ${shortPersonName(bd.afiliado)}`;
                } else if (type === 'credito_automotriz' && cd) {
                    badgeLabel = 'Auto';
                    primaryLabel = cd.acreedor || cd.concepto || 'Crédito Auto';
                    secondaryLabel = shortPersonName(cd.afiliado || event.title);
                    displayTitle = `Auto · ${secondaryLabel}`;
                }

                const amount = getEventAmount(event);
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
                        primary_label: primaryLabel,
                        secondary_label: secondaryLabel,
                        badge_label: badgeLabel,
                        amount_compact: formatCompactMoney(amount),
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

function openRawEvent(ev) {
    const type = ev.type || 'appointment';
    if (type === 'credito_automotriz') {
        selectedAutoCreditEvent.value = {
            title: ev.title,
            date: toDateKey(ev.start_time),
            client_id: ev.client_id,
            ...(ev.credit_details || {}),
        };
        return;
    }
    if (type === 'corte' || type === 'pago') {
        selectedBankEvent.value = {
            type,
            title: ev.title,
            description: ev.description || '',
            date: toDateKey(ev.start_time),
            client_id: ev.client_id,
            afiliado: ev.client?.razon_social || '',
            ...(ev.bank_details || {}),
        };
        return;
    }

    selectedEventId.value = ev.id;
    form.title = ev.title || '';
    form.description = ev.description || '';
    form.start_time = String(ev.start_time || '').replace(' ', 'T').slice(0, 16);
    form.end_time = String(ev.end_time || ev.start_time || '').replace(' ', 'T').slice(0, 16);
    form.client_id = ev.client_id || '';
    form.assigned_user_id = ev.assigned_user_id || '';

    isEditing.value = true;
    isModalOpen.value = true;
}

function handleEventClick(clickInfo) {
    const event = clickInfo.event;
    if (event.extendedProps.type === 'credito_automotriz') {
        selectedAutoCreditEvent.value = {
            title: event.extendedProps.full_title || event.title,
            date: event.start ? toLocalISOString(event.start).slice(0, 10) : '',
            client_id: event.extendedProps.client_id,
            ...(event.extendedProps.credit_details || {}),
        };
        return;
    }
    if (event.extendedProps.type === 'corte' || event.extendedProps.type === 'pago') {
        selectedBankEvent.value = {
            type: event.extendedProps.type,
            title: event.extendedProps.full_title || event.title,
            description: event.extendedProps.description || '',
            date: event.start ? toLocalISOString(event.start).slice(0, 10) : '',
            client_id: event.extendedProps.client_id,
            afiliado: event.extendedProps.client_name || '',
            ...(event.extendedProps.bank_details || {}),
        };
        return;
    }

    selectedEventId.value = event.id;
    
    form.title = event.extendedProps.full_title || event.title;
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
            refreshCalendar(true);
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

function refreshCalendar(forceNetwork = true) {
    if (forceNetwork) {
        cachedRangeKey = '';
    }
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
                    <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Agenda y Calendario</h1>
                    <p class="text-sm text-gray-500 mt-0.5">Control de citas, fechas de corte, pagos TDC y créditos automotrices.</p>
                </div>
                <div class="grid grid-cols-2 gap-2.5 w-full sm:w-auto sm:flex sm:items-center">
                    <button @click="generateRoute" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-emerald-700 hover:bg-emerald-100 transition-colors w-full sm:w-auto">
                        <svg v-if="isLoadingRoute" class="animate-spin h-4 w-4 text-emerald-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <svg v-else class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        Ruta del Día
                    </button>
                    <AppButton @click="openNewEventModal" variant="primary" class="w-full sm:w-auto justify-center text-xs sm:text-sm rounded-xl">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Nueva Cita
                    </AppButton>
                </div>
            </div>

            <!-- KPIs del periodo visible (clic para activar/ocultar categoría) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <button
                    v-for="kpi in [
                        { key: 'pago', label: 'Pagos TDC', count: periodStats.pago.count, amount: periodStats.pago.amount, dot: 'bg-rose-500', ring: 'border-rose-200 bg-rose-50/40', text: 'text-rose-700', amtCls: 'text-rose-600' },
                        { key: 'corte', label: 'Cortes TDC', count: periodStats.corte.count, amount: 0, dot: 'bg-amber-500', ring: 'border-amber-200 bg-amber-50/40', text: 'text-amber-800', amtCls: 'text-amber-700' },
                        { key: 'credito_automotriz', label: 'Créditos Auto', count: periodStats.credito_automotriz.count, amount: periodStats.credito_automotriz.amount, dot: 'bg-violet-600', ring: 'border-violet-200 bg-violet-50/40', text: 'text-violet-800', amtCls: 'text-violet-700' },
                        { key: 'appointment', label: 'Citas y Visitas', count: periodStats.appointment.count, amount: 0, dot: 'bg-[#465FFF]', ring: 'border-[#465FFF]/25 bg-[#ECF3FF]/50', text: 'text-[#3641F5]', amtCls: 'text-[#465FFF]' },
                    ]"
                    :key="kpi.key"
                    type="button"
                    @click="toggleEventType(kpi.key)"
                    class="text-left rounded-2xl border px-4 py-3.5 transition-all shadow-theme-xs"
                    :class="activeTypes[kpi.key] ? `${kpi.ring} hover:shadow-sm` : 'border-gray-200 bg-white opacity-55 hover:opacity-85'"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold" :class="activeTypes[kpi.key] ? kpi.text : 'text-gray-500'">
                            <span class="size-2 rounded-full" :class="kpi.dot"></span>
                            {{ kpi.label }}
                        </span>
                        <span class="text-[10px] font-medium uppercase tracking-wide" :class="activeTypes[kpi.key] ? 'text-gray-400' : 'text-gray-400 line-through'">
                            {{ activeTypes[kpi.key] ? 'Visible' : 'Oculto' }}
                        </span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <span class="text-2xl font-bold text-gray-900 tabular-nums">{{ kpi.count }}</span>
                        <span v-if="kpi.amount > 0" class="text-xs font-mono font-semibold truncate" :class="kpi.amtCls">
                            ${{ formatMoney(kpi.amount) }}
                        </span>
                    </div>
                </button>
            </div>

            <!-- Layout principal: Calendario + Panel lateral Próximos -->
            <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_330px] gap-5 items-start">
                <!-- Calendar Card TailAdmin -->
                <div class="min-w-0 rounded-2xl border border-gray-200 bg-white p-4 sm:p-6 shadow-theme-xs space-y-4">
                    <!-- Barra de búsqueda rápida -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3.5 border-b border-gray-100">
                        <div class="relative flex-1 max-w-md">
                            <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.64 5.64a7.5 7.5 0 0010.61 10.61z" />
                            </svg>
                            <input
                                v-model="searchQuery"
                                @input="onSearchInput"
                                type="text"
                                placeholder="Buscar afiliado, clave, banco o cita..."
                                class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/70 pl-9 pr-8 text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 focus:border-[#465FFF] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10 transition"
                            />
                            <button
                                v-if="searchQuery"
                                type="button"
                                @click="clearSearch"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 text-sm font-bold"
                                aria-label="Limpiar búsqueda"
                            >
                                &times;
                            </button>
                        </div>
                        <p class="text-[11px] text-gray-400 hidden sm:block">
                            Clic en cualquier tarjeta para ver el detalle completo.
                        </p>
                    </div>

                    <FullCalendar ref="fullCalendarRef" :options="calendarOptions">
                        <template #eventContent="arg">
                            <div v-if="arg.view.type === 'dayGridMonth'" class="fc-chip-month">
                                <span class="fc-chip-tag">{{ arg.event.extendedProps.badge_label }}</span>
                                <span class="fc-chip-text">
                                    {{ arg.event.extendedProps.primary_label }}<template v-if="arg.event.extendedProps.secondary_label"> · {{ arg.event.extendedProps.secondary_label }}</template>
                                </span>
                                <span v-if="arg.event.extendedProps.amount_compact" class="fc-chip-amt">{{ arg.event.extendedProps.amount_compact }}</span>
                            </div>
                            <div v-else class="fc-chip-card">
                                <div class="fc-chip-card-top">
                                    <span class="fc-chip-card-title">
                                        <span v-if="arg.timeText" class="opacity-75 mr-1">{{ arg.timeText }}</span>{{ arg.event.extendedProps.primary_label }}
                                    </span>
                                    <span v-if="arg.event.extendedProps.amount_compact" class="fc-chip-card-amt">{{ arg.event.extendedProps.amount_compact }}</span>
                                </div>
                                <div v-if="arg.event.extendedProps.secondary_label" class="fc-chip-card-sub">
                                    <span class="fc-chip-tag">{{ arg.event.extendedProps.badge_label }}</span>
                                    <span class="truncate">{{ arg.event.extendedProps.secondary_label }}</span>
                                </div>
                            </div>
                        </template>
                    </FullCalendar>
                </div>

                <!-- Panel lateral: Resumen rápido accionable -->
                <aside class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden xl:sticky xl:top-6">
                    <div class="px-4 py-3.5 border-b border-gray-100 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-bold text-gray-900">Agenda Rápida</h2>
                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600 tabular-nums">
                                {{ sideTotalCount }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 rounded-xl bg-gray-100/90 p-1 text-xs font-semibold">
                            <button
                                v-for="tab in [
                                    { key: 'today', label: 'Hoy' },
                                    { key: 'upcoming', label: '7 días' },
                                    { key: 'period', label: 'Periodo' },
                                ]"
                                :key="tab.key"
                                type="button"
                                @click="sideTab = tab.key"
                                class="rounded-lg py-1.5 transition-all"
                                :class="sideTab === tab.key ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-500 hover:text-gray-700'"
                            >
                                {{ tab.label }}
                            </button>
                        </div>
                    </div>

                    <div class="max-h-[640px] overflow-y-auto divide-y divide-gray-100">
                        <div v-if="sideAgendaGroups.length === 0" class="px-5 py-10 text-center">
                            <p class="text-sm font-medium text-gray-600">Sin eventos para mostrar</p>
                            <p class="text-xs text-gray-400 mt-1">Prueba cambiando el rango, el filtro o la búsqueda.</p>
                        </div>

                        <div v-for="group in sideAgendaGroups" :key="group.date" class="p-3.5 space-y-2">
                            <div class="flex items-center justify-between px-1">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">{{ group.heading }}</span>
                                <span class="text-[10px] font-semibold text-gray-400">{{ group.items.length }}</span>
                            </div>

                            <button
                                v-for="ev in group.items"
                                :key="ev.id"
                                type="button"
                                @click="openRawEvent(ev)"
                                class="w-full text-left rounded-xl border p-2.5 transition-all hover:shadow-xs"
                                :class="{
                                    'border-rose-200/80 bg-rose-50/40 hover:bg-rose-50/80': ev.type === 'pago',
                                    'border-amber-200/80 bg-amber-50/40 hover:bg-amber-50/80': ev.type === 'corte',
                                    'border-violet-200/80 bg-violet-50/40 hover:bg-violet-50/80': ev.type === 'credito_automotriz',
                                    'border-[#C7D7FE] bg-[#ECF3FF]/40 hover:bg-[#ECF3FF]/80': !ev.type || ev.type === 'appointment',
                                }"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-tight"
                                                :class="{
                                                    'bg-rose-100 text-rose-700': ev.type === 'pago',
                                                    'bg-amber-100 text-amber-800': ev.type === 'corte',
                                                    'bg-violet-100 text-violet-700': ev.type === 'credito_automotriz',
                                                    'bg-[#DDE7FF] text-[#3641F5]': !ev.type || ev.type === 'appointment',
                                                }"
                                            >
                                                {{ ev.type === 'pago' ? 'Pago' : ev.type === 'corte' ? 'Corte' : ev.type === 'credito_automotriz' ? 'Auto' : 'Cita' }}
                                            </span>
                                            <span class="text-xs font-bold text-gray-900 truncate">
                                                {{ ev.bank_details?.banco || ev.credit_details?.acreedor || ev.title }}
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-gray-600 truncate mt-1">
                                            <span v-if="ev.bank_details?.clave" class="font-mono font-semibold text-gray-500 mr-1">{{ ev.bank_details.clave }}</span>
                                            {{ ev.bank_details?.afiliado || ev.credit_details?.afiliado || ev.client?.razon_social || ev.description || 'Sin afiliado' }}
                                        </p>
                                    </div>
                                    <span
                                        v-if="getEventAmount(ev) > 0"
                                        class="shrink-0 font-mono text-xs font-bold"
                                        :class="ev.type === 'credito_automotriz' ? 'text-violet-700' : 'text-rose-600'"
                                    >
                                        ${{ formatMoney(getEventAmount(ev)) }}
                                    </span>
                                </div>
                            </button>
                        </div>
                    </div>
                </aside>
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
    border-color: #EAECF0 !important;
    padding: 0.7rem 0.5rem !important;
    font-weight: 600 !important;
    font-size: 0.72rem !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    color: #667085 !important;
}
.fc-theme-standard td, .fc-theme-standard .fc-scrollgrid {
    border-color: #EAECF0 !important;
}
.fc .fc-scrollgrid {
    border-radius: 0.75rem !important;
    overflow: hidden !important;
}
.fc .fc-daygrid-day-number {
    font-size: 0.8rem !important;
    font-weight: 600 !important;
    color: #344054 !important;
    padding: 0.35rem 0.45rem !important;
    margin: 0.25rem !important;
    line-height: 1 !important;
}
.fc .fc-day-today {
    background-color: rgba(70, 95, 255, 0.035) !important;
}
.fc .fc-day-today .fc-daygrid-day-number {
    background-color: #465FFF !important;
    color: #FFFFFF !important;
    border-radius: 9999px !important;
    min-width: 1.65rem !important;
    height: 1.65rem !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-weight: 700 !important;
}
.fc .fc-daygrid-more-link {
    display: inline-block !important;
    margin-top: 2px !important;
    padding: 2px 6px !important;
    border-radius: 0.375rem !important;
    font-size: 0.7rem !important;
    font-weight: 600 !important;
    color: #465FFF !important;
    background-color: #ECF3FF !important;
}
.fc .fc-daygrid-more-link:hover {
    background-color: #DDE7FF !important;
}
.fc .fc-popover {
    border-radius: 0.875rem !important;
    border: 1px solid #E5E7EB !important;
    box-shadow: 0 12px 24px -4px rgba(16, 24, 40, 0.12) !important;
    overflow: hidden !important;
}
.fc .fc-popover-header {
    background-color: #F9FAFB !important;
    padding: 0.6rem 0.75rem !important;
    font-size: 0.78rem !important;
    font-weight: 700 !important;
    color: #1F2A37 !important;
}
.fc-event {
    cursor: pointer;
    border-radius: 0.5rem !important;
    padding: 3px 6px !important;
    font-size: 0.72rem !important;
    font-weight: 600 !important;
    line-height: 1.25 !important;
    box-shadow: 0 1px 2px 0 rgba(16, 24, 40, 0.04) !important;
    transition: transform 0.1s ease, filter 0.15s ease !important;
}
.fc .fc-daygrid-event-harness {
    margin-bottom: 4px !important;
}
.fc .fc-dayGridWeek-view .fc-daygrid-event {
    white-space: normal !important;
    padding: 6px 8px !important;
}
.fc .fc-dayGridWeek-view .fc-daygrid-day-frame {
    min-height: 260px !important;
    padding: 4px !important;
}
.fc-chip-month {
    display: flex;
    align-items: center;
    gap: 4px;
    min-width: 0;
    width: 100%;
}
.fc-chip-text {
    flex: 1 1 auto;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.fc-chip-tag {
    flex-shrink: 0;
    font-size: 0.62rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    opacity: 0.8;
}
.fc-chip-amt {
    flex-shrink: 0;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 0.66rem;
    font-weight: 700;
}
.fc-chip-card {
    display: flex;
    flex-direction: column;
    gap: 2px;
    width: 100%;
    min-width: 0;
}
.fc-chip-card-top {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 4px;
    min-width: 0;
}
.fc-chip-card-title {
    font-size: 0.73rem;
    font-weight: 700;
    line-height: 1.2;
    word-break: break-word;
}
.fc-chip-card-amt {
    flex-shrink: 0;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 0.68rem;
    font-weight: 700;
}
.fc-chip-card-sub {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 0.67rem;
    font-weight: 500;
    opacity: 0.9;
    min-width: 0;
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
