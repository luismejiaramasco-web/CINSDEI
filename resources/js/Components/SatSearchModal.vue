<script setup>
import { ref, watch, onMounted } from 'vue';
import axios from 'axios';
import AppModal from '@/Components/AppModal.vue';

const props = defineProps({
    show: Boolean,
    endpoint: {
        type: String,
        default: 'api.sat.prodserv'
    },
    title: {
        type: String,
        default: 'Catálogo SAT'
    }
});

const emit = defineEmits(['close', 'select']);

const search = ref('');
const results = ref([]);
const isLoading = ref(false);
const isPaging = ref(false);
const hasSearched = ref(false);
const currentPage = ref(1);
const hasMore = ref(true);

const close = () => {
    emit('close');
};

let timeout = null;
const performSearch = (isInitial = false, isNextPage = false) => {
    if (timeout) clearTimeout(timeout);
    
    // Si no es inicial y es muy corto, no buscamos (pero permitimos vacío para carga inicial)
    if (!isInitial && !isNextPage && search.value.length < 2 && search.value.length > 0) {
        return;
    }

    if (isNextPage) {
        isPaging.value = true;
    } else {
        isLoading.value = true;
        currentPage.value = 1;
        results.value = [];
    }

    timeout = setTimeout(async () => {
        try {
            const response = await axios.get(route(props.endpoint), {
                params: { 
                    q: search.value,
                    page: currentPage.value
                }
            });
            
            const newResults = response.data;
            
            if (isNextPage) {
                results.value = [...results.value, ...newResults];
            } else {
                results.value = newResults;
            }
            
            // Si trajimos exactamente 20, es probable que haya más
            hasMore.value = newResults.length === 20;
            hasSearched.value = true;
        } catch (error) {
            console.error("Error en búsqueda modal SAT:", error);
        } finally {
            isLoading.value = false;
            isPaging.value = false;
        }
    }, isInitial ? 0 : 400);
};

const loadMore = () => {
    if (isPaging.value || !hasMore.value) return;
    currentPage.value++;
    performSearch(false, true);
};

const selectItem = (item) => {
    emit('select', item);
    close();
};

watch(() => props.show, (newVal) => {
    if (newVal) {
        if (results.value.length === 0) {
            performSearch(true);
        }
    }
});

onMounted(() => {
    if (props.show) {
        performSearch(true);
    }
});
</script>

