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
    <AppModal :show="show" @close="close" max-width="5xl" :raw="true">
        <div class="flex flex-col h-[85vh] bg-white rounded-2xl overflow-hidden shadow-theme-lg border border-gray-200">
            <!-- Header TailAdmin -->
            <div class="px-6 py-4 bg-white border-b border-gray-100 flex items-center justify-between sticky top-0 z-[100]">
                <div>
                    <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                        {{ title }}
                        <span class="rounded bg-[#ECF3FF] px-2 py-0.5 text-xs font-semibold text-[#465FFF]">SAT v4.0</span>
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Catálogo oficial de claves del Servicio de Administración Tributaria.</p>
                </div>
                <button @click="close" class="p-1.5 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-100 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- Search Area -->
            <div class="px-6 py-4 bg-gray-50/75 border-b border-gray-100">
                <div class="relative max-w-2xl mx-auto">
                    <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <input 
                        type="text" 
                        v-model="search"
                        @input="performSearch(false)"
                        placeholder="Busca por nombre o clave SAT..."
                        class="h-11 w-full pl-10 pr-10 bg-white border border-gray-300 rounded-lg text-sm text-gray-800 placeholder-gray-400 shadow-theme-xs focus:border-[#465FFF] focus:ring-3 focus:ring-[#465FFF]/10 outline-none"
                        autofocus
                    />
                    <div v-if="isLoading" class="absolute right-3.5 top-1/2 -translate-y-1/2">
                        <div class="animate-spin h-4 w-4 border-2 border-[#465FFF] border-t-transparent rounded-full"></div>
                    </div>
                </div>
            </div>

            <!-- Results List -->
            <div class="flex-1 overflow-y-auto bg-gray-50/50 p-6">
                <div v-if="results.length > 0">
                    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-theme-xs">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50/75 border-b border-gray-100 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3 w-28">Clave SAT</th>
                                    <th class="px-4 py-3">Descripción</th>
                                    <th class="px-4 py-3 text-right w-28">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                <tr v-for="item in results" :key="item.id" class="hover:bg-gray-50/50">
                                    <td class="px-4 py-3 font-mono font-semibold text-[#465FFF] text-xs">
                                        {{ item.id }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-800">
                                        {{ item.texto }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button 
                                            @click="selectItem(item)"
                                            class="rounded-lg bg-[#465FFF] hover:bg-[#3641F5] text-white text-xs font-medium px-3 py-1.5 shadow-theme-xs transition-colors"
                                        >
                                            Seleccionar
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Botón Cargar Más -->
                    <div v-if="hasMore" class="mt-4 text-center">
                        <button 
                            @click="loadMore"
                            :disabled="isPaging"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 disabled:opacity-50"
                        >
                            <span v-if="isPaging">Cargando más...</span>
                            <span v-else>Cargar Más Resultados</span>
                        </button>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else-if="hasSearched && !isLoading" class="flex flex-col items-center justify-center h-full p-10 text-center">
                    <svg class="w-10 h-10 text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <h4 class="text-sm font-semibold text-gray-700">Sin Resultados</h4>
                    <p class="text-xs text-gray-400 mt-0.5">Intenta buscar con otra palabra clave o código SAT.</p>
                </div>
            </div>

            <!-- Footer Bar -->
            <div class="px-6 py-3 bg-gray-50/75 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                <span>Resultados cargados: {{ results.length }}</span>
                <span>Catálogo Fiscal SAT</span>
            </div>
        </div>
    </AppModal>
</template>
