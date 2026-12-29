<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppModal from '@/Components/AppModal.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import debounce from 'lodash/debounce';

const props = defineProps({
    clients: Object,
    filters: { type: Object, default: () => ({}) },
    stats: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || '');
const sortField = ref(props.filters.sort || 'clave');
const sortDirection = ref(props.filters.direction || 'asc');
const tipoFilter = ref(props.filters.tipo || '');
const copiedRfcId = ref(null);

const applyFilters = () => {
    router.get(
        route('clients.index'),
        {
            search: search.value || undefined,
            sort: sortField.value,
            direction: sortDirection.value,
            tipo: tipoFilter.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const sortValue = computed({
    get: () => `${sortField.value}:${sortDirection.value}`,
    set: (val) => {
        const [field, dir] = String(val).split(':');
        sortField.value = field || 'clave';
        sortDirection.value = dir === 'desc' ? 'desc' : 'asc';
        applyFilters();
    },
});

const toggleSort = (field) => {
    if (sortField.value === field) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortField.value = field;
        sortDirection.value = 'asc';
    }
    applyFilters();
};

const setTipo = (val) => {
    tipoFilter.value = val;
    applyFilters();
};

watch(search, debounce(() => {
    applyFilters();
}, 300));

const clearSearch = () => {
    search.value = '';
    applyFilters();
};

const getInitials = (name) => name ? name.split(' ').filter(Boolean).map((n) => n[0]).join('').substring(0, 2).toUpperCase() : 'AF';

const bankCounts = (client) => {
    const list = Array.isArray(client?.bancos) ? client.bancos : [];
    const verified = list.filter((b) => b && (b.verificacion_banca?.path || b.lista_para_depositar)).length;
    return { total: list.length, verified };
};

const docProgress = (client) => {
    const count = Math.min(9, Number(client?.docs_mes_count || 0));
    return { count, pct: Math.round((count / 9) * 100), complete: count >= 9 };
};

const copyRfc = async (client) => {
    if (!client?.rfc) return;
    try {
        await navigator.clipboard.writeText(client.rfc);
        copiedRfcId.value = client.id;
        setTimeout(() => { if (copiedRfcId.value === client.id) copiedRfcId.value = null; }, 1600);
    } catch {
        // Silencioso
    }
};

// Modal Eliminar
const showDeleteModal = ref(false);
const clientToDelete = ref(null);
const confirmDelete = (client) => { clientToDelete.value = client; showDeleteModal.value = true; };
const closeDeleteModal = () => { showDeleteModal.value = false; clientToDelete.value = null; };
const onGlobalKeydown = (e) => {
    if (e.key === 'Escape' && showDeleteModal.value) closeDeleteModal();
};
onMounted(() => window.addEventListener('keydown', onGlobalKeydown));
onUnmounted(() => window.removeEventListener('keydown', onGlobalKeydown));
const deleteClient = () => {
    if (clientToDelete.value) {
        router.delete(route('clients.destroy', clientToDelete.value.id), { onSuccess: () => closeDeleteModal() });
    }
};

const pageUrl = (url) => {
    if (!url) return '#';
    try {
        const u = new URL(url, window.location.origin);
        return u.pathname + u.search;
    } catch {
        return url;
    }
};
</script>

<template>
    <Head title="Afiliados" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Encabezado Ejecutivo + Banda KPI Continua -->
            <section class="clients-hero clients-rise rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Directorio Operativo</p>
                        <h1 class="text-2xl font-semibold text-gray-900 tracking-tight mt-1">
                            Gestión de Afiliados
                        </h1>
                        <p class="text-sm text-gray-500 mt-1">
                            Padrón de afiliados, avance de expedientes mensuales y cuentas bancarias verificadas.
                        </p>
                    </div>

                    <Link
                        v-if="$page.props.auth.permissions?.includes('clients.create')"
                        :href="route('clients.create')"
                        class="inline-flex items-center justify-center gap-2 h-10 rounded-lg bg-[#465FFF] px-4 text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] transition-all shrink-0"
                    >
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Nuevo Afiliado</span>
                    </Link>
                </div>

                <!-- Banda KPI Unificada (4 indicadores separados por hairlines) -->
                <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 divide-x divide-gray-100 border-t border-gray-100 bg-gray-50/40">
                    <button
                        type="button"
                        @click="setTipo('')"
                        class="relative px-6 py-4 text-left transition-colors hover:bg-gray-50/90"
                        :class="tipoFilter === '' ? 'bg-[#ECF3FF]/45' : ''"
                    >
                        <span
                            v-if="tipoFilter === ''"
                            class="absolute inset-x-0 top-0 h-0.5 bg-[#465FFF]"
                        ></span>
                        <span class="text-xs font-medium text-gray-500 block">Total Afiliados</span>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-2xl font-bold text-gray-900 tabular-nums">{{ stats.total ?? clients.total }}</span>
                            <span class="text-xs text-gray-500">registrados</span>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="setTipo('fisica')"
                        class="relative px-6 py-4 text-left transition-colors hover:bg-gray-50/90"
                        :class="tipoFilter === 'fisica' ? 'bg-[#ECF3FF]/45' : ''"
                    >
                        <span
                            v-if="tipoFilter === 'fisica'"
                            class="absolute inset-x-0 top-0 h-0.5 bg-[#465FFF]"
                        ></span>
                        <span class="text-xs font-medium text-gray-500 block">Personas Físicas</span>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-2xl font-bold text-[#465FFF] tabular-nums">{{ stats.fisicas ?? 0 }}</span>
                            <span class="text-xs text-gray-500">{{ tipoFilter === 'fisica' ? 'activo' : 'filtrar' }}</span>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="setTipo('moral')"
                        class="relative px-6 py-4 text-left transition-colors hover:bg-gray-50/90"
                        :class="tipoFilter === 'moral' ? 'bg-emerald-50/60' : ''"
                    >
                        <span
                            v-if="tipoFilter === 'moral'"
                            class="absolute inset-x-0 top-0 h-0.5 bg-emerald-500"
                        ></span>
                        <span class="text-xs font-medium text-gray-500 block">Personas Morales</span>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-2xl font-bold text-emerald-700 tabular-nums">{{ stats.morales ?? 0 }}</span>
                            <span class="text-xs text-gray-500">{{ tipoFilter === 'moral' ? 'activo' : 'filtrar' }}</span>
                        </div>
                    </button>

                    <div class="px-6 py-4 text-left">
                        <span class="text-xs font-medium text-gray-500 block truncate">
                            Expediente Completo ({{ stats.periodo_label || 'Mes actual' }})
                        </span>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-2xl font-bold text-emerald-600 tabular-nums">{{ stats.expedientes_completos ?? 0 }}</span>
                            <span class="text-xs text-gray-500">con 9/9 docs</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Tarjeta Principal del Directorio -->
            <div class="clients-rise clients-delay-1 rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden flex flex-col">
                <!-- Barra de Búsqueda, Filtros y Ordenamiento -->
                <div class="p-4 sm:p-6 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1">
                        <!-- Buscador -->
                        <div class="relative w-full sm:max-w-xs">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input
                                v-model="search"
                                type="text"
                                class="w-full h-10 pl-10 pr-8 bg-gray-50/70 border border-gray-200 rounded-lg text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/10 transition-colors"
                                placeholder="Buscar por clave, nombre, RFC o CURP..."
                            />
                            <button
                                v-if="search"
                                type="button"
                                @click="clearSearch"
                                class="absolute inset-y-0 right-0 pr-2 flex items-center text-gray-500 hover:text-gray-700 text-xs font-bold"
                                title="Limpiar búsqueda"
                            >
                                ×
                            </button>
                        </div>

                        <!-- Pastillas de Tipo -->
                        <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-1 text-xs font-medium self-start sm:self-auto">
                            <button
                                v-for="t in [{ k: '', l: 'Todos' }, { k: 'fisica', l: 'Físicas' }, { k: 'moral', l: 'Morales' }]"
                                :key="t.k"
                                type="button"
                                @click="setTipo(t.k)"
                                class="px-2 py-1 rounded-md transition-colors"
                                :class="tipoFilter === t.k ? 'bg-white text-[#465FFF] font-semibold shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                            >
                                {{ t.l }}
                            </button>
                        </div>

                        <!-- Selector de Ordenamiento -->
                        <div class="relative flex items-center sm:w-56">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-gray-500">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5L7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5" />
                                </svg>
                            </div>
                            <select
                                v-model="sortValue"
                                aria-label="Ordenar afiliados"
                                class="w-full h-10 appearance-none rounded-lg border border-gray-200 bg-white pl-10 pr-8 text-xs font-medium text-gray-700 focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10 cursor-pointer"
                            >
                                <option value="clave:asc">Clave: 0001 en adelante</option>
                                <option value="clave:desc">Clave: Descendente</option>
                                <option value="razon_social:asc">Nombre: A - Z</option>
                                <option value="razon_social:desc">Nombre: Z - A</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2 text-gray-500">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="text-xs text-gray-500 shrink-0">
                        Mostrando <strong class="text-gray-800">{{ clients.total }}</strong> resultado{{ clients.total === 1 ? '' : 's' }}
                    </div>
                </div>

                <!-- Tabla Escritorio TailAdmin -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 z-10 border-b border-gray-200/70 bg-gray-50/90 backdrop-blur-md text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-4">
                                    <div class="flex items-center gap-4">
                                        <button
                                            type="button"
                                            @click="toggleSort('clave')"
                                            class="inline-flex items-center gap-1 uppercase hover:text-[#465FFF] transition-colors"
                                            :class="sortField === 'clave' ? 'text-[#465FFF]' : ''"
                                        >
                                            <span>Clave</span>
                                            <svg class="size-3 transition-transform" :class="sortField === 'clave' && sortDirection === 'desc' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                            </svg>
                                        </button>
                                        <span class="text-gray-300">/</span>
                                        <button
                                            type="button"
                                            @click="toggleSort('razon_social')"
                                            class="inline-flex items-center gap-1 uppercase hover:text-[#465FFF] transition-colors"
                                            :class="sortField === 'razon_social' ? 'text-[#465FFF]' : ''"
                                        >
                                            <span>Afiliado</span>
                                            <svg class="size-3 transition-transform" :class="sortField === 'razon_social' && sortDirection === 'desc' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                            </svg>
                                        </button>
                                    </div>
                                </th>
                                <th class="px-4 py-4">RFC</th>
                                <th class="px-4 py-4">Expediente ({{ stats.periodo_label || 'Mes' }})</th>
                                <th class="px-4 py-4">Bancos</th>
                                <th class="px-4 py-4">Ubicación</th>
                                <th class="px-6 py-4 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr
                                v-for="client in clients.data"
                                :key="client.id"
                                class="group hover:bg-gray-50/70 transition-colors"
                            >
                                <!-- Avatar + Clave + Nombre + Régimen -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-4 min-w-0">
                                        <Link
                                            :href="route('clients.show', client.id)"
                                            class="size-10 rounded-xl border flex items-center justify-center font-bold text-xs shrink-0 transition-transform group-hover:scale-[1.02]"
                                            :class="client.tipo_persona === 'fisica'
                                                ? 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/15'
                                                : 'bg-emerald-50 text-emerald-700 border-emerald-200/70'"
                                        >
                                            {{ getInitials(client.razon_social) }}
                                        </Link>

                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span
                                                    v-if="client.clave"
                                                    class="inline-flex px-2 py-1 rounded bg-gray-100 text-gray-700 font-mono tabular-nums text-xs leading-4 font-bold shrink-0"
                                                >
                                                    {{ client.clave }}
                                                </span>
                                                <Link
                                                    :href="route('clients.show', client.id)"
                                                    class="font-semibold text-gray-900 hover:text-[#465FFF] transition-colors truncate max-w-[280px] lg:max-w-[340px]"
                                                    :title="client.razon_social"
                                                >
                                                    {{ client.razon_social }}
                                                </Link>
                                            </div>
                                            <div class="mt-1 flex items-center gap-2 text-xs text-gray-500">
                                                <span :class="client.tipo_persona === 'fisica' ? 'text-[#465FFF]/80' : 'text-emerald-600'" class="font-medium">
                                                    {{ client.tipo_persona === 'fisica' ? 'Física' : 'Moral' }}
                                                </span>
                                                <span>·</span>
                                                <span class="truncate max-w-[240px]" :title="client.regimen_fiscal || ''">
                                                    {{ client.regimen_fiscal || 'Sin régimen' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- RFC con copia en 1 clic -->
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="copyRfc(client)"
                                        class="inline-flex items-center gap-2 font-mono tabular-nums text-sm leading-5 text-gray-800 hover:text-[#465FFF] transition-colors"
                                        title="Clic para copiar RFC"
                                    >
                                        <span>{{ client.rfc }}</span>
                                        <span
                                            class="font-sans text-xs leading-4 font-semibold transition-opacity"
                                            :class="copiedRfcId === client.id ? 'text-emerald-600 opacity-100' : 'text-[#465FFF] opacity-0 group-hover:opacity-100'"
                                        >
                                            {{ copiedRfcId === client.id ? 'Copiado' : 'Copiar' }}
                                        </span>
                                    </button>
                                </td>

                                <!-- Expediente del mes -->
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <Link
                                        :href="route('clients.show', client.id) + '?tab=expediente'"
                                        class="inline-block w-28 group/exp"
                                    >
                                        <div class="flex items-center justify-between text-xs leading-4 mb-1">
                                            <span class="font-mono tabular-nums font-semibold" :class="docProgress(client).complete ? 'text-emerald-700' : 'text-gray-700'">
                                                {{ docProgress(client).count }}/9
                                            </span>
                                            <span class="text-xs leading-4" :class="docProgress(client).complete ? 'text-emerald-600 font-semibold' : 'text-gray-500'">
                                                {{ docProgress(client).complete ? 'Completo' : `${docProgress(client).pct}%` }}
                                            </span>
                                        </div>
                                        <div class="h-1.5 w-full rounded-full bg-gray-100 overflow-hidden">
                                            <div
                                                class="h-full rounded-full transition-all"
                                                :class="docProgress(client).complete ? 'bg-emerald-500' : docProgress(client).count > 0 ? 'bg-[#465FFF]' : 'bg-gray-300'"
                                                :style="{ width: `${docProgress(client).pct}%` }"
                                            ></div>
                                        </div>
                                    </Link>
                                </td>

                                <!-- Bancos -->
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <Link
                                        :href="route('clients.show', client.id) + '?tab=bancos'"
                                        class="inline-flex items-center gap-2 text-xs hover:text-[#465FFF] transition-colors"
                                    >
                                        <span class="font-semibold text-gray-800">{{ bankCounts(client).total }}</span>
                                        <span class="text-gray-500">{{ bankCounts(client).total === 1 ? 'cuenta' : 'cuentas' }}</span>
                                        <span
                                            v-if="bankCounts(client).verified > 0"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs leading-4 font-semibold"
                                            title="Cuentas verificadas listas para depositar"
                                        >
                                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                            {{ bankCounts(client).verified }}
                                        </span>
                                    </Link>
                                </td>

                                <!-- Ubicación -->
                                <td class="px-4 py-4 text-xs text-gray-600 whitespace-nowrap">
                                    <template v-if="client.municipio || client.estado">
                                        <span>{{ client.municipio }}</span>
                                        <span v-if="client.estado" class="text-gray-500">{{ client.municipio ? ', ' : '' }}{{ client.estado }}</span>
                                    </template>
                                    <span v-else class="text-gray-300">—</span>
                                </td>

                                <!-- Acciones -->
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <Link
                                            :href="route('clients.show', client.id)"
                                            class="px-2 py-2 rounded-lg bg-[#ECF3FF] text-[#465FFF] text-xs font-semibold hover:bg-[#DCE7FF] transition-colors"
                                        >
                                            Abrir
                                        </Link>
                                        <Link
                                            v-if="$page.props.auth.permissions?.includes('clients.edit')"
                                            :href="route('clients.edit', client.id)"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] transition-colors"
                                            title="Editar afiliado"
                                        >
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                            </svg>
                                        </Link>
                                        <button
                                            v-if="$page.props.auth.permissions?.includes('clients.delete')"
                                            type="button"
                                            @click="confirmDelete(client)"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-rose-300 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                            title="Eliminar afiliado"
                                        >
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="clients.data.length === 0">
                                <td colspan="6" class="px-6 py-14 text-center">
                                    <p class="text-sm font-medium text-gray-500">No se encontraron afiliados con ese criterio.</p>
                                    <button
                                        v-if="search || tipoFilter"
                                        type="button"
                                        @click="search = ''; tipoFilter = ''; applyFilters()"
                                        class="mt-2 text-xs font-semibold text-[#465FFF] hover:underline"
                                    >
                                        Limpiar filtros
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Vista Móvil Limpia -->
                <div class="md:hidden divide-y divide-gray-100 bg-white">
                    <div v-for="client in clients.data" :key="client.id" class="p-4 space-y-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-4 min-w-0">
                                <Link
                                    :href="route('clients.show', client.id)"
                                    class="size-10 rounded-xl border flex items-center justify-center font-bold text-xs shrink-0"
                                    :class="client.tipo_persona === 'fisica'
                                        ? 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/15'
                                        : 'bg-emerald-50 text-emerald-700 border-emerald-200/70'"
                                >
                                    {{ getInitials(client.razon_social) }}
                                </Link>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span v-if="client.clave" class="px-2 py-1 rounded bg-gray-100 text-gray-700 font-mono tabular-nums text-xs leading-4 font-bold shrink-0">
                                            {{ client.clave }}
                                        </span>
                                        <Link :href="route('clients.show', client.id)" class="text-sm font-semibold text-gray-900 hover:text-[#465FFF] truncate">
                                            {{ client.razon_social }}
                                        </Link>
                                    </div>
                                    <p class="font-mono tabular-nums text-xs text-gray-500 mt-1">{{ client.rfc }}</p>
                                </div>
                            </div>
                            <span
                                class="px-2 py-1 rounded-full text-xs leading-4 font-semibold shrink-0"
                                :class="client.tipo_persona === 'fisica' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-emerald-50 text-emerald-700'"
                            >
                                {{ client.tipo_persona === 'fisica' ? 'Física' : 'Moral' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <Link :href="route('clients.show', client.id) + '?tab=expediente'" class="rounded-lg bg-gray-50 border border-gray-100 px-4 py-2">
                                <span class="text-xs leading-4 text-gray-500 block">Expediente</span>
                                <span class="font-mono tabular-nums font-bold" :class="docProgress(client).complete ? 'text-emerald-700' : 'text-gray-800'">
                                    {{ docProgress(client).count }}/9 docs
                                </span>
                            </Link>
                            <Link :href="route('clients.show', client.id) + '?tab=bancos'" class="rounded-lg bg-gray-50 border border-gray-100 px-4 py-2">
                                <span class="text-xs leading-4 text-gray-500 block">Bancos</span>
                                <span class="font-semibold text-gray-800">
                                    {{ bankCounts(client).total }}
                                    <span v-if="bankCounts(client).verified > 0" class="text-emerald-600 font-normal">({{ bankCounts(client).verified }} listas)</span>
                                </span>
                            </Link>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-1">
                            <span class="text-xs text-gray-500 truncate">
                                {{ [client.municipio, client.estado].filter(Boolean).join(', ') || 'Sin ubicación' }}
                            </span>
                            <div class="flex items-center gap-2 shrink-0">
                                <Link :href="route('clients.show', client.id)" class="px-4 py-2 rounded-lg bg-[#ECF3FF] text-[#465FFF] text-xs font-semibold">
                                    Abrir
                                </Link>
                                <Link v-if="$page.props.auth.permissions?.includes('clients.edit')" :href="route('clients.edit', client.id)" class="px-2 py-2 rounded-lg border border-gray-200 text-xs font-medium text-gray-600">
                                    Editar
                                </Link>
                                <button v-if="$page.props.auth.permissions?.includes('clients.delete')" type="button" @click="confirmDelete(client)" class="px-2 py-2 rounded-lg border border-gray-200 text-xs font-medium text-rose-600">
                                    ×
                                </button>
                            </div>
                        </div>
                    </div>

                    <div v-if="clients.data.length === 0" class="p-10 text-center text-sm text-gray-500">
                        No se encontraron afiliados registrados.
                    </div>
                </div>

                <!-- Paginación TailAdmin -->
                <div v-if="clients.data.length > 0" class="px-6 py-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4 bg-gray-50/50">
                    <div class="text-xs text-gray-500">
                        Mostrando <span class="font-semibold text-gray-700">{{ clients.from }}</span> a <span class="font-semibold text-gray-700">{{ clients.to }}</span> de <span class="font-semibold text-gray-700">{{ clients.total }}</span> afiliados
                    </div>

                    <div class="flex gap-1 overflow-x-auto max-w-full">
                        <Link
                            v-for="link in clients.links"
                            :key="link.label"
                            :href="pageUrl(link.url)"
                            v-html="link.label"
                            preserve-scroll
                            preserve-state
                            class="px-4 py-2 rounded-lg text-xs font-medium transition-colors border shrink-0 whitespace-nowrap"
                            :class="link.active
                                ? 'bg-[#465FFF] border-[#465FFF] text-white font-semibold'
                                : 'bg-white border-gray-200 text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF]'"
                            :style="!link.url ? 'opacity: 0.4; pointer-events: none;' : ''"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Eliminar Limpio TailAdmin -->
        <Teleport to="body">
            <AppModal :show="showDeleteModal" type="danger" maxWidth="sm" title="Eliminar afiliado" @close="closeDeleteModal">
                <template #icon>
                    <svg class="size-6 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </template>

                <div class="space-y-4 text-sm text-gray-600">
                    <p>Vas a eliminar de forma permanente a:</p>
                    <div class="rounded-xl border border-rose-200 bg-rose-50/60 px-4 py-2">
                        <p class="font-bold text-gray-900">{{ clientToDelete?.razon_social }}</p>
                        <p v-if="clientToDelete?.rfc" class="font-mono tabular-nums text-xs text-gray-500 mt-1">{{ clientToDelete.rfc }}</p>
                    </div>
                    <p class="text-xs text-gray-500">Esta acción no se puede deshacer y eliminará su expediente e historial asociado.</p>
                </div>

                <template #footer>
                    <div class="flex justify-end gap-2 w-full">
                        <button
                            type="button"
                            @click="closeDeleteModal"
                            class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            @click="deleteClient"
                            class="px-4 py-2 rounded-lg bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700"
                        >
                            Sí, eliminar
                        </button>
                    </div>
                </template>
            </AppModal>
        </Teleport>

        <!-- Botón Flotante Móvil en color TailAdmin -->
        <Link
            v-if="$page.props.auth.permissions?.includes('clients.create')"
            :href="route('clients.create')"
            class="md:hidden fixed bottom-6 right-5 size-12 bg-[#465FFF] text-white rounded-2xl flex items-center justify-center shadow-lg shadow-[#465FFF]/30 z-40 active:scale-95 transition-transform"
            title="Nuevo Afiliado"
        >
            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
        </Link>
    </AuthenticatedLayout>
</template>

<style scoped>
.clients-hero {
    background-image:
        radial-gradient(640px 220px at 0% 0%, rgba(70, 95, 255, 0.065), transparent 65%),
        radial-gradient(480px 200px at 100% 0%, rgba(18, 183, 106, 0.05), transparent 65%);
}

@keyframes clientsRise {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.clients-rise {
    animation: clientsRise 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.clients-delay-1 {
    animation-delay: 50ms;
}

@media (prefers-reduced-motion: reduce) {
    .clients-rise,
    .clients-delay-1 {
        animation: none !important;
        transition: none !important;
    }
}
</style>
