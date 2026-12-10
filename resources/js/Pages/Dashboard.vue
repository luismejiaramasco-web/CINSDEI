<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';
import AppButton from '@/Components/AppButton.vue';
import AppSearchableSelect from '@/Components/AppSearchableSelect.vue';

const props = defineProps({
    stats: Object,
    today_appointments: Array,
    today_route_url: String,
    clients_list: Array,
    recent_clients: Array,
});

const greeting = ref('');
const activeOperationTab = ref('itinerario'); // 'itinerario' | 'notarapida'
const searchQuery = ref('');

// Formulario de Nota Rápida
const quickNoteForm = useForm({
    content: '',
});
const quickNoteClientId = ref('');

onMounted(() => {
    const hour = new Date().getHours();
    if (hour < 12) greeting.value = '¡Buenos días';
    else if (hour < 19) greeting.value = '¡Buenas tardes';
    else greeting.value = '¡Buenas noches';
});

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

// Guardar Nota Rápida en la Bitácora del Afiliado
const submitQuickNote = () => {
    if (!quickNoteClientId.value) {
        alert('Por favor selecciona un afiliado de la lista');
        return;
    }
    quickNoteForm.post(route('clients.comments.store', quickNoteClientId.value), {
        preserveScroll: true,
        onSuccess: () => {
            quickNoteForm.reset();
            quickNoteClientId.value = '';
            alert('Nota guardada exitosamente en la bitácora del afiliado');
        }
    });
};

// Resultados de búsqueda en vivo (OmniSearch)
const searchResults = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q || q.length < 2) return null;

    const matchedClients = (props.clients_list || []).filter(c => 
        (c.razon_social && c.razon_social.toLowerCase().includes(q)) ||
        (c.rfc && c.rfc.toLowerCase().includes(q))
    ).slice(0, 5);

    return {
        clients: matchedClients,
        total: matchedClients.length
    };
});
</script>

