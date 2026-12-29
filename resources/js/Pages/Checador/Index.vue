<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    employees: { type: Array, default: () => [] },
    attendances: { type: Array, default: () => [] },
    resumenDiario: { type: Array, default: () => [] },
    reporteSemanal: { type: Object, default: () => ({ dias: [], empleados: [], totales: {} }) },
    reportesPeriodo: {
        type: Object,
        default: () => ({ nomina: [], nomina_totales: {}, retardos: [], incidencias: [], extras: [], dias_habiles: 0 }),
    },
    hoyEnVivo: {
        type: Object,
        default: () => ({ fecha: '', conteos: { en_turno: 0, en_comida: 0, salida: 0, ausente: 0, retardos: 0 }, empleados: [] }),
    },
    filters: { type: Object, default: () => ({}) },
    kioskUrl: { type: String, required: true },
    tipos: { type: Object, default: () => ({}) },
});

const activeTab = ref('hoy'); // 'hoy' | 'semanal' | 'reportes' | 'personal'
const activeReport = ref('nomina'); // 'nomina' | 'extras' | 'retardos' | 'incidencias' | 'resumen_diario' | 'detalle'
const showAnalytics = ref(false);
const liveStatusFilter = ref('todos');
const incidentFilter = ref('todos');
const searchQuery = ref('');

const fechaInicio = ref(props.filters.fecha_inicio || '');
const fechaFin = ref(props.filters.fecha_fin || '');
const employeeFilter = ref(props.filters.employee_id || '');
const semanaRef = ref(props.filters.semana || props.reporteSemanal?.semana_inicio || '');
const copiedKiosk = ref(false);
const refreshing = ref(false);
const revealedPins = ref({});
const lightboxPhoto = ref(null);
const selectedEmployeeId = ref(null);

// Reloj en vivo (actualiza cada 30s para tiempo transcurrido en turno)
const nowTick = ref(Date.now());
let clockTimer = null;
const handleGlobalKeydown = (e) => {
    if (e.key !== 'Escape') return;
    if (lightboxPhoto.value) { lightboxPhoto.value = null; return; }
    if (showPunchModal.value) { showPunchModal.value = false; return; }
    if (showEmpModal.value) { showEmpModal.value = false; return; }
    if (selectedEmployeeId.value) { selectedEmployeeId.value = null; }
};

onMounted(() => {
    clockTimer = setInterval(() => { nowTick.value = Date.now(); }, 30000);
    window.addEventListener('keydown', handleGlobalKeydown);
});
onBeforeUnmount(() => {
    if (clockTimer) clearInterval(clockTimer);
    window.removeEventListener('keydown', handleGlobalKeydown);
});

const fmtDate = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const todayIso = computed(() => fmtDate(new Date(nowTick.value)));
const liveClockText = computed(() =>
    new Date(nowTick.value).toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', hour12: true })
);
const generatedDateText = computed(() =>
    new Date(nowTick.value).toLocaleDateString('es-MX', { day: '2-digit', month: 'long', year: 'numeric' })
);

const initialsOf = (name) => {
    const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (!parts.length) return '?';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
};

const formatDateShort = (iso) => {
    if (!iso) return '—';
    const [y, m, d] = String(iso).split('-').map(Number);
    if (!y || !m || !d) return iso;
    return new Date(y, m - 1, d).toLocaleDateString('es-MX', { day: '2-digit', month: 'short' });
};

// Tiempo transcurrido en vivo para colaboradores en turno
const liveShiftElapsed = (emp) => {
    if (!emp?.entrada || emp.salida) return null;
    const [hh, mm] = String(emp.entrada).split(':').map(Number);
    if (Number.isNaN(hh) || Number.isNaN(mm)) return null;
    const now = new Date(nowTick.value);
    const start = new Date(now.getFullYear(), now.getMonth(), now.getDate(), hh, mm, 0);
    let diffMins = Math.max(0, Math.floor((now.getTime() - start.getTime()) / 60000));
    if (emp.comida_inicio && emp.comida_fin) {
        const [ciH, ciM] = String(emp.comida_inicio).split(':').map(Number);
        const [cfH, cfM] = String(emp.comida_fin).split(':').map(Number);
        const lunch = Math.max(0, (cfH * 60 + cfM) - (ciH * 60 + ciM));
        diffMins = Math.max(0, diffMins - lunch);
    }
    const pct = Math.min(100, Math.round((diffMins / 480) * 100));
    return {
        label: `${Math.floor(diffMins / 60)}h ${String(diffMins % 60).padStart(2, '0')}m`,
        pct,
    };
};

const refreshLive = () => {
    refreshing.value = true;
    router.reload({
        preserveScroll: true,
        preserveState: true,
        onFinish: () => { refreshing.value = false; },
    });
};

const applyFilters = () => {
    router.get(
        route('asistencias.index'),
        {
            fecha_inicio: fechaInicio.value,
            fecha_fin: fechaFin.value,
            employee_id: employeeFilter.value || undefined,
            semana: semanaRef.value || undefined,
        },
        { preserveState: true, preserveScroll: true }
    );
};

const changeWeek = (targetDate) => {
    semanaRef.value = targetDate;
    applyFilters();
};

const goCurrentWeek = () => {
    semanaRef.value = todayIso.value;
    applyFilters();
};

const setPeriodPreset = (mode) => {
    const today = new Date();
    const y = today.getFullYear();
    const m = today.getMonth();
    const day = today.getDate();

    if (mode === 'hoy') {
        fechaInicio.value = fmtDate(today);
        fechaFin.value = fmtDate(today);
    } else if (mode === 'semana') {
        const dow = (today.getDay() + 6) % 7;
        fechaInicio.value = fmtDate(new Date(y, m, day - dow));
        fechaFin.value = fmtDate(today);
    } else if (mode === 'quincena') {
        if (day <= 15) {
            fechaInicio.value = fmtDate(new Date(y, m, 1));
            fechaFin.value = fmtDate(new Date(y, m, 15));
        } else {
            fechaInicio.value = fmtDate(new Date(y, m, 16));
            fechaFin.value = fmtDate(new Date(y, m + 1, 0));
        }
    } else if (mode === 'quincena_anterior') {
        if (day <= 15) {
            fechaInicio.value = fmtDate(new Date(y, m - 1, 16));
            fechaFin.value = fmtDate(new Date(y, m, 0));
        } else {
            fechaInicio.value = fmtDate(new Date(y, m, 1));
            fechaFin.value = fmtDate(new Date(y, m, 15));
        }
    } else if (mode === 'mes') {
        fechaInicio.value = fmtDate(new Date(y, m, 1));
        fechaFin.value = fmtDate(today);
    }
    applyFilters();
};

const buildExportUrl = (tipo, overrideEmpId = null) => {
    const params = new URLSearchParams();
    params.set('tipo', tipo);
    if (tipo === 'semanal') {
        if (semanaRef.value) params.set('semana', semanaRef.value);
    } else {
        if (fechaInicio.value) params.set('fecha_inicio', fechaInicio.value);
        if (fechaFin.value) params.set('fecha_fin', fechaFin.value);
    }
    const empId = overrideEmpId ?? employeeFilter.value;
    if (empId) params.set('employee_id', String(empId));
    return `${route('asistencias.export')}?${params.toString()}`;
};

const exportUrl = computed(() => {
    if (activeTab.value === 'semanal') return buildExportUrl('semanal');
    const tipo = activeTab.value === 'reportes' ? activeReport.value : 'nomina';
    return buildExportUrl(tipo);
});

const printReport = () => {
    window.print();
};

const copyKioskLink = async () => {
    if (!navigator?.clipboard) return;
    try {
        await navigator.clipboard.writeText(props.kioskUrl);
        copiedKiosk.value = true;
        setTimeout(() => { copiedKiosk.value = false; }, 2200);
    } catch {
        // Silencioso
    }
};

// Catálogo simétrico 3x2 de los 6 reportes estándar de reloj checador
const reportCatalog = computed(() => [
    {
        key: 'nomina',
        title: 'Nómina Consolidada',
        desc: 'Días, faltas, retardos, horas regulares, extra y netas por colaborador.',
        count: props.reportesPeriodo?.nomina?.length || 0,
        accent: 'text-[#465FFF] bg-[#ECF3FF]',
    },
    {
        key: 'extras',
        title: 'Horas Extra y Comidas',
        desc: 'Jornadas mayores a 8 horas y tiempos de comida superiores a 60 min.',
        count: props.reportesPeriodo?.extras?.length || 0,
        accent: (props.reportesPeriodo?.extras?.length || 0) > 0 ? 'text-indigo-700 bg-indigo-50' : 'text-gray-600 bg-gray-100',
    },
    {
        key: 'retardos',
        title: 'Retardos y Puntualidad',
        desc: 'Entradas fuera de tolerancia con horario programado y minutos.',
        count: props.reportesPeriodo?.retardos?.length || 0,
        accent: (props.reportesPeriodo?.retardos?.length || 0) > 0 ? 'text-rose-700 bg-rose-50' : 'text-emerald-700 bg-emerald-50',
    },
    {
        key: 'incidencias',
        title: 'Faltas y Sin Salida',
        desc: 'Ausencias en días hábiles y jornadas abiertas con resolución en 1 clic.',
        count: props.reportesPeriodo?.incidencias?.length || 0,
        accent: (props.reportesPeriodo?.incidencias?.length || 0) > 0 ? 'text-amber-800 bg-amber-50' : 'text-emerald-700 bg-emerald-50',
    },
    {
        key: 'resumen_diario',
        title: 'Asistencia Diaria',
        desc: 'Entrada, comida, salida, horas netas y evidencia fotográfica diaria.',
        count: props.resumenDiario?.length || 0,
        accent: 'text-gray-700 bg-gray-100',
    },
    {
        key: 'detalle',
        title: 'Bitácora de Checadas',
        desc: 'Historial cronológico movimiento por movimiento con auditoría.',
        count: props.attendances?.length || 0,
        accent: 'text-gray-700 bg-gray-100',
    },
]);

const activeReportMeta = computed(() =>
    reportCatalog.value.find((r) => r.key === activeReport.value) || reportCatalog.value[0]
);

// KPIs principales
const kpis = computed(() => {
    const conteos = props.hoyEnVivo?.conteos || {};
    const tot = props.reportesPeriodo?.nomina_totales || {};
    const activos = props.employees.filter((e) => e.activo).length;
    const presentesHoy = (conteos.en_turno || 0) + (conteos.en_comida || 0) + (conteos.salida || 0);

    return {
        activos,
        presentesHoy,
        enTurno: conteos.en_turno || 0,
        enComida: conteos.en_comida || 0,
        salida: conteos.salida || 0,
        ausenteHoy: conteos.ausente || 0,
        retardosHoy: conteos.retardos || 0,
        totalIncidencias: props.reportesPeriodo?.incidencias?.length || 0,
        totalRetardosPeriodo: props.reportesPeriodo?.retardos?.length || 0,
        totalMinRetardo: tot.minutos_retardo || 0,
        totalIncompletas: tot.incompletas || 0,
        totalFaltas: tot.faltas || 0,
        horasExtraPeriodo: tot.horas_extra || '0h 00m',
        horasExtraDecimal: Number(tot.horas_extra_decimal || 0),
        comidasExcedidas: tot.comidas_excedidas || 0,
    };
});

// Analítica visual del periodo para Centro de Reportes
const periodAnalytics = computed(() => {
    const nomina = props.reportesPeriodo?.nomina || [];
    const tot = props.reportesPeriodo?.nomina_totales || {};
    const targetHours = Math.max(8, Number(props.reportesPeriodo?.dias_habiles || 1) * 8);

    const topEmployees = [...nomina]
        .sort((a, b) => Number(b.horas_decimal || 0) - Number(a.horas_decimal || 0))
        .slice(0, 6)
        .map((e) => ({
            ...e,
            pct: Math.min(100, Math.round((Number(e.horas_decimal || 0) / targetHours) * 100)),
        }));

    const dias = Number(tot.dias_trabajados || 0);
    const retardos = Number(tot.retardos || 0);
    const puntuales = Math.max(0, dias - retardos);
    const faltas = Number(tot.faltas || 0);
    const incompletas = Number(tot.incompletas || 0);
    const denom = Math.max(1, puntuales + retardos + faltas);
    const puntualPct = Math.round((puntuales / denom) * 100);
    const retardoPct = Math.round((retardos / denom) * 100);
    const faltaPct = Math.max(0, 100 - puntualPct - retardoPct);

    const avgPunctuality = nomina.length
        ? Math.round(nomina.reduce((acc, r) => acc + Number(r.puntualidad_pct || 0), 0) / nomina.length)
        : 100;

    return {
        targetHours,
        topEmployees,
        puntuales,
        retardos,
        faltas,
        incompletas,
        puntualPct,
        retardoPct,
        faltaPct,
        avgPunctuality,
    };
});

