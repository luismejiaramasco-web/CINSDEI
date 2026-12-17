<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    credits: { type: Array, default: () => [] },
    clients: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
});

const page = usePage();
const canManage = computed(() =>
    (page.props.auth?.permissions || []).includes('concentrados.creditos_automotrices_manage')
);

const search = ref('');
const filteredCredits = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.credits;
    return props.credits.filter((c) => {
        const hay = [
            c.secuencia,
            c.afiliado_nombre,
            c.client?.razon_social,
            c.vehiculo_marca,
            c.vehiculo_linea,
            c.vehiculo_modelo,
            c.vehiculo_serie,
            c.acreedor,
            ...(c.instituciones_pago || []),
        ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();
        return hay.includes(q);
    });
});

const money = (val) =>
    new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(Number(val || 0));

const formatDate = (iso) => {
    if (!iso) return '-';
    const parts = String(iso).slice(0, 10).split('-');
    if (parts.length !== 3) return iso;
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
};

// Modal Alta / Edición
const isModalOpen = ref(false);
const editingId = ref(null);
const institucionesText = ref('');

const form = useForm({
    client_id: '',
    secuencia: '',
    afiliado_nombre: '',
    tipo_credito: 'Automotriz',
    fecha_inicio: '',
    vehiculo_marca: '',
    vehiculo_linea: '',
    vehiculo_modelo: '',
    vehiculo_serie: '',
    acreedor: '',
    monto_credito: '',
    monto_total_pagar: '',
    plazo_meses: 72,
    dia_pago: 16,
    primer_pago_fecha: '',
    fecha_pago_texto: '',
    pago_inicial_fecha: '',
    pago_inicial_concepto: '',
    pago_inicial_importe: '',
    pagos_detalle: [{ etiqueta: 'Mensualidad', importe: '', desde_pago: 1, hasta_pago: 72, nota: '' }],
    instituciones_pago: [],
    activo: true,
});

const openCreateModal = () => {
    editingId.value = null;
    form.reset();
    form.tipo_credito = 'Automotriz';
    form.plazo_meses = 72;
    form.dia_pago = 16;
    form.activo = true;
    form.pagos_detalle = [{ etiqueta: 'Pago 1 al 72', importe: '', desde_pago: 1, hasta_pago: 72, nota: '' }];
    institucionesText.value = '';
    isModalOpen.value = true;
};

const openEditModal = (c) => {
    editingId.value = c.id;
    form.client_id = c.client_id || '';
    form.secuencia = c.secuencia || '';
    form.afiliado_nombre = c.afiliado_nombre || '';
    form.tipo_credito = c.tipo_credito || 'Automotriz';
    form.fecha_inicio = c.fecha_inicio ? String(c.fecha_inicio).slice(0, 10) : '';
    form.vehiculo_marca = c.vehiculo_marca || '';
    form.vehiculo_linea = c.vehiculo_linea || '';
    form.vehiculo_modelo = c.vehiculo_modelo || '';
    form.vehiculo_serie = c.vehiculo_serie || '';
    form.acreedor = c.acreedor || '';
    form.monto_credito = c.monto_credito ?? '';
    form.monto_total_pagar = c.monto_total_pagar ?? '';
    form.plazo_meses = c.plazo_meses ?? 72;
    form.dia_pago = c.dia_pago ?? 1;
    form.primer_pago_fecha = c.primer_pago_fecha ? String(c.primer_pago_fecha).slice(0, 10) : '';
    form.fecha_pago_texto = c.fecha_pago_texto || '';
    form.pago_inicial_fecha = c.pago_inicial_fecha ? String(c.pago_inicial_fecha).slice(0, 10) : '';
    form.pago_inicial_concepto = c.pago_inicial_concepto || '';
    form.pago_inicial_importe = c.pago_inicial_importe ?? '';
    form.pagos_detalle =
        Array.isArray(c.pagos_detalle) && c.pagos_detalle.length > 0
            ? c.pagos_detalle.map((t) => ({
                  etiqueta: t.etiqueta || '',
                  importe: t.importe ?? '',
                  desde_pago: t.desde_pago ?? '',
                  hasta_pago: t.hasta_pago ?? '',
                  desde_mes: t.desde_mes || '',
                  hasta_mes: t.hasta_mes || '',
                  nota: t.nota || '',
              }))
            : [{ etiqueta: 'Mensualidad', importe: '', desde_pago: 1, hasta_pago: c.plazo_meses || 72, nota: '' }];
    institucionesText.value = (c.instituciones_pago || []).join('\n');
    form.activo = c.activo !== false;
    isModalOpen.value = true;
};

