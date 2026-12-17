<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import AppModal from '@/Components/AppModal.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import debounce from 'lodash/debounce';

const props = defineProps({
    clients: Object,
    filters: Object
});

const search = ref(props.filters.search || '');
const sortField = ref(props.filters.sort || 'clave');
const sortDirection = ref(props.filters.direction || 'asc');

const applyFilters = () => {
    router.get(
        route('clients.index'),
        {
            search: search.value,
            sort: sortField.value,
            direction: sortDirection.value,
        },
        { preserveState: true, replace: true }
    );
};

const sortValue = computed({
    get: () => `${sortField.value}:${sortDirection.value}`,
    set: (val) => {
        const [field, dir] = String(val).split(':');
        sortField.value = field || 'clave';
        sortDirection.value = dir === 'desc' ? 'desc' : 'asc';
        applyFilters();
    },
});

const toggleSort = (field) => {
    if (sortField.value === field) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortField.value = field;
        sortDirection.value = 'asc';
    }
    applyFilters();
};

watch(search, debounce(() => {
    applyFilters();
}, 300));

// Lógica del Modal
const showDeleteModal = ref(false);
const clientToDelete = ref(null);
const confirmDelete = (client) => { clientToDelete.value = client; showDeleteModal.value = true; };
const closeDeleteModal = () => { showDeleteModal.value = false; clientToDelete.value = null; };
const deleteClient = () => {
    if (clientToDelete.value) {
        router.delete(route('clients.destroy', clientToDelete.value.id), { onSuccess: () => closeDeleteModal() });
    }
};

const pageUrl = (url) => {
    if (!url) return '#';
    try {
        const u = new URL(url, window.location.origin);
        return u.pathname + u.search;
    } catch (e) {
        return url;
    }
};
</script>

