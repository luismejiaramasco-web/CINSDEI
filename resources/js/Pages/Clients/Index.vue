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
</script>

<template>
    <Head title="Panel de Control" />

    <AuthenticatedLayout>
        <div class="py-6 px-3 sm:px-6 lg:px-8">
            <div class="max-w-7xl mx-auto flex flex-col gap-6 font-sans">
                
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 animate-fade-in">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-950 tracking-tight flex items-center gap-2 transition-colors">
                             <div class="w-2 h-8 bg-red-600 rounded-full shadow-[0_0_10px_rgba(227,6,19,0.3)]"></div>
                             Gestión de Clientes
                        </h2>
                        <p class="text-xs font-black text-slate-500 mt-0.5 tracking-wide transition-colors">
                            Administración centralizada de cartera industrial
                        </p>
                    </div>
                    
                    <AppButton :href="route('clients.create')" variant="danger" class="w-full sm:w-auto shadow-sm hover:shadow-md py-1.5 px-4 text-xs font-black transition-all">
                        <div class="bg-white/20 rounded mr-1.5 px-1 py-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M12 4v16m8-8H4"></path></svg>
                        </div>
                        Nuevo Cliente
                    </AppButton>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden animate-fade-in flex flex-col transition-all" style="animation-delay: 0.1s;">
                    
                    <div class="h-1 w-full bg-gradient-to-r from-slate-900 via-slate-700 to-slate-900 opacity-80"></div>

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
                                        <div class="flex items-center justify-end gap-2.5 transition-all">
                                            <Link :href="route('clients.show', client.id)" class="p-2 rounded bg-blue-50 text-[#0091DA] hover:bg-[#0091DA] hover:text-white transition-all transform hover:scale-105 shadow-sm" title="Ver Expediente">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            </Link>
                                            <Link :href="route('clients.edit', client.id)" class="p-2 rounded bg-amber-50 text-amber-600 hover:bg-amber-600 hover:text-white transition-all transform hover:scale-105 shadow-sm" title="Editar Cliente">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            </Link>
                                            <button v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" 
                                                    @click="confirmDelete(client)" class="p-2 rounded bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition-all transform hover:scale-105 shadow-sm" title="Eliminar Cliente">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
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
                    
                    <!-- PAGINACIÓN ADAPTADA -->
                    <div v-if="clients.data.length > 0" class="px-6 py-5 border-t border-gray-200 flex flex-col items-center gap-5 bg-gray-50 transition-colors">
                        <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest w-full text-center">
                            Mostrando <span class="text-gray-900 font-black">{{ clients.from }}</span> - <span class="text-gray-900 font-black">{{ clients.to }}</span> de <span class="text-gray-900 font-black">{{ clients.total }}</span>
                        </div>
                        
                        <div class="w-full overflow-x-auto pb-2 flex justify-center custom-scrollbar">
                            <div class="flex gap-2 flex-nowrap px-2">
                                <Link v-for="link in clients.links" :key="link.label" :href="link.url ?? '#'" v-html="link.label" 
                                    class="px-3 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest transition-all border shadow-sm shrink-0 whitespace-nowrap"
                                    :class="link.active 
                                        ? 'bg-[#E30613] border-[#E30613] text-white shadow-lg' 
                                        : 'bg-white border-gray-300 text-gray-600 hover:border-[#0091DA] hover:text-[#0091DA] hover:bg-white'"
                                    :style="!link.url ? 'opacity: 0.3; pointer-events: none;' : ''" />
                            </div>
                        </div>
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