// Ficha Individual del Colaborador (Slide-Over Drawer)
const openEmployeeProfile = (empId) => {
    selectedEmployeeId.value = Number(empId);
};

const closeEmployeeProfile = () => {
    selectedEmployeeId.value = null;
};

const selectedProfile = computed(() => {
    if (!selectedEmployeeId.value) return null;
    const id = selectedEmployeeId.value;
    const employee = props.employees.find((e) => Number(e.id) === id);
    if (!employee) return null;

    const nominaRow = (props.reportesPeriodo?.nomina || []).find((n) => Number(n.employee_id) === id) || null;
    const todayRow = (props.hoyEnVivo?.empleados || []).find((h) => Number(h.employee_id) === id) || null;
    const dailyRows = (props.resumenDiario || []).filter((r) => Number(r.employee_id) === id);
    const incidents = (props.reportesPeriodo?.incidencias || []).filter((i) => Number(i.employee_id) === id);

    return { employee, nominaRow, todayRow, dailyRows, incidents };
});

// Filtrado por buscador
const normalizedQuery = computed(() => searchQuery.value.trim().toLowerCase());

const filteredTodayEmployees = computed(() => {
    const list = props.hoyEnVivo?.empleados || [];
    return list.filter((e) => {
        if (liveStatusFilter.value !== 'todos' && e.estado !== liveStatusFilter.value) return false;
        if (!normalizedQuery.value) return true;
        return `${e.empleado || ''} ${e.puesto || ''}`.toLowerCase().includes(normalizedQuery.value);
    });
});

const filteredWeeklyEmployees = computed(() => {
    const list = props.reporteSemanal?.empleados || [];
    if (!normalizedQuery.value) return list;
    return list.filter((e) => `${e.empleado || ''} ${e.puesto || ''}`.toLowerCase().includes(normalizedQuery.value));
});

const filteredNomina = computed(() => {
    const list = props.reportesPeriodo?.nomina || [];
    if (!normalizedQuery.value) return list;
    return list.filter((e) => `${e.empleado || ''} ${e.puesto || ''}`.toLowerCase().includes(normalizedQuery.value));
});

const filteredExtras = computed(() => {
    const list = props.reportesPeriodo?.extras || [];
    if (!normalizedQuery.value) return list;
    return list.filter((e) => `${e.empleado || ''} ${e.puesto || ''} ${e.fecha || ''}`.toLowerCase().includes(normalizedQuery.value));
});

const filteredRetardos = computed(() => {
    const list = props.reportesPeriodo?.retardos || [];
    if (!normalizedQuery.value) return list;
    return list.filter((r) => `${r.empleado || ''} ${r.puesto || ''} ${r.fecha || ''}`.toLowerCase().includes(normalizedQuery.value));
});

const filteredIncidencias = computed(() => {
    const list = props.reportesPeriodo?.incidencias || [];
    return list.filter((i) => {
        if (incidentFilter.value !== 'todos' && i.tipo !== incidentFilter.value) return false;
        if (!normalizedQuery.value) return true;
        return `${i.empleado || ''} ${i.puesto || ''} ${i.fecha || ''} ${i.tipo_label || ''}`.toLowerCase().includes(normalizedQuery.value);
    });
});

const filteredResumenDiario = computed(() => {
    const list = props.resumenDiario || [];
    if (!normalizedQuery.value) return list;
    return list.filter((r) => `${r.empleado || ''} ${r.puesto || ''} ${r.fecha || ''}`.toLowerCase().includes(normalizedQuery.value));
});

const filteredAttendances = computed(() => {
    const list = props.attendances || [];
    if (!normalizedQuery.value) return list;
    return list.filter((a) => `${a.empleado || ''} ${a.puesto || ''} ${a.tipo_label || ''} ${a.fecha || ''}`.toLowerCase().includes(normalizedQuery.value));
});

const filteredEmployees = computed(() => {
    const list = props.employees || [];
    if (!normalizedQuery.value) return list;
    return list.filter((e) => `${e.nombre || ''} ${e.puesto || ''}`.toLowerCase().includes(normalizedQuery.value));
});

const liveStatusMeta = (estado) => {
    if (estado === 'en_turno') return { label: 'En turno', cls: 'bg-emerald-50 text-emerald-700', dot: 'bg-emerald-500' };
    if (estado === 'en_comida') return { label: 'En comida', cls: 'bg-amber-50 text-amber-800', dot: 'bg-amber-500' };
    if (estado === 'salida') return { label: 'Jornada cerrada', cls: 'bg-gray-100 text-gray-700', dot: 'bg-gray-500' };
    return { label: 'Sin registro', cls: 'bg-rose-50 text-rose-700', dot: 'bg-rose-500' };
};

// Modal Agregar Checada Manual
const showPunchModal = ref(false);
const punchForm = useForm({
    employee_id: '',
    fecha: props.filters.fecha_inicio || new Date().toISOString().slice(0, 10),
    hora: '09:00',
    tipo: 'entrada',
    notas: '',
});

const openAddPunch = (preset = {}) => {
    punchForm.reset();
    punchForm.clearErrors();
    punchForm.employee_id = preset.employee_id ? String(preset.employee_id) : (employeeFilter.value || (props.employees[0] ? String(props.employees[0].id) : ''));
    punchForm.fecha = preset.fecha || todayIso.value;
    punchForm.tipo = preset.tipo || 'entrada';
    punchForm.hora = preset.hora || (punchForm.tipo === 'salida' ? '18:00' : punchForm.tipo === 'comida_inicio' ? '14:00' : punchForm.tipo === 'comida_fin' ? '15:00' : '09:00');
    punchForm.notas = '';
    showPunchModal.value = true;
};

const openCellPunch = (emp, fecha, cell) => {
    let nextTipo = 'entrada';
    if (cell) {
        if (!cell.entrada) nextTipo = 'entrada';
        else if (!cell.salida) nextTipo = 'salida';
        else if (!cell.comida_inicio) nextTipo = 'comida_inicio';
        else if (!cell.comida_fin) nextTipo = 'comida_fin';
        else nextTipo = 'salida';
    }
    openAddPunch({
        employee_id: emp.employee_id ?? emp.id,
        fecha,
        tipo: nextTipo,
    });
};

const savePunch = () => {
    punchForm.post(route('asistencias.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showPunchModal.value = false;
        },
    });
};

// Modal Crear / Editar Empleado
const showEmpModal = ref(false);
const editingEmployee = ref(null);
const empForm = useForm({
    nombre: '',
    puesto: '',
    pin: '',
    hora_entrada: '09:00',
    tolerancia_minutos: 10,
    activo: true,
});

const generateRandomPin = () => {
    const used = new Set(props.employees.map((e) => String(e.pin)));
    for (let tries = 0; tries < 50; tries++) {
        const candidate = String(Math.floor(1000 + Math.random() * 9000));
        if (!used.has(candidate)) {
            empForm.pin = candidate;
            return;
        }
    }
};

const openCreateEmployee = () => {
    editingEmployee.value = null;
    empForm.reset();
    empForm.hora_entrada = '09:00';
    empForm.tolerancia_minutos = 10;
    empForm.activo = true;
    generateRandomPin();
    showEmpModal.value = true;
};

const openEditEmployee = (emp) => {
    editingEmployee.value = emp;
    empForm.nombre = emp.nombre || '';
    empForm.puesto = emp.puesto || '';
    empForm.pin = emp.pin || '';
    empForm.hora_entrada = emp.hora_entrada || '';
    empForm.tolerancia_minutos = emp.tolerancia_minutos ?? 10;
    empForm.activo = !!emp.activo;
    showEmpModal.value = true;
};

const toggleEmployeeActive = (emp) => {
    router.put(
        route('asistencias.employees.update', emp.id),
        {
            nombre: emp.nombre,
            puesto: emp.puesto || '',
            pin: emp.pin,
            hora_entrada: emp.hora_entrada || '',
            tolerancia_minutos: emp.tolerancia_minutos ?? 10,
            activo: !emp.activo,
        },
        { preserveScroll: true, preserveState: true }
    );
};

const saveEmployee = () => {
    if (editingEmployee.value) {
        empForm.put(route('asistencias.employees.update', editingEmployee.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                showEmpModal.value = false;
            },
        });
    } else {
        empForm.post(route('asistencias.employees.store'), {
            preserveScroll: true,
            onSuccess: () => {
                showEmpModal.value = false;
            },
        });
    }
};

const deleteEmployee = (emp) => {
    if (!confirm(`¿Eliminar a ${emp.nombre} y todo su historial de asistencias?`)) return;
    router.delete(route('asistencias.employees.destroy', emp.id), { preserveScroll: true });
};

const deleteAttendance = (att) => {
    if (!confirm(`¿Eliminar el registro de ${att.empleado} (${att.tipo_label} ${att.hora})?`)) return;
    router.delete(route('asistencias.destroy', att.id), { preserveScroll: true });
};

const tipoBadgeClass = (tipo) => {
    if (tipo === 'entrada') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    if (tipo === 'comida_inicio') return 'bg-amber-50 text-amber-800 border-amber-200';
    if (tipo === 'comida_fin') return 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/25';
    return 'bg-gray-100 text-gray-700 border-gray-200';
};
</script>

