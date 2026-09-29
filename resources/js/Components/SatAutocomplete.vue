<script setup>
import { ref, watch, onMounted } from 'vue';
import axios from 'axios';
import SatSearchModal from '@/Components/SatSearchModal.vue';

const props = defineProps({
    modelValue: String,
    label: String,
    placeholder: String,
    endpoint: String, // 'api.sat.prodserv' o 'api.sat.unidades'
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

// Para evitar que el dropdown se cierre inmediatamente al hacer click en el input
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
    <div class="relative w-full group">
        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1.5 tracking-widest ml-1">
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>
        
        <div class="relative transition-all">
            <!-- ESTADO SELECCIONADO -->
            <div v-if="selectedText" 
                class="flex items-center justify-between bg-blue-50 border-2 border-blue-200 rounded-xl px-4 py-3 shadow-sm transition-all animate-fade-in group-hover:border-[#0091DA]"
            >
                <div class="flex items-center gap-3 overflow-hidden">
                    <div class="bg-[#0091DA] text-white text-[9px] font-black px-1.5 py-0.5 rounded shadow-sm">SAT</div>
                    <span class="text-xs font-black text-slate-900 truncate uppercase">{{ selectedText }}</span>
                </div>
                <button @click="clear" type="button" class="ml-2 text-slate-400 hover:text-red-600 transition-colors p-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- ESTADO BÚSQUEDA -->
            <div v-else class="relative group">
                <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-[#0091DA] transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                
                <input 
                    ref="inputRef"
                    type="text" 
                    v-model="search"
                    @input="onInput"
                    @focus="isOpen = true"
                    :placeholder="placeholder"
                    class="w-full text-sm font-bold pl-11 pr-12 py-3.5 bg-gray-50 border-gray-200 rounded-xl focus:ring-4 focus:ring-blue-100 focus:border-[#0091DA] focus:bg-white outline-none transition-all placeholder-slate-300"
                    :required="required && !modelValue"
                />

                <!-- Loader sutil -->
                <div v-if="isLoading" class="absolute right-12 top-1/2 -translate-y-1/2">
                    <div class="animate-spin h-3.5 w-3.5 border-2 border-[#0091DA] border-t-transparent rounded-full opacity-60"></div>
                </div>

                <!-- BOTÓN PARA ABRIR MODAL (CATÁLOGO COMPLETO) -->
                <button 
                    @click="isModalOpen = true" 
                    type="button" 
                    class="absolute right-3 top-1/2 -translate-y-1/2 flex items-center gap-2 bg-white hover:bg-[#0091DA] text-slate-400 hover:text-white px-3 py-2 rounded-xl border border-slate-100 hover:border-transparent transition-all shadow-sm hover:shadow-lg active:scale-95 group/btn"
                    title="Abrir catálogo completo"
                >
                    <span class="text-[9px] font-black uppercase tracking-tighter hidden sm:block">Catálogo</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16m-7 6h7" /></svg>
                </button>
            </div>
        </div>

        <!-- MODAL DE BÚSQUEDA EXTENDIDA -->
        <SatSearchModal 
            :show="isModalOpen" 
            :endpoint="endpoint"
            :title="label"
            @close="isModalOpen = false"
            @select="select"
        />

        <!-- PANEL DE RESULTADOS (MODERNO) -->
        <div v-if="isOpen && (results.length > 0 || (search.length >= 2 && !isLoading))" 
            class="absolute z-[60] w-full mt-2 bg-white border border-slate-200 rounded-2xl shadow-2xl shadow-blue-900/10 max-h-[320px] overflow-hidden flex flex-col animate-fade-in"
        >
            <div class="p-3 bg-slate-50 border-b border-slate-100 flex justify-between items-center">
                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Resultados Catálogo SAT</span>
                <button @click="isOpen = false" class="text-slate-300 hover:text-slate-500">
                     <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            
            <div class="overflow-y-auto custom-scrollbar">
                <ul v-if="results.length > 0" class="divide-y divide-slate-50">
                    <li v-for="item in results" :key="item.id" 
                        @click="select(item)"
                        class="px-5 py-3 hover:bg-blue-50 cursor-pointer transition-colors group/item"
                    >
                        <div class="flex items-start gap-4">
                            <div class="bg-gray-100 group-hover/item:bg-[#0091DA] group-hover/item:text-white text-[10px] font-black px-2 py-1 rounded transition-colors tabular-nums min-w-[75px] text-center border border-gray-200 group-hover/item:border-transparent">
                                {{ item.id }}
                            </div>
                            <div class="flex-1">
                                <p class="text-[11px] font-bold text-slate-700 leading-snug group-hover/item:text-slate-900 uppercase">{{ item.texto }}</p>
                            </div>
                        </div>
                    </li>
                </ul>
                
                <div v-else-if="search.length >= 2" class="p-8 text-center space-y-2">
                    <svg class="w-10 h-10 text-slate-200 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 9.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest leading-tight">No se encontraron coincidencias<br>Intenta con otros términos</p>
                </div>
            </div>
        </div>
        
        <!-- Overlay discreto para cerrar al hacer click fuera -->
        <div v-if="isOpen" @click="isOpen = false" class="fixed inset-0 z-[55] bg-transparent"></div>
    </div>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
</style>
