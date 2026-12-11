<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppModal from '@/Components/AppModal.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    terminals: { type: Array, default: () => [] },
    hitosCatalog: { type: Array, default: () => [] },
    clients: { type: Array, default: () => [] },
});

const search = ref('');
const onlyPendingVerification = ref(false);
const showModal = ref(false);
const editingTerminal = ref(null);

const buildDefaultHitos = (existing = {}) => {
    const out = {};
    for (const h of props.hitosCatalog) {
        const cur = existing && existing[h.key] ? existing[h.key] : {};
        out[h.key] = {
            cumplido: !!cur.cumplido,
            importe: cur.importe !== undefined ? cur.importe : (cur.cumplido ? h.premio : 0),
            fecha: cur.fecha || '',
        };
    }
    return out;
};

const form = useForm({
    client_id: '',
    folio: '',
    serie: '',
    fecha_recibida: '',
    tramito: '',
    nombre: '',
    nombre_comercial: '',
    telefono: '',
    email: '',
    direccion: '',
    fecha_registro: '',
    observaciones: '',
    cobros_unicos: 0,
    pago_corte_1: 0,
    pago_corte_2: 0,
    hitos: buildDefaultHitos(),
});

const openCreate = () => {
    editingTerminal.value = null;
    form.reset();
    form.hitos = buildDefaultHitos();
    showModal.value = true;
};

const openEdit = (t) => {
    editingTerminal.value = t;
    form.client_id = t.client_id || '';
    form.folio = t.folio || '';
    form.serie = t.serie || '';
    form.fecha_recibida = t.fecha_recibida || '';
    form.tramito = t.tramito || '';
    form.nombre = t.nombre || '';
    form.nombre_comercial = t.nombre_comercial || '';
    form.telefono = t.telefono || '';
    form.email = t.email || '';
    form.direccion = t.direccion || '';
    form.fecha_registro = t.fecha_registro || '';
    form.observaciones = t.observaciones || '';
    form.cobros_unicos = t.cobros_unicos || 0;
    form.pago_corte_1 = t.pago_corte_1 || 0;
    form.pago_corte_2 = t.pago_corte_2 || 0;
    form.hitos = buildDefaultHitos(t.hitos || {});
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    editingTerminal.value = null;
};

const onToggleHito = (key, premio) => {
    const h = form.hitos[key];
    h.importe = h.cumplido ? premio : 0;
};

const onSelectClient = () => {
    if (!form.client_id) return;
    const match = props.clients.find((c) => Number(c.id) === Number(form.client_id));
    if (match && !form.nombre) {
        form.nombre = match.razon_social;
    }
};

