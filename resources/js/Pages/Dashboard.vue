<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import AppButton from '@/Components/AppButton.vue';

const props = defineProps({
    stats: Object,
    today_appointments: Array,
    today_route_url: String,
    recent_quotations: Array,
    recent_clients: Array,
});

const greeting = ref('');

onMounted(() => {
    const hour = new Date().getHours();
    if (hour < 12) greeting.value = '¡Buenos días';
    else if (hour < 19) greeting.value = '¡Buenas tardes';
    else greeting.value = '¡Buenas noches';
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(value || 0);
};

const formatTime = (dateStr) => {
    if (!dateStr) return '';
    return new Intl.DateTimeFormat('es-MX', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    }).format(new Date(dateStr));
};

const getClientAddress = (client) => {
    if (!client) return '';
    const parts = [
        client.calle,
        client.numero_ext ? '#' + client.numero_ext : null,
        client.colonia,
        client.municipio,
    ].filter(Boolean);
    return parts.join(', ');
};

const getMapsUrl = (client) => {
    if (!client) return '';
    const full = [
        client.calle,
        client.numero_ext ? '#' + client.numero_ext : null,
        client.colonia,
        client.municipio,
        client.estado,
        client.cp
    ].filter(Boolean).join(', ');
    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(full)}`;
};

const getClientContact = (client) => {
    if (!client || !client.contactos || client.contactos.length === 0) return null;
    return client.contactos[0];
};
</script>

<template>
    <Head title="Panel de Control - AgendaSipNet" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- HEADER OPERATIVO -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        {{ greeting }}, {{ $page.props.auth.user.name }}
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Centro de operaciones, agenda del día y seguimiento comercial
                    </p>
                </div>
                
                <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                    <a 
                        v-if="today_route_url" 
                        :href="today_route_url" 
                        target="_blank" 
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#12B76A] px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-[#0e9a59] transition-colors w-full sm:w-auto"
                        title="Abrir recorrido completo en Google Maps"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Iniciar Ruta de Hoy</span>
                    </a>

                    <AppButton 
                        :href="route('agenda.index')" 
                        variant="secondary"
                        class="w-full sm:w-auto text-xs sm:text-sm"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        Agendar Cita
                    </AppButton>

                    <AppButton 
                        v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                        :href="route('quotations.create')" 
                        variant="primary"
                        class="w-full sm:w-auto text-xs sm:text-sm"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Nueva Cotización
                    </AppButton>

                    <AppButton 
                        :href="route('clients.create')" 
                        variant="secondary"
                        class="w-full sm:w-auto text-xs sm:text-sm"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        Nuevo Cliente
                    </AppButton>
                </div>
            </div>

            <!-- CUADROS DE MÉTRICAS OPERATIVAS (TAILADMIN v2) -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-4">
                <!-- Cuadro 1: Citas del Día -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="flex items-center justify-between">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#ECF3FF] text-[#465FFF]">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <span 
                            class="inline-flex h-6 w-fit shrink-0 items-center justify-center gap-1 rounded-lg px-2.5 py-0.5 text-xs font-semibold"
                            :class="stats.today_appointments > 0 ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600'"
                        >
                            {{ stats.today_appointments > 0 ? 'Hoy' : 'Sin pendientes' }}
                        </span>
                    </div>

                    <div class="mt-4">
                        <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Citas para Hoy</span>
                        <h4 class="mt-1 text-2xl sm:text-3xl font-extrabold text-gray-900">
                            {{ stats.today_appointments }}
                        </h4>
                        <p class="text-xs text-gray-400 mt-1">Visitas programadas en agenda</p>
                    </div>
                </div>

                <!-- Cuadro 2: Total Clientes -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="flex items-center justify-between">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 text-gray-800">
                            <svg class="size-6 text-gray-800" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <path d="M14.109 5.104a2.947 2.947 0 11.001 5.39m1.687 2.727c3.802.224 5.024 2.788 5.416 4.47.186.797-.47 1.458-1.289 1.458H17.59m-5.839-11.35a2.947 2.947 0 11-5.894 0 2.947 2.947 0 015.894 0zM8.75 13.205c4.234 0 5.554 2.726 5.964 4.486.186.797-.47 1.458-1.29 1.458H4.076c-.818 0-1.475-.662-1.29-1.458.411-1.76 1.73-4.486 5.964-4.486z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <span class="inline-flex h-6 w-fit shrink-0 items-center justify-center gap-1 rounded-lg bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700">
                            Cartera
                        </span>
                    </div>

                    <div class="mt-4">
                        <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Clientes Activos</span>
                        <h4 class="mt-1 text-2xl sm:text-3xl font-extrabold text-gray-900">
                            {{ stats.total_clients }}
                        </h4>
                        <p class="text-xs text-gray-400 mt-1">Directorio y expediente digital</p>
                    </div>
                </div>

                <!-- Cuadro 3: Cotizaciones en Seguimiento -->
                <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="flex items-center justify-between">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#FFF6ED] text-[#F79009]">
                            <svg class="size-6 text-[#F79009]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <span class="inline-flex h-6 w-fit shrink-0 items-center justify-center gap-1 rounded-lg bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                            Por Cerrar
                        </span>
                    </div>

                    <div class="mt-4">
                        <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">En Seguimiento</span>
                        <h4 class="mt-1 text-2xl sm:text-3xl font-extrabold text-gray-900">
                            {{ stats.pending_quotations || 0 }}
                        </h4>
                        <p class="text-xs text-gray-400 mt-1">De {{ stats.total_quotations }} cotizaciones emitidas</p>
                    </div>
                </div>

                <!-- Cuadro 4: Monto Cotizado -->
                <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="flex items-center justify-between">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#E8F8F0] text-[#12B76A]">
                            <svg class="size-6 text-[#12B76A]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <span class="inline-flex h-6 w-fit shrink-0 items-center justify-center gap-1 rounded-lg bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700">
                            MXN
                        </span>
                    </div>

                    <div class="mt-4">
                        <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Monto en Propuestas</span>
                        <h4 class="mt-1 text-2xl sm:text-3xl font-extrabold text-gray-900 truncate" :title="formatCurrency(stats.total_quoted_amount)">
                            {{ formatCurrency(stats.total_quoted_amount) }}
                        </h4>
                        <p class="text-xs text-gray-400 mt-1">Total de presupuestos activos</p>
                    </div>
                </div>
            </div>

            <!-- CENTRO DE OPERACIONES: ITINERARIO Y CITAS DE HOY -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden">
                <div class="p-5 sm:p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="size-10 rounded-xl bg-[#ECF3FF] text-[#465FFF] flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base sm:text-lg font-bold text-gray-900">
                                    Itinerario y Citas de Hoy
                                </h2>
                                <span class="rounded-full bg-[#ECF3FF] px-2.5 py-0.5 text-xs font-bold text-[#465FFF]">
                                    {{ today_appointments ? today_appointments.length : 0 }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">Visitas, reuniones y traslados asignados para la jornada</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a 
                            v-if="today_route_url" 
                            :href="today_route_url" 
                            target="_blank" 
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#12B76A] px-3 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-[#0e9a59] transition-colors"
                        >
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                            </svg>
                            <span>Ruta en Maps</span>
                        </a>

                        <Link 
                            :href="route('agenda.index')" 
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 shadow-theme-xs hover:bg-gray-50 transition-colors"
                        >
                            Ver Calendario Completo
                        </Link>
                    </div>
                </div>

                <!-- Lista de citas de hoy -->
                <div v-if="today_appointments && today_appointments.length > 0" class="divide-y divide-gray-100">
                    <div 
                        v-for="app in today_appointments" 
                        :key="app.id"
                        class="p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-gray-50/60 transition-colors"
                    >
                        <div class="flex items-start gap-3.5 min-w-0">
                            <!-- Horario Pill -->
                            <div class="rounded-xl bg-gray-100 px-3 py-2 text-center shrink-0 border border-gray-200/70">
                                <span class="block text-xs font-bold text-[#465FFF]">
                                    {{ formatTime(app.start_time) }}
                                </span>
                                <span class="block text-[10px] text-gray-500 font-medium">
                                    {{ formatTime(app.end_time) }}
                                </span>
                            </div>

                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-bold text-gray-900 truncate">
                                        {{ app.title }}
                                    </h4>
                                    <span v-if="app.assigned_user" class="rounded-md bg-purple-50 px-2 py-0.5 text-[11px] font-medium text-purple-700">
                                        {{ app.assigned_user.name }}
                                    </span>
                                </div>

                                <div v-if="app.client" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-600">
                                    <Link :href="route('clients.show', app.client.id)" class="font-semibold text-[#465FFF] hover:underline flex items-center gap-1">
                                        <svg class="size-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                        </svg>
                                        {{ app.client.razon_social }}
                                    </Link>

                                    <span v-if="getClientAddress(app.client)" class="text-gray-500 truncate max-w-sm">
                                        📍 {{ getClientAddress(app.client) }}
                                    </span>
                                </div>

                                <p v-if="app.description" class="text-xs text-gray-500 line-clamp-1 italic">
                                    "{{ app.description }}"
                                </p>
                            </div>
                        </div>

                        <!-- Acciones por Cita -->
                        <div class="flex items-center gap-2 shrink-0 self-end md:self-center">
                            <a 
                                v-if="app.client && getClientAddress(app.client)"
                                :href="getMapsUrl(app.client)"
                                target="_blank"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs font-semibold text-gray-700 transition-colors"
                                title="Navegar a la dirección con GPS"
                            >
                                <svg class="size-3.5 text-[#12B76A]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                Navegar
                            </a>

                            <Link 
                                v-if="app.client"
                                :href="route('clients.show', app.client.id)"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700 shadow-theme-xs transition-colors"
                            >
                                Ver Cliente
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Estado Vacío cuando no hay citas hoy -->
                <div v-else class="p-8 sm:p-12 text-center bg-gray-50/40">
                    <div class="size-14 rounded-2xl bg-[#ECF3FF] text-[#465FFF] mx-auto flex items-center justify-center mb-3">
                        <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-gray-900">No hay citas programadas para hoy</h3>
                    <p class="text-xs text-gray-500 max-w-sm mx-auto mt-1 mb-4">
                        Tu itinerario de hoy está despejado. Puedes programar visitas con clientes o revisar cotizaciones pendientes.
                    </p>
                    <Link 
                        :href="route('agenda.index')" 
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#465FFF] px-4 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] transition-colors"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Programar Cita en Calendario
                    </Link>
                </div>
            </div>

            <!-- SECCIONES RECIENTES (COTIZACIONES Y CLIENTES) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- RECENT QUOTATIONS -->
                <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden flex flex-col">
                    <div class="p-5 sm:p-6 border-b border-gray-100 flex justify-between items-center">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-gray-800">
                                Cotizaciones Recientes
                            </h2>
                            <p class="text-xs text-gray-500 mt-0.5">Seguimiento de presupuestos emitidos</p>
                        </div>
                        <Link :href="route('quotations.index')" class="text-xs font-semibold text-[#465FFF] hover:text-[#3641F5] hover:underline">
                            Ver todas
                        </Link>
                    </div>

                    <div v-if="recent_quotations && recent_quotations.length > 0">
                        <!-- Desktop Table -->
                        <div class="hidden sm:block overflow-x-auto">
                            <table class="w-full text-left whitespace-nowrap">
                                <thead class="bg-gray-50/75 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                    <tr>
                                        <th class="px-4 py-3">Folio</th>
                                        <th class="px-4 py-3">Cliente</th>
                                        <th class="px-4 py-3">Total</th>
                                        <th class="px-4 py-3 text-center">Estado</th>
                                        <th class="px-4 py-3 text-right">PDF</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-xs">
                                    <tr v-for="q in recent_quotations" :key="q.id" class="hover:bg-gray-50/60">
                                        <td class="px-4 py-3 font-semibold text-gray-900">
                                            {{ q.serie?.prefijo }}{{ String(q.folio).padStart(4, '0') }}
                                        </td>
                                        <td class="px-4 py-3 text-gray-700 max-w-[160px] truncate">
                                            {{ q.client?.razon_social }}
                                        </td>
                                        <td class="px-4 py-3 font-bold text-gray-900">
                                            {{ formatCurrency(q.total) }}
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <span 
                                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase"
                                                :class="{
                                                    'bg-blue-50 text-[#465FFF]': q.status === 'enviado',
                                                    'bg-green-50 text-green-700': q.status === 'aceptado',
                                                    'bg-red-50 text-red-700': q.status === 'rechazado',
                                                    'bg-gray-100 text-gray-600': q.status === 'borrador'
                                                }"
                                            >
                                                {{ q.status }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <Link :href="route('quotations.view', q.id)" target="_blank" class="inline-flex p-1.5 rounded-lg text-gray-500 hover:text-[#465FFF] hover:bg-gray-100 transition-colors" title="Ver cotización">
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile Cards -->
                        <div class="sm:hidden divide-y divide-gray-100">
                            <div v-for="q in recent_quotations" :key="q.id" class="p-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-gray-900">
                                            {{ q.serie?.prefijo }}{{ String(q.folio).padStart(4, '0') }}
                                        </span>
                                        <span 
                                            class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-semibold uppercase"
                                            :class="{
                                                'bg-blue-50 text-[#465FFF]': q.status === 'enviado',
                                                'bg-green-50 text-green-700': q.status === 'aceptado',
                                                'bg-red-50 text-red-700': q.status === 'rechazado',
                                                'bg-gray-100 text-gray-600': q.status === 'borrador'
                                            }"
                                        >
                                            {{ q.status }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-600 truncate mt-0.5">{{ q.client?.razon_social }}</p>
                                    <p class="text-xs font-bold text-[#465FFF] mt-0.5">{{ formatCurrency(q.total) }}</p>
                                </div>

                                <Link :href="route('quotations.view', q.id)" target="_blank" class="p-2 rounded-lg bg-gray-100 text-gray-600 hover:text-[#465FFF]">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </Link>
                            </div>
                        </div>
                    </div>
                    <div v-else class="p-10 text-center text-sm text-gray-400">
                        No hay cotizaciones recientes para mostrar
                    </div>
                </div>

                <!-- RECENT CLIENTS -->
                <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden flex flex-col">
                    <div class="p-5 sm:p-6 border-b border-gray-100 flex justify-between items-center">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-gray-800">
                                Clientes Recientes
                            </h2>
                            <p class="text-xs text-gray-500 mt-0.5">Últimos clientes incorporados al directorio</p>
                        </div>
                        <Link :href="route('clients.index')" class="text-xs font-semibold text-[#465FFF] hover:text-[#3641F5] hover:underline">
                            Ver todos
                        </Link>
                    </div>

                    <div class="divide-y divide-gray-100">
                        <Link 
                            v-for="c in recent_clients" 
                            :key="c.id" 
                            :href="route('clients.show', c.id)" 
                            class="p-4 sm:p-5 flex items-center justify-between hover:bg-gray-50/60 transition-colors group"
                        >
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="size-10 sm:size-11 rounded-xl bg-gray-100 text-gray-800 flex items-center justify-center font-bold text-sm group-hover:bg-[#ECF3FF] group-hover:text-[#465FFF] transition-colors shrink-0">
                                    {{ c.razon_social.charAt(0) }}
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-xs sm:text-sm font-semibold text-gray-800 group-hover:text-[#465FFF] transition-colors truncate">
                                        {{ c.razon_social }}
                                    </h4>
                                    <p class="text-xs text-gray-400 mt-0.5">RFC: {{ c.rfc }}</p>
                                </div>
                            </div>
                            <svg class="size-4 text-gray-300 group-hover:text-[#465FFF] transition-all transform group-hover:translate-x-1 shrink-0 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </Link>
                        <div v-if="recent_clients.length === 0" class="p-10 text-center text-sm text-gray-400">
                            Sin clientes recientes
                        </div>
                    </div>
                </div>
            </div>

            <!-- SHORTCUTS CARDS -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <Link 
                    v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                    :href="route('products.index')" 
                    class="p-4 sm:p-5 bg-white border border-gray-200 rounded-2xl flex flex-col items-center gap-2 hover:shadow-theme-md transition-all text-center shadow-theme-xs group"
                >
                    <div class="p-2.5 rounded-xl bg-gray-100 text-gray-700 group-hover:bg-[#ECF3FF] group-hover:text-[#465FFF] transition-colors">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <span class="text-xs font-semibold text-gray-700 group-hover:text-[#465FFF]">Productos</span>
                </Link>

                <Link 
                    :href="route('company.edit')" 
                    class="p-4 sm:p-5 bg-white border border-gray-200 rounded-2xl flex flex-col items-center gap-2 hover:shadow-theme-md transition-all text-center shadow-theme-xs group"
                >
                    <div class="p-2.5 rounded-xl bg-gray-100 text-gray-700 group-hover:bg-[#ECF3FF] group-hover:text-[#465FFF] transition-colors">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <span class="text-xs font-semibold text-gray-700 group-hover:text-[#465FFF]">Empresa</span>
                </Link>

                <Link 
                    :href="route('series.index')" 
                    class="p-4 sm:p-5 bg-white border border-gray-200 rounded-2xl flex flex-col items-center gap-2 hover:shadow-theme-md transition-all text-center shadow-theme-xs group"
                >
                    <div class="p-2.5 rounded-xl bg-gray-100 text-gray-700 group-hover:bg-[#ECF3FF] group-hover:text-[#465FFF] transition-colors">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                        </svg>
                    </div>
                    <span class="text-xs font-semibold text-gray-700 group-hover:text-[#465FFF]">Series / Folios</span>
                </Link>

                <Link 
                    :href="route('profile.edit')" 
                    class="p-4 sm:p-5 bg-white border border-gray-200 rounded-2xl flex flex-col items-center gap-2 hover:shadow-theme-md transition-all text-center shadow-theme-xs group"
                >
                    <div class="p-2.5 rounded-xl bg-gray-100 text-gray-700 group-hover:bg-[#ECF3FF] group-hover:text-[#465FFF] transition-colors">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <span class="text-xs font-semibold text-gray-700 group-hover:text-[#465FFF]">Mi Perfil</span>
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