const onClientChange = () => {
    const found = props.clients.find((cl) => String(cl.id) === String(form.client_id));
    if (found) {
        form.afiliado_nombre = found.razon_social;
        if (found.clave) form.secuencia = found.clave;
    }
};

const addTier = () => {
    form.pagos_detalle.push({ etiqueta: '', importe: '', desde_pago: '', hasta_pago: '', desde_mes: '', hasta_mes: '', nota: '' });
};

const removeTier = (idx) => {
    form.pagos_detalle.splice(idx, 1);
};

const submitForm = () => {
    const cleanTiers = form.pagos_detalle
        .filter((t) => String(t.etiqueta || '').trim() !== '' && t.importe !== '' && t.importe !== null)
        .map((t) => {
            const row = { etiqueta: t.etiqueta.trim(), importe: Number(t.importe) };
            if (t.desde_pago) row.desde_pago = Number(t.desde_pago);
            if (t.hasta_pago) row.hasta_pago = Number(t.hasta_pago);
            if (t.desde_mes) row.desde_mes = t.desde_mes;
            if (t.hasta_mes) row.hasta_mes = t.hasta_mes;
            if (t.nota) row.nota = t.nota;
            return row;
        });

    form.transform((data) => ({
        ...data,
        client_id: data.client_id ? Number(data.client_id) : null,
        pago_inicial_importe: data.pago_inicial_importe === '' ? null : Number(data.pago_inicial_importe),
        pagos_detalle: cleanTiers,
        instituciones_pago: institucionesText.value
            .split('\n')
            .map((l) => l.trim())
            .filter(Boolean),
    }));

    const opts = {
        preserveScroll: true,
        onSuccess: () => {
            isModalOpen.value = false;
        },
    };

    if (editingId.value) {
        form.put(route('concentrados.creditos-automotrices.update', editingId.value), opts);
    } else {
        form.post(route('concentrados.creditos-automotrices.store'), opts);
    }
};

