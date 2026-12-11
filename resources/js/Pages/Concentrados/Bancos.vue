<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    rows: { type: Array, default: () => [] },
    bankColumns: { type: Array, default: () => [] },
});

const search = ref('');
const selectedBank = ref('');
const onlyWithAccounts = ref(true);

const visibleBanks = computed(() => {
    if (!selectedBank.value) return props.bankColumns;
    return props.bankColumns.filter((b) => b.banco === selectedBank.value);
});

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase();

    return props.rows.filter((row) => {
        if (onlyWithAccounts.value && row.total_bancos === 0) return false;
        if (selectedBank.value && !row.cells[selectedBank.value]) return false;
        if (q) {
            const haystack = `${row.clave} ${row.razon_social}`.toLowerCase();
            if (!haystack.includes(q)) return false;
        }
        return true;
    });
});

const badgeClass = (cat) => {
    if (cat === 'tdc') return 'bg-amber-100 text-amber-800 border-amber-200';
    if (cat === 'credito') return 'bg-red-100 text-red-800 border-red-200';
    if (cat === 'terminal') return 'bg-purple-100 text-purple-800 border-purple-200';
    return 'bg-emerald-100 text-emerald-800 border-emerald-200';
};
</script>

<template>
    <Head title="Matriz de Bancos" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        Matriz de Bancos por Afiliado
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Réplica de 000 Bancos.xlsx — Qué cuentas y productos tiene abiertos cada afiliado por banco.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 text-[11px] font-medium">
                    <span class="px-2 py-1 rounded border bg-emerald-100 text-emerald-800 border-emerald-200">Débito / Nómina / Emp</span>
                    <span class="px-2 py-1 rounded border bg-amber-100 text-amber-800 border-amber-200">TDC</span>
                    <span class="px-2 py-1 rounded border bg-red-100 text-red-800 border-red-200">Crédito (CP)</span>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 shadow-theme-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col md:flex-row gap-3 items-stretch md:items-center justify-between">
                    <div class="flex flex-col sm:flex-row gap-3 flex-1">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Buscar afiliado por clave o nombre..."
                            class="w-full sm:max-w-xs px-3.5 py-2 border border-gray-200 rounded-lg text-sm text-gray-800 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                        />
                        <select
                            v-model="selectedBank"
                            class="px-3.5 py-2 border border-gray-200 rounded-lg text-sm text-gray-800 bg-white focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                        >
                            <option value="">Todos los bancos ({{ bankColumns.length }})</option>
                            <option v-for="b in bankColumns" :key="b.banco" :value="b.banco">
                                {{ b.banco }} ({{ b.count }})
                            </option>
                        </select>
                    </div>

                    <div class="flex items-center gap-4">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 cursor-pointer select-none">
                            <input type="checkbox" v-model="onlyWithAccounts" class="rounded border-gray-300 text-[#465FFF]" />
                            Solo afiliados con cuentas
                        </label>
                        <span class="text-xs text-gray-500">
                            <strong class="text-gray-800">{{ filteredRows.length }}</strong> afiliados
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse whitespace-nowrap text-xs">
                        <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                            <tr>
                                <th class="sticky left-0 z-20 w-14 min-w-[56px] bg-gray-50 px-3 py-3 border-r border-gray-200 font-semibold">Clave</th>
                                <th class="sticky left-14 z-20 bg-gray-50 px-4 py-3 border-r border-gray-200 font-semibold min-w-[220px]">Nombre Completo</th>
                                <th class="px-3 py-3 text-center border-r border-gray-200 font-semibold">Total</th>
                                <th
                                    v-for="col in visibleBanks"
                                    :key="col.banco"
                                    class="px-3 py-3 text-center border-r border-gray-100 font-semibold min-w-[110px]"
                                >
                                    <div class="text-gray-800">{{ col.banco }}</div>
                                    <div class="text-[10px] font-normal text-gray-400">{{ col.count }} prod.</div>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="row in filteredRows" :key="row.client_id" class="hover:bg-gray-50/80">
                                <td class="sticky left-0 z-10 w-14 min-w-[56px] bg-white px-3 py-2.5 border-r border-gray-200 font-mono text-gray-500">
                                    {{ row.clave || '-' }}
                                </td>
                                <td class="sticky left-14 z-10 bg-white px-4 py-2.5 border-r border-gray-200 font-medium text-gray-900">
                                    <Link :href="route('clients.show', row.client_id)" class="hover:text-[#465FFF] hover:underline">
                                        {{ row.razon_social }}
                                    </Link>
                                </td>
                                <td class="px-3 py-2.5 text-center border-r border-gray-200 font-semibold text-gray-700">
                                    {{ row.total_bancos }}
                                </td>
                                <td
                                    v-for="col in visibleBanks"
                                    :key="col.banco"
                                    class="px-2 py-2 text-center border-r border-gray-100 align-middle"
                                >
                                    <div v-if="row.cells[col.banco]" class="flex flex-wrap justify-center gap-1">
                                        <span
                                            v-for="(item, i) in row.cells[col.banco]"
                                            :key="i"
                                            :title="item.producto + (item.abierta ? ' (Abierta)' : '')"
                                            class="inline-flex items-center px-1.5 py-0.5 rounded border text-[10px] font-semibold"
                                            :class="badgeClass(item.categoria)"
                                        >
                                            {{ item.tag }}
                                        </span>
                                    </div>
                                    <span v-else class="text-gray-200">-</span>
                                </td>
                            </tr>

                            <tr v-if="filteredRows.length === 0">
                                <td :colspan="3 + visibleBanks.length" class="px-6 py-10 text-center text-sm text-gray-400">
                                    No hay resultados para los filtros seleccionados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
