<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    logs: { type: Object, required: true },
    users: { type: Array, default: () => [] },
    modules: { type: Array, default: () => [] },
    perUser: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
});

const range = ref(props.filters.range || 'hoy');
const fechaInicio = ref(props.filters.fecha_inicio || '');
const fechaFin = ref(props.filters.fecha_fin || '');
const userId = ref(props.filters.user_id || '');
const moduleFilter = ref(props.filters.module || '');
const search = ref(props.filters.search || '');

const applyFilters = (overrideRange = null) => {
    const params = {};
    if (overrideRange) {
        range.value = overrideRange;
        params.range = overrideRange;
        if (overrideRange !== 'custom') {
            fechaInicio.value = '';
            fechaFin.value = '';
        }
    } else {
        if (fechaInicio.value || fechaFin.value) {
            params.fecha_inicio = fechaInicio.value;
            params.fecha_fin = fechaFin.value;
        } else {
            params.range = range.value || 'todo';
        }
    }
    if (userId.value) params.user_id = userId.value;
    if (moduleFilter.value) params.module = moduleFilter.value;
    if (search.value.trim()) params.search = search.value.trim();

    router.get(route('audit.index'), params, { preserveState: true, preserveScroll: true });
};

const exportUrl = computed(() => {
    const p = new URLSearchParams();
    if (fechaInicio.value) p.set('fecha_inicio', fechaInicio.value);
    if (fechaFin.value) p.set('fecha_fin', fechaFin.value);
    if (userId.value) p.set('user_id', userId.value);
    if (moduleFilter.value) p.set('module', moduleFilter.value);
    if (search.value.trim()) p.set('search', search.value.trim());
    const qs = p.toString();
    return route('audit.export') + (qs ? `?${qs}` : '');
});

const formatDateTime = (iso) => {
    if (!iso) return '-';
    return new Intl.DateTimeFormat('es-MX', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    }).format(new Date(iso));
};

const actionBadgeClass = (action) => {
    const a = String(action || '').toLowerCase();
    if (a === 'eliminar' || a === 'delete') return 'bg-red-50 text-red-700 border-red-200';
    if (a === 'subir') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    if (a === 'crear' || a === 'post') return 'bg-blue-50 text-blue-700 border-blue-200';
    if (a === 'editar' || a === 'put' || a === 'patch') return 'bg-amber-50 text-amber-800 border-amber-200';
    if (a === 'descargar') return 'bg-indigo-50 text-indigo-700 border-indigo-200';
    if (a === 'login' || a === 'logout') return 'bg-slate-100 text-slate-700 border-slate-200';
    return 'bg-gray-100 text-gray-700 border-gray-200';
};
</script>

