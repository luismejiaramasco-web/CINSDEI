<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import AppButton from '@/Components/AppButton.vue';
import AppSearchableSelect from '@/Components/AppSearchableSelect.vue';

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    financial: { type: Object, default: () => ({}) },
    terminals: { type: Object, default: () => ({}) },
    checador: { type: Object, default: () => ({}) },
    upcoming_payments: { type: Array, default: () => [] },
    today_attendance: { type: Array, default: () => [] },
    today_appointments: { type: Array, default: () => [] },
    clients_list: { type: Array, default: () => [] },
});

const page = usePage();
const can = (perm) => (page.props.auth?.permissions || []).includes(perm);

const greeting = ref('Bienvenido');
const todayLabel = ref('');
const activeDailyTab = ref('asistencias'); // 'asistencias' | 'agenda' | 'notarapida'
const paymentFilter = ref('todos'); // 'todos' | 'Pago' | 'Corte'
const lightboxPhoto = ref(null);

const handleGlobalKeydown = (e) => {
    if (e.key === 'Escape' && lightboxPhoto.value) {
        lightboxPhoto.value = null;
    }
};

// Diagnóstico IA (Groq) por clave de afiliado
const aiClave = ref('');
const aiLoading = ref(false);
const aiError = ref('');
const aiReport = ref(null);
const aiCopied = ref(false);

const firstName = computed(() => {
    const full = String(page.props.auth?.user?.name || '').trim();
    return full.split(/\s+/)[0] || full;
});

// Métricas derivadas
const totalClients = computed(() => Number(props.stats?.total_clients || 0));
const clientsWithoutBanks = computed(() => Number(props.stats?.clients_without_banks || 0));
const clientsWithBanks = computed(() => Math.max(0, totalClients.value - clientsWithoutBanks.value));
const expedientePct = computed(() => (totalClients.value ? Math.min(100, Math.round((Number(props.stats?.expedientes_completos_mes || 0) / totalClients.value) * 100)) : 0));
const clientsWithBanksPct = computed(() => (totalClients.value ? Math.min(100, Math.round((clientsWithBanks.value / totalClients.value) * 100)) : 0));

const terminalsTotal = computed(() => Number(props.terminals?.total || 0));
const terminalsPending = computed(() => Number(props.terminals?.pendientes_verificacion || 0));
const terminalsVerified = computed(() => Math.max(0, terminalsTotal.value - terminalsPending.value));
const terminalsVerifiedPct = computed(() => (terminalsTotal.value ? Math.min(100, Math.round((terminalsVerified.value / terminalsTotal.value) * 100)) : 100));

const attendancePct = computed(() => {
    const total = Number(props.checador?.empleados_activos || 0);
    if (!total) return 0;
    return Math.min(100, Math.round((Number(props.checador?.presentes_hoy || 0) / total) * 100));
});

// Composición visual de cartera
const financialSegments = computed(() => {
    const debito = Math.max(0, Number(props.financial?.debitos_cuentas || 0));
    const dispCred = Math.max(0, Number(props.financial?.disponible_creditos || 0));
    const adeudo = Math.max(0, Number(props.financial?.adeudo_total || 0));
    const sum = debito + dispCred + adeudo;
    if (sum <= 0) return { debitoPct: 0, dispCredPct: 0, adeudoPct: 0 };
    const debitoPct = Math.round((debito / sum) * 100);
    const dispCredPct = Math.round((dispCred / sum) * 100);
    const adeudoPct = Math.max(0, 100 - debitoPct - dispCredPct);
    return { debitoPct, dispCredPct, adeudoPct };
});

// Pagos y cortes filtrados
const filteredPayments = computed(() => {
    const list = props.upcoming_payments || [];
    if (paymentFilter.value === 'todos') return list;
    return list.filter((p) => p.evento === paymentFilter.value);
});

const upcomingSummary = computed(() => {
    const list = props.upcoming_payments || [];
    let pagosCount = 0;
    let cortesCount = 0;
    let pagosAmount = 0;
    for (const p of list) {
        if (p.evento === 'Pago') {
            pagosCount += 1;
            pagosAmount += Number(p.adeudo || 0);
        } else {
            cortesCount += 1;
        }
    }
    return { pagosCount, cortesCount, pagosAmount };
});

// IA (Groq) computeds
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
        return 'bg-rose-50 text-rose-700 border-rose-200';
    }
    return 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/25';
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
    const now = new Date();
    const hour = now.getHours();
    if (hour < 12) greeting.value = 'Buenos días';
    else if (hour < 19) greeting.value = 'Buenas tardes';
    else greeting.value = 'Buenas noches';

    todayLabel.value = now.toLocaleDateString('es-MX', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    if ((props.today_attendance?.length || 0) === 0 && (props.today_appointments?.length || 0) > 0) {
        activeDailyTab.value = 'agenda';
    }
    window.addEventListener('keydown', handleGlobalKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleGlobalKeydown);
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
    return `En ${d}d`;
};