<template>
    <AppModal :show="show" @close="close" max-width="6xl" :raw="true">
        <div class="flex flex-col h-[85vh] bg-white rounded-3xl overflow-hidden shadow-2xl border border-slate-200">
            <!-- HEADER (SISTEMA INTEGRAL) -->
            <div class="px-8 py-5 bg-white border-b border-slate-100 flex items-center justify-between sticky top-0 z-[100]">
                <div class="flex items-center gap-5">
                    <!-- Barra de marca roja del sistema -->
                    <div class="w-1.5 h-10 bg-red-600 rounded-full shadow-[0_0_12px_rgba(227,6,19,0.3)]"></div>
                    <div>
                        <h3 class="text-lg font-black text-slate-950 tracking-tight flex items-center gap-2 uppercase">
                            {{ title }}
                            <span class="text-[9px] font-black bg-slate-100 text-slate-500 px-2 py-0.5 rounded-full">SAT v4.0</span>
                        </h3>
                        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-0.5">Buscador Oficial de Cumplimiento Industrial</p>
                    </div>
                </div>
                <button @click="close" class="p-2.5 text-slate-400 hover:text-slate-900 transition-all bg-slate-50 hover:bg-slate-100 rounded-xl border border-slate-100">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- SEARCH HUB -->
            <div class="px-8 py-6 bg-slate-50/50 border-b border-slate-100">
                <div class="relative group max-w-4xl mx-auto">
                    <div class="absolute left-5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-[#0091DA] transition-all">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <input 
                        type="text" 
                        v-model="search"
                        @input="performSearch(false)"
                        placeholder="BUSCA POR NOMBRE O CÓDIGO TÉCNICO..."
                        class="w-full pl-14 pr-6 py-4 bg-white border-2 border-slate-200 rounded-2xl text-[13px] font-black text-slate-900 placeholder-slate-300 focus:border-[#0091DA] focus:ring-4 focus:ring-blue-50 outline-none transition-all uppercase"
                        autofocus
                    />
                    <div v-if="isLoading" class="absolute right-5 top-1/2 -translate-y-1/2">
                        <div class="animate-spin h-4 w-4 border-2 border-[#0091DA] border-t-transparent rounded-full opacity-60"></div>
                    </div>
                </div>
            </div>

            <!-- RESULTS LIST (ALTA DENSIDAD) -->
            <div class="flex-1 overflow-y-auto bg-slate-50 px-8 py-8">
                <div v-if="results.length > 0">
                    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-100/50 border-b border-slate-200">
                                    <th class="px-6 py-4 text-[10px] font-black text-slate-500 uppercase tracking-widest w-[140px]">Código</th>
                                    <th class="px-6 py-4 text-[10px] font-black text-slate-500 uppercase tracking-widest">Descripción Oficial SAT</th>
                                    <th class="px-6 py-4 text-right text-[10px] font-black text-slate-500 uppercase tracking-widest w-[120px]">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="item in results" :key="item.id" class="hover:bg-slate-50 transition-colors group">
                                    <td class="px-6 py-5 align-top">
                                        <span class="bg-slate-950 text-white text-[10px] font-black px-3 py-1.5 rounded-lg shadow-sm tabular-nums tracking-wider block w-fit">
                                            {{ item.id }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-5 align-top">
                                        <p class="text-[12px] font-bold text-slate-900 uppercase leading-relaxed tracking-tight break-words pr-4">
                                            {{ item.texto }}
                                        </p>
                                    </td>
                                    <td class="px-6 py-5 text-right align-top">
                                        <button 
                                            @click="selectItem(item)"
                                            class="bg-[#0091DA] hover:bg-[#007bb8] text-white text-[9px] font-black px-4 py-2 rounded-xl uppercase tracking-widest transition-all shadow-md active:scale-95"
                                        >
                                            Seleccionar
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div v-if="hasMore" class="mt-8 flex justify-center pb-8">
                        <button 
                            @click="loadMore"
                            :disabled="isPaging"
                            class="inline-flex items-center gap-3 px-8 py-4 bg-white border-2 border-slate-200 text-slate-600 rounded-2xl text-[11px] font-black uppercase tracking-widest hover:border-[#0091DA] hover:text-[#0091DA] hover:shadow-lg transition-all active:scale-95 disabled:opacity-50"
                        >
                            <span v-if="isPaging" class="animate-spin h-3.5 w-3.5 border-2 border-[#0091DA] border-t-transparent rounded-full"></span>
                            {{ isPaging ? 'CARGANDO MÁS...' : 'MOSTRAR MÁS RESULTADOS' }}
                            <svg v-if="!isPaging" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                        </button>
                    </div>

                    <div v-else class="mt-8 text-center pb-8">
                        <p class="text-[9px] font-black text-slate-300 uppercase tracking-[0.2em]">HAS LLEGADO AL FINAL DEL CATÁLOGO DISPONIBLE</p>
                    </div>
                </div>

                <!-- EMPTY HUB -->
                <div v-else class="flex flex-col items-center justify-center h-full p-20 text-center">
                    <div class="mb-6 bg-white p-8 rounded-full shadow-xl border border-slate-100 ring-1 ring-slate-50">
                        <svg v-if="isLoading" class="w-12 h-12 text-[#0091DA] animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <svg v-else class="w-12 h-12 text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <h4 class="text-slate-950 font-black uppercase tracking-tight text-lg mb-2">
                        {{ isLoading ? 'Cargando Catálogo...' : 'Sin Resultados' }}
                    </h4>
                    <p class="text-slate-500 font-bold text-xs max-w-sm mx-auto">
                        {{ isLoading ? 'Estamos recuperando la información oficial para tu búsqueda.' : 'No encontramos coincidencias para "' + search + '". Intenta con términos generales.' }}
                    </p>
                </div>
            </div>

            <!-- STATUS BAR -->
            <div class="px-8 py-4 bg-white border-t border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-1.5 px-2.5 py-1 bg-green-50 rounded-full border border-green-100">
                        <div class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></div>
                        <span class="text-[9px] font-black text-green-700 uppercase tracking-widest">En Línea</span>
                    </div>
                    <span class="text-[9px] font-black text-slate-300 uppercase tracking-widest">Base RAMSI 4.0.2</span>
                </div>
                <div class="text-[9px] font-black text-slate-300 uppercase tracking-widest">Industrial Productivity Suite</div>
            </div>
        </div>
    </AppModal>
</template>

<style scoped>
/* Eliminar efectos de entrada complejos para mayor sobriedad industrial */
.flex-1 { scrollbar-width: thin; scrollbar-color: #CBD5E1 transparent; }
.flex-1::-webkit-scrollbar { width: 4px; }
.flex-1::-webkit-scrollbar-thumb { background-color: #CBD5E1; border-radius: 10px; }
</style>
