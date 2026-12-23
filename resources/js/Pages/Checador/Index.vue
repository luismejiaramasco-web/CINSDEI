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
const fechaInicio = ref(props.filters.fecha_inicio || '');
const fechaFin = ref(props.filters.fecha_fin || '');
const employeeFilter = ref(props.filters.employee_id || '');
const semanaRef = ref(props.filters.semana || props.reporteSemanal?.semana_inicio || '');
const copiedKiosk = ref(false);
const revealedPins = ref({});
const lightboxPhoto = ref(null);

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
    const today = new Date();
    const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    semanaRef.value = fmt(today);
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
        setTimeout(() => { copiedKiosk.value = false; }, 2500);
    } catch {
        // Silencioso
    }
};

const stats = computed(() => {
    const totalPunches = props.attendances.length;
    const totalDays = props.resumenDiario.length;
    const retardos = props.resumenDiario.filter((r) => r.es_retardo).length;
    const activos = props.employees.filter((e) => e.activo).length;
    return { totalPunches, totalDays, retardos, activos };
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
    punchForm.fecha = preset.fecha || fechaInicio.value || new Date().toISOString().slice(0, 10);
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
    if (tipo === 'comida_fin') return 'bg-blue-50 text-blue-700 border-blue-200';
    return 'bg-gray-100 text-gray-800 border-gray-300';
};
</script>

<template>
    <Head title="Reloj Checador y Asistencias - CINSDEI" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Encabezado y acciones de Kiosco -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        Reloj Checador y Asistencias
                    </h1>
                    <p class="text-sm text-gray-500 mt-0.5">
                        Control de entradas, comida, salidas con fotografía en tablet y gestión de PINs del personal.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        :href="kioskUrl"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#465FFF] text-white text-xs sm:text-sm font-semibold shadow-theme-xs hover:bg-[#3641F5]"
                    >
                        Abrir Modo Tablet
                    </a>
                    <button
                        type="button"
                        @click="copyKioskLink"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        {{ copiedKiosk ? 'Enlace copiado' : 'Copiar Enlace Tablet' }}
                    </button>
                    <a
                        :href="exportUrl"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Exportar CSV
                    </a>
                    <button
                        type="button"
                        @click="openAddPunch()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-600 text-white text-xs sm:text-sm font-semibold hover:bg-emerald-700"
                    >
                        + Agregar Checada
                    </button>
                    <button
                        type="button"
                        @click="openCreateEmployee"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-gray-900 text-white text-xs sm:text-sm font-semibold hover:bg-black"
                    >
                        + Nuevo Empleado
                    </button>
                </div>
            </div>

            <!-- Tarjetas KPI -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 block">Personal Activo</span>
                    <div class="mt-1 text-2xl font-extrabold text-gray-900">{{ stats.activos }}</div>
                    <span class="text-[11px] text-gray-400">de {{ employees.length }} registrados</span>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#465FFF] block">Jornadas</span>
                    <div class="mt-1 text-2xl font-extrabold text-gray-900">{{ stats.totalDays }}</div>
                    <span class="text-[11px] text-gray-400">En el rango filtrado</span>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 block">Checadas Totales</span>
                    <div class="mt-1 text-2xl font-extrabold text-emerald-700">{{ stats.totalPunches }}</div>
                    <span class="text-[11px] text-gray-400">Con evidencia fotográfica</span>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 block">Retardos</span>
                    <div class="mt-1 text-2xl font-extrabold" :class="stats.retardos > 0 ? 'text-red-600' : 'text-gray-900'">
                        {{ stats.retardos }}
                    </div>
                    <span class="text-[11px] text-gray-400">Entradas fuera de tolerancia</span>
                </div>
            </div>

            <!-- Pestañas -->
            <div class="flex flex-wrap items-center gap-2 border-b border-gray-200">
                <button
                    type="button"
                    @click="activeTab = 'semanal'"
                    class="px-4 py-2.5 text-sm font-bold border-b-2 transition-colors"
                    :class="activeTab === 'semanal' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                >
                    Reporte Semanal de Horas
                </button>
                <button
                    type="button"
                    @click="activeTab = 'asistencias'"
                    class="px-4 py-2.5 text-sm font-bold border-b-2 transition-colors"
                    :class="activeTab === 'asistencias' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                >
                    Registros de Asistencia
                </button>
                <button
                    type="button"
                    @click="activeTab = 'personal'"
                    class="px-4 py-2.5 text-sm font-bold border-b-2 transition-colors"
                    :class="activeTab === 'personal' ? 'border-[#465FFF] text-[#465FFF]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                >
                    Personal y PINs ({{ employees.length }})
                </button>
            </div>

            <!-- PESTAÑA 0: REPORTE SEMANAL DE HORAS -->
            <div v-if="activeTab === 'semanal'" class="space-y-4">
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="changeWeek(reporteSemanal.semana_anterior)"
                            class="px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-xs font-semibold text-gray-700"
                        >
                            &laquo; Semana anterior
                        </button>
                        <button
                            type="button"
                            @click="goCurrentWeek"
                            class="px-3 py-2 rounded-lg border border-[#465FFF]/30 bg-[#465FFF]/5 hover:bg-[#465FFF]/10 text-xs font-bold text-[#465FFF]"
                        >
                            Semana actual
                        </button>
                        <button
                            type="button"
                            @click="changeWeek(reporteSemanal.semana_siguiente)"
                            class="px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-xs font-semibold text-gray-700"
                        >
                            Semana siguiente &raquo;
                        </button>
                        <input
                            v-model="semanaRef"
                            type="date"
                            @change="applyFilters"
                            class="h-9 rounded-lg border-gray-300 text-xs"
                            title="Elegir cualquier fecha de la semana"
                        />
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold text-gray-600">
                            Del <strong class="font-mono text-gray-900">{{ reporteSemanal.semana_inicio }}</strong> al <strong class="font-mono text-gray-900">{{ reporteSemanal.semana_fin }}</strong>
                        </span>
                        <a
                            :href="exportUrl"
                            class="inline-flex items-center px-3 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700"
                        >
                            Exportar CSV Semanal
                        </a>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/70 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-gray-600">
                            Horas Trabajadas por Semana (Entrada a Salida menos Comida) — {{ reporteSemanal.empleados?.length || 0 }} empleados
                        </h2>
                        <span class="text-[11px] text-gray-500">
                            Total equipo: <strong class="text-gray-900 font-mono">{{ reporteSemanal.totales?.horas_netas || '0h 00m' }}</strong>
                            ({{ reporteSemanal.totales?.horas_decimal ?? 0 }} hrs)
                        </span>
                    </div>

                    <div v-if="!reporteSemanal.empleados?.length" class="p-8 text-center text-xs text-gray-400">
                        No hay empleados registrados en el reloj checador.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50 text-[11px] font-bold uppercase text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 text-left sticky left-0 bg-gray-50 z-10">Empleado</th>
                                    <th
                                        v-for="d in reporteSemanal.dias"
                                        :key="d.fecha"
                                        class="px-2.5 py-3 text-center whitespace-nowrap"
                                    >
                                        {{ d.etiqueta }}
                                    </th>
                                    <th class="px-3 py-3 text-center whitespace-nowrap">Brutas</th>
                                    <th class="px-3 py-3 text-center whitespace-nowrap">Comida</th>
                                    <th class="px-4 py-3 text-center whitespace-nowrap bg-[#465FFF]/5 text-[#465FFF]">Horas Semana</th>
                                    <th class="px-3 py-3 text-center whitespace-nowrap">Días / Ret.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="emp in reporteSemanal.empleados" :key="emp.employee_id" class="hover:bg-gray-50/70">
                                    <td class="px-4 py-3 sticky left-0 bg-white z-10 whitespace-nowrap">
                                        <span class="font-bold text-gray-900 block">{{ emp.empleado }}</span>
                                        <span v-if="emp.puesto" class="text-[11px] text-gray-400">{{ emp.puesto }}</span>
                                    </td>
                                    <td
                                        v-for="d in reporteSemanal.dias"
                                        :key="d.fecha"
                                        @click="openCellPunch(emp, d.fecha, emp.dias[d.fecha])"
                                        class="px-2.5 py-2.5 text-center whitespace-nowrap cursor-pointer hover:bg-[#465FFF]/5 transition-colors"
                                        title="Clic para agregar checada faltante en este día"
                                    >
                                        <template v-if="emp.dias[d.fecha]">
                                            <span
                                                v-if="emp.dias[d.fecha].horas_netas"
                                                class="font-mono font-bold text-gray-900 block"
                                            >
                                                {{ emp.dias[d.fecha].horas_netas }}
                                            </span>
                                            <span
                                                v-else-if="emp.dias[d.fecha].incompleta"
                                                class="inline-flex px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold"
                                                title="Falta checada de salida — clic para agregarla"
                                            >
                                                + Sin salida
                                            </span>
                                            <span
                                                v-if="emp.dias[d.fecha].entrada || emp.dias[d.fecha].salida"
                                                class="text-[10px] font-mono text-gray-400 block"
                                            >
                                                {{ emp.dias[d.fecha].entrada || '--:--' }}–{{ emp.dias[d.fecha].salida || '--:--' }}
                                            </span>
                                            <span
                                                v-if="emp.dias[d.fecha].minutos_comida > 0"
                                                class="text-[10px] font-mono text-amber-600 block"
                                            >
                                                -{{ emp.dias[d.fecha].minutos_comida }}m com.
                                            </span>
                                        </template>
                                        <span v-else class="text-gray-300 hover:text-[#465FFF] font-semibold">—</span>
                                    </td>
                                    <td class="px-3 py-3 text-center font-mono text-gray-600 whitespace-nowrap">
                                        {{ emp.horas_brutas }}
                                    </td>
                                    <td class="px-3 py-3 text-center font-mono text-amber-700 whitespace-nowrap">
                                        {{ emp.minutos_comida > 0 ? '-' + emp.horas_comida : '0h 00m' }}
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap bg-[#465FFF]/5">
                                        <span class="font-mono font-extrabold text-sm text-[#465FFF] block">
                                            {{ emp.horas_netas }}
                                        </span>
                                        <span class="text-[10px] font-mono text-gray-500">
                                            {{ Number(emp.horas_decimal).toFixed(2) }} hrs
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                        <span class="font-bold text-gray-800">{{ emp.dias_trabajados }}d</span>
                                        <span
                                            v-if="emp.retardos > 0"
                                            class="ml-1 inline-flex px-1.5 py-0.5 rounded-full bg-red-50 text-red-700 text-[10px] font-bold"
                                        >
                                            {{ emp.retardos }} ret
                                        </span>
                                        <span
                                            v-if="emp.dias_incompletos > 0"
                                            class="block text-[10px] text-amber-600 font-semibold"
                                        >
                                            {{ emp.dias_incompletos }} sin salida
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-gray-50 font-bold text-gray-800 border-t-2 border-gray-200">
                                <tr>
                                    <td :colspan="(reporteSemanal.dias?.length || 7) + 1" class="px-4 py-3 text-right uppercase text-[11px] text-gray-500">
                                        Totales de la Semana
                                    </td>
                                    <td class="px-3 py-3 text-center font-mono">{{ reporteSemanal.totales?.horas_brutas }}</td>
                                    <td class="px-3 py-3 text-center font-mono text-amber-700">-{{ reporteSemanal.totales?.horas_comida }}</td>
                                    <td class="px-4 py-3 text-center font-mono text-[#465FFF] bg-[#465FFF]/10">
                                        {{ reporteSemanal.totales?.horas_netas }}
                                        <span class="block text-[10px] font-normal text-gray-600">
                                            {{ Number(reporteSemanal.totales?.horas_decimal || 0).toFixed(2) }} hrs
                                        </span>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- PESTAÑA 1: ASISTENCIAS -->
            <div v-else-if="activeTab === 'asistencias'" class="space-y-5">
                <!-- Filtros -->
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs flex flex-col lg:flex-row lg:items-end justify-between gap-3">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Desde</label>
                            <input v-model="fechaInicio" type="date" @change="applyFilters" class="w-full h-10 rounded-lg border-gray-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Hasta</label>
                            <input v-model="fechaFin" type="date" @change="applyFilters" class="w-full h-10 rounded-lg border-gray-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Empleado</label>
                            <select v-model="employeeFilter" @change="applyFilters" class="w-full h-10 rounded-lg border-gray-300 text-xs">
                                <option value="">Todos los empleados</option>
                                <option v-for="e in employees" :key="e.id" :value="String(e.id)">
                                    {{ e.nombre }}
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="setQuickRange('hoy')" class="px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-xs font-semibold text-gray-700">
                            Hoy
                        </button>
                        <button type="button" @click="setQuickRange('semana')" class="px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-xs font-semibold text-gray-700">
                            Últimos 7 días
                        </button>
                        <button type="button" @click="setQuickRange('mes')" class="px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-xs font-semibold text-gray-700">
                            Este mes
                        </button>
                    </div>
                </div>

                <!-- Resumen diario por empleado -->
                <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-gray-600">
                            Resumen Diario por Empleado ({{ resumenDiario.length }})
                        </h2>
                    </div>

                    <div v-if="resumenDiario.length === 0" class="p-8 text-center text-xs text-gray-400">
                        No hay asistencias registradas en el rango seleccionado.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50 text-[11px] font-bold uppercase text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 text-left">Fecha</th>
                                    <th class="px-4 py-3 text-left">Empleado</th>
                                    <th class="px-3 py-3 text-center">Entrada</th>
                                    <th class="px-3 py-3 text-center">Salida Comida</th>
                                    <th class="px-3 py-3 text-center">Regreso Comida</th>
                                    <th class="px-3 py-3 text-center">Salida</th>
                                    <th class="px-3 py-3 text-center">Horas Netas</th>
                                    <th class="px-3 py-3 text-center">Estatus</th>
                                    <th class="px-4 py-3 text-left">Fotos</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="row in resumenDiario" :key="row.key">
                                    <td class="px-4 py-3 font-mono text-gray-600 whitespace-nowrap">{{ row.fecha }}</td>
                                    <td class="px-4 py-3">
                                        <span class="font-bold text-gray-900 block">{{ row.empleado }}</span>
                                        <span v-if="row.puesto" class="text-[11px] text-gray-400">{{ row.puesto }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-center font-mono font-bold text-emerald-700">{{ row.entrada || '—' }}</td>
                                    <td class="px-3 py-3 text-center font-mono text-amber-700">{{ row.comida_inicio || '—' }}</td>
                                    <td class="px-3 py-3 text-center font-mono text-blue-700">{{ row.comida_fin || '—' }}</td>
                                    <td class="px-3 py-3 text-center font-mono font-bold text-gray-800">{{ row.salida || '—' }}</td>
                                    <td class="px-3 py-3 text-center font-mono font-semibold text-gray-700">{{ row.horas_netas || '—' }}</td>
                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                        <span
                                            v-if="row.es_retardo"
                                            class="inline-flex px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 font-bold text-[11px]"
                                        >
                                            Retardo +{{ row.minutos_retardo }}m
                                        </span>
                                        <span
                                            v-else-if="row.entrada"
                                            class="inline-flex px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold text-[11px]"
                                        >
                                            Puntual
                                        </span>
                                        <span v-else class="text-gray-400">—</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-1.5">
                                            <button
                                                v-for="f in row.fotos"
                                                :key="f.id"
                                                type="button"
                                                @click="lightboxPhoto = { src: '/storage/' + f.path, title: `${row.empleado} — ${f.tipo} (${row.fecha} ${f.hora})` }"
                                                class="h-10 w-10 rounded-lg overflow-hidden border border-gray-200 hover:border-[#465FFF] shrink-0"
                                                :title="`${f.tipo} ${f.hora}`"
                                            >
                                                <img :src="'/storage/' + f.path" :alt="f.tipo" class="h-full w-full object-cover" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Bitácora detallada de checadas -->
                <div v-if="attendances.length > 0" class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-gray-600">
                            Bitácora Detallada de Checadas ({{ attendances.length }})
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50 text-[11px] font-bold uppercase text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 text-left">Foto</th>
                                    <th class="px-4 py-3 text-left">Fecha y Hora</th>
                                    <th class="px-4 py-3 text-left">Empleado</th>
                                    <th class="px-3 py-3 text-center">Movimiento</th>
                                    <th class="px-4 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="att in attendances" :key="att.id">
                                    <td class="px-4 py-2.5">
                                        <button
                                            v-if="att.foto_path"
                                            type="button"
                                            @click="lightboxPhoto = { src: '/storage/' + att.foto_path, title: `${att.empleado} — ${att.tipo_label} (${att.fecha} ${att.hora})` }"
                                            class="h-12 w-12 rounded-lg overflow-hidden border border-gray-200 hover:border-[#465FFF]"
                                        >
                                            <img :src="'/storage/' + att.foto_path" :alt="att.empleado" class="h-full w-full object-cover" />
                                        </button>
                                        <span v-else class="inline-flex px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[11px] font-semibold">
                                            {{ att.notas || 'Manual' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 font-mono text-gray-700 whitespace-nowrap">
                                        {{ att.fecha }} <strong>{{ att.hora }}</strong>
                                    </td>
                                    <td class="px-4 py-2.5 font-semibold text-gray-900">
                                        {{ att.empleado }}
                                        <span v-if="att.puesto" class="block text-[11px] font-normal text-gray-400">{{ att.puesto }}</span>
                                    </td>
                                    <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex px-2.5 py-0.5 rounded-full border text-[11px] font-bold"
                                            :class="tipoBadgeClass(att.tipo)"
                                        >
                                            {{ att.tipo_label }}
                                        </span>
                                        <span v-if="att.es_retardo" class="ml-1.5 text-[11px] font-bold text-red-600">
                                            (+{{ att.minutos_retardo }}m)
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        <button
                                            type="button"
                                            @click="deleteAttendance(att)"
                                            class="text-xs font-semibold text-red-600 hover:underline"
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

            <!-- PESTAÑA 2: PERSONAL Y PINS -->
            <div v-else class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden">
                <div v-if="employees.length === 0" class="p-10 text-center space-y-3">
                    <p class="text-sm font-bold text-gray-700">Aún no hay empleados dados de alta en el reloj checador.</p>
                    <p class="text-xs text-gray-500">Agrega a cada empleado con su PIN de 4 dígitos y su hora de entrada.</p>
                    <button
                        type="button"
                        @click="openCreateEmployee"
                        class="px-4 py-2 rounded-lg bg-[#465FFF] text-white text-xs font-semibold"
                    >
                        + Agregar Primer Empleado
                    </button>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                        <thead class="bg-gray-50 text-[11px] font-bold uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Empleado</th>
                                <th class="px-4 py-3 text-left">Puesto</th>
                                <th class="px-3 py-3 text-center">PIN (4 dígitos)</th>
                                <th class="px-3 py-3 text-center">Hora Entrada</th>
                                <th class="px-3 py-3 text-center">Tolerancia</th>
                                <th class="px-3 py-3 text-center">Estado</th>
                                <th class="px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            <tr v-for="emp in employees" :key="emp.id">
                                <td class="px-4 py-3 font-bold text-gray-900">{{ emp.nombre }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ emp.puesto || '—' }}</td>
                                <td class="px-3 py-3 text-center font-mono">
                                    <span class="font-bold text-gray-800 mr-2">
                                        {{ revealedPins[emp.id] ? emp.pin : '••••' }}
                                    </span>
                                    <button
                                        type="button"
                                        @click="revealedPins[emp.id] = !revealedPins[emp.id]"
                                        class="text-[11px] font-semibold text-[#465FFF] hover:underline"
                                    >
                                        {{ revealedPins[emp.id] ? 'Ocultar' : 'Ver' }}
                                    </button>
                                </td>
                                <td class="px-3 py-3 text-center font-mono text-gray-700">{{ emp.hora_entrada || 'Sin horario' }}</td>
                                <td class="px-3 py-3 text-center text-gray-600">{{ emp.tolerancia_minutos }} min</td>
                                <td class="px-3 py-3 text-center">
                                    <span
                                        class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                                        :class="emp.activo ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500'"
                                    >
                                        {{ emp.activo ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    <button type="button" @click="openEditEmployee(emp)" class="font-semibold text-[#465FFF] hover:underline">
                                        Editar
                                    </button>
                                    <button type="button" @click="deleteEmployee(emp)" class="font-semibold text-red-600 hover:underline">
                                        Eliminar
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL AGREGAR CHECADA MANUAL -->
        <div
            v-if="showPunchModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
            @click.self="showPunchModal = false"
        >
            <form
                @submit.prevent="savePunch"
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-gray-200 space-y-4"
            >
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-gray-900">Agregar Checada Manual</h3>
                    <button type="button" @click="showPunchModal = false" class="text-xs font-bold text-gray-400 hover:text-gray-700">
                        Cerrar
                    </button>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Empleado *</label>
                        <select v-model="punchForm.employee_id" required class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="">Selecciona un empleado...</option>
                            <option v-for="e in employees" :key="e.id" :value="String(e.id)">
                                {{ e.nombre }}{{ e.puesto ? ' — ' + e.puesto : '' }}
                            </option>
                        </select>
                        <p v-if="punchForm.errors.employee_id" class="text-red-600 mt-1">{{ punchForm.errors.employee_id }}</p>
                    </div>

                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Tipo de movimiento *</label>
                        <select v-model="punchForm.tipo" required class="w-full rounded-lg border-gray-300 text-sm">
                            <option v-for="(label, key) in tipos" :key="key" :value="key">
                                {{ label }}
                            </option>
                        </select>
                        <p v-if="punchForm.errors.tipo" class="text-red-600 mt-1">{{ punchForm.errors.tipo }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Fecha *</label>
                            <input v-model="punchForm.fecha" type="date" required class="w-full rounded-lg border-gray-300 text-sm" />
                            <p v-if="punchForm.errors.fecha" class="text-red-600 mt-1">{{ punchForm.errors.fecha }}</p>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Hora *</label>
                            <input v-model="punchForm.hora" type="time" required class="w-full rounded-lg border-gray-300 text-sm font-mono" />
                            <p v-if="punchForm.errors.hora" class="text-red-600 mt-1">{{ punchForm.errors.hora }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Motivo / Nota (opcional)</label>
                        <input
                            v-model="punchForm.notas"
                            type="text"
                            maxlength="255"
                            placeholder="Ej. Olvidó checar salida"
                            class="w-full rounded-lg border-gray-300 text-sm"
                        />
                        <p v-if="punchForm.errors.notas" class="text-red-600 mt-1">{{ punchForm.errors.notas }}</p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" @click="showPunchModal = false" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="punchForm.processing" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                        {{ punchForm.processing ? 'Guardando...' : 'Guardar Checada' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- MODAL ALTA / EDICIÓN DE EMPLEADO -->
        <div
            v-if="showEmpModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
            @click.self="showEmpModal = false"
        >
            <form
                @submit.prevent="saveEmployee"
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-gray-200 space-y-4"
            >
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-gray-900">
                        {{ editingEmployee ? 'Editar Empleado' : 'Nuevo Empleado del Checador' }}
                    </h3>
                    <button type="button" @click="showEmpModal = false" class="text-xs font-bold text-gray-400 hover:text-gray-700">
                        Cerrar
                    </button>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Nombre completo *</label>
                        <input v-model="empForm.nombre" type="text" required class="w-full rounded-lg border-gray-300 text-sm" />
                        <p v-if="empForm.errors.nombre" class="text-red-600 mt-1">{{ empForm.errors.nombre }}</p>
                    </div>

                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Puesto / Área</label>
                        <input v-model="empForm.puesto" type="text" placeholder="Ej. Auxiliar Administrativo" class="w-full rounded-lg border-gray-300 text-sm" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">PIN de 4 dígitos *</label>
                            <div class="flex gap-1.5">
                                <input v-model="empForm.pin" type="text" maxlength="4" pattern="\d{4}" required class="w-full rounded-lg border-gray-300 font-mono text-sm" />
                                <button type="button" @click="generateRandomPin" class="px-2.5 rounded-lg border border-gray-300 bg-gray-50 text-[11px] font-semibold text-gray-700 shrink-0">
                                    Azar
                                </button>
                            </div>
                            <p v-if="empForm.errors.pin" class="text-red-600 mt-1">{{ empForm.errors.pin }}</p>
                        </div>

                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Hora de entrada</label>
                            <input v-model="empForm.hora_entrada" type="time" class="w-full rounded-lg border-gray-300 text-sm" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Tolerancia (minutos)</label>
                            <input v-model="empForm.tolerancia_minutos" type="number" min="0" max="120" class="w-full rounded-lg border-gray-300 text-sm" />
                        </div>
                        <label class="inline-flex items-center gap-2 pt-4 font-semibold text-gray-700 cursor-pointer">
                            <input v-model="empForm.activo" type="checkbox" class="rounded border-gray-300 text-[#465FFF]" />
                            <span>Empleado activo</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" @click="showEmpModal = false" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="empForm.processing" class="px-4 py-2 rounded-lg bg-[#465FFF] text-white text-xs font-semibold">
                        {{ empForm.processing ? 'Guardando...' : 'Guardar' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- LIGHTBOX FOTO DE ASISTENCIA -->
        <div
            v-if="lightboxPhoto"
            class="fixed inset-0 z-[60] flex flex-col items-center justify-center bg-black/85 p-4"
            @click.self="lightboxPhoto = null"
        >
            <div class="w-full max-w-lg flex items-center justify-between text-white mb-2 gap-2">
                <span class="text-xs font-semibold truncate">{{ lightboxPhoto.title }}</span>
                <button type="button" @click="lightboxPhoto = null" class="px-3 py-1 rounded-lg bg-white/15 text-xs font-bold">
                    Cerrar
                </button>
            </div>
            <img :src="lightboxPhoto.src" :alt="lightboxPhoto.title" class="max-h-[80vh] max-w-full rounded-2xl shadow-2xl bg-white" />
        </div>
    </AuthenticatedLayout>
</template>
