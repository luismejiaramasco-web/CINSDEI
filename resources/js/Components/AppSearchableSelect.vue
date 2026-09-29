<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import AppSearchModal from '@/Components/AppSearchModal.vue';

const props = defineProps({
    modelValue: [String, Number],
    options: {
        type: Array,
        required: true
    },
    label: String,
    placeholder: {
        type: String,
        default: 'Buscar...'
    },
    labelProp: {
        type: String,
        default: 'label'
    },
    valueProp: {
        type: String,
        default: 'id'
    },
    required: {
        type: Boolean,
        default: false
    },
    error: String,
    disabled: {
        type: Boolean,
        default: false
    },
    // Nuevas props para el modal
    searchColumns: {
        type: Array,
        default: () => []
    },
    modalTitle: {
        type: String,
        default: 'Realizar Búsqueda'
    }
});

const emit = defineEmits(['update:modelValue', 'change']);

const isOpen = ref(false);
const isModalOpen = ref(false);
const searchQuery = ref('');
const selectRef = ref(null);

// Filtrar opciones
const filteredOptions = computed(() => {
    if (!searchQuery.value) return props.options;
    const query = searchQuery.value.toLowerCase();
    return props.options.filter(option => 
        String(option[props.labelProp]).toLowerCase().includes(query)
    );
});

// Obtener etiqueta del valor seleccionado
const selectedLabel = computed(() => {
    const selected = props.options.find(opt => opt[props.valueProp] == props.modelValue);
    return selected ? selected[props.labelProp] : '';
});

const toggleDropdown = () => {
    if (props.disabled) return;
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        searchQuery.value = '';
    }
};

const selectOption = (option) => {
    emit('update:modelValue', option[props.valueProp]);
    emit('change', option);
    isOpen.value = false;
    searchQuery.value = '';
};

const clearSelection = (e) => {
    e.stopPropagation();
    emit('update:modelValue', '');
    emit('change', null);
    isOpen.value = false;
};

// Cerrar al hacer click fuera
const handleClickOutside = (event) => {
    if (selectRef.value && !selectRef.value.contains(event.target)) {
        isOpen.value = false;
    }
};

onMounted(() => document.addEventListener('click', handleClickOutside));
onUnmounted(() => document.removeEventListener('click', handleClickOutside));
</script>

<template>
    <div class="relative w-full" ref="selectRef">
        <label v-if="label" class="block text-[10px] font-black uppercase text-slate-400 mb-1.5 tracking-widest ml-1">
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>
        
        <div 
            @click="toggleDropdown"
            class="relative w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3.5 text-sm font-black text-slate-900 cursor-pointer transition-all hover:border-[#0091DA] focus-within:ring-4 focus-within:ring-blue-100 focus-within:border-[#0091DA]"
            :class="[
                { 'ring-4 ring-blue-100 border-[#0091DA] bg-white': isOpen },
                { 'border-red-300 bg-red-50': error },
                { 'opacity-50 cursor-not-allowed': disabled }
            ]"
        >
            <div class="flex items-center justify-between gap-2 overflow-hidden">
                <span v-if="!isOpen" 
                    class="truncate"
                    :class="selectedLabel ? 'text-slate-900' : 'text-slate-400'"
                >
                    {{ selectedLabel || placeholder }}
                </span>
                
                <input 
                    v-if="isOpen"
                    type="text" 
                    v-model="searchQuery"
                    @click.stop
                    class="w-full bg-transparent border-none p-0 focus:ring-0 text-sm font-black placeholder-slate-300 uppercase"
                    :placeholder="placeholder"
                    autofocus
                />

                <div class="flex items-center gap-1.5 shrink-0">
                    <button v-if="modelValue && !disabled" @click="clearSelection" type="button" class="text-slate-300 hover:text-red-500 transition-colors p-1">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                    <!-- Icono de Búsqueda (Lupita) -->
                    <button v-if="searchColumns.length > 0 && !disabled" @click.stop="isModalOpen = true" type="button" class="text-[#0091DA] hover:text-[#007bb8] transition-all p-1 bg-blue-50 rounded-lg border border-blue-100 shadow-sm active:scale-90" title="Explorar catálogo completo">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </button>
                    <svg class="w-4 h-4 text-gray-400 transition-transform duration-300" :class="{ 'rotate-180 text-[#0091DA]': isOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Modal de Búsqueda Integrado -->
        <AppSearchModal 
            :show="isModalOpen"
            :title="modalTitle"
            :items="options"
            :columns="searchColumns"
            @close="isModalOpen = false"
            @select="selectOption"
        />

        <!-- Dropdown Panel -->
        <div v-show="isOpen" 
            class="absolute z-[100] w-full mt-2 bg-white border border-slate-200 rounded-2xl shadow-2xl overflow-hidden animate-fade-in"
        >
            <div class="max-h-[280px] overflow-y-auto custom-scrollbar">
                <ul class="divide-y divide-slate-50">
                    <li v-for="option in filteredOptions" :key="option[valueProp]"
                        @click="selectOption(option)"
                        class="px-5 py-3 hover:bg-blue-50 cursor-pointer transition-colors group/item"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black text-slate-700 group-hover/item:text-[#0091DA] uppercase">{{ option[labelProp] }}</span>
                            <div v-if="option[valueProp] == modelValue" class="text-[#0091DA]">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                        </div>
                    </li>
                    <li v-if="filteredOptions.length === 0" class="px-5 py-8 text-center">
                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-tight">Sin coincidencias para "{{ searchQuery }}"</span>
                    </li>
                </ul>
            </div>
        </div>

        <div v-if="error" class="text-red-500 text-[10px] font-black uppercase tracking-widest mt-1 ml-1">{{ error }}</div>
    </div>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

.custom-scrollbar::-webkit-scrollbar { width: 5px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
</style>