const submitTerminal = () => {
    if (editingTerminal.value) {
        form.put(route('concentrados.terminales.update', editingTerminal.value.id), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('concentrados.terminales.store'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const deleteTerminal = (t) => {
    if (!confirm(`¿Eliminar la terminal ${t.serie}?`)) return;
    router.delete(route('concentrados.terminales.destroy', t.id), { preserveScroll: true });
};

const filteredTerminals = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.terminals.filter((t) => {
        if (onlyPendingVerification.value && Number(t.verificacion || 0) === 0) return false;
        if (q) {
            const hay = `${t.folio || ''} ${t.serie || ''} ${t.nombre || ''} ${t.nombre_comercial || ''} ${t.tramito || ''} ${t.email || ''}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

// Recalcula SUBTOTAL(9, ...) igual que la fila 4 de la hoja Terminales
const subtotales = computed(() => {
    return filteredTerminals.value.reduce(
        (acc, t) => {
            acc.cobros += Number(t.cobros_unicos || 0);
            acc.corte1 += Number(t.pago_corte_1 || 0);
            acc.corte2 += Number(t.pago_corte_2 || 0);
            acc.pagado += Number(t.total_pagado || 0);
            acc.verificacion += Number(t.verificacion || 0);
            acc.hitos += Number(t.total_hitos || 0);
            return acc;
        },
        { cobros: 0, corte1: 0, corte2: 0, pagado: 0, verificacion: 0, hitos: 0 }
    );
});

const money = (v) => {
    const num = Number(v || 0);
    return '$' + num.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};
</script>

<template>
    <Head title="Terminales Mercado Pago" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        Terminales Mercado Pago (Point)
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Réplica de 722 Mercado Pago W.xlsx (hoja Terminales) — Control de series, pagos, verificación e hitos.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreate"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#465FFF] px-4 py-2.5 text-xs font-semibold text-white shadow-theme-xs hover:bg-[#3641F5]"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nueva Terminal
                </button>
            </div>

            <!-- Tarjetas de Totales -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase">Terminales Registradas</p>
                    <p class="text-2xl font-bold text-gray-900 font-mono mt-1">{{ filteredTerminals.length }}</p>
                    <p class="text-[11px] text-gray-400 mt-1">Cobros únicos: {{ subtotales.cobros }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase">Total Pagado (P)</p>
                    <p class="text-2xl font-bold text-emerald-700 font-mono mt-1">{{ money(subtotales.pagado) }}</p>
                    <p class="text-[11px] text-gray-400 mt-1">
                        Corte 1: {{ money(subtotales.corte1) }} | Corte 2: {{ money(subtotales.corte2) }}
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase">Total Hitos Ganados (R)</p>
                    <p class="text-2xl font-bold text-[#465FFF] font-mono mt-1">{{ money(subtotales.hitos) }}</p>
                    <p class="text-[11px] text-gray-400 mt-1">Premio base + Nuevo Cliente</p>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-theme-xs">
                    <p class="text-xs font-medium text-gray-500 uppercase">Verificación (P - R)</p>
                    <p
                        class="text-2xl font-bold font-mono mt-1"
                        :class="subtotales.verificacion === 0 ? 'text-emerald-700' : 'text-red-600'"
                    >
                        {{ money(subtotales.verificacion) }}
                    </p>
                    <p class="text-[11px] text-gray-400 mt-1">Diferencia entre pagado y devengado</p>
                </div>
            </div>

            <!-- Filtros y Tabla -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-theme-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Buscar por serie, folio, titular, negocio, tramitó..."
                        class="w-full sm:max-w-sm px-3.5 py-2 border border-gray-200 rounded-lg text-xs text-gray-800 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                    />
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 cursor-pointer select-none">
                        <input type="checkbox" v-model="onlyPendingVerification" class="rounded border-gray-300 text-[#465FFF]" />
                        Solo con diferencia en verificación
                    </label>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse whitespace-nowrap text-xs">
                        <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                            <tr>
                                <th class="px-3 py-3 font-semibold">Folio</th>
                                <th class="px-3 py-3 font-semibold">Serie</th>
                                <th class="px-3 py-3 font-semibold">Recibida</th>
                                <th class="px-3 py-3 font-semibold">Tramitó</th>
                                <th class="px-3 py-3 font-semibold">Registrado a / Negocio</th>
                                <th class="px-3 py-3 font-semibold">Contacto</th>
                                <th class="px-3 py-3 font-semibold">Registro</th>
                                <th class="px-3 py-3 text-center font-semibold">Cobros</th>
                                <th class="px-3 py-3 text-right font-semibold">Pago 1</th>
                                <th class="px-3 py-3 text-right font-semibold">Pago 2</th>
                                <th class="px-3 py-3 text-right font-semibold bg-emerald-50/70">Total Pagado</th>
                                <th class="px-3 py-3 text-right font-semibold">Verificación</th>
                                <th class="px-3 py-3 text-right font-semibold bg-blue-50/70">Total Hitos</th>
                                <th
                                    v-for="h in hitosCatalog"
                                    :key="h.key"
                                    class="px-2.5 py-3 text-center font-semibold border-l border-gray-100"
                                    :title="h.grupo + ' — ' + h.meta"
                                >
                                    <div>{{ h.label }}</div>
                                    <div class="text-[10px] font-normal text-gray-400">${{ h.premio }}</div>
                                </th>
                                <th class="px-3 py-3 text-right font-semibold">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <!-- Fila SUBTOTAL -->
                            <tr class="bg-blue-50/60 font-bold text-gray-900 border-b-2 border-blue-200">
                                <td colspan="7" class="px-3 py-2.5 text-[#465FFF]">
                                    SUBTOTAL ({{ filteredTerminals.length }} terminales)
                                </td>
                                <td class="px-3 py-2.5 text-center font-mono">{{ subtotales.cobros }}</td>
                                <td class="px-3 py-2.5 text-right font-mono">{{ money(subtotales.corte1) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono">{{ money(subtotales.corte2) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono text-emerald-700">{{ money(subtotales.pagado) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono" :class="subtotales.verificacion !== 0 ? 'text-red-600' : 'text-emerald-700'">
                                    {{ money(subtotales.verificacion) }}
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono text-[#465FFF]">{{ money(subtotales.hitos) }}</td>
                                <td :colspan="hitosCatalog.length + 1"></td>
                            </tr>

                            <tr v-for="t in filteredTerminals" :key="t.id" class="hover:bg-gray-50/80">
                                <td class="px-3 py-2.5 font-mono text-gray-500">{{ t.folio || '-' }}</td>
                                <td class="px-3 py-2.5 font-mono font-semibold text-gray-900">{{ t.serie }}</td>
                                <td class="px-3 py-2.5 text-gray-600">{{ t.fecha_recibida || '-' }}</td>
                                <td class="px-3 py-2.5 text-gray-600">{{ t.tramito || '-' }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="font-medium text-gray-900">
                                        <Link v-if="t.client_id" :href="route('clients.show', t.client_id)" class="hover:text-[#465FFF] hover:underline">
                                            {{ t.nombre || t.client?.razon_social }}
                                        </Link>
                                        <span v-else>{{ t.nombre || 'Sin asignar' }}</span>
                                    </div>
                                    <div v-if="t.nombre_comercial" class="text-[11px] text-gray-500">{{ t.nombre_comercial }}</div>
                                    <div v-if="t.observaciones" class="text-[10px] text-gray-400 max-w-[240px] truncate" :title="t.observaciones">
                                        {{ t.observaciones }}
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 text-[11px] text-gray-600">
                                    <div v-if="t.telefono">{{ t.telefono }}</div>
                                    <div v-if="t.email" class="text-gray-400">{{ t.email }}</div>
                                    <span v-if="!t.telefono && !t.email" class="text-gray-300">-</span>
                                </td>
                                <td class="px-3 py-2.5 text-gray-600">{{ t.fecha_registro || '-' }}</td>
                                <td class="px-3 py-2.5 text-center font-mono">{{ t.cobros_unicos }}</td>
                                <td class="px-3 py-2.5 text-right font-mono text-gray-700">{{ money(t.pago_corte_1) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono text-gray-700">{{ money(t.pago_corte_2) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono font-semibold text-emerald-700 bg-emerald-50/30">
                                    {{ money(t.total_pagado) }}
                                </td>
                                <td
                                    class="px-3 py-2.5 text-right font-mono font-semibold"
                                    :class="Number(t.verificacion) !== 0 ? 'text-red-600' : 'text-gray-400'"
                                >
                                    {{ money(t.verificacion) }}
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono font-semibold text-[#465FFF] bg-blue-50/30">
                                    {{ money(t.total_hitos) }}
                                </td>
                                <td
                                    v-for="h in hitosCatalog"
                                    :key="h.key"
                                    class="px-2 py-2 text-center border-l border-gray-100"
                                >
                                    <template v-if="t.hitos && t.hitos[h.key] && t.hitos[h.key].cumplido">
                                        <span class="inline-block px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold text-[10px]">
                                            Sí ({{ money(t.hitos[h.key].importe || h.premio) }})
                                        </span>
                                        <div v-if="t.hitos[h.key].fecha" class="text-[9px] text-gray-400 mt-0.5">
                                            {{ t.hitos[h.key].fecha }}
                                        </div>
                                    </template>
                                    <span v-else class="text-gray-200">-</span>
                                </td>
                                <td class="px-3 py-2.5 text-right space-x-2">
                                    <button type="button" @click="openEdit(t)" class="text-[#465FFF] hover:underline font-medium">
                                        Editar
                                    </button>
                                    <button type="button" @click="deleteTerminal(t)" class="text-red-600 hover:underline font-medium">
                                        Eliminar
                                    </button>
                                </td>
                            </tr>

                            <tr v-if="filteredTerminals.length === 0">
                                <td :colspan="14 + hitosCatalog.length" class="px-6 py-10 text-center text-sm text-gray-400">
                                    No hay terminales registradas con los filtros actuales.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Alta / Edición de Terminal -->
        <AppModal :show="showModal" @close="closeModal" maxWidth="4xl" :raw="true">
            <form @submit.prevent="submitTerminal" class="p-6 space-y-5 max-h-[85vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <h2 class="text-lg font-bold text-gray-900">
                        {{ editingTerminal ? 'Editar Terminal ' + editingTerminal.serie : 'Nueva Terminal Mercado Pago' }}
                    </h2>
                    <button type="button" @click="closeModal" class="text-gray-400 hover:text-gray-700 text-sm font-bold">X</button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 text-xs">
                    <div>
                        <label class="block font-medium text-gray-700 mb-1">Folio</label>
                        <input v-model="form.folio" type="text" placeholder="Ej. 0043" class="w-full h-9 rounded-lg border border-gray-300 px-3" />
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700 mb-1">Serie *</label>
                        <input v-model="form.serie" type="text" required placeholder="N950NCD..." class="w-full h-9 rounded-lg border border-gray-300 px-3 font-mono" />
                        <p v-if="form.errors.serie" class="text-red-600 mt-0.5">{{ form.errors.serie }}</p>
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700 mb-1">Afiliado Vinculado</label>
                        <select v-model="form.client_id" @change="onSelectClient" class="w-full h-9 rounded-lg border border-gray-300 px-2.5 bg-white">
                            <option value="">Sin vincular</option>
                            <option v-for="c in clients" :key="c.id" :value="c.id">
                                {{ c.clave ? c.clave + ' - ' : '' }}{{ c.razon_social }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-medium text-gray-700 mb-1">Registrado a (Nombre)</label>
                        <input v-model="form.nombre" type="text" class="w-full h-9 rounded-lg border border-gray-300 px-3" />
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700 mb-1">Nombre Comercial</label>
                        <input v-model="form.nombre_comercial" type="text" class="w-full h-9 rounded-lg border border-gray-300 px-3" />
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700 mb-1">Tramitó</label>
                        <input v-model="form.tramito" type="text" class="w-full h-9 rounded-lg border border-gray-300 px-3" />
                    </div>

                    <div>
                        <label class="block font-medium text-gray-700 mb-1">Teléfono</label>
                        <input v-model="form.telefono" type="text" class="w-full h-9 rounded-lg border border-gray-300 px-3" />
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700 mb-1">E-mail</label>
                        <input v-model="form.email" type="text" class="w-full h-9 rounded-lg border border-gray-300 px-3" />
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700 mb-1">Cobros Únicos</label>
                        <input v-model.number="form.cobros_unicos" type="number" min="0" class="w-full h-9 rounded-lg border border-gray-300 px-3" />
                    </div>

                    <div>
                        <label class="block font-medium text-gray-700 mb-1">Fecha Recibida</label>
                        <input v-model="form.fecha_recibida" type="date" class="w-full h-9 rounded-lg border border-gray-300 px-3" />
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700 mb-1">Fecha Registro</label>
                        <input v-model="form.fecha_registro" type="date" class="w-full h-9 rounded-lg border border-gray-300 px-3" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">Pago 1 ($)</label>
                            <input v-model.number="form.pago_corte_1" type="number" step="0.01" class="w-full h-9 rounded-lg border border-gray-300 px-2" />
                        </div>
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">Pago 2 ($)</label>
                            <input v-model.number="form.pago_corte_2" type="number" step="0.01" class="w-full h-9 rounded-lg border border-gray-300 px-2" />
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block font-medium text-gray-700 mb-1">Dirección</label>
                        <input v-model="form.direccion" type="text" class="w-full h-9 rounded-lg border border-gray-300 px-3" />
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block font-medium text-gray-700 mb-1">Giro / Observaciones</label>
                        <input v-model="form.observaciones" type="text" class="w-full h-9 rounded-lg border border-gray-300 px-3" />
                    </div>
                </div>

                <!-- Hitos -->
                <div class="border-t border-gray-100 pt-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-3">Hitos de Bonificación</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                        <div
                            v-for="h in hitosCatalog"
                            :key="h.key"
                            class="p-2.5 rounded-lg border"
                            :class="form.hitos[h.key]?.cumplido ? 'bg-emerald-50/70 border-emerald-200' : 'bg-gray-50 border-gray-200'"
                        >
                            <label class="flex items-center justify-between gap-2 cursor-pointer font-semibold text-gray-800">
                                <span class="flex items-center gap-1.5">
                                    <input
                                        type="checkbox"
                                        v-model="form.hitos[h.key].cumplido"
                                        @change="onToggleHito(h.key, h.premio)"
                                        class="rounded border-gray-300 text-[#465FFF]"
                                    />
                                    {{ h.label }}
                                </span>
                                <span class="font-mono text-emerald-700">${{ h.premio }}</span>
                            </label>
                            <p class="text-[10px] text-gray-500 mt-0.5">{{ h.grupo }}</p>
                            <div v-if="form.hitos[h.key]?.cumplido" class="mt-2 grid grid-cols-2 gap-1.5">
                                <input
                                    v-model.number="form.hitos[h.key].importe"
                                    type="number"
                                    step="0.01"
                                    placeholder="Importe"
                                    class="h-8 rounded border border-gray-300 px-2 text-[11px] bg-white"
                                />
                                <input
                                    v-model="form.hitos[h.key].fecha"
                                    type="date"
                                    class="h-8 rounded border border-gray-300 px-1.5 text-[11px] bg-white"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                    <button type="button" @click="closeModal" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="form.processing" class="px-5 py-2 rounded-lg bg-[#465FFF] text-xs font-semibold text-white hover:bg-[#3641F5] disabled:opacity-50">
                        {{ form.processing ? 'Guardando...' : 'Guardar Terminal' }}
                    </button>
                </div>
            </form>
        </AppModal>
    </AuthenticatedLayout>
</template>
