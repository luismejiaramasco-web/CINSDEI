<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';
import AppButton from '@/Components/AppButton.vue';
import AppSearchableSelect from '@/Components/AppSearchableSelect.vue';

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    financial: { type: Object, default: () => ({}) },
    zenfi: { type: Object, default: () => ({}) },
    terminals: { type: Object, default: () => ({}) },
    checador: { type: Object, default: () => ({}) },
    upcoming_payments: { type: Array, default: () => [] },
    today_attendance: { type: Array, default: () => [] },
    today_appointments: { type: Array, default: () => [] },
    today_route_url: { type: String, default: null },
    clients_list: { type: Array, default: () => [] },
});

const greeting = ref('');
const activeDailyTab = ref('asistencias'); // 'asistencias' | 'agenda' | 'notarapida'
const searchQuery = ref('');

// Diagnóstico IA (Groq) por clave de afiliado
const aiClave = ref('');
const aiLoading = ref(false);
const aiError = ref('');
const aiReport = ref(null);
const aiCopied = ref(false);

const bankCoveragePct = computed(() => {
    const total = Number(aiReport.value?.total_bancos_activos || 0);
    if (!total) return 0;
    return Math.min(100, Math.round(((aiReport.value?.bancos_tiene?.length || 0) / total) * 100));
});

const docsCoveragePct = computed(() => {
    if (!aiReport.value) return 0;
    return Math.min(100, Math.round(((aiReport.value.documentos_tiene?.length || 0) / 9) * 100));
});

const otherMissingBanks = computed(() => {
    if (!aiReport.value) return [];
    const principalSet = new Set((aiReport.value.bancos_principales_faltantes || []).map((b) => b.banco));
    return (aiReport.value.bancos_faltantes || []).filter((b) => !principalSet.has(b.banco));
});

const aiStatusBadgeClass = computed(() => {
    const estado = (aiReport.value?.ai_structured?.estado || '').toLowerCase();
    if (estado.includes('completo')) return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    if (estado.includes('prioritaria') || estado.includes('atencion') || estado.includes('atención')) {
        return 'bg-red-50 text-red-700 border-red-200';
    }
    return 'bg-blue-50 text-blue-700 border-blue-200';
});

const copyAiSummary = async () => {
    if (!aiReport.value || !navigator?.clipboard) return;
    const r = aiReport.value;
    const s = r.ai_structured;
    const lines = [
        `Resumen de Afiliado: ${r.client.clave || 'Sin clave'} - ${r.client.razon_social}`,
        r.client.rfc ? `RFC: ${r.client.rfc}` : null,
        `Cobertura bancaria: ${r.bancos_tiene.length}/${r.total_bancos_activos || (r.bancos_tiene.length + r.bancos_faltantes.length)} bancos`,
        `Expediente (${r.periodo_expediente || 'Sin período'}): ${r.documentos_tiene.length}/9 documentos`,
        '',
        s ? `Estado: ${s.estado}` : null,
        s ? `Resumen: ${s.resumen_ejecutivo}` : (r.ai_summary ? `Resumen: ${r.ai_summary}` : null),
        s?.analisis_bancos ? `Bancos: ${s.analisis_bancos}` : null,
        s?.analisis_expediente ? `Expediente: ${s.analisis_expediente}` : null,
        r.bancos_principales_faltantes?.length
            ? `Bancos principales faltantes: ${r.bancos_principales_faltantes.map((b) => b.banco).join(', ')}`
            : 'Bancos principales faltantes: Ninguno',
        r.documentos_faltantes?.length
            ? `Documentos faltantes (${r.documentos_faltantes.length}): ${r.documentos_faltantes.join(', ')}`
            : 'Documentos faltantes: Ninguno (9/9)',
        s?.proximos_pasos?.length
            ? `Próximos pasos:\n${s.proximos_pasos.map((p, i) => `${i + 1}. ${p}`).join('\n')}`
            : null,
    ].filter((l) => l !== null);

    try {
        await navigator.clipboard.writeText(lines.join('\n'));
        aiCopied.value = true;
        setTimeout(() => { aiCopied.value = false; }, 2000);
    } catch {
        // Silencioso si el navegador bloquea el portapapeles
    }
};

const requestAffiliateSummary = async (overrideClave = null) => {
    const raw = String(overrideClave ?? aiClave.value ?? '').trim();
    if (!raw) {
        aiError.value = 'Escribe la clave del afiliado (ej. 0002).';
        return;
    }
    const clave = raw.split(/\s*-\s*/)[0].trim();
    aiClave.value = clave;
    aiLoading.value = true;
    aiError.value = '';
    aiCopied.value = false;

    try {
        const { data } = await window.axios.post(route('dashboard.affiliate-summary'), { clave });
        aiReport.value = data;
    } catch (err) {
        aiReport.value = null;
        aiError.value = err?.response?.data?.message || 'No se pudo generar el resumen del afiliado.';
    } finally {
        aiLoading.value = false;
    }
};