<template>
    <Head title="Reloj Checador y Reportes - CINSDEI" />

    <AuthenticatedLayout>
        <div class="checador-page space-y-6">
            <!-- MEMBRETE CORPORATIVO SOLO PARA IMPRESIÓN / PDF -->
            <div class="hidden print:block border-b-2 border-gray-900 pb-4 mb-6">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-gray-500">CINSDEI · Control de Asistencia</p>
                        <h1 class="text-xl leading-7 font-semibold text-gray-900 mt-1">
                            {{ activeTab === 'semanal' ? 'Reporte Semanal de Horas Trabajadas' : (activeTab === 'reportes' ? activeReportMeta.title : 'Reporte de Asistencia del Personal') }}
                        </h1>
                        <p class="text-xs text-gray-600 mt-1">
                            Periodo:
                            <strong v-if="activeTab === 'semanal'">{{ reporteSemanal.semana_inicio }} al {{ reporteSemanal.semana_fin }}</strong>
                            <strong v-else>{{ fechaInicio }} al {{ fechaFin }}</strong>
                        </p>
                    </div>
                    <div class="text-right text-xs text-gray-600">
                        <p>Generado: <strong>{{ generatedDateText }}</strong></p>
                        <p v-if="$page.props.auth?.user?.name">Emitido por: {{ $page.props.auth.user.name }}</p>
                    </div>
                </div>
            </div>

            <!-- ENCABEZADO EJECUTIVO (1 ACCIÓN PRIMARIA CONTEXTUAL) -->
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-1 print:hidden">
                <div>
                    <div class="flex items-center gap-2">
                        <p class="text-xs font-semibold uppercase tracking-widest text-gray-500">
                            Control de Asistencia
                        </p>
                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">
                            <span class="live-dot size-2 rounded-full bg-emerald-500"></span>
                            {{ liveClockText }}
                        </span>
                    </div>
                    <h1 class="text-2xl leading-8 font-semibold text-gray-900 tracking-tight mt-1">
                        Reloj Checador y Reportes
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <!-- Utilidad secundaria discreta: Modo Tablet -->
                    <div class="inline-flex rounded-xl border border-gray-200 bg-white overflow-hidden">
                        <a
                            :href="kioskUrl"
                            target="_blank"
                            class="inline-flex items-center gap-2 px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors"
                        >
                            <svg class="size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            Modo Tablet
                        </a>
                        <button
                            type="button"
                            @click="copyKioskLink"
                            class="inline-flex items-center px-2 py-2 border-l border-gray-200 text-xs font-medium text-gray-500 hover:bg-gray-50 hover:text-gray-900 transition-colors"
                        >
                            {{ copiedKiosk ? 'Copiado' : 'Copiar' }}
                        </button>
                    </div>

                    <!-- Acción secundaria contextual -->
                    <button
                        v-if="activeTab !== 'personal'"
                        type="button"
                        @click="openCreateEmployee"
                        class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors"
                    >
                        Nuevo Empleado
                    </button>
                    <button
                        v-else
                        type="button"
                        @click="openAddPunch()"
                        class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors"
                    >
                        Checada Manual
                    </button>

                    <!-- Única acción primaria protagonista -->
                    <button
                        type="button"
                        @click="activeTab === 'personal' ? openCreateEmployee() : openAddPunch()"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#465FFF] px-4 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] transition-all"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        {{ activeTab === 'personal' ? 'Nuevo Empleado' : 'Registrar Checada' }}
                    </button>
                </div>
            </div>

            <!-- BANDA EJECUTIVA UNIFICADA (1 CIFRA PROTAGONISTA + 3 INDICADORES DE APOYO) -->
            <div class="checador-hero relative rounded-2xl border border-gray-200/80 bg-white/95 backdrop-blur-sm shadow-theme-sm overflow-hidden print:hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-gray-100">
                    <!-- Métrica protagonista contextual -->
                    <div class="lg:col-span-5 p-6 flex flex-col justify-between gap-4">
                        <template v-if="activeTab === 'hoy' || activeTab === 'personal'">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Asistencia en Vivo Hoy</span>
                                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">
                                    {{ kpis.enTurno }} en turno · {{ kpis.enComida }} comida
                                </span>
                            </div>
                            <div class="flex items-baseline gap-4">
                                <span class="text-[32px] leading-10 font-bold tracking-tight text-gray-900 tabular-nums">
                                    {{ kpis.presentesHoy }}
                                    <span class="text-lg font-medium text-gray-500">/ {{ kpis.activos }}</span>
                                </span>
                                <span class="text-sm font-medium text-gray-500">colaboradores con registro</span>
                            </div>
                            <div class="space-y-2">
                                <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-emerald-500 transition-all"
                                        :style="{ width: (kpis.activos ? Math.min(100, Math.round((kpis.presentesHoy / kpis.activos) * 100)) : 0) + '%' }"
                                    ></div>
                                </div>
                                <div class="flex items-center justify-between text-xs text-gray-500">
                                    <span>Jornada cerrada: <strong class="text-gray-800">{{ kpis.salida }}</strong></span>
                                    <span>Sin registro: <strong :class="kpis.ausenteHoy > 0 ? 'text-rose-600' : 'text-emerald-700'">{{ kpis.ausenteHoy }}</strong></span>
                                </div>
                            </div>
                        </template>

                        <template v-else>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    {{ activeTab === 'semanal' ? 'Horas Netas de la Semana' : 'Horas Netas del Periodo' }}
                                </span>
                                <span class="inline-flex items-center rounded-full bg-[#ECF3FF] px-2 py-1 text-xs font-mono font-semibold text-[#465FFF]">
                                    {{ activeTab === 'semanal' ? Number(reporteSemanal.totales?.horas_decimal || 0).toFixed(1) : Number(reportesPeriodo.nomina_totales?.horas_decimal || 0).toFixed(1) }} hrs
                                </span>
                            </div>
                            <div class="flex items-baseline gap-4">
                                <span class="text-[32px] leading-10 font-bold tracking-tight text-gray-900 font-mono tabular-nums">
                                    {{ activeTab === 'semanal' ? (reporteSemanal.totales?.horas_netas || '0h 00m') : (reportesPeriodo.nomina_totales?.horas_netas || '0h 00m') }}
                                </span>
                                <span v-if="kpis.horasExtraDecimal > 0" class="text-xs font-mono font-semibold text-indigo-700">
                                    +{{ kpis.horasExtraPeriodo }} extra
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-gray-500 pt-2 border-t border-gray-100">
                                <span>Brutas: <strong class="font-mono text-gray-800">{{ activeTab === 'semanal' ? (reporteSemanal.totales?.horas_brutas || '0h 00m') : (reportesPeriodo.nomina_totales?.horas_brutas || '0h 00m') }}</strong></span>
                                <span>Comida: <strong class="font-mono text-amber-700">-{{ activeTab === 'semanal' ? (reporteSemanal.totales?.horas_comida || '0h 00m') : (reportesPeriodo.nomina_totales?.horas_comida || '0h 00m') }}</strong></span>
                            </div>
                        </template>
                    </div>

                    <!-- 3 indicadores secundarios de acceso directo -->
                    <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-gray-100">
                        <button
                            type="button"
                            @click="activeTab = 'semanal'"
                            class="p-6 text-left hover:bg-gray-50/70 transition-colors flex flex-col justify-between gap-2"
                        >
                            <span class="text-xs font-medium text-gray-500">Horas Semana</span>
                            <span class="text-xl leading-7 font-semibold text-gray-900 font-mono tabular-nums">
                                {{ reporteSemanal.totales?.horas_netas || '0h 00m' }}
                            </span>
                            <span class="text-xs text-gray-500">
                                Extra: <strong class="font-mono text-indigo-700">{{ kpis.horasExtraPeriodo }}</strong>
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'reportes'; activeReport = 'retardos'"
                            class="p-6 text-left hover:bg-gray-50/70 transition-colors flex flex-col justify-between gap-2"
                        >
                            <span class="text-xs font-medium text-gray-500">Retardos Periodo</span>
                            <span class="text-xl leading-7 font-semibold tabular-nums" :class="kpis.totalRetardosPeriodo > 0 ? 'text-rose-600' : 'text-gray-900'">
                                {{ kpis.totalRetardosPeriodo }}
                            </span>
                            <span class="text-xs text-gray-500">
                                {{ kpis.totalMinRetardo }} min · {{ periodAnalytics.avgPunctuality }}% punt.
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'reportes'; activeReport = 'incidencias'"
                            class="p-6 text-left hover:bg-gray-50/70 transition-colors flex flex-col justify-between gap-2"
                        >
                            <span class="text-xs font-medium text-gray-500">Incidencias</span>
                            <span class="text-xl leading-7 font-semibold tabular-nums" :class="kpis.totalIncidencias > 0 ? 'text-amber-700' : 'text-gray-900'">
                                {{ kpis.totalIncidencias }}
                            </span>
                            <span class="text-xs text-gray-500">
                                {{ kpis.totalIncompletas }} sin salida · {{ kpis.totalFaltas }} faltas
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- CONTENEDOR PRINCIPAL: 4 SECCIONES -->
            <div class="rounded-2xl border border-gray-200/80 bg-white shadow-theme-sm overflow-hidden print:border-0 print:shadow-none">
                <div class="sticky top-0 z-20 px-6 pt-4 bg-white/85 backdrop-blur-md border-b border-gray-200/70 flex flex-col lg:flex-row lg:items-center justify-between gap-4 print:hidden">
                    <div class="flex items-center gap-6 overflow-x-auto -mb-px">
                        <button
                            type="button"
                            @click="activeTab = 'hoy'"
                            class="pb-4 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap flex items-center gap-2"
                            :class="activeTab === 'hoy' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Hoy en Vivo</span>
                            <span class="rounded-full px-2 py-1 text-xs leading-4 font-bold" :class="activeTab === 'hoy' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'">
                                {{ kpis.presentesHoy }}/{{ kpis.activos }}
                            </span>
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'semanal'"
                            class="pb-4 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap"
                            :class="activeTab === 'semanal' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            Horas por Semana
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'reportes'"
                            class="pb-4 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap flex items-center gap-2"
                            :class="activeTab === 'reportes' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Centro de Reportes</span>
                            <span class="rounded-full px-2 py-1 text-xs leading-4 font-bold" :class="activeTab === 'reportes' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'">
                                6
                            </span>
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'personal'"
                            class="pb-4 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap flex items-center gap-2"
                            :class="activeTab === 'personal' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Personal y PINs</span>
                            <span class="rounded-full px-2 py-1 text-xs leading-4 font-bold" :class="activeTab === 'personal' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'">
                                {{ employees.length }}
                            </span>
                        </button>
                    </div>

                    <div class="w-full lg:w-64 pb-4 lg:pb-2">
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.64 5.64a7.5 7.5 0 0010.61 10.61z" />
                            </svg>
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Buscar empleado o puesto..."
                                class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/70 pl-10 pr-8 text-sm text-gray-800 placeholder:text-gray-400 focus:border-[#465FFF] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#465FFF]/15"
                            />
                            <button
                                v-if="searchQuery"
                                type="button"
                                @click="searchQuery = ''"
                                class="absolute right-2 top-1/2 -translate-y-1/2 h-6 w-6 inline-flex items-center justify-center rounded-md text-gray-500 hover:text-gray-700 text-sm font-bold"
                                aria-label="Limpiar búsqueda"
                            >
                                &times;
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- PESTAÑA 1: HOY EN VIVO                                    -->
                <!-- ========================================================= -->
                <div v-if="activeTab === 'hoy'" key="tab-hoy" class="checador-panel-enter">
                    <div class="px-6 py-4 bg-gray-50/60 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-for="pill in [
                                    { key: 'todos', label: 'Todos', count: hoyEnVivo.empleados?.length || 0 },
                                    { key: 'en_turno', label: 'En turno', count: kpis.enTurno },
                                    { key: 'en_comida', label: 'En comida', count: kpis.enComida },
                                    { key: 'salida', label: 'Jornada cerrada', count: kpis.salida },
                                    { key: 'ausente', label: 'Sin registro', count: kpis.ausenteHoy },
                                ]"
                                :key="pill.key"
                                type="button"
                                @click="liveStatusFilter = pill.key"
                                class="inline-flex items-center gap-2 rounded-full px-4 py-1 text-xs font-semibold transition-all border"
                                :class="liveStatusFilter === pill.key
                                    ? 'bg-[#465FFF] text-white border-[#465FFF]'
                                    : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-100'"
                            >
                                <span>{{ pill.label }}</span>
                                <span
                                    class="rounded-full px-2 py-1 text-xs leading-4 font-bold"
                                    :class="liveStatusFilter === pill.key ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'"
                                >
                                    {{ pill.count }}
                                </span>
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="text-xs text-gray-500 font-mono">{{ hoyEnVivo.fecha || todayIso }}</span>
                            <button
                                type="button"
                                @click="refreshLive"
                                :disabled="refreshing"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-2 py-1 text-xs font-semibold text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF] transition-colors"
                            >
                                <svg class="size-3.5" :class="refreshing ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                {{ refreshing ? 'Actualizando...' : 'Actualizar' }}
                            </button>
                        </div>
                    </div>

                    <div v-if="!filteredTodayEmployees.length" class="px-6 py-12 text-center">
                        <p class="text-sm font-medium text-gray-600">No hay colaboradores en este estado hoy</p>
                        <p class="text-xs text-gray-500 mt-1">Cambia el filtro superior o busca otro nombre.</p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full border-collapse text-sm leading-5 tabular-nums">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/75 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">
                                    <th class="px-6 py-4 text-left">Colaborador</th>
                                    <th class="px-4 py-4 text-center">Estado Actual</th>
                                    <th class="px-4 py-4 text-center">Entrada</th>
                                    <th class="px-4 py-4 text-center">Comida</th>
                                    <th class="px-4 py-4 text-center">Salida</th>
                                    <th class="px-4 py-4 text-left min-w-[140px]">Avance Jornada</th>
                                    <th class="px-6 py-4 text-right print:hidden">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="emp in filteredTodayEmployees" :key="emp.employee_id" class="hover:bg-gray-50/70 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-4">
                                            <button
                                                v-if="emp.foto_path"
                                                type="button"
                                                @click="lightboxPhoto = { src: '/storage/' + emp.foto_path, title: `${emp.empleado} — Registro de hoy` }"
                                                class="group/photo h-12 w-12 rounded-xl overflow-hidden ring-1 ring-gray-200 hover:ring-2 hover:ring-[#465FFF] transition-all shrink-0"
                                            >
                                                <img :src="'/storage/' + emp.foto_path" :alt="emp.empleado" class="h-full w-full object-cover transition-transform duration-200 group-hover/photo:scale-105" />
                                            </button>
                                            <div v-else class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#ECF3FF] text-sm font-semibold text-[#465FFF]">
                                                {{ initialsOf(emp.empleado) }}
                                            </div>
                                            <div class="min-w-0">
                                                <button
                                                    type="button"
                                                    @click="openEmployeeProfile(emp.employee_id)"
                                                    class="font-semibold text-gray-900 hover:text-[#465FFF] text-left block"
                                                >
                                                    {{ emp.empleado }}
                                                </button>
                                                <span class="text-xs leading-4 text-gray-500">
                                                    {{ emp.puesto || 'Sin puesto' }}
                                                    <template v-if="emp.hora_programada"> · Horario {{ emp.hora_programada }}</template>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center gap-2 rounded-full px-2 py-1 text-xs leading-4 font-semibold"
                                            :class="liveStatusMeta(emp.estado).cls"
                                        >
                                            <span class="size-1.5 rounded-full" :class="[liveStatusMeta(emp.estado).dot, emp.estado === 'en_turno' ? 'live-dot' : '']"></span>
                                            {{ liveStatusMeta(emp.estado).label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center whitespace-nowrap">
                                        <span v-if="emp.entrada" class="font-mono font-bold text-gray-900">{{ emp.entrada }}</span>
                                        <span v-else class="text-gray-300">—</span>
                                        <span v-if="emp.es_retardo" class="block text-xs leading-4 font-semibold text-rose-600">
                                            Retardo +{{ emp.minutos_retardo }}m
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center font-mono text-gray-600 whitespace-nowrap">
                                        <span v-if="emp.comida_inicio || emp.comida_fin">
                                            {{ emp.comida_inicio || '--:--' }} – {{ emp.comida_fin || '--:--' }}
                                        </span>
                                        <span v-else class="text-gray-300">—</span>
                                    </td>
                                    <td class="px-4 py-4 text-center font-mono whitespace-nowrap">
                                        <span v-if="emp.salida" class="font-bold text-gray-900">{{ emp.salida }}</span>
                                        <span v-else class="text-gray-300">—</span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div v-if="emp.horas_netas" class="space-y-1">
                                            <span class="font-mono font-bold text-[#465FFF]">{{ emp.horas_netas }}</span>
                                            <span class="text-xs leading-4 text-gray-500 ml-1">finalizado</span>
                                        </div>
                                        <div v-else-if="liveShiftElapsed(emp)" class="space-y-1">
                                            <div class="flex items-center justify-between text-xs leading-4">
                                                <span class="font-mono font-semibold text-gray-800">{{ liveShiftElapsed(emp).label }}</span>
                                                <span class="text-xs leading-4 text-gray-500">{{ liveShiftElapsed(emp).pct }}%</span>
                                            </div>
                                            <div class="h-1.5 w-full rounded-full bg-gray-100 overflow-hidden">
                                                <div
                                                    class="h-full rounded-full transition-all"
                                                    :class="emp.estado === 'en_comida' ? 'bg-amber-400' : 'bg-emerald-500'"
                                                    :style="{ width: liveShiftElapsed(emp).pct + '%' }"
                                                ></div>
                                            </div>
                                        </div>
                                        <span v-else class="text-gray-300">—</span>
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap space-x-2 print:hidden">
                                        <button
                                            type="button"
                                            @click="openEmployeeProfile(emp.employee_id)"
                                            class="text-xs leading-4 font-semibold text-gray-500 hover:text-[#465FFF]"
                                        >
                                            Ficha
                                        </button>
                                        <button
                                            type="button"
                                            @click="openCellPunch(emp, hoyEnVivo.fecha || todayIso, emp)"
                                            class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2 py-1 text-xs leading-4 font-semibold text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF] transition-colors"
                                        >
                                            + Checada
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- PESTAÑA 2: HORAS POR SEMANA (MATRIZ LUN–DOM)              -->
                <!-- ========================================================= -->
                <div v-else-if="activeTab === 'semanal'" key="tab-semanal" class="checador-panel-enter">
                    <div class="px-6 py-4 bg-gray-50/60 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4 print:hidden">
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex rounded-xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs">
                                <button type="button" @click="changeWeek(reporteSemanal.semana_anterior)" class="px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">
                                    &larr; Anterior
                                </button>
                                <button type="button" @click="goCurrentWeek" class="px-4 py-2 border-x border-gray-200 text-xs font-semibold text-[#465FFF] bg-[#ECF3FF]/40 hover:bg-[#ECF3FF]">
                                    Esta semana
                                </button>
                                <button type="button" @click="changeWeek(reporteSemanal.semana_siguiente)" class="px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">
                                    Siguiente &rarr;
                                </button>
                            </div>
                            <input
                                v-model="semanaRef"
                                type="date"
                                @change="applyFilters"
                                class="h-10 rounded-xl border border-gray-200 bg-white px-4 text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15"
                            />
                            <span class="text-xs font-medium text-gray-600 ml-1">
                                {{ formatDateShort(reporteSemanal.semana_inicio) }} – {{ formatDateShort(reporteSemanal.semana_fin) }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a :href="exportUrl" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
                                Exportar CSV
                            </a>
                            <button type="button" @click="printReport" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                Imprimir / PDF
                            </button>
                        </div>
                    </div>

                    <div class="px-6 py-2 border-b border-gray-100 bg-white flex flex-wrap items-center justify-between gap-2 text-xs leading-4 text-gray-500 print:hidden">
                        <div class="flex flex-wrap items-center gap-4">
                            <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-gray-400"></span> Jornada completa (neta sin comida)</span>
                            <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-amber-500"></span> Falta salida</span>
                            <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-[#465FFF]"></span> Clic en día para agregar checada · Clic en nombre para ver ficha</span>
                        </div>
                    </div>

                    <div v-if="!filteredWeeklyEmployees.length" class="px-6 py-12 text-center text-sm text-gray-500">
                        Sin empleados para mostrar en esta semana.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full border-collapse text-sm leading-5 tabular-nums">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/75 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">
                                    <th class="px-6 py-4 text-left sticky left-0 bg-gray-50 z-10 min-w-[200px]">Colaborador</th>
                                    <th
                                        v-for="d in reporteSemanal.dias"
                                        :key="d.fecha"
                                        class="px-2 py-4 text-center whitespace-nowrap min-w-[94px]"
                                        :class="d.fecha === todayIso ? 'bg-[#ECF3FF]/70 text-[#465FFF]' : ''"
                                    >
                                        <span>{{ d.etiqueta }}</span>
                                        <span v-if="d.fecha === todayIso" class="block text-xs leading-4 font-bold tracking-widest mt-1">HOY</span>
                                    </th>
                                    <th class="px-4 py-4 text-center whitespace-nowrap">Brutas</th>
                                    <th class="px-4 py-4 text-center whitespace-nowrap">Comida</th>
                                    <th class="px-4 py-4 text-center whitespace-nowrap bg-[#ECF3FF]/50 text-[#465FFF]">Total Neto</th>
                                    <th class="px-4 py-4 text-center whitespace-nowrap">Días / Inc.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="emp in filteredWeeklyEmployees" :key="emp.employee_id" class="hover:bg-gray-50/60 transition-colors">
                                    <td class="px-6 py-4 sticky left-0 bg-white z-10 whitespace-nowrap border-r border-gray-100/80">
                                        <div class="flex items-center gap-2">
                                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#ECF3FF] text-xs leading-4 font-bold text-[#465FFF]">
                                                {{ initialsOf(emp.empleado) }}
                                            </div>
                                            <div class="min-w-0">
                                                <button
                                                    type="button"
                                                    @click="openEmployeeProfile(emp.employee_id)"
                                                    class="font-semibold text-gray-900 hover:text-[#465FFF] text-left block truncate max-w-[160px]"
                                                >
                                                    {{ emp.empleado }}
                                                </button>
                                                <span v-if="emp.puesto" class="text-xs leading-4 text-gray-500 block truncate max-w-[160px]">{{ emp.puesto }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td
                                        v-for="d in reporteSemanal.dias"
                                        :key="d.fecha"
                                        @click="openCellPunch(emp, d.fecha, emp.dias[d.fecha])"
                                        class="px-2 py-2 text-center whitespace-nowrap cursor-pointer align-middle"
                                        :class="d.fecha === todayIso ? 'bg-[#ECF3FF]/20' : ''"
                                        title="Clic para agregar checada faltante"
                                    >
                                        <div
                                            v-if="emp.dias[d.fecha]"
                                            class="rounded-lg px-2 py-2 transition-colors"
                                            :class="emp.dias[d.fecha].incompleta
                                                ? 'bg-amber-50/80 hover:bg-amber-100/70'
                                                : 'hover:bg-[#ECF3FF]/50'"
                                        >
                                            <span v-if="emp.dias[d.fecha].horas_netas" class="font-mono font-semibold text-gray-900 block">
                                                {{ emp.dias[d.fecha].horas_netas }}
                                            </span>
                                            <span v-else-if="emp.dias[d.fecha].incompleta" class="text-xs leading-4 font-semibold text-amber-800 block">
                                                Sin salida
                                            </span>
                                            <span v-if="emp.dias[d.fecha].entrada || emp.dias[d.fecha].salida" class="text-xs leading-4 font-mono text-gray-500 block mt-1">
                                                {{ emp.dias[d.fecha].entrada || '--:--' }}–{{ emp.dias[d.fecha].salida || '--:--' }}
                                            </span>
                                            <span v-if="emp.dias[d.fecha].minutos_comida > 0" class="text-xs leading-4 font-mono text-amber-700 block">
                                                -{{ emp.dias[d.fecha].minutos_comida }}m
                                            </span>
                                        </div>
                                        <div v-else class="group/empty rounded-lg hover:bg-[#ECF3FF]/40 py-2 transition-colors">
                                            <span class="text-gray-300 group-hover/empty:hidden">—</span>
                                            <span class="hidden group-hover/empty:inline text-xs leading-4 font-semibold text-[#465FFF]">+ Agregar</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center font-mono text-gray-600 whitespace-nowrap">{{ emp.horas_brutas }}</td>
                                    <td class="px-4 py-4 text-center font-mono whitespace-nowrap" :class="emp.minutos_comida > 0 ? 'text-amber-700' : 'text-gray-500'">
                                        {{ emp.minutos_comida > 0 ? '-' + emp.horas_comida : '0h 00m' }}
                                    </td>
                                    <td class="px-4 py-4 text-center whitespace-nowrap bg-[#ECF3FF]/35">
                                        <span class="font-mono font-bold text-sm text-[#465FFF] block">{{ emp.horas_netas }}</span>
                                        <span class="text-xs leading-4 font-mono text-gray-500">{{ Number(emp.horas_decimal).toFixed(2) }}h</span>
                                    </td>
                                    <td class="px-4 py-4 text-center whitespace-nowrap">
                                        <span class="font-semibold text-gray-800 block">{{ emp.dias_trabajados }}d</span>
                                        <div class="flex items-center justify-center gap-1 mt-1">
                                            <span v-if="emp.retardos > 0" class="px-2 py-1 rounded-full bg-rose-50 text-rose-700 text-xs leading-4 font-semibold">
                                                {{ emp.retardos }} ret
                                            </span>
                                            <span v-if="emp.dias_incompletos > 0" class="px-2 py-1 rounded-full bg-amber-50 text-amber-700 text-xs leading-4 font-semibold">
                                                {{ emp.dias_incompletos }} inc
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-gray-50/90 font-bold text-gray-800 border-t border-gray-200">
                                <tr>
                                    <td :colspan="(reporteSemanal.dias?.length || 7) + 1" class="px-6 py-4 text-right uppercase text-xs leading-4 tracking-wider text-gray-500">
                                        Total del Equipo
                                    </td>
                                    <td class="px-4 py-4 text-center font-mono text-gray-700">{{ reporteSemanal.totales?.horas_brutas }}</td>
                                    <td class="px-4 py-4 text-center font-mono text-amber-700">-{{ reporteSemanal.totales?.horas_comida }}</td>
                                    <td class="px-4 py-4 text-center font-mono text-[#465FFF] bg-[#ECF3FF]/60">
                                        <span class="text-sm block">{{ reporteSemanal.totales?.horas_netas }}</span>
                                        <span class="text-xs leading-4 font-normal text-gray-600">{{ Number(reporteSemanal.totales?.horas_decimal || 0).toFixed(2) }} hrs</span>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- PESTAÑA 3: CENTRO DE REPORTES (6 REPORTES + ANALÍTICA)    -->
                <!-- ========================================================= -->
                <div v-else-if="activeTab === 'reportes'" key="tab-reportes" class="checador-panel-enter divide-y divide-gray-100">
                    <!-- Barra de periodo + Selector 3x2 de reportes -->
                    <div class="p-6 bg-gray-50/60 space-y-4 print:hidden">
                        <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500 mr-1">Periodo:</span>
                                <button
                                    v-for="preset in [
                                        { key: 'hoy', label: 'Hoy' },
                                        { key: 'semana', label: 'Esta semana' },
                                        { key: 'quincena', label: 'Quincena actual' },
                                        { key: 'quincena_anterior', label: 'Quincena anterior' },
                                        { key: 'mes', label: 'Este mes' },
                                    ]"
                                    :key="preset.key"
                                    type="button"
                                    @click="setPeriodPreset(preset.key)"
                                    class="rounded-lg border border-gray-200 bg-white px-2 py-2 text-xs font-semibold text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF] transition-colors"
                                >
                                    {{ preset.label }}
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500 mb-1">Desde</label>
                                    <input v-model="fechaInicio" type="date" @change="applyFilters" class="w-full h-10 rounded-xl border border-gray-200 bg-white text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15" />
                                </div>
                                <div>
                                    <label class="block text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500 mb-1">Hasta</label>
                                    <input v-model="fechaFin" type="date" @change="applyFilters" class="w-full h-10 rounded-xl border border-gray-200 bg-white text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15" />
                                </div>
                                <div>
                                    <label class="block text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500 mb-1">Colaborador</label>
                                    <select v-model="employeeFilter" @change="applyFilters" class="w-full h-10 rounded-xl border border-gray-200 bg-white text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15">
                                        <option value="">Todos</option>
                                        <option v-for="e in employees" :key="e.id" :value="String(e.id)">{{ e.nombre }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Selector compacto de los 6 reportes (deja la tabla visible de inmediato) -->
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-200/70">
                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    v-for="rep in reportCatalog"
                                    :key="rep.key"
                                    type="button"
                                    @click="activeReport = rep.key"
                                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition-all border"
                                    :class="activeReport === rep.key
                                        ? 'border-[#465FFF] bg-[#465FFF] text-white shadow-theme-xs'
                                        : 'border-gray-200 bg-white text-gray-700 hover:border-gray-300 hover:text-gray-900'"
                                >
                                    <span>{{ rep.title }}</span>
                                    <span
                                        class="rounded-full px-2 py-1 text-xs font-bold tabular-nums"
                                        :class="activeReport === rep.key ? 'bg-white/20 text-white' : rep.accent"
                                    >
                                        {{ rep.count }}
                                    </span>
                                </button>
                            </div>

                            <button
                                v-if="periodAnalytics.topEmployees.length"
                                type="button"
                                @click="showAnalytics = !showAnalytics"
                                class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF] transition-colors"
                            >
                                <span>{{ showAnalytics ? 'Ocultar resumen visual' : 'Ver resumen visual' }}</span>
                            </button>
                        </div>

                        <!-- Analítica Visual del Periodo (superficie continua sin tarjetas anidadas) -->
                        <Transition name="checador-fade">
                        <div v-if="showAnalytics && periodAnalytics.topEmployees.length" class="grid grid-cols-1 xl:grid-cols-12 divide-y xl:divide-y-0 xl:divide-x divide-gray-200/70 pt-4 border-t border-gray-200/70">
                            <!-- Izquierda: Comparativo de Horas -->
                            <div class="xl:col-span-7 pb-4 xl:pb-0 xl:pr-6 space-y-4">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-sm font-semibold text-gray-900">Top Horas Trabajadas del Periodo</h3>
                                    <span class="text-xs leading-4 text-gray-500">Meta ref.: {{ periodAnalytics.targetHours }}h ({{ reportesPeriodo.dias_habiles || 0 }}d × 8h)</span>
                                </div>
                                <div class="space-y-2">
                                    <div v-for="emp in periodAnalytics.topEmployees" :key="emp.employee_id" class="space-y-1">
                                        <div class="flex items-center justify-between text-xs leading-4">
                                            <button
                                                type="button"
                                                @click="openEmployeeProfile(emp.employee_id)"
                                                class="font-semibold text-gray-800 hover:text-[#465FFF] truncate max-w-[220px]"
                                            >
                                                {{ emp.empleado }}
                                            </button>
                                            <div class="flex items-center gap-2 font-mono shrink-0">
                                                <span v-if="emp.horas_extra_decimal > 0" class="text-xs leading-4 font-semibold text-indigo-600">+{{ emp.horas_extra }} extra</span>
                                                <strong class="text-gray-900">{{ emp.horas_netas }}</strong>
                                            </div>
                                        </div>
                                        <div class="h-2 w-full rounded-full bg-gray-200/70 overflow-hidden">
                                            <div
                                                class="h-full rounded-full transition-all"
                                                :class="emp.horas_extra_decimal > 0 ? 'bg-indigo-600' : 'bg-[#465FFF]'"
                                                :style="{ width: emp.pct + '%' }"
                                            ></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Derecha: Distribución de Asistencia y Extra -->
                            <div class="xl:col-span-5 pt-4 xl:pt-0 xl:pl-6 flex flex-col justify-between gap-4">
                                <div>
                                    <div class="flex items-center justify-between">
                                        <h3 class="text-sm font-semibold text-gray-900">Distribución de Asistencia</h3>
                                        <span class="text-xs leading-4 font-semibold text-emerald-700">{{ periodAnalytics.avgPunctuality }}% puntualidad</span>
                                    </div>
                                    <div class="mt-4 h-2 w-full rounded-full bg-gray-200/70 overflow-hidden flex">
                                        <div v-if="periodAnalytics.puntualPct > 0" class="h-full bg-emerald-500" :style="{ width: periodAnalytics.puntualPct + '%' }" title="Puntuales"></div>
                                        <div v-if="periodAnalytics.retardoPct > 0" class="h-full bg-amber-400" :style="{ width: periodAnalytics.retardoPct + '%' }" title="Retardos"></div>
                                        <div v-if="periodAnalytics.faltaPct > 0" class="h-full bg-rose-500" :style="{ width: periodAnalytics.faltaPct + '%' }" title="Faltas"></div>
                                    </div>
                                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs leading-4 text-gray-600">
                                        <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-emerald-500"></span> Puntuales: <strong>{{ periodAnalytics.puntuales }}</strong></span>
                                        <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-amber-400"></span> Retardos: <strong>{{ periodAnalytics.retardos }}</strong></span>
                                        <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-rose-500"></span> Faltas: <strong>{{ periodAnalytics.faltas }}</strong></span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-3 divide-x divide-gray-200/70 pt-4 border-t border-gray-200/70 text-center">
                                    <div class="px-2">
                                        <span class="block text-xs leading-4 text-gray-500 font-medium">Horas Extra</span>
                                        <span class="font-mono text-sm font-semibold text-indigo-700">{{ kpis.horasExtraPeriodo }}</span>
                                    </div>
                                    <div class="px-2">
                                        <span class="block text-xs leading-4 text-gray-500 font-medium">Comida &gt;60m</span>
                                        <span class="font-mono text-sm font-semibold" :class="kpis.comidasExcedidas > 0 ? 'text-amber-700' : 'text-gray-700'">{{ kpis.comidasExcedidas }}</span>
                                    </div>
                                    <div class="px-2">
                                        <span class="block text-xs leading-4 text-gray-500 font-medium">Sin Salida</span>
                                        <span class="font-mono text-sm font-semibold" :class="kpis.totalIncompletas > 0 ? 'text-amber-700' : 'text-emerald-700'">{{ kpis.totalIncompletas }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </Transition>
                    </div>

                    <!-- Cabecera del reporte activo -->
                    <div class="px-6 py-4 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                        <div>
                            <h2 class="text-base leading-6 font-semibold text-gray-900">{{ activeReportMeta.title }}</h2>
                            <p class="text-xs text-gray-500 mt-1">
                                Del <strong class="font-mono text-gray-800">{{ fechaInicio }}</strong> al <strong class="font-mono text-gray-800">{{ fechaFin }}</strong>
                                <span v-if="activeReport === 'nomina' || activeReport === 'incidencias'" class="text-gray-500">
                                    · {{ reportesPeriodo.dias_habiles || 0 }} días hábiles (Lun–Vie)
                                </span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <div v-if="activeReport === 'incidencias'" class="inline-flex rounded-xl bg-gray-100 p-1 text-xs font-semibold mr-1">
                                <button
                                    v-for="f in [
                                        { key: 'todos', label: 'Todas' },
                                        { key: 'sin_salida', label: 'Sin salida' },
                                        { key: 'falta', label: 'Faltas' },
                                    ]"
                                    :key="f.key"
                                    type="button"
                                    @click="incidentFilter = f.key"
                                    class="px-2 py-1 rounded-lg transition-all"
                                    :class="incidentFilter === f.key ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-500 hover:text-gray-800'"
                                >
                                    {{ f.label }}
                                </button>
                            </div>
                            <a :href="exportUrl" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition-colors">
                                Descargar CSV (Excel)
                            </a>
                            <button type="button" @click="printReport" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors">
                                Imprimir / PDF
                            </button>
                        </div>
                    </div>

                    <!-- REPORTE 1: NÓMINA CONSOLIDADA -->
                    <div v-if="activeReport === 'nomina'">
                        <div v-if="!filteredNomina.length" class="px-6 py-12 text-center text-sm text-gray-500">
                            No hay datos de nómina para este filtro.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-sm leading-5 tabular-nums">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-6 py-4 text-left">Colaborador</th>
                                        <th class="px-4 py-4 text-center">Días</th>
                                        <th class="px-4 py-4 text-center">Faltas</th>
                                        <th class="px-4 py-4 text-center">Retardos</th>
                                        <th class="px-4 py-4 text-center">Sin Salida</th>
                                        <th class="px-4 py-4 text-center">Regulares</th>
                                        <th class="px-4 py-4 text-center">Extra (&gt;8h)</th>
                                        <th class="px-4 py-4 text-center">Comida</th>
                                        <th class="px-4 py-4 text-center bg-[#ECF3FF]/50 text-[#465FFF]">Horas Netas</th>
                                        <th class="px-4 py-4 text-center">Puntualidad</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="r in filteredNomina" :key="r.employee_id" class="hover:bg-gray-50/70 transition-colors">
                                        <td class="px-6 py-4">
                                            <button type="button" @click="openEmployeeProfile(r.employee_id)" class="font-semibold text-gray-900 hover:text-[#465FFF] text-left block">
                                                {{ r.empleado }}
                                            </button>
                                            <span v-if="r.puesto" class="text-xs leading-4 text-gray-500">{{ r.puesto }}</span>
                                        </td>
                                        <td class="px-4 py-4 text-center font-bold text-gray-900 tabular-nums">{{ r.dias_trabajados }}</td>
                                        <td class="px-4 py-4 text-center tabular-nums">
                                            <span v-if="r.faltas > 0" class="inline-flex rounded-full bg-rose-50 px-2 py-1 font-semibold text-rose-700">{{ r.faltas }}</span>
                                            <span v-else class="text-gray-500">0</span>
                                        </td>
                                        <td class="px-4 py-4 text-center tabular-nums">
                                            <template v-if="r.retardos > 0">
                                                <span class="font-semibold text-rose-600">{{ r.retardos }}</span>
                                                <span class="block text-xs leading-4 text-gray-500">{{ r.minutos_retardo }}m</span>
                                            </template>
                                            <span v-else class="text-gray-500">0</span>
                                        </td>
                                        <td class="px-4 py-4 text-center tabular-nums">
                                            <span v-if="r.incompletas > 0" class="inline-flex rounded-full bg-amber-50 px-2 py-1 font-semibold text-amber-700">{{ r.incompletas }}</span>
                                            <span v-else class="text-gray-500">0</span>
                                        </td>
                                        <td class="px-4 py-4 text-center font-mono text-gray-700">{{ r.horas_regulares }}</td>
                                        <td class="px-4 py-4 text-center font-mono">
                                            <span v-if="r.horas_extra_decimal > 0" class="inline-flex rounded-full bg-indigo-50 px-2 py-1 font-semibold text-indigo-700">
                                                +{{ r.horas_extra }}
                                            </span>
                                            <span v-else class="text-gray-500">0h 00m</span>
                                        </td>
                                        <td class="px-4 py-4 text-center font-mono text-amber-700">-{{ r.horas_comida }}</td>
                                        <td class="px-4 py-4 text-center bg-[#ECF3FF]/35 whitespace-nowrap">
                                            <span class="font-mono font-bold text-sm text-[#465FFF] block">{{ r.horas_netas }}</span>
                                            <span class="text-xs leading-4 font-mono text-gray-500">{{ Number(r.horas_decimal).toFixed(2) }}h · {{ Number(r.promedio_dia).toFixed(1) }}h/d</span>
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <span
                                                class="inline-flex rounded-full px-2 py-1 text-xs leading-4 font-semibold"
                                                :class="r.puntualidad_pct >= 90 ? 'bg-emerald-50 text-emerald-700' : (r.puntualidad_pct >= 75 ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700')"
                                            >
                                                {{ r.puntualidad_pct }}%
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot class="bg-gray-50/90 font-bold text-gray-800 border-t border-gray-200">
                                    <tr>
                                        <td class="px-6 py-4 uppercase text-xs leading-4 tracking-wider text-gray-500">Totales del Periodo</td>
                                        <td class="px-4 py-4 text-center tabular-nums">{{ reportesPeriodo.nomina_totales?.dias_trabajados || 0 }}</td>
                                        <td class="px-4 py-4 text-center tabular-nums text-rose-600">{{ reportesPeriodo.nomina_totales?.faltas || 0 }}</td>
                                        <td class="px-4 py-4 text-center tabular-nums text-rose-600">
                                            {{ reportesPeriodo.nomina_totales?.retardos || 0 }}
                                            <span class="block text-xs leading-4 font-normal text-gray-500">{{ reportesPeriodo.nomina_totales?.minutos_retardo || 0 }}m</span>
                                        </td>
                                        <td class="px-4 py-4 text-center tabular-nums text-amber-700">{{ reportesPeriodo.nomina_totales?.incompletas || 0 }}</td>
                                        <td class="px-4 py-4 text-center font-mono text-gray-700">{{ reportesPeriodo.nomina_totales?.horas_regulares || '0h 00m' }}</td>
                                        <td class="px-4 py-4 text-center font-mono text-indigo-700">{{ reportesPeriodo.nomina_totales?.horas_extra || '0h 00m' }}</td>
                                        <td class="px-4 py-4 text-center font-mono text-amber-700">-{{ reportesPeriodo.nomina_totales?.horas_comida || '0h 00m' }}</td>
                                        <td class="px-4 py-4 text-center font-mono text-[#465FFF] bg-[#ECF3FF]/60">
                                            <span class="text-sm block">{{ reportesPeriodo.nomina_totales?.horas_netas || '0h 00m' }}</span>
                                            <span class="text-xs leading-4 font-normal text-gray-600">{{ Number(reportesPeriodo.nomina_totales?.horas_decimal || 0).toFixed(2) }} hrs</span>
                                        </td>
                                        <td class="px-4 py-4 text-center text-xs leading-4 text-gray-500">{{ periodAnalytics.avgPunctuality }}%</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- REPORTE 2: HORAS EXTRA Y COMIDAS -->
                    <div v-else-if="activeReport === 'extras'">
                        <div v-if="!filteredExtras.length" class="px-6 py-12 text-center">
                            <p class="text-sm font-semibold text-gray-700">Sin horas extra ni comidas excedidas</p>
                            <p class="text-xs text-gray-500 mt-1">Todas las jornadas del periodo se mantuvieron dentro de 8 horas y comida de 60 min.</p>
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-sm leading-5 tabular-nums">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-6 py-4 text-left">Fecha</th>
                                        <th class="px-4 py-4 text-left">Colaborador</th>
                                        <th class="px-4 py-4 text-center">Horario</th>
                                        <th class="px-4 py-4 text-center">Horas Netas</th>
                                        <th class="px-4 py-4 text-center">Tiempo Extra (&gt;8h)</th>
                                        <th class="px-6 py-4 text-right">Comida (&gt;60m)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="(e, idx) in filteredExtras" :key="idx" class="hover:bg-gray-50/70">
                                        <td class="px-6 py-4 font-mono text-gray-600 whitespace-nowrap">{{ e.fecha }}</td>
                                        <td class="px-4 py-4">
                                            <button type="button" @click="openEmployeeProfile(e.employee_id)" class="font-semibold text-gray-900 hover:text-[#465FFF] text-left block">
                                                {{ e.empleado }}
                                            </button>
                                            <span v-if="e.puesto" class="text-xs leading-4 text-gray-500">{{ e.puesto }}</span>
                                        </td>
                                        <td class="px-4 py-4 text-center font-mono text-gray-600">{{ e.entrada }} – {{ e.salida }}</td>
                                        <td class="px-4 py-4 text-center font-mono font-bold text-gray-900">{{ e.horas_netas }}</td>
                                        <td class="px-4 py-4 text-center">
                                            <span v-if="e.minutos_extra > 0" class="inline-flex rounded-full bg-indigo-50 px-2 py-1 font-mono font-bold text-indigo-700">
                                                +{{ e.horas_extra }}
                                            </span>
                                            <span v-else class="text-gray-300">—</span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <span v-if="e.exceso_comida > 0" class="inline-flex rounded-full bg-amber-50 px-2 py-1 font-mono font-bold text-amber-800">
                                                {{ e.minutos_comida }}m (+{{ e.exceso_comida }}m)
                                            </span>
                                            <span v-else class="font-mono text-gray-500">{{ e.minutos_comida }}m</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- REPORTE 3: RETARDOS Y PUNTUALIDAD -->
                    <div v-else-if="activeReport === 'retardos'">
                        <div v-if="!filteredRetardos.length" class="px-6 py-12 text-center">
                            <p class="text-sm font-semibold text-emerald-700">Sin retardos en este periodo</p>
                            <p class="text-xs text-gray-500 mt-1">Todas las entradas registradas estuvieron dentro de la tolerancia.</p>
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-sm leading-5 tabular-nums">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-6 py-4 text-left">Fecha</th>
                                        <th class="px-4 py-4 text-left">Colaborador</th>
                                        <th class="px-4 py-4 text-center">Horario Programado</th>
                                        <th class="px-4 py-4 text-center">Hora de Entrada</th>
                                        <th class="px-6 py-4 text-right">Minutos de Retardo</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="(r, idx) in filteredRetardos" :key="idx" class="hover:bg-gray-50/70">
                                        <td class="px-6 py-4 font-mono text-gray-600">{{ r.fecha }}</td>
                                        <td class="px-4 py-4">
                                            <button type="button" @click="openEmployeeProfile(r.employee_id)" class="font-semibold text-gray-900 hover:text-[#465FFF] text-left block">
                                                {{ r.empleado }}
                                            </button>
                                            <span v-if="r.puesto" class="text-xs leading-4 text-gray-500">{{ r.puesto }}</span>
                                        </td>
                                        <td class="px-4 py-4 text-center font-mono text-gray-600">{{ r.hora_programada }}</td>
                                        <td class="px-4 py-4 text-center font-mono font-bold text-gray-900">{{ r.hora_entrada }}</td>
                                        <td class="px-6 py-4 text-right">
                                            <span class="inline-flex rounded-full bg-rose-50 px-2 py-1 font-mono font-bold text-rose-700">
                                                +{{ r.minutos_retardo }} min
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- REPORTE 4: FALTAS Y JORNADAS SIN SALIDA -->
                    <div v-else-if="activeReport === 'incidencias'">
                        <div v-if="!filteredIncidencias.length" class="px-6 py-12 text-center">
                            <p class="text-sm font-semibold text-emerald-700">Sin incidencias pendientes</p>
                            <p class="text-xs text-gray-500 mt-1">No hay faltas ni jornadas abiertas en el periodo consultado.</p>
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-sm leading-5 tabular-nums">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-6 py-4 text-left">Fecha</th>
                                        <th class="px-4 py-4 text-left">Colaborador</th>
                                        <th class="px-4 py-4 text-center">Incidencia</th>
                                        <th class="px-4 py-4 text-left">Detalle</th>
                                        <th class="px-6 py-4 text-right print:hidden">Resolver</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="(inc, idx) in filteredIncidencias" :key="idx" class="hover:bg-gray-50/70">
                                        <td class="px-6 py-4 font-mono text-gray-600 whitespace-nowrap">{{ inc.fecha }}</td>
                                        <td class="px-4 py-4">
                                            <button type="button" @click="openEmployeeProfile(inc.employee_id)" class="font-semibold text-gray-900 hover:text-[#465FFF] text-left block">
                                                {{ inc.empleado }}
                                            </button>
                                            <span v-if="inc.puesto" class="text-xs leading-4 text-gray-500">{{ inc.puesto }}</span>
                                        </td>
                                        <td class="px-4 py-4 text-center whitespace-nowrap">
                                            <span
                                                class="inline-flex rounded-full px-2 py-1 text-xs leading-4 font-semibold"
                                                :class="inc.tipo === 'sin_salida' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700'"
                                            >
                                                {{ inc.tipo_label }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-4 text-gray-600">{{ inc.detalle }}</td>
                                        <td class="px-6 py-4 text-right whitespace-nowrap print:hidden">
                                            <button
                                                type="button"
                                                @click="openAddPunch({ employee_id: inc.employee_id, fecha: inc.fecha, tipo: inc.tipo === 'sin_salida' ? 'salida' : 'entrada' })"
                                                class="inline-flex items-center rounded-lg border border-[#465FFF]/30 bg-[#ECF3FF] px-2 py-1 text-xs leading-4 font-semibold text-[#465FFF] hover:bg-[#DDE9FF]"
                                            >
                                                {{ inc.tipo === 'sin_salida' ? '+ Agregar Salida' : '+ Agregar Entrada' }}
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- REPORTE 5: ASISTENCIA DIARIA CON FOTOS -->
                    <div v-else-if="activeReport === 'resumen_diario'">
                        <div v-if="!filteredResumenDiario.length" class="px-6 py-12 text-center text-sm text-gray-500">
                            No hay jornadas registradas en este periodo.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-sm leading-5 tabular-nums">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-6 py-4 text-left">Fecha</th>
                                        <th class="px-4 py-4 text-left">Colaborador</th>
                                        <th class="px-4 py-4 text-center">Entrada</th>
                                        <th class="px-4 py-4 text-center">Comida</th>
                                        <th class="px-4 py-4 text-center">Salida</th>
                                        <th class="px-4 py-4 text-center">Horas Netas</th>
                                        <th class="px-4 py-4 text-center">Estatus</th>
                                        <th class="px-4 py-4 text-left print:hidden">Fotos</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="row in filteredResumenDiario" :key="row.key" class="hover:bg-gray-50/70">
                                        <td class="px-6 py-4 font-mono text-gray-600 whitespace-nowrap">{{ row.fecha }}</td>
                                        <td class="px-4 py-4">
                                            <button type="button" @click="openEmployeeProfile(row.employee_id)" class="font-semibold text-gray-900 hover:text-[#465FFF] text-left block">
                                                {{ row.empleado }}
                                            </button>
                                            <span v-if="row.puesto" class="text-xs leading-4 text-gray-500">{{ row.puesto }}</span>
                                        </td>
                                        <td class="px-4 py-4 text-center font-mono font-bold text-emerald-700">{{ row.entrada || '—' }}</td>
                                        <td class="px-4 py-4 text-center font-mono text-gray-600">
                                            <span v-if="row.comida_inicio || row.comida_fin">{{ row.comida_inicio || '--:--' }} – {{ row.comida_fin || '--:--' }}</span>
                                            <span v-else class="text-gray-300">—</span>
                                        </td>
                                        <td class="px-4 py-4 text-center font-mono font-bold text-gray-800">{{ row.salida || '—' }}</td>
                                        <td class="px-4 py-4 text-center font-mono font-bold text-[#465FFF]">{{ row.horas_netas || '—' }}</td>
                                        <td class="px-4 py-4 text-center whitespace-nowrap">
                                            <span v-if="row.es_retardo" class="inline-flex px-2 py-1 rounded-full bg-rose-50 text-rose-700 font-semibold text-xs leading-4">
                                                Retardo +{{ row.minutos_retardo }}m
                                            </span>
                                            <span v-else-if="row.entrada" class="inline-flex px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-xs leading-4">
                                                Puntual
                                            </span>
                                            <span v-else class="text-gray-300">—</span>
                                        </td>
                                        <td class="px-4 py-4 print:hidden">
                                            <div v-if="row.fotos?.length" class="flex items-center gap-2">
                                                <button
                                                    v-for="f in row.fotos"
                                                    :key="f.id"
                                                    type="button"
                                                    @click="lightboxPhoto = { src: '/storage/' + f.path, title: `${row.empleado} — ${f.tipo} (${row.fecha} ${f.hora})` }"
                                                    class="h-10 w-9 rounded-lg overflow-hidden border border-gray-200 hover:border-[#465FFF] shrink-0"
                                                    :title="`${f.tipo} ${f.hora}`"
                                                >
                                                    <img :src="'/storage/' + f.path" :alt="f.tipo" class="h-full w-full object-cover" />
                                                </button>
                                            </div>
                                            <span v-else class="text-xs leading-4 text-gray-500">Sin foto</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- REPORTE 6: BITÁCORA COMPLETA -->
                    <div v-else>
                        <div v-if="!filteredAttendances.length" class="px-6 py-12 text-center text-sm text-gray-500">
                            No hay movimientos registrados en este periodo.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-sm leading-5 tabular-nums">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-6 py-4 text-left print:hidden">Evidencia</th>
                                        <th class="px-4 py-4 text-left">Fecha y Hora</th>
                                        <th class="px-4 py-4 text-left">Colaborador</th>
                                        <th class="px-4 py-4 text-center">Movimiento</th>
                                        <th class="px-6 py-4 text-right print:hidden">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="att in filteredAttendances" :key="att.id" class="hover:bg-gray-50/70">
                                        <td class="px-6 py-2 print:hidden">
                                            <button
                                                v-if="att.foto_path"
                                                type="button"
                                                @click="lightboxPhoto = { src: '/storage/' + att.foto_path, title: `${att.empleado} — ${att.tipo_label} (${att.fecha} ${att.hora})` }"
                                                class="h-10 w-10 rounded-xl overflow-hidden border border-gray-200 hover:border-[#465FFF]"
                                            >
                                                <img :src="'/storage/' + att.foto_path" :alt="att.empleado" class="h-full w-full object-cover" />
                                            </button>
                                            <span v-else class="inline-flex px-2 py-1 rounded-lg bg-gray-100 text-gray-600 text-xs leading-4 font-semibold">
                                                {{ att.notas || 'Manual' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 font-mono text-gray-700 whitespace-nowrap">
                                            <span class="text-gray-500">{{ att.fecha }}</span>
                                            <strong class="ml-2 text-gray-900">{{ att.hora }}</strong>
                                        </td>
                                        <td class="px-4 py-2">
                                            <button type="button" @click="openEmployeeProfile(att.employee_id)" class="font-semibold text-gray-900 hover:text-[#465FFF] text-left block">
                                                {{ att.empleado }}
                                            </button>
                                            <span v-if="att.puesto" class="text-xs leading-4 text-gray-500">{{ att.puesto }}</span>
                                        </td>
                                        <td class="px-4 py-2 text-center whitespace-nowrap">
                                            <span class="inline-flex px-2 py-1 rounded-full border text-xs leading-4 font-semibold" :class="tipoBadgeClass(att.tipo)">
                                                {{ att.tipo_label }}
                                            </span>
                                            <span v-if="att.es_retardo" class="ml-2 text-xs leading-4 font-semibold text-rose-600">+{{ att.minutos_retardo }}m</span>
                                        </td>
                                        <td class="px-6 py-2 text-right whitespace-nowrap print:hidden">
                                            <button type="button" @click="deleteAttendance(att)" class="text-xs font-semibold text-rose-600 hover:underline">
                                                Eliminar
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- PESTAÑA 4: PERSONAL Y PINS                                -->
                <!-- ========================================================= -->
                <div v-else key="tab-personal" class="checador-panel-enter">
                    <div v-if="!filteredEmployees.length" class="px-6 py-12 text-center space-y-4">
                        <p class="text-sm font-semibold text-gray-700">No hay empleados para mostrar</p>
                        <button type="button" @click="openCreateEmployee" class="inline-flex px-4 py-2 rounded-xl bg-[#465FFF] text-white text-xs font-semibold">
                            + Agregar Empleado
                        </button>
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full border-collapse text-sm leading-5 tabular-nums">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/75 text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">
                                    <th class="px-6 py-4 text-left">Colaborador</th>
                                    <th class="px-4 py-4 text-left">Puesto</th>
                                    <th class="px-4 py-4 text-center">PIN Acceso</th>
                                    <th class="px-4 py-4 text-center">Horario Entrada</th>
                                    <th class="px-4 py-4 text-center">Estado</th>
                                    <th class="px-6 py-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="emp in filteredEmployees" :key="emp.id" class="hover:bg-gray-50/70">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs leading-4 font-bold" :class="emp.activo ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'">
                                                {{ initialsOf(emp.nombre) }}
                                            </div>
                                            <button type="button" @click="openEmployeeProfile(emp.id)" class="font-semibold text-gray-900 hover:text-[#465FFF]">
                                                {{ emp.nombre }}
                                            </button>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-gray-600">{{ emp.puesto || '—' }}</td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex items-center gap-2 rounded-lg bg-gray-50 border border-gray-200 px-2 py-1 font-mono">
                                            <strong class="text-gray-800 tracking-widest">{{ revealedPins[emp.id] ? emp.pin : '••••' }}</strong>
                                            <button type="button" @click="revealedPins[emp.id] = !revealedPins[emp.id]" class="font-sans text-xs leading-4 font-semibold text-[#465FFF] hover:underline">
                                                {{ revealedPins[emp.id] ? 'Ocultar' : 'Ver' }}
                                            </button>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center whitespace-nowrap">
                                        <span class="font-mono font-semibold text-gray-800">{{ emp.hora_entrada || 'Libre' }}</span>
                                        <span v-if="emp.hora_entrada" class="ml-2 text-xs leading-4 text-gray-500">(+{{ emp.tolerancia_minutos }}m)</span>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <button
                                            type="button"
                                            @click="toggleEmployeeActive(emp)"
                                            class="inline-flex items-center gap-2 px-2 py-1 rounded-full text-xs leading-4 font-semibold transition-colors"
                                            :class="emp.activo ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-gray-100 text-gray-500 hover:bg-gray-200'"
                                            title="Clic para activar o desactivar"
                                        >
                                            <span class="size-1.5 rounded-full" :class="emp.activo ? 'bg-emerald-500' : 'bg-gray-400'"></span>
                                            {{ emp.activo ? 'Activo' : 'Inactivo' }}
                                        </button>
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap space-x-4">
                                        <button type="button" @click="openEmployeeProfile(emp.id)" class="font-semibold text-gray-600 hover:text-[#465FFF]">Ficha</button>
                                        <button type="button" @click="openEditEmployee(emp)" class="font-semibold text-[#465FFF] hover:underline">Editar</button>
                                        <button type="button" @click="deleteEmployee(emp)" class="font-semibold text-rose-600 hover:underline">Eliminar</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- PIE DE FIRMAS SOLO PARA IMPRESIÓN / PDF -->
            <div class="hidden print:grid grid-cols-2 gap-12 pt-12 text-center text-xs text-gray-600">
                <div class="border-t border-gray-400 pt-2">
                    <p class="font-bold text-gray-900">Elaboró / Recursos Humanos</p>
                    <p>Nombre y firma</p>
                </div>
                <div class="border-t border-gray-400 pt-2">
                    <p class="font-bold text-gray-900">Autorizó / Dirección</p>
                    <p>Nombre y firma</p>
                </div>
            </div>
        </div>

        <!-- DRAWER LATERAL: FICHA INDIVIDUAL DEL COLABORADOR -->
        <Transition name="checador-drawer">
        <div v-if="selectedProfile" class="fixed inset-0 z-50 flex justify-end bg-gray-900/40 backdrop-blur-sm print:hidden" @click.self="closeEmployeeProfile">
            <div class="checador-drawer-panel w-full max-w-xl bg-white/95 backdrop-blur-xl h-full shadow-[0_24px_48px_-12px_rgba(16,24,40,0.24)] border-l border-gray-200/80 flex flex-col overflow-hidden">
                <!-- Header de Ficha -->
                <div class="sticky top-0 z-10 px-6 py-6 bg-white/90 backdrop-blur-md border-b border-gray-200/70 flex items-start justify-between gap-4">
                    <div class="flex items-center gap-4 min-w-0">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#ECF3FF] text-sm font-bold text-[#465FFF]">
                            {{ initialsOf(selectedProfile.employee.nombre) }}
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base leading-6 font-semibold text-gray-900 truncate">{{ selectedProfile.employee.nombre }}</h3>
                            <p class="text-xs text-gray-500">
                                {{ selectedProfile.employee.puesto || 'Sin puesto' }}
                                · Entrada {{ selectedProfile.employee.hora_entrada || 'Libre' }}
                                <span v-if="selectedProfile.employee.hora_entrada">(±{{ selectedProfile.employee.tolerancia_minutos }}m)</span>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="closeEmployeeProfile" class="text-gray-500 hover:text-gray-700 text-2xl font-bold leading-none">&times;</button>
                </div>

                <!-- Contenido scrollable -->
                <div class="flex-1 overflow-y-auto p-6 space-y-6">
                    <!-- Acciones rápidas de la ficha -->
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="openAddPunch({ employee_id: selectedProfile.employee.id, fecha: todayIso })"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#465FFF] px-4 py-2 text-xs font-semibold text-white hover:bg-[#3641F5]"
                        >
                            + Registrar Checada
                        </button>
                        <a
                            :href="buildExportUrl('resumen_diario', selectedProfile.employee.id)"
                            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            Exportar CSV Individual
                        </a>
                        <button
                            type="button"
                            @click="openEditEmployee(selectedProfile.employee)"
                            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            Editar Datos
                        </button>
                    </div>

                    <!-- 4 métricas individuales en banda continua sin tarjetas redundantes -->
                    <div v-if="selectedProfile.nominaRow" class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 border-y border-gray-100 -mx-6 px-2">
                        <div class="p-4">
                            <span class="text-xs leading-4 font-medium text-gray-500 block">Horas Netas</span>
                            <span class="font-mono text-base leading-6 font-bold text-[#465FFF] block mt-1">{{ selectedProfile.nominaRow.horas_netas }}</span>
                            <span v-if="selectedProfile.nominaRow.horas_extra_decimal > 0" class="block text-xs leading-4 font-mono text-indigo-600">+{{ selectedProfile.nominaRow.horas_extra }}</span>
                        </div>
                        <div class="p-4">
                            <span class="text-xs leading-4 font-medium text-gray-500 block">Días / Faltas</span>
                            <span class="text-base leading-6 font-semibold text-gray-900 block mt-1">{{ selectedProfile.nominaRow.dias_trabajados }}d</span>
                            <span class="block text-xs leading-4" :class="selectedProfile.nominaRow.faltas > 0 ? 'text-rose-600 font-semibold' : 'text-gray-500'">
                                {{ selectedProfile.nominaRow.faltas }} faltas
                            </span>
                        </div>
                        <div class="p-4">
                            <span class="text-xs leading-4 font-medium text-gray-500 block">Retardos</span>
                            <span class="text-base leading-6 font-semibold block mt-1" :class="selectedProfile.nominaRow.retardos > 0 ? 'text-rose-600' : 'text-gray-900'">{{ selectedProfile.nominaRow.retardos }}</span>
                            <span class="block text-xs leading-4 text-gray-500">{{ selectedProfile.nominaRow.minutos_retardo }} min</span>
                        </div>
                        <div class="p-4">
                            <span class="text-xs leading-4 font-medium text-gray-500 block">Puntualidad</span>
                            <span class="text-base leading-6 font-semibold text-emerald-700 block mt-1">{{ selectedProfile.nominaRow.puntualidad_pct }}%</span>
                            <span class="block text-xs leading-4 text-gray-500">{{ selectedProfile.nominaRow.promedio_dia }}h/día</span>
                        </div>
                    </div>

                    <!-- Historial diario continuo con divisores hairlines -->
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Jornadas del Periodo ({{ fechaInicio }} – {{ fechaFin }})
                            </h4>
                            <span class="text-xs leading-4 text-gray-500">{{ selectedProfile.dailyRows.length }} días</span>
                        </div>

                        <div v-if="!selectedProfile.dailyRows.length" class="py-8 text-center text-sm text-gray-500">
                            Sin registros en el periodo seleccionado.
                        </div>

                        <div v-else class="divide-y divide-gray-100 border-t border-gray-100 -mx-6">
                            <div
                                v-for="row in selectedProfile.dailyRows"
                                :key="row.key"
                                class="px-6 py-4 space-y-2 hover:bg-gray-50/60 transition-colors"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-sm font-semibold text-gray-900">{{ row.fecha }}</span>
                                        <span v-if="row.es_retardo" class="rounded-full bg-rose-50 px-2 py-1 text-xs leading-4 font-semibold text-rose-700">
                                            Retardo +{{ row.minutos_retardo }}m
                                        </span>
                                        <span v-else-if="row.incompleta" class="rounded-full bg-amber-50 px-2 py-1 text-xs leading-4 font-semibold text-amber-800">
                                            Sin salida
                                        </span>
                                        <span v-else class="rounded-full bg-emerald-50 px-2 py-1 text-xs leading-4 font-semibold text-emerald-700">
                                            Completa
                                        </span>
                                    </div>
                                    <span class="font-mono text-sm font-bold text-[#465FFF]">{{ row.horas_netas || '—' }}</span>
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs leading-4 py-2 font-mono">
                                    <div><span class="block font-sans text-gray-500">Entrada</span><strong class="text-gray-900">{{ row.entrada || '—' }}</strong></div>
                                    <div><span class="block font-sans text-gray-500">Comida</span><span class="text-gray-700">{{ row.comida_inicio || '—' }}</span></div>
                                    <div><span class="block font-sans text-gray-500">Regreso</span><span class="text-gray-700">{{ row.comida_fin || '—' }}</span></div>
                                    <div><span class="block font-sans text-gray-500">Salida</span><strong class="text-gray-900">{{ row.salida || '—' }}</strong></div>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <div v-if="row.fotos?.length" class="flex items-center gap-2">
                                        <button
                                            v-for="f in row.fotos"
                                            :key="f.id"
                                            type="button"
                                            @click="lightboxPhoto = { src: '/storage/' + f.path, title: `${row.empleado} — ${f.tipo} (${row.fecha} ${f.hora})` }"
                                            class="h-10 w-10 rounded-lg overflow-hidden ring-1 ring-gray-200 hover:ring-[#465FFF] transition-all"
                                        >
                                            <img :src="'/storage/' + f.path" :alt="f.tipo" class="h-full w-full object-cover" />
                                        </button>
                                    </div>
                                    <span v-else class="text-xs leading-4 text-gray-500">Sin fotos</span>
                                    <button
                                        type="button"
                                        @click="openCellPunch({ employee_id: selectedProfile.employee.id }, row.fecha, row)"
                                        class="text-xs leading-4 font-semibold text-[#465FFF] hover:underline"
                                    >
                                        + Completar checada
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Incidencias del colaborador en el periodo -->
                    <div v-if="selectedProfile.incidents.length" class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-amber-700">
                            Incidencias Pendientes ({{ selectedProfile.incidents.length }})
                        </h4>
                        <div class="space-y-2">
                            <div
                                v-for="(inc, idx) in selectedProfile.incidents"
                                :key="idx"
                                class="rounded-xl border border-amber-200 bg-amber-50/60 px-4 py-2 flex items-center justify-between gap-2 text-xs"
                            >
                                <div>
                                    <span class="font-mono font-bold text-gray-900">{{ inc.fecha }}</span>
                                    <span class="ml-2 font-semibold text-amber-900">{{ inc.tipo_label }}</span>
                                </div>
                                <button
                                    type="button"
                                    @click="openAddPunch({ employee_id: inc.employee_id, fecha: inc.fecha, tipo: inc.tipo === 'sin_salida' ? 'salida' : 'entrada' })"
                                    class="text-xs leading-4 font-semibold text-[#465FFF] hover:underline shrink-0"
                                >
                                    Resolver
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </Transition>

        <!-- MODAL AGREGAR CHECADA MANUAL -->
        <Transition name="checador-modal">
        <div v-if="showPunchModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm p-4 print:hidden" @click.self="showPunchModal = false">
            <form @submit.prevent="savePunch" class="checador-modal-card w-full max-w-md rounded-2xl bg-white/95 backdrop-blur-xl shadow-[0_24px_48px_-12px_rgba(16,24,40,0.22)] border border-gray-200/80 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base leading-6 font-semibold text-gray-900">Agregar Checada Manual</h3>
                        <p class="text-xs text-gray-500 mt-1">Actualiza reportes, horas extra y nómina al instante.</p>
                    </div>
                    <button type="button" @click="showPunchModal = false" class="text-gray-500 hover:text-gray-700 text-xl leading-7 font-semibold leading-none">&times;</button>
                </div>
                <div class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Empleado *</label>
                        <select v-model="punchForm.employee_id" required class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]">
                            <option value="">Selecciona un empleado...</option>
                            <option v-for="e in employees" :key="e.id" :value="String(e.id)">{{ e.nombre }}{{ e.puesto ? ' — ' + e.puesto : '' }}</option>
                        </select>
                        <p v-if="punchForm.errors.employee_id" class="text-rose-600 mt-1">{{ punchForm.errors.employee_id }}</p>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Tipo de movimiento *</label>
                        <select v-model="punchForm.tipo" required class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]">
                            <option v-for="(label, key) in tipos" :key="key" :value="key">{{ label }}</option>
                        </select>
                        <p v-if="punchForm.errors.tipo" class="text-rose-600 mt-1">{{ punchForm.errors.tipo }}</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Fecha *</label>
                            <input v-model="punchForm.fecha" type="date" required class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]" />
                            <p v-if="punchForm.errors.fecha" class="text-rose-600 mt-1">{{ punchForm.errors.fecha }}</p>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Hora *</label>
                            <input v-model="punchForm.hora" type="time" required class="w-full h-10 rounded-xl border-gray-300 text-sm font-mono focus:border-[#465FFF] focus:ring-[#465FFF]" />
                            <p v-if="punchForm.errors.hora" class="text-rose-600 mt-1">{{ punchForm.errors.hora }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Motivo / Nota (opcional)</label>
                        <input v-model="punchForm.notas" type="text" maxlength="255" placeholder="Ej. Olvidó checar salida" class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]" />
                    </div>
                </div>
                <div class="px-6 py-4 bg-gray-50/75 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" @click="showPunchModal = false" class="px-4 py-2 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">Cancelar</button>
                    <button type="submit" :disabled="punchForm.processing" class="px-4 py-2 rounded-xl bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-60 transition-all">
                        {{ punchForm.processing ? 'Guardando...' : 'Guardar Checada' }}
                    </button>
                </div>
            </form>
        </div>
        </Transition>

        <!-- MODAL ALTA / EDICIÓN DE EMPLEADO -->
        <Transition name="checador-modal">
        <div v-if="showEmpModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm p-4 print:hidden" @click.self="showEmpModal = false">
            <form @submit.prevent="saveEmployee" class="checador-modal-card w-full max-w-md rounded-2xl bg-white/95 backdrop-blur-xl shadow-[0_24px_48px_-12px_rgba(16,24,40,0.22)] border border-gray-200/80 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base leading-6 font-semibold text-gray-900">{{ editingEmployee ? 'Editar Empleado' : 'Nuevo Empleado' }}</h3>
                        <p class="text-xs text-gray-500 mt-1">Configura su PIN de 4 dígitos y horario de entrada.</p>
                    </div>
                    <button type="button" @click="showEmpModal = false" class="text-gray-500 hover:text-gray-700 text-xl leading-7 font-semibold leading-none">&times;</button>
                </div>
                <div class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Nombre completo *</label>
                        <input v-model="empForm.nombre" type="text" required class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]" />
                        <p v-if="empForm.errors.nombre" class="text-rose-600 mt-1">{{ empForm.errors.nombre }}</p>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Puesto / Área</label>
                        <input v-model="empForm.puesto" type="text" placeholder="Ej. Auxiliar Administrativo" class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">PIN de 4 dígitos *</label>
                            <div class="flex gap-2">
                                <input v-model="empForm.pin" type="text" maxlength="4" pattern="\d{4}" required class="w-full h-10 rounded-xl border-gray-300 font-mono text-sm focus:border-[#465FFF] focus:ring-[#465FFF]" />
                                <button type="button" @click="generateRandomPin" class="px-2 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-xs leading-4 font-semibold text-gray-700 shrink-0">Azar</button>
                            </div>
                            <p v-if="empForm.errors.pin" class="text-rose-600 mt-1">{{ empForm.errors.pin }}</p>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Hora de entrada</label>
                            <input v-model="empForm.hora_entrada" type="time" class="w-full h-10 rounded-xl border-gray-300 text-sm font-mono focus:border-[#465FFF] focus:ring-[#465FFF]" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Tolerancia (minutos)</label>
                            <input v-model="empForm.tolerancia_minutos" type="number" min="0" max="120" class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]" />
                        </div>
                        <label class="inline-flex items-center gap-2 sm:pt-4 font-semibold text-gray-700 cursor-pointer">
                            <input v-model="empForm.activo" type="checkbox" class="rounded border-gray-300 text-[#465FFF]" />
                            <span>Empleado activo</span>
                        </label>
                    </div>
                </div>
                <div class="px-6 py-4 bg-gray-50/75 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" @click="showEmpModal = false" class="px-4 py-2 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">Cancelar</button>
                    <button type="submit" :disabled="empForm.processing" class="px-4 py-2 rounded-xl bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-60 transition-all">
                        {{ empForm.processing ? 'Guardando...' : 'Guardar' }}
                    </button>
                </div>
            </form>
        </div>
        </Transition>

        <!-- VISOR FOTOGRÁFICO INMERSIVO A PANTALLA COMPLETA -->
        <Transition name="checador-lightbox">
        <div
            v-if="lightboxPhoto"
            class="fixed inset-0 z-[60] flex flex-col bg-gray-950/95 backdrop-blur-md print:hidden"
            @click.self="lightboxPhoto = null"
        >
            <div class="flex items-center justify-between gap-4 px-6 py-4 bg-gray-950/70 backdrop-blur-md border-b border-white/10 text-white">
                <div class="min-w-0">
                    <p class="text-xs uppercase tracking-wider text-gray-300">Evidencia Fotográfica</p>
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
                    class="checador-lightbox-img max-h-[82vh] max-w-[94vw] w-auto h-auto object-contain rounded-2xl shadow-[0_32px_64px_-16px_rgba(0,0,0,0.75)] ring-1 ring-white/15"
                />
            </div>
        </div>
        </Transition>
    </AuthenticatedLayout>
</template>

<style>
/* Iluminación ambiental sutil alineada a la identidad CINSDEI (#465FFF) */
.checador-hero {
    background-image:
        radial-gradient(640px 220px at 0% 0%, rgba(70, 95, 255, 0.065), transparent 65%),
        radial-gradient(480px 200px at 100% 0%, rgba(18, 183, 106, 0.05), transparent 65%);
}

/* Micro-interacciones contenidas (sin romper jerarquía) */
@keyframes checador-panel-in {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}
.checador-panel-enter {
    animation: checador-panel-in 180ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

@keyframes checador-live-pulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(18, 183, 106, 0.42); }
    50% { box-shadow: 0 0 0 5px rgba(18, 183, 106, 0); }
}
.live-dot {
    animation: checador-live-pulse 2.4s ease-in-out infinite;
}

