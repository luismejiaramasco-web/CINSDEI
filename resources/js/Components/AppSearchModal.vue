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
        required: true // e.g. [{ label: 'Nombre', key: 'nombre' }, { label: 'SKU', key: 'sku' }]
    },
    searchPlaceholder: {
        type: String,
        default: 'ESCRIBE PARA BUSCAR...'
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
        <div class="flex flex-col h-[80vh] bg-white rounded-3xl overflow-hidden shadow-2xl border border-slate-200">
            <!-- Header -->
            <div class="px-8 py-5 bg-white border-b border-slate-100 flex items-center justify-between sticky top-0 z-[100]">
                <div class="flex items-center gap-4">
                    <div class="w-1.5 h-8 bg-[#0091DA] rounded-full shadow-[0_0_10px_rgba(0,145,218,0.2)]"></div>
                    <div>
                        <h3 class="text-lg font-black text-slate-950 tracking-tight uppercase">{{ title }}</h3>
                        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-0.5">Buscador Integrado de Registros</p>
                    </div>
                </div>
                <button @click="close" class="p-2 text-slate-400 hover:text-red-500 transition-colors bg-slate-50 rounded-xl">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- Search Area -->
            <div class="px-8 py-6 bg-slate-50/50 border-b border-slate-100">
                <div class="relative group">
                    <div class="absolute left-5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-[#0091DA] transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <input 
                        type="text" 
                        v-model="search"
                        :placeholder="searchPlaceholder"
                        class="w-full pl-14 pr-6 py-4 bg-white border-2 border-slate-200 rounded-2xl text-[13px] font-black text-slate-900 placeholder-slate-300 focus:border-[#0091DA] focus:ring-4 focus:ring-blue-50 outline-none transition-all uppercase"
                        autofocus
                    />
                </div>
            </div>

            <!-- Results Table -->
            <div class="flex-1 overflow-y-auto bg-white p-8">
                <div v-if="filteredItems.length > 0" class="rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200">
                                <th v-for="col in columns" :key="col.key" class="px-6 py-4 text-[10px] font-black text-slate-500 uppercase tracking-widest">
                                    {{ col.label }}
                                </th>
                                <th class="px-6 py-4 text-right text-[10px] font-black text-slate-500 uppercase tracking-widest w-[120px]">
                                    Acción
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in filteredItems" :key="item.id" class="hover:bg-blue-50/30 transition-colors group">
                                <td v-for="col in columns" :key="col.key" class="px-6 py-5">
                                    <p class="text-[12px] font-bold text-slate-950 uppercase pr-4 leading-relaxed">
                                        {{ item[col.key] }}
                                    </p>
                                </td>
                                <td class="px-6 py-5 text-right">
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

                <!-- Empty State -->
                <div v-else class="flex flex-col items-center justify-center h-full p-10 text-center">
                    <div class="mb-4 bg-slate-50 p-6 rounded-full">
                        <svg class="w-10 h-10 text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <h4 class="text-slate-900 font-black uppercase tracking-tight text-sm mb-1">Sin Coincidencias</h4>
                    <p class="text-slate-400 font-bold text-[10px] uppercase tracking-widest">Intenta con otros términos de búsqueda.</p>
                </div>
            </div>

            <!-- Footer Footer Bar -->
            <div class="px-8 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Resultados encontrados: {{ filteredItems.length }}</span>
                <span class="text-[9px] font-black text-[#0091DA] uppercase tracking-widest">RAMSI Industrial Search Engine</span>
            </div>
        </div>
    </AppModal>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb { background-color: #CBD5E1; border-radius: 10px; }
</style>
