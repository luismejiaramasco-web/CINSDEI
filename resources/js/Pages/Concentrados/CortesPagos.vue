<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    tdcRows: { type: Array, default: () => [] },
    cpRows: { type: Array, default: () => [] },
    banks: { type: Array, default: () => [] },
});

const activeTab = ref('tdc'); // 'tdc' | 'cp'
const search = ref('');
const selectedBank = ref('');
const filterCorteDay = ref('');
const filterPagoDay = ref('');
const onlyWithDebt = ref(false);
const showSensitive = ref(false);

const currentSource = computed(() => (activeTab.value === 'tdc' ? props.tdcRows : props.cpRows));

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase();
    const corte = filterCorteDay.value !== '' ? Number(filterCorteDay.value) : null;
    const pago = filterPagoDay.value !== '' ? Number(filterPagoDay.value) : null;

    return currentSource.value.filter((row) => {
        if (selectedBank.value && row.banco !== selectedBank.value) return false;
        if (onlyWithDebt.value && Number(row.adeudo_pago || 0) <= 0) return false;
        if (corte !== null && Number(row.fecha_corte) !== corte) return false;
        if (pago !== null && Number(row.fecha_pago) !== pago) return false;
        if (q) {
            const hay = `${row.clave} ${row.razon_social} ${row.banco} ${row.producto} ${row.cuenta_clabe} ${row.id_credito}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

// Recalcula SUBTOTAL(9, ...) en vivo igual que 000 Corte Pagos TDC y Creditos.xlsx
const subtotales = computed(() => {
    return filteredRows.value.reduce(
        (acc, r) => {
            acc.limite += Number(r.limite || 0);
            acc.disponible += Number(r.disponible || 0);
            acc.adeudo_pago += Number(r.adeudo_pago || 0);
            acc.pago_minimo += Number(r.pago_minimo || 0);
            return acc;
        },
        { limite: 0, disponible: 0, adeudo_pago: 0, pago_minimo: 0 }
    );
});

const money = (v) => {
    const num = Number(v || 0);
    return '$' + num.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

const maskCard = (num) => {
    if (!num) return '-';
    if (showSensitive.value) return num;
    const s = String(num).replace(/\s+/g, '');
    if (s.length <= 4) return s;
    return '**** ' + s.slice(-4);
};
</script>

<template>
    <Head title="Cortes y Pagos TDC y Créditos" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        Cortes y Pagos — TDC y Créditos
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Réplica de 000 Corte Pagos TDC y Creditos.xlsx (hojas TDC y CP).
                    </p>
                </div>

                <!-- Pestañas TDC / CP -->
                <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 shadow-theme-xs">
                    <button
                        type="button"
                        @click="activeTab = 'tdc'"
                        class="px-4 py-2 rounded-lg text-xs font-semibold transition-colors"
                        :class="activeTab === 'tdc' ? 'bg-[#465FFF] text-white' : 'text-gray-600 hover:text-gray-900'"
                    >
                        TDC ({{ tdcRows.length }})
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'cp'"
                        class="px-4 py-2 rounded-lg text-xs font-semibold transition-colors"
                        :class="activeTab === 'cp' ? 'bg-[#465FFF] text-white' : 'text-gray-600 hover:text-gray-900'"
                    >
                        Créditos / CP ({{ cpRows.length }})
                    </button>
                </div>
            </div>

            <!-- Tarjetas de Subtotales -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase">Límite Total</p>
                    <p class="text-2xl font-bold text-gray-900 font-mono mt-1">{{ money(subtotales.limite) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase">Disponible Total</p>
                    <p class="text-2xl font-bold text-emerald-700 font-mono mt-1">{{ money(subtotales.disponible) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase">Pago / Adeudo Total</p>
                    <p class="text-2xl font-bold text-red-600 font-mono mt-1">{{ money(subtotales.adeudo_pago) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase">Pago Mínimo Total</p>
                    <p class="text-2xl font-bold text-amber-700 font-mono mt-1">{{ money(subtotales.pago_minimo) }}</p>
                </div>
            </div>

            <!-- Filtros y Tabla -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-theme-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-wrap gap-3 items-center justify-between">
                    <div class="flex flex-wrap gap-2.5 items-center flex-1">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Buscar afiliado, banco, producto, CLABE..."
                            class="w-full sm:w-64 px-3 py-2 border border-gray-200 rounded-lg text-xs text-gray-800 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                        />
                        <select
                            v-model="selectedBank"
                            class="px-3 py-2 border border-gray-200 rounded-lg text-xs text-gray-800 bg-white"
                        >
                            <option value="">Todos los bancos</option>
                            <option v-for="b in banks" :key="b" :value="b">{{ b }}</option>
                        </select>
                        <input
                            v-model="filterCorteDay"
                            type="number"
                            min="1"
                            max="31"
                            placeholder="Día corte"
                            class="w-24 px-2.5 py-2 border border-gray-200 rounded-lg text-xs text-gray-800"
                        />
                        <input
                            v-model="filterPagoDay"
                            type="number"
                            min="1"
                            max="31"
                            placeholder="Día pago"
                            class="w-24 px-2.5 py-2 border border-gray-200 rounded-lg text-xs text-gray-800"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-4 text-xs">
                        <label class="inline-flex items-center gap-1.5 text-gray-700 cursor-pointer select-none">
                            <input type="checkbox" v-model="onlyWithDebt" class="rounded border-gray-300 text-[#465FFF]" />
                            Solo con adeudo
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-gray-700 cursor-pointer select-none">
                            <input type="checkbox" v-model="showSensitive" class="rounded border-gray-300 text-[#465FFF]" />
                            Mostrar tarjetas / CVV / NIP
                        </label>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse whitespace-nowrap text-xs">
                        <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                            <tr>
                                <th class="px-3 py-3 font-semibold">Sec</th>
                                <th class="px-3 py-3 font-semibold">Nombre Completo</th>
                                <th class="px-3 py-3 font-semibold">Banco / Producto</th>
                                <th class="px-3 py-3 text-center font-semibold">Abierta</th>
                                <th class="px-3 py-3 font-semibold">Cuenta / CLABE</th>
                                <th class="px-3 py-3 font-semibold">Tarjeta Física</th>
                                <th class="px-3 py-3 font-semibold">Tarjeta Digital</th>
                                <th class="px-3 py-3 text-center font-semibold bg-amber-50/70 text-amber-900">Corte</th>
                                <th class="px-3 py-3 text-center font-semibold bg-red-50/70 text-red-900">Pago</th>
                                <th class="px-3 py-3 text-right font-semibold">Límite</th>
                                <th class="px-3 py-3 text-right font-semibold">Disponible</th>
                                <th class="px-3 py-3 text-right font-semibold">Pago / Adeudo</th>
                                <th class="px-3 py-3 text-right font-semibold">Mínimo</th>
                                <th class="px-3 py-3 text-right font-semibold">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <!-- Fila SUBTOTAL -->
                            <tr class="bg-blue-50/60 font-bold text-gray-900 border-b-2 border-blue-200">
                                <td class="px-3 py-2.5 text-[#465FFF]">TOTAL</td>
                                <td colspan="8" class="px-3 py-2.5 text-gray-600">
                                    SUBTOTAL ({{ filteredRows.length }} registros visibles)
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono">{{ money(subtotales.limite) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono text-emerald-700">{{ money(subtotales.disponible) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono text-red-600">{{ money(subtotales.adeudo_pago) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono text-amber-800">{{ money(subtotales.pago_minimo) }}</td>
                                <td class="px-3 py-2.5"></td>
                            </tr>

                            <tr v-for="row in filteredRows" :key="row.row_id" class="hover:bg-gray-50/80">
                                <td class="px-3 py-2.5 font-mono text-gray-500">{{ row.clave || '-' }}</td>
                                <td class="px-3 py-2.5 font-medium text-gray-900">
                                    <Link :href="route('clients.show', row.client_id)" class="hover:text-[#465FFF] hover:underline">
                                        {{ row.razon_social }}
                                    </Link>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="font-bold text-gray-800">{{ row.banco }}</div>
                                    <div class="text-[11px] text-gray-500">{{ row.producto }}</div>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <span v-if="row.abierta" class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[10px]">Sí</span>
                                    <span v-else class="text-gray-300">-</span>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-[11px] text-gray-700">
                                    <div v-if="row.cuenta_clabe">{{ row.cuenta_clabe }}</div>
                                    <div v-if="row.numero_cuenta && row.numero_cuenta !== row.cuenta_clabe" class="text-gray-400">Cta: {{ row.numero_cuenta }}</div>
                                    <div v-if="row.id_credito" class="text-[10px] text-gray-400">ID: {{ row.id_credito }}</div>
                                    <span v-if="!row.cuenta_clabe && !row.numero_cuenta && !row.id_credito" class="text-gray-300">-</span>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-[11px] text-gray-700">
                                    <template v-if="row.tarjeta_fisica && row.tarjeta_fisica.numero">
                                        <div>{{ maskCard(row.tarjeta_fisica.numero) }}</div>
                                        <div class="text-[10px] text-gray-400">
                                            Vig: {{ row.tarjeta_fisica.vigencia || '-' }}
                                            <template v-if="showSensitive">
                                                | CVV: {{ row.tarjeta_fisica.cvv || '-' }} | NIP: {{ row.tarjeta_fisica.nip || '-' }}
                                            </template>
                                        </div>
                                    </template>
                                    <span v-else class="text-gray-300">-</span>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-[11px] text-gray-700">
                                    <template v-if="row.tarjeta_digital && row.tarjeta_digital.numero">
                                        <div>{{ maskCard(row.tarjeta_digital.numero) }}</div>
                                        <div class="text-[10px] text-gray-400">
                                            Vig: {{ row.tarjeta_digital.vigencia || '-' }}
                                            <template v-if="showSensitive">
                                                | CVV: {{ row.tarjeta_digital.cvv || '-' }} | NIP: {{ row.tarjeta_digital.nip || '-' }}
                                            </template>
                                        </div>
                                    </template>
                                    <span v-else class="text-gray-300">-</span>
                                </td>
                                <td class="px-3 py-2.5 text-center bg-amber-50/40 font-semibold text-amber-900">
                                    <div v-if="row.fecha_corte_exacta">{{ row.fecha_corte_exacta }}</div>
                                    <div v-else-if="row.fecha_corte">Día {{ row.fecha_corte }}</div>
                                    <span v-else class="text-gray-300">-</span>
                                </td>
                                <td class="px-3 py-2.5 text-center bg-red-50/40 font-semibold text-red-900">
                                    <div v-if="row.fecha_pago_exacta">{{ row.fecha_pago_exacta }}</div>
                                    <div v-else-if="row.fecha_pago">Día {{ row.fecha_pago }}</div>
                                    <span v-else class="text-gray-300">-</span>
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono text-gray-700">{{ money(row.limite) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono text-emerald-700">{{ money(row.disponible) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono font-bold" :class="row.adeudo_pago > 0 ? 'text-red-600' : 'text-gray-400'">
                                    {{ money(row.adeudo_pago) }}
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono text-amber-800">{{ money(row.pago_minimo) }}</td>
                                <td class="px-3 py-2.5 text-right">
                                    <Link :href="route('clients.edit', row.client_id)" class="text-[#465FFF] hover:underline font-medium">
                                        Editar
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="filteredRows.length === 0">
                                <td colspan="14" class="px-6 py-10 text-center text-sm text-gray-400">
                                    No hay registros con los filtros aplicados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
