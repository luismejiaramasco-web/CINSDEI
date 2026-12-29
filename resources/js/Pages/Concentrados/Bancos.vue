<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useTheme } from '@/composables/useTheme';

const { isDark } = useTheme();

const props = defineProps({
    rows: { type: Array, default: () => [] },
    bankGroups: { type: Array, default: () => [] },
});

const search = ref('');
const selectedBank = ref('');
const statusFilter = ref('all'); // 'all' | 'nomina' | 'empresarial' | 'credito' | 'none'
const includeCreditCols = ref(false);
const mobileViewMode = ref('cards'); // 'cards' | 'table'
const activeMobileCell = ref(null); // { rowId, key, banco, label, cell }

const toggleMobileCell = (rowId, banco, label, cell) => {
    const key = `${rowId}||${banco}||${label}`;
    if (activeMobileCell.value && activeMobileCell.value.key === key) {
        activeMobileCell.value = null;
    } else {
        activeMobileCell.value = { rowId, key, banco, label, cell };
    }
};

const selectStatusFilter = (mode) => {
    statusFilter.value = mode;
    if (mode === 'credito') {
        includeCreditCols.value = true;
    }
};

// Columnas visibles según banco seleccionado y el filtro activo (Nómina / Empresarial / Crédito / Todos)
const visibleGroups = computed(() => {
    const mode = statusFilter.value;

    return props.bankGroups
        .filter((g) => !selectedBank.value || g.banco === selectedBank.value)
        .map((g) => {
            const cols = g.columns.filter((c) => {
                if (mode === 'nomina') {
                    return c.tipo === 'nomina' || c.tipo === 'digital';
                }
                if (mode === 'empresarial') {
                    return c.tipo === 'empresarial';
                }
                if (mode === 'credito') {
                    return c.tipo === 'credito' || c.categoria === 'tdc' || c.categoria === 'credito';
                }
                if (includeCreditCols.value) {
                    return true;
                }
                return c.categoria === 'debito';
            });
            return { ...g, columns: cols };
        })
        .filter((g) => {
            if (g.columns.length === 0) return false;
            // En filtros específicos (sin banco fijo), ocultar bancos sin ningún registro de ese tipo
            if (!selectedBank.value && (mode === 'empresarial' || mode === 'credito' || mode === 'nomina')) {
                return g.columns.some((c) => c.count > 0);
            }
            return true;
        });
});

