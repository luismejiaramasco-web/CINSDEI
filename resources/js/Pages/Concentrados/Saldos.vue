<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    rows: { type: Array, default: () => [] },
    banks: { type: Array, default: () => [] },
    totales: { type: Object, default: () => ({}) },
});

const search = ref('');
const selectedBank = ref('');
const onlyWithBalance = ref(false);
const expandedIds = ref({});

const toggleExpand = (id) => {
    expandedIds.value[id] = !expandedIds.value[id];
};

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase();

    return props.rows
        .map((row) => {
            if (selectedBank.value) {
                const bankEntry = row.por_banco.find((b) => b.banco === selectedBank.value);
                if (!bankEntry) return null;
                return {
                    ...row,
                    debitos_cuentas: bankEntry.debitos_cuentas,
                    disponible_creditos: bankEntry.disponible_creditos,
                    disponible_total: bankEntry.disponible_total,
                    adeudo_total: bankEntry.adeudo,
                    neto: bankEntry.neto,
                    por_banco: [bankEntry],
                };
            }
            return row;
        })
        .filter((row) => {
            if (!row) return false;
            if (onlyWithBalance.value && row.disponible_total === 0 && row.adeudo_total === 0) {
                return false;
            }
            if (q) {
                const haystack = `${row.clave} ${row.razon_social}`.toLowerCase();
                if (!haystack.includes(q)) return false;
            }
            return true;
        });
});

// Recalcula SUBTOTAL(9, ...) en vivo igual que 000 Saldos.xlsx
const visibleTotales = computed(() => {
    return filteredRows.value.reduce(
        (acc, r) => {
            acc.debitos_cuentas += Number(r.debitos_cuentas || 0);
            acc.disponible_creditos += Number(r.disponible_creditos || 0);
            acc.disponible_total += Number(r.disponible_total || 0);
            acc.adeudo_total += Number(r.adeudo_total || 0);
            acc.neto += Number(r.neto || 0);
            return acc;
        },
        { debitos_cuentas: 0, disponible_creditos: 0, disponible_total: 0, adeudo_total: 0, neto: 0 }
    );
});

const money = (v) => {
    const num = Number(v || 0);
    return '$' + num.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};
</script>

