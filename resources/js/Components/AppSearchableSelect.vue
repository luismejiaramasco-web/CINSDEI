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

const filteredOptions = computed(() => {
    if (!searchQuery.value) return props.options;
    const query = searchQuery.value.toLowerCase();
    return props.options.filter(option => 
        String(option[props.labelProp]).toLowerCase().includes(query)
    );
});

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
        <label v-if="label" class="block text-sm font-medium text-gray-700 mb-1.5">
            {{ label }} <span v-if="required" class="text-[#F04438]">*</span>
        </label>
        
        <div 
            @click="toggleDropdown"
            class="h-11 relative w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-sm text-gray-800 cursor-pointer shadow-theme-xs transition-colors hover:border-[#465FFF] focus-within:ring-3 focus-within:ring-[#465FFF]/10 focus-within:border-[#465FFF]"
            :class="[
                { 'ring-3 ring-[#465FFF]/10 border-[#465FFF]': isOpen },
                { 'border-[#F04438] bg-red-50/20': error },
                { 'opacity-50 cursor-not-allowed bg-gray-50': disabled }
            ]"
        >
            <div class="flex items-center justify-between gap-2 h-full overflow-hidden">
                <span v-if="!isOpen" 
                    class="truncate"
                    :class="selectedLabel ? 'text-gray-800 font-medium' : 'text-gray-400'"
                >
                    {{ selectedLabel || placeholder }}
                </span>
                
                <input 
                    v-if="isOpen"
                    type="text" 
                    v-model="searchQuery"
                    @click.stop
                    class="w-full bg-transparent border-none p-0 focus:ring-0 text-sm font-medium text-gray-800 placeholder-gray-400"
                    :placeholder="placeholder"
                    autofocus
                />

                <div class="flex items-center gap-1.5 shrink-0">
                    <button v-if="modelValue && !disabled" @click="clearSelection" type="button" class="text-gray-400 hover:text-[#F04438] transition-colors p-0.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                    <button v-if="searchColumns.length > 0 && !disabled" @click.stop="isModalOpen = true" type="button" class="text-[#465FFF] hover:text-[#3641F5] p-1 rounded-md bg-[#ECF3FF] shadow-theme-xs" title="Explorar catálogo completo">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </button>
                    <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="{ 'rotate-180 text-[#465FFF]': isOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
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
            class="absolute z-[100] w-full mt-1.5 bg-white border border-gray-200 rounded-xl shadow-theme-lg overflow-hidden"
        >
            <div class="max-h-[260px] overflow-y-auto">
                <ul class="divide-y divide-gray-100">
                    <li v-for="option in filteredOptions" :key="option[valueProp]"
                        @click="selectOption(option)"
                        class="px-4 py-2.5 hover:bg-[#ECF3FF] cursor-pointer transition-colors group/item"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-gray-700 group-hover/item:text-[#465FFF]">{{ option[labelProp] }}</span>
                            <div v-if="option[valueProp] == modelValue" class="text-[#465FFF]">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                        </div>
                    </li>
                    <li v-if="filteredOptions.length === 0" class="px-4 py-6 text-center">
                        <span class="text-xs text-gray-400">Sin coincidencias para "{{ searchQuery }}"</span>
                    </li>
                </ul>
            </div>
        </div>

        <div v-if="error" class="text-[#F04438] text-xs font-medium mt-1">{{ error }}</div>
    </div>
</template>