<template>
    <Head title="Panel de Control - CINSDEI" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- HEADER OPERATIVO -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        {{ greeting }}, {{ $page.props.auth.user.name }}
                    </h1>
                    <p class="text-sm text-gray-500 mt-0.5">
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
                        :href="route('clients.create')" 
                        variant="secondary"
                        class="w-full sm:w-auto text-xs sm:text-sm"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        Nuevo Afiliado
                    </AppButton>
                </div>
            </div>

            <!-- BUSCADOR INTELIGENTE EN VIVO (OMNI-SEARCH) -->
            <div class="relative">
                <div class="relative flex h-12 w-full items-center rounded-2xl border border-gray-300 bg-white px-4 shadow-theme-xs focus-within:border-[#465FFF] focus-within:ring-3 focus-within:ring-[#465FFF]/10 transition-all">
                    <svg class="size-5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input 
                        v-model="searchQuery" 
                        type="text" 
                        placeholder="Buscador rápido: escribe nombre de afiliado o RFC..."
                        class="h-full w-full bg-transparent ps-3 pe-8 text-sm text-gray-800 placeholder:text-gray-400 border-none focus:ring-0 focus:outline-none"
                    />
                    <button 
                        v-if="searchQuery" 
                        @click="searchQuery = ''" 
                        class="text-gray-400 hover:text-gray-600 text-sm font-bold p-1"
                        title="Limpiar búsqueda"
                    >
                        ✕
                    </button>
                </div>

                <!-- Panel Flotante de Resultados de Búsqueda -->
                <div 
                    v-if="searchResults" 
                    class="absolute left-0 right-0 top-14 z-30 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-lg divide-y divide-gray-100 max-h-96 overflow-y-auto"
                >
                    <div v-if="searchResults.total === 0" class="py-6 text-center text-xs text-gray-400">
                        No se encontraron afiliados que coincidan con "{{ searchQuery }}"
                    </div>

                    <!-- Afiliados Encontrados -->
                    <div v-if="searchResults.clients.length > 0" class="space-y-2">
                        <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block">Afiliados</span>
                        <div 
                            v-for="c in searchResults.clients" 
                            :key="'sc-' + c.id"
                            class="flex items-center justify-between p-2 rounded-xl hover:bg-gray-50 gap-2"
                        >
                            <div class="min-w-0">
                                <span class="text-xs font-bold text-gray-800 block truncate">{{ c.razon_social }}</span>
                                <span class="text-[11px] text-gray-400 font-mono">RFC: {{ c.rfc }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <Link 
                                    :href="route('clients.show', c.id)" 
                                    @click="searchQuery = ''"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#ECF3FF] text-[11px] font-semibold text-[#465FFF] hover:bg-[#d8e6ff]"
                                >
                                    Ver Expediente
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CUADROS DE MÉTRICAS (TAILADMIN v2) -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6">
                <!-- Citas Hoy -->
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
                            {{ stats.today_appointments > 0 ? 'Hoy' : 'Al día' }}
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

                <!-- Afiliados -->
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
                        <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Afiliados Activos</span>
                        <h4 class="mt-1 text-2xl sm:text-3xl font-extrabold text-gray-900">
                            {{ stats.total_clients }}
                        </h4>
                        <p class="text-xs text-gray-400 mt-1">Directorio y expediente digital</p>
                    </div>
                </div>
            </div>

            <!-- TABLERO MULTITAREA OPERATIVO (INNOVADOR Y DE UTILIDAD DIARIA) -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden">
                <!-- Selector de Pestañas Operativas -->
                <div class="p-3 sm:p-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3 bg-gray-50/50">
                    <div class="flex rounded-xl bg-gray-200/80 p-1 w-full sm:w-auto">
                        <button 
                            type="button"
                            @click="activeOperationTab = 'itinerario'"
                            class="flex-1 sm:flex-none px-3.5 py-2 text-xs font-bold rounded-lg transition-all flex items-center justify-center gap-1.5"
                            :class="activeOperationTab === 'itinerario' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                        >
                            <svg class="size-4" :class="activeOperationTab === 'itinerario' ? 'text-[#465FFF]' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Itinerario Hoy
                            <span v-if="today_appointments?.length" class="px-1.5 py-0.2 rounded-full text-[10px] bg-[#ECF3FF] text-[#465FFF] font-bold">
                                {{ today_appointments.length }}
                            </span>
                        </button>

                        <button 
                            type="button"
                            @click="activeOperationTab = 'notarapida'"
                            class="flex-1 sm:flex-none px-3.5 py-2 text-xs font-bold rounded-lg transition-all flex items-center justify-center gap-1.5"
                            :class="activeOperationTab === 'notarapida' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                        >
                            <svg class="size-4" :class="activeOperationTab === 'notarapida' ? 'text-purple-600' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Nota Rápida
                        </button>
                    </div>

                    <div v-if="activeOperationTab === 'itinerario' && today_route_url" class="hidden sm:block">
                        <a 
                            :href="today_route_url" 
                            target="_blank" 
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#12B76A] text-xs font-semibold text-white shadow-theme-xs hover:bg-[#0e9a59] transition-colors"
                        >
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                            </svg>
                            <span>Abrir Mapa GPS</span>
                        </a>
                    </div>
                </div>

                <!-- CONTENIDO PESTAÑA 1: ITINERARIO DE HOY -->
                <div v-if="activeOperationTab === 'itinerario'">
                    <div v-if="today_appointments && today_appointments.length > 0" class="divide-y divide-gray-100">
                        <div 
                            v-for="app in today_appointments" 
                            :key="app.id"
                            class="p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-gray-50/60 transition-colors"
                        >
                            <div class="flex items-start gap-3.5 min-w-0">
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
                                    Ver Afiliado
                                </Link>
                            </div>
                        </div>
                    </div>

                    <div v-else class="p-8 sm:p-12 text-center bg-gray-50/30">
                        <div class="size-12 rounded-2xl bg-[#ECF3FF] text-[#465FFF] mx-auto flex items-center justify-center mb-2.5">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-gray-800">No tienes citas programadas para hoy</h3>
                        <p class="text-xs text-gray-500 max-w-sm mx-auto mt-1 mb-3">
                            Tu itinerario está despejado hoy. Puedes programar visitas para mantener activa tu cartera.
                        </p>
                        <Link 
                            :href="route('agenda.index')" 
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#465FFF] px-3.5 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] transition-colors"
                        >
                            + Programar Cita
                        </Link>
                    </div>
                </div>

                <!-- CONTENIDO PESTAÑA 3: NOTA RÁPIDA EN BITÁCORA -->
                <div v-if="activeOperationTab === 'notarapida'" class="p-4 sm:p-6 bg-white space-y-4 max-w-2xl mx-auto">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Registrar Nota Rápida en Bitácora</h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Guarda acuerdos, llamadas o pendientes directamente en el expediente del afiliado sin salir del Dashboard.
                        </p>
                    </div>

                    <form @submit.prevent="submitQuickNote" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Afiliado Receptor *</label>
                            <AppSearchableSelect 
                                v-model="quickNoteClientId"
                                :options="clients_list"
                                labelProp="razon_social"
                                valueProp="id"
                                placeholder="Busca por empresa o RFC..."
                                :searchColumns="[{ label: 'Razón Social', key: 'razon_social' }, { label: 'RFC', key: 'rfc' }]"
                                modalTitle="Seleccionar Afiliado"
                                required
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Nota o Resumen de la Interacción *</label>
                            <textarea 
                                v-model="quickNoteForm.content" 
                                rows="3" 
                                placeholder="Ej: Se habló con el director de compras. Acordamos enviar propuesta técnica revisada el viernes..."
                                class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10 resize-none"
                                required
                            ></textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-1">
                            <button 
                                type="button" 
                                @click="quickNoteForm.reset(); quickNoteClientId = ''"
                                class="px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors"
                            >
                                Limpiar
                            </button>
                            <button 
                                type="submit" 
                                :disabled="!quickNoteClientId || !quickNoteForm.content || quickNoteForm.processing"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#465FFF] text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50 transition-colors"
                            >
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>{{ quickNoteForm.processing ? 'Guardando...' : 'Guardar en Bitácora' }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- TABLAS Y SECCIONES RECIENTES -->
            <div>
                <!-- RECENT CLIENTS -->
                <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden flex flex-col">
                    <div class="p-5 sm:p-6 border-b border-gray-100 flex justify-between items-center">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-gray-800">
                                Afiliados Recientes
                            </h2>
                            <p class="text-xs text-gray-500 mt-0.5">Últimos afiliados incorporados al directorio</p>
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
                            Sin afiliados recientes
                        </div>
                    </div>
                </div>
            </div>

            <!-- SHORTCUTS CARDS -->
            <div class="grid grid-cols-2 gap-4">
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
