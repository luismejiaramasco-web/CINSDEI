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
const statusFilter = ref('all'); // 'all' | 'nomina' | 'empresarial' | 'credito' | 'none'
const includeCreditCols = ref(false);

const selectStatusFilter = (mode) => {
    statusFilter.value = mode;
    if (mode === 'credito') {
        includeCreditCols.value = true;
    }
};

// Columnas visibles según banco seleccionado y si se incluyen TDC / Créditos
const visibleGroups = computed(() => {
    return props.bankGroups
        .filter((g) => !selectedBank.value || g.banco === selectedBank.value)
        .map((g) => {
            const cols = g.columns.filter((c) => {
                if (includeCreditCols.value) {
                    return true;
                }
                return c.categoria === 'debito';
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

// Enriquecer cada afiliado con banderas calculadas en el ámbito del banco seleccionado (o todos los bancos)
const enrichedRows = computed(() => {
    const bank = selectedBank.value;
    const visibleKeys = new Set(flatVisibleColumns.value.map((c) => c.key));

    return props.rows.map((row) => {
        const allCells = Object.entries(row.cells || {});
        const scopedCells = bank
            ? allCells.filter(([, cell]) => cell.banco === bank)
            : allCells;

        let hasNomina = false;
        let hasEmpresarial = false;
        let hasCredito = false;
        let visibleCount = 0;

        for (const [key, cell] of scopedCells) {
            if (cell.tipo === 'nomina' || cell.tipo === 'digital') {
                hasNomina = true;
            }
            if (cell.tipo === 'empresarial') {
                hasEmpresarial = true;
            }
            if (cell.tipo === 'credito' || cell.categoria === 'tdc' || cell.categoria === 'credito') {
                hasCredito = true;
            }
            if (visibleKeys.has(key)) {
                visibleCount++;
            }
        }

        const hasAny = scopedCells.length > 0;

        return {
            ...row,
            has_nomina: hasNomina,
            has_empresarial: hasEmpresarial,
            has_credito: hasCredito,
            has_any: hasAny,
            scoped_total: scopedCells.length,
            visible_count: visibleCount,
        };
    });
});

// Contadores para las 5 tarjetas clicables (respetan el banco seleccionado y la búsqueda)
const summaryCounts = computed(() => {
    const q = search.value.trim().toLowerCase();
    const base = enrichedRows.value.filter((row) => {
        if (!q) return true;
        return `${row.clave} ${row.razon_social}`.toLowerCase().includes(q);
    });

    return {
        all: base.length,
        nomina: base.filter((r) => r.has_nomina).length,
        empresarial: base.filter((r) => r.has_empresarial).length,
        credito: base.filter((r) => r.has_credito).length,
        none: base.filter((r) => !r.has_any).length,
    };
});

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase();

    return enrichedRows.value.filter((row) => {
        if (q && !`${row.clave} ${row.razon_social}`.toLowerCase().includes(q)) {
            return false;
        }
        if (statusFilter.value === 'nomina') return row.has_nomina;
        if (statusFilter.value === 'empresarial') return row.has_empresarial;
        if (statusFilter.value === 'credito') return row.has_credito;
        if (statusFilter.value === 'none') return !row.has_any;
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
    if (cell.saldo !== null && cell.saldo !== undefined && cell.saldo !== 0) {
        parts.push('Saldo: $' + Number(cell.saldo).toLocaleString('es-MX', { minimumFractionDigits: 2 }));
    }
    if (cell.adeudo_pago !== null && cell.adeudo_pago !== undefined && cell.adeudo_pago !== 0) {
        parts.push('Adeudo: $' + Number(cell.adeudo_pago).toLocaleString('es-MX', { minimumFractionDigits: 2 }));
    }
    return parts.join(' | ');
};
</script>

<template>
    <Head title="Matriz de Bancos" />

    <AuthenticatedLayout>
        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        Matriz de Bancos
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Réplica de 000 Bancos.xlsx — Em1, Em2, No1, No2, CD, NABE, Nomina 1..4 y filtros por tipo de cuenta.
                    </p>
                </div>

                <label class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-theme-xs cursor-pointer select-none">
                    <input
                        type="checkbox"
                        v-model="includeCreditCols"
                        class="rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]/20"
                    />
                    Mostrar también columnas de TDC y Crédito
                </label>
            </div>

            <!-- 5 Tarjetas de Filtro Rápido -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <button
                    type="button"
                    @click="selectStatusFilter('all')"
                    class="text-left rounded-2xl border p-3.5 transition-all shadow-theme-xs"
                    :class="statusFilter === 'all' ? 'border-[#465FFF] bg-blue-50/70 ring-2 ring-[#465FFF]/15' : 'border-gray-200 bg-white hover:border-gray-300'"
                >
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Todos</p>
                    <p class="text-2xl font-bold text-gray-900 font-mono mt-0.5">{{ summaryCounts.all }}</p>
                    <p class="text-[11px] text-gray-400">Afiliados totales</p>
                </button>

                <button
                    type="button"
                    @click="selectStatusFilter('nomina')"
                    class="text-left rounded-2xl border p-3.5 transition-all shadow-theme-xs"
                    :class="statusFilter === 'nomina' ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-500/15' : 'border-gray-200 bg-white hover:border-gray-300'"
                >
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Con Nómina</p>
                    <p class="text-2xl font-bold text-emerald-700 font-mono mt-0.5">{{ summaryCounts.nomina }}</p>
                    <p class="text-[11px] text-gray-400">No1, No2, Nomina 1..4</p>
                </button>

                <button
                    type="button"
                    @click="selectStatusFilter('empresarial')"
                    class="text-left rounded-2xl border p-3.5 transition-all shadow-theme-xs"
                    :class="statusFilter === 'empresarial' ? 'border-indigo-500 bg-indigo-50/70 ring-2 ring-indigo-500/15' : 'border-gray-200 bg-white hover:border-gray-300'"
                >
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-700">Con Empresariales</p>
                    <p class="text-2xl font-bold text-indigo-700 font-mono mt-0.5">{{ summaryCounts.empresarial }}</p>
                    <p class="text-[11px] text-gray-400">Em1, Em2, Inv. Negocios</p>
                </button>

                <button
                    type="button"
                    @click="selectStatusFilter('credito')"
                    class="text-left rounded-2xl border p-3.5 transition-all shadow-theme-xs"
                    :class="statusFilter === 'credito' ? 'border-amber-500 bg-amber-50/70 ring-2 ring-amber-500/15' : 'border-gray-200 bg-white hover:border-gray-300'"
                >
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">Con Crédito / TDC</p>
                    <p class="text-2xl font-bold text-amber-700 font-mono mt-0.5">{{ summaryCounts.credito }}</p>
                    <p class="text-[11px] text-gray-400">TDC y Préstamos (CP)</p>
                </button>

                <button
                    type="button"
                    @click="selectStatusFilter('none')"
                    class="text-left rounded-2xl border p-3.5 transition-all shadow-theme-xs col-span-2 sm:col-span-1"
                    :class="statusFilter === 'none' ? 'border-red-500 bg-red-50/70 ring-2 ring-red-500/15' : 'border-gray-200 bg-white hover:border-gray-300'"
                >
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-red-700">Sin Nada</p>
                    <p class="text-2xl font-bold text-red-600 font-mono mt-0.5">{{ summaryCounts.none }}</p>
                    <p class="text-[11px] text-gray-400">
                        {{ selectedBank ? 'Sin cuentas en ' + selectedBank : 'Sin ninguna cuenta' }}
                    </p>
                </button>
            </div>

            <!-- Tabla Matriz -->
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

                    <div class="text-xs text-gray-500">
                        Mostrando <strong class="text-gray-800">{{ filteredRows.length }}</strong> afiliados |
                        <strong class="text-emerald-700">{{ totalVisibleSi }}</strong> marcas "Sí" visibles
                    </div>
                </div>

                <div class="overflow-x-auto max-h-[70vh]">
                    <table class="w-full text-left border-collapse whitespace-nowrap text-xs">
                        <thead class="sticky top-0 z-30">
                            <!-- Fila 1: Bancos con colspan exacto -->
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
                                    Estado
                                </th>
                                <th
                                    v-for="(group, gIdx) in visibleGroups"
                                    :key="group.banco"
                                    :colspan="group.columns.length"
                                    class="px-3 py-2 text-center font-bold border-r border-gray-300 uppercase tracking-wide text-[11px]"
                                    :class="gIdx % 2 === 0 ? 'bg-slate-100 text-slate-800' : 'bg-blue-50 text-[#3641F5]'"
                                >
                                    {{ group.code }} {{ group.banco }}
                                </th>
                            </tr>

                            <!-- Fila 2: Sub-columnas exactas de 000 Bancos.xlsx -->
                            <tr class="border-b-2 border-gray-300">
                                <template v-for="(group, gIdx) in visibleGroups" :key="'sub-' + group.banco">
                                    <th
                                        v-for="(col, cIdx) in group.columns"
                                        :key="col.key"
                                        class="px-2.5 py-2 text-center font-semibold text-[11px] min-w-[68px]"
                                        :class="[
                                            gIdx % 2 === 0 ? 'bg-gray-50 text-gray-700' : 'bg-blue-50/40 text-gray-700',
                                            cIdx === group.columns.length - 1 ? 'border-r border-gray-300' : 'border-r border-gray-200'
                                        ]"
                                    >
                                        {{ col.label }}
                                    </th>
                                </template>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            <!-- Fila TOTAL por sub-columna -->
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
                            <tr
                                v-for="row in filteredRows"
                                :key="row.client_id"
                                class="hover:bg-gray-50/90"
                                :class="!row.has_any ? 'bg-red-50/20' : ''"
                            >
                                <td
                                    class="sticky left-0 z-10 w-14 min-w-[56px] px-3 py-2 border-r border-gray-200 font-mono text-gray-500"
                                    :class="!row.has_any ? 'bg-red-50/40' : 'bg-white'"
                                >
                                    {{ row.clave || '-' }}
                                </td>
                                <td
                                    class="sticky left-14 z-10 px-4 py-2 border-r border-gray-200 font-medium text-gray-900"
                                    :class="!row.has_any ? 'bg-red-50/40' : 'bg-white'"
                                >
                                    <Link :href="route('clients.show', row.client_id)" class="hover:text-[#465FFF] hover:underline">
                                        {{ row.razon_social }}
                                    </Link>
                                </td>
                                <td class="px-3 py-2 text-center border-r border-gray-200">
                                    <span
                                        v-if="!row.has_any"
                                        class="inline-flex items-center px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-semibold text-[10px]"
                                    >
                                        Sin nada
                                    </span>
                                    <span v-else class="font-semibold text-gray-700 font-mono">
                                        {{ row.scoped_total }}
                                    </span>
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
                                    No hay afiliados que coincidan con los filtros seleccionados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