const daysBadgeClass = (d, evento) => {
    if (d === 0) return 'bg-rose-50 text-rose-700 border-rose-200';
    if (d <= 2 && evento === 'Pago') return 'bg-amber-50 text-amber-800 border-amber-200';
    if (evento === 'Corte') return 'bg-amber-50/70 text-amber-800 border-amber-200/80';
    return 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/25';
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
</script>

<template>
    <Head title="Panel de Control - CINSDEI" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- ENCABEZADO EJECUTIVO (1 ACCIÓN PRIMARIA CLARA) -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 print:hidden">
                <div>
                    <p v-if="todayLabel" class="text-xs font-semibold uppercase tracking-widest text-gray-500">
                        {{ todayLabel }}
                    </p>
                    <h1 class="text-2xl leading-8 font-semibold text-gray-900 tracking-tight mt-1">
                        {{ greeting }}, {{ firstName }}
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        v-if="can('facturacion.access')"
                        :href="$page.props.facturacion_url || 'https://facturacion.cinsdei.com'"
                        class="inline-flex h-10 items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 text-xs font-semibold text-gray-700 hover:border-gray-300 hover:text-gray-900 transition-colors"
                    >
                        <svg class="size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Facturación
                    </a>
                    <AppButton v-if="can('agenda.view')" :href="route('agenda.index')" variant="secondary" class="h-10 text-xs rounded-xl">
                        Agenda
                    </AppButton>
                    <AppButton v-if="can('clients.create')" :href="route('clients.create')" variant="primary" class="h-10 text-xs rounded-xl">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Nuevo Afiliado
                    </AppButton>
                </div>
            </div>

            <!-- BLOQUE EJECUTIVO UNIFICADO (SIN DUPLICIDAD: FINANZAS + CUMPLIMIENTO) -->
            <div class="dashboard-hero dashboard-rise relative rounded-2xl border border-gray-200/80 bg-white/95 backdrop-blur-sm shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="grid grid-cols-1 xl:grid-cols-12 divide-y xl:divide-y-0 xl:divide-x divide-gray-100">
                    <!-- IZQUIERDA (7 cols): POSICIÓN FINANCIERA CON CIFRA PROTAGONISTA -->
                    <div class="xl:col-span-7 p-6 flex flex-col justify-between gap-6">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Posición Financiera de Cartera</span>
                                <div class="mt-2 flex flex-wrap items-baseline gap-4">
                                    <h2
                                        class="text-[32px] leading-10 font-bold tracking-tight tabular-nums"
                                        :class="(financial.neto || 0) >= 0 ? 'text-gray-900' : 'text-rose-600'"
                                    >
                                        {{ formatMoney(financial.neto) }}
                                    </h2>
                                    <span class="text-xs font-medium text-gray-500">Saldo neto consolidado</span>
                                </div>
                            </div>
                            <Link :href="route('concentrados.saldos')" class="text-xs font-semibold text-[#465FFF] hover:underline shrink-0">
                                Ver saldos &rarr;
                            </Link>
                        </div>

                        <!-- 3 indicadores financieros sin cajas redundantes -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 border-y border-gray-100 -mx-6 px-2">
                            <Link :href="route('concentrados.saldos')" class="p-4 hover:bg-gray-50/70 transition-colors block">
                                <span class="text-xs font-medium text-gray-500 block">Liquidez Disponible</span>
                                <span class="mt-1 text-xl leading-7 font-semibold text-gray-900 tabular-nums block">
                                    {{ formatMoney(financial.disponible_total) }}
                                </span>
                                <span class="text-xs text-gray-500 mt-1 block">
                                    Débito {{ formatMoney(financial.debitos_cuentas) }}
                                </span>
                            </Link>

                            <Link :href="route('concentrados.cortes-pagos')" class="p-4 hover:bg-gray-50/70 transition-colors block">
                                <span class="text-xs font-medium text-gray-500 block">Adeudo Vigente</span>
                                <span class="mt-1 text-xl leading-7 font-semibold text-rose-600 tabular-nums block">
                                    {{ formatMoney(financial.adeudo_total) }}
                                </span>
                                <span class="text-xs text-gray-500 mt-1 block">
                                    Disp. TDC {{ formatMoney(financial.disponible_creditos) }}
                                </span>
                            </Link>

                            <Link :href="route('concentrados.cortes-pagos')" class="p-4 hover:bg-gray-50/70 transition-colors block">
                                <span class="text-xs font-medium text-gray-500 block">Por Vencer (7d)</span>
                                <span class="mt-1 text-xl leading-7 font-semibold text-gray-900 tabular-nums block">
                                    {{ formatMoney(upcomingSummary.pagosAmount) }}
                                </span>
                                <span class="text-xs text-gray-500 mt-1 block">
                                    {{ upcomingSummary.pagosCount }} pagos · {{ upcomingSummary.cortesCount }} cortes
                                </span>
                            </Link>
                        </div>

                        <!-- Barra proporcional limpia -->
                        <div class="space-y-2">
                            <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden flex">
                                <div
                                    v-if="financialSegments.debitoPct > 0"
                                    class="h-full bg-emerald-500 transition-all duration-500"
                                    :style="{ width: financialSegments.debitoPct + '%' }"
                                    title="Débito en cuentas"
                                ></div>
                                <div
                                    v-if="financialSegments.dispCredPct > 0"
                                    class="h-full bg-[#465FFF] transition-all duration-500"
                                    :style="{ width: financialSegments.dispCredPct + '%' }"
                                    title="Disponible en créditos"
                                ></div>
                                <div
                                    v-if="financialSegments.adeudoPct > 0"
                                    class="h-full bg-rose-500 transition-all duration-500"
                                    :style="{ width: financialSegments.adeudoPct + '%' }"
                                    title="Adeudo vigente"
                                ></div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600">
                                <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-emerald-500"></span> Débito {{ financialSegments.debitoPct }}%</span>
                                <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-[#465FFF]"></span> Disp. TDC {{ financialSegments.dispCredPct }}%</span>
                                <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-rose-500"></span> Adeudo {{ financialSegments.adeudoPct }}%</span>
                            </div>
                        </div>
                    </div>

                    <!-- DERECHA (5 cols): CUMPLIMIENTO Y CONTROL OPERATIVO -->
                    <div class="xl:col-span-5 p-6 flex flex-col justify-between gap-6">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Cumplimiento Operativo</span>
                                <p class="text-sm font-semibold text-gray-900 mt-1">{{ totalClients }} afiliados activos</p>
                            </div>
                            <span class="rounded-lg bg-gray-100 px-2 py-1 text-xs font-mono font-semibold text-gray-600">
                                {{ stats.periodo_actual || 'Mes' }}
                            </span>
                        </div>

                        <div class="space-y-4">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between text-xs">
                                    <Link :href="route('clients.index')" class="font-medium text-gray-700 hover:text-[#465FFF]">
                                        Expedientes completos (9/9)
                                    </Link>
                                    <span class="font-semibold text-gray-900 tabular-nums">
                                        {{ stats.expedientes_completos_mes || 0 }} / {{ totalClients }}
                                        <span class="text-gray-500 font-normal">({{ expedientePct }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-[#465FFF] transition-all duration-500" :style="{ width: expedientePct + '%' }"></div>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between text-xs">
                                    <Link :href="route('concentrados.bancos')" class="font-medium text-gray-700 hover:text-[#465FFF]">
                                        Afiliados con cuentas bancarias
                                    </Link>
                                    <span class="font-semibold text-gray-900 tabular-nums">
                                        {{ clientsWithBanks }} / {{ totalClients }}
                                        <span class="text-gray-500 font-normal">({{ clientsWithBanksPct }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-emerald-500 transition-all duration-500" :style="{ width: clientsWithBanksPct + '%' }"></div>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between text-xs">
                                    <Link :href="route('concentrados.terminales')" class="font-medium text-gray-700 hover:text-[#465FFF]">
                                        Terminales MP verificadas
                                    </Link>
                                    <span class="font-semibold text-gray-900 tabular-nums">
                                        {{ terminalsVerified }} / {{ terminalsTotal }}
                                        <span class="text-gray-500 font-normal">({{ terminalsVerifiedPct }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all duration-500"
                                        :class="terminalsVerifiedPct === 100 ? 'bg-emerald-500' : 'bg-amber-500'"
                                        :style="{ width: terminalsVerifiedPct + '%' }"
                                    ></div>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between text-xs">
                                    <Link :href="route('asistencias.index')" class="font-medium text-gray-700 hover:text-[#465FFF]">
                                        Asistencia del equipo hoy
                                    </Link>
                                    <span class="font-semibold text-gray-900 tabular-nums">
                                        {{ checador.presentes_hoy || 0 }} / {{ checador.empleados_activos || 0 }}
                                        <span class="text-gray-500 font-normal">({{ attendancePct }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-gray-800 transition-all duration-500" :style="{ width: attendancePct + '%' }"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Indicadores accionables en línea -->
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-4 border-t border-gray-100 text-xs text-gray-500">
                            <Link :href="route('clients.index')" class="hover:text-[#465FFF]">
                                Sin cuentas: <strong :class="clientsWithoutBanks > 0 ? 'text-amber-700' : 'text-emerald-700'">{{ clientsWithoutBanks }}</strong>
                            </Link>
                            <Link :href="route('concentrados.terminales')" class="hover:text-[#465FFF]">
                                MP pend.: <strong :class="terminalsPending > 0 ? 'text-amber-700' : 'text-emerald-700'">{{ terminalsPending }}</strong>
                            </Link>
                            <Link :href="route('asistencias.index')" class="hover:text-[#465FFF]">
                                Retardos: <strong :class="(checador.retardos_hoy || 0) > 0 ? 'text-rose-600' : 'text-emerald-700'">{{ checador.retardos_hoy || 0 }}</strong>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FILA 3: TABLA DE PRÓXIMOS PAGOS/CORTES + OPERACIÓN DIARIA -->
            <div class="dashboard-rise dashboard-rise-delay-1 grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                <!-- TABLA TAILADMIN: PRÓXIMOS PAGOS Y CORTES (7 cols) -->
                <div class="xl:col-span-7 rounded-2xl border border-gray-200/80 bg-white shadow-theme-sm overflow-hidden">
                    <div class="px-6 py-4 bg-white/85 backdrop-blur-md border-b border-gray-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h2 class="text-base leading-6 font-semibold text-gray-900">Próximos Pagos y Cortes</h2>
                            <p class="text-xs text-gray-500 mt-1">Vencimientos programados en los próximos 7 días</p>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="inline-flex rounded-lg bg-gray-100 p-1 text-xs font-semibold">
                                <button
                                    v-for="tab in [
                                        { key: 'todos', label: 'Todos' },
                                        { key: 'Pago', label: 'Pagos' },
                                        { key: 'Corte', label: 'Cortes' },
                                    ]"
                                    :key="tab.key"
                                    type="button"
                                    @click="paymentFilter = tab.key"
                                    class="rounded-md px-2 py-1 transition-all"
                                    :class="paymentFilter === tab.key ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-500 hover:text-gray-700'"
                                >
                                    {{ tab.label }}
                                </button>
                            </div>
                            <Link
                                :href="route('concentrados.cortes-pagos')"
                                class="text-xs font-semibold text-[#465FFF] hover:underline shrink-0"
                            >
                                Ver todos
                            </Link>
                        </div>
                    </div>

                    <div v-if="filteredPayments.length === 0" class="px-6 py-12 text-center">
                        <p class="text-sm font-medium text-gray-600">Sin vencimientos en esta categoría</p>
                        <p class="text-xs text-gray-500 mt-1">No hay fechas de corte o pago pendientes en los próximos días.</p>
                    </div>

                    <div v-else class="overflow-x-auto max-h-[430px] overflow-y-auto">
                        <table class="w-full text-left border-collapse text-sm leading-5 tabular-nums">
                            <thead class="sticky top-0 z-10 bg-gray-50/90 backdrop-blur-md">
                                <tr>
                                    <th class="px-6 py-4 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Afiliado</th>
                                    <th class="px-4 py-4 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Banco</th>
                                    <th class="px-4 py-4 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Evento</th>
                                    <th class="px-6 py-4 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500 text-right">Importe</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr
                                    v-for="(p, idx) in filteredPayments"
                                    :key="idx"
                                    class="hover:bg-gray-50/80 transition-colors"
                                >
                                    <td class="px-6 py-4">
                                        <Link :href="route('clients.show', p.client_id)" class="group block min-w-0">
                                            <span class="text-sm font-semibold text-gray-900 group-hover:text-[#465FFF] block truncate max-w-[220px]">
                                                {{ p.razon_social }}
                                            </span>
                                            <span v-if="p.clave" class="text-xs leading-4 font-mono font-semibold text-gray-500">
                                                {{ p.clave }}
                                            </span>
                                        </Link>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="text-xs font-semibold text-gray-800 block">{{ p.banco }}</span>
                                        <span class="text-xs leading-4 text-gray-500 block truncate max-w-[150px]">{{ p.producto }}</span>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center gap-1 rounded-full border px-2 py-1 text-xs leading-4 font-semibold"
                                            :class="daysBadgeClass(p.dias_restantes, p.evento)"
                                        >
                                            {{ p.evento }} · {{ daysBadgeLabel(p.dias_restantes) }}
                                        </span>
                                        <span class="block text-xs leading-4 text-gray-500 mt-1 pl-1">Día {{ p.dia }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <span v-if="p.adeudo > 0" class="block text-sm font-semibold text-rose-600 font-mono tabular-nums">
                                            {{ formatMoney(p.adeudo) }}
                                        </span>
                                        <span v-else class="block text-xs text-gray-500">Sin adeudo</span>
                                        <span v-if="p.pago_minimo > 0" class="block text-xs leading-4 text-gray-500 font-mono">
                                            Mín: {{ formatMoney(p.pago_minimo) }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- OPERACIÓN DEL DÍA (5 cols): ASISTENCIAS / AGENDA / NOTA RÁPIDA -->
                <div class="xl:col-span-5 rounded-2xl border border-gray-200/80 bg-white shadow-theme-sm overflow-hidden">
                    <div class="px-6 pt-4 bg-white/85 backdrop-blur-md border-b border-gray-200/70">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-base leading-6 font-semibold text-gray-900">Operación Diaria</h2>
                            <Link
                                v-if="activeDailyTab === 'asistencias'"
                                :href="route('asistencias.index')"
                                class="text-xs font-semibold text-[#465FFF] hover:underline"
                            >
                                Ver checador
                            </Link>
                            <Link
                                v-else-if="activeDailyTab === 'agenda'"
                                :href="route('agenda.index')"
                                class="text-xs font-semibold text-[#465FFF] hover:underline"
                            >
                                Ir a agenda
                            </Link>
                        </div>

                        <div class="flex items-center gap-6 -mb-px">
                            <button
                                type="button"
                                @click="activeDailyTab = 'asistencias'"
                                class="pb-2 text-xs font-semibold border-b-2 transition-colors flex items-center gap-2"
                                :class="activeDailyTab === 'asistencias' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                            >
                                Asistencias
                                <span class="rounded-full px-2 py-1 text-xs leading-4 font-bold" :class="activeDailyTab === 'asistencias' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'">
                                    {{ today_attendance.length }}
                                </span>
                            </button>
                            <button
                                type="button"
                                @click="activeDailyTab = 'agenda'"
                                class="pb-2 text-xs font-semibold border-b-2 transition-colors flex items-center gap-2"
                                :class="activeDailyTab === 'agenda' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                            >
                                Agenda hoy
                                <span class="rounded-full px-2 py-1 text-xs leading-4 font-bold" :class="activeDailyTab === 'agenda' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'">
                                    {{ today_appointments.length }}
                                </span>
                            </button>
                            <button
                                type="button"
                                @click="activeDailyTab = 'notarapida'"
                                class="pb-2 text-xs font-semibold border-b-2 transition-colors"
                                :class="activeDailyTab === 'notarapida' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                            >
                                Nota rápida
                            </button>
                        </div>
                    </div>

                    <!-- TAB 1: ASISTENCIAS HOY -->
                    <div v-if="activeDailyTab === 'asistencias'" key="daily-asistencias" class="dashboard-panel-enter">
                        <div v-if="today_attendance.length === 0" class="px-6 py-10 text-center space-y-2">
                            <p class="text-sm font-medium text-gray-600">Sin checadas registradas hoy</p>
                            <Link
                                :href="route('asistencias.index')"
                                class="inline-flex px-4 py-2 rounded-lg bg-[#ECF3FF] text-xs font-semibold text-[#465FFF] hover:bg-[#DDE9FF]"
                            >
                                Abrir Reloj Checador
                            </Link>
                        </div>
                        <div v-else class="divide-y divide-gray-100 max-h-[410px] overflow-y-auto">
                            <div
                                v-for="att in today_attendance"
                                :key="att.employee_id"
                                class="px-6 py-4 flex items-center justify-between gap-4 hover:bg-gray-50/70 transition-colors"
                            >
                                <div class="flex items-center gap-4 min-w-0">
                                    <button
                                        v-if="att.foto_path"
                                        type="button"
                                        @click="lightboxPhoto = { src: '/storage/' + att.foto_path, title: `${att.nombre} — ${att.ultimo_tipo} (${att.ultima_hora})` }"
                                        class="group/photo h-12 w-12 rounded-xl overflow-hidden ring-1 ring-gray-200 hover:ring-2 hover:ring-[#465FFF] transition-all shrink-0"
                                        title="Ver evidencia fotográfica"
                                    >
                                        <img
                                            :src="'/storage/' + att.foto_path"
                                            :alt="att.nombre"
                                            class="h-full w-full object-cover transition-transform duration-200 group-hover/photo:scale-105"
                                        />
                                    </button>
                                    <div v-else class="h-12 w-12 rounded-xl bg-[#ECF3FF] flex items-center justify-center text-sm font-semibold text-[#465FFF] shrink-0">
                                        {{ att.nombre.charAt(0) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 truncate">{{ att.nombre }}</p>
                                        <p class="text-xs leading-4 text-gray-500">
                                            {{ att.ultimo_tipo }} · <strong class="font-mono text-gray-700">{{ att.ultima_hora }}</strong>
                                        </p>
                                    </div>
                                </div>
                                <span
                                    v-if="att.es_retardo"
                                    class="px-2 py-1 rounded-full bg-rose-50 text-rose-700 text-xs leading-4 font-semibold shrink-0"
                                >
                                    +{{ att.minutos_retardo }}m
                                </span>
                                <span
                                    v-else
                                    class="px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs leading-4 font-semibold shrink-0"
                                >
                                    Puntual
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: AGENDA HOY -->
                    <div v-else-if="activeDailyTab === 'agenda'" key="daily-agenda" class="dashboard-panel-enter">
                        <div v-if="today_appointments.length === 0" class="px-6 py-10 text-center space-y-2">
                            <p class="text-sm font-medium text-gray-600">No hay citas programadas hoy</p>
                            <Link
                                :href="route('agenda.index')"
                                class="inline-flex px-4 py-2 rounded-lg bg-[#ECF3FF] text-xs font-semibold text-[#465FFF] hover:bg-[#DDE9FF]"
                            >
                                Programar Cita
                            </Link>
                        </div>
                        <div v-else class="divide-y divide-gray-100 max-h-[410px] overflow-y-auto">
                            <div
                                v-for="app in today_appointments"
                                :key="app.id"
                                class="px-6 py-4 flex items-center justify-between gap-4 hover:bg-gray-50/70 transition-colors"
                            >
                                <div class="flex items-start gap-4 min-w-0">
                                    <span class="mt-1 shrink-0 rounded-lg bg-[#ECF3FF] px-2 py-1 text-xs leading-4 font-mono font-bold text-[#465FFF]">
                                        {{ formatTime(app.start_time) }}
                                    </span>
                                    <div class="min-w-0">
                                        <h4 class="text-sm font-semibold text-gray-900 truncate">{{ app.title }}</h4>
                                        <p v-if="app.client" class="text-xs leading-4 text-gray-500 truncate mt-1">
                                            {{ app.client.razon_social }}
                                            <span v-if="getClientAddress(app.client)"> · {{ getClientAddress(app.client) }}</span>
                                        </p>
                                    </div>
                                </div>
                                <a
                                    v-if="app.client && getClientAddress(app.client)"
                                    :href="getMapsUrl(app.client)"
                                    target="_blank"
                                    class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs leading-4 font-semibold shrink-0 hover:bg-emerald-100"
                                >
                                    Mapa
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: NOTA RÁPIDA A BITÁCORA -->
                    <div v-else key="daily-nota" class="dashboard-panel-enter p-6 space-y-4">
                        <div class="space-y-2">
                            <label class="block text-xs font-semibold text-gray-700">Afiliado</label>
                            <AppSearchableSelect
                                v-model="quickNoteClientId"
                                :options="clients_list"
                                label-key="razon_social"
                                value-key="id"
                                placeholder="Seleccionar afiliado..."
                            />
                        </div>
                        <div class="space-y-2">
                            <label class="block text-xs font-semibold text-gray-700">Nota para bitácora</label>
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
                            class="w-full h-10 rounded-xl bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-50 transition-all"
                        >
                            {{ quickNoteForm.processing ? 'Guardando...' : 'Guardar en Bitácora' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- FILA 4: CONSULTA EJECUTIVA DE AFILIADO (IA GROQ) -->
            <div class="dashboard-rise dashboard-rise-delay-2 rounded-2xl border border-gray-200/80 bg-white/95 backdrop-blur-sm p-6 shadow-theme-sm space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base leading-6 font-semibold text-gray-900">Diagnóstico de Afiliado</h2>
                        <p class="text-xs text-gray-500 mt-1">
                            Consulta por clave el resumen de cuentas faltantes y estatus del expediente mensual.
                        </p>
                    </div>

                    <form @submit.prevent="requestAffiliateSummary()" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full lg:w-auto">
                        <input
                            v-model="aiClave"
                            list="dashboard-affiliates-claves"
                            type="text"
                            placeholder="Clave o nombre (ej. 0002)"
                            class="h-10 w-full sm:w-64 rounded-xl border border-gray-300 bg-gray-50/70 px-4 text-sm font-mono text-gray-800 placeholder:font-sans placeholder:text-gray-400 focus:border-[#465FFF] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#465FFF]/15"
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
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-gray-900 px-4 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-gray-800 active:scale-[0.98] disabled:opacity-60 transition-all shrink-0"
                        >
                            <svg v-if="aiLoading" class="size-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span>{{ aiLoading ? 'Analizando...' : 'Consultar' }}</span>
                        </button>
                    </form>
                </div>

                <Transition name="dashboard-fade">
                <div v-if="aiError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-4 text-xs font-medium text-rose-700">
                    {{ aiError }}
                </div>
                </Transition>

                <Transition name="dashboard-fade">
                <div v-if="aiReport" class="divide-y divide-gray-100 border-t border-gray-100 pt-6 space-y-6">
                    <!-- Cabecera y cobertura del afiliado (sin sub-tarjetas redundantes) -->
                    <div class="space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-1 rounded-md bg-[#ECF3FF] text-[#465FFF] font-mono text-xs font-bold">
                                        {{ aiReport.client.clave || 'Sin clave' }}
                                    </span>
                                    <h3 class="text-base leading-6 font-semibold text-gray-900 truncate">
                                        {{ aiReport.client.razon_social }}
                                    </h3>
                                    <span
                                        v-if="aiReport.ai_structured?.estado"
                                        class="px-2 py-1 rounded-full border text-xs leading-4 font-semibold"
                                        :class="aiStatusBadgeClass"
                                    >
                                        {{ aiReport.ai_structured.estado }}
                                    </span>
                                </div>
                                <p v-if="aiReport.client.rfc" class="text-xs leading-4 font-mono text-gray-500 mt-1">
                                    RFC: {{ aiReport.client.rfc }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    @click="copyAiSummary"
                                    class="inline-flex h-8 items-center gap-2 px-4 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors"
                                >
                                    <span>{{ aiCopied ? 'Copiado' : 'Copiar' }}</span>
                                </button>
                                <Link
                                    :href="route('clients.show', aiReport.client.id)"
                                    class="inline-flex h-8 items-center px-4 rounded-lg bg-[#ECF3FF] text-xs font-semibold text-[#465FFF] hover:bg-[#DDE9FF]"
                                >
                                    Ver Expediente
                                </Link>
                                <Link
                                    :href="route('clients.edit', aiReport.client.id)"
                                    class="inline-flex h-8 items-center px-4 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                >
                                    Editar
                                </Link>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 border-y border-gray-100">
                            <div class="py-4 sm:pr-6 space-y-2">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-gray-600">Cobertura Bancaria</span>
                                    <span class="font-semibold text-gray-900 tabular-nums">
                                        {{ aiReport.bancos_tiene.length }} / {{ aiReport.total_bancos_activos || (aiReport.bancos_tiene.length + aiReport.bancos_faltantes.length) }}
                                        <span class="text-gray-500 font-normal">({{ bankCoveragePct }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all duration-500"
                                        :class="bankCoveragePct >= 70 ? 'bg-emerald-500' : 'bg-[#465FFF]'"
                                        :style="{ width: bankCoveragePct + '%' }"
                                    ></div>
                                </div>
                                <p class="text-xs leading-4 text-gray-500">
                                    Principales faltantes:
                                    <strong :class="(aiReport.bancos_principales_faltantes?.length || 0) > 0 ? 'text-rose-600' : 'text-emerald-700'">
                                        {{ aiReport.bancos_principales_faltantes?.length || 0 }}
                                    </strong>
                                    · Otros faltantes:
                                    <strong class="text-gray-700">{{ otherMissingBanks.length }}</strong>
                                </p>
                            </div>

                            <div class="py-4 sm:pl-6 space-y-2">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-gray-600">Expediente Digital</span>
                                    <span class="font-semibold text-gray-900 tabular-nums">
                                        {{ aiReport.documentos_tiene.length }} / 9
                                        <span class="text-gray-500 font-normal">({{ docsCoveragePct }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all duration-500"
                                        :class="aiReport.documentos_faltantes.length === 0 ? 'bg-emerald-500' : (aiReport.documentos_tiene.length > 0 ? 'bg-amber-500' : 'bg-rose-500')"
                                        :style="{ width: docsCoveragePct + '%' }"
                                    ></div>
                                </div>
                                <p class="text-xs leading-4 text-gray-500">
                                    Período: <strong class="font-mono text-gray-700">{{ aiReport.periodo_expediente || 'Sin documentos' }}</strong>
                                    · Pendientes: <strong :class="aiReport.documentos_faltantes.length > 0 ? 'text-amber-700' : 'text-emerald-700'">{{ aiReport.documentos_faltantes.length }}</strong>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div v-if="aiReport.ai_structured" class="pt-6 space-y-4">
                        <p class="border-l-4 border-[#465FFF] pl-4 text-sm font-medium text-gray-800 leading-relaxed">
                            {{ aiReport.ai_structured.resumen_ejecutivo }}
                        </p>

                        <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-gray-100">
                            <div v-if="aiReport.ai_structured.analisis_bancos" class="py-4 md:pr-6 space-y-1">
                                <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500 block">
                                    Diagnóstico Bancario
                                </span>
                                <p class="text-sm text-gray-700 leading-relaxed">
                                    {{ aiReport.ai_structured.analisis_bancos }}
                                </p>
                            </div>
                            <div v-if="aiReport.ai_structured.analisis_expediente" class="py-4 md:pl-6 space-y-1">
                                <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500 block">
                                    Diagnóstico de Expediente
                                </span>
                                <p class="text-sm text-gray-700 leading-relaxed">
                                    {{ aiReport.ai_structured.analisis_expediente }}
                                </p>
                            </div>
                        </div>

                        <div v-if="aiReport.ai_structured.proximos_pasos?.length" class="pt-2 space-y-2">
                            <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500 block">
                                Plan de Acción Recomendado
                            </span>
                            <ol class="space-y-2">
                                <li
                                    v-for="(paso, idx) in aiReport.ai_structured.proximos_pasos"
                                    :key="'paso-' + idx"
                                    class="flex items-start gap-2 text-sm text-gray-800"
                                >
                                    <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#465FFF] text-xs leading-4 font-bold text-white">
                                        {{ idx + 1 }}
                                    </span>
                                    <span class="leading-relaxed">{{ paso }}</span>
                                </li>
                            </ol>
                        </div>
                    </div>
                    <div v-else-if="aiReport.ai_summary" class="pt-6 space-y-2">
                        <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-[#465FFF] block">
                            Diagnóstico
                        </span>
                        <div class="text-sm text-gray-800 leading-relaxed whitespace-pre-line">
                            {{ aiReport.ai_summary }}
                        </div>
                    </div>
                    <div v-else-if="aiReport.ai_error" class="pt-6 text-xs text-amber-800">
                        {{ aiReport.ai_error }}
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-gray-100 pt-6">
                        <div class="pb-6 lg:pb-0 lg:pr-6 space-y-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-700">
                                    Bancos sin cuenta ({{ aiReport.bancos_faltantes.length }})
                                </h3>
                                <span v-if="aiReport.bancos_faltantes.length === 0" class="text-xs leading-4 font-semibold text-emerald-700">
                                    Completo
                                </span>
                            </div>

                            <template v-if="aiReport.bancos_faltantes.length > 0">
                                <div class="space-y-2">
                                    <span class="text-xs leading-4 font-semibold text-gray-500 block">
                                        Principales faltantes ({{ aiReport.bancos_principales_faltantes?.length || 0 }})
                                    </span>
                                    <div v-if="aiReport.bancos_principales_faltantes?.length" class="flex flex-wrap gap-2">
                                        <span
                                            v-for="b in aiReport.bancos_principales_faltantes"
                                            :key="'bpf-' + b.banco"
                                            class="inline-flex items-center px-2 py-1 rounded-lg bg-rose-50 text-xs leading-4 font-semibold text-rose-700"
                                        >
                                            {{ b.code ? b.code + ' ' : '' }}{{ b.banco }}
                                        </span>
                                    </div>
                                    <div v-else class="text-xs leading-4 font-semibold text-emerald-700">
                                        Todos los bancos principales están cubiertos.
                                    </div>
                                </div>

                                <div v-if="otherMissingBanks.length > 0" class="space-y-2 pt-2 border-t border-gray-100">
                                    <span class="text-xs leading-4 font-semibold text-gray-500 block">
                                        Otros bancos y fintech ({{ otherMissingBanks.length }})
                                    </span>
                                    <div class="flex flex-wrap gap-2">
                                        <span
                                            v-for="b in otherMissingBanks"
                                            :key="'bof-' + b.banco"
                                            class="inline-flex items-center px-2 py-1 rounded-md bg-gray-100 text-xs leading-4 font-medium text-gray-700"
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
                                <summary class="cursor-pointer text-xs leading-4 font-semibold text-[#465FFF] select-none">
                                    Ver bancos que ya tiene ({{ aiReport.bancos_tiene.length }})
                                </summary>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <span
                                        v-for="b in aiReport.bancos_tiene"
                                        :key="'bt-' + b.banco"
                                        class="inline-flex items-center px-2 py-1 rounded-md bg-emerald-50 text-xs leading-4 font-medium text-emerald-800"
                                        :title="b.productos.join(', ')"
                                    >
                                        {{ b.code ? b.code + ' ' : '' }}{{ b.banco }}
                                    </span>
                                </div>
                            </details>
                        </div>

                        <div class="pt-6 lg:pt-0 lg:pl-6 space-y-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-700">
                                    Documentos faltantes ({{ aiReport.documentos_faltantes.length }} / 9)
                                </h3>
                                <span class="text-xs leading-4 text-gray-500 font-mono">
                                    {{ aiReport.periodo_expediente || 'Sin período' }}
                                </span>
                            </div>

                            <div v-if="aiReport.documentos_faltantes.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div
                                    v-for="doc in aiReport.documentos_faltantes"
                                    :key="'df-' + doc"
                                    class="flex items-center gap-2 px-2 py-2 rounded-lg bg-amber-50/80 text-xs leading-4 font-semibold text-amber-900"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                    <span class="truncate">{{ doc }}</span>
                                </div>
                            </div>
                            <div v-else class="text-xs font-semibold text-emerald-700">
                                Expediente completo (9 / 9 documentos cargados).
                            </div>

                            <details v-if="aiReport.documentos_tiene.length > 0" class="pt-2 border-t border-gray-100">
                                <summary class="cursor-pointer text-xs leading-4 font-semibold text-[#465FFF] select-none">
                                    Ver documentos cargados ({{ aiReport.documentos_tiene.length }})
                                </summary>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <span
                                        v-for="doc in aiReport.documentos_tiene"
                                        :key="'dt-' + doc"
                                        class="inline-flex items-center px-2 py-1 rounded-md bg-emerald-50 text-xs leading-4 font-medium text-emerald-800"
                                    >
                                        {{ doc }}
                                    </span>
                                </div>
                            </details>
                        </div>
                    </div>
                </div>
                </Transition>
            </div>
        </div>

        <!-- VISOR FOTOGRÁFICO INMERSIVO A PANTALLA COMPLETA -->
        <Transition name="dashboard-lightbox">
        <div
            v-if="lightboxPhoto"
            class="fixed inset-0 z-[60] flex flex-col bg-gray-950/95 backdrop-blur-md print:hidden"
            @click.self="lightboxPhoto = null"
        >
            <div class="flex items-center justify-between gap-4 px-6 py-4 bg-gray-950/70 backdrop-blur-md border-b border-white/10 text-white">
                <div class="min-w-0">
                    <p class="text-xs uppercase tracking-wider text-gray-300">Evidencia de Asistencia</p>
                    <p class="text-sm font-semibold truncate mt-1">{{ lightboxPhoto.title }}</p>
                </div>
                <button
                    type="button"
                    @click="lightboxPhoto = null"
                    class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-white/10 hover:bg-white/20 active:scale-[0.98] border border-white/15 text-xs font-semibold text-white transition-all shrink-0"
                >
                    <span>Cerrar</span>
                    <span class="text-gray-300 font-mono">Esc</span>
                </button>
            </div>
            <div class="flex-1 flex items-center justify-center p-4 sm:p-8 overflow-hidden" @click.self="lightboxPhoto = null">
                <img
                    :src="lightboxPhoto.src"
                    :alt="lightboxPhoto.title"
                    class="dashboard-lightbox-img max-h-[82vh] max-w-[94vw] w-auto h-auto object-contain rounded-2xl shadow-[0_32px_64px_-16px_rgba(0,0,0,0.75)] ring-1 ring-white/15"
                />
            </div>
        </div>
        </Transition>
    </AuthenticatedLayout>
</template>

<style>
/* Iluminación ambiental sutil alineada a la identidad CINSDEI (#465FFF) */
.dashboard-hero {
    background-image:
        radial-gradient(640px 240px at 0% 0%, rgba(70, 95, 255, 0.065), transparent 65%),
        radial-gradient(480px 220px at 100% 0%, rgba(18, 183, 106, 0.05), transparent 65%);
}

/* Animaciones orgánicas y contenidas */
@keyframes dashboard-rise-in {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}
.dashboard-rise {
    animation: dashboard-rise-in 240ms cubic-bezier(0.22, 1, 0.36, 1) both;
}
.dashboard-rise-delay-1 {
    animation-delay: 55ms;
}
.dashboard-rise-delay-2 {
    animation-delay: 110ms;
}

@keyframes dashboard-panel-in {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}
.dashboard-panel-enter {
    animation: dashboard-panel-in 170ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.dashboard-fade-enter-active,
.dashboard-fade-leave-active {
    transition: opacity 200ms ease, transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
}
.dashboard-fade-enter-from,
.dashboard-fade-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}

.dashboard-lightbox-enter-active,
.dashboard-lightbox-leave-active {
    transition: opacity 200ms ease;
}
.dashboard-lightbox-enter-active .dashboard-lightbox-img,
.dashboard-lightbox-leave-active .dashboard-lightbox-img {
    transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
}
.dashboard-lightbox-enter-from,
.dashboard-lightbox-leave-to {
    opacity: 0;
}
.dashboard-lightbox-enter-from .dashboard-lightbox-img,
.dashboard-lightbox-leave-to .dashboard-lightbox-img {
    transform: scale(0.96);
}

@media (prefers-reduced-motion: reduce) {
    .dashboard-rise,
    .dashboard-panel-enter {
        animation: none !important;
    }
    .dashboard-fade-enter-active,
    .dashboard-fade-leave-active,
    .dashboard-lightbox-enter-active,
    .dashboard-lightbox-leave-active,
    .dashboard-lightbox-enter-active .dashboard-lightbox-img,
    .dashboard-lightbox-leave-active .dashboard-lightbox-img {
        transition: none !important;
    }
}
</style>