// Formulario de Nota Rápida
const quickNoteForm = useForm({
    content: '',
});
const quickNoteClientId = ref('');

onMounted(() => {
    const hour = new Date().getHours();
    if (hour < 12) greeting.value = 'Buenos días';
    else if (hour < 19) greeting.value = 'Buenas tardes';
    else greeting.value = 'Buenas noches';

    // Si hoy hay citas agendadas y aún no hay asistencias, mostrar Agenda primero
    if ((props.today_attendance?.length || 0) === 0 && (props.today_appointments?.length || 0) > 0) {
        activeDailyTab.value = 'agenda';
    }
});

const formatMoney = (val) =>
    new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        maximumFractionDigits: 0,
    }).format(Number(val || 0));

const formatTime = (dateStr) => {
    if (!dateStr) return '';
    return new Intl.DateTimeFormat('es-MX', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    }).format(new Date(dateStr));
};

const daysBadgeLabel = (d) => {
    if (d === 0) return 'Hoy';
    if (d === 1) return 'Mañana';
    return `En ${d} días`;
};

const daysBadgeClass = (d, evento) => {
    if (d === 0) return 'bg-red-50 text-red-700 border-red-200';
    if (d <= 2 && evento === 'Pago') return 'bg-amber-50 text-amber-800 border-amber-200';
    return 'bg-blue-50 text-blue-700 border-blue-200';
};

const getClientAddress = (client) => {
    if (!client) return '';
    return [
        client.calle,
        client.numero_ext ? '#' + client.numero_ext : null,
        client.colonia,
        client.municipio,
    ].filter(Boolean).join(', ');
};

