<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import AppModal from '@/Components/AppModal.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import debounce from 'lodash/debounce';

const props = defineProps({
    clients: Object,
    filters: Object
});

const search = ref(props.filters.search || '');
watch(search, debounce((value) => {
    router.get(route('clients.index'), { search: value }, { preserveState: true, replace: true });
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
    <Head title="Panel de Control" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        Gestión de Clientes
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Administración centralizada de cartera y clientes
                    </p>
                </div>
                
                <AppButton :href="route('clients.create')" variant="primary">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Nuevo Cliente
                </AppButton>
            </div>

            <div class="bg-white rounded-2xl shadow-theme-xs border border-gray-200 overflow-hidden flex flex-col">

                    <div class="p-3 sm:p-4 border-b border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row justify-between items-center gap-4 transition-colors">
                        <div class="relative w-full max-w-sm group">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400 group-focus-within:text-slate-950 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input v-model="search" type="text" 
                                class="w-full pl-9 py-2 bg-white border border-slate-200 rounded-lg text-xs font-black text-slate-950 placeholder-slate-400 focus:ring-2 focus:ring-slate-950/5 focus:border-slate-950 transition-all shadow-sm"
                                placeholder="Buscar por razón social, RFC..." />
                        </div>
                        
                        <div class="hidden sm:block text-[10px] font-black text-slate-500 bg-white px-3 py-1.5 rounded-md border border-slate-200 tracking-widest shadow-sm">
                            Registros: <span class="text-slate-950 text-sm ml-1">{{ clients.total }}</span>
                        </div>
                    </div>

                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left whitespace-nowrap">
                            <thead class="bg-slate-50 text-slate-500 text-[10px] uppercase font-black tracking-widest border-b border-slate-200 transition-colors text-center sm:text-left">
                                <tr>
                                    <th class="px-6 py-4">Razón Social</th>
                                    <th class="px-4 py-4">RFC / Identificador</th>
                                    <th class="px-4 py-4 text-center">Tipo</th>
                                    <th class="px-4 py-4 text-center">Ubicación</th>
                                    <th class="px-6 py-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white text-xs transition-colors">
                                <tr v-for="client in clients.data" :key="client.id" 
                                    class="group hover:bg-slate-50/80 transition-all duration-150 border-l-4 border-transparent"
                                    :class="client.tipo_persona === 'fisica' 
                                        ? 'hover:border-l-blue-600' 
                                        : 'hover:border-l-green-600'">
                                    
                                    <td class="px-6 py-3.5">
                                        <div class="flex flex-col leading-tight">
                                            <Link :href="route('clients.show', client.id)" 
                                                class="text-slate-950 font-black text-sm hover:text-red-700 transition-colors uppercase tracking-tight">
                                                {{ client.razon_social }}
                                            </Link>
                                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-tighter mt-0.5">{{ client.regimen_fiscal }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="font-mono font-black text-slate-700 bg-slate-100 px-1.5 py-1 rounded border border-slate-200 shadow-sm uppercase">
                                            {{ client.rfc }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="inline-flex px-2.5 py-1 rounded text-[9px] font-black uppercase tracking-widest border shadow-sm" 
                                            :class="client.tipo_persona === 'fisica' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-green-50 text-green-700 border-green-200'">
                                            {{ client.tipo_persona === 'fisica' ? 'Física' : 'Moral' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 font-bold text-slate-600 uppercase tracking-tighter text-center">
                                        {{ client.municipio }}, <span class="text-slate-400 font-medium">{{ client.estado }}</span>
                                    </td>
                                    <td class="px-6 py-3.5 text-right">
                                        <div class="flex items-center justify-end gap-2 transition-all">
                                            <Link :href="route('clients.show', client.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Ver Expediente">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            </Link>
                                            <Link :href="route('clients.edit', client.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar Cliente">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                            </Link>
                                            <button v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                                                    @click="confirmDelete(client)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" title="Eliminar Cliente">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="clients.data.length === 0">
                                    <td colspan="5" class="px-6 py-14 text-center text-slate-300  font-black uppercase text-xs tracking-widest italic">No se encontraron clientes registrados</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- VISTA MÓVIL ADAPTADA -->
                    <div class="md:hidden flex flex-col divide-y divide-gray-200 bg-white transition-colors">
                        <div v-for="client in clients.data" :key="client.id" class="p-5 flex flex-col gap-4 relative overflow-hidden">
                            
                            <div class="absolute left-0 top-0 bottom-0 w-1.5" 
                                :class="client.tipo_persona === 'fisica' ? 'bg-[#0091DA]' : 'bg-[#84BD00]'"></div>

                            <div class="flex justify-between items-start pl-2">
                                <div class="max-w-[70%]">
                                    <Link :href="route('clients.show', client.id)" class="text-lg font-black text-gray-900 leading-tight hover:underline decoration-2 underline-offset-2 block uppercase tracking-tight">
                                        {{ client.razon_social }}
                                    </Link>
                                    <div class="text-[10px] font-bold text-gray-500 mt-1 uppercase tracking-tight">{{ client.regimen_fiscal }}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-md text-[10px] font-black uppercase border shadow-sm shrink-0 transition-colors" 
                                    :class="client.tipo_persona === 'fisica' ? 'bg-blue-50 text-[#0091DA] border-blue-200' : 'bg-green-50 text-[#84BD00] border-green-200'">
                                    {{ client.tipo_persona === 'fisica' ? 'Física' : 'Moral' }}
                                </span>
                            </div>

                            <div class="flex flex-col gap-2 pl-2 font-black">
                                <span class="font-mono text-gray-700 text-xs bg-gray-100 px-2 py-1 rounded border border-gray-300 inline-block w-fit">
                                    {{ client.rfc }}
                                </span>
                                <div class="flex items-center gap-1.5 text-[10px] font-black text-gray-600 uppercase tracking-tighter">
                                    <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                    <span class="truncate">{{ client.municipio }}, {{ client.estado }}</span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-3 mt-1 pl-2 border-t border-gray-100 pt-3">
                                <Link :href="route('clients.show', client.id)" class="flex-1 text-center py-2 rounded-lg bg-[#0091DA]/10 text-[#0091DA] font-black text-[10px] hover:bg-[#0091DA] hover:text-white transition-all uppercase tracking-widest">
                                    VER
                                </Link>
                                <Link :href="route('clients.edit', client.id)" class="flex-1 text-center py-2 rounded-lg bg-amber-50  text-amber-600 border border-amber-200  font-black text-[10px] hover:bg-amber-500 hover:text-white transition-all uppercase tracking-widest">
                                    EDITAR
                                </Link>
                                <button v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                                        @click="confirmDelete(client)" class="flex-1 text-center py-2 rounded-lg bg-red-50  text-[#E30613] border border-red-200  font-black text-[10px] hover:bg-[#E30613] hover:text-white transition-all uppercase tracking-widest">
                                    BORRAR
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- PAGINACIÓN -->
                    <div v-if="clients.data.length > 0" class="px-6 py-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4 bg-gray-50/75">
                        <div class="text-xs text-gray-500">
                            Mostrando <span class="font-semibold text-gray-700">{{ clients.from }}</span> a <span class="font-semibold text-gray-700">{{ clients.to }}</span> de <span class="font-semibold text-gray-700">{{ clients.total }}</span> clientes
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
            <AppModal :show="showDeleteModal" type="danger" maxWidth="sm" title="¿ELIMINAR CLIENTE?" @close="closeDeleteModal">
    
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