const flatVisibleColumns = computed(() => {
    const out = [];
    for (const g of visibleGroups.value) {
        g.columns.forEach((c, idx) => {
            out.push({
                ...c,
                banco: g.banco,
                code: g.code,
                isLastInGroup: idx === g.columns.length - 1,
            });
        });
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

const BANK_COLORS = {
    'BANAMEX': '#00529B',
    'BBVA MEXICO': '#0A3B78',
    'SANTANDER': '#CC0000',
    'OPENBANK': '#C2185B',
    'HSBC': '#B71C1C',
    'BANBAJIO': '#5B2C6F',
    'INBURSA': '#1B365D',
    'MIFEL': '#2B5B84',
    'SCOTIABANK': '#A60F2D',
    'BANREGIO': '#D95F02',
    'INVEX': '#881337',
    'AFIRME': '#007A3D',
    'BANORTE': '#D60024',
    'AZTECA': '#15803D',
    'BANCOPPEL': '#005CB9',
    'CONSUBANCO': '#0E7490',
    'UALA': '#3B5BDB',
    'DIDI': '#E65100',
    'NOVA': '#4338CA',
    'PLATA': '#C2410C',
    'REVOLUT': '#1F2937',
    'C&A': '#BE185D',
    'MEXDIN': '#0F766E',
    'STORI': '#047857',
    'HEY BANCO': '#334155',
    'NU MEXICO': '#7B1FA2',
    'KLAR': '#0369A1',
    'MERCADO PAGO': '#007EB5',
    'SPIN BY OXXO': '#6D28D9',
    'BANKAOOL': '#3F6212',
};

const FALLBACK_PALETTE = [
    '#1D4ED8', '#B91C1C', '#047857', '#6D28D9', '#C2410C',
    '#0E7490', '#A21CAF', '#3F6212', '#4338CA', '#9F1239',
    '#0F766E', '#B45309', '#1E3A8A', '#166534', '#581C87',
];

// Mezcla opaca con la superficie base (blanco en claro, grafito neutro #1A1B1E en oscuro)
const mixWithSurface = (hex, ratio) => {
    const clean = hex.replace('#', '');
    const baseR = isDark.value ? 26 : 255;
    const baseG = isDark.value ? 27 : 255;
    const baseB = isDark.value ? 30 : 255;
    const r = Math.round(parseInt(clean.slice(0, 2), 16) * ratio + baseR * (1 - ratio));
    const g = Math.round(parseInt(clean.slice(2, 4), 16) * ratio + baseG * (1 - ratio));
    const b = Math.round(parseInt(clean.slice(4, 6), 16) * ratio + baseB * (1 - ratio));
    return `rgb(${r}, ${g}, ${b})`;
};

// Aclara el color del banco para texto legible sobre fondo oscuro
const bankTextColor = (hex) => {
    if (!isDark.value) return hex;
    const clean = hex.replace('#', '');
    const r = Math.round(parseInt(clean.slice(0, 2), 16) * 0.45 + 255 * 0.55);
    const g = Math.round(parseInt(clean.slice(2, 4), 16) * 0.45 + 255 * 0.55);
    const b = Math.round(parseInt(clean.slice(4, 6), 16) * 0.45 + 255 * 0.55);
    return `rgb(${r}, ${g}, ${b})`;
};

const bankColorMap = computed(() => {
    const map = {};
    props.bankGroups.forEach((g, idx) => {
        map[g.banco] = BANK_COLORS[g.banco] || FALLBACK_PALETTE[idx % FALLBACK_PALETTE.length];
    });
    return map;
});

const getBankColor = (banco) => bankColorMap.value[banco] || '#465FFF';

const bankHeaderStyle = (banco) => {
    const hex = getBankColor(banco);
    return { backgroundColor: hex, color: '#FFFFFF', borderRightColor: 'rgba(255,255,255,0.28)' };
};

const bankSubHeaderStyle = (banco, isLast) => {
    const hex = getBankColor(banco);
    return {
        backgroundColor: mixWithSurface(hex, isDark.value ? 0.28 : 0.16),
        color: bankTextColor(hex),
        borderRightColor: mixWithSurface(hex, isLast ? 0.55 : 0.3),
    };
};

const bankTotalCellStyle = (banco, isLast, hasCount) => {
    const hex = getBankColor(banco);
    return {
        backgroundColor: mixWithSurface(hex, isDark.value ? 0.2 : 0.11),
        color: hasCount ? bankTextColor(hex) : (isDark.value ? '#64748B' : mixWithSurface(hex, 0.35)),
        borderRightColor: mixWithSurface(hex, isLast ? 0.55 : 0.25),
    };
};

const bankBodyCellStyle = (banco, isLast) => {
    const hex = getBankColor(banco);
    return {
        backgroundColor: mixWithSurface(hex, isDark.value ? 0.11 : 0.055),
        borderRightColor: mixWithSurface(hex, isLast ? 0.45 : 0.2),
    };
};

const bankSiBadgeStyle = (banco) => {
    const hex = getBankColor(banco);
    return { backgroundColor: hex, color: '#FFFFFF', borderColor: hex };
};

const bankMobileBlockStyle = (banco) => {
    const hex = getBankColor(banco);
    return {
        backgroundColor: mixWithSurface(hex, isDark.value ? 0.18 : 0.08),
        borderColor: mixWithSurface(hex, 0.4),
    };
};

const bankMobileTagStyle = (banco) => {
    const hex = getBankColor(banco);
    return {
        backgroundColor: mixWithSurface(hex, isDark.value ? 0.28 : 0.16),
        color: bankTextColor(hex),
        borderColor: mixWithSurface(hex, 0.45),
    };
};

const mobileBanksForRow = (row) => {
    const out = [];
    for (const group of visibleGroups.value) {
        const items = [];
        for (const col of group.columns) {
            if (row.cells && row.cells[col.key]) {
                items.push({ key: col.key, label: col.label, cell: row.cells[col.key] });
            }
        }
        if (items.length > 0) {
            out.push({ code: group.code, banco: group.banco, items });
        }
    }
    return out;
};

const cellTooltip = (cell) => {
    const parts = [cell.producto];
    if (cell.lista_para_depositar) parts.push('LISTA PARA DEPOSITAR (Acceso banca verificado)');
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
        <div class="space-y-6">
            <!-- Encabezado Ejecutivo + Banda de 5 Filtros KPI -->
            <section class="page-hero page-rise rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="p-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div>
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Concentrado Bancario</p>
                        <h1 class="mt-1 text-2xl leading-8 font-semibold text-gray-900 tracking-tight">
                            Matriz de Bancos
                        </h1>
                        <p class="text-sm leading-5 text-gray-500 mt-1">
                            Em1, Em2, No1, No2, CD, NABE, Nómina 1..4 y filtros por tipo de cuenta.
                        </p>
                    </div>

                    <label class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-200 bg-gray-50/80 px-4 text-xs leading-4 font-semibold text-gray-700 cursor-pointer select-none hover:bg-gray-100 transition-colors shrink-0">
                        <input
                            type="checkbox"
                            v-model="includeCreditCols"
                            class="rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]/20"
                        />
                        Mostrar también columnas de TDC y Crédito
                    </label>
                </div>

                <!-- 5 Filtros Rápidos Unificados -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 divide-y lg:divide-y-0 divide-x divide-gray-100 border-t border-gray-100 bg-gray-50/40">
                    <button
                        type="button"
                        @click="selectStatusFilter('all')"
                        class="relative px-4 py-4 text-left transition-colors hover:bg-gray-50"
                        :class="statusFilter === 'all' ? 'bg-[#ECF3FF]/45' : ''"
                    >
                        <span v-if="statusFilter === 'all'" class="absolute inset-x-0 top-0 h-0.5 bg-[#465FFF]"></span>
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Todos</p>
                        <p class="text-2xl leading-8 font-bold text-gray-900 font-mono tabular-nums mt-1">{{ summaryCounts.all }}</p>
                        <p class="hidden sm:block text-xs leading-4 text-gray-500">Afiliados totales</p>
                    </button>

                    <button
                        type="button"
                        @click="selectStatusFilter('nomina')"
                        class="relative px-4 py-4 text-left transition-colors hover:bg-gray-50"
                        :class="statusFilter === 'nomina' ? 'bg-emerald-50/60' : ''"
                    >
                        <span v-if="statusFilter === 'nomina'" class="absolute inset-x-0 top-0 h-0.5 bg-emerald-500"></span>
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-emerald-700">Con Nómina</p>
                        <p class="text-2xl leading-8 font-bold text-emerald-700 font-mono tabular-nums mt-1">{{ summaryCounts.nomina }}</p>
                        <p class="hidden sm:block text-xs leading-4 text-gray-500">No1, No2, Nómina 1..4</p>
                    </button>

                    <button
                        type="button"
                        @click="selectStatusFilter('empresarial')"
                        class="relative px-4 py-4 text-left transition-colors hover:bg-gray-50"
                        :class="statusFilter === 'empresarial' ? 'bg-indigo-50/60' : ''"
                    >
                        <span v-if="statusFilter === 'empresarial'" class="absolute inset-x-0 top-0 h-0.5 bg-indigo-500"></span>
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-indigo-700">Con Empresariales</p>
                        <p class="text-2xl leading-8 font-bold text-indigo-700 font-mono tabular-nums mt-1">{{ summaryCounts.empresarial }}</p>
                        <p class="hidden sm:block text-xs leading-4 text-gray-500">Em1, Em2, Inv. Negocios</p>
                    </button>

                    <button
                        type="button"
                        @click="selectStatusFilter('credito')"
                        class="relative px-4 py-4 text-left transition-colors hover:bg-gray-50"
                        :class="statusFilter === 'credito' ? 'bg-amber-50/60' : ''"
                    >
                        <span v-if="statusFilter === 'credito'" class="absolute inset-x-0 top-0 h-0.5 bg-amber-500"></span>
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-amber-700">Con Crédito / TDC</p>
                        <p class="text-2xl leading-8 font-bold text-amber-700 font-mono tabular-nums mt-1">{{ summaryCounts.credito }}</p>
                        <p class="hidden sm:block text-xs leading-4 text-gray-500">TDC y Préstamos (CP)</p>
                    </button>

                    <button
                        type="button"
                        @click="selectStatusFilter('none')"
                        class="relative col-span-2 sm:col-span-1 px-4 py-4 text-left transition-colors hover:bg-gray-50"
                        :class="statusFilter === 'none' ? 'bg-rose-50/60' : ''"
                    >
                        <span v-if="statusFilter === 'none'" class="absolute inset-x-0 top-0 h-0.5 bg-rose-500"></span>
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-rose-700">Sin Nada</p>
                        <p class="text-2xl leading-8 font-bold text-rose-600 font-mono tabular-nums mt-1">{{ summaryCounts.none }}</p>
                        <p class="hidden sm:block text-xs leading-4 text-gray-500">
                            {{ selectedBank ? 'Sin cuentas en ' + selectedBank : 'Sin ninguna cuenta' }}
                        </p>
                    </button>
                </div>
            </section>

            <!-- Tabla Matriz -->
            <div class="bg-white/95 rounded-2xl border border-gray-200/80 shadow-theme-sm overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-gray-100 flex flex-col md:flex-row gap-4 items-stretch md:items-center justify-between">
                    <div class="flex flex-col sm:flex-row gap-2 sm:gap-4 flex-1">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Buscar afiliado por clave o nombre..."
                            class="w-full sm:max-w-xs px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-800 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                        />
                        <select
                            v-model="selectedBank"
                            class="px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-800 bg-white focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                        >
                            <option value="">Todos los bancos ({{ bankGroups.length }})</option>
                            <option v-for="g in bankGroups" :key="g.banco" :value="g.banco">
                                {{ g.code }} {{ g.banco }}
                            </option>
                        </select>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <div class="text-xs text-gray-500">
                            <strong class="text-gray-800">{{ filteredRows.length }}</strong> afiliados |
                            <strong class="text-emerald-700">{{ totalVisibleSi }}</strong> marcas "Sí"
                        </div>

                        <!-- Selector Tarjetas / Tabla solo en móvil -->
                        <div class="md:hidden inline-flex rounded-lg border border-gray-200 bg-gray-50 p-1 text-xs leading-4 font-semibold">
                            <button
                                type="button"
                                @click="mobileViewMode = 'cards'"
                                class="px-2 py-1 rounded-md transition-colors"
                                :class="mobileViewMode === 'cards' ? 'bg-white text-[#465FFF] shadow-theme-xs' : 'text-gray-500'"
                            >
                                Tarjetas
                            </button>
                            <button
                                type="button"
                                @click="mobileViewMode = 'table'"
                                class="px-2 py-1 rounded-md transition-colors"
                                :class="mobileViewMode === 'table' ? 'bg-white text-[#465FFF] shadow-theme-xs' : 'text-gray-500'"
                            >
                                Tabla
                            </button>
                        </div>
                    </div>
                </div>

                <!-- VISTA MÓVIL EN TARJETAS (por defecto en celular) -->
                <div v-if="mobileViewMode === 'cards'" class="md:hidden divide-y divide-gray-100">
                    <div
                        v-for="row in filteredRows"
                        :key="'m-' + row.client_id"
                        class="p-4 space-y-2"
                        :class="!row.has_any ? 'bg-red-50/25' : 'bg-white'"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex items-center gap-2">
                                <span class="px-2 py-1 text-xs leading-4 font-bold font-mono tabular-nums bg-gray-100 text-gray-700 border border-gray-200 rounded shrink-0">
                                    {{ row.clave || '-' }}
                                </span>
                                <Link
                                    :href="route('clients.show', row.client_id)"
                                    class="text-sm font-semibold text-gray-900 hover:text-[#465FFF] leading-snug break-words"
                                >
                                    {{ row.razon_social }}
                                </Link>
                            </div>
                            <span
                                v-if="!row.has_any"
                                class="shrink-0 inline-flex items-center px-2 py-1 rounded-full bg-red-100 text-red-700 font-semibold text-xs leading-4"
                            >
                                Sin nada
                            </span>
                            <span
                                v-else
                                class="shrink-0 inline-flex items-center px-2 py-1 rounded-full bg-blue-50 text-[#465FFF] font-bold font-mono tabular-nums text-xs leading-4"
                            >
                                {{ row.visible_count }}
                            </span>
                        </div>

                        <div v-if="mobileBanksForRow(row).length > 0" class="space-y-2">
                            <div
                                v-for="bank in mobileBanksForRow(row)"
                                :key="row.client_id + '-' + bank.banco"
                                :style="bankMobileBlockStyle(bank.banco)"
                                class="rounded-xl border p-2 flex flex-wrap items-center gap-2"
                            >
                                <span
                                    :style="bankSiBadgeStyle(bank.banco)"
                                    class="inline-flex items-center px-2 py-1 rounded-md text-xs leading-4 font-bold uppercase tracking-wide shrink-0"
                                >
                                    {{ bank.code }} {{ bank.banco }}
                                </span>
                                <button
                                    v-for="item in bank.items"
                                    :key="item.key"
                                    type="button"
                                    @click="toggleMobileCell(row.client_id, bank.banco, item.label, item.cell)"
                                    :style="bankMobileTagStyle(bank.banco)"
                                    class="inline-flex items-center gap-1 px-2 py-1 rounded-md border text-xs leading-4 font-bold"
                                >
                                    <span>{{ item.label }}</span>
                                    <span class="opacity-75 text-xs leading-4">Sí</span>
                                    <span
                                        v-if="item.cell.lista_para_depositar"
                                        class="inline-flex h-4 w-4 items-center justify-center rounded-full bg-emerald-600 text-white"
                                        title="Lista para depositar"
                                    >
                                        <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                </button>
                            </div>
                        </div>

                        <p v-else class="text-xs text-gray-500 italic">
                            Sin cuentas registradas en los filtros seleccionados.
                        </p>

                        <!-- Detalle rápido al tocar cualquier etiqueta en móvil -->
                        <div
                            v-if="activeMobileCell && activeMobileCell.rowId === row.client_id"
                            class="rounded-lg border border-gray-200 bg-gray-50 p-2 text-xs leading-4 text-gray-700 space-y-1"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-gray-900">
                                    {{ activeMobileCell.banco }} — {{ activeMobileCell.cell.producto }}
                                </span>
                                <button
                                    type="button"
                                    @click="activeMobileCell = null"
                                    class="text-gray-500 hover:text-gray-700 font-bold text-xs px-1"
                                >
                                    X
                                </button>
                            </div>
                            <div v-if="activeMobileCell.cell.lista_para_depositar" class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2 py-1 text-xs leading-4 font-bold text-white">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                Lista para depositar
                            </div>
                            <div v-if="activeMobileCell.cell.cuenta_clabe" class="font-mono tabular-nums text-gray-600 break-all">
                                CLABE: {{ activeMobileCell.cell.cuenta_clabe }}
                            </div>
                            <div v-if="activeMobileCell.cell.numero_cuenta && activeMobileCell.cell.numero_cuenta !== activeMobileCell.cell.cuenta_clabe" class="font-mono tabular-nums text-gray-600">
                                Cuenta: {{ activeMobileCell.cell.numero_cuenta }}
                            </div>
                            <div v-if="activeMobileCell.cell.saldo !== null && activeMobileCell.cell.saldo !== undefined && activeMobileCell.cell.saldo !== 0" class="font-mono tabular-nums font-semibold text-emerald-700">
                                Saldo: ${{ Number(activeMobileCell.cell.saldo).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                            </div>
                            <div v-if="activeMobileCell.cell.adeudo_pago !== null && activeMobileCell.cell.adeudo_pago !== undefined && activeMobileCell.cell.adeudo_pago !== 0" class="font-mono tabular-nums font-semibold text-red-600">
                                Adeudo: ${{ Number(activeMobileCell.cell.adeudo_pago).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                            </div>
                        </div>
                    </div>

                    <div v-if="filteredRows.length === 0" class="px-6 py-10 text-center text-sm text-gray-500">
                        No hay afiliados que coincidan con los filtros seleccionados.
                    </div>
                </div>

                <!-- VISTA TABLA EXCEL (siempre en desktop, opcional en móvil) -->
                <div
                    class="overflow-x-auto max-h-[70vh]"
                    :class="mobileViewMode === 'cards' ? 'hidden md:block' : 'block'"
                >
                    <table class="w-full text-left border-collapse whitespace-nowrap text-xs">
                        <thead class="sticky top-0 z-30">
                            <!-- Fila 1: Bancos con colspan exacto -->
                            <tr class="border-b border-gray-200">
                                <th
                                    rowspan="2"
                                    class="sticky left-0 z-40 w-14 min-w-[56px] bg-gray-100 px-4 py-2 border-r border-gray-200 font-bold text-gray-700 align-bottom"
                                >
                                    Clave
                                </th>
                                <th
                                    rowspan="2"
                                    class="md:sticky md:left-14 md:z-40 bg-gray-100 px-4 py-2 border-r border-gray-200 font-bold text-gray-700 min-w-[180px] md:min-w-[230px] align-bottom"
                                >
                                    Nombre Completo
                                </th>
                                <th
                                    rowspan="2"
                                    class="bg-gray-100 px-4 py-2 text-center border-r border-gray-200 font-bold text-gray-700 align-bottom"
                                >
                                    Estado
                                </th>
                                <th
                                    v-for="group in visibleGroups"
                                    :key="group.banco"
                                    :colspan="group.columns.length"
                                    :style="bankHeaderStyle(group.banco)"
                                    class="px-4 py-2 text-center font-bold border-r uppercase tracking-wide text-xs leading-4"
                                >
                                    {{ group.code }} {{ group.banco }}
                                </th>
                            </tr>

                            <!-- Fila 2: Sub-columnas exactas de 000 Bancos.xlsx -->
                            <tr class="border-b-2 border-gray-300">
                                <template v-for="group in visibleGroups" :key="'sub-' + group.banco">
                                    <th
                                        v-for="(col, cIdx) in group.columns"
                                        :key="col.key"
                                        :style="bankSubHeaderStyle(group.banco, cIdx === group.columns.length - 1)"
                                        class="px-2 py-2 text-center font-bold text-xs leading-4 min-w-[68px] border-r"
                                    >
                                        {{ col.label }}
                                    </th>
                                </template>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            <!-- Fila TOTAL por sub-columna -->
                            <tr class="font-bold border-b-2 border-gray-300">
                                <td class="sticky left-0 z-10 w-14 min-w-[56px] bg-gray-100 px-4 py-2 border-r border-gray-200 text-[#465FFF]">
                                    TOTAL
                                </td>
                                <td class="md:sticky md:left-14 md:z-10 bg-gray-100 px-4 py-2 border-r border-gray-200 text-gray-700">
                                    {{ filteredRows.length }} afiliados visibles
                                </td>
                                <td class="bg-gray-100 px-4 py-2 text-center border-r border-gray-200 text-gray-900 font-mono tabular-nums">
                                    {{ totalVisibleSi }}
                                </td>
                                <td
                                    v-for="col in flatVisibleColumns"
                                    :key="'tot-' + col.key"
                                    :style="bankTotalCellStyle(col.banco, col.isLastInGroup, columnTotals[col.key] > 0)"
                                    class="px-2 py-2 text-center border-r font-mono tabular-nums"
                                >
                                    {{ columnTotals[col.key] }}
                                </td>
                            </tr>

                            <!-- Filas de afiliados -->
                            <tr
                                v-for="row in filteredRows"
                                :key="row.client_id"
                                class="hover:brightness-95 transition-[filter]"
                                :class="!row.has_any ? 'bg-red-50/20' : ''"
                            >
                                <td
                                    class="sticky left-0 z-10 w-14 min-w-[56px] px-4 py-2 border-r border-gray-200 font-mono tabular-nums text-gray-500"
                                    :class="!row.has_any ? 'bg-red-50/40' : 'bg-white'"
                                >
                                    {{ row.clave || '-' }}
                                </td>
                                <td
                                    class="md:sticky md:left-14 md:z-10 px-4 py-2 border-r border-gray-200 font-medium text-gray-900"
                                    :class="!row.has_any ? 'bg-red-50/40' : 'bg-white'"
                                >
                                    <Link :href="route('clients.show', row.client_id)" class="hover:text-[#465FFF] hover:underline">
                                        {{ row.razon_social }}
                                    </Link>
                                </td>
                                <td
                                    class="px-4 py-2 text-center border-r border-gray-200"
                                    :class="!row.has_any ? 'bg-red-50/40' : 'bg-white'"
                                >
                                    <span
                                        v-if="!row.has_any"
                                        class="inline-flex items-center px-2 py-1 rounded-full bg-red-100 text-red-700 font-semibold text-xs leading-4"
                                    >
                                        Sin nada
                                    </span>
                                    <span v-else class="font-semibold text-gray-700 font-mono tabular-nums">
                                        {{ row.visible_count }}
                                    </span>
                                </td>
                                <td
                                    v-for="col in flatVisibleColumns"
                                    :key="row.client_id + '-' + col.key"
                                    :style="bankBodyCellStyle(col.banco, col.isLastInGroup)"
                                    class="px-2 py-2 text-center border-r"
                                >
                                    <span
                                        v-if="row.cells && row.cells[col.key]"
                                        :title="cellTooltip(row.cells[col.key])"
                                        :style="bankSiBadgeStyle(col.banco)"
                                        class="inline-flex items-center justify-center gap-1 px-2 py-1 rounded border text-xs leading-4 font-bold shadow-theme-xs"
                                    >
                                        <span>Sí</span>
                                        <span
                                            v-if="row.cells[col.key].lista_para_depositar"
                                            class="inline-flex h-3.5 w-3.5 items-center justify-center rounded-full bg-emerald-500 text-white ring-1 ring-white"
                                            title="Lista para depositar"
                                        >
                                            <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                    </span>
                                    <span v-else class="text-gray-300/70">-</span>
                                </td>
                            </tr>

                            <tr v-if="filteredRows.length === 0">
                                <td :colspan="3 + flatVisibleColumns.length" class="px-6 py-10 text-center text-sm text-gray-500">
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

<style scoped>
.page-hero {
    background-image:
        radial-gradient(640px 220px at 0% 0%, rgba(70, 95, 255, 0.065), transparent 65%),
        radial-gradient(480px 200px at 100% 0%, rgba(18, 183, 106, 0.05), transparent 65%);
}

@keyframes pageRise {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.page-rise {
    animation: pageRise 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.page-modal-enter-active,
.page-modal-leave-active,
.zenfi-modal-enter-active,
.zenfi-modal-leave-active {
    transition: opacity 180ms cubic-bezier(0.22, 1, 0.36, 1);
}

.page-modal-enter-from,
.page-modal-leave-to,
.zenfi-modal-enter-from,
.zenfi-modal-leave-to {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .page-rise,
    .page-modal-enter-active,
    .page-modal-leave-active,
    .zenfi-modal-enter-active,
    .zenfi-modal-leave-active {
        animation: none !important;
        transition: none !important;
    }
}
</style>
