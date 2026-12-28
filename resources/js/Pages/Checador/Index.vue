<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    employees: { type: Array, default: () => [] },
    attendances: { type: Array, default: () => [] },
    resumenDiario: { type: Array, default: () => [] },
    reporteSemanal: { type: Object, default: () => ({ dias: [], empleados: [], totales: {} }) },
    filters: { type: Object, default: () => ({}) },
    kioskUrl: { type: String, required: true },
    tipos: { type: Object, default: () => ({}) },
});

const activeTab = ref('semanal'); // 'semanal' | 'asistencias' | 'personal'
const recordsSubTab = ref('resumen'); // 'resumen' | 'bitacora'
const searchQuery = ref('');

const fechaInicio = ref(props.filters.fecha_inicio || '');
const fechaFin = ref(props.filters.fecha_fin || '');
const employeeFilter = ref(props.filters.employee_id || '');
const semanaRef = ref(props.filters.semana || props.reporteSemanal?.semana_inicio || '');
const copiedKiosk = ref(false);
const revealedPins = ref({});
const lightboxPhoto = ref(null);

const todayIso = computed(() => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
});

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

const setQuickRange = (mode) => {
    const today = new Date();
    const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    if (mode === 'hoy') {
        fechaInicio.value = fmt(today);
        fechaFin.value = fmt(today);
    } else if (mode === 'semana') {
        const start = new Date(today);
        start.setDate(today.getDate() - 6);
        fechaInicio.value = fmt(start);
        fechaFin.value = fmt(today);
    } else if (mode === 'mes') {
        const start = new Date(today.getFullYear(), today.getMonth(), 1);
        fechaInicio.value = fmt(start);
        fechaFin.value = fmt(today);
    }
    applyFilters();
};

const exportUrl = computed(() => {
    const params = new URLSearchParams();
    if (activeTab.value === 'semanal') {
        params.set('tipo', 'semanal');
        if (semanaRef.value) params.set('semana', semanaRef.value);
    } else {
        if (fechaInicio.value) params.set('fecha_inicio', fechaInicio.value);
        if (fechaFin.value) params.set('fecha_fin', fechaFin.value);
    }
    if (employeeFilter.value) params.set('employee_id', employeeFilter.value);
    return `${route('asistencias.export')}?${params.toString()}`;
});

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

// Métricas ejecutivas
const stats = computed(() => {
    const weeklyEmps = props.reporteSemanal?.empleados || [];
    const totalPunches = props.attendances.length;
    const totalDays = props.resumenDiario.length;
    const retardosRango = props.resumenDiario.filter((r) => r.es_retardo).length;
    const activos = props.employees.filter((e) => e.activo).length;
    const weeklyConRegistro = weeklyEmps.filter((e) => (e.dias_trabajados || 0) > 0 || (e.dias_incompletos || 0) > 0).length;
    const weeklyRetardos = weeklyEmps.reduce((acc, e) => acc + Number(e.retardos || 0), 0);
    const weeklyIncompletos = weeklyEmps.reduce((acc, e) => acc + Number(e.dias_incompletos || 0), 0);
    const weeklyDias = weeklyEmps.reduce((acc, e) => acc + Number(e.dias_trabajados || 0), 0);
    const punctualityPct = weeklyDias > 0
        ? Math.max(0, Math.min(100, Math.round(((weeklyDias - weeklyRetardos) / weeklyDias) * 100)))
        : 100;

    return {
        totalPunches,
        totalDays,
        retardosRango,
        activos,
        weeklyConRegistro,
        weeklyRetardos,
        weeklyIncompletos,
        weeklyDias,
        punctualityPct,
    };
});

// Filtrado instantáneo por buscador en todas las pestañas
const normalizedQuery = computed(() => searchQuery.value.trim().toLowerCase());

const filteredWeeklyEmployees = computed(() => {
    const list = props.reporteSemanal?.empleados || [];
    if (!normalizedQuery.value) return list;
    return list.filter((e) =>
        `${e.empleado || ''} ${e.puesto || ''}`.toLowerCase().includes(normalizedQuery.value)
    );
});

const filteredResumenDiario = computed(() => {
    const list = props.resumenDiario || [];
    if (!normalizedQuery.value) return list;
    return list.filter((r) =>
        `${r.empleado || ''} ${r.puesto || ''} ${r.fecha || ''}`.toLowerCase().includes(normalizedQuery.value)
    );
});

const filteredAttendances = computed(() => {
    const list = props.attendances || [];
    if (!normalizedQuery.value) return list;
    return list.filter((a) =>
        `${a.empleado || ''} ${a.puesto || ''} ${a.tipo_label || ''} ${a.fecha || ''}`.toLowerCase().includes(normalizedQuery.value)
    );
});