<template>
    <Head title="Afiliados" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        Gestión de Afiliados
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Administración centralizada de cartera y afiliados
                    </p>
                </div>
                
                <AppButton v-if="$page.props.auth.permissions?.includes('clients.create')" :href="route('clients.create')" variant="primary">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Nuevo Afiliado
                </AppButton>
            </div>

            <div class="bg-white rounded-2xl shadow-theme-xs border border-gray-200 overflow-hidden flex flex-col">

                    <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col lg:flex-row justify-between items-stretch lg:items-center gap-3">
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
                            <div class="relative w-full sm:max-w-xs">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </div>
                                <input v-model="search" type="text" 
                                    class="w-full pl-9 pr-4 py-2 bg-transparent border border-gray-200 rounded-lg text-sm text-gray-800 placeholder-gray-400 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF] transition-colors"
                                    placeholder="Buscar por clave, nombre, RFC..." />
                            </div>

                            <!-- Selector de ordenamiento -->
                            <div class="relative flex items-center sm:w-64">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5L7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5" />
                                    </svg>
                                </div>
                                <select
                                    v-model="sortValue"
                                    aria-label="Ordenar afiliados"
                                    class="w-full appearance-none rounded-lg border border-gray-200 bg-white py-2 pl-9 pr-9 text-sm text-gray-700 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-1 focus:ring-[#465FFF] transition-colors cursor-pointer"
                                >
                                    <option value="clave:asc">Clave: Ascendente (0001...)</option>
                                    <option value="clave:desc">Clave: Descendente</option>
                                    <option value="razon_social:asc">Nombre y Apellidos: A - Z</option>
                                    <option value="razon_social:desc">Nombre y Apellidos: Z - A</option>
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-xs text-gray-500 font-medium">
                            Total: <span class="font-semibold text-gray-800">{{ clients.total }}</span> afiliados
                        </div>
                    </div>

                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left whitespace-nowrap">
                            <thead class="border-b border-gray-100 bg-gray-50/75 text-gray-500 text-xs font-medium uppercase tracking-wider">
                                <tr>
                                    <th class="px-6 py-3.5 w-28">
                                        <button
                                            type="button"
                                            @click="toggleSort('clave')"
                                            class="inline-flex items-center gap-1.5 font-semibold uppercase tracking-wider hover:text-[#465FFF] transition-colors"
                                            :class="sortField === 'clave' ? 'text-[#465FFF]' : 'text-gray-500'"
                                        >
                                            <span>Clave</span>
                                            <svg class="h-3.5 w-3.5 transition-transform" :class="sortField === 'clave' && sortDirection === 'desc' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                <path v-if="sortField === 'clave'" stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                                <path v-else stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                                            </svg>
                                        </button>
                                    </th>
                                    <th class="px-6 py-3.5">
                                        <button
                                            type="button"
                                            @click="toggleSort('razon_social')"
                                            class="inline-flex items-center gap-1.5 font-semibold uppercase tracking-wider hover:text-[#465FFF] transition-colors"
                                            :class="sortField === 'razon_social' ? 'text-[#465FFF]' : 'text-gray-500'"
                                        >
                                            <span>Nombre / Razón Social</span>
                                            <svg class="h-3.5 w-3.5 transition-transform" :class="sortField === 'razon_social' && sortDirection === 'desc' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                <path v-if="sortField === 'razon_social'" stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                                <path v-else stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                                            </svg>
                                        </button>
                                    </th>
                                    <th class="px-6 py-3.5">RFC / Identificador</th>
                                    <th class="px-6 py-3.5 text-center">Tipo</th>
                                    <th class="px-6 py-3.5">Ubicación</th>
                                    <th class="px-6 py-3.5 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                <tr v-for="client in clients.data" :key="client.id" 
                                    class="hover:bg-gray-50/60 transition-colors">
                                    
                                    <td class="px-6 py-4">
                                        <span v-if="client.clave" class="inline-flex items-center px-2 py-0.5 text-xs font-bold font-mono bg-blue-50 text-blue-700 border border-blue-200 rounded-md">
                                            {{ client.clave }}
                                        </span>
                                        <span v-else class="text-xs text-gray-300">-</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col">
                                            <Link :href="route('clients.show', client.id)" 
                                                class="font-medium text-gray-800 hover:text-[#465FFF] transition-colors">
                                                {{ client.razon_social }}
                                            </Link>
                                            <span class="text-xs text-gray-500 mt-0.5">{{ client.regimen_fiscal || 'Sin régimen' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="font-mono text-sm text-gray-600">
                                            {{ client.rfc }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" 
                                            :class="client.tipo_persona === 'fisica' ? 'bg-blue-50 text-blue-700' : 'bg-emerald-50 text-emerald-700'">
                                            {{ client.tipo_persona === 'fisica' ? 'Física' : 'Moral' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ client.municipio }}<span v-if="client.estado" class="text-gray-400">, {{ client.estado }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2 transition-all">
                                            <Link :href="route('clients.show', client.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Ver Expediente">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            </Link>
                                            <Link v-if="$page.props.auth.permissions?.includes('clients.edit')" :href="route('clients.edit', client.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar Afiliado">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                            </Link>
                                            <button v-if="$page.props.auth.permissions?.includes('clients.delete')" 
                                                    @click="confirmDelete(client)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" title="Eliminar Afiliado">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="clients.data.length === 0">
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-400 text-sm">No se encontraron afiliados registrados</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- VISTA MÓVIL ADAPTADA -->
                    <div class="md:hidden flex flex-col divide-y divide-gray-100 bg-white">
                        <div v-for="client in clients.data" :key="client.id" class="p-5 flex flex-col gap-3">
                            <div class="flex justify-between items-start">
                                <div class="max-w-[70%]">
                                    <div class="flex items-center gap-1.5">
                                        <span v-if="client.clave" class="px-1.5 py-0.5 text-[10px] font-bold font-mono bg-blue-50 text-blue-700 border border-blue-200 rounded shrink-0">
                                            {{ client.clave }}
                                        </span>
                                        <Link :href="route('clients.show', client.id)" class="text-base font-semibold text-gray-800 leading-snug hover:text-[#465FFF] block">
                                            {{ client.razon_social }}
                                        </Link>
                                    </div>
                                    <div class="text-xs text-gray-500 mt-0.5">{{ client.regimen_fiscal || 'Sin régimen' }}</div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase tracking-wider shrink-0" 
                                    :class="client.tipo_persona === 'fisica' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-[#E8F8F0] text-[#12B76A]'">
                                    {{ client.tipo_persona === 'fisica' ? 'Física' : 'Moral' }}
                                </span>
                            </div>

                            <div class="flex flex-col gap-1.5 text-xs">
                                <span class="font-mono text-gray-700 bg-gray-50 px-2 py-1 rounded-md border border-gray-200 inline-block w-fit">
                                    {{ client.rfc }}
                                </span>
                                <div class="flex items-center gap-1.5 text-gray-500">
                                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                    <span class="truncate">{{ client.municipio }}, {{ client.estado }}</span>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                                <Link :href="route('clients.show', client.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </Link>
                                <Link v-if="$page.props.auth.permissions?.includes('clients.edit')" :href="route('clients.edit', client.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:text-amber-600 hover:bg-gray-50 shadow-theme-xs">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </Link>
                                <button v-if="$page.props.auth.permissions?.includes('clients.delete')" 
                                        @click="confirmDelete(client)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:text-[#F04438] hover:bg-gray-50 shadow-theme-xs">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- PAGINACIÓN -->
                    <div v-if="clients.data.length > 0" class="px-6 py-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4 bg-gray-50/75">
                        <div class="text-xs text-gray-500">
                            Mostrando <span class="font-semibold text-gray-700">{{ clients.from }}</span> a <span class="font-semibold text-gray-700">{{ clients.to }}</span> de <span class="font-semibold text-gray-700">{{ clients.total }}</span> afiliados
                        </div>
                        
                        <div class="flex gap-1.5 overflow-x-auto">
                            <Link v-for="link in clients.links" :key="link.label" :href="pageUrl(link.url)" v-html="link.label" 
                                preserve-scroll preserve-state
                                class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors border shadow-theme-xs shrink-0 whitespace-nowrap"
                                :class="link.active 
                                    ? 'bg-[#465FFF] border-[#465FFF] text-white font-semibold' 
                                    : 'bg-white border-gray-200 text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF]'"
                                :style="!link.url ? 'opacity: 0.4; pointer-events: none;' : ''" />
                        </div>
                    </div>
                </div>
            </div>

        <Teleport to="body">
            <AppModal :show="showDeleteModal" type="danger" maxWidth="sm" title="¿ELIMINAR AFILIADO?" @close="closeDeleteModal">
    
    <template #icon>
        <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
    </template>

    <div class="p-2">
        <p class="text-gray-600 text-sm font-bold uppercase tracking-tight">
            Vas a eliminar de forma permanente a: 
            <br><span class="font-black text-slate-950 text-lg block my-3 border-l-4 border-red-600 pl-3 bg-red-50/50 py-2">{{ clientToDelete?.razon_social }}</span>
            Esta acción no se puede deshacer y afectará el historial operativo.
        </p>
    </div>

    <template #footer>
        <div class="flex gap-3 w-full">
            <AppButton variant="secondary" @click="closeDeleteModal" class="flex-1 justify-center py-3 font-black text-xs uppercase text-white tracking-widest bg-slate-400">
                CANCELAR
            </AppButton>
            <AppButton variant="danger" @click="deleteClient" class="flex-1 justify-center py-3 font-black text-xs uppercase tracking-widest shadow-lg shadow-red-500/20">
                SÍ, ELIMINAR
            </AppButton>
        </div>
    </template>
</AppModal>
        </Teleport>

        <!-- FLOATING ACTION BUTTON (MOBILE) -->
        <Link 
            v-if="$page.props.auth.permissions?.includes('clients.create')"
            :href="route('clients.create')" 
            class="lg:hidden fixed bottom-24 right-6 w-16 h-16 bg-[#E30613] text-white rounded-full flex items-center justify-center shadow-2xl shadow-red-600/40 z-[90] active:scale-90 transition-all duration-200 border-4 border-white/20"
        >
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
        </Link>
    </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { height: 6px; width: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
.animate-fade-in { animation: fadeInUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>