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
    <Head title="Panel de Control" />

    <AuthenticatedLayout>
        <div class="min-h-screen py-8 px-4 sm:px-6 lg:px-8">
            <div class="max-w-7xl mx-auto flex flex-col gap-10 text-left">
                
                <!-- HEADER DASHBOARD -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6 animate-fade-in">
                    <div class="flex items-center gap-4">
                        <div class="w-2 h-10 bg-red-600 rounded-full shadow-[0_0_10px_rgba(227,6,19,0.3)]"></div>
                        <div>
                            <h2 class="text-2xl sm:text-3xl font-black text-slate-950 tracking-tighter transition-colors">
                                {{ greeting }}, {{ $page.props.auth.user.name }}!
                            </h2>
                            <p class="text-[10px] font-black text-slate-500 mt-1 tracking-[0.2em]">
                                Resumen ejecutivo de operaciones industriales actuales
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap gap-3 w-full sm:w-auto">
                        <AppButton v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                                   :href="route('quotations.create')" variant="primary" class="flex-1 sm:flex-none justify-center py-2.5 px-6 font-black text-[11px] tracking-widest bg-[#0091DA]">
                            <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                            Generar Cotización
                        </AppButton>
                        <AppButton :href="route('clients.create')" variant="danger" class="flex-1 sm:flex-none justify-center py-2.5 px-6 font-black text-[11px] tracking-widest shadow-lg shadow-red-500/10">
                            <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                            Nuevo Cliente
                        </AppButton>
                    </div>
                </div>

                <!-- STATS CARDS -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 animate-fade-in" style="animation-delay: 0.1s;">
                    <!-- Clientes -->
                    <div class="bg-white p-7 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-xl hover:border-blue-100 transition-all cursor-default">
                        <div class="w-16 h-16 rounded-2xl bg-blue-50 flex items-center justify-center text-[#0091DA] group-hover:bg-[#0091DA] group-hover:text-white transition-all transform group-hover:rotate-3 shadow-sm">
                            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                        </div>
                        <div>
                            <div class="text-[10px] font-black text-slate-400 tracking-widest">Total Clientes</div>
                            <div class="text-3xl font-black text-slate-900 leading-none transition-colors">{{ stats.total_clients }}</div>
                        </div>
                    </div>

                    <!-- Cotizaciones -->
                    <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                         class="bg-white p-7 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-xl hover:border-red-100 transition-all cursor-default">
                        <div class="w-16 h-16 rounded-2xl bg-red-50 flex items-center justify-center text-[#E30613] group-hover:bg-[#E30613] group-hover:text-white transition-all transform group-hover:-rotate-3 shadow-sm">
                            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        </div>
                        <div>
                            <div class="text-[10px] font-black text-slate-400 tracking-widest">Cotizaciones</div>
                            <div class="text-3xl font-black text-slate-900 leading-none transition-colors">{{ stats.total_quotations }}</div>
                        </div>
                    </div>

                    <!-- Productos -->
                    <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                         class="bg-white p-7 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-xl hover:border-green-100 transition-all cursor-default">
                        <div class="w-16 h-16 rounded-2xl bg-green-50 flex items-center justify-center text-[#84BD00] group-hover:bg-[#84BD00] group-hover:text-white transition-all transform group-hover:rotate-3 shadow-sm">
                            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                        </div>
                        <div>
                            <div class="text-[10px] font-black text-slate-400 tracking-widest">Productos</div>
                            <div class="text-3xl font-black text-slate-900 leading-none transition-colors">{{ stats.total_products }}</div>
                        </div>
                    </div>

                    <!-- Monto Total -->
                    <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                         class="bg-white p-7 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-xl hover:border-yellow-100 transition-all cursor-default">
                        <div class="w-16 h-16 rounded-2xl bg-yellow-50 flex items-center justify-center text-[#FFC20E] group-hover:bg-[#FFC20E] group-hover:text-white transition-all transform group-hover:-rotate-3 shadow-sm">
                            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                        <div>
                            <div class="text-[10px] font-black text-slate-400 tracking-widest">Total Cotizado</div>
                            <div class="text-xl font-black text-slate-900 leading-tight transition-colors">{{ formatCurrency(stats.total_quoted_amount) }}</div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 animate-fade-up" style="animation-delay: 0.2s;">
                    <!-- RECENT QUOTATIONS -->
                    <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                         class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
                        <div class="h-1.5 w-full bg-gradient-to-r from-red-600 via-red-400 to-red-600"></div>
                        <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                            <h3 class="text-xs font-black text-slate-950 tracking-widest flex items-center gap-3">
                                <span class="w-2.5 h-2.5 rounded-full bg-red-600 shadow-[0_0_8px_rgba(227,6,19,0.5)]"></span>
                                Cotizaciones Recientes
                            </h3>
                        </div>
                        <div v-if="recent_quotations && recent_quotations.length > 0">
                            <!-- DESKTOP TABLE -->
                            <div class="hidden md:block overflow-x-auto">
                                <table class="w-full text-left whitespace-nowrap">
                                    <thead class="bg-slate-50 text-[9px] uppercase font-black text-slate-400 tracking-widest border-b border-slate-100">
                                        <tr>
                                            <th class="px-6 py-4">Folio ID</th>
                                            <th class="px-6 py-4 text-center">Estado</th>
                                            <th class="px-6 py-4">Razón Social Cliente</th>
                                            <th class="px-6 py-4">Total Bruto</th>
                                            <th class="px-6 py-4 text-right pr-6">PDF</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr v-for="q in recent_quotations" :key="q.id" class="group hover:bg-slate-50/80 transition-all duration-150 border-l-4 border-transparent hover:border-l-red-600">
                                            <td class="px-6 py-4 font-black text-slate-950 uppercase text-xs">{{ q.serie?.prefijo }}{{ String(q.folio).padStart(4, '0') }}</td>
                                            <td class="px-6 py-4 text-center">
                                                <span class="px-2 py-0.5 rounded-md font-black text-[8px] uppercase border"
                                                      :class="{
                                                          'bg-blue-50 border-blue-200 text-[#0091DA]': q.status === 'enviado',
                                                          'bg-green-50 border-green-200 text-[#84BD00]': q.status === 'aceptado',
                                                          'bg-red-50 border-red-200 text-[#E30613]': q.status === 'rechazado',
                                                          'bg-slate-100 border-slate-200 text-slate-400': q.status === 'borrador'
                                                      }">
                                                    {{ q.status }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 font-bold text-slate-600 max-w-[200px] truncate text-[10px] uppercase">{{ q.client?.razon_social }}</td>
                                            <td class="px-6 py-4 font-black text-[#84BD00] text-xs">{{ formatCurrency(q.total) }}</td>
                                            <td class="px-6 py-4 text-right pr-6">
                                                <Link :href="route('quotations.view', q.id)" target="_blank" class="p-2 rounded-lg bg-slate-100 text-slate-500 hover:bg-[#0091DA] hover:text-white transition-all inline-block">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                </Link>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- MOBILE CARDS -->
                            <div class="md:hidden divide-y divide-slate-100">
                                <div v-for="q in recent_quotations" :key="q.id" class="p-4 space-y-3 hover:bg-slate-50 transition-colors">
                                    <div class="flex justify-between items-center">
                                        <p class="text-[10px] font-black text-slate-900 uppercase tracking-tighter">{{ q.serie?.prefijo }}{{ String(q.folio).padStart(4, '0') }}</p>
                                        <span class="px-2 py-0.5 rounded-md font-black text-[8px] uppercase border"
                                              :class="{
                                                  'bg-blue-50 border-blue-200 text-[#0091DA]': q.status === 'enviado',
                                                  'bg-green-50 border-green-200 text-[#84BD00]': q.status === 'aceptado',
                                                  'bg-red-50 border-red-200 text-[#E30613]': q.status === 'rechazado',
                                                  'bg-slate-100 border-slate-200 text-slate-400': q.status === 'borrador'
                                              }">
                                            {{ q.status }}
                                        </span>
                                    </div>
                                    <p class="text-[10px] font-bold text-slate-500 uppercase truncate">{{ q.client?.razon_social }}</p>
                                    <div class="flex justify-between items-center">
                                        <span class="text-xs font-black text-[#84BD00]">{{ formatCurrency(q.total) }}</span>
                                        <Link :href="route('quotations.view', q.id)" target="_blank" class="text-[10px] font-black text-[#0091DA] hover:underline uppercase tracking-widest">Ver Visor</Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div v-else class="p-14 text-center text-slate-300 font-black uppercase text-[10px] tracking-widest italic">
                            No hay historial de cotizaciones disponible
                        </div>
                    </div>

                    <!-- RECENT CLIENTS -->
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
                        <div class="h-1.5 w-full bg-gradient-to-r from-blue-600 via-blue-400 to-blue-600"></div>
                        <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                            <h3 class="text-xs font-black text-slate-950 tracking-widest flex items-center gap-3">
                                <span class="w-2.5 h-2.5 rounded-full bg-blue-600 shadow-[0_0_8px_rgba(0,145,218,0.5)]"></span>
                                Clientes Recientes
                            </h3>
                            <Link :href="route('clients.index')" class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-[10px] font-black text-[#0091DA] hover:bg-[#0091DA] hover:text-white hover:border-[#0091DA] transition-all tracking-tighter">Ver Todos</Link>
                        </div>
                        <div class="divide-y divide-slate-50">
                            <Link v-for="c in recent_clients" :key="c.id" :href="route('clients.show', c.id)" class="p-5 flex items-center justify-between hover:bg-slate-50/80 transition-all group">
                                <div class="flex items-center gap-5">
                                    <div class="h-12 w-12 rounded-2xl bg-blue-50 text-[#0091DA] flex items-center justify-center font-black group-hover:bg-[#0091DA] group-hover:text-white shadow-sm transition-all transform group-hover:rotate-6">
                                        {{ c.razon_social.charAt(0) }}
                                    </div>
                                    <div>
                                        <div class="text-xs font-black text-slate-950 group-hover:text-[#0091DA] transition-colors leading-tight">{{ c.razon_social }}</div>
                                        <div class="text-[9px] font-black text-slate-400 tracking-wider mt-0.5">{{ c.rfc }}</div>
                                    </div>
                                </div>
                                <svg class="w-5 h-5 text-slate-200 group-hover:text-[#0091DA] transition-all transform group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M9 5l7 7-7 7" /></svg>
                            </Link>
                            <div v-if="recent_clients.length === 0" class="p-14 text-center text-slate-300 font-black uppercase text-[10px] tracking-widest">Sin registros recientes</div>
                        </div>
                    </div>
                </div>

                <!-- QUICK SHORTCUTS -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 animate-fade-in" style="animation-delay: 0.4s;">
                    <Link v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                          :href="route('products.index')" class="p-5 bg-white border border-slate-100 rounded-2xl flex flex-col items-center gap-3 hover:shadow-xl hover:-translate-y-1.5 transition-all group text-center shadow-sm">
                        <div class="text-[#84BD00] bg-green-50 p-2.5 rounded-xl group-hover:bg-[#84BD00] group-hover:text-white transition-all shadow-sm"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" /></svg></div>
                        <span class="text-[10px] font-black tracking-widest text-slate-600">Catálogo Productos</span>
                    </Link>
                    <Link :href="route('company.edit')" class="p-5 bg-white border border-slate-100 rounded-2xl flex flex-col items-center gap-3 hover:shadow-xl hover:-translate-y-1.5 transition-all group text-center shadow-sm">
                        <div class="text-slate-600 bg-slate-50 p-2.5 rounded-xl group-hover:bg-slate-950 transition-all shadow-sm"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg></div>
                        <span class="text-[10px] font-black tracking-widest text-slate-600">Configuración Empresa</span>
                    </Link>
                    <Link :href="route('series.index')" class="p-5 bg-white border border-slate-100 rounded-2xl flex flex-col items-center gap-3 hover:shadow-xl hover:-translate-y-1.5 transition-all group text-center shadow-sm">
                        <div class="text-orange-600 bg-orange-50 p-2.5 rounded-xl group-hover:bg-orange-600 group-hover:text-white transition-all shadow-sm"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg></div>
                        <span class="text-[10px] font-black tracking-widest text-slate-600">Series y Folios</span>
                    </Link>
                    <Link :href="route('profile.edit')" class="p-5 bg-white border border-slate-100 rounded-2xl flex flex-col items-center gap-3 hover:shadow-xl hover:-translate-y-1.5 transition-all group text-center shadow-sm">
                        <div class="text-purple-600 bg-purple-50 p-2.5 rounded-xl group-hover:bg-purple-600 group-hover:text-white transition-all shadow-sm"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg></div>
                        <span class="text-[10px] font-black tracking-widest text-slate-600">Mi Perfil</span>
                    </Link>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.animate-fade-in { animation: fadeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
.animate-fade-up { animation: fadeInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }

@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>