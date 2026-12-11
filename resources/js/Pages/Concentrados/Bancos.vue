<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    rows: { type: Array, default: () => [] },
    bankGroups: { type: Array, default: () => [] },
});

const search = ref('');
const selectedBank = ref('');
const categoryFilter = ref('debito'); // 'debito' (igual a 000 Bancos.xlsx) | 'all' | 'creditos'
const onlyWithAccounts = ref(false);

const visibleGroups = computed(() => {
    return props.bankGroups
        .filter((g) => !selectedBank.value || g.banco === selectedBank.value)
        .map((g) => {
            const cols = g.columns.filter((c) => {
                if (categoryFilter.value === 'debito') {
                    return c.categoria === 'debito';
                }
                if (categoryFilter.value === 'creditos') {
                    return c.categoria === 'tdc' || c.categoria === 'credito';
                }
                return true;
            });
            return { ...g, columns: cols };
        })
        .filter((g) => g.columns.length > 0);
});

const flatVisibleColumns = computed(() => {
    const out = [];
    for (const g of visibleGroups.value) {
        for (const c of g.columns) {
            out.push({ ...c, banco: g.banco, code: g.code });
        }
    }
    return out;
});

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase();
    const visibleKeys = new Set(flatVisibleColumns.value.map((c) => c.key));

    return props.rows
        .map((row) => {
            let visibleCount = 0;
            for (const key of Object.keys(row.cells || {})) {
                if (visibleKeys.has(key)) visibleCount++;
            }
            return { ...row, visible_count: visibleCount };
        })
        .filter((row) => {
            if (onlyWithAccounts.value && row.visible_count === 0) return false;
            if (selectedBank.value && row.visible_count === 0) return false;
            if (q) {
                const haystack = `${row.clave} ${row.razon_social}`.toLowerCase();
                if (!haystack.includes(q)) return false;
            }
            return true;
        });
});

// Totales por sub-columna recalculados en vivo
const columnTotals = computed(() => {
    const counts = {};
    for (const col of flatVisibleColumns.value) {
        counts[col.key] = 0;
    }
    for (const row of filteredRows.value) {
        for (const col of flatVisibleColumns.value) {
            if (row.cells && row.cells[col.key]) {
                counts[col.key]++;
            }
        }
    }
    return counts;
});

const totalVisibleSi = computed(() => {
    return Object.values(columnTotals.value).reduce((a, b) => a + b, 0);
});

const cellBadgeClass = (cat) => {
    if (cat === 'tdc') return 'bg-amber-100 text-amber-800 border-amber-200';
    if (cat === 'credito') return 'bg-red-100 text-red-800 border-red-200';
    if (cat === 'terminal') return 'bg-purple-100 text-purple-800 border-purple-200';
    return 'bg-emerald-100 text-emerald-800 border-emerald-200';
};

