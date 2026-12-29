<script setup>
import { ref, computed, watch } from 'vue';
import AppModal from '@/Components/AppModal.vue';

const props = defineProps({
    show: Boolean,
    title: {
        type: String,
        default: 'Buscador'
    },
    items: {
        type: Array,
        required: true
    },
    columns: {
        type: Array,
        required: true
    },
    searchPlaceholder: {
        type: String,
        default: 'Buscar por coincidencia...'
    }
});

const emit = defineEmits(['close', 'select']);

const search = ref('');

const filteredItems = computed(() => {
    if (!search.value) return props.items;
    const query = search.value.toLowerCase();
    return props.items.filter(item => {
        return props.columns.some(col => 
            String(item[col.key] || '').toLowerCase().includes(query)
        );
    });
});

const close = () => {
    search.value = '';
    emit('close');
};

const selectItem = (item) => {
    emit('select', item);
    close();
};

watch(() => props.show, (newVal) => {
    if (newVal) search.value = '';
});
</script>

<template>
    <AppModal :show="show" @close="close" max-width="4xl" :raw="true">
        <div class="flex flex-col h-[85dvh] sm:h-[80vh] bg-white/95 backdrop-blur-xl rounded-2xl overflow-hidden shadow-[0_24px_48px_-12px_rgba(16,24,40,0.22)] border border-gray-200/80">
            <!-- Header TailAdmin -->
            <div class="px-4 sm:px-6 py-4 bg-white/85 backdrop-blur-md border-b border-gray-100 flex items-center justify-between gap-2 sticky top-0 z-[100]">
                <div>
                    <h3 class="text-base font-semibold text-gray-800">{{ title }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Búsqueda rápida en catálogo de registros.</p>
                </div>
                <button @click="close" class="p-2 text-gray-500 hover:text-gray-600 rounded-lg hover:bg-gray-100 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- Search Input Area -->
            <div class="px-4 sm:px-6 py-3 sm:py-4 bg-gray-50/75 border-b border-gray-100">
                <div class="relative">
                    <div class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <input 
                        type="text" 
                        v-model="search"
                        :placeholder="searchPlaceholder"
                        class="h-10 w-full pl-10 pr-4 bg-white border border-gray-300 rounded-lg text-sm text-gray-800 placeholder-gray-400 shadow-theme-xs focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/10 outline-none"
                        autofocus
                    />
                </div>
            </div>

            <!-- Results Table -->
            <div class="flex-1 overflow-y-auto bg-white p-3 sm:p-6">
                <div v-if="filteredItems.length > 0" class="rounded-xl border border-gray-200 overflow-x-auto shadow-theme-xs">
                    <table class="w-full text-left">
                        <thead class="bg-gray-50/75 border-b border-gray-100 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            <tr>
                                <th v-for="col in columns" :key="col.key" class="px-4 py-4">
                                    {{ col.label }}
                                </th>
                                <th class="px-4 py-4 text-right w-[110px]">
                                    Acción
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr v-for="item in filteredItems" :key="item.id" class="hover:bg-gray-50/50">
                                <td v-for="col in columns" :key="col.key" class="px-4 py-4">
                                    <p class="font-medium text-gray-800 leading-relaxed">
                                        {{ item[col.key] }}
                                    </p>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <button 
                                        @click="selectItem(item)"
                                        class="rounded-lg bg-[#465FFF] hover:bg-[#3641F5] text-white text-xs font-medium px-4 py-2 shadow-theme-xs transition-colors"
                                    >
                                        Seleccionar
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div v-else class="flex flex-col items-center justify-center h-full p-10 text-center">
                    <svg class="w-10 h-10 text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <h4 class="text-sm font-semibold text-gray-700">Sin Coincidencias</h4>
                    <p class="text-xs text-gray-500 mt-1">Intenta con otros términos de búsqueda.</p>
                </div>
            </div>

            <!-- Footer Bar -->
            <div class="px-6 py-4 bg-gray-50/75 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                <span>Resultados: {{ filteredItems.length }}</span>
                <span>Catálogo de Selección</span>
            </div>
        </div>
    </AppModal>
</template>