<template>
    <Head title="Concentrado de Saldos" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Encabezado Ejecutivo + Banda de Totales Continua -->
            <section class="page-hero page-rise rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="p-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div>
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Concentrado Financiero</p>
                        <h1 class="mt-1 text-2xl leading-8 font-semibold text-gray-900 tracking-tight">
                            Concentrado de Saldos
                        </h1>
                        <p class="text-sm leading-5 text-gray-500 mt-1">
                            Débitos, créditos/adeudos y saldo neto en vivo por afiliado y banco.
                        </p>
                    </div>
                    <div class="text-xs leading-4 text-gray-500 bg-gray-50/80 border border-gray-200/80 rounded-lg px-4 py-2 shrink-0 tabular-nums">
                        Mostrando <strong class="text-gray-900">{{ filteredRows.length }}</strong> de {{ rows.length }} afiliados
                    </div>
                </div>

                <!-- Banda de Totales Globales (SUBTOTAL) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 sm:divide-x divide-gray-100 border-t border-gray-100 bg-gray-50/40">
                    <div class="px-6 py-4">
                        <p class="text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider">Débitos (Disponible Total)</p>
                        <p class="text-2xl leading-8 font-bold text-emerald-700 font-mono tabular-nums mt-1">{{ money(visibleTotales.disponible_total) }}</p>
                        <p class="text-xs leading-4 text-gray-500 mt-1 tabular-nums">
                            Cuentas: {{ money(visibleTotales.debitos_cuentas) }} · Disp. Créd: {{ money(visibleTotales.disponible_creditos) }}
                        </p>
                    </div>
                    <div class="px-6 py-4">
                        <p class="text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider">Créditos (Adeudo Total)</p>
                        <p class="text-2xl leading-8 font-bold text-rose-600 font-mono tabular-nums mt-1">{{ money(visibleTotales.adeudo_total) }}</p>
                        <p class="text-xs leading-4 text-gray-500 mt-1">Suma de pagos/adeudos TDC y préstamos</p>
                    </div>
                    <div class="px-6 py-4">
                        <p class="text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider">Saldo Neto</p>
                        <p class="text-2xl leading-8 font-bold font-mono tabular-nums mt-1" :class="visibleTotales.neto >= 0 ? 'text-gray-900' : 'text-rose-700'">
                            {{ money(visibleTotales.neto) }}
                        </p>
                        <p class="text-xs leading-4 text-gray-500 mt-1">Débitos menos créditos</p>
                    </div>
                    <div class="px-6 py-4">
                        <p class="text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider">Bancos Activos</p>
                        <p class="text-2xl leading-8 font-bold text-[#465FFF] font-mono tabular-nums mt-1">{{ banks.length }}</p>
                        <p class="text-xs leading-4 text-gray-500 mt-1">Con cuentas o créditos capturados</p>
                    </div>
                </div>
            </section>

            <!-- Filtros y Tabla -->
            <div class="bg-white/95 rounded-2xl border border-gray-200/80 shadow-theme-sm overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-gray-100 flex flex-col md:flex-row gap-4 items-stretch md:items-center justify-between">
                    <div class="flex flex-col sm:flex-row gap-4 flex-1">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Buscar por clave o nombre..."
                            class="w-full sm:max-w-xs px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-800 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                        />
                        <select
                            v-model="selectedBank"
                            class="px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-800 bg-white focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                        >
                            <option value="">Todos los bancos</option>
                            <option v-for="b in banks" :key="b" :value="b">{{ b }}</option>
                        </select>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 cursor-pointer select-none">
                        <input type="checkbox" v-model="onlyWithBalance" class="rounded border-gray-300 text-[#465FFF]" />
                        Solo con saldo o adeudo distinto de $0
                    </label>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse whitespace-nowrap">
                        <thead class="sticky top-0 z-10 bg-gray-50/90 backdrop-blur-md border-b border-gray-200/70 text-xs font-semibold text-gray-600">
                            <tr>
                                <th class="px-4 py-4 w-10"></th>
                                <th class="px-4 py-4">Sec</th>
                                <th class="px-4 py-4">Nombre Completo</th>
                                <th class="px-4 py-4 text-right">Saldo Cuentas</th>
                                <th class="px-4 py-4 text-right">Disp. Créditos</th>
                                <th class="px-4 py-4 text-right">Débitos (Total)</th>
                                <th class="px-4 py-4 text-right">Créditos (Adeudo)</th>
                                <th class="px-4 py-4 text-right">Neto</th>
                                <th class="px-4 py-4 text-center">Bancos</th>
                                <th class="px-4 py-4 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <!-- Fila SUBTOTAL fija arriba igual que Excel R4 -->
                            <tr class="bg-blue-50/60 font-bold text-gray-900 border-b-2 border-blue-200">
                                <td class="px-4 py-2"></td>
                                <td class="px-4 py-2 text-xs uppercase text-[#465FFF]">TOTAL</td>
                                <td class="px-4 py-2 text-xs text-gray-600">SUBTOTAL ({{ filteredRows.length }} registros)</td>
                                <td class="px-4 py-2 text-right font-mono tabular-nums text-xs">{{ money(visibleTotales.debitos_cuentas) }}</td>
                                <td class="px-4 py-2 text-right font-mono tabular-nums text-xs">{{ money(visibleTotales.disponible_creditos) }}</td>
                                <td class="px-4 py-2 text-right font-mono tabular-nums text-emerald-700">{{ money(visibleTotales.disponible_total) }}</td>
                                <td class="px-4 py-2 text-right font-mono tabular-nums text-red-600">{{ money(visibleTotales.adeudo_total) }}</td>
                                <td class="px-4 py-2 text-right font-mono tabular-nums" :class="visibleTotales.neto >= 0 ? 'text-gray-900' : 'text-red-700'">
                                    {{ money(visibleTotales.neto) }}
                                </td>
                                <td class="px-4 py-2"></td>
                                <td class="px-4 py-2"></td>
                            </tr>

                            <template v-for="row in filteredRows" :key="row.client_id">
                                <tr class="hover:bg-gray-50/80 transition-colors">
                                    <td class="px-4 py-4 text-center">
                                        <button
                                            v-if="row.por_banco.length > 0"
                                            type="button"
                                            @click="toggleExpand(row.client_id)"
                                            class="text-gray-400 hover:text-[#465FFF] font-mono tabular-nums text-xs px-2 py-1 rounded border border-gray-200 bg-white"
                                            :title="expandedIds[row.client_id] ? 'Ocultar desglose por banco' : 'Ver desglose por banco'"
                                        >
                                            {{ expandedIds[row.client_id] ? '-' : '+' }}
                                        </button>
                                    </td>
                                    <td class="px-4 py-4 font-mono tabular-nums text-xs text-gray-500">{{ row.clave || '-' }}</td>
                                    <td class="px-4 py-4 font-medium text-gray-900">
                                        <Link :href="route('clients.show', row.client_id)" class="hover:text-[#465FFF] hover:underline">
                                            {{ row.razon_social }}
                                        </Link>
                                    </td>
                                    <td class="px-4 py-4 text-right font-mono tabular-nums text-xs text-gray-700">{{ money(row.debitos_cuentas) }}</td>
                                    <td class="px-4 py-4 text-right font-mono tabular-nums text-xs text-gray-700">{{ money(row.disponible_creditos) }}</td>
                                    <td class="px-4 py-4 text-right font-mono tabular-nums font-semibold text-emerald-700">{{ money(row.disponible_total) }}</td>
                                    <td class="px-4 py-4 text-right font-mono tabular-nums font-semibold" :class="row.adeudo_total > 0 ? 'text-red-600' : 'text-gray-400'">
                                        {{ money(row.adeudo_total) }}
                                    </td>
                                    <td class="px-4 py-4 text-right font-mono tabular-nums font-bold" :class="row.neto < 0 ? 'text-red-700' : 'text-gray-900'">
                                        {{ money(row.neto) }}
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                            {{ row.por_banco.length }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-right text-xs">
                                        <Link :href="route('clients.edit', row.client_id)" class="text-[#465FFF] hover:underline font-medium">
                                            Editar
                                        </Link>
                                    </td>
                                </tr>

                                <!-- Desglose expandible por Banco y Producto -->
                                <tr v-if="expandedIds[row.client_id]" class="bg-gray-50/70">
                                    <td colspan="10" class="px-6 py-4">
                                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 3xl:grid-cols-4 gap-4">
                                            <div
                                                v-for="pb in row.por_banco"
                                                :key="pb.banco"
                                                class="bg-white rounded-xl border border-gray-200 p-4 text-xs space-y-2"
                                            >
                                                <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                                                    <span class="font-bold text-gray-900">{{ pb.banco }}</span>
                                                    <span class="font-mono tabular-nums font-semibold" :class="pb.neto < 0 ? 'text-red-600' : 'text-emerald-700'">
                                                        Neto: {{ money(pb.neto) }}
                                                    </span>
                                                </div>
                                                <div class="space-y-1">
                                                    <div
                                                        v-for="(p, pIdx) in pb.productos"
                                                        :key="pIdx"
                                                        class="flex items-center justify-between gap-2 text-xs leading-4 py-1"
                                                    >
                                                        <span class="text-gray-700 truncate" :title="p.producto">
                                                            {{ p.producto }}
                                                            <span v-if="p.abierta" class="text-emerald-600 font-semibold">(Sí)</span>
                                                        </span>
                                                        <span class="font-mono tabular-nums text-gray-800 shrink-0">
                                                            <template v-if="p.categoria === 'debito'">
                                                                Saldo: {{ money(p.saldo) }}
                                                            </template>
                                                            <template v-else-if="p.categoria === 'tdc' || p.categoria === 'credito'">
                                                                Disp: {{ money(p.disponible) }} / Adeudo: <span class="text-red-600">{{ money(p.adeudo_pago) }}</span>
                                                            </template>
                                                            <template v-else>
                                                                {{ p.categoria }}
                                                            </template>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </template>

                            <tr v-if="filteredRows.length === 0">
                                <td colspan="10" class="px-6 py-10 text-center text-sm text-gray-500">
                                    No se encontraron registros con los filtros actuales.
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
