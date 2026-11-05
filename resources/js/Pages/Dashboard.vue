<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import AppButton from '@/Components/AppButton.vue';

const props = defineProps({
    stats: Object,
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
    return new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(value);
};
</script>

<template>
    <Head title="Panel de Control - AgendaSipNet" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- HEADER DASHBOARD ESTILO TAILADMIN v2 -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        {{ greeting }}, {{ $page.props.auth.user.name }}
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Resumen general y control operativo de AgendaSipNet
                    </p>
                </div>
                
                <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
                    <AppButton 
                        v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                        :href="route('quotations.create')" 
                        variant="primary"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Generar Cotización
                    </AppButton>
                    <AppButton 
                        :href="route('clients.create')" 
                        variant="secondary"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        Nuevo Cliente
                    </AppButton>
                </div>
            </div>

            <!-- CUADROS / METRIC CARDS OFICIALES DE TAILADMIN v2 -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-4">
                <!-- Cuadro 1: Clientes (TailAdmin Customers Metric) -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 text-gray-800">
                        <svg class="size-6 text-gray-800" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <path d="M14.109 5.104a2.947 2.947 0 11.001 5.39m1.687 2.727c3.802.224 5.024 2.788 5.416 4.47.186.797-.47 1.458-1.289 1.458H17.59m-5.839-11.35a2.947 2.947 0 11-5.894 0 2.947 2.947 0 015.894 0zM8.75 13.205c4.234 0 5.554 2.726 5.964 4.486.186.797-.47 1.458-1.29 1.458H4.076c-.818 0-1.475-.662-1.29-1.458.411-1.76 1.73-4.486 5.964-4.486z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>

                    <div class="mt-5 flex items-end justify-between">
                        <div>
                            <span class="text-sm text-gray-500">Total Clientes</span>
                            <h4 class="mt-2 text-2xl font-bold text-gray-800">
                                {{ stats.total_clients }}
                            </h4>
                        </div>
                        <span class="inline-flex h-6 w-fit shrink-0 items-center justify-center gap-1 rounded-lg bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-600">
                            Activos
                        </span>
                    </div>
                </div>

                <!-- Cuadro 2: Cotizaciones (TailAdmin Orders Metric) -->
                <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 text-gray-800">
                        <svg class="size-6 text-gray-800" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <path d="M12 21.072V11.029m0 0c-.23 0-.46-.053-.67-.159m.67.159c.23 0 .46-.053.671-.159m0 0a1.5 1.5 0 01-1.341 0m1.341 0l7.55-3.774M11.33 10.87L3.78 7.096m16.441 0a1.499 1.499 0 00-.592-.533L12.67 3.084a1.5 1.5 0 00-1.341 0L4.372 6.563c-.247.123-.45.309-.592.533m16.441 0a1.5 1.5 0 01.237.808v8.19a1.5 1.5 0 01-.83 1.341l-6.957 3.479a1.5 1.5 0 01-1.341 0l-6.958-3.479a1.5 1.5 0 01-.829-1.342V7.904c0-.292.085-.571.237-.808" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>

                    <div class="mt-5 flex items-end justify-between">
                        <div>
                            <span class="text-sm text-gray-500">Cotizaciones</span>
                            <h4 class="mt-2 text-2xl font-bold text-gray-800">
                                {{ stats.total_quotations }}
                            </h4>
                        </div>
                        <span class="inline-flex h-6 w-fit shrink-0 items-center justify-center gap-1 rounded-lg bg-[#ECF3FF] px-2.5 py-0.5 text-xs font-medium text-[#465FFF]">
                            Emitidas
                        </span>
                    </div>
                </div>

                <!-- Cuadro 3: Productos -->
                <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 text-gray-800">
                        <svg class="size-6 text-gray-800" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>

                    <div class="mt-5 flex items-end justify-between">
                        <div>
                            <span class="text-sm text-gray-500">Productos</span>
                            <h4 class="mt-2 text-2xl font-bold text-gray-800">
                                {{ stats.total_products }}
                            </h4>
                        </div>
                        <span class="inline-flex h-6 w-fit shrink-0 items-center justify-center gap-1 rounded-lg bg-purple-50 px-2.5 py-0.5 text-xs font-medium text-purple-600">
                            Catálogo
                        </span>
                    </div>
                </div>

                <!-- Cuadro 4: Monto Cotizado -->
                <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 text-gray-800">
                        <svg class="size-6 text-gray-800" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>

                    <div class="mt-5 flex items-end justify-between">
                        <div>
                            <span class="text-sm text-gray-500">Total Cotizado</span>
                            <h4 class="mt-2 text-2xl font-bold text-gray-800 truncate max-w-[150px]" :title="formatCurrency(stats.total_quoted_amount)">
                                {{ formatCurrency(stats.total_quoted_amount) }}
                            </h4>
                        </div>
                        <span class="inline-flex h-6 w-fit shrink-0 items-center justify-center gap-1 rounded-lg bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-600">
                            MXN
                        </span>
                    </div>
                </div>
            </div>

            <!-- TABLAS Y SECCIONES RECIENTES -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- RECENT QUOTATIONS -->
                <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden flex flex-col">
                    <div class="p-5 sm:p-6 border-b border-gray-100 flex justify-between items-center">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-gray-800">
                                Cotizaciones Recientes
                            </h2>
                            <p class="text-xs text-gray-500 mt-0.5">Últimos movimientos registrados</p>
                        </div>
                        <Link :href="route('quotations.index')" class="text-xs font-semibold text-[#465FFF] hover:text-[#3641F5] hover:underline">
                            Ver todas
                        </Link>
                    </div>

                    <div v-if="recent_quotations && recent_quotations.length > 0">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left whitespace-nowrap">
                                <thead>
                                    <tr>
                                        <th>Folio</th>
                                        <th>Cliente</th>
                                        <th>Total</th>
                                        <th class="text-center">Estado</th>
                                        <th class="text-right">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="q in recent_quotations" :key="q.id">
                                        <td class="font-semibold text-gray-900">
                                            {{ q.serie?.prefijo }}{{ String(q.folio).padStart(4, '0') }}
                                        </td>
                                        <td class="text-gray-600 max-w-[180px] truncate">
                                            {{ q.client?.razon_social }}
                                        </td>
                                        <td class="font-medium text-gray-900">
                                            {{ formatCurrency(q.total) }}
                                        </td>
                                        <td class="text-center">
                                            <span 
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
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
                                        <td class="text-right">
                                            <Link :href="route('quotations.view', q.id)" target="_blank" class="inline-flex p-1.5 rounded-lg text-gray-500 hover:text-[#465FFF] hover:bg-gray-100 transition-colors">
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
                            <p class="text-xs text-gray-500 mt-0.5">Últimos clientes incorporados</p>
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
                            class="p-4 sm:p-5 flex items-center justify-between hover:bg-gray-50 transition-colors group"
                        >
                            <div class="flex items-center gap-4">
                                <div class="size-11 rounded-xl bg-gray-100 text-gray-800 flex items-center justify-center font-bold text-sm group-hover:bg-[#ECF3FF] group-hover:text-[#465FFF] transition-colors">
                                    {{ c.razon_social.charAt(0) }}
                                </div>
                                <div>
                                    <h4 class="text-sm font-semibold text-gray-800 group-hover:text-[#465FFF] transition-colors">
                                        {{ c.razon_social }}
                                    </h4>
                                    <p class="text-xs text-gray-400 mt-0.5">RFC: {{ c.rfc }}</p>
                                </div>
                            </div>
                            <svg class="size-4 text-gray-300 group-hover:text-[#465FFF] transition-all transform group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                    class="p-5 bg-white border border-gray-200 rounded-2xl flex flex-col items-center gap-2 hover:shadow-theme-md transition-all text-center shadow-theme-xs group"
                >
                    <div class="p-2.5 rounded-xl bg-gray-100 text-gray-700 group-hover:bg-[#ECF3FF] group-hover:text-[#465FFF] transition-colors">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <span class="text-xs font-medium text-gray-700 group-hover:text-[#465FFF]">Productos</span>
                </Link>

                <Link 
                    :href="route('company.edit')" 
                    class="p-5 bg-white border border-gray-200 rounded-2xl flex flex-col items-center gap-2 hover:shadow-theme-md transition-all text-center shadow-theme-xs group"
                >
                    <div class="p-2.5 rounded-xl bg-gray-100 text-gray-700 group-hover:bg-[#ECF3FF] group-hover:text-[#465FFF] transition-colors">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <span class="text-xs font-medium text-gray-700 group-hover:text-[#465FFF]">Empresa</span>
                </Link>

                <Link 
                    :href="route('series.index')" 
                    class="p-5 bg-white border border-gray-200 rounded-2xl flex flex-col items-center gap-2 hover:shadow-theme-md transition-all text-center shadow-theme-xs group"
                >
                    <div class="p-2.5 rounded-xl bg-gray-100 text-gray-700 group-hover:bg-[#ECF3FF] group-hover:text-[#465FFF] transition-colors">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                        </svg>
                    </div>
                    <span class="text-xs font-medium text-gray-700 group-hover:text-[#465FFF]">Series / Folios</span>
                </Link>

                <Link 
                    :href="route('profile.edit')" 
                    class="p-5 bg-white border border-gray-200 rounded-2xl flex flex-col items-center gap-2 hover:shadow-theme-md transition-all text-center shadow-theme-xs group"
                >
                    <div class="p-2.5 rounded-xl bg-gray-100 text-gray-700 group-hover:bg-[#ECF3FF] group-hover:text-[#465FFF] transition-colors">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <span class="text-xs font-medium text-gray-700 group-hover:text-[#465FFF]">Mi Perfil</span>
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