const cellTooltip = (cell) => {
    const parts = [cell.producto];
    if (cell.cuenta_clabe) parts.push('CLABE: ' + cell.cuenta_clabe);
    if (cell.numero_cuenta && cell.numero_cuenta !== cell.cuenta_clabe) parts.push('Cta: ' + cell.numero_cuenta);
    if (cell.saldo !== null && cell.saldo !== undefined && cell.saldo !== 0) parts.push('Saldo: $' + Number(cell.saldo).toLocaleString('es-MX', { minimumFractionDigits: 2 }));
    if (cell.adeudo_pago !== null && cell.adeudo_pago !== undefined && cell.adeudo_pago !== 0) parts.push('Adeudo: $' + Number(cell.adeudo_pago).toLocaleString('es-MX', { minimumFractionDigits: 2 }));
    return parts.join(' | ');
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
                        Réplica de 000 Bancos.xlsx — Sub-columnas por tipo de cuenta (Empresarial, Nómina 1, Nómina 2, CD, NABE, etc.).
                    </p>
                </div>

                <!-- Selector de vista -->
                <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 shadow-theme-xs">
                    <button
                        type="button"
                        @click="categoryFilter = 'debito'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors"
                        :class="categoryFilter === 'debito' ? 'bg-[#465FFF] text-white' : 'text-gray-600 hover:text-gray-900'"
                    >
                        Cuentas (000 Bancos)
                    </button>
                    <button
                        type="button"
                        @click="categoryFilter = 'all'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors"
                        :class="categoryFilter === 'all' ? 'bg-[#465FFF] text-white' : 'text-gray-600 hover:text-gray-900'"
                    >
                        Todo (+ TDC y Créditos)
                    </button>
                    <button
                        type="button"
                        @click="categoryFilter = 'creditos'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors"
                        :class="categoryFilter === 'creditos' ? 'bg-[#465FFF] text-white' : 'text-gray-600 hover:text-gray-900'"
                    >
                        Solo TDC / Créditos
                    </button>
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
                            <option value="">Todos los bancos ({{ bankGroups.length }})</option>
                            <option v-for="g in bankGroups" :key="g.banco" :value="g.banco">
                                {{ g.code }} {{ g.banco }}
                            </option>
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 cursor-pointer select-none">
                            <input type="checkbox" v-model="onlyWithAccounts" class="rounded border-gray-300 text-[#465FFF]" />
                            Ocultar afiliados sin cuentas
                        </label>
                        <span class="text-xs text-gray-500">
                            <strong class="text-gray-800">{{ filteredRows.length }}</strong> afiliados |
                            <strong class="text-emerald-700">{{ totalVisibleSi }}</strong> cuentas
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto max-h-[72vh]">
                    <table class="w-full text-left border-collapse whitespace-nowrap text-xs">
                        <thead class="sticky top-0 z-30">
                            <!-- Fila 1: Bancos agrupados con colspan exacto -->
                            <tr class="border-b border-gray-200">
                                <th
                                    rowspan="2"
                                    class="sticky left-0 z-40 w-14 min-w-[56px] bg-gray-100 px-3 py-2.5 border-r border-gray-200 font-bold text-gray-700 align-bottom"
                                >
                                    Clave
                                </th>
                                <th
                                    rowspan="2"
                                    class="sticky left-14 z-40 bg-gray-100 px-4 py-2.5 border-r border-gray-200 font-bold text-gray-700 min-w-[230px] align-bottom"
                                >
                                    Nombre Completo
                                </th>
                                <th
                                    rowspan="2"
                                    class="bg-gray-100 px-3 py-2.5 text-center border-r border-gray-200 font-bold text-gray-700 align-bottom"
                                >
                                    Total
                                </th>
                                <th
                                    v-for="(group, gIdx) in visibleGroups"
                                    :key="group.banco"
                                    :colspan="group.columns.length"
                                    class="px-3 py-2 text-center font-bold border-r border-gray-200 uppercase tracking-wide text-[11px]"
                                    :class="gIdx % 2 === 0 ? 'bg-slate-100 text-slate-800' : 'bg-blue-50 text-[#3641F5]'"
                                >
                                    {{ group.code }} {{ group.banco }}
                                </th>
                            </tr>

                            <!-- Fila 2: Sub-columnas exactas (Cuenta Empresarial 1, Cuenta Nomina 1, Cuenta Nomina 2, etc.) -->
                            <tr class="border-b-2 border-gray-300">
                                <template v-for="(group, gIdx) in visibleGroups" :key="'sub-' + group.banco">
                                    <th
                                        v-for="col in group.columns"
                                        :key="col.key"
                                        class="px-2.5 py-2 text-center font-semibold border-r border-gray-200 text-[11px] min-w-[105px]"
                                        :class="gIdx % 2 === 0 ? 'bg-gray-50 text-gray-700' : 'bg-blue-50/40 text-gray-700'"
                                    >
                                        {{ col.label }}
                                    </th>
                                </template>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            <!-- Fila de totales por sub-columna -->
                            <tr class="bg-blue-50/70 font-bold text-gray-900 border-b-2 border-blue-200">
                                <td class="sticky left-0 z-10 w-14 min-w-[56px] bg-blue-50 px-3 py-2 border-r border-blue-200 text-[#465FFF]">
                                    TOTAL
                                </td>
                                <td class="sticky left-14 z-10 bg-blue-50 px-4 py-2 border-r border-blue-200 text-gray-700">
                                    {{ filteredRows.length }} afiliados visibles
                                </td>
                                <td class="px-3 py-2 text-center border-r border-blue-200 text-emerald-700 font-mono">
                                    {{ totalVisibleSi }}
                                </td>
                                <td
                                    v-for="col in flatVisibleColumns"
                                    :key="'tot-' + col.key"
                                    class="px-2 py-2 text-center border-r border-blue-100 font-mono"
                                    :class="columnTotals[col.key] > 0 ? 'text-gray-900' : 'text-gray-300'"
                                >
                                    {{ columnTotals[col.key] }}
                                </td>
                            </tr>

                            <!-- Filas de afiliados -->
                            <tr v-for="row in filteredRows" :key="row.client_id" class="hover:bg-gray-50/90">
                                <td class="sticky left-0 z-10 w-14 min-w-[56px] bg-white px-3 py-2 border-r border-gray-200 font-mono text-gray-500">
                                    {{ row.clave || '-' }}
                                </td>
                                <td class="sticky left-14 z-10 bg-white px-4 py-2 border-r border-gray-200 font-medium text-gray-900">
                                    <Link :href="route('clients.show', row.client_id)" class="hover:text-[#465FFF] hover:underline">
                                        {{ row.razon_social }}
                                    </Link>
                                </td>
                                <td class="px-3 py-2 text-center border-r border-gray-200 font-semibold text-gray-700 font-mono">
                                    {{ row.visible_count }}
                                </td>
                                <td
                                    v-for="col in flatVisibleColumns"
                                    :key="row.client_id + '-' + col.key"
                                    class="px-2 py-2 text-center border-r border-gray-100"
                                >
                                    <span
                                        v-if="row.cells && row.cells[col.key]"
                                        :title="cellTooltip(row.cells[col.key])"
                                        class="inline-flex items-center justify-center px-2 py-0.5 rounded border text-[11px] font-bold"
                                        :class="cellBadgeClass(row.cells[col.key].categoria)"
                                    >
                                        Sí
                                    </span>
                                    <span v-else class="text-gray-200">-</span>
                                </td>
                            </tr>

                            <tr v-if="filteredRows.length === 0">
                                <td :colspan="3 + flatVisibleColumns.length" class="px-6 py-10 text-center text-sm text-gray-400">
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