<template>
    <Head title="Bitácora de Actividad" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Encabezado Ejecutivo + KPIs + Resumen por Usuario -->
            <section class="page-hero page-rise rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Auditoría y Trazabilidad</p>
                        <h1 class="mt-1 text-2xl leading-8 font-semibold text-gray-900 tracking-tight">
                            Bitácora de Actividad del Sistema
                        </h1>
                        <p class="text-sm leading-5 text-gray-500 mt-1">
                            Registro automático de cada movimiento, archivo subido, edición, descarga y acceso por usuario y hora.
                        </p>
                    </div>

                    <a
                        :href="exportUrl"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#465FFF] px-4 text-sm leading-5 font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] transition-all shrink-0"
                    >
                        Exportar CSV
                    </a>
                </div>

                <!-- Banda KPI + Actividad por Usuario -->
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-gray-100 border-t border-gray-100 bg-gray-50/40">
                    <div class="lg:col-span-2 px-6 py-4">
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Hoy</p>
                        <p class="mt-1 text-2xl leading-8 font-bold text-[#465FFF] tabular-nums">{{ summary.total_hoy || 0 }}</p>
                    </div>
                    <div class="lg:col-span-2 px-6 py-4">
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">En filtro</p>
                        <p class="mt-1 text-2xl leading-8 font-bold text-gray-900 tabular-nums">{{ summary.total_filtrado || 0 }}</p>
                    </div>
                    <div class="lg:col-span-8 px-6 py-4">
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500 mb-2">
                            Actividad por usuario en el periodo seleccionado
                        </p>
                        <div v-if="perUser.length > 0" class="flex flex-wrap gap-2">
                            <span
                                v-for="u in perUser"
                                :key="u.user_name"
                                class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-4 py-1 text-xs leading-4 font-medium text-gray-800"
                            >
                                <span>{{ u.user_name }}</span>
                                <span class="rounded-full bg-[#465FFF] px-2 py-1 text-xs leading-4 font-bold text-white tabular-nums">
                                    {{ u.total }}
                                </span>
                            </span>
                        </div>
                        <p v-else class="text-xs leading-4 text-gray-500">Sin movimientos registrados en este periodo.</p>
                    </div>
                </div>
            </section>

            <!-- Filtros -->
            <div class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-6 shadow-theme-xs space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-gray-500 mr-1">Periodo:</span>
                    <button
                        v-for="opt in [
                            { key: 'hoy', label: 'Hoy' },
                            { key: 'ayer', label: 'Ayer' },
                            { key: '7dias', label: 'Últimos 7 días' },
                            { key: 'todo', label: 'Todo' },
                        ]"
                        :key="opt.key"
                        type="button"
                        @click="applyFilters(opt.key)"
                        class="px-4 py-2 rounded-lg text-xs font-semibold border transition-colors"
                        :class="range === opt.key
                            ? 'bg-[#465FFF] text-white border-[#465FFF]'
                            : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
                    >
                        {{ opt.label }}
                    </button>
                </div>

                <form @submit.prevent="applyFilters()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Buscar por archivo, afiliado, acción o usuario..."
                        class="lg:col-span-3 h-10 rounded-lg border border-gray-200 px-4 text-sm text-gray-800 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15 focus:outline-none"
                    />
                    <select
                        v-model="userId"
                        @change="applyFilters()"
                        class="lg:col-span-2 h-10 rounded-lg border border-gray-200 bg-white px-4 text-sm text-gray-700"
                    >
                        <option value="">Todos los usuarios</option>
                        <option v-for="u in users" :key="u.id" :value="String(u.id)">{{ u.name }}</option>
                    </select>
                    <select
                        v-model="moduleFilter"
                        @change="applyFilters()"
                        class="lg:col-span-2 h-10 rounded-lg border border-gray-200 bg-white px-4 text-sm text-gray-700"
                    >
                        <option value="">Todos los módulos</option>
                        <option v-for="m in modules" :key="m" :value="m">{{ m }}</option>
                    </select>
                    <input
                        v-model="fechaInicio"
                        type="date"
                        class="lg:col-span-2 h-10 rounded-lg border border-gray-200 px-2 text-xs text-gray-700"
                        title="Desde"
                    />
                    <input
                        v-model="fechaFin"
                        type="date"
                        class="lg:col-span-2 h-10 rounded-lg border border-gray-200 px-2 text-xs text-gray-700"
                        title="Hasta"
                    />
                    <button
                        type="submit"
                        class="lg:col-span-1 h-10 rounded-lg bg-[#465FFF] px-4 text-xs font-semibold text-white hover:bg-[#3641F5] active:scale-[0.98] transition-all"
                    >
                        Filtrar
                    </button>
                </form>
            </div>

            <!-- Tabla de Movimientos -->
            <div class="rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead class="bg-gray-50/80 border-b border-gray-100 text-xs leading-4 font-bold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-4 whitespace-nowrap">Fecha y Hora</th>
                                <th class="px-4 py-4 whitespace-nowrap">Usuario</th>
                                <th class="px-4 py-4 whitespace-nowrap">Módulo</th>
                                <th class="px-4 py-4 whitespace-nowrap">Acción</th>
                                <th class="px-4 py-4">Detalle del Movimiento</th>
                                <th class="px-4 py-4 whitespace-nowrap">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 align-top">
                            <tr v-for="item in logs.data" :key="item.id" class="hover:bg-gray-50/60 transition-colors">
                                <td class="px-4 py-4 whitespace-nowrap text-xs font-mono tabular-nums text-gray-600">
                                    {{ formatDateTime(item.created_at) }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <span class="text-xs font-semibold text-gray-900">{{ item.user_name }}</span>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-1 rounded-md bg-slate-100 text-slate-700 text-xs leading-4 font-semibold">
                                        {{ item.module }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center px-2 py-1 rounded-full border text-xs leading-4 font-semibold uppercase"
                                        :class="actionBadgeClass(item.action)"
                                    >
                                        {{ item.action }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 min-w-[280px]">
                                    <p class="text-xs sm:text-sm text-gray-800 leading-snug">
                                        {{ item.description }}
                                    </p>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs leading-4">
                                        <Link
                                            v-if="item.client"
                                            :href="route('clients.show', item.client.id)"
                                            class="font-semibold text-[#465FFF] hover:underline"
                                        >
                                            Ver afiliado ({{ item.client.clave || item.client.razon_social }})
                                        </Link>
                                        <span
                                            v-if="item.details?.files?.length"
                                            class="px-2 py-1 rounded bg-emerald-50 text-emerald-700 font-mono tabular-nums"
                                        >
                                            Archivos: {{ item.details.files.join(', ') }}
                                        </span>
                                        <span
                                            v-if="item.details?.changed_fields?.length"
                                            class="px-2 py-1 rounded bg-amber-50 text-amber-800 font-mono tabular-nums"
                                        >
                                            Campos: {{ item.details.changed_fields.join(', ') }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-xs leading-4 font-mono tabular-nums text-gray-500">
                                    {{ item.ip_address || '-' }}
                                </td>
                            </tr>

                            <tr v-if="!logs.data || logs.data.length === 0">
                                <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500">
                                    No hay movimientos registrados con los filtros seleccionados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <div v-if="logs.links && logs.links.length > 3" class="px-4 py-4 border-t border-gray-100 bg-gray-50/70 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs text-gray-500">
                        Mostrando {{ logs.from || 0 }} a {{ logs.to || 0 }} de {{ logs.total || 0 }} movimientos
                    </span>
                    <div class="flex flex-wrap gap-1">
                        <Link
                            v-for="link in logs.links"
                            :key="link.label"
                            :href="link.url || '#'"
                            v-html="link.label"
                            class="px-2 py-1 rounded-md text-xs font-medium border"
                            :class="link.active
                                ? 'bg-[#465FFF] text-white border-[#465FFF]'
                                : (link.url ? 'bg-white text-gray-700 border-gray-200 hover:bg-gray-100' : 'bg-gray-100 text-gray-500 border-gray-200 pointer-events-none')"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.page-hero {
    background-image:
        radial-gradient(640px 220px at 0% 0%, rgba(70, 95, 255, 0.065), transparent 65%),
        radial-gradient(480px 200px at 100% 0%, rgba(18, 183, 106, 0.05), transparent 65%);
}

@keyframes pageRise {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.page-rise {
    animation: pageRise 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.page-modal-enter-active,
.page-modal-leave-active,
.zenfi-modal-enter-active,
.zenfi-modal-leave-active {
    transition: opacity 180ms cubic-bezier(0.22, 1, 0.36, 1);
}

.page-modal-enter-from,
.page-modal-leave-to,
.zenfi-modal-enter-from,
.zenfi-modal-leave-to {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .page-rise,
    .page-modal-enter-active,
    .page-modal-leave-active,
    .zenfi-modal-enter-active,
    .zenfi-modal-leave-active {
        animation: none !important;
        transition: none !important;
    }
}
</style>