.checador-fade-enter-active,
.checador-fade-leave-active {
    transition: opacity 180ms ease, transform 180ms cubic-bezier(0.22, 1, 0.36, 1);
}
.checador-fade-enter-from,
.checador-fade-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}

.checador-drawer-enter-active,
.checador-drawer-leave-active {
    transition: opacity 220ms ease;
}
.checador-drawer-enter-active .checador-drawer-panel,
.checador-drawer-leave-active .checador-drawer-panel {
    transition: transform 240ms cubic-bezier(0.22, 1, 0.36, 1);
}
.checador-drawer-enter-from,
.checador-drawer-leave-to {
    opacity: 0;
}
.checador-drawer-enter-from .checador-drawer-panel,
.checador-drawer-leave-to .checador-drawer-panel {
    transform: translateX(100%);
}

.checador-modal-enter-active,
.checador-modal-leave-active {
    transition: opacity 180ms ease;
}
.checador-modal-enter-active .checador-modal-card,
.checador-modal-leave-active .checador-modal-card {
    transition: transform 180ms cubic-bezier(0.22, 1, 0.36, 1), opacity 180ms ease;
}
.checador-modal-enter-from,
.checador-modal-leave-to {
    opacity: 0;
}
.checador-modal-enter-from .checador-modal-card,
.checador-modal-leave-to .checador-modal-card {
    opacity: 0;
    transform: translateY(8px) scale(0.97);
}