const getMapsUrl = (client) => {
    if (!client) return '';
    const full = [
        client.calle,
        client.numero_ext ? '#' + client.numero_ext : null,
        client.colonia,
        client.municipio,
        client.estado,
        client.cp,
    ].filter(Boolean).join(', ');
    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(full)}`;
};

const submitQuickNote = () => {
    if (!quickNoteClientId.value) {
        alert('Por favor selecciona un afiliado de la lista');
        return;
    }
    quickNoteForm.post(route('clients.comments.store', quickNoteClientId.value), {
        preserveScroll: true,
        onSuccess: () => {
            quickNoteForm.reset();
            quickNoteClientId.value = '';
            alert('Nota guardada exitosamente en la bitácora del afiliado');
        },
    });
};

const searchResults = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q || q.length < 2) return null;

    const matchedClients = (props.clients_list || []).filter((c) =>
        (c.clave && String(c.clave).toLowerCase().includes(q)) ||
        (c.razon_social && c.razon_social.toLowerCase().includes(q)) ||
        (c.rfc && c.rfc.toLowerCase().includes(q))
    ).slice(0, 6);

    return {
        clients: matchedClients,
        total: matchedClients.length,
    };
});

const page = usePage();
const can = (perm) => (page.props.auth?.permissions || []).includes(perm);

const quickModules = computed(() => [
    { label: 'Saldos', href: route('concentrados.saldos'), perm: 'concentrados.saldos' },
    { label: 'Matriz de Bancos', href: route('concentrados.bancos'), perm: 'concentrados.bancos' },
    { label: 'Cortes y Pagos', href: route('concentrados.cortes-pagos'), perm: 'concentrados.cortes_pagos' },
    { label: 'Terminales MP', href: route('concentrados.terminales'), perm: 'concentrados.terminales' },
    { label: 'Observaciones Financieras', href: route('concentrados.observaciones-financieras'), perm: 'concentrados.observaciones' },
    { label: 'Créditos Automotrices', href: route('concentrados.creditos-automotrices'), perm: 'concentrados.creditos_automotrices' },
    { label: 'Reloj Checador', href: route('asistencias.index'), perm: 'checador.view' },
].filter((m) => can(m.perm)));
</script>

<template>
    <Head title="Panel de Control - CINSDEI" />

    <AuthenticatedLayout>
        <div class="space-y-5">
            <!-- HEADER OPERATIVO -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        {{ greeting }}, {{ $page.props.auth.user.name }}
                    </h1>
                    <p class="text-sm text-gray-500 mt-0.5">
                        Resumen financiero, expedientes, Zenfi, terminales MP y operación diaria de CINSDEI
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
                    <a
                        v-if="today_route_url"
                        :href="today_route_url"
                        target="_blank"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#12B76A] px-3.5 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-[#0e9a59] transition-colors"
                    >
                        Ruta de Hoy
                    </a>
                    <AppButton v-if="can('checador.view')" :href="route('asistencias.index')" variant="secondary" class="text-xs">
                        Reloj Checador
                    </AppButton>
                    <AppButton v-if="can('agenda.view')" :href="route('agenda.index')" variant="secondary" class="text-xs">
                        Agendar Cita
                    </AppButton>
                    <AppButton v-if="can('clients.create')" :href="route('clients.create')" variant="primary" class="text-xs">
                        + Nuevo Afiliado
                    </AppButton>
                </div>
            </div>

            <!-- BUSCADOR RÁPIDO (OMNI-SEARCH) + ACCESOS DIRECTOS -->
            <div class="space-y-2.5">
                <div class="relative">
                    <div class="relative flex h-11 w-full items-center rounded-xl border border-gray-300 bg-white px-4 shadow-theme-xs focus-within:border-[#465FFF] focus-within:ring-2 focus-within:ring-[#465FFF]/15 transition-all">
                        <svg class="size-5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Buscar afiliado rápido por clave (ej. 0002), nombre o RFC..."
                            class="h-full w-full bg-transparent ps-3 pe-8 text-sm text-gray-800 placeholder:text-gray-400 border-none focus:ring-0 focus:outline-none"
                        />
                        <button
                            v-if="searchQuery"
                            type="button"
                            @click="searchQuery = ''"
                            class="text-gray-400 hover:text-gray-700 text-xs font-bold px-2 py-1"
                        >
                            Limpiar
                        </button>
                    </div>

                    <div
                        v-if="searchResults"
                        class="absolute left-0 right-0 top-12 z-30 rounded-2xl border border-gray-200 bg-white p-3.5 shadow-theme-lg divide-y divide-gray-100 max-h-80 overflow-y-auto"
                    >
                        <div v-if="searchResults.total === 0" class="py-5 text-center text-xs text-gray-400">
                            No se encontraron afiliados que coincidan con "{{ searchQuery }}"
                        </div>
                        <div v-else class="space-y-1.5">
                            <div
                                v-for="c in searchResults.clients"
                                :key="'sc-' + c.id"
                                class="flex items-center justify-between p-2 rounded-xl hover:bg-gray-50 gap-2"
                            >
                                <div class="min-w-0">
                                    <span class="text-xs font-bold text-gray-800 block truncate">
                                        <span v-if="c.clave" class="font-mono text-[#465FFF] mr-1.5">{{ c.clave }}</span>
                                        {{ c.razon_social }}
                                    </span>
                                    <span class="text-[11px] text-gray-400 font-mono">RFC: {{ c.rfc || 'Sin RFC' }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button
                                        v-if="c.clave && can('dashboard.ai_summary')"
                                        type="button"
                                        @click="searchQuery = ''; requestAffiliateSummary(c.clave)"
                                        class="px-2.5 py-1 rounded-lg bg-purple-50 text-[11px] font-semibold text-purple-700 hover:bg-purple-100"
                                    >
                                        Resumen IA
                                    </button>
                                    <Link
                                        v-if="can('clients.view')"
                                        :href="route('clients.show', c.id)"
                                        @click="searchQuery = ''"
                                        class="px-2.5 py-1 rounded-lg bg-[#ECF3FF] text-[11px] font-semibold text-[#465FFF] hover:bg-[#d8e6ff]"
                                    >
                                        Expediente
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Accesos directos a los módulos principales -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <Link
                        v-for="mod in quickModules"
                        :key="mod.label"
                        :href="mod.href"
                        class="inline-flex items-center px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF] transition-colors shadow-theme-xs"
                    >
                        {{ mod.label }}
                    </Link>
                    <a
                        v-if="can('facturacion.access')"
                        :href="$page.props.facturacion_url || 'https://facturacion.cinsdei.com'"
                        class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#465FFF]/30 bg-[#ECF3FF] text-xs font-bold text-[#465FFF] hover:bg-[#DDE9FF] transition-colors shadow-theme-xs"
                    >
                        Facturación CINSDEI
                    </a>
                </div>
            </div>

            <!-- 4 KPIs REALES DE LA OPERACIÓN CINSDEI -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <!-- KPI 1: Saldo Neto Cartera -->
                <Link
                    :href="route('concentrados.saldos')"
                    class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-[#465FFF]/50 transition-all block"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Saldo Neto Cartera</span>
                        <span
                            class="px-2 py-0.5 rounded-md text-[10px] font-bold"
                            :class="(financial.neto || 0) >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'"
                        >
                            Saldos
                        </span>
                    </div>
                    <h3
                        class="mt-2 text-2xl font-extrabold tracking-tight"
                        :class="(financial.neto || 0) >= 0 ? 'text-gray-900' : 'text-red-600'"
                    >
                        {{ formatMoney(financial.neto) }}
                    </h3>
                    <p class="text-[11px] text-gray-500 mt-1.5">
                        Disp: <strong class="text-emerald-700">{{ formatMoney(financial.disponible_total) }}</strong>
                        | Adeudo: <strong class="text-red-600">{{ formatMoney(financial.adeudo_total) }}</strong>
                    </p>
                </Link>

                <!-- KPI 2: Afiliados y Expedientes -->
                <Link
                    :href="route('clients.index')"
                    class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-[#465FFF]/50 transition-all block"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Afiliados y Expedientes</span>
                        <span class="px-2 py-0.5 rounded-md bg-[#ECF3FF] text-[#465FFF] text-[10px] font-bold font-mono">
                            {{ stats.periodo_actual || 'Mes' }}
                        </span>
                    </div>
                    <h3 class="mt-2 text-2xl font-extrabold text-gray-900">
                        {{ stats.total_clients || 0 }}
                        <span class="text-xs font-semibold text-gray-400">afiliados</span>
                    </h3>
                    <p class="text-[11px] text-gray-500 mt-1.5">
                        Completos 9/9: <strong class="text-emerald-700">{{ stats.expedientes_completos_mes || 0 }}</strong>
                        | Sin cuentas: <strong :class="(stats.clients_without_banks || 0) > 0 ? 'text-amber-700' : 'text-gray-700'">{{ stats.clients_without_banks || 0 }}</strong>
                    </p>
                </Link>

                <!-- KPI 3: Salud Crediticia (ZENFIS) -->
                <Link
                    :href="route('concentrados.observaciones-financieras')"
                    class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-[#465FFF]/50 transition-all block"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Salud Crediticia (Zenfi)</span>
                        <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 text-[10px] font-bold">
                            {{ zenfi.calificados || 0 }} calif.
                        </span>
                    </div>
                    <h3 class="mt-2 text-2xl font-extrabold text-gray-900">
                        {{ zenfi.promedio ? zenfi.promedio + ' pts' : 'Sin datos' }}
                    </h3>
                    <p class="text-[11px] text-gray-500 mt-1.5">
                        Con alertas: <strong :class="(zenfi.con_alertas || 0) > 0 ? 'text-red-600' : 'text-emerald-700'">{{ zenfi.con_alertas || 0 }}</strong>
                        | Score &lt;650: <strong class="text-amber-700">{{ zenfi.score_bajo || 0 }}</strong>
                    </p>
                </Link>

                <!-- KPI 4: Operación Hoy (Checador + Terminales MP) -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Operación Hoy</span>
                        <Link :href="route('asistencias.index')" class="text-[10px] font-bold text-[#465FFF] hover:underline">
                            Ver checador
                        </Link>
                    </div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <h3 class="text-2xl font-extrabold text-gray-900">
                            {{ checador.presentes_hoy || 0 }} / {{ checador.empleados_activos || 0 }}
                        </h3>
                        <span class="text-xs font-medium text-gray-500">en asistencia</span>
                    </div>
                    <p class="text-[11px] text-gray-500 mt-1.5">
                        Retardos hoy: <strong :class="(checador.retardos_hoy || 0) > 0 ? 'text-red-600' : 'text-emerald-700'">{{ checador.retardos_hoy || 0 }}</strong>
                        |
                        <Link :href="route('concentrados.terminales')" class="hover:underline">
                            MP por verificar: <strong :class="(terminals.pendientes_verificacion || 0) > 0 ? 'text-amber-700' : 'text-emerald-700'">{{ terminals.pendientes_verificacion || 0 }}</strong>
                        </Link>
                    </p>
                </div>
            </div>

            <!-- RESUMEN DE AFILIADO CON IA (GROQ) POR CLAVE -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-gray-800 flex items-center gap-2">
                            <svg class="size-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            Resumen de Afiliado con IA (Groq)
                        </h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Ingresa la clave del afiliado para ver al instante qué bancos sin cuenta y qué documentos del expediente le faltan.
                        </p>
                    </div>

                    <form @submit.prevent="requestAffiliateSummary()" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full md:w-auto">
                        <input
                            v-model="aiClave"
                            list="dashboard-affiliates-claves"
                            type="text"
                            placeholder="Clave (ej. 0002)"
                            class="h-10 w-full sm:w-56 rounded-lg border border-gray-300 bg-white px-3.5 text-sm font-mono text-gray-800 placeholder:font-sans placeholder:text-gray-400 focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/15"
                        />
                        <datalist id="dashboard-affiliates-claves">
                            <option
                                v-for="c in clients_list"
                                :key="'dl-' + c.id"
                                :value="c.clave ? `${c.clave} - ${c.razon_social}` : c.razon_social"
                            />
                        </datalist>
                        <button
                            type="submit"
                            :disabled="aiLoading"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#465FFF] px-4 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-60 transition-colors shrink-0"
                        >
                            <svg v-if="aiLoading" class="size-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span>{{ aiLoading ? 'Consultando Groq...' : 'Generar Resumen' }}</span>
                        </button>
                    </form>
                </div>

                <div v-if="aiError" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                    {{ aiError }}
                </div>

                <div v-if="aiReport" class="space-y-4 pt-4 border-t border-gray-100">
                    <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4 space-y-3.5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 font-mono text-xs font-bold">
                                        {{ aiReport.client.clave || 'Sin clave' }}
                                    </span>
                                    <h3 class="text-sm sm:text-base font-bold text-gray-900 truncate">
                                        {{ aiReport.client.razon_social }}
                                    </h3>
                                    <span
                                        v-if="aiReport.ai_structured?.estado"
                                        class="px-2.5 py-0.5 rounded-full border text-[11px] font-semibold"
                                        :class="aiStatusBadgeClass"
                                    >
                                        {{ aiReport.ai_structured.estado }}
                                    </span>
                                </div>
                                <p v-if="aiReport.client.rfc" class="text-[11px] font-mono text-gray-500 mt-1">
                                    RFC: {{ aiReport.client.rfc }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    @click="copyAiSummary"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors"
                                >
                                    <span>{{ aiCopied ? 'Copiado' : 'Copiar Resumen' }}</span>
                                </button>
                                <Link
                                    :href="route('clients.show', aiReport.client.id)"
                                    class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#ECF3FF] text-xs font-semibold text-[#465FFF] hover:bg-[#d8e6ff]"
                                >
                                    Ver Expediente
                                </Link>
                                <Link
                                    :href="route('clients.edit', aiReport.client.id)"
                                    class="inline-flex items-center px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                >
                                    Editar
                                </Link>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div class="rounded-lg bg-white border border-gray-200/80 p-3 space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-gray-600">Cobertura Bancaria</span>
                                    <span class="font-bold text-gray-900">
                                        {{ aiReport.bancos_tiene.length }} / {{ aiReport.total_bancos_activos || (aiReport.bancos_tiene.length + aiReport.bancos_faltantes.length) }}
                                        <span class="text-gray-400 font-normal">({{ bankCoveragePct }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all"
                                        :class="bankCoveragePct >= 70 ? 'bg-emerald-500' : 'bg-[#465FFF]'"
                                        :style="{ width: bankCoveragePct + '%' }"
                                    ></div>
                                </div>
                                <p class="text-[11px] text-gray-500">
                                    Principales faltantes:
                                    <strong :class="(aiReport.bancos_principales_faltantes?.length || 0) > 0 ? 'text-red-600' : 'text-emerald-700'">
                                        {{ aiReport.bancos_principales_faltantes?.length || 0 }}
                                    </strong>
                                    | Otros faltantes:
                                    <strong class="text-gray-700">{{ otherMissingBanks.length }}</strong>
                                </p>
                            </div>

                            <div class="rounded-lg bg-white border border-gray-200/80 p-3 space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-gray-600">Expediente Digital</span>
                                    <span class="font-bold text-gray-900">
                                        {{ aiReport.documentos_tiene.length }} / 9
                                        <span class="text-gray-400 font-normal">({{ docsCoveragePct }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all"
                                        :class="aiReport.documentos_faltantes.length === 0 ? 'bg-emerald-500' : (aiReport.documentos_tiene.length > 0 ? 'bg-amber-500' : 'bg-red-500')"
                                        :style="{ width: docsCoveragePct + '%' }"
                                    ></div>
                                </div>
                                <p class="text-[11px] text-gray-500">
                                    Período: <strong class="font-mono text-gray-700">{{ aiReport.periodo_expediente || 'Sin documentos' }}</strong>
                                    | Pendientes: <strong :class="aiReport.documentos_faltantes.length > 0 ? 'text-amber-700' : 'text-emerald-700'">{{ aiReport.documentos_faltantes.length }}</strong>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="aiReport.ai_structured"
                        class="rounded-xl border border-[#465FFF]/20 bg-gradient-to-br from-[#F8FAFF] to-white p-4 sm:p-5 space-y-4"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#465FFF]">
                                Diagnóstico Ejecutivo IA
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-white border border-[#465FFF]/20 text-[10px] font-semibold text-gray-500">
                                Groq
                            </span>
                        </div>

                        <p class="border-l-4 border-[#465FFF] pl-3.5 text-xs sm:text-sm font-medium text-gray-800 leading-relaxed">
                            {{ aiReport.ai_structured.resumen_ejecutivo }}
                        </p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div v-if="aiReport.ai_structured.analisis_bancos" class="rounded-lg border border-gray-200/80 bg-white p-3.5 space-y-1">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 block">
                                    Diagnóstico Bancario
                                </span>
                                <p class="text-xs text-gray-700 leading-relaxed">
                                    {{ aiReport.ai_structured.analisis_bancos }}
                                </p>
                            </div>
                            <div v-if="aiReport.ai_structured.analisis_expediente" class="rounded-lg border border-gray-200/80 bg-white p-3.5 space-y-1">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 block">
                                    Diagnóstico de Expediente
                                </span>
                                <p class="text-xs text-gray-700 leading-relaxed">
                                    {{ aiReport.ai_structured.analisis_expediente }}
                                </p>
                            </div>
                        </div>

                        <div v-if="aiReport.ai_structured.proximos_pasos?.length" class="pt-1 space-y-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 block">
                                Plan de Acción Recomendado
                            </span>
                            <ol class="space-y-1.5">
                                <li
                                    v-for="(paso, idx) in aiReport.ai_structured.proximos_pasos"
                                    :key="'paso-' + idx"
                                    class="flex items-start gap-2.5 text-xs text-gray-800"
                                >
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#465FFF] text-[10px] font-bold text-white">
                                        {{ idx + 1 }}
                                    </span>
                                    <span class="leading-relaxed">{{ paso }}</span>
                                </li>
                            </ol>
                        </div>
                    </div>
                    <div v-else-if="aiReport.ai_summary" class="rounded-xl border border-[#465FFF]/25 bg-[#ECF3FF]/45 p-4 space-y-1.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#465FFF] block">
                            Diagnóstico IA (Groq)
                        </span>
                        <div class="text-xs sm:text-sm text-gray-800 leading-relaxed whitespace-pre-line">
                            {{ aiReport.ai_summary }}
                        </div>
                    </div>
                    <div v-else-if="aiReport.ai_error" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                        {{ aiReport.ai_error }}
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="rounded-xl border border-gray-200 p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-700">
                                    Bancos sin cuenta ({{ aiReport.bancos_faltantes.length }})
                                </h3>
                                <span v-if="aiReport.bancos_faltantes.length === 0" class="text-[11px] font-semibold text-emerald-700">
                                    Completo
                                </span>
                            </div>

                            <template v-if="aiReport.bancos_faltantes.length > 0">
                                <div class="space-y-1.5">
                                    <span class="text-[11px] font-semibold text-gray-500 block">
                                        Bancos principales faltantes ({{ aiReport.bancos_principales_faltantes?.length || 0 }})
                                    </span>
                                    <div v-if="aiReport.bancos_principales_faltantes?.length" class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="b in aiReport.bancos_principales_faltantes"
                                            :key="'bpf-' + b.banco"
                                            class="inline-flex items-center px-2.5 py-1 rounded-lg bg-red-50 border border-red-200 text-[11px] font-bold text-red-700"
                                        >
                                            {{ b.code ? b.code + ' ' : '' }}{{ b.banco }}
                                        </span>
                                    </div>
                                    <div v-else class="rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-1.5 text-[11px] font-semibold text-emerald-700">
                                        Todos los bancos principales están cubiertos.
                                    </div>
                                </div>

                                <div v-if="otherMissingBanks.length > 0" class="space-y-1.5 pt-2 border-t border-gray-100">
                                    <span class="text-[11px] font-semibold text-gray-500 block">
                                        Otros bancos y fintech sin cuenta ({{ otherMissingBanks.length }})
                                    </span>
                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="b in otherMissingBanks"
                                            :key="'bof-' + b.banco"
                                            class="inline-flex items-center px-2 py-0.5 rounded-md bg-gray-100 border border-gray-200 text-[11px] font-medium text-gray-700"
                                        >
                                            {{ b.code ? b.code + ' ' : '' }}{{ b.banco }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                            <p v-else class="text-xs text-emerald-700 font-medium">
                                Este afiliado ya tiene cuenta en todos los bancos activos de la cartera.
                            </p>

                            <details v-if="aiReport.bancos_tiene.length > 0" class="pt-2 border-t border-gray-100">
                                <summary class="cursor-pointer text-[11px] font-semibold text-[#465FFF] select-none">
                                    Ver bancos que ya tiene ({{ aiReport.bancos_tiene.length }})
                                </summary>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <span
                                        v-for="b in aiReport.bancos_tiene"
                                        :key="'bt-' + b.banco"
                                        class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-[11px] font-medium text-emerald-800"
                                        :title="b.productos.join(', ')"
                                    >
                                        {{ b.code ? b.code + ' ' : '' }}{{ b.banco }}
                                    </span>
                                </div>
                            </details>
                        </div>

                        <div class="rounded-xl border border-gray-200 p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-700">
                                    Documentos faltantes ({{ aiReport.documentos_faltantes.length }} / 9)
                                </h3>
                                <span class="text-[11px] text-gray-400 font-mono">
                                    {{ aiReport.periodo_expediente || 'Sin período' }}
                                </span>
                            </div>

                            <div v-if="aiReport.documentos_faltantes.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                <div
                                    v-for="doc in aiReport.documentos_faltantes"
                                    :key="'df-' + doc"
                                    class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-amber-50/80 border border-amber-200/80 text-[11px] font-semibold text-amber-900"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                    <span class="truncate">{{ doc }}</span>
                                </div>
                            </div>
                            <div v-else class="rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-700">
                                Expediente completo (9 / 9 documentos cargados).
                            </div>

                            <details v-if="aiReport.documentos_tiene.length > 0" class="pt-2 border-t border-gray-100">
                                <summary class="cursor-pointer text-[11px] font-semibold text-[#465FFF] select-none">
                                    Ver documentos cargados ({{ aiReport.documentos_tiene.length }})
                                </summary>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <span
                                        v-for="doc in aiReport.documentos_tiene"
                                        :key="'dt-' + doc"
                                        class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-[11px] font-medium text-emerald-800"
                                    >
                                        {{ doc }}
                                    </span>
                                </div>
                            </details>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CENTRO OPERATIVO DIARIO: 2 COLUMNAS FUNCIONALES -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
                <!-- COLUMNA IZQUIERDA (7 cols): PRÓXIMOS PAGOS Y CORTES DE TDC / CRÉDITOS -->
                <div class="xl:col-span-7 rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden flex flex-col">
                    <div class="px-5 py-3.5 border-b border-gray-100 bg-gray-50/60 flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-gray-800">
                                Próximos Pagos y Cortes (7 días)
                            </h2>
                            <p class="text-[11px] text-gray-500">
                                Alertas de tarjetas de crédito y préstamos próximos a vencer o cortar
                            </p>
                        </div>
                        <Link
                            :href="route('concentrados.cortes-pagos')"
                            class="text-xs font-semibold text-[#465FFF] hover:underline shrink-0"
                        >
                            Ver todos
                        </Link>
                    </div>

                    <div v-if="upcoming_payments.length === 0" class="p-8 text-center text-xs text-gray-400">
                        Sin fechas de pago o corte registradas en los próximos 7 días.
                    </div>

                    <div v-else class="divide-y divide-gray-100 max-h-[420px] overflow-y-auto">
                        <div
                            v-for="(p, idx) in upcoming_payments"
                            :key="idx"
                            class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-gray-50/70 transition-colors"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="px-2 py-0.5 rounded-md border text-[10px] font-bold"
                                        :class="daysBadgeClass(p.dias_restantes, p.evento)"
                                    >
                                        {{ p.evento }} {{ daysBadgeLabel(p.dias_restantes) }} (día {{ p.dia }})
                                    </span>
                                    <span class="font-mono text-xs font-bold text-[#465FFF]">{{ p.clave }}</span>
                                    <Link
                                        :href="route('clients.show', p.client_id)"
                                        class="text-xs font-bold text-gray-800 hover:text-[#465FFF] truncate"
                                    >
                                        {{ p.razon_social }}
                                    </Link>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-0.5 truncate">
                                    {{ p.banco }} — {{ p.producto }}
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <span v-if="p.adeudo > 0" class="block text-xs font-extrabold text-red-600 font-mono">
                                    {{ formatMoney(p.adeudo) }}
                                </span>
                                <span v-else class="block text-[11px] font-semibold text-gray-400">
                                    Sin adeudo
                                </span>
                                <span v-if="p.pago_minimo > 0" class="block text-[10px] text-gray-400">
                                    Mín: {{ formatMoney(p.pago_minimo) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COLUMNA DERECHA (5 cols): ASISTENCIAS HOY / AGENDA / NOTA RÁPIDA -->
                <div class="xl:col-span-5 rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden flex flex-col">
                    <div class="p-3 border-b border-gray-100 bg-gray-50/60">
                        <div class="grid grid-cols-3 rounded-xl bg-gray-200/80 p-1 gap-1">
                            <button
                                type="button"
                                @click="activeDailyTab = 'asistencias'"
                                class="py-1.5 px-2 text-xs font-bold rounded-lg transition-all"
                                :class="activeDailyTab === 'asistencias' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                            >
                                Asistencias ({{ today_attendance.length }})
                            </button>
                            <button
                                type="button"
                                @click="activeDailyTab = 'agenda'"
                                class="py-1.5 px-2 text-xs font-bold rounded-lg transition-all"
                                :class="activeDailyTab === 'agenda' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                            >
                                Agenda ({{ today_appointments.length }})
                            </button>
                            <button
                                type="button"
                                @click="activeDailyTab = 'notarapida'"
                                class="py-1.5 px-2 text-xs font-bold rounded-lg transition-all"
                                :class="activeDailyTab === 'notarapida' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                            >
                                Nota Rápida
                            </button>
                        </div>
                    </div>

                    <!-- TAB 1: ASISTENCIAS HOY (RELOJ CHECADOR) -->
                    <div v-if="activeDailyTab === 'asistencias'" class="flex-1 flex flex-col">
                        <div v-if="today_attendance.length === 0" class="p-8 text-center space-y-2.5">
                            <p class="text-xs font-semibold text-gray-600">
                                Aún no hay registros en el reloj checador hoy.
                            </p>
                            <Link
                                :href="route('asistencias.index')"
                                class="inline-flex px-3.5 py-1.5 rounded-lg bg-[#ECF3FF] text-xs font-semibold text-[#465FFF] hover:bg-[#d8e6ff]"
                            >
                                Ir al Reloj Checador
                            </Link>
                        </div>
                        <div v-else class="divide-y divide-gray-100 max-h-[380px] overflow-y-auto">
                            <div
                                v-for="att in today_attendance"
                                :key="att.employee_id"
                                class="px-4 py-3 flex items-center justify-between gap-3"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <img
                                        v-if="att.foto_path"
                                        :src="'/storage/' + att.foto_path"
                                        :alt="att.nombre"
                                        class="h-10 w-10 rounded-lg object-cover border border-gray-200 shrink-0"
                                    />
                                    <div v-else class="h-10 w-10 rounded-lg bg-gray-100 flex items-center justify-center text-xs font-bold text-[#465FFF] shrink-0">
                                        {{ att.nombre.charAt(0) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-gray-900 truncate">{{ att.nombre }}</p>
                                        <p class="text-[11px] text-gray-500">
                                            {{ att.ultimo_tipo }}: <strong class="font-mono text-gray-800">{{ att.ultima_hora }}</strong>
                                        </p>
                                    </div>
                                </div>
                                <span
                                    v-if="att.es_retardo"
                                    class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 text-[10px] font-bold shrink-0"
                                >
                                    Retardo +{{ att.minutos_retardo }}m
                                </span>
                                <span
                                    v-else
                                    class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold shrink-0"
                                >
                                    Puntual
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: AGENDA HOY -->
                    <div v-else-if="activeDailyTab === 'agenda'" class="flex-1">
                        <div v-if="today_appointments.length === 0" class="p-8 text-center space-y-2.5">
                            <p class="text-xs font-semibold text-gray-600">
                                No hay citas programadas para hoy.
                            </p>
                            <Link
                                :href="route('agenda.index')"
                                class="inline-flex px-3.5 py-1.5 rounded-lg bg-[#ECF3FF] text-xs font-semibold text-[#465FFF] hover:bg-[#d8e6ff]"
                            >
                                Programar Cita
                            </Link>
                        </div>
                        <div v-else class="divide-y divide-gray-100 max-h-[380px] overflow-y-auto">
                            <div
                                v-for="app in today_appointments"
                                :key="app.id"
                                class="px-4 py-3 flex items-center justify-between gap-3"
                            >
                                <div class="min-w-0">
                                    <span class="text-[11px] font-mono font-bold text-[#465FFF]">
                                        {{ formatTime(app.start_time) }}
                                    </span>
                                    <h4 class="text-xs font-bold text-gray-900 truncate">{{ app.title }}</h4>
                                    <p v-if="app.client" class="text-[11px] text-gray-500 truncate">
                                        {{ app.client.razon_social }} — {{ getClientAddress(app.client) }}
                                    </p>
                                </div>
                                <a
                                    v-if="app.client && getClientAddress(app.client)"
                                    :href="getMapsUrl(app.client)"
                                    target="_blank"
                                    class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-semibold shrink-0 hover:bg-emerald-100"
                                >
                                    Mapa
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: NOTA RÁPIDA A BITÁCORA -->
                    <div v-else class="p-4 space-y-3">
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-gray-700">Afiliado</label>
                            <AppSearchableSelect
                                v-model="quickNoteClientId"
                                :options="clients_list"
                                label-key="razon_social"
                                value-key="id"
                                placeholder="Seleccionar afiliado..."
                            />
                        </div>
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-gray-700">Nota para bitácora</label>
                            <textarea
                                v-model="quickNoteForm.content"
                                rows="4"
                                placeholder="Escribe el seguimiento o acuerdo con el afiliado..."
                                class="w-full rounded-xl border border-gray-300 text-xs text-gray-800 focus:border-[#465FFF] focus:ring-[#465FFF]"
                            ></textarea>
                        </div>
                        <button
                            type="button"
                            @click="submitQuickNote"
                            :disabled="quickNoteForm.processing || !quickNoteForm.content.trim()"
                            class="w-full py-2.5 rounded-xl bg-[#465FFF] text-white text-xs font-bold hover:bg-[#3641F5] disabled:opacity-50"
                        >
                            {{ quickNoteForm.processing ? 'Guardando...' : 'Guardar en Bitácora' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
