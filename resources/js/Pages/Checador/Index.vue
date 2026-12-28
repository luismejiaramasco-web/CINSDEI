<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    employees: { type: Array, default: () => [] },
    attendances: { type: Array, default: () => [] },
    resumenDiario: { type: Array, default: () => [] },
    reporteSemanal: { type: Object, default: () => ({ dias: [], empleados: [], totales: {} }) },
    reportesPeriodo: {
        type: Object,
        default: () => ({ nomina: [], nomina_totales: {}, retardos: [], incidencias: [], dias_habiles: 0 }),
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
const activeReport = ref('nomina'); // 'nomina' | 'retardos' | 'incidencias' | 'resumen_diario' | 'detalle'
const liveStatusFilter = ref('todos'); // 'todos' | 'en_turno' | 'en_comida' | 'salida' | 'ausente'
const incidentFilter = ref('todos'); // 'todos' | 'sin_salida' | 'falta'
const searchQuery = ref('');

const fechaInicio = ref(props.filters.fecha_inicio || '');
const fechaFin = ref(props.filters.fecha_fin || '');
const employeeFilter = ref(props.filters.employee_id || '');
const semanaRef = ref(props.filters.semana || props.reporteSemanal?.semana_inicio || '');
const copiedKiosk = ref(false);
const revealedPins = ref({});
const lightboxPhoto = ref(null);

const fmtDate = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

const todayIso = computed(() => fmtDate(new Date()));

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
        const dow = (today.getDay() + 6) % 7; // 0 = lunes
        const monday = new Date(y, m, day - dow);
        fechaInicio.value = fmtDate(monday);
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

const exportUrl = computed(() => {
    const params = new URLSearchParams();
    if (activeTab.value === 'semanal') {
        params.set('tipo', 'semanal');
        if (semanaRef.value) params.set('semana', semanaRef.value);
    } else {
        const tipo = activeTab.value === 'reportes' ? activeReport.value : 'nomina';
        params.set('tipo', tipo);
        if (fechaInicio.value) params.set('fecha_inicio', fechaInicio.value);
        if (fechaFin.value) params.set('fecha_fin', fechaFin.value);
    }
    if (employeeFilter.value) params.set('employee_id', employeeFilter.value);
    return `${route('asistencias.export')}?${params.toString()}`;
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

// Catálogo de los 5 reportes estándar de reloj checador
const reportCatalog = computed(() => [
    {
        key: 'nomina',
        title: 'Nómina y Horas',
        desc: 'Concentrado por empleado: días, faltas, retardos y horas netas.',
        count: props.reportesPeriodo?.nomina?.length || 0,
        accent: 'text-[#465FFF] bg-[#ECF3FF]',
    },
    {
        key: 'retardos',
        title: 'Retardos',
        desc: 'Llegadas fuera de tolerancia con minutos acumulados.',
        count: props.reportesPeriodo?.retardos?.length || 0,
        accent: (props.reportesPeriodo?.retardos?.length || 0) > 0 ? 'text-rose-700 bg-rose-50' : 'text-emerald-700 bg-emerald-50',
    },
    {
        key: 'incidencias',
        title: 'Faltas y Sin Salida',
        desc: 'Ausencias en días hábiles y jornadas abiertas sin cierre.',
        count: props.reportesPeriodo?.incidencias?.length || 0,
        accent: (props.reportesPeriodo?.incidencias?.length || 0) > 0 ? 'text-amber-800 bg-amber-50' : 'text-emerald-700 bg-emerald-50',
    },
    {
        key: 'resumen_diario',
        title: 'Asistencia Diaria',
        desc: 'Entrada, comida, salida, horas netas y fotos por día.',
        count: props.resumenDiario?.length || 0,
        accent: 'text-gray-700 bg-gray-100',
    },
    {
        key: 'detalle',
        title: 'Bitácora Completa',
        desc: 'Historial cronológico de cada checada con foto y borrado.',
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
    const activos = props.employees.filter((e) => e.activo).length;
    const presentesHoy = (conteos.en_turno || 0) + (conteos.en_comida || 0) + (conteos.salida || 0);
    const totalIncidencias = props.reportesPeriodo?.incidencias?.length || 0;
    const totalRetardosPeriodo = props.reportesPeriodo?.retardos?.length || 0;
    const totalMinRetardo = props.reportesPeriodo?.nomina_totales?.minutos_retardo || 0;
    const totalIncompletas = props.reportesPeriodo?.nomina_totales?.incompletas || 0;
    const totalFaltas = props.reportesPeriodo?.nomina_totales?.faltas || 0;

    return {
        activos,
        presentesHoy,
        enTurno: conteos.en_turno || 0,
        enComida: conteos.en_comida || 0,
        salida: conteos.salida || 0,
        ausenteHoy: conteos.ausente || 0,
        retardosHoy: conteos.retardos || 0,
        totalIncidencias,
        totalRetardosPeriodo,
        totalMinRetardo,
        totalIncompletas,
        totalFaltas,
    };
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

// Etiquetas y colores de estado en vivo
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
        employee_id: emp.employee_id,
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
        <div class="space-y-6">
            <!-- ENCABEZADO EJECUTIVO -->
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-1 print:hidden">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-widest text-gray-400">
                        Control de Asistencia
                    </p>
                    <h1 class="text-2xl font-bold text-gray-900 tracking-tight mt-0.5">
                        Reloj Checador y Reportes
                    </h1>
                    <p class="text-sm text-gray-500 mt-0.5">
                        Monitoreo diario en vivo, horas por semana, reportes de nómina e incidencias.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded-xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden">
                        <a
                            :href="kioskUrl"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 hover:text-[#465FFF] transition-colors"
                        >
                            <svg class="size-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            Modo Tablet
                        </a>
                        <button
                            type="button"
                            @click="copyKioskLink"
                            class="inline-flex items-center gap-1 px-2.5 py-2.5 border-l border-gray-200 text-[11px] font-semibold text-gray-500 hover:bg-gray-50 hover:text-gray-800 transition-colors"
                            title="Copiar enlace del kiosco"
                        >
                            <span>{{ copiedKiosk ? 'Copiado' : 'Copiar' }}</span>
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="openAddPunch()"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition-colors"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Checada Manual
                    </button>

                    <button
                        type="button"
                        @click="openCreateEmployee"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#465FFF] px-3.5 py-2.5 text-xs font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] transition-colors"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        Nuevo Empleado
                    </button>
                </div>
            </div>

            <!-- 4 KPIs CLAROS Y DIRECTOS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 print:hidden">
                <!-- KPI 1: Asistencia Hoy -->
                <button
                    type="button"
                    @click="activeTab = 'hoy'"
                    class="text-left rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-gray-300 transition-all flex flex-col justify-between"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-500">Asistencia Hoy</span>
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline justify-between gap-2">
                        <h3 class="text-2xl font-bold text-gray-900 tabular-nums">
                            {{ kpis.presentesHoy }}
                            <span class="text-sm font-medium text-gray-400">/ {{ kpis.activos }}</span>
                        </h3>
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                            {{ kpis.enTurno }} en turno
                        </span>
                    </div>
                    <div class="mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                        <span>Comida: <strong class="text-gray-700">{{ kpis.enComida }}</strong></span>
                        <span>Sin registro: <strong :class="kpis.ausenteHoy > 0 ? 'text-rose-600' : 'text-emerald-700'">{{ kpis.ausenteHoy }}</strong></span>
                    </div>
                </button>

                <!-- KPI 2: Horas Semana -->
                <button
                    type="button"
                    @click="activeTab = 'semanal'"
                    class="text-left rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-gray-300 transition-all flex flex-col justify-between"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-500">Horas Netas Semana</span>
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#ECF3FF] text-[#465FFF]">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline justify-between gap-2">
                        <h3 class="text-2xl font-bold text-gray-900 font-mono tabular-nums">
                            {{ reporteSemanal.totales?.horas_netas || '0h 00m' }}
                        </h3>
                        <span class="inline-flex items-center rounded-full bg-[#ECF3FF] px-2 py-0.5 text-[10px] font-mono font-semibold text-[#465FFF]">
                            {{ Number(reporteSemanal.totales?.horas_decimal || 0).toFixed(1) }}h
                        </span>
                    </div>
                    <div class="mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                        <span>Brutas <strong class="font-mono text-gray-700">{{ reporteSemanal.totales?.horas_brutas || '0h 00m' }}</strong></span>
                        <span>Comida <strong class="font-mono text-amber-700">-{{ reporteSemanal.totales?.horas_comida || '0h 00m' }}</strong></span>
                    </div>
                </button>

                <!-- KPI 3: Retardos en Periodo -->
                <button
                    type="button"
                    @click="activeTab = 'reportes'; activeReport = 'retardos'"
                    class="text-left rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-gray-300 transition-all flex flex-col justify-between"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-500">Retardos del Periodo</span>
                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-xl"
                            :class="kpis.totalRetardosPeriodo > 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600'"
                        >
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline justify-between gap-2">
                        <h3 class="text-2xl font-bold tabular-nums" :class="kpis.totalRetardosPeriodo > 0 ? 'text-rose-600' : 'text-gray-900'">
                            {{ kpis.totalRetardosPeriodo }}
                        </h3>
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-600">
                            {{ kpis.totalMinRetardo }} min acum.
                        </span>
                    </div>
                    <div class="mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                        <span>Hoy: <strong class="text-gray-700">{{ kpis.retardosHoy }}</strong></span>
                        <span class="text-[#465FFF] font-semibold">Ver reporte &rarr;</span>
                    </div>
                </button>

                <!-- KPI 4: Faltas e Incompletas -->
                <button
                    type="button"
                    @click="activeTab = 'reportes'; activeReport = 'incidencias'"
                    class="text-left rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-gray-300 transition-all flex flex-col justify-between"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-500">Incidencias del Periodo</span>
                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-xl"
                            :class="kpis.totalIncidencias > 0 ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600'"
                        >
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline justify-between gap-2">
                        <h3 class="text-2xl font-bold tabular-nums" :class="kpis.totalIncidencias > 0 ? 'text-amber-700' : 'text-gray-900'">
                            {{ kpis.totalIncidencias }}
                        </h3>
                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
                            {{ kpis.totalIncompletas }} sin salida
                        </span>
                    </div>
                    <div class="mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                        <span>Faltas: <strong class="text-gray-700">{{ kpis.totalFaltas }}</strong></span>
                        <span class="text-[#465FFF] font-semibold">Revisar &rarr;</span>
                    </div>
                </button>
            </div>

            <!-- CONTENEDOR PRINCIPAL: 4 SECCIONES CLARAS -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden">
                <!-- Navegación principal + Buscador -->
                <div class="px-5 pt-4 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3 print:hidden">
                    <div class="flex items-center gap-6 overflow-x-auto -mb-px">
                        <button
                            type="button"
                            @click="activeTab = 'hoy'"
                            class="pb-3 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap flex items-center gap-2"
                            :class="activeTab === 'hoy' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Hoy en Vivo</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :class="activeTab === 'hoy' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'">
                                {{ kpis.presentesHoy }}/{{ kpis.activos }}
                            </span>
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'semanal'"
                            class="pb-3 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap"
                            :class="activeTab === 'semanal' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            Horas por Semana
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'reportes'"
                            class="pb-3 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap flex items-center gap-2"
                            :class="activeTab === 'reportes' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Centro de Reportes</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :class="activeTab === 'reportes' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'">
                                5
                            </span>
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'personal'"
                            class="pb-3 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap flex items-center gap-2"
                            :class="activeTab === 'personal' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Personal y PINs</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :class="activeTab === 'personal' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'">
                                {{ employees.length }}
                            </span>
                        </button>
                    </div>

                    <div class="relative w-full lg:w-64 pb-3 lg:pb-2.5">
                        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 -mt-1.5 lg:-mt-1 size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.64 5.64a7.5 7.5 0 0010.61 10.61z" />
                        </svg>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Buscar empleado o puesto..."
                            class="h-9 w-full rounded-xl border border-gray-200 bg-gray-50/70 pl-9 pr-7 text-xs text-gray-800 placeholder:text-gray-400 focus:border-[#465FFF] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#465FFF]/15"
                        />
                        <button
                            v-if="searchQuery"
                            type="button"
                            @click="searchQuery = ''"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 -mt-1.5 lg:-mt-1 text-gray-400 hover:text-gray-700 text-sm font-bold"
                            aria-label="Limpiar búsqueda"
                        >
                            &times;
                        </button>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- PESTAÑA 1: HOY EN VIVO (QUIÉN ESTÁ TRABAJANDO HOY)        -->
                <!-- ========================================================= -->
                <div v-if="activeTab === 'hoy'">
                    <div class="px-5 py-3.5 bg-gray-50/60 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-1.5">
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
                                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold transition-all border"
                                :class="liveStatusFilter === pill.key
                                    ? 'bg-[#465FFF] text-white border-[#465FFF]'
                                    : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-100'"
                            >
                                <span>{{ pill.label }}</span>
                                <span
                                    class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                                    :class="liveStatusFilter === pill.key ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'"
                                >
                                    {{ pill.count }}
                                </span>
                            </button>
                        </div>

                        <span class="text-xs text-gray-500 font-mono">
                            Hoy: <strong class="text-gray-800">{{ hoyEnVivo.fecha || todayIso }}</strong>
                        </span>
                    </div>

                    <div v-if="!filteredTodayEmployees.length" class="px-6 py-12 text-center">
                        <p class="text-sm font-medium text-gray-600">No hay colaboradores en este estado hoy</p>
                        <p class="text-xs text-gray-400 mt-1">Cambia el filtro superior o busca otro nombre.</p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                    <th class="px-5 py-3.5 text-left">Colaborador</th>
                                    <th class="px-3 py-3.5 text-center">Estado Actual</th>
                                    <th class="px-3 py-3.5 text-center">Entrada</th>
                                    <th class="px-3 py-3.5 text-center">Comida</th>
                                    <th class="px-3 py-3.5 text-center">Salida</th>
                                    <th class="px-3 py-3.5 text-center">Horas Hoy</th>
                                    <th class="px-5 py-3.5 text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="emp in filteredTodayEmployees" :key="emp.employee_id" class="hover:bg-gray-50/70 transition-colors">
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <button
                                                v-if="emp.foto_path"
                                                type="button"
                                                @click="lightboxPhoto = { src: '/storage/' + emp.foto_path, title: `${emp.empleado} — Registro de hoy` }"
                                                class="h-10 w-10 rounded-full overflow-hidden border border-gray-200 hover:border-[#465FFF] shrink-0"
                                            >
                                                <img :src="'/storage/' + emp.foto_path" :alt="emp.empleado" class="h-full w-full object-cover" />
                                            </button>
                                            <div v-else class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#ECF3FF] text-xs font-bold text-[#465FFF]">
                                                {{ initialsOf(emp.empleado) }}
                                            </div>
                                            <div class="min-w-0">
                                                <span class="font-semibold text-gray-900 block">{{ emp.empleado }}</span>
                                                <span class="text-[11px] text-gray-400">
                                                    {{ emp.puesto || 'Sin puesto' }}
                                                    <template v-if="emp.hora_programada"> · Horario {{ emp.hora_programada }}</template>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                            :class="liveStatusMeta(emp.estado).cls"
                                        >
                                            <span class="size-1.5 rounded-full" :class="liveStatusMeta(emp.estado).dot"></span>
                                            {{ liveStatusMeta(emp.estado).label }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                        <span v-if="emp.entrada" class="font-mono font-bold text-gray-900">{{ emp.entrada }}</span>
                                        <span v-else class="text-gray-300">—</span>
                                        <span v-if="emp.es_retardo" class="block text-[10px] font-semibold text-rose-600">
                                            Retardo +{{ emp.minutos_retardo }}m
                                        </span>
                                    </td>
                                    <td class="px-3 py-3.5 text-center font-mono text-gray-600 whitespace-nowrap">
                                        <span v-if="emp.comida_inicio || emp.comida_fin">
                                            {{ emp.comida_inicio || '--:--' }} – {{ emp.comida_fin || '--:--' }}
                                        </span>
                                        <span v-else class="text-gray-300">—</span>
                                    </td>
                                    <td class="px-3 py-3.5 text-center font-mono whitespace-nowrap">
                                        <span v-if="emp.salida" class="font-bold text-gray-900">{{ emp.salida }}</span>
                                        <span v-else class="text-gray-300">—</span>
                                    </td>
                                    <td class="px-3 py-3.5 text-center font-mono font-bold text-[#465FFF] whitespace-nowrap">
                                        {{ emp.horas_netas || '—' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="openCellPunch(emp, hoyEnVivo.fecha || todayIso, emp)"
                                            class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF] transition-colors"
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
                <div v-else-if="activeTab === 'semanal'">
                    <div class="px-5 py-3.5 bg-gray-50/60 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3 print:hidden">
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex rounded-xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs">
                                <button type="button" @click="changeWeek(reporteSemanal.semana_anterior)" class="px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50">
                                    &larr; Anterior
                                </button>
                                <button type="button" @click="goCurrentWeek" class="px-3 py-1.5 border-x border-gray-200 text-xs font-semibold text-[#465FFF] bg-[#ECF3FF]/40 hover:bg-[#ECF3FF]">
                                    Esta semana
                                </button>
                                <button type="button" @click="changeWeek(reporteSemanal.semana_siguiente)" class="px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50">
                                    Siguiente &rarr;
                                </button>
                            </div>
                            <input
                                v-model="semanaRef"
                                type="date"
                                @change="applyFilters"
                                class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15"
                            />
                            <span class="text-xs font-medium text-gray-600 ml-1">
                                {{ formatDateShort(reporteSemanal.semana_inicio) }} – {{ formatDateShort(reporteSemanal.semana_fin) }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a
                                :href="exportUrl"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                            >
                                Exportar CSV
                            </a>
                            <button
                                type="button"
                                @click="printReport"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                            >
                                Imprimir / PDF
                            </button>
                        </div>
                    </div>

                    <!-- Leyenda simple -->
                    <div class="px-5 py-2 border-b border-gray-100 bg-white flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-500 print:hidden">
                        <div class="flex flex-wrap items-center gap-4">
                            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-gray-400"></span> Jornada completa (neta sin comida)</span>
                            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-amber-500"></span> Falta salida</span>
                            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-[#465FFF]"></span> Clic en cualquier día para agregar checada</span>
                        </div>
                    </div>

                    <div v-if="!filteredWeeklyEmployees.length" class="px-6 py-12 text-center text-sm text-gray-500">
                        Sin empleados para mostrar en esta semana.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                    <th class="px-5 py-3.5 text-left sticky left-0 bg-gray-50 z-10 min-w-[200px]">Colaborador</th>
                                    <th
                                        v-for="d in reporteSemanal.dias"
                                        :key="d.fecha"
                                        class="px-2 py-3.5 text-center whitespace-nowrap min-w-[94px]"
                                        :class="d.fecha === todayIso ? 'bg-[#ECF3FF]/70 text-[#465FFF]' : ''"
                                    >
                                        <span>{{ d.etiqueta }}</span>
                                        <span v-if="d.fecha === todayIso" class="block text-[9px] font-bold tracking-widest mt-0.5">HOY</span>
                                    </th>
                                    <th class="px-3 py-3.5 text-center whitespace-nowrap">Brutas</th>
                                    <th class="px-3 py-3.5 text-center whitespace-nowrap">Comida</th>
                                    <th class="px-4 py-3.5 text-center whitespace-nowrap bg-[#ECF3FF]/50 text-[#465FFF]">Total Neto</th>
                                    <th class="px-4 py-3.5 text-center whitespace-nowrap">Días / Inc.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="emp in filteredWeeklyEmployees" :key="emp.employee_id" class="hover:bg-gray-50/60 transition-colors">
                                    <td class="px-5 py-3 sticky left-0 bg-white z-10 whitespace-nowrap border-r border-gray-100/80">
                                        <div class="flex items-center gap-2.5">
                                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#ECF3FF] text-[11px] font-bold text-[#465FFF]">
                                                {{ initialsOf(emp.empleado) }}
                                            </div>
                                            <div class="min-w-0">
                                                <span class="font-semibold text-gray-900 block truncate max-w-[160px]">{{ emp.empleado }}</span>
                                                <span v-if="emp.puesto" class="text-[11px] text-gray-400 block truncate max-w-[160px]">{{ emp.puesto }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td
                                        v-for="d in reporteSemanal.dias"
                                        :key="d.fecha"
                                        @click="openCellPunch(emp, d.fecha, emp.dias[d.fecha])"
                                        class="px-1.5 py-2 text-center whitespace-nowrap cursor-pointer align-middle"
                                        :class="d.fecha === todayIso ? 'bg-[#ECF3FF]/20' : ''"
                                        title="Clic para agregar checada faltante"
                                    >
                                        <div
                                            v-if="emp.dias[d.fecha]"
                                            class="rounded-xl border px-2 py-1.5 transition-all"
                                            :class="emp.dias[d.fecha].incompleta
                                                ? 'border-amber-200 bg-amber-50/70 hover:border-amber-300'
                                                : 'border-gray-100 bg-gray-50/70 hover:border-[#465FFF]/40 hover:bg-[#ECF3FF]/35'"
                                        >
                                            <span v-if="emp.dias[d.fecha].horas_netas" class="font-mono font-bold text-gray-900 block">
                                                {{ emp.dias[d.fecha].horas_netas }}
                                            </span>
                                            <span v-else-if="emp.dias[d.fecha].incompleta" class="text-[10px] font-bold text-amber-700 block">
                                                + Sin salida
                                            </span>
                                            <span v-if="emp.dias[d.fecha].entrada || emp.dias[d.fecha].salida" class="text-[10px] font-mono text-gray-500 block mt-0.5">
                                                {{ emp.dias[d.fecha].entrada || '--:--' }}–{{ emp.dias[d.fecha].salida || '--:--' }}
                                            </span>
                                            <span v-if="emp.dias[d.fecha].minutos_comida > 0" class="text-[9px] font-mono font-semibold text-amber-700 block">
                                                -{{ emp.dias[d.fecha].minutos_comida }}m com.
                                            </span>
                                        </div>
                                        <div v-else class="group/empty rounded-xl border border-dashed border-transparent hover:border-[#465FFF]/35 hover:bg-[#ECF3FF]/30 py-2.5 transition-all">
                                            <span class="text-gray-300 group-hover/empty:hidden">—</span>
                                            <span class="hidden group-hover/empty:inline text-[11px] font-bold text-[#465FFF]">+</span>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-center font-mono text-gray-600 whitespace-nowrap">{{ emp.horas_brutas }}</td>
                                    <td class="px-3 py-3 text-center font-mono whitespace-nowrap" :class="emp.minutos_comida > 0 ? 'text-amber-700' : 'text-gray-400'">
                                        {{ emp.minutos_comida > 0 ? '-' + emp.horas_comida : '0h 00m' }}
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap bg-[#ECF3FF]/35">
                                        <span class="font-mono font-bold text-sm text-[#465FFF] block">{{ emp.horas_netas }}</span>
                                        <span class="text-[10px] font-mono text-gray-500">{{ Number(emp.horas_decimal).toFixed(2) }}h</span>
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        <span class="font-semibold text-gray-800 block">{{ emp.dias_trabajados }}d</span>
                                        <div class="flex items-center justify-center gap-1 mt-0.5">
                                            <span v-if="emp.retardos > 0" class="px-1.5 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[10px] font-semibold">
                                                {{ emp.retardos }} ret
                                            </span>
                                            <span v-if="emp.dias_incompletos > 0" class="px-1.5 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[10px] font-semibold">
                                                {{ emp.dias_incompletos }} inc
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-gray-50/90 font-bold text-gray-800 border-t border-gray-200">
                                <tr>
                                    <td :colspan="(reporteSemanal.dias?.length || 7) + 1" class="px-5 py-3.5 text-right uppercase text-[11px] tracking-wider text-gray-500">
                                        Total del Equipo
                                    </td>
                                    <td class="px-3 py-3.5 text-center font-mono text-gray-700">{{ reporteSemanal.totales?.horas_brutas }}</td>
                                    <td class="px-3 py-3.5 text-center font-mono text-amber-700">-{{ reporteSemanal.totales?.horas_comida }}</td>
                                    <td class="px-4 py-3.5 text-center font-mono text-[#465FFF] bg-[#ECF3FF]/60">
                                        <span class="text-sm block">{{ reporteSemanal.totales?.horas_netas }}</span>
                                        <span class="text-[10px] font-normal text-gray-600">{{ Number(reporteSemanal.totales?.horas_decimal || 0).toFixed(2) }} hrs</span>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- PESTAÑA 3: CENTRO DE REPORTES (5 REPORTES ESTÁNDAR)       -->
                <!-- ========================================================= -->
                <div v-else-if="activeTab === 'reportes'" class="divide-y divide-gray-100">
                    <!-- Paso 1: Elegir periodo y empleado -->
                    <div class="p-5 bg-gray-50/60 space-y-4 print:hidden">
                        <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mr-1">Periodo rápido:</span>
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
                                    class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF] transition-colors"
                                >
                                    {{ preset.label }}
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Desde</label>
                                    <input v-model="fechaInicio" type="date" @change="applyFilters" class="w-full h-9 rounded-xl border border-gray-200 bg-white text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15" />
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Hasta</label>
                                    <input v-model="fechaFin" type="date" @change="applyFilters" class="w-full h-9 rounded-xl border border-gray-200 bg-white text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15" />
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Colaborador</label>
                                    <select v-model="employeeFilter" @change="applyFilters" class="w-full h-9 rounded-xl border border-gray-200 bg-white text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15">
                                        <option value="">Todos</option>
                                        <option v-for="e in employees" :key="e.id" :value="String(e.id)">{{ e.nombre }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Selector visual de los 5 reportes estándar -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                            <button
                                v-for="rep in reportCatalog"
                                :key="rep.key"
                                type="button"
                                @click="activeReport = rep.key"
                                class="text-left rounded-xl border p-3.5 transition-all"
                                :class="activeReport === rep.key
                                    ? 'border-[#465FFF] bg-white ring-2 ring-[#465FFF]/15 shadow-theme-xs'
                                    : 'border-gray-200 bg-white/75 hover:bg-white hover:border-gray-300'"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold" :class="activeReport === rep.key ? 'text-[#465FFF]' : 'text-gray-900'">
                                        {{ rep.title }}
                                    </span>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold tabular-nums" :class="rep.accent">
                                        {{ rep.count }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-1.5 leading-snug">
                                    {{ rep.desc }}
                                </p>
                            </button>
                        </div>
                    </div>

                    <!-- Cabecera del reporte activo + botones Exportar / Imprimir -->
                    <div class="px-5 py-4 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-gray-900">{{ activeReportMeta.title }}</h2>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Periodo: <strong class="font-mono text-gray-800">{{ fechaInicio }}</strong> al <strong class="font-mono text-gray-800">{{ fechaFin }}</strong>
                                <span v-if="activeReport === 'nomina' || activeReport === 'incidencias'" class="text-gray-400">
                                    · {{ reportesPeriodo.dias_habiles || 0 }} días hábiles evaluados (Lun–Vie)
                                </span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 print:hidden">
                            <div v-if="activeReport === 'incidencias'" class="inline-flex rounded-xl bg-gray-100 p-0.5 text-xs font-semibold mr-1">
                                <button
                                    v-for="f in [
                                        { key: 'todos', label: 'Todas' },
                                        { key: 'sin_salida', label: 'Sin salida' },
                                        { key: 'falta', label: 'Faltas' },
                                    ]"
                                    :key="f.key"
                                    type="button"
                                    @click="incidentFilter = f.key"
                                    class="px-2.5 py-1 rounded-lg transition-all"
                                    :class="incidentFilter === f.key ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-500 hover:text-gray-800'"
                                >
                                    {{ f.label }}
                                </button>
                            </div>
                            <a
                                :href="exportUrl"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition-colors"
                            >
                                Descargar CSV (Excel)
                            </a>
                            <button
                                type="button"
                                @click="printReport"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors"
                            >
                                Imprimir / PDF
                            </button>
                        </div>
                    </div>

                    <!-- REPORTE 1: NÓMINA / HORAS POR EMPLEADO -->
                    <div v-if="activeReport === 'nomina'">
                        <div v-if="!filteredNomina.length" class="px-6 py-12 text-center text-sm text-gray-500">
                            No hay datos de nómina para este filtro.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-5 py-3.5 text-left">Colaborador</th>
                                        <th class="px-3 py-3.5 text-center">Días Trab.</th>
                                        <th class="px-3 py-3.5 text-center">Faltas</th>
                                        <th class="px-3 py-3.5 text-center">Retardos</th>
                                        <th class="px-3 py-3.5 text-center">Sin Salida</th>
                                        <th class="px-3 py-3.5 text-center">Brutas</th>
                                        <th class="px-3 py-3.5 text-center">Comida</th>
                                        <th class="px-4 py-3.5 text-center bg-[#ECF3FF]/50 text-[#465FFF]">Horas Netas</th>
                                        <th class="px-3 py-3.5 text-center">Prom./Día</th>
                                        <th class="px-4 py-3.5 text-center">Puntualidad</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="r in filteredNomina" :key="r.employee_id" class="hover:bg-gray-50/70 transition-colors">
                                        <td class="px-5 py-3.5">
                                            <span class="font-semibold text-gray-900 block">{{ r.empleado }}</span>
                                            <span v-if="r.puesto" class="text-[11px] text-gray-400">{{ r.puesto }}</span>
                                        </td>
                                        <td class="px-3 py-3.5 text-center font-bold text-gray-900 tabular-nums">{{ r.dias_trabajados }}</td>
                                        <td class="px-3 py-3.5 text-center tabular-nums">
                                            <span v-if="r.faltas > 0" class="inline-flex rounded-full bg-rose-50 px-2 py-0.5 font-semibold text-rose-700">{{ r.faltas }}</span>
                                            <span v-else class="text-gray-400">0</span>
                                        </td>
                                        <td class="px-3 py-3.5 text-center tabular-nums">
                                            <template v-if="r.retardos > 0">
                                                <span class="font-semibold text-rose-600">{{ r.retardos }}</span>
                                                <span class="block text-[10px] text-gray-400">{{ r.minutos_retardo }} min</span>
                                            </template>
                                            <span v-else class="text-gray-400">0</span>
                                        </td>
                                        <td class="px-3 py-3.5 text-center tabular-nums">
                                            <span v-if="r.incompletas > 0" class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 font-semibold text-amber-700">{{ r.incompletas }}</span>
                                            <span v-else class="text-gray-400">0</span>
                                        </td>
                                        <td class="px-3 py-3.5 text-center font-mono text-gray-600">{{ r.horas_brutas }}</td>
                                        <td class="px-3 py-3.5 text-center font-mono text-amber-700">-{{ r.horas_comida }}</td>
                                        <td class="px-4 py-3.5 text-center bg-[#ECF3FF]/35 whitespace-nowrap">
                                            <span class="font-mono font-bold text-sm text-[#465FFF] block">{{ r.horas_netas }}</span>
                                            <span class="text-[10px] font-mono text-gray-500">{{ Number(r.horas_decimal).toFixed(2) }} hrs</span>
                                        </td>
                                        <td class="px-3 py-3.5 text-center font-mono text-gray-700">{{ Number(r.promedio_dia).toFixed(1) }}h</td>
                                        <td class="px-4 py-3.5 text-center">
                                            <span
                                                class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                                :class="r.puntualidad_pct >= 90 ? 'bg-emerald-50 text-emerald-700' : (r.puntualidad_pct >= 75 ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700')"
                                            >
                                                {{ r.puntualidad_pct }}%
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot class="bg-gray-50/90 font-bold text-gray-800 border-t border-gray-200">
                                    <tr>
                                        <td class="px-5 py-3.5 uppercase text-[11px] tracking-wider text-gray-500">Totales del Periodo</td>
                                        <td class="px-3 py-3.5 text-center tabular-nums">{{ reportesPeriodo.nomina_totales?.dias_trabajados || 0 }}</td>
                                        <td class="px-3 py-3.5 text-center tabular-nums text-rose-600">{{ reportesPeriodo.nomina_totales?.faltas || 0 }}</td>
                                        <td class="px-3 py-3.5 text-center tabular-nums text-rose-600">
                                            {{ reportesPeriodo.nomina_totales?.retardos || 0 }}
                                            <span class="block text-[10px] font-normal text-gray-500">{{ reportesPeriodo.nomina_totales?.minutos_retardo || 0 }}m</span>
                                        </td>
                                        <td class="px-3 py-3.5 text-center tabular-nums text-amber-700">{{ reportesPeriodo.nomina_totales?.incompletas || 0 }}</td>
                                        <td class="px-3 py-3.5 text-center font-mono">{{ reportesPeriodo.nomina_totales?.horas_brutas || '0h 00m' }}</td>
                                        <td class="px-3 py-3.5 text-center font-mono text-amber-700">-{{ reportesPeriodo.nomina_totales?.horas_comida || '0h 00m' }}</td>
                                        <td class="px-4 py-3.5 text-center font-mono text-[#465FFF] bg-[#ECF3FF]/60">
                                            <span class="text-sm block">{{ reportesPeriodo.nomina_totales?.horas_netas || '0h 00m' }}</span>
                                            <span class="text-[10px] font-normal text-gray-600">{{ Number(reportesPeriodo.nomina_totales?.horas_decimal || 0).toFixed(2) }} hrs</span>
                                        </td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- REPORTE 2: RETARDOS Y PUNTUALIDAD -->
                    <div v-else-if="activeReport === 'retardos'">
                        <div v-if="!filteredRetardos.length" class="px-6 py-12 text-center">
                            <p class="text-sm font-semibold text-emerald-700">Sin retardos en este periodo</p>
                            <p class="text-xs text-gray-400 mt-1">Todas las entradas registradas estuvieron dentro de la tolerancia.</p>
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-5 py-3.5 text-left">Fecha</th>
                                        <th class="px-4 py-3.5 text-left">Colaborador</th>
                                        <th class="px-3 py-3.5 text-center">Horario Programado</th>
                                        <th class="px-3 py-3.5 text-center">Hora de Entrada</th>
                                        <th class="px-5 py-3.5 text-right">Minutos de Retardo</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="(r, idx) in filteredRetardos" :key="idx" class="hover:bg-gray-50/70">
                                        <td class="px-5 py-3.5 font-mono text-gray-600">{{ r.fecha }}</td>
                                        <td class="px-4 py-3.5">
                                            <span class="font-semibold text-gray-900 block">{{ r.empleado }}</span>
                                            <span v-if="r.puesto" class="text-[11px] text-gray-400">{{ r.puesto }}</span>
                                        </td>
                                        <td class="px-3 py-3.5 text-center font-mono text-gray-600">{{ r.hora_programada }}</td>
                                        <td class="px-3 py-3.5 text-center font-mono font-bold text-gray-900">{{ r.hora_entrada }}</td>
                                        <td class="px-5 py-3.5 text-right">
                                            <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 font-mono font-bold text-rose-700">
                                                +{{ r.minutos_retardo }} min
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- REPORTE 3: FALTAS Y JORNADAS SIN SALIDA -->
                    <div v-else-if="activeReport === 'incidencias'">
                        <div v-if="!filteredIncidencias.length" class="px-6 py-12 text-center">
                            <p class="text-sm font-semibold text-emerald-700">Sin incidencias pendientes</p>
                            <p class="text-xs text-gray-400 mt-1">No hay faltas ni jornadas abiertas en el periodo consultado.</p>
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-5 py-3.5 text-left">Fecha</th>
                                        <th class="px-4 py-3.5 text-left">Colaborador</th>
                                        <th class="px-3 py-3.5 text-center">Incidencia</th>
                                        <th class="px-4 py-3.5 text-left">Detalle</th>
                                        <th class="px-5 py-3.5 text-right print:hidden">Resolver</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="(inc, idx) in filteredIncidencias" :key="idx" class="hover:bg-gray-50/70">
                                        <td class="px-5 py-3.5 font-mono text-gray-600 whitespace-nowrap">{{ inc.fecha }}</td>
                                        <td class="px-4 py-3.5">
                                            <span class="font-semibold text-gray-900 block">{{ inc.empleado }}</span>
                                            <span v-if="inc.puesto" class="text-[11px] text-gray-400">{{ inc.puesto }}</span>
                                        </td>
                                        <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                            <span
                                                class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                                :class="inc.tipo === 'sin_salida' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700'"
                                            >
                                                {{ inc.tipo_label }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-gray-600">{{ inc.detalle }}</td>
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap print:hidden">
                                            <button
                                                type="button"
                                                @click="openAddPunch({ employee_id: inc.employee_id, fecha: inc.fecha, tipo: inc.tipo === 'sin_salida' ? 'salida' : 'entrada' })"
                                                class="inline-flex items-center rounded-lg border border-[#465FFF]/30 bg-[#ECF3FF] px-2.5 py-1 text-[11px] font-semibold text-[#465FFF] hover:bg-[#DDE9FF]"
                                            >
                                                {{ inc.tipo === 'sin_salida' ? '+ Agregar Salida' : '+ Agregar Entrada' }}
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- REPORTE 4: ASISTENCIA DIARIA CON FOTOS -->
                    <div v-else-if="activeReport === 'resumen_diario'">
                        <div v-if="!filteredResumenDiario.length" class="px-6 py-12 text-center text-sm text-gray-500">
                            No hay jornadas registradas en este periodo.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-5 py-3.5 text-left">Fecha</th>
                                        <th class="px-4 py-3.5 text-left">Colaborador</th>
                                        <th class="px-3 py-3.5 text-center">Entrada</th>
                                        <th class="px-3 py-3.5 text-center">Comida</th>
                                        <th class="px-3 py-3.5 text-center">Salida</th>
                                        <th class="px-3 py-3.5 text-center">Horas Netas</th>
                                        <th class="px-3 py-3.5 text-center">Estatus</th>
                                        <th class="px-4 py-3.5 text-left print:hidden">Fotos</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="row in filteredResumenDiario" :key="row.key" class="hover:bg-gray-50/70">
                                        <td class="px-5 py-3 font-mono text-gray-600 whitespace-nowrap">{{ row.fecha }}</td>
                                        <td class="px-4 py-3">
                                            <span class="font-semibold text-gray-900 block">{{ row.empleado }}</span>
                                            <span v-if="row.puesto" class="text-[11px] text-gray-400">{{ row.puesto }}</span>
                                        </td>
                                        <td class="px-3 py-3 text-center font-mono font-bold text-emerald-700">{{ row.entrada || '—' }}</td>
                                        <td class="px-3 py-3 text-center font-mono text-gray-600">
                                            <span v-if="row.comida_inicio || row.comida_fin">{{ row.comida_inicio || '--:--' }} – {{ row.comida_fin || '--:--' }}</span>
                                            <span v-else class="text-gray-300">—</span>
                                        </td>
                                        <td class="px-3 py-3 text-center font-mono font-bold text-gray-800">{{ row.salida || '—' }}</td>
                                        <td class="px-3 py-3 text-center font-mono font-bold text-[#465FFF]">{{ row.horas_netas || '—' }}</td>
                                        <td class="px-3 py-3 text-center whitespace-nowrap">
                                            <span v-if="row.es_retardo" class="inline-flex px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 font-semibold text-[11px]">
                                                Retardo +{{ row.minutos_retardo }}m
                                            </span>
                                            <span v-else-if="row.entrada" class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[11px]">
                                                Puntual
                                            </span>
                                            <span v-else class="text-gray-300">—</span>
                                        </td>
                                        <td class="px-4 py-3 print:hidden">
                                            <div v-if="row.fotos?.length" class="flex items-center gap-1.5">
                                                <button
                                                    v-for="f in row.fotos"
                                                    :key="f.id"
                                                    type="button"
                                                    @click="lightboxPhoto = { src: '/storage/' + f.path, title: `${row.empleado} — ${f.tipo} (${row.fecha} ${f.hora})` }"
                                                    class="h-9 w-9 rounded-lg overflow-hidden border border-gray-200 hover:border-[#465FFF] shrink-0"
                                                    :title="`${f.tipo} ${f.hora}`"
                                                >
                                                    <img :src="'/storage/' + f.path" :alt="f.tipo" class="h-full w-full object-cover" />
                                                </button>
                                            </div>
                                            <span v-else class="text-[11px] text-gray-400">Sin foto</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- REPORTE 5: BITÁCORA COMPLETA DE CHECADAS -->
                    <div v-else>
                        <div v-if="!filteredAttendances.length" class="px-6 py-12 text-center text-sm text-gray-500">
                            No hay movimientos registrados en este periodo.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-5 py-3.5 text-left print:hidden">Evidencia</th>
                                        <th class="px-4 py-3.5 text-left">Fecha y Hora</th>
                                        <th class="px-4 py-3.5 text-left">Colaborador</th>
                                        <th class="px-3 py-3.5 text-center">Movimiento</th>
                                        <th class="px-5 py-3.5 text-right print:hidden">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="att in filteredAttendances" :key="att.id" class="hover:bg-gray-50/70">
                                        <td class="px-5 py-2.5 print:hidden">
                                            <button
                                                v-if="att.foto_path"
                                                type="button"
                                                @click="lightboxPhoto = { src: '/storage/' + att.foto_path, title: `${att.empleado} — ${att.tipo_label} (${att.fecha} ${att.hora})` }"
                                                class="h-10 w-10 rounded-xl overflow-hidden border border-gray-200 hover:border-[#465FFF]"
                                            >
                                                <img :src="'/storage/' + att.foto_path" :alt="att.empleado" class="h-full w-full object-cover" />
                                            </button>
                                            <span v-else class="inline-flex px-2.5 py-1 rounded-lg bg-gray-100 text-gray-600 text-[11px] font-semibold">
                                                {{ att.notas || 'Manual' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 font-mono text-gray-700 whitespace-nowrap">
                                            <span class="text-gray-500">{{ att.fecha }}</span>
                                            <strong class="ml-1.5 text-gray-900">{{ att.hora }}</strong>
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <span class="font-semibold text-gray-900 block">{{ att.empleado }}</span>
                                            <span v-if="att.puesto" class="text-[11px] text-gray-400">{{ att.puesto }}</span>
                                        </td>
                                        <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full border text-[11px] font-semibold" :class="tipoBadgeClass(att.tipo)">
                                                {{ att.tipo_label }}
                                            </span>
                                            <span v-if="att.es_retardo" class="ml-1.5 text-[11px] font-semibold text-rose-600">+{{ att.minutos_retardo }}m</span>
                                        </td>
                                        <td class="px-5 py-2.5 text-right whitespace-nowrap print:hidden">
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
                <div v-else>
                    <div v-if="!filteredEmployees.length" class="px-6 py-12 text-center space-y-3">
                        <p class="text-sm font-semibold text-gray-700">No hay empleados para mostrar</p>
                        <button type="button" @click="openCreateEmployee" class="inline-flex px-4 py-2 rounded-xl bg-[#465FFF] text-white text-xs font-semibold">
                            + Agregar Empleado
                        </button>
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                    <th class="px-5 py-3.5 text-left">Colaborador</th>
                                    <th class="px-4 py-3.5 text-left">Puesto</th>
                                    <th class="px-3 py-3.5 text-center">PIN Acceso</th>
                                    <th class="px-3 py-3.5 text-center">Horario Entrada</th>
                                    <th class="px-3 py-3.5 text-center">Estado</th>
                                    <th class="px-5 py-3.5 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="emp in filteredEmployees" :key="emp.id" class="hover:bg-gray-50/70">
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-2.5">
                                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[11px] font-bold" :class="emp.activo ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-400'">
                                                {{ initialsOf(emp.nombre) }}
                                            </div>
                                            <span class="font-semibold text-gray-900">{{ emp.nombre }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-gray-600">{{ emp.puesto || '—' }}</td>
                                    <td class="px-3 py-3.5 text-center">
                                        <span class="inline-flex items-center gap-2 rounded-lg bg-gray-50 border border-gray-200 px-2.5 py-1 font-mono">
                                            <strong class="text-gray-800 tracking-widest">{{ revealedPins[emp.id] ? emp.pin : '••••' }}</strong>
                                            <button type="button" @click="revealedPins[emp.id] = !revealedPins[emp.id]" class="font-sans text-[11px] font-semibold text-[#465FFF] hover:underline">
                                                {{ revealedPins[emp.id] ? 'Ocultar' : 'Ver' }}
                                            </button>
                                        </span>
                                    </td>
                                    <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                        <span class="font-mono font-semibold text-gray-800">{{ emp.hora_entrada || 'Libre' }}</span>
                                        <span v-if="emp.hora_entrada" class="ml-1.5 text-[11px] text-gray-400">(+{{ emp.tolerancia_minutos }}m)</span>
                                    </td>
                                    <td class="px-3 py-3.5 text-center">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold" :class="emp.activo ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500'">
                                            <span class="size-1.5 rounded-full" :class="emp.activo ? 'bg-emerald-500' : 'bg-gray-400'"></span>
                                            {{ emp.activo ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-3">
                                        <button type="button" @click="openEditEmployee(emp)" class="font-semibold text-[#465FFF] hover:underline">Editar</button>
                                        <button type="button" @click="deleteEmployee(emp)" class="font-semibold text-rose-600 hover:underline">Eliminar</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL AGREGAR CHECADA MANUAL -->
        <div v-if="showPunchModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-xs p-4 print:hidden" @click.self="showPunchModal = false">
            <form @submit.prevent="savePunch" class="w-full max-w-md rounded-2xl bg-white shadow-theme-lg border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Agregar Checada Manual</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Actualiza los reportes y el cálculo semanal de inmediato.</p>
                    </div>
                    <button type="button" @click="showPunchModal = false" class="text-gray-400 hover:text-gray-700 text-xl font-bold leading-none">&times;</button>
                </div>
                <div class="p-6 space-y-3.5 text-xs">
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
                    <div class="grid grid-cols-2 gap-3">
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
                <div class="px-6 py-3.5 bg-gray-50/75 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" @click="showPunchModal = false" class="px-4 py-2 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">Cancelar</button>
                    <button type="submit" :disabled="punchForm.processing" class="px-4 py-2 rounded-xl bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5] disabled:opacity-60">
                        {{ punchForm.processing ? 'Guardando...' : 'Guardar Checada' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- MODAL ALTA / EDICIÓN DE EMPLEADO -->
        <div v-if="showEmpModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-xs p-4 print:hidden" @click.self="showEmpModal = false">
            <form @submit.prevent="saveEmployee" class="w-full max-w-md rounded-2xl bg-white shadow-theme-lg border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">{{ editingEmployee ? 'Editar Empleado' : 'Nuevo Empleado' }}</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Configura su PIN de 4 dígitos y horario de entrada.</p>
                    </div>
                    <button type="button" @click="showEmpModal = false" class="text-gray-400 hover:text-gray-700 text-xl font-bold leading-none">&times;</button>
                </div>
                <div class="p-6 space-y-3.5 text-xs">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Nombre completo *</label>
                        <input v-model="empForm.nombre" type="text" required class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]" />
                        <p v-if="empForm.errors.nombre" class="text-rose-600 mt-1">{{ empForm.errors.nombre }}</p>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Puesto / Área</label>
                        <input v-model="empForm.puesto" type="text" placeholder="Ej. Auxiliar Administrativo" class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">PIN de 4 dígitos *</label>
                            <div class="flex gap-1.5">
                                <input v-model="empForm.pin" type="text" maxlength="4" pattern="\d{4}" required class="w-full h-10 rounded-xl border-gray-300 font-mono text-sm focus:border-[#465FFF] focus:ring-[#465FFF]" />
                                <button type="button" @click="generateRandomPin" class="px-2.5 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-[11px] font-semibold text-gray-700 shrink-0">Azar</button>
                            </div>
                            <p v-if="empForm.errors.pin" class="text-rose-600 mt-1">{{ empForm.errors.pin }}</p>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Hora de entrada</label>
                            <input v-model="empForm.hora_entrada" type="time" class="w-full h-10 rounded-xl border-gray-300 text-sm font-mono focus:border-[#465FFF] focus:ring-[#465FFF]" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Tolerancia (minutos)</label>
                            <input v-model="empForm.tolerancia_minutos" type="number" min="0" max="120" class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]" />
                        </div>
                        <label class="inline-flex items-center gap-2 pt-4 font-semibold text-gray-700 cursor-pointer">
                            <input v-model="empForm.activo" type="checkbox" class="rounded border-gray-300 text-[#465FFF]" />
                            <span>Empleado activo</span>
                        </label>
                    </div>
                </div>
                <div class="px-6 py-3.5 bg-gray-50/75 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" @click="showEmpModal = false" class="px-4 py-2 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">Cancelar</button>
                    <button type="submit" :disabled="empForm.processing" class="px-4 py-2 rounded-xl bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5] disabled:opacity-60">
                        {{ empForm.processing ? 'Guardando...' : 'Guardar' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- LIGHTBOX FOTO DE ASISTENCIA -->
        <div v-if="lightboxPhoto" class="fixed inset-0 z-[60] flex flex-col items-center justify-center bg-gray-950/85 backdrop-blur-xs p-4 print:hidden" @click.self="lightboxPhoto = null">
            <div class="w-full max-w-lg flex items-center justify-between text-white mb-3 gap-3">
                <span class="text-xs font-semibold truncate">{{ lightboxPhoto.title }}</span>
                <button type="button" @click="lightboxPhoto = null" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-semibold">Cerrar</button>
            </div>
            <img :src="lightboxPhoto.src" :alt="lightboxPhoto.title" class="max-h-[80vh] max-w-full rounded-2xl shadow-2xl bg-white" />
        </div>
    </AuthenticatedLayout>
</template>
