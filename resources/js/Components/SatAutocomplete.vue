<script setup>
import { ref, watch, onMounted } from 'vue';
import axios from 'axios';
import SatSearchModal from '@/Components/SatSearchModal.vue';

const props = defineProps({
    modelValue: String,
    label: String,
    placeholder: String,
    endpoint: String,
    required: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['update:modelValue', 'select']);

const search = ref('');
const results = ref([]);
const isOpen = ref(false);
const isLoading = ref(false);
const selectedText = ref('');
const isModalOpen = ref(false);
const inputRef = ref(null);

watch(() => props.modelValue, (newVal) => {
    if (newVal && !selectedText.value) {
        selectedText.value = newVal;
    }
}, { immediate: true });

let timeout = null;
const onInput = () => {
    isOpen.value = true;
    if (timeout) clearTimeout(timeout);
    
    if (search.value.length < 2) {
        results.value = [];
        return;
    }

    isLoading.value = true;
    timeout = setTimeout(async () => {
        try {
            const response = await axios.get(route(props.endpoint), {
                params: { q: search.value }
            });
            results.value = response.data;
        } catch (error) {
            console.error("Error buscando en catálogo SAT:", error);
        } finally {
            isLoading.value = false;
        }
    }, 400);
};

const select = (item) => {
    selectedText.value = `${item.id} - ${item.texto}`;
    emit('update:modelValue', item.id);
    emit('select', item);
    isOpen.value = false;
    search.value = '';
};

const clear = () => {
    selectedText.value = '';
    emit('update:modelValue', '');
    results.value = [];
    search.value = '';
};
</script>

<template>
    <div class="relative w-full">
        <label v-if="label" class="block text-sm font-medium text-gray-700 mb-1.5">
            {{ label }} <span v-if="required" class="text-[#F04438]">*</span>
        </label>
        
        <div class="relative">
            <!-- Estado Seleccionado -->
            <div v-if="selectedText" 
                class="flex items-center justify-between h-11 bg-[#ECF3FF] border border-[#465FFF]/30 rounded-lg px-4 shadow-theme-xs"
            >
                <div class="flex items-center gap-2 overflow-hidden">
                    <span class="bg-[#465FFF] text-white text-[10px] font-bold px-1.5 py-0.5 rounded">SAT</span>
                    <span class="text-xs font-semibold text-gray-800 truncate uppercase">{{ selectedText }}</span>
                </div>
                <button @click="clear" type="button" class="ml-2 text-gray-400 hover:text-[#F04438] transition-colors p-1" title="Limpiar">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- Estado Búsqueda -->
            <div v-else class="relative">
                <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                
                <input 
                    ref="inputRef"
                    type="text" 
                    v-model="search"
                    @input="onInput"
                    @focus="isOpen = true"
                    :placeholder="placeholder"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-transparent pl-10 pr-24 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10"
                    :required="required && !modelValue"
                />

                <div v-if="isLoading" class="absolute right-24 top-1/2 -translate-y-1/2">
                    <div class="animate-spin h-3.5 w-3.5 border-2 border-[#465FFF] border-t-transparent rounded-full"></div>
                </div>

                <button 
                    @click="isModalOpen = true" 
                    type="button" 
                    class="absolute right-1.5 top-1/2 -translate-y-1/2 rounded-md bg-[#ECF3FF] px-2.5 py-1 text-xs font-medium text-[#465FFF] hover:bg-[#d8e6ff] transition-colors shadow-theme-xs"
                    title="Abrir catálogo completo"
                >
                    Catálogo
                </button>
            </div>
        </div>

        <!-- Modal de Búsqueda Extendida -->
        <SatSearchModal 
            :show="isModalOpen" 
            :endpoint="endpoint"
            :title="label"
            @close="isModalOpen = false"
            @select="select"
        />

        <!-- Panel de Resultados -->
        <div v-if="isOpen && (results.length > 0 || (search.length >= 2 && !isLoading))" 
            class="absolute z-50 w-full mt-1.5 bg-white border border-gray-200 rounded-xl shadow-theme-lg max-h-[300px] overflow-hidden flex flex-col"
        >
            <div class="p-2.5 bg-gray-50/75 border-b border-gray-100 flex justify-between items-center text-xs text-gray-500 font-semibold">
                <span>Resultados Catálogo SAT</span>
                <button @click="isOpen = false" class="text-gray-400 hover:text-gray-600">✕</button>
            </div>
            
            <div class="overflow-y-auto">
                <ul v-if="results.length > 0" class="divide-y divide-gray-100">
                    <li v-for="item in results" :key="item.id" 
                        @click="select(item)"
                        class="px-4 py-2.5 hover:bg-[#ECF3FF] cursor-pointer transition-colors"
                    >
                        <div class="flex items-start gap-3">
                            <span class="rounded bg-gray-100 px-2 py-0.5 text-xs font-mono font-semibold text-gray-700 shrink-0">
                                {{ item.id }}
                            </span>
                            <span class="text-xs text-gray-800 font-medium leading-relaxed">{{ item.texto }}</span>
                        </div>
                    </li>
                </ul>
                
                <div v-else-if="search.length >= 2" class="p-6 text-center text-xs text-gray-400">
                    No se encontraron coincidencias para "{{ search }}"
                </div>
            </div>
        </div>
        
        <div v-if="isOpen" @click="isOpen = false" class="fixed inset-0 z-40 bg-transparent"></div>
    </div>
</template>