.checador-lightbox-enter-active,
.checador-lightbox-leave-active {
    transition: opacity 200ms ease;
}
.checador-lightbox-enter-active .checador-lightbox-img,
.checador-lightbox-leave-active .checador-lightbox-img {
    transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
}
.checador-lightbox-enter-from,
.checador-lightbox-leave-to {
    opacity: 0;
}
.checador-lightbox-enter-from .checador-lightbox-img,
.checador-lightbox-leave-to .checador-lightbox-img {
    transform: scale(0.96);
}

@media (prefers-reduced-motion: reduce) {
    .checador-panel-enter,
    .live-dot {
        animation: none !important;
    }
    .checador-fade-enter-active,
    .checador-fade-leave-active,
    .checador-drawer-enter-active,
    .checador-drawer-leave-active,
    .checador-drawer-enter-active .checador-drawer-panel,
    .checador-drawer-leave-active .checador-drawer-panel,
    .checador-modal-enter-active,
    .checador-modal-leave-active,
    .checador-modal-enter-active .checador-modal-card,
    .checador-modal-leave-active .checador-modal-card,
    .checador-lightbox-enter-active,
    .checador-lightbox-leave-active,
    .checador-lightbox-enter-active .checador-lightbox-img,
    .checador-lightbox-leave-active .checador-lightbox-img {
        transition: none !important;
    }
}

@media print {
    aside,
    header,
    nav {
        display: none !important;
    }
    main {
        padding: 0 !important;
        margin: 0 !important;
    }
    body,
    .checador-hero {
        background: #FFFFFF !important;
        background-image: none !important;
    }
}
</style>