const deleteCredit = (c) => {
    if (confirm(`¿Eliminar el crédito automotriz de ${c.client?.razon_social || c.afiliado_nombre}?`)) {
        router.delete(route('concentrados.creditos-automotrices.destroy', c.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Créditos Automotrices" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        Relación de Créditos Automotrices
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Reporte consolidado de financiamientos vehiculares vinculados a afiliados y sincronizados en Agenda.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        v-if="$page.props.auth.permissions?.includes('agenda.view')"
                        :href="route('agenda.index')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-violet-200 bg-violet-50 px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-violet-700 hover:bg-violet-100 transition-colors"
                    >
                        Ver Pagos en Agenda
                    </Link>
                    <button
                        v-if="canManage"
                        type="button"
                        @click="openCreateModal"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#465FFF] px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] transition-colors"
                    >
                        + Nuevo Crédito
                    </button>
                </div>
            </div>

            <!-- KPIs -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Créditos Activos</p>
                    <p class="mt-2 text-2xl font-bold text-gray-800">
                        {{ summary.activos || 0 }}
                        <span class="text-sm font-medium text-gray-400">/ {{ summary.total_creditos || 0 }}</span>
                    </p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Monto Financiado</p>
                    <p class="mt-2 text-2xl font-bold text-[#465FFF]">{{ money(summary.monto_credito_total) }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Monto Total a Pagar</p>
                    <p class="mt-2 text-2xl font-bold text-gray-800">{{ money(summary.monto_total_pagar) }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Mensualidad Estimada</p>
                    <p class="mt-2 text-2xl font-bold text-violet-700">{{ money(summary.mensualidad_estimada) }}</p>
                </div>
            </div>

            <!-- Filtro y Listado -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Buscar por clave, afiliado, vehículo, serie o acreedor..."
                        class="w-full sm:max-w-md rounded-lg border border-gray-200 px-3.5 py-2 text-sm text-gray-800 placeholder-gray-400 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                    />
                    <span class="text-xs font-medium text-gray-500">
                        Mostrando <strong class="text-gray-800">{{ filteredCredits.length }}</strong> créditos
                    </span>
                </div>

                <!-- Tabla Desktop -->
                <div class="hidden xl:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-50/80 border-b border-gray-100 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3.5">Sec. / Afiliado</th>
                                <th class="px-4 py-3.5">Vehículo</th>
                                <th class="px-4 py-3.5">Acreedor y Montos</th>
                                <th class="px-4 py-3.5">Calendario e Importes de Pago</th>
                                <th class="px-4 py-3.5">Instituciones Bancarias de Pago</th>
                                <th v-if="canManage" class="px-4 py-3.5 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm align-top">
                            <tr v-for="c in filteredCredits" :key="c.id" class="hover:bg-gray-50/60 transition-colors">
                                <td class="px-4 py-4 min-w-[200px]">
                                    <div class="flex items-center gap-1.5">
                                        <span v-if="c.secuencia" class="px-1.5 py-0.5 text-[11px] font-mono font-bold bg-blue-50 text-blue-700 border border-blue-200 rounded">
                                            {{ c.secuencia }}
                                        </span>
                                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-violet-50 text-violet-700 border border-violet-200">
                                            {{ c.tipo_credito }}
                                        </span>
                                    </div>
                                    <div class="mt-1.5 font-semibold text-gray-900">
                                        <Link
                                            v-if="c.client_id"
                                            :href="route('clients.show', c.client_id)"
                                            class="hover:text-[#465FFF] hover:underline"
                                        >
                                            {{ c.client?.razon_social || c.afiliado_nombre }}
                                        </Link>
                                        <span v-else>{{ c.afiliado_nombre }}</span>
                                    </div>
                                    <div class="text-xs text-gray-500 mt-1">
                                        Inicio: <strong class="text-gray-700">{{ formatDate(c.fecha_inicio) }}</strong>
                                    </div>
                                    <span
                                        v-if="!c.activo"
                                        class="inline-block mt-1 px-2 py-0.5 text-[10px] font-bold rounded bg-gray-100 text-gray-500"
                                    >
                                        Inactivo
                                    </span>
                                </td>

                                <td class="px-4 py-4 min-w-[210px]">
                                    <div class="font-semibold text-gray-800">{{ c.vehiculo_marca }} {{ c.vehiculo_modelo }}</div>
                                    <div class="text-xs text-gray-600 mt-0.5">{{ c.vehiculo_linea }}</div>
                                    <div v-if="c.vehiculo_serie" class="mt-1.5 inline-block text-[11px] font-mono bg-gray-100 text-gray-700 px-2 py-0.5 rounded">
                                        Serie: {{ c.vehiculo_serie }}
                                    </div>
                                </td>

                                <td class="px-4 py-4 min-w-[210px]">
                                    <div class="text-xs font-semibold text-gray-800">{{ c.acreedor }}</div>
                                    <dl class="mt-2 space-y-1 text-xs">
                                        <div class="flex justify-between gap-3">
                                            <dt class="text-gray-500">Crédito:</dt>
                                            <dd class="font-semibold text-gray-800">{{ money(c.monto_credito) }}</dd>
                                        </div>
                                        <div class="flex justify-between gap-3">
                                            <dt class="text-gray-500">Total a pagar:</dt>
                                            <dd class="font-bold text-[#465FFF]">{{ money(c.monto_total_pagar) }}</dd>
                                        </div>
                                        <div class="flex justify-between gap-3">
                                            <dt class="text-gray-500">Plazo:</dt>
                                            <dd class="font-semibold text-gray-800">{{ c.plazo_meses }} meses</dd>
                                        </div>
                                    </dl>
                                </td>

                                <td class="px-4 py-4 min-w-[260px]">
                                    <div class="text-xs font-semibold text-violet-700">
                                        {{ c.fecha_pago_texto || `Día ${c.dia_pago} de cada mes` }}
                                    </div>
                                    <div class="mt-2 space-y-1.5 text-xs">
                                        <div
                                            v-if="c.pago_inicial_fecha"
                                            class="flex items-center justify-between gap-2 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5"
                                        >
                                            <span class="text-amber-900">
                                                {{ c.pago_inicial_concepto || 'Pago Inicial' }} ({{ formatDate(c.pago_inicial_fecha) }})
                                            </span>
                                            <strong class="text-amber-900 shrink-0">{{ money(c.pago_inicial_importe) }}</strong>
                                        </div>
                                        <div
                                            v-for="(tier, idx) in c.pagos_detalle || []"
                                            :key="idx"
                                            class="flex items-center justify-between gap-2 bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5"
                                        >
                                            <span class="text-gray-700">{{ tier.etiqueta }}</span>
                                            <strong class="text-gray-900 shrink-0">{{ money(tier.importe) }}</strong>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-4 min-w-[270px]">
                                    <ul class="space-y-1.5 text-xs text-gray-700">
                                        <li
                                            v-for="(inst, idx) in c.instituciones_pago || []"
                                            :key="idx"
                                            class="bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 leading-snug"
                                        >
                                            {{ inst }}
                                        </li>
                                    </ul>
                                </td>

                                <td v-if="canManage" class="px-4 py-4 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            @click="openEditModal(c)"
                                            class="px-2.5 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-medium text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF]"
                                        >
                                            Editar
                                        </button>
                                        <button
                                            type="button"
                                            @click="deleteCredit(c)"
                                            class="px-2.5 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-medium text-red-700 hover:bg-red-100"
                                        >
                                            Eliminar
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="filteredCredits.length === 0">
                                <td :colspan="canManage ? 6 : 5" class="px-6 py-12 text-center text-sm text-gray-400">
                                    No hay créditos automotrices registrados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Tarjetas Móvil / Tablet -->
                <div class="xl:hidden divide-y divide-gray-100">
                    <div v-for="c in filteredCredits" :key="'m-' + c.id" class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span v-if="c.secuencia" class="px-1.5 py-0.5 text-[11px] font-mono font-bold bg-blue-50 text-blue-700 border border-blue-200 rounded">
                                        {{ c.secuencia }}
                                    </span>
                                    <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-violet-50 text-violet-700 border border-violet-200">
                                        {{ c.plazo_meses }} meses
                                    </span>
                                </div>
                                <h3 class="mt-1 font-bold text-gray-900">
                                    <Link v-if="c.client_id" :href="route('clients.show', c.client_id)" class="hover:text-[#465FFF]">
                                        {{ c.client?.razon_social || c.afiliado_nombre }}
                                    </Link>
                                    <span v-else>{{ c.afiliado_nombre }}</span>
                                </h3>
                                <p class="text-xs text-gray-600">{{ c.vehiculo_marca }} {{ c.vehiculo_linea }} ({{ c.vehiculo_modelo }})</p>
                                <p v-if="c.vehiculo_serie" class="text-[11px] font-mono text-gray-500">Serie: {{ c.vehiculo_serie }}</p>
                            </div>
                            <div v-if="canManage" class="flex gap-1.5 shrink-0">
                                <button type="button" @click="openEditModal(c)" class="px-2.5 py-1 rounded-lg border border-gray-200 text-xs font-medium text-gray-700">Editar</button>
                                <button type="button" @click="deleteCredit(c)" class="px-2.5 py-1 rounded-lg border border-red-200 bg-red-50 text-xs font-medium text-red-700">Borrar</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs bg-gray-50 p-3 rounded-xl border border-gray-100">
                            <div>
                                <span class="text-gray-400 block">Acreedor</span>
                                <span class="font-semibold text-gray-800">{{ c.acreedor }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block">Inicio</span>
                                <span class="font-semibold text-gray-800">{{ formatDate(c.fecha_inicio) }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block">Monto Crédito</span>
                                <span class="font-semibold text-gray-800">{{ money(c.monto_credito) }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block">Total a Pagar</span>
                                <span class="font-bold text-[#465FFF]">{{ money(c.monto_total_pagar) }}</span>
                            </div>
                        </div>

                        <div class="space-y-1.5 text-xs">
                            <p class="font-semibold text-violet-700">{{ c.fecha_pago_texto }}</p>
                            <div v-if="c.pago_inicial_fecha" class="flex justify-between bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5">
                                <span>{{ c.pago_inicial_concepto || 'Pago Inicial' }} ({{ formatDate(c.pago_inicial_fecha) }})</span>
                                <strong>{{ money(c.pago_inicial_importe) }}</strong>
                            </div>
                            <div v-for="(tier, idx) in c.pagos_detalle || []" :key="idx" class="flex justify-between bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5">
                                <span>{{ tier.etiqueta }}</span>
                                <strong>{{ money(tier.importe) }}</strong>
                            </div>
                        </div>

                        <div v-if="(c.instituciones_pago || []).length" class="space-y-1 text-xs">
                            <p class="font-semibold text-gray-600">Instituciones de Pago:</p>
                            <p v-for="(inst, idx) in c.instituciones_pago" :key="idx" class="bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-gray-700">
                                {{ inst }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Alta / Edición -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-3xl rounded-2xl bg-white border border-gray-200 shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-gray-800">
                        {{ editingId ? 'Editar Crédito Automotriz' : 'Registrar Crédito Automotriz' }}
                    </h3>
                    <button type="button" @click="isModalOpen = false" class="text-gray-400 hover:text-gray-700 text-xl font-bold">&times;</button>
                </div>

                <form @submit.prevent="submitForm" class="p-6 overflow-y-auto space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Afiliado Vinculado</label>
                            <select
                                v-model="form.client_id"
                                @change="onClientChange"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800"
                            >
                                <option value="">-- Seleccionar afiliado --</option>
                                <option v-for="cl in clients" :key="cl.id" :value="cl.id">
                                    {{ cl.clave ? `${cl.clave} - ` : '' }}{{ cl.razon_social }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Secuencia / Clave</label>
                            <input v-model="form.secuencia" type="text" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" placeholder="0007" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Fecha de Inicio</label>
                            <input v-model="form.fecha_inicio" type="date" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Marca *</label>
                            <input v-model="form.vehiculo_marca" type="text" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" placeholder="Chirey / Changan" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Modelo (Año)</label>
                            <input v-model="form.vehiculo_modelo" type="text" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" placeholder="2026" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Línea / Versión *</label>
                            <input v-model="form.vehiculo_linea" type="text" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Serie (VIN)</label>
                            <input v-model="form.vehiculo_serie" type="text" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-mono" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Acreedor *</label>
                            <input v-model="form.acreedor" type="text" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Monto del Crédito *</label>
                            <input v-model="form.monto_credito" type="number" step="0.01" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Monto Total a Pagar *</label>
                            <input v-model="form.monto_total_pagar" type="number" step="0.01" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Plazo (Meses) *</label>
                            <input v-model="form.plazo_meses" type="number" min="1" max="240" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Día de Pago Mensual (1-31) *</label>
                            <input v-model="form.dia_pago" type="number" min="1" max="31" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Fecha 1er Pago Mensual (Agenda)</label>
                            <input v-model="form.primer_pago_fecha" type="date" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Descripción Fecha de Pago</label>
                            <input v-model="form.fecha_pago_texto" type="text" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" placeholder="Día 16 de cada mes" />
                        </div>
                    </div>

                    <!-- Pago inicial opcional -->
                    <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3.5 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Pago Inicial / Irregular (Fecha)</label>
                            <input v-model="form.pago_inicial_fecha" type="date" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Concepto</label>
                            <input v-model="form.pago_inicial_concepto" type="text" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-sm" placeholder="Pago Irregular" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Importe</label>
                            <input v-model="form.pago_inicial_importe" type="number" step="0.01" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-sm" />
                        </div>
                    </div>

                    <!-- Tramos de pagos -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold uppercase tracking-wider text-gray-600">Importes de Pago</label>
                            <button type="button" @click="addTier" class="text-xs font-semibold text-[#465FFF] hover:underline">+ Agregar tramo</button>
                        </div>
                        <div
                            v-for="(tier, idx) in form.pagos_detalle"
                            :key="idx"
                            class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-gray-50 p-2.5 rounded-lg border border-gray-200"
                        >
                            <input v-model="tier.etiqueta" type="text" placeholder="Ej. Pago 1 al 71" class="sm:col-span-5 rounded border border-gray-300 px-2.5 py-1.5 text-xs bg-white" />
                            <input v-model="tier.importe" type="number" step="0.01" placeholder="Importe" class="sm:col-span-3 rounded border border-gray-300 px-2.5 py-1.5 text-xs bg-white" />
                            <input v-model="tier.desde_pago" type="number" placeholder="Del #" class="sm:col-span-1.5 rounded border border-gray-300 px-2 py-1.5 text-xs bg-white" />
                            <input v-model="tier.hasta_pago" type="number" placeholder="Al #" class="sm:col-span-1.5 rounded border border-gray-300 px-2 py-1.5 text-xs bg-white" />
                            <button type="button" @click="removeTier(idx)" class="sm:col-span-1 text-xs font-bold text-red-600 hover:underline">Quitar</button>
                        </div>
                    </div>

                    <!-- Instituciones bancarias -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Instituciones Bancarias de Pago (una por línea)</label>
                        <textarea
                            v-model="institucionesText"
                            rows="3"
                            class="w-full rounded-lg border border-gray-300 p-2.5 text-xs font-mono"
                            placeholder="BBVA, Convenio CIE: ... Ref. CIE: ..."
                        ></textarea>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input v-model="form.activo" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-[#465FFF]" />
                        Crédito activo (mostrar pagos en la Agenda)
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                        <button type="button" @click="isModalOpen = false" class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2 rounded-lg bg-[#465FFF] text-sm font-semibold text-white hover:bg-[#3641F5] disabled:opacity-50">
                            {{ form.processing ? 'Guardando...' : 'Guardar Crédito' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