const filteredEmployees = computed(() => {
    const list = props.employees || [];
    if (!normalizedQuery.value) return list;
    return list.filter((e) =>
        `${e.nombre || ''} ${e.puesto || ''}`.toLowerCase().includes(normalizedQuery.value)
    );
});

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
    punchForm.fecha = preset.fecha || fechaInicio.value || todayIso.value;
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
    <Head title="Reloj Checador y Asistencias - CINSDEI" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- ENCABEZADO EJECUTIVO -->
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-1">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-widest text-gray-400">
                        Control de Asistencia
                    </p>
                    <h1 class="text-2xl font-bold text-gray-900 tracking-tight mt-0.5">
                        Reloj Checador
                    </h1>
                    <p class="text-sm text-gray-500 mt-0.5">
                        Cómputo semanal de horas trabajadas, incidencias, evidencias fotográficas y catálogo de personal.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <!-- Grupo Modo Tablet + Copiar URL -->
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
                            title="Copiar enlace de kiosco tablet"
                        >
                            <svg v-if="!copiedKiosk" class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <span>{{ copiedKiosk ? 'Copiado' : 'Copiar' }}</span>
                        </button>
                    </div>

                    <a
                        :href="exportUrl"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-gray-700 shadow-theme-xs hover:bg-gray-50 transition-colors"
                    >
                        <svg class="size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Exportar CSV
                    </a>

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

            <!-- 4 KPIs EJECUTIVOS SIMÉTRICOS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <!-- KPI 1: Horas Netas Semana -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-500">Horas Netas Semana</span>
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#ECF3FF] text-[#465FFF]">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline justify-between gap-2">
                        <h3 class="text-2xl font-bold text-gray-900 font-mono tabular-nums tracking-tight">
                            {{ reporteSemanal.totales?.horas_netas || '0h 00m' }}
                        </h3>
                        <span class="inline-flex items-center rounded-full bg-[#ECF3FF] px-2 py-0.5 text-[10px] font-mono font-semibold text-[#465FFF]">
                            {{ Number(reporteSemanal.totales?.horas_decimal || 0).toFixed(1) }} hrs
                        </span>
                    </div>
                    <div class="mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                        <span>Brutas <strong class="font-mono text-gray-700">{{ reporteSemanal.totales?.horas_brutas || '0h 00m' }}</strong></span>
                        <span>Comida <strong class="font-mono text-amber-700">-{{ reporteSemanal.totales?.horas_comida || '0h 00m' }}</strong></span>
                    </div>
                </div>

                <!-- KPI 2: Personal Activo -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-500">Personal Activo</span>
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline justify-between gap-2">
                        <h3 class="text-2xl font-bold text-gray-900 tabular-nums tracking-tight">
                            {{ stats.activos }}
                            <span class="text-sm font-medium text-gray-400">/ {{ employees.length }}</span>
                        </h3>
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                            {{ stats.weeklyConRegistro }} con registro
                        </span>
                    </div>
                    <div class="mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                        <span>Jornadas semana</span>
                        <strong class="text-gray-700 font-semibold">{{ stats.weeklyDias }} completadas</strong>
                    </div>
                </div>

                <!-- KPI 3: Registros y Evidencias -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-500">Registros del Rango</span>
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gray-100 text-gray-600">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline justify-between gap-2">
                        <h3 class="text-2xl font-bold text-gray-900 tabular-nums tracking-tight">
                            {{ stats.totalPunches }}
                        </h3>
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-600">
                            {{ stats.totalDays }} jornadas
                        </span>
                    </div>
                    <div class="mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                        <span>Sin salida (semana)</span>
                        <strong :class="stats.weeklyIncompletos > 0 ? 'text-amber-700' : 'text-emerald-700'" class="font-semibold">
                            {{ stats.weeklyIncompletos }}
                        </strong>
                    </div>
                </div>

                <!-- KPI 4: Puntualidad y Retardos -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-500">Retardos</span>
                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-xl"
                            :class="(activeTab === 'semanal' ? stats.weeklyRetardos : stats.retardosRango) > 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600'"
                        >
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline justify-between gap-2">
                        <h3
                            class="text-2xl font-bold tabular-nums tracking-tight"
                            :class="(activeTab === 'semanal' ? stats.weeklyRetardos : stats.retardosRango) > 0 ? 'text-rose-600' : 'text-gray-900'"
                        >
                            {{ activeTab === 'semanal' ? stats.weeklyRetardos : stats.retardosRango }}
                        </h3>
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-600">
                            {{ activeTab === 'semanal' ? 'Semana' : 'Rango' }}
                        </span>
                    </div>
                    <div class="mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                        <span>Puntualidad semanal</span>
                        <strong :class="stats.punctualityPct >= 90 ? 'text-emerald-700' : 'text-amber-700'" class="font-semibold">
                            {{ stats.punctualityPct }}%
                        </strong>
                    </div>
                </div>
            </div>

            <!-- CONTENEDOR PRINCIPAL CON PESTAÑAS + BUSCADOR -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden">
                <!-- Barra de pestañas TailAdmin v2 + buscador instantáneo -->
                <div class="px-5 pt-4 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex items-center gap-6 overflow-x-auto -mb-px">
                        <button
                            type="button"
                            @click="activeTab = 'semanal'"
                            class="pb-3 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap flex items-center gap-2"
                            :class="activeTab === 'semanal' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Reporte Semanal</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :class="activeTab === 'semanal' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'">
                                {{ reporteSemanal.empleados?.length || 0 }}
                            </span>
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'asistencias'"
                            class="pb-3 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap flex items-center gap-2"
                            :class="activeTab === 'asistencias' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Registros y Fotos</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :class="activeTab === 'asistencias' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'">
                                {{ attendances.length }}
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

                    <div class="relative w-full md:w-64 pb-3 md:pb-2.5">
                        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 -mt-1.5 md:-mt-1 size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.64 5.64a7.5 7.5 0 0010.61 10.61z" />
                        </svg>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Filtrar empleado o puesto..."
                            class="h-9 w-full rounded-xl border border-gray-200 bg-gray-50/70 pl-9 pr-7 text-xs text-gray-800 placeholder:text-gray-400 focus:border-[#465FFF] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#465FFF]/15"
                        />
                        <button
                            v-if="searchQuery"
                            type="button"
                            @click="searchQuery = ''"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 -mt-1.5 md:-mt-1 text-gray-400 hover:text-gray-700 text-sm font-bold"
                            aria-label="Limpiar filtro"
                        >
                            &times;
                        </button>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- PESTAÑA 1: REPORTE SEMANAL DE HORAS                       -->
                <!-- ========================================================= -->
                <div v-if="activeTab === 'semanal'">
                    <!-- Controles de semana -->
                    <div class="px-5 py-3.5 bg-gray-50/60 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex rounded-xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs">
                                <button
                                    type="button"
                                    @click="changeWeek(reporteSemanal.semana_anterior)"
                                    class="px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 hover:text-gray-900"
                                    title="Semana anterior"
                                >
                                    &larr; Anterior
                                </button>
                                <button
                                    type="button"
                                    @click="goCurrentWeek"
                                    class="px-3 py-1.5 border-x border-gray-200 text-xs font-semibold text-[#465FFF] bg-[#ECF3FF]/40 hover:bg-[#ECF3FF]"
                                >
                                    Semana actual
                                </button>
                                <button
                                    type="button"
                                    @click="changeWeek(reporteSemanal.semana_siguiente)"
                                    class="px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 hover:text-gray-900"
                                    title="Semana siguiente"
                                >
                                    Siguiente &rarr;
                                </button>
                            </div>

                            <input
                                v-model="semanaRef"
                                type="date"
                                @change="applyFilters"
                                class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15"
                                title="Elegir cualquier fecha de la semana"
                            />
                        </div>

                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-white border border-gray-200 px-3 py-1.5 font-medium text-gray-600">
                                <span class="text-gray-400">Periodo:</span>
                                <strong class="font-semibold text-gray-900">
                                    {{ formatDateShort(reporteSemanal.semana_inicio) }} – {{ formatDateShort(reporteSemanal.semana_fin) }}
                                </strong>
                            </span>
                            <span class="text-[11px] text-gray-400 hidden xl:inline">
                                Clic en cualquier día para registrar checada faltante
                            </span>
                        </div>
                    </div>

                    <div v-if="!filteredWeeklyEmployees.length" class="px-6 py-12 text-center">
                        <p class="text-sm font-medium text-gray-600">Sin empleados para mostrar</p>
                        <p class="text-xs text-gray-400 mt-1">Ajusta la búsqueda o da de alta empleados en el checador.</p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                    <th class="px-5 py-3.5 text-left sticky left-0 bg-gray-50 z-10 min-w-[210px]">Empleado</th>
                                    <th
                                        v-for="d in reporteSemanal.dias"
                                        :key="d.fecha"
                                        class="px-2 py-3.5 text-center whitespace-nowrap min-w-[96px]"
                                        :class="d.fecha === todayIso ? 'bg-[#ECF3FF]/70 text-[#465FFF]' : ''"
                                    >
                                        <span>{{ d.etiqueta }}</span>
                                        <span v-if="d.fecha === todayIso" class="block text-[9px] font-bold tracking-widest mt-0.5">HOY</span>
                                    </th>
                                    <th class="px-3 py-3.5 text-center whitespace-nowrap">Brutas</th>
                                    <th class="px-3 py-3.5 text-center whitespace-nowrap">Comida</th>
                                    <th class="px-4 py-3.5 text-center whitespace-nowrap bg-[#ECF3FF]/50 text-[#465FFF]">Netas</th>
                                    <th class="px-4 py-3.5 text-center whitespace-nowrap">Resumen</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr
                                    v-for="emp in filteredWeeklyEmployees"
                                    :key="emp.employee_id"
                                    class="hover:bg-gray-50/60 transition-colors"
                                >
                                    <td class="px-5 py-3 sticky left-0 bg-white z-10 whitespace-nowrap border-r border-gray-100/80">
                                        <div class="flex items-center gap-2.5">
                                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#ECF3FF] text-[11px] font-bold text-[#465FFF]">
                                                {{ initialsOf(emp.empleado) }}
                                            </div>
                                            <div class="min-w-0">
                                                <span class="font-semibold text-gray-900 block truncate max-w-[165px]">{{ emp.empleado }}</span>
                                                <span v-if="emp.puesto" class="text-[11px] text-gray-400 block truncate max-w-[165px]">{{ emp.puesto }}</span>
                                            </div>
                                        </div>
                                    </td>

                                    <td
                                        v-for="d in reporteSemanal.dias"
                                        :key="d.fecha"
                                        @click="openCellPunch(emp, d.fecha, emp.dias[d.fecha])"
                                        class="px-1.5 py-2 text-center whitespace-nowrap cursor-pointer align-middle"
                                        :class="d.fecha === todayIso ? 'bg-[#ECF3FF]/20' : ''"
                                        title="Clic para agregar checada en este día"
                                    >
                                        <div
                                            v-if="emp.dias[d.fecha]"
                                            class="group/cell rounded-xl border px-2 py-1.5 transition-all"
                                            :class="emp.dias[d.fecha].incompleta
                                                ? 'border-amber-200 bg-amber-50/70 hover:border-amber-300'
                                                : 'border-gray-100 bg-gray-50/70 hover:border-[#465FFF]/40 hover:bg-[#ECF3FF]/35'"
                                        >
                                            <span
                                                v-if="emp.dias[d.fecha].horas_netas"
                                                class="font-mono font-bold text-gray-900 block text-[12px]"
                                            >
                                                {{ emp.dias[d.fecha].horas_netas }}
                                            </span>
                                            <span
                                                v-else-if="emp.dias[d.fecha].incompleta"
                                                class="text-[10px] font-bold text-amber-700 block"
                                            >
                                                + Sin salida
                                            </span>
                                            <span
                                                v-if="emp.dias[d.fecha].entrada || emp.dias[d.fecha].salida"
                                                class="text-[10px] font-mono text-gray-500 block mt-0.5"
                                            >
                                                {{ emp.dias[d.fecha].entrada || '--:--' }}–{{ emp.dias[d.fecha].salida || '--:--' }}
                                            </span>
                                            <span
                                                v-if="emp.dias[d.fecha].minutos_comida > 0"
                                                class="text-[9px] font-mono font-semibold text-amber-700 block"
                                            >
                                                -{{ emp.dias[d.fecha].minutos_comida }}m com.
                                            </span>
                                        </div>
                                        <div
                                            v-else
                                            class="group/empty rounded-xl border border-dashed border-transparent hover:border-[#465FFF]/35 hover:bg-[#ECF3FF]/30 py-2.5 transition-all"
                                        >
                                            <span class="text-gray-300 group-hover/empty:hidden">—</span>
                                            <span class="hidden group-hover/empty:inline text-[11px] font-bold text-[#465FFF]">+</span>
                                        </div>
                                    </td>

                                    <td class="px-3 py-3 text-center font-mono text-gray-600 whitespace-nowrap">
                                        {{ emp.horas_brutas }}
                                    </td>
                                    <td class="px-3 py-3 text-center font-mono whitespace-nowrap" :class="emp.minutos_comida > 0 ? 'text-amber-700' : 'text-gray-400'">
                                        {{ emp.minutos_comida > 0 ? '-' + emp.horas_comida : '0h 00m' }}
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap bg-[#ECF3FF]/35">
                                        <span class="font-mono font-bold text-sm text-[#465FFF] block">
                                            {{ emp.horas_netas }}
                                        </span>
                                        <span class="text-[10px] font-mono text-gray-500">
                                            {{ Number(emp.horas_decimal).toFixed(2) }}h
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        <div class="flex flex-col items-center gap-1">
                                            <span class="font-semibold text-gray-800">{{ emp.dias_trabajados }} días</span>
                                            <div class="flex items-center gap-1">
                                                <span
                                                    v-if="emp.retardos > 0"
                                                    class="inline-flex px-1.5 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[10px] font-semibold"
                                                >
                                                    {{ emp.retardos }} ret
                                                </span>
                                                <span
                                                    v-if="emp.dias_incompletos > 0"
                                                    class="inline-flex px-1.5 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[10px] font-semibold"
                                                >
                                                    {{ emp.dias_incompletos }} inc
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-gray-50/90 font-bold text-gray-800 border-t border-gray-200">
                                <tr>
                                    <td :colspan="(reporteSemanal.dias?.length || 7) + 1" class="px-5 py-3.5 text-right uppercase text-[11px] tracking-wider text-gray-500">
                                        Totales del Equipo
                                    </td>
                                    <td class="px-3 py-3.5 text-center font-mono text-gray-700">{{ reporteSemanal.totales?.horas_brutas }}</td>
                                    <td class="px-3 py-3.5 text-center font-mono text-amber-700">-{{ reporteSemanal.totales?.horas_comida }}</td>
                                    <td class="px-4 py-3.5 text-center font-mono text-[#465FFF] bg-[#ECF3FF]/60">
                                        <span class="text-sm block">{{ reporteSemanal.totales?.horas_netas }}</span>
                                        <span class="text-[10px] font-normal text-gray-600">
                                            {{ Number(reporteSemanal.totales?.horas_decimal || 0).toFixed(2) }} hrs
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center text-[11px] text-gray-500 font-semibold">
                                        {{ stats.weeklyDias }}d
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- PESTAÑA 2: REGISTROS Y FOTOS                              -->
                <!-- ========================================================= -->
                <div v-else-if="activeTab === 'asistencias'">
                    <!-- Filtros de rango + sub-pestaña Resumen / Bitácora -->
                    <div class="px-5 py-4 bg-gray-50/60 border-b border-gray-100 space-y-3">
                        <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1 max-w-2xl">
                                <div>
                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-500 mb-1">Desde</label>
                                    <input v-model="fechaInicio" type="date" @change="applyFilters" class="w-full h-9 rounded-xl border border-gray-200 bg-white text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-500 mb-1">Hasta</label>
                                    <input v-model="fechaFin" type="date" @change="applyFilters" class="w-full h-9 rounded-xl border border-gray-200 bg-white text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-500 mb-1">Empleado</label>
                                    <select v-model="employeeFilter" @change="applyFilters" class="w-full h-9 rounded-xl border border-gray-200 bg-white text-xs text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15">
                                        <option value="">Todos los empleados</option>
                                        <option v-for="e in employees" :key="e.id" :value="String(e.id)">
                                            {{ e.nombre }}
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between xl:justify-end gap-2.5">
                                <div class="inline-flex rounded-xl border border-gray-200 bg-white p-0.5 text-xs font-semibold">
                                    <button type="button" @click="setQuickRange('hoy')" class="px-2.5 py-1.5 rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900">
                                        Hoy
                                    </button>
                                    <button type="button" @click="setQuickRange('semana')" class="px-2.5 py-1.5 rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900">
                                        7 días
                                    </button>
                                    <button type="button" @click="setQuickRange('mes')" class="px-2.5 py-1.5 rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900">
                                        Este mes
                                    </button>
                                </div>

                                <div class="inline-flex rounded-xl bg-gray-200/75 p-0.5 text-xs font-semibold">
                                    <button
                                        type="button"
                                        @click="recordsSubTab = 'resumen'"
                                        class="px-3 py-1.5 rounded-lg transition-all"
                                        :class="recordsSubTab === 'resumen' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                                    >
                                        Resumen Diario ({{ filteredResumenDiario.length }})
                                    </button>
                                    <button
                                        type="button"
                                        @click="recordsSubTab = 'bitacora'"
                                        class="px-3 py-1.5 rounded-lg transition-all"
                                        :class="recordsSubTab === 'bitacora' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                                    >
                                        Bitácora ({{ filteredAttendances.length }})
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SUB-TAB A: RESUMEN DIARIO -->
                    <div v-if="recordsSubTab === 'resumen'">
                        <div v-if="filteredResumenDiario.length === 0" class="px-6 py-12 text-center">
                            <p class="text-sm font-medium text-gray-600">Sin jornadas registradas en este rango</p>
                            <p class="text-xs text-gray-400 mt-1">Amplía las fechas o registra una checada manual.</p>
                        </div>

                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-5 py-3.5 text-left">Fecha</th>
                                        <th class="px-4 py-3.5 text-left">Empleado</th>
                                        <th class="px-3 py-3.5 text-center">Entrada</th>
                                        <th class="px-3 py-3.5 text-center">Comida</th>
                                        <th class="px-3 py-3.5 text-center">Salida</th>
                                        <th class="px-3 py-3.5 text-center">Horas Netas</th>
                                        <th class="px-3 py-3.5 text-center">Estatus</th>
                                        <th class="px-4 py-3.5 text-left">Evidencia</th>
                                        <th class="px-4 py-3.5 text-right">Acción</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="row in filteredResumenDiario" :key="row.key" class="hover:bg-gray-50/70 transition-colors">
                                        <td class="px-5 py-3 font-mono text-gray-600 whitespace-nowrap">{{ row.fecha }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-2.5">
                                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#ECF3FF] text-[11px] font-bold text-[#465FFF]">
                                                    {{ initialsOf(row.empleado) }}
                                                </div>
                                                <div>
                                                    <span class="font-semibold text-gray-900 block">{{ row.empleado }}</span>
                                                    <span v-if="row.puesto" class="text-[11px] text-gray-400">{{ row.puesto }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-3 py-3 text-center whitespace-nowrap">
                                            <span v-if="row.entrada" class="inline-flex rounded-lg bg-emerald-50 px-2 py-0.5 font-mono font-bold text-emerald-700">
                                                {{ row.entrada }}
                                            </span>
                                            <span v-else class="text-gray-300">—</span>
                                        </td>
                                        <td class="px-3 py-3 text-center font-mono text-gray-600 whitespace-nowrap">
                                            <span v-if="row.comida_inicio || row.comida_fin">
                                                {{ row.comida_inicio || '--:--' }} – {{ row.comida_fin || '--:--' }}
                                            </span>
                                            <span v-else class="text-gray-300">—</span>
                                        </td>
                                        <td class="px-3 py-3 text-center whitespace-nowrap">
                                            <span v-if="row.salida" class="inline-flex rounded-lg bg-gray-100 px-2 py-0.5 font-mono font-bold text-gray-800">
                                                {{ row.salida }}
                                            </span>
                                            <span v-else class="inline-flex rounded-lg bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700">
                                                Pendiente
                                            </span>
                                        </td>
                                        <td class="px-3 py-3 text-center font-mono font-bold text-[#465FFF] whitespace-nowrap">
                                            {{ row.horas_netas || '—' }}
                                        </td>
                                        <td class="px-3 py-3 text-center whitespace-nowrap">
                                            <span
                                                v-if="row.es_retardo"
                                                class="inline-flex px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 font-semibold text-[11px]"
                                            >
                                                Retardo +{{ row.minutos_retardo }}m
                                            </span>
                                            <span
                                                v-else-if="row.entrada"
                                                class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[11px]"
                                            >
                                                Puntual
                                            </span>
                                            <span v-else class="text-gray-300">—</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div v-if="row.fotos?.length" class="flex items-center gap-1.5">
                                                <button
                                                    v-for="f in row.fotos"
                                                    :key="f.id"
                                                    type="button"
                                                    @click="lightboxPhoto = { src: '/storage/' + f.path, title: `${row.empleado} — ${f.tipo} (${row.fecha} ${f.hora})` }"
                                                    class="h-9 w-9 rounded-lg overflow-hidden border border-gray-200 hover:border-[#465FFF] hover:scale-105 transition-all shrink-0"
                                                    :title="`${f.tipo} ${f.hora}`"
                                                >
                                                    <img :src="'/storage/' + f.path" :alt="f.tipo" class="h-full w-full object-cover" />
                                                </button>
                                            </div>
                                            <span v-else class="text-[11px] text-gray-400">Sin foto</span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <button
                                                type="button"
                                                @click="openCellPunch({ employee_id: row.employee_id }, row.fecha, row)"
                                                class="text-[11px] font-semibold text-[#465FFF] hover:underline"
                                            >
                                                + Checada
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- SUB-TAB B: BITÁCORA DETALLADA DE CHECADAS -->
                    <div v-else>
                        <div v-if="filteredAttendances.length === 0" class="px-6 py-12 text-center">
                            <p class="text-sm font-medium text-gray-600">Sin checadas registradas</p>
                            <p class="text-xs text-gray-400 mt-1">Ajusta los filtros de fecha o empleado.</p>
                        </div>

                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                        <th class="px-5 py-3.5 text-left">Evidencia</th>
                                        <th class="px-4 py-3.5 text-left">Fecha y Hora</th>
                                        <th class="px-4 py-3.5 text-left">Empleado</th>
                                        <th class="px-3 py-3.5 text-center">Movimiento</th>
                                        <th class="px-5 py-3.5 text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="att in filteredAttendances" :key="att.id" class="hover:bg-gray-50/70 transition-colors">
                                        <td class="px-5 py-2.5">
                                            <button
                                                v-if="att.foto_path"
                                                type="button"
                                                @click="lightboxPhoto = { src: '/storage/' + att.foto_path, title: `${att.empleado} — ${att.tipo_label} (${att.fecha} ${att.hora})` }"
                                                class="h-11 w-11 rounded-xl overflow-hidden border border-gray-200 hover:border-[#465FFF] transition-colors"
                                            >
                                                <img :src="'/storage/' + att.foto_path" :alt="att.empleado" class="h-full w-full object-cover" />
                                            </button>
                                            <span v-else class="inline-flex px-2.5 py-1 rounded-lg bg-gray-100 text-gray-600 text-[11px] font-semibold" :title="att.notas || 'Registro manual'">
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
                                            <span
                                                class="inline-flex px-2.5 py-0.5 rounded-full border text-[11px] font-semibold"
                                                :class="tipoBadgeClass(att.tipo)"
                                            >
                                                {{ att.tipo_label }}
                                            </span>
                                            <span v-if="att.es_retardo" class="ml-1.5 text-[11px] font-semibold text-rose-600">
                                                +{{ att.minutos_retardo }}m
                                            </span>
                                        </td>
                                        <td class="px-5 py-2.5 text-right whitespace-nowrap">
                                            <button
                                                type="button"
                                                @click="deleteAttendance(att)"
                                                class="text-xs font-semibold text-rose-600 hover:text-rose-800 hover:underline"
                                            >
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
                <!-- PESTAÑA 3: PERSONAL Y PINS                                -->
                <!-- ========================================================= -->
                <div v-else>
                    <div v-if="filteredEmployees.length === 0" class="px-6 py-12 text-center space-y-3">
                        <p class="text-sm font-semibold text-gray-700">No hay empleados para mostrar</p>
                        <p class="text-xs text-gray-400">Agrega a cada colaborador con su PIN de 4 dígitos y hora de entrada.</p>
                        <button
                            type="button"
                            @click="openCreateEmployee"
                            class="inline-flex px-4 py-2 rounded-xl bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5]"
                        >
                            + Agregar Empleado
                        </button>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                    <th class="px-5 py-3.5 text-left">Empleado</th>
                                    <th class="px-4 py-3.5 text-left">Puesto</th>
                                    <th class="px-3 py-3.5 text-center">PIN Acceso</th>
                                    <th class="px-3 py-3.5 text-center">Horario Entrada</th>
                                    <th class="px-3 py-3.5 text-center">Estado</th>
                                    <th class="px-5 py-3.5 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="emp in filteredEmployees" :key="emp.id" class="hover:bg-gray-50/70 transition-colors">
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-2.5">
                                            <div
                                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[11px] font-bold"
                                                :class="emp.activo ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-400'"
                                            >
                                                {{ initialsOf(emp.nombre) }}
                                            </div>
                                            <span class="font-semibold text-gray-900">{{ emp.nombre }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-gray-600">{{ emp.puesto || '—' }}</td>
                                    <td class="px-3 py-3.5 text-center">
                                        <span class="inline-flex items-center gap-2 rounded-lg bg-gray-50 border border-gray-200 px-2.5 py-1 font-mono">
                                            <strong class="text-gray-800 tracking-widest">
                                                {{ revealedPins[emp.id] ? emp.pin : '••••' }}
                                            </strong>
                                            <button
                                                type="button"
                                                @click="revealedPins[emp.id] = !revealedPins[emp.id]"
                                                class="font-sans text-[11px] font-semibold text-[#465FFF] hover:underline"
                                            >
                                                {{ revealedPins[emp.id] ? 'Ocultar' : 'Ver' }}
                                            </button>
                                        </span>
                                    </td>
                                    <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                        <span class="font-mono font-semibold text-gray-800">{{ emp.hora_entrada || 'Libre' }}</span>
                                        <span v-if="emp.hora_entrada" class="ml-1.5 text-[11px] text-gray-400">(+{{ emp.tolerancia_minutos }}m)</span>
                                    </td>
                                    <td class="px-3 py-3.5 text-center">
                                        <span
                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                            :class="emp.activo ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500'"
                                        >
                                            <span class="size-1.5 rounded-full" :class="emp.activo ? 'bg-emerald-500' : 'bg-gray-400'"></span>
                                            {{ emp.activo ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-3">
                                        <button type="button" @click="openEditEmployee(emp)" class="font-semibold text-[#465FFF] hover:underline">
                                            Editar
                                        </button>
                                        <button type="button" @click="deleteEmployee(emp)" class="font-semibold text-rose-600 hover:underline">
                                            Eliminar
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL AGREGAR CHECADA MANUAL -->
        <div
            v-if="showPunchModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-xs p-4"
            @click.self="showPunchModal = false"
        >
            <form
                @submit.prevent="savePunch"
                class="w-full max-w-md rounded-2xl bg-white shadow-theme-lg border border-gray-200 overflow-hidden"
            >
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Agregar Checada Manual</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Se registrará en el reporte semanal y en la bitácora.</p>
                    </div>
                    <button type="button" @click="showPunchModal = false" class="text-gray-400 hover:text-gray-700 text-xl font-bold leading-none">
                        &times;
                    </button>
                </div>

                <div class="p-6 space-y-3.5 text-xs">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Empleado *</label>
                        <select v-model="punchForm.employee_id" required class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]">
                            <option value="">Selecciona un empleado...</option>
                            <option v-for="e in employees" :key="e.id" :value="String(e.id)">
                                {{ e.nombre }}{{ e.puesto ? ' — ' + e.puesto : '' }}
                            </option>
                        </select>
                        <p v-if="punchForm.errors.employee_id" class="text-rose-600 mt-1">{{ punchForm.errors.employee_id }}</p>
                    </div>

                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Tipo de movimiento *</label>
                        <select v-model="punchForm.tipo" required class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]">
                            <option v-for="(label, key) in tipos" :key="key" :value="key">
                                {{ label }}
                            </option>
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
                        <input
                            v-model="punchForm.notas"
                            type="text"
                            maxlength="255"
                            placeholder="Ej. Olvidó checar salida"
                            class="w-full h-10 rounded-xl border-gray-300 text-sm focus:border-[#465FFF] focus:ring-[#465FFF]"
                        />
                        <p v-if="punchForm.errors.notas" class="text-rose-600 mt-1">{{ punchForm.errors.notas }}</p>
                    </div>
                </div>

                <div class="px-6 py-3.5 bg-gray-50/75 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" @click="showPunchModal = false" class="px-4 py-2 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="punchForm.processing" class="px-4 py-2 rounded-xl bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5] disabled:opacity-60">
                        {{ punchForm.processing ? 'Guardando...' : 'Guardar Checada' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- MODAL ALTA / EDICIÓN DE EMPLEADO -->
        <div
            v-if="showEmpModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-xs p-4"
            @click.self="showEmpModal = false"
        >
            <form
                @submit.prevent="saveEmployee"
                class="w-full max-w-md rounded-2xl bg-white shadow-theme-lg border border-gray-200 overflow-hidden"
            >
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">
                            {{ editingEmployee ? 'Editar Empleado' : 'Nuevo Empleado' }}
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Configura su PIN de 4 dígitos y horario de entrada.</p>
                    </div>
                    <button type="button" @click="showEmpModal = false" class="text-gray-400 hover:text-gray-700 text-xl font-bold leading-none">
                        &times;
                    </button>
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
                                <button type="button" @click="generateRandomPin" class="px-2.5 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-[11px] font-semibold text-gray-700 shrink-0">
                                    Azar
                                </button>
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
                    <button type="button" @click="showEmpModal = false" class="px-4 py-2 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="empForm.processing" class="px-4 py-2 rounded-xl bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5] disabled:opacity-60">
                        {{ empForm.processing ? 'Guardando...' : 'Guardar' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- LIGHTBOX FOTO DE ASISTENCIA -->
        <div
            v-if="lightboxPhoto"
            class="fixed inset-0 z-[60] flex flex-col items-center justify-center bg-gray-950/85 backdrop-blur-xs p-4"
            @click.self="lightboxPhoto = null"
        >
            <div class="w-full max-w-lg flex items-center justify-between text-white mb-3 gap-3">
                <span class="text-xs font-semibold truncate">{{ lightboxPhoto.title }}</span>
                <button type="button" @click="lightboxPhoto = null" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-semibold transition-colors">
                    Cerrar
                </button>
            </div>
            <img :src="lightboxPhoto.src" :alt="lightboxPhoto.title" class="max-h-[80vh] max-w-full rounded-2xl shadow-2xl bg-white" />
        </div>
    </AuthenticatedLayout>
</template>
