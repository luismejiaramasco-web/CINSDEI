<script setup>
import { ref, onMounted, onBeforeUnmount, computed } from 'vue';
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

const selectedAutoCreditEvent = ref(null);
const selectedBankEvent = ref(null);
const copiedField = ref('');

const handleGlobalKeydown = (e) => {
    if (e.key !== 'Escape') return;
    if (selectedBankEvent.value) { selectedBankEvent.value = null; return; }
    if (selectedAutoCreditEvent.value) { selectedAutoCreditEvent.value = null; return; }
    if (isModalOpen.value) { closeModal(); }
};

onMounted(() => {
    window.addEventListener('keydown', handleGlobalKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleGlobalKeydown);
});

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
</script>

<template>
    <Head title="Agenda y Calendario" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header Ejecutivo (1 acción primaria clara) -->
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-gray-500">
                        Calendario Operativo
                    </p>
                    <h1 class="text-2xl leading-8 font-semibold text-gray-900 tracking-tight mt-1">
                        Agenda y Calendario
                    </h1>
                </div>
                <div class="w-full sm:w-auto sm:flex sm:items-center">
                    <AppButton @click="openNewEventModal" variant="primary" class="h-10 w-full sm:w-auto justify-center text-xs rounded-xl">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Nueva Cita
                    </AppButton>
                </div>
            </div>

            <!-- Banda ejecutiva unificada de categorías (clic para filtrar el periodo) -->
            <div class="agenda-hero agenda-rise relative rounded-2xl border border-gray-200/80 bg-white/95 backdrop-blur-sm shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 divide-x divide-gray-100">
                    <button
                        v-for="kpi in [
                            { key: 'pago', label: 'Pagos TDC', count: periodStats.pago.count, amount: periodStats.pago.amount, dot: 'bg-rose-500', bar: 'bg-rose-500', amtCls: 'text-rose-600' },
                            { key: 'corte', label: 'Cortes TDC', count: periodStats.corte.count, amount: 0, dot: 'bg-amber-500', bar: 'bg-amber-500', amtCls: 'text-amber-700' },
                            { key: 'credito_automotriz', label: 'Créditos Auto', count: periodStats.credito_automotriz.count, amount: periodStats.credito_automotriz.amount, dot: 'bg-violet-600', bar: 'bg-violet-600', amtCls: 'text-violet-700' },
                            { key: 'appointment', label: 'Citas y Visitas', count: periodStats.appointment.count, amount: 0, dot: 'bg-[#465FFF]', bar: 'bg-[#465FFF]', amtCls: 'text-[#465FFF]' },
                        ]"
                        :key="kpi.key"
                        type="button"
                        @click="toggleEventType(kpi.key)"
                        class="relative text-left px-6 py-4 transition-all hover:bg-gray-50/70"
                        :class="activeTypes[kpi.key] ? 'opacity-100' : 'opacity-45 hover:opacity-75'"
                    >
                        <div class="flex items-center gap-2">
                            <span class="size-2 rounded-full shrink-0" :class="kpi.dot"></span>
                            <span class="text-xs font-semibold text-gray-600 truncate" :class="activeTypes[kpi.key] ? '' : 'line-through'">
                                {{ kpi.label }}
                            </span>
                        </div>
                        <div class="mt-2 flex items-baseline justify-between gap-2">
                            <span class="text-2xl leading-8 font-bold text-gray-900 tabular-nums">{{ kpi.count }}</span>
                            <span v-if="kpi.amount > 0" class="text-xs font-mono font-semibold truncate" :class="kpi.amtCls">
                                ${{ formatMoney(kpi.amount) }}
                            </span>
                        </div>
                        <span
                            class="absolute inset-x-6 bottom-0 h-[2px] rounded-full transition-opacity"
                            :class="[kpi.bar, activeTypes[kpi.key] ? 'opacity-70' : 'opacity-0']"
                        ></span>
                    </button>
                </div>
            </div>

            <!-- Layout principal: Calendario + Panel lateral Próximos -->
            <div class="agenda-rise agenda-rise-delay-1 grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_330px] 3xl:grid-cols-[minmax(0,1fr)_400px] gap-6 items-start">
                <!-- Calendar Card TailAdmin -->
                <div class="min-w-0 rounded-2xl border border-gray-200/80 bg-white p-4 sm:p-6 shadow-theme-sm space-y-4">
                    <!-- Barra de búsqueda rápida -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-gray-100">
                        <div class="relative flex-1 max-w-md">
                            <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.64 5.64a7.5 7.5 0 0010.61 10.61z" />
                            </svg>
                            <input
                                v-model="searchQuery"
                                @input="onSearchInput"
                                type="text"
                                placeholder="Buscar afiliado, clave, banco o cita..."
                                class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/70 pl-10 pr-8 text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 focus:border-[#465FFF] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10 transition"
                            />
                            <button
                                v-if="searchQuery"
                                type="button"
                                @click="clearSearch"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-600 text-sm font-bold"
                                aria-label="Limpiar búsqueda"
                            >
                                &times;
                            </button>
                        </div>
                        <p class="text-xs leading-4 text-gray-500 hidden sm:block">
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
                <aside class="rounded-2xl border border-gray-200/80 bg-white shadow-theme-sm overflow-hidden xl:sticky xl:top-6">
                    <div class="px-4 py-4 bg-white/85 backdrop-blur-md border-b border-gray-200/70 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base leading-6 font-semibold text-gray-900">Agenda Rápida</h2>
                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-1 text-xs leading-4 font-semibold text-gray-600 tabular-nums">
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
                                class="rounded-lg py-2 transition-all"
                                :class="sideTab === tab.key ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-500 hover:text-gray-700'"
                            >
                                {{ tab.label }}
                            </button>
                        </div>
                    </div>

                    <div :key="sideTab" class="agenda-panel-enter max-h-[640px] overflow-y-auto divide-y divide-gray-100">
                        <div v-if="sideAgendaGroups.length === 0" class="px-6 py-10 text-center">
                            <p class="text-sm font-medium text-gray-600">Sin eventos para mostrar</p>
                            <p class="text-xs text-gray-500 mt-1">Prueba cambiando el rango, el filtro o la búsqueda.</p>
                        </div>

                        <div v-for="group in sideAgendaGroups" :key="group.date">
                            <div class="sticky top-0 z-10 px-4 py-2 bg-gray-50/90 backdrop-blur-md border-b border-gray-100 flex items-center justify-between">
                                <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">{{ group.heading }}</span>
                                <span class="text-xs leading-4 font-semibold text-gray-500 tabular-nums">{{ group.items.length }}</span>
                            </div>

                            <div class="divide-y divide-gray-100">
                                <button
                                    v-for="ev in group.items"
                                    :key="ev.id"
                                    type="button"
                                    @click="openRawEvent(ev)"
                                    class="w-full text-left px-4 py-4 border-l-[3px] hover:bg-gray-50/80 transition-colors"
                                    :class="{
                                        'border-l-rose-500': ev.type === 'pago',
                                        'border-l-amber-500': ev.type === 'corte',
                                        'border-l-violet-600': ev.type === 'credito_automotriz',
                                        'border-l-[#465FFF]': !ev.type || ev.type === 'appointment',
                                    }"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span
                                                    class="inline-block px-2 py-1 rounded text-xs leading-4 font-semibold"
                                                    :class="{
                                                        'bg-rose-50 text-rose-700': ev.type === 'pago',
                                                        'bg-amber-50 text-amber-800': ev.type === 'corte',
                                                        'bg-violet-50 text-violet-700': ev.type === 'credito_automotriz',
                                                        'bg-[#ECF3FF] text-[#3641F5]': !ev.type || ev.type === 'appointment',
                                                    }"
                                                >
                                                    {{ ev.type === 'pago' ? 'Pago' : ev.type === 'corte' ? 'Corte' : ev.type === 'credito_automotriz' ? 'Auto' : 'Cita' }}
                                                </span>
                                                <span class="text-sm font-semibold text-gray-900 truncate">
                                                    {{ ev.bank_details?.banco || ev.credit_details?.acreedor || ev.title }}
                                                </span>
                                            </div>
                                            <p class="text-xs leading-4 text-gray-600 truncate mt-1">
                                                <span v-if="ev.bank_details?.clave" class="font-mono font-semibold text-gray-500 mr-1">{{ ev.bank_details.clave }}</span>
                                                {{ ev.bank_details?.afiliado || ev.credit_details?.afiliado || ev.client?.razon_social || ev.description || 'Sin afiliado' }}
                                            </p>
                                        </div>
                                        <span
                                            v-if="getEventAmount(ev) > 0"
                                            class="shrink-0 font-mono text-sm font-semibold tabular-nums"
                                            :class="ev.type === 'credito_automotriz' ? 'text-violet-700' : 'text-rose-600'"
                                        >
                                            ${{ formatMoney(getEventAmount(ev)) }}
                                        </span>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

        <!-- Modal Detalle Fecha de Corte / Pago TDC o Crédito -->
        <Transition name="agenda-modal">
        <div v-if="selectedBankEvent" class="fixed z-50 inset-0 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-900/40 backdrop-blur-sm" aria-hidden="true" @click="selectedBankEvent = null"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div
                    class="agenda-modal-card inline-block align-bottom bg-white/95 backdrop-blur-xl rounded-2xl text-left overflow-hidden shadow-[0_24px_48px_-12px_rgba(16,24,40,0.22)] border border-gray-200/80 transform sm:my-8 sm:align-middle sm:max-w-lg sm:w-full"
                >
                    <div
                        class="h-1.5 w-full"
                        :class="selectedBankEvent.type === 'pago' ? 'bg-rose-500' : 'bg-amber-500'"
                    ></div>
                    <div class="p-6 space-y-4">
                        <div class="flex items-start justify-between gap-4 border-b border-gray-100 pb-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-block px-2 py-1 rounded-full text-xs leading-4 font-bold"
                                        :class="selectedBankEvent.type === 'pago' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800'"
                                    >
                                        {{ selectedBankEvent.type === 'pago' ? 'Fecha Límite de Pago' : 'Fecha de Corte' }}
                                    </span>
                                    <span v-if="selectedBankEvent.categoria" class="px-2 py-1 rounded bg-gray-100 text-gray-600 text-xs leading-4 font-semibold uppercase">
                                        {{ selectedBankEvent.categoria }}
                                    </span>
                                </div>
                                <h3 class="text-lg leading-7 font-semibold text-gray-900 mt-2">
                                    {{ selectedBankEvent.banco || 'Tarjeta / Crédito' }}
                                    <span v-if="selectedBankEvent.producto" class="text-sm font-medium text-gray-500">· {{ selectedBankEvent.producto }}</span>
                                </h3>
                                <p class="text-xs text-gray-600 mt-1">
                                    <span v-if="selectedBankEvent.clave" class="font-mono font-bold text-[#465FFF]">{{ selectedBankEvent.clave }}</span>
                                    <span v-if="selectedBankEvent.clave"> — </span>
                                    <span class="font-semibold">{{ selectedBankEvent.afiliado }}</span>
                                </p>
                            </div>
                            <button type="button" @click="selectedBankEvent = null" class="text-gray-500 hover:text-gray-700 text-xl font-bold leading-none">&times;</button>
                        </div>

                        <!-- Fechas clave en banda continua -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 border-y border-gray-100 -mx-6 px-2 text-xs">
                            <div class="p-4">
                                <span class="text-xs leading-4 text-gray-500 block">Evento</span>
                                <span class="font-mono font-semibold text-gray-900 mt-1 block">{{ selectedBankEvent.date }}</span>
                            </div>
                            <div class="p-4">
                                <span class="text-xs leading-4 text-amber-700 block">Día de Corte</span>
                                <span class="font-semibold text-amber-900 mt-1 block">
                                    {{ selectedBankEvent.fecha_corte_exacta || (selectedBankEvent.fecha_corte ? `Día ${selectedBankEvent.fecha_corte}` : '—') }}
                                </span>
                            </div>
                            <div class="p-4">
                                <span class="text-xs leading-4 text-rose-700 block">Día de Pago</span>
                                <span class="font-semibold text-rose-900 mt-1 block">
                                    {{ selectedBankEvent.fecha_pago_exacta || (selectedBankEvent.fecha_pago ? `Día ${selectedBankEvent.fecha_pago}` : '—') }}
                                </span>
                            </div>
                        </div>

                        <!-- Montos -->
                        <div
                            v-if="selectedBankEvent.adeudo_pago != null || selectedBankEvent.pago_minimo != null || selectedBankEvent.limite != null || selectedBankEvent.disponible != null || selectedBankEvent.saldo != null"
                            class="grid grid-cols-2 gap-4 text-xs pb-4 border-b border-gray-100"
                        >
                            <div v-if="selectedBankEvent.adeudo_pago != null && selectedBankEvent.adeudo_pago !== ''">
                                <span class="text-gray-500 block">Adeudo / Pago</span>
                                <span class="font-mono font-bold text-rose-600 text-base tabular-nums">${{ formatMoney(selectedBankEvent.adeudo_pago) }}</span>
                            </div>
                            <div v-if="selectedBankEvent.pago_minimo != null && selectedBankEvent.pago_minimo !== ''">
                                <span class="text-gray-500 block">Pago Mínimo</span>
                                <span class="font-mono font-semibold text-gray-900 text-base tabular-nums">${{ formatMoney(selectedBankEvent.pago_minimo) }}</span>
                            </div>
                            <div v-if="selectedBankEvent.limite != null && selectedBankEvent.limite !== ''">
                                <span class="text-gray-500 block">Límite de Crédito</span>
                                <span class="font-mono font-semibold text-gray-800 text-sm tabular-nums">${{ formatMoney(selectedBankEvent.limite) }}</span>
                            </div>
                            <div v-if="selectedBankEvent.disponible != null && selectedBankEvent.disponible !== ''">
                                <span class="text-gray-500 block">Disponible</span>
                                <span class="font-mono font-semibold text-emerald-700 text-sm tabular-nums">${{ formatMoney(selectedBankEvent.disponible) }}</span>
                            </div>
                            <div v-if="selectedBankEvent.saldo != null && selectedBankEvent.saldo !== ''">
                                <span class="text-gray-500 block">Saldo Cuenta</span>
                                <span class="font-mono font-semibold text-emerald-700 text-sm tabular-nums">${{ formatMoney(selectedBankEvent.saldo) }}</span>
                            </div>
                        </div>

                        <!-- Datos de pago (CLABE / Cuenta / Terminación) -->
                        <div
                            v-if="selectedBankEvent.cuenta_clabe || selectedBankEvent.numero_cuenta || selectedBankEvent.tarjeta_last4"
                            class="space-y-2 text-xs"
                        >
                            <div v-if="selectedBankEvent.cuenta_clabe" class="flex items-center justify-between gap-2">
                                <span class="text-gray-500">CLABE</span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-semibold text-gray-800">{{ selectedBankEvent.cuenta_clabe }}</span>
                                    <button type="button" @click="copyBankText(selectedBankEvent.cuenta_clabe, 'clabe')" class="text-xs leading-4 font-semibold text-[#465FFF] hover:underline">
                                        {{ copiedField === 'clabe' ? 'Copiada' : 'Copiar' }}
                                    </button>
                                </div>
                            </div>
                            <div v-if="selectedBankEvent.numero_cuenta && selectedBankEvent.numero_cuenta !== selectedBankEvent.cuenta_clabe" class="flex items-center justify-between gap-2">
                                <span class="text-gray-500">Cuenta</span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-semibold text-gray-800">{{ selectedBankEvent.numero_cuenta }}</span>
                                    <button type="button" @click="copyBankText(selectedBankEvent.numero_cuenta, 'cta')" class="text-xs leading-4 font-semibold text-[#465FFF] hover:underline">
                                        {{ copiedField === 'cta' ? 'Copiada' : 'Copiar' }}
                                    </button>
                                </div>
                            </div>
                            <div v-if="selectedBankEvent.tarjeta_last4" class="flex items-center justify-between gap-2">
                                <span class="text-gray-500">Tarjeta</span>
                                <span class="font-mono font-semibold text-gray-800">•••• {{ selectedBankEvent.tarjeta_last4 }}</span>
                            </div>
                        </div>

                        <p v-if="selectedBankEvent.observaciones" class="text-xs text-gray-600 pt-2 border-t border-gray-100">
                            {{ selectedBankEvent.observaciones }}
                        </p>

                        <div class="flex justify-end pt-2 border-t border-gray-100">
                            <button
                                type="button"
                                @click="selectedBankEvent = null"
                                class="h-10 px-4 rounded-xl bg-[#465FFF] text-xs font-semibold text-white hover:bg-[#3641F5] active:scale-[0.98] transition-all"
                            >
                                Cerrar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </Transition>

        <!-- Modal Detalle Pago Crédito Automotriz -->
        <Transition name="agenda-modal">
        <div v-if="selectedAutoCreditEvent" class="fixed z-50 inset-0 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-900/40 backdrop-blur-sm" aria-hidden="true" @click="selectedAutoCreditEvent = null"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="agenda-modal-card inline-block align-bottom bg-white/95 backdrop-blur-xl rounded-2xl text-left overflow-hidden shadow-[0_24px_48px_-12px_rgba(16,24,40,0.22)] border border-gray-200/80 transform sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="h-1.5 w-full bg-violet-600"></div>
                    <div class="p-6 space-y-4">
                        <div class="flex items-start justify-between gap-4 border-b border-gray-100 pb-4">
                            <div>
                                <span class="inline-block px-2 py-1 rounded-full bg-violet-100 text-violet-800 text-xs leading-4 font-bold">
                                    Crédito Automotriz · {{ selectedAutoCreditEvent.concepto }}
                                </span>
                                <h3 class="text-lg leading-7 font-semibold text-gray-900 mt-1">
                                    {{ selectedAutoCreditEvent.secuencia ? `${selectedAutoCreditEvent.secuencia} - ` : '' }}{{ selectedAutoCreditEvent.afiliado }}
                                </h3>
                            </div>
                            <button type="button" @click="selectedAutoCreditEvent = null" class="text-gray-500 hover:text-gray-700 text-xl font-bold">&times;</button>
                        </div>

                        <div class="grid grid-cols-2 gap-4 text-xs border-y border-gray-100 py-4">
                            <div>
                                <span class="text-gray-500 block">Fecha de Pago</span>
                                <span class="font-mono font-semibold text-gray-900 mt-1 block">{{ selectedAutoCreditEvent.date }}</span>
                            </div>
                            <div>
                                <span class="text-gray-500 block">Importe</span>
                                <span class="font-mono font-bold text-violet-700 text-base tabular-nums mt-1 block">
                                    {{ selectedAutoCreditEvent.importe != null ? '$' + Number(selectedAutoCreditEvent.importe).toLocaleString('es-MX', { minimumFractionDigits: 2 }) : '-' }}
                                </span>
                            </div>
                            <div class="col-span-2">
                                <span class="text-gray-500 block">Vehículo</span>
                                <span class="text-sm font-semibold text-gray-900">{{ selectedAutoCreditEvent.vehiculo }}</span>
                                <span v-if="selectedAutoCreditEvent.serie" class="block font-mono text-xs leading-4 text-gray-500 mt-1">Serie: {{ selectedAutoCreditEvent.serie }}</span>
                            </div>
                            <div class="col-span-2">
                                <span class="text-gray-500 block">Acreedor</span>
                                <span class="text-sm font-semibold text-gray-900">{{ selectedAutoCreditEvent.acreedor }}</span>
                            </div>
                        </div>

                        <div v-if="(selectedAutoCreditEvent.instituciones_pago || []).length" class="space-y-2 text-xs">
                            <p class="font-semibold text-gray-700">Instituciones y Referencias de Pago:</p>
                            <p
                                v-for="(inst, idx) in selectedAutoCreditEvent.instituciones_pago"
                                :key="idx"
                                class="border-l-2 border-violet-500 pl-4 py-1 text-gray-700"
                            >
                                {{ inst }}
                            </p>
                        </div>

                        <div class="flex justify-end pt-4 border-t border-gray-100">
                            <button
                                type="button"
                                @click="selectedAutoCreditEvent = null"
                                class="h-10 px-4 rounded-xl bg-[#465FFF] text-xs font-semibold text-white hover:bg-[#3641F5] active:scale-[0.98] transition-all"
                            >
                                Cerrar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </Transition>

        <!-- Modal for Create/Edit/View Event -->
        <Transition name="agenda-modal">
        <div v-if="isModalOpen" class="fixed z-50 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-900/40 backdrop-blur-sm transition-opacity" aria-hidden="true" @click="closeModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="agenda-modal-card inline-block align-bottom bg-white/95 backdrop-blur-xl rounded-2xl text-left overflow-hidden shadow-[0_24px_48px_-12px_rgba(16,24,40,0.22)] border border-gray-200/80 transform sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <form @submit.prevent="submit">
                        <div class="p-6">
                            <h3 class="text-lg leading-7 font-semibold text-gray-900" id="modal-title">
                                {{ isEditing ? 'Ver / Editar Cita' : 'Nueva Cita' }}
                            </h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Título</label>
                                    <input type="text" v-model="form.title" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Descripción (Opcional)</label>
                                    <textarea v-model="form.description" rows="3" class="w-full rounded-lg border border-gray-300 bg-transparent p-4 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10"></textarea>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Inicio</label>
                                        <input type="datetime-local" v-model="form.start_time" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" required>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Fin</label>
                                        <input type="datetime-local" v-model="form.end_time" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" required>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Afiliado Asociado (Opcional)</label>
                                    <select v-model="form.client_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10">
                                        <option value="">Ninguno</option>
                                        <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Asignar a otro usuario (Opcional)</label>
                                    <select v-model="form.assigned_user_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10">
                                        <option value="">Solo yo</option>
                                        <option v-for="user in users" :key="user.id" :value="user.id">{{ user.name }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50/75 border-t border-gray-100 px-6 py-4 flex flex-col sm:flex-row-reverse gap-4">
                            <button type="submit" class="inline-flex h-10 items-center justify-center rounded-xl bg-[#465FFF] px-4 text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] transition-all" :disabled="form.processing">
                                Guardar Cita
                            </button>
                            <button v-if="isEditing" type="button" @click="deleteEvent" class="inline-flex h-10 items-center justify-center rounded-xl bg-[#F04438] px-4 text-sm font-semibold text-white shadow-theme-xs hover:bg-red-700 active:scale-[0.98] transition-all">
                                Eliminar
                            </button>
                            <button type="button" @click="closeModal" class="inline-flex h-10 items-center justify-center rounded-xl border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 transition-colors">
                                Cancelar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        </Transition>
    </AuthenticatedLayout>
</template>

<style>
/* Iluminación ambiental sutil alineada a la identidad CINSDEI (#465FFF) */
.agenda-hero {
    background-image:
        radial-gradient(640px 220px at 0% 0%, rgba(70, 95, 255, 0.065), transparent 65%),
        radial-gradient(480px 200px at 100% 0%, rgba(18, 183, 106, 0.05), transparent 65%);
}

/* Animaciones orgánicas y contenidas */
@keyframes agenda-rise-in {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}
.agenda-rise {
    animation: agenda-rise-in 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
}
.agenda-rise-delay-1 {
    animation-delay: 55ms;
}

@keyframes agenda-panel-in {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}
.agenda-panel-enter {
    animation: agenda-panel-in 170ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.agenda-modal-enter-active,
.agenda-modal-leave-active {
    transition: opacity 180ms ease;
}
.agenda-modal-enter-active .agenda-modal-card,
.agenda-modal-leave-active .agenda-modal-card {
    transition: transform 190ms cubic-bezier(0.22, 1, 0.36, 1), opacity 180ms ease;
}
.agenda-modal-enter-from,
.agenda-modal-leave-to {
    opacity: 0;
}
.agenda-modal-enter-from .agenda-modal-card,
.agenda-modal-leave-to .agenda-modal-card {
    opacity: 0;
    transform: translateY(8px) scale(0.97);
}

@media (prefers-reduced-motion: reduce) {
    .agenda-rise,
    .agenda-panel-enter {
        animation: none !important;
    }
    .agenda-modal-enter-active,
    .agenda-modal-leave-active,
    .agenda-modal-enter-active .agenda-modal-card,
    .agenda-modal-leave-active .agenda-modal-card {
        transition: none !important;
    }
}

/* TailAdmin FullCalendar Overrides */
.fc .fc-toolbar {
    margin-bottom: 1rem !important;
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
    font-size: 0.75rem !important;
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
    font-size: 0.75rem !important;
    font-weight: 600 !important;
    color: #465FFF !important;
    background-color: #ECF3FF !important;
}
.fc .fc-daygrid-more-link:hover {
    background-color: #DDE7FF !important;
}
.fc .fc-popover {
    border-radius: 1rem !important;
    border: 1px solid rgba(229, 231, 235, 0.85) !important;
    background-color: rgba(255, 255, 255, 0.95) !important;
    backdrop-filter: blur(12px) !important;
    box-shadow: 0 20px 40px -12px rgba(16, 24, 40, 0.18) !important;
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
    font-size: 0.75rem !important;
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
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    opacity: 0.8;
}
.fc-chip-amt {
    flex-shrink: 0;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 0.75rem;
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
    font-size: 0.75rem;
    font-weight: 700;
    line-height: 1.2;
    word-break: break-word;
}
.fc-chip-card-amt {
    flex-shrink: 0;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 0.75rem;
    font-weight: 700;
}
.fc-chip-card-sub {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 0.75rem;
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
    .fc .fc-daygrid-day-frame {
        min-height: 72px !important;
    }
    .fc-chip-tag, .fc-chip-amt {
        display: none !important;
    }
}

/* FullCalendar Modo Oscuro (anula !important del bloque claro local) */
html.dark .fc .fc-toolbar-title {
    color: #F8FAFC !important;
}
html.dark .fc .fc-button {
    background-color: #1E293B !important;
    border-color: #334155 !important;
    color: #E2E8F0 !important;
}
html.dark .fc .fc-button:hover:not(:disabled) {
    background-color: #273449 !important;
    border-color: #475569 !important;
    color: #FFFFFF !important;
}
html.dark .fc .fc-button-primary:not(:disabled):active,
html.dark .fc .fc-button-primary:not(:disabled).fc-button-active {
    background-color: #465FFF !important;
    border-color: #465FFF !important;
    color: #FFFFFF !important;
}
html.dark .fc-theme-standard th {
    background-color: #1E293B !important;
    border-color: #1F2937 !important;
    color: #94A3B8 !important;
}
html.dark .fc-theme-standard td,
html.dark .fc-theme-standard .fc-scrollgrid {
    border-color: #1F2937 !important;
    background-color: #111827 !important;
}
html.dark .fc .fc-day-other {
    background-color: #0D1424 !important;
}
html.dark .fc .fc-daygrid-day-number {
    color: #CBD5E1 !important;
}
html.dark .fc .fc-day-today {
    background-color: rgba(70, 95, 255, 0.14) !important;
}
html.dark .fc .fc-daygrid-more-link {
    background-color: rgba(70, 95, 255, 0.22) !important;
    color: #93A8FF !important;
}
html.dark .fc .fc-daygrid-more-link:hover {
    background-color: rgba(70, 95, 255, 0.34) !important;
}
html.dark .fc .fc-popover {
    background-color: rgba(17, 24, 39, 0.96) !important;
    border-color: #334155 !important;
}
html.dark .fc .fc-popover-header {
    background-color: #1E293B !important;
    color: #F8FAFC !important;
}
html.dark .fc-cinsdei-corte {
    background-color: rgba(245, 158, 11, 0.18) !important;
    border-color: rgba(245, 158, 11, 0.38) !important;
    color: #FCD34D !important;
}
html.dark .fc-cinsdei-pago {
    background-color: rgba(244, 63, 94, 0.18) !important;
    border-color: rgba(244, 63, 94, 0.38) !important;
    color: #FDA4AF !important;
}
html.dark .fc-cinsdei-credito_automotriz {
    background-color: rgba(139, 92, 246, 0.2) !important;
    border-color: rgba(139, 92, 246, 0.4) !important;
    color: #C4B5FD !important;
}
html.dark .fc-cinsdei-appointment {
    background-color: rgba(70, 95, 255, 0.22) !important;
    border-color: rgba(70, 95, 255, 0.4) !important;
    color: #93C5FD !important;
}
</style>
