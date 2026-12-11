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
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        Concentrado de Saldos
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Réplica en vivo de 000 Saldos.xlsx — Débitos, Créditos/Adeudos y Neto por afiliado y banco.
                    </p>
                </div>
                <div class="text-xs text-gray-500 bg-white border border-gray-200 rounded-lg px-3 py-2">
                    Mostrando <strong class="text-gray-800">{{ filteredRows.length }}</strong> de {{ rows.length }} afiliados
                </div>
            </div>

            <!-- Tarjetas de Totales Globales (SUBTOTAL) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Débitos (Disponible Total)</p>
                    <p class="text-2xl font-bold text-emerald-700 font-mono mt-1">{{ money(visibleTotales.disponible_total) }}</p>
                    <p class="text-[11px] text-gray-400 mt-1">
                        Cuentas: {{ money(visibleTotales.debitos_cuentas) }} | Disp. Créditos: {{ money(visibleTotales.disponible_creditos) }}
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Créditos (Adeudo Total)</p>
                    <p class="text-2xl font-bold text-red-600 font-mono mt-1">{{ money(visibleTotales.adeudo_total) }}</p>
                    <p class="text-[11px] text-gray-400 mt-1">Suma de pagos/adeudos TDC y préstamos</p>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Saldo Neto (Débitos - Créditos)</p>
                    <p class="text-2xl font-bold font-mono mt-1" :class="visibleTotales.neto >= 0 ? 'text-gray-900' : 'text-red-700'">
                        {{ money(visibleTotales.neto) }}
                    </p>
                    <p class="text-[11px] text-gray-400 mt-1">Calculado automáticamente</p>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Bancos Activos</p>
                    <p class="text-2xl font-bold text-[#465FFF] font-mono mt-1">{{ banks.length }}</p>
                    <p class="text-[11px] text-gray-400 mt-1">Con cuentas o créditos capturados</p>
                </div>
            </div>

            <!-- Filtros y Tabla -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-theme-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col md:flex-row gap-3 items-stretch md:items-center justify-between">
                    <div class="flex flex-col sm:flex-row gap-3 flex-1">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Buscar por clave o nombre..."
                            class="w-full sm:max-w-xs px-3.5 py-2 border border-gray-200 rounded-lg text-sm text-gray-800 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                        />
                        <select
                            v-model="selectedBank"
                            class="px-3.5 py-2 border border-gray-200 rounded-lg text-sm text-gray-800 bg-white focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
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
                        <thead class="bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-600">
                            <tr>
                                <th class="px-4 py-3 w-10"></th>
                                <th class="px-4 py-3">Sec</th>
                                <th class="px-4 py-3">Nombre Completo</th>
                                <th class="px-4 py-3 text-right">Saldo Cuentas</th>
                                <th class="px-4 py-3 text-right">Disp. Créditos</th>
                                <th class="px-4 py-3 text-right">Débitos (Total)</th>
                                <th class="px-4 py-3 text-right">Créditos (Adeudo)</th>
                                <th class="px-4 py-3 text-right">Neto</th>
                                <th class="px-4 py-3 text-center">Bancos</th>
                                <th class="px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <!-- Fila SUBTOTAL fija arriba igual que Excel R4 -->
                            <tr class="bg-blue-50/60 font-bold text-gray-900 border-b-2 border-blue-200">
                                <td class="px-4 py-2.5"></td>
                                <td class="px-4 py-2.5 text-xs uppercase text-[#465FFF]">TOTAL</td>
                                <td class="px-4 py-2.5 text-xs text-gray-600">SUBTOTAL ({{ filteredRows.length }} registros)</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs">{{ money(visibleTotales.debitos_cuentas) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs">{{ money(visibleTotales.disponible_creditos) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-emerald-700">{{ money(visibleTotales.disponible_total) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-red-600">{{ money(visibleTotales.adeudo_total) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono" :class="visibleTotales.neto >= 0 ? 'text-gray-900' : 'text-red-700'">
                                    {{ money(visibleTotales.neto) }}
                                </td>
                                <td class="px-4 py-2.5"></td>
                                <td class="px-4 py-2.5"></td>
                            </tr>

                            <template v-for="row in filteredRows" :key="row.client_id">
                                <tr class="hover:bg-gray-50/80 transition-colors">
                                    <td class="px-4 py-3 text-center">
                                        <button
                                            v-if="row.por_banco.length > 0"
                                            type="button"
                                            @click="toggleExpand(row.client_id)"
                                            class="text-gray-400 hover:text-[#465FFF] font-mono text-xs px-1.5 py-0.5 rounded border border-gray-200 bg-white"
                                            :title="expandedIds[row.client_id] ? 'Ocultar desglose por banco' : 'Ver desglose por banco'"
                                        >
                                            {{ expandedIds[row.client_id] ? '-' : '+' }}
                                        </button>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ row.clave || '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900">
                                        <Link :href="route('clients.show', row.client_id)" class="hover:text-[#465FFF] hover:underline">
                                            {{ row.razon_social }}
                                        </Link>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono text-xs text-gray-700">{{ money(row.debitos_cuentas) }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-xs text-gray-700">{{ money(row.disponible_creditos) }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold text-emerald-700">{{ money(row.disponible_total) }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold" :class="row.adeudo_total > 0 ? 'text-red-600' : 'text-gray-400'">
                                        {{ money(row.adeudo_total) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-bold" :class="row.neto < 0 ? 'text-red-700' : 'text-gray-900'">
                                        {{ money(row.neto) }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                            {{ row.por_banco.length }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right text-xs">
                                        <Link :href="route('clients.edit', row.client_id)" class="text-[#465FFF] hover:underline font-medium">
                                            Editar
                                        </Link>
                                    </td>
                                </tr>

                                <!-- Desglose expandible por Banco y Producto -->
                                <tr v-if="expandedIds[row.client_id]" class="bg-gray-50/70">
                                    <td colspan="10" class="px-6 py-4">
                                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                                            <div
                                                v-for="pb in row.por_banco"
                                                :key="pb.banco"
                                                class="bg-white rounded-xl border border-gray-200 p-3 text-xs space-y-2"
                                            >
                                                <div class="flex items-center justify-between border-b border-gray-100 pb-1.5">
                                                    <span class="font-bold text-gray-900">{{ pb.banco }}</span>
                                                    <span class="font-mono font-semibold" :class="pb.neto < 0 ? 'text-red-600' : 'text-emerald-700'">
                                                        Neto: {{ money(pb.neto) }}
                                                    </span>
                                                </div>
                                                <div class="space-y-1">
                                                    <div
                                                        v-for="(p, pIdx) in pb.productos"
                                                        :key="pIdx"
                                                        class="flex items-center justify-between gap-2 text-[11px] py-0.5"
                                                    >
                                                        <span class="text-gray-700 truncate" :title="p.producto">
                                                            {{ p.producto }}
                                                            <span v-if="p.abierta" class="text-emerald-600 font-semibold">(Sí)</span>
                                                        </span>
                                                        <span class="font-mono text-gray-800 shrink-0">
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
                                <td colspan="10" class="px-6 py-10 text-center text-sm text-gray-400">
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
