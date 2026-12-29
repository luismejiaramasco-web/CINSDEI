<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    reports: { type: Array, default: () => [] },
    imageCategories: { type: Object, default: () => ({}) },
});

// Copia reactiva local para actualizar análisis IA sin recargar la página
const localReports = ref(props.reports.map((r) => ({ ...r })));
watch(
    () => props.reports,
    (next) => {
        localReports.value = (next || []).map((r) => ({ ...r }));
        if (selectedId.value !== null) {
            const refreshed = localReports.value.find((r) => r.id === selectedId.value);
            if (!refreshed) {
                selectedId.value = null;
            }
        }
    },
    { deep: true }
);

const search = ref('');
const quickFilter = ref('todos'); // todos | con_score | altos | mejorables | sin_score
const onlyWithImages = ref(false);
const sortBy = ref('clave_asc');

const onGlobalKeydown = (e) => {
    if (lightboxIndex.value !== null) {
        if (e.key === 'Escape') { lightboxIndex.value = null; return; }
        if (e.key === 'ArrowLeft') { prevLightbox(); return; }
        if (e.key === 'ArrowRight') { nextLightbox(); return; }
    }
    if (e.key === 'Escape' && selectedId.value !== null) {
        closeReport();
    }
};
onMounted(() => window.addEventListener('keydown', onGlobalKeydown));
onUnmounted(() => window.removeEventListener('keydown', onGlobalKeydown));

const selectedId = ref(null);
const selectedReport = computed(() => localReports.value.find((r) => r.id === selectedId.value) || null);

const activeImgCategory = ref('all');
const lightboxIndex = ref(null);

const aiLoading = ref(false);
const aiError = ref('');
const aiCopied = ref(false);

const showEditForm = ref(false);
const editForm = useForm({
    fecha_consulta: '',
    puntos: '',
    estatus_calificacion: '',
    cuentas_activas: '',
    consultas_buro: '',
    alertas: '',
    puntualidad: '',
    uso_creditos: '',
    anos_experiencia: '',
});

const selectedUploadFiles = ref([]);
const replaceExisting = ref(false);
const uploadLoading = ref(false);
const uploadSuccessMsg = ref('');
const isDraggingUpload = ref(false);
const uploadFileInput = ref(null);

const stats = computed(() => {
    const all = localReports.value;
    const withScore = all.filter((r) => r.puntos !== null && r.puntos !== undefined);
    const altos = withScore.filter((r) => Number(r.puntos) >= 650);
    const mejorables = withScore.filter((r) => Number(r.puntos) < 650);
    const sinScore = all.filter((r) => r.puntos === null || r.puntos === undefined);
    const avg = withScore.length
        ? Math.round(withScore.reduce((acc, r) => acc + Number(r.puntos), 0) / withScore.length)
        : 0;
    const totalImages = all.reduce((acc, r) => acc + (Array.isArray(r.images) ? r.images.length : 0), 0);

    return {
        total: all.length,
        withScore: withScore.length,
        altos: altos.length,
        mejorables: mejorables.length,
        sinScore: sinScore.length,
        avg,
        totalImages,
    };
});

const filteredReports = computed(() => {
    const q = search.value.trim().toLowerCase();
    let list = localReports.value.filter((r) => {
        if (q) {
            const match =
                String(r.clave || '').toLowerCase().includes(q) ||
                String(r.nombre_completo || '').toLowerCase().includes(q) ||
                String(r.estatus_calificacion || '').toLowerCase().includes(q);
            if (!match) return false;
        }
        if (onlyWithImages.value && !(r.images && r.images.length > 0)) {
            return false;
        }
        if (quickFilter.value === 'con_score' && r.puntos === null) return false;
        if (quickFilter.value === 'altos' && !(r.puntos !== null && Number(r.puntos) >= 650)) return false;
        if (quickFilter.value === 'mejorables' && !(r.puntos !== null && Number(r.puntos) < 650)) return false;
        if (quickFilter.value === 'sin_score' && r.puntos !== null) return false;
        return true;
    });

    list = [...list].sort((a, b) => {
        if (sortBy.value === 'puntos_desc') return (b.puntos ?? -1) - (a.puntos ?? -1);
        if (sortBy.value === 'puntos_asc') return (a.puntos ?? 9999) - (b.puntos ?? 9999);
        if (sortBy.value === 'alertas_desc') return (b.alertas ?? -1) - (a.alertas ?? -1);
        if (sortBy.value === 'puntualidad_asc') return (a.puntualidad ?? 999) - (b.puntualidad ?? 999);
        return String(a.clave || '').localeCompare(String(b.clave || ''));
    });

    return list;
});

const scoreColorClass = (puntos) => {
    if (puntos === null || puntos === undefined) return 'bg-gray-100 text-gray-600 border-gray-200';
    if (puntos >= 700) return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    if (puntos >= 650) return 'bg-blue-50 text-blue-700 border-blue-200';
    if (puntos >= 600) return 'bg-amber-50 text-amber-800 border-amber-200';
    return 'bg-red-50 text-red-700 border-red-200';
};

const scoreBarPct = (puntos) => {
    if (puntos === null || puntos === undefined) return 0;
    const min = 456;
    const max = 760;
    return Math.max(4, Math.min(100, Math.round(((Number(puntos) - min) / (max - min)) * 100)));
};

const scoreBarColor = (puntos) => {
    if (puntos === null || puntos === undefined) return 'bg-gray-300';
    if (puntos >= 700) return 'bg-emerald-500';
    if (puntos >= 650) return 'bg-[#465FFF]';
    if (puntos >= 600) return 'bg-amber-500';
    return 'bg-red-500';
};

const puntualidadClass = (val) => {
    if (val === null || val === undefined) return 'text-gray-400';
    if (val >= 99) return 'text-emerald-700 font-bold';
    if (val >= 97) return 'text-blue-700 font-semibold';
    return 'text-red-600 font-bold';
};

const usoClass = (val) => {
    if (val === null || val === undefined) return 'text-gray-400';
    if (val <= 30) return 'text-emerald-700 font-bold';
    if (val <= 50) return 'text-amber-700 font-semibold';
    return 'text-red-600 font-bold';
};

const levelBadgeClass = (nivel) => {
    const n = String(nivel || '').toLowerCase();
    if (n.includes('excelente')) return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    if (n.includes('buen')) return 'bg-blue-50 text-blue-700 border-blue-200';
    if (n.includes('regular')) return 'bg-amber-50 text-amber-800 border-amber-200';
    if (n.includes('prioritaria') || n.includes('baja')) return 'bg-red-50 text-red-700 border-red-200';
    return 'bg-gray-100 text-gray-700 border-gray-200';
};

const openReport = (r) => {
    selectedId.value = r.id;
    activeImgCategory.value = 'all';
    lightboxIndex.value = null;
    aiError.value = '';
    aiCopied.value = false;
    showEditForm.value = false;
    selectedUploadFiles.value = [];
    replaceExisting.value = false;
    uploadSuccessMsg.value = '';
    if (uploadFileInput.value) uploadFileInput.value.value = '';
};

const closeReport = () => {
    selectedId.value = null;
    lightboxIndex.value = null;
    showEditForm.value = false;
};

const startEdit = () => {
    const r = selectedReport.value;
    if (!r) return;
    editForm.fecha_consulta = r.fecha_consulta || '';
    editForm.puntos = r.puntos !== null && r.puntos !== undefined ? r.puntos : '';
    editForm.estatus_calificacion = r.estatus_calificacion || '';
    editForm.cuentas_activas = r.cuentas_activas !== null && r.cuentas_activas !== undefined ? r.cuentas_activas : '';
    editForm.consultas_buro = r.consultas_buro !== null && r.consultas_buro !== undefined ? r.consultas_buro : '';
    editForm.alertas = r.alertas !== null && r.alertas !== undefined ? r.alertas : '';
    editForm.puntualidad = r.puntualidad !== null && r.puntualidad !== undefined ? r.puntualidad : '';
    editForm.uso_creditos = r.uso_creditos !== null && r.uso_creditos !== undefined ? r.uso_creditos : '';
    editForm.anos_experiencia = r.anos_experiencia !== null && r.anos_experiencia !== undefined ? r.anos_experiencia : '';
    showEditForm.value = !showEditForm.value;
};

const saveEdit = () => {
    if (!selectedReport.value) return;
    editForm.put(route('concentrados.observaciones-financieras.update', selectedReport.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showEditForm.value = false;
        },
    });
};

const handleUploadFiles = (e) => {
    const files = Array.from(e.target?.files || []).filter((f) => f.type.startsWith('image/'));
    selectedUploadFiles.value = files;
    uploadSuccessMsg.value = '';
    aiError.value = '';
};

const handleDropFiles = (e) => {
    isDraggingUpload.value = false;
    const files = Array.from(e.dataTransfer?.files || []).filter((f) => f.type.startsWith('image/'));
    if (files.length > 0) {
        selectedUploadFiles.value = files;
        uploadSuccessMsg.value = '';
        aiError.value = '';
    }
};

const clearSelectedUploadFiles = () => {
    selectedUploadFiles.value = [];
    if (uploadFileInput.value) uploadFileInput.value.value = '';
};

const submitBatchUpload = async () => {
    const r = selectedReport.value;
    if (!r || selectedUploadFiles.value.length === 0 || uploadLoading.value) return;

    uploadLoading.value = true;
    aiError.value = '';
    uploadSuccessMsg.value = '';

    const fd = new FormData();
    for (const file of selectedUploadFiles.value) {
        fd.append('images[]', file);
    }
    fd.append('replace_existing', replaceExisting.value ? '1' : '0');
    fd.append('auto_analyze', '1');

    try {
        const { data } = await window.axios.post(
            route('concentrados.observaciones-financieras.upload-image', r.id),
            fd,
            {
                headers: { Accept: 'application/json' },
                timeout: 120000,
            }
        );

        const target = localReports.value.find((item) => item.id === r.id);
        if (target) {
            if (Array.isArray(data.images)) target.images = data.images;
            if (data.fecha_consulta) target.fecha_consulta = data.fecha_consulta;
            if (data.metrics) {
                Object.assign(target, data.metrics);
            }
            if (data.analysis) {
                target.ai_analysis = data.analysis;
                target.ai_generated_at = data.generated_at;
            }
        }

        if (data.ai_error) {
            aiError.value = data.ai_error;
        }
        uploadSuccessMsg.value = `Listo: ${data.uploaded_count || selectedUploadFiles.value.length} capturas subidas, separadas por categoría y resumidas con IA.`;
        activeImgCategory.value = 'all';
        clearSelectedUploadFiles();
    } catch (err) {
        aiError.value =
            err?.response?.data?.message ||
            'No se pudieron subir las capturas. Verifica que sean imágenes JPG/PNG/WEBP (máximo 25 por lote).';
    } finally {
        uploadLoading.value = false;
    }
};

const runAiAnalysis = async () => {
    const r = selectedReport.value;
    if (!r || aiLoading.value) return;
    aiLoading.value = true;
    aiError.value = '';
    aiCopied.value = false;

    try {
        const { data } = await window.axios.post(
            route('concentrados.observaciones-financieras.analyze', r.id),
            {},
            { timeout: 120000 }
        );
        const target = localReports.value.find((item) => item.id === r.id);
        if (target) {
            target.ai_analysis = data.analysis;
            target.ai_generated_at = data.generated_at;
            if (Array.isArray(data.images)) {
                target.images = data.images;
            }
            if (data.metrics) {
                Object.assign(target, data.metrics);
            }
        }
    } catch (err) {
        aiError.value = err?.response?.data?.message || 'No se pudo generar el análisis con Groq.';
    } finally {
        aiLoading.value = false;
    }
};

const reportImages = computed(() => {
    const imgs = selectedReport.value?.images || [];
    if (activeImgCategory.value === 'all') return imgs;
    return imgs.filter((img) => img.category === activeImgCategory.value);
});

const reportImageCategories = computed(() => {
    const imgs = selectedReport.value?.images || [];
    const counts = {};
    for (const img of imgs) {
        const cat = img.category || 'otra';
        counts[cat] = (counts[cat] || 0) + 1;
    }
    return Object.entries(counts).map(([key, count]) => ({
        key,
        label: props.imageCategories[key] || key,
        count,
    }));
});

const openLightbox = (idx) => {
    lightboxIndex.value = idx;
};

const openLightboxByFilename = (fileName) => {
    if (!fileName || !selectedReport.value?.images) return;
    activeImgCategory.value = 'all';
    const target = fileName.trim().toLowerCase();
    const idx = selectedReport.value.images.findIndex(
        (img) => String(img.file_name || '').toLowerCase() === target || String(img.file_name || '').toLowerCase().includes(target)
    );
    if (idx >= 0) {
        lightboxIndex.value = idx;
    }
};

const prevLightbox = () => {
    if (lightboxIndex.value === null) return;
    const len = reportImages.value.length;
    lightboxIndex.value = (lightboxIndex.value - 1 + len) % len;
};

const nextLightbox = () => {
    if (lightboxIndex.value === null) return;
    const len = reportImages.value.length;
    lightboxIndex.value = (lightboxIndex.value + 1) % len;
};

const activeLightboxImage = computed(() => {
    if (lightboxIndex.value === null) return null;
    return reportImages.value[lightboxIndex.value] || null;
});

const copyAiSummary = async () => {
    const r = selectedReport.value;
    const a = r?.ai_analysis;
    if (!r || !a || !navigator?.clipboard) return;
    const lines = [
        `Observaciones Financieras (ZENFI): ${r.clave} - ${r.nombre_completo}`,
        `Puntaje: ${r.puntos !== null ? r.puntos + ' pts' : (r.estatus_calificacion || 'Sin calificación')} | Nivel: ${a.nivel}`,
        `Resumen: ${a.resumen_general}`,
        a.hallazgos_clave?.length ? `\nHallazgos:\n${a.hallazgos_clave.map((h) => `- ${h}`).join('\n')}` : null,
        a.recomendaciones?.length ? `\nRecomendaciones:\n${a.recomendaciones.map((rec, i) => `${i + 1}. ${rec}`).join('\n')}` : null,
    ].filter(Boolean);

    try {
        await navigator.clipboard.writeText(lines.join('\n'));
        aiCopied.value = true;
        setTimeout(() => { aiCopied.value = false; }, 2000);
    } catch {
        // Silencioso si el navegador bloquea portapapeles
    }
};

const formatDateTime = (iso) => {
    if (!iso) return '';
    try {
        return new Intl.DateTimeFormat('es-MX', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(new Date(iso));
    } catch {
        return iso;
    }
};
</script>

<template>
    <Head title="Observaciones Financieras - CINSDEI" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Encabezado Ejecutivo + Banda KPI Continua -->
            <section class="page-hero page-rise rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Evaluación Crediticia</p>
                        <h1 class="mt-1 text-2xl leading-8 font-semibold text-gray-900 tracking-tight">
                            Observaciones Financieras (ZENFIS)
                        </h1>
                        <p class="text-sm leading-5 text-gray-500 mt-1">
                            Concentrado de calificación crediticia, alertas, puntualidad, galería de capturas y diagnóstico con IA.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 text-xs leading-4 text-gray-500 shrink-0">
                        <span class="px-4 py-2 rounded-lg bg-gray-50/80 border border-gray-200/80 font-semibold text-gray-700 tabular-nums">
                            {{ stats.totalImages }} capturas cargadas
                        </span>
                    </div>
                </div>

                <!-- Banda de 5 KPIs / Filtros rápidos -->
                <div class="grid grid-cols-2 lg:grid-cols-5 divide-y lg:divide-y-0 divide-x divide-gray-100 border-t border-gray-100 bg-gray-50/40">
                    <button
                        type="button"
                        @click="quickFilter = 'todos'"
                        class="relative px-4 py-4 text-left transition-colors hover:bg-gray-50"
                        :class="quickFilter === 'todos' ? 'bg-[#ECF3FF]/45' : ''"
                    >
                        <span v-if="quickFilter === 'todos'" class="absolute inset-x-0 top-0 h-0.5 bg-[#465FFF]"></span>
                        <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500 block">Todos</span>
                        <div class="mt-1 text-2xl leading-8 font-bold text-gray-900 tabular-nums">{{ stats.total }}</div>
                        <span class="text-xs leading-4 text-gray-500">Afiliados en concentrado</span>
                    </button>

                    <button
                        type="button"
                        @click="quickFilter = 'con_score'"
                        class="relative px-4 py-4 text-left transition-colors hover:bg-gray-50"
                        :class="quickFilter === 'con_score' ? 'bg-[#ECF3FF]/45' : ''"
                    >
                        <span v-if="quickFilter === 'con_score'" class="absolute inset-x-0 top-0 h-0.5 bg-[#465FFF]"></span>
                        <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-[#465FFF] block">Con Puntaje</span>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-2xl leading-8 font-bold text-gray-900 tabular-nums">{{ stats.withScore }}</span>
                            <span v-if="stats.avg" class="text-xs leading-4 font-semibold text-[#465FFF] tabular-nums">Prom. {{ stats.avg }}</span>
                        </div>
                        <span class="text-xs leading-4 text-gray-500">Escala Zenfi 456–760</span>
                    </button>

                    <button
                        type="button"
                        @click="quickFilter = 'altos'"
                        class="relative px-4 py-4 text-left transition-colors hover:bg-gray-50"
                        :class="quickFilter === 'altos' ? 'bg-emerald-50/60' : ''"
                    >
                        <span v-if="quickFilter === 'altos'" class="absolute inset-x-0 top-0 h-0.5 bg-emerald-500"></span>
                        <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-emerald-700 block">Score Alto (650+)</span>
                        <div class="mt-1 text-2xl leading-8 font-bold text-emerald-700 tabular-nums">{{ stats.altos }}</div>
                        <span class="text-xs leading-4 text-gray-500">Perfil crediticio sano</span>
                    </button>

                    <button
                        type="button"
                        @click="quickFilter = 'mejorables'"
                        class="relative px-4 py-4 text-left transition-colors hover:bg-gray-50"
                        :class="quickFilter === 'mejorables' ? 'bg-amber-50/60' : ''"
                    >
                        <span v-if="quickFilter === 'mejorables'" class="absolute inset-x-0 top-0 h-0.5 bg-amber-500"></span>
                        <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-amber-700 block">Mejorable (&lt;650)</span>
                        <div class="mt-1 text-2xl leading-8 font-bold text-amber-700 tabular-nums">{{ stats.mejorables }}</div>
                        <span class="text-xs leading-4 text-gray-500">Requieren seguimiento</span>
                    </button>

                    <button
                        type="button"
                        @click="quickFilter = 'sin_score'"
                        class="relative col-span-2 lg:col-span-1 px-4 py-4 text-left transition-colors hover:bg-gray-50"
                        :class="quickFilter === 'sin_score' ? 'bg-gray-100/80' : ''"
                    >
                        <span v-if="quickFilter === 'sin_score'" class="absolute inset-x-0 top-0 h-0.5 bg-gray-500"></span>
                        <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500 block">Sin Calificación</span>
                        <div class="mt-1 text-2xl leading-8 font-bold text-gray-700 tabular-nums">{{ stats.sinScore }}</div>
                        <span class="text-xs leading-4 text-gray-500">Sin créditos o consulta</span>
                    </button>
                </div>
            </section>

            <!-- Barra de búsqueda y ordenamiento -->
            <div class="rounded-2xl border border-gray-200/80 bg-white/95 p-4 shadow-theme-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex flex-col sm:flex-row sm:items-center gap-2 flex-1">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Buscar por clave, nombre o estatus..."
                        class="h-10 w-full sm:max-w-xs rounded-lg border border-gray-300 bg-white px-4 text-sm text-gray-800 focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/15"
                    />
                    <select
                        v-model="sortBy"
                        class="h-10 rounded-lg border border-gray-300 bg-white pl-4 pr-8 text-xs font-semibold text-gray-700 focus:border-[#465FFF] focus:outline-none"
                    >
                        <option value="clave_asc">Orden: Clave (0001+)</option>
                        <option value="puntos_desc">Puntos: Mayor a menor</option>
                        <option value="puntos_asc">Puntos: Menor a mayor</option>
                        <option value="alertas_desc">Alertas: Mayor a menor</option>
                        <option value="puntualidad_asc">Puntualidad: Menor a mayor</option>
                    </select>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-600 cursor-pointer select-none px-2">
                        <input v-model="onlyWithImages" type="checkbox" class="rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]" />
                        <span>Solo con fotos</span>
                    </label>
                </div>
                <span class="text-xs text-gray-500 font-medium">
                    Mostrando <strong class="text-gray-800">{{ filteredReports.length }}</strong> de {{ stats.total }}
                </span>
            </div>

            <!-- Estado vacío -->
            <div
                v-if="localReports.length === 0"
                class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center space-y-2"
            >
                <p class="text-sm font-bold text-gray-700">Aún no hay registros de ZENFIS importados.</p>
                <p class="text-xs text-gray-500">
                    Copia el archivo ZENFIS*.zip a la raíz del proyecto y ejecuta <code class="font-mono tabular-nums bg-gray-100 px-2 py-1 rounded">php artisan cinsdei:import-zenfi</code>.
                </p>
            </div>

            <!-- Tabla Desktop del Concentrado -->
            <div v-else class="hidden md:block rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                        <thead class="sticky top-0 z-10 bg-gray-50/90 backdrop-blur-md text-xs leading-4 font-bold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-4 text-left">Clave</th>
                                <th class="px-4 py-4 text-left">Afiliado</th>
                                <th class="px-4 py-4 text-center">Fecha</th>
                                <th class="px-4 py-4 text-left">Puntos Zenfi</th>
                                <th class="px-4 py-4 text-center">Cuentas</th>
                                <th class="px-4 py-4 text-center">Buró</th>
                                <th class="px-4 py-4 text-center">Alertas</th>
                                <th class="px-4 py-4 text-center">Puntualidad</th>
                                <th class="px-4 py-4 text-center">Uso Créd.</th>
                                <th class="px-4 py-4 text-center">Exp.</th>
                                <th class="px-4 py-4 text-center">Fotos</th>
                                <th class="px-4 py-4 text-center">IA</th>
                                <th class="px-4 py-4 text-right">Reporte</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            <tr
                                v-for="r in filteredReports"
                                :key="r.id"
                                class="hover:bg-blue-50/30 transition-colors cursor-pointer"
                                @click="openReport(r)"
                            >
                                <td class="px-4 py-4 whitespace-nowrap font-mono tabular-nums font-bold text-[#465FFF]">
                                    {{ r.clave }}
                                </td>
                                <td class="px-4 py-4 font-semibold text-gray-800 max-w-xs truncate">
                                    {{ r.nombre_completo }}
                                </td>
                                <td class="px-4 py-4 text-center whitespace-nowrap font-mono tabular-nums text-gray-500">
                                    {{ r.fecha_consulta || '—' }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <div v-if="r.puntos !== null" class="flex items-center gap-2">
                                        <span
                                            class="inline-flex items-center px-2 py-1 rounded-md border font-bold text-xs"
                                            :class="scoreColorClass(r.puntos)"
                                        >
                                            {{ r.puntos }} pts
                                        </span>
                                        <div class="w-16 h-1.5 rounded-full bg-gray-100 overflow-hidden">
                                            <div
                                                class="h-full rounded-full"
                                                :class="scoreBarColor(r.puntos)"
                                                :style="{ width: scoreBarPct(r.puntos) + '%' }"
                                            ></div>
                                        </div>
                                    </div>
                                    <span
                                        v-else-if="r.estatus_calificacion"
                                        class="inline-block max-w-[200px] truncate text-xs leading-4 text-gray-500"
                                        :title="r.estatus_calificacion"
                                    >
                                        {{ r.estatus_calificacion }}
                                    </span>
                                    <span v-else class="text-gray-500">Sin datos</span>
                                </td>
                                <td class="px-4 py-4 text-center font-medium text-gray-700">
                                    {{ r.cuentas_activas !== null ? r.cuentas_activas : '—' }}
                                </td>
                                <td class="px-4 py-4 text-center font-medium text-gray-700">
                                    {{ r.consultas_buro !== null ? r.consultas_buro : '—' }}
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span
                                        v-if="r.alertas !== null && r.alertas > 0"
                                        class="inline-flex px-2 py-1 rounded-full bg-red-50 text-red-700 border border-red-200 font-bold"
                                    >
                                        {{ r.alertas }}
                                    </span>
                                    <span v-else-if="r.alertas === 0" class="text-emerald-700 font-semibold">0</span>
                                    <span v-else class="text-gray-500">—</span>
                                </td>
                                <td class="px-4 py-4 text-center" :class="puntualidadClass(r.puntualidad)">
                                    {{ r.puntualidad !== null ? r.puntualidad + '%' : '—' }}
                                </td>
                                <td class="px-4 py-4 text-center" :class="usoClass(r.uso_creditos)">
                                    {{ r.uso_creditos !== null ? r.uso_creditos + '%' : '—' }}
                                </td>
                                <td class="px-4 py-4 text-center text-gray-700">
                                    {{ r.anos_experiencia !== null ? r.anos_experiencia + ' a' : '—' }}
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span
                                        class="inline-flex px-2 py-1 rounded-md font-semibold"
                                        :class="r.images?.length ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-500'"
                                    >
                                        {{ r.images?.length || 0 }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span
                                        v-if="r.ai_analysis"
                                        class="inline-flex px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs leading-4 font-bold"
                                    >
                                        Listo
                                    </span>
                                    <span v-else class="text-xs leading-4 text-gray-500">Pendiente</span>
                                </td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click.stop="openReport(r)"
                                        class="inline-flex items-center px-2 py-1 rounded-lg bg-[#465FFF] text-white text-xs leading-4 font-semibold hover:bg-[#3641F5]"
                                    >
                                        Ver Reporte
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tarjetas Móvil -->
            <div v-if="localReports.length > 0" class="md:hidden space-y-4">
                <div
                    v-for="r in filteredReports"
                    :key="'mob-' + r.id"
                    @click="openReport(r)"
                    class="rounded-2xl border border-gray-200/80 bg-white/95 p-4 shadow-theme-sm space-y-2 cursor-pointer"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-mono tabular-nums text-xs font-bold text-[#465FFF]">{{ r.clave }}</span>
                                <span class="text-xs font-bold text-gray-900 truncate">{{ r.nombre_completo }}</span>
                            </div>
                            <span class="text-xs leading-4 text-gray-500 font-mono tabular-nums">{{ r.fecha_consulta || 'Sin fecha' }}</span>
                        </div>
                        <span
                            v-if="r.puntos !== null"
                            class="px-2 py-1 rounded-lg border text-xs font-bold shrink-0"
                            :class="scoreColorClass(r.puntos)"
                        >
                            {{ r.puntos }} pts
                        </span>
                        <span v-else class="px-2 py-1 rounded-lg bg-gray-100 text-xs leading-4 text-gray-500 shrink-0">
                            Sin score
                        </span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center bg-gray-50 rounded-xl p-2 text-xs leading-4">
                        <div>
                            <span class="text-gray-500 block">Alertas</span>
                            <strong :class="r.alertas > 0 ? 'text-red-600' : 'text-gray-700'">{{ r.alertas ?? '—' }}</strong>
                        </div>
                        <div>
                            <span class="text-gray-500 block">Puntual.</span>
                            <span :class="puntualidadClass(r.puntualidad)">{{ r.puntualidad !== null ? r.puntualidad + '%' : '—' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 block">Uso</span>
                            <span :class="usoClass(r.uso_creditos)">{{ r.uso_creditos !== null ? r.uso_creditos + '%' : '—' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 block">Fotos</span>
                            <strong class="text-[#465FFF]">{{ r.images?.length || 0 }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL REPORTE ESPECIAL POR AFILIADO -->
        <div
            v-if="selectedReport"
            class="fixed inset-0 z-50 flex items-start justify-center bg-gray-900/60 backdrop-blur-sm p-2 sm:p-6 overflow-y-auto"
            @click.self="closeReport"
        >
            <div class="w-full max-w-5xl rounded-2xl bg-white/95 backdrop-blur-xl shadow-[0_24px_48px_-12px_rgba(16,24,40,0.22)] border border-gray-200/80 overflow-hidden my-4">
                <!-- Header del modal -->
                <div class="p-4 sm:p-6 border-b border-gray-200 bg-gray-50/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-1 rounded-md bg-blue-50 text-blue-700 border border-blue-200 font-mono tabular-nums text-xs font-bold">
                                {{ selectedReport.clave }}
                            </span>
                            <h2 class="text-base sm:text-lg font-bold text-gray-900 truncate">
                                {{ selectedReport.nombre_completo }}
                            </h2>
                            <span
                                v-if="selectedReport.puntos !== null"
                                class="px-2 py-1 rounded-full border text-xs font-extrabold"
                                :class="scoreColorClass(selectedReport.puntos)"
                            >
                                {{ selectedReport.puntos }} pts ({{ selectedReport.estatus_calificacion || 'Calificado' }})
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">
                            Consulta Zenfi: <strong class="font-mono tabular-nums text-gray-700">{{ selectedReport.fecha_consulta || 'Sin fecha' }}</strong>
                            | {{ selectedReport.images?.length || 0 }} capturas disponibles
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="runAiAnalysis"
                            :disabled="aiLoading"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5] disabled:opacity-60"
                        >
                            <svg v-if="aiLoading" class="size-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span>{{ aiLoading ? 'Analizando fotos con Groq...' : (selectedReport.ai_analysis ? 'Actualizar Análisis IA' : 'Analizar con IA (Groq)') }}</span>
                        </button>
                        <button
                            type="button"
                            @click="startEdit"
                            class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            {{ showEditForm ? 'Cerrar Edición' : 'Editar Datos' }}
                        </button>
                        <Link
                            v-if="selectedReport.client_id"
                            :href="route('clients.show', selectedReport.client_id)"
                            class="px-4 py-2 rounded-lg bg-[#ECF3FF] text-xs font-semibold text-[#465FFF] hover:bg-[#d8e6ff]"
                        >
                            Ver Expediente
                        </Link>
                        <button
                            type="button"
                            @click="closeReport"
                            class="px-2 py-2 rounded-lg text-gray-500 hover:bg-gray-200 text-xs font-bold"
                            title="Cerrar"
                        >
                            Cerrar
                        </button>
                    </div>
                </div>

                <div class="p-4 sm:p-6 space-y-6 max-h-[82vh] overflow-y-auto">
                    <!-- Edición rápida de métricas -->
                    <form
                        v-if="showEditForm"
                        @submit.prevent="saveEdit"
                        class="rounded-xl border border-blue-200 bg-blue-50/40 p-4 space-y-4"
                    >
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#465FFF]">
                            Actualizar Datos del Concentrado Zenfi
                        </h3>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                            <div>
                                <label class="block text-gray-600 font-semibold mb-1">Fecha consulta</label>
                                <input v-model="editForm.fecha_consulta" type="date" class="w-full rounded-lg border-gray-300 text-xs" />
                            </div>
                            <div>
                                <label class="block text-gray-600 font-semibold mb-1">Puntos (456–760)</label>
                                <input v-model="editForm.puntos" type="number" class="w-full rounded-lg border-gray-300 text-xs" />
                            </div>
                            <div>
                                <label class="block text-gray-600 font-semibold mb-1">Cuentas activas</label>
                                <input v-model="editForm.cuentas_activas" type="number" class="w-full rounded-lg border-gray-300 text-xs" />
                            </div>
                            <div>
                                <label class="block text-gray-600 font-semibold mb-1">Consultas Buró</label>
                                <input v-model="editForm.consultas_buro" type="number" class="w-full rounded-lg border-gray-300 text-xs" />
                            </div>
                            <div>
                                <label class="block text-gray-600 font-semibold mb-1">Alertas</label>
                                <input v-model="editForm.alertas" type="number" class="w-full rounded-lg border-gray-300 text-xs" />
                            </div>
                            <div>
                                <label class="block text-gray-600 font-semibold mb-1">Puntualidad (%)</label>
                                <input v-model="editForm.puntualidad" type="number" step="0.01" class="w-full rounded-lg border-gray-300 text-xs" />
                            </div>
                            <div>
                                <label class="block text-gray-600 font-semibold mb-1">Uso de créditos (%)</label>
                                <input v-model="editForm.uso_creditos" type="number" step="0.01" class="w-full rounded-lg border-gray-300 text-xs" />
                            </div>
                            <div>
                                <label class="block text-gray-600 font-semibold mb-1">Años experiencia</label>
                                <input v-model="editForm.anos_experiencia" type="number" class="w-full rounded-lg border-gray-300 text-xs" />
                            </div>
                            <div class="col-span-2 sm:col-span-4">
                                <label class="block text-gray-600 font-semibold mb-1">Estatus / Nota de calificación</label>
                                <input v-model="editForm.estatus_calificacion" type="text" class="w-full rounded-lg border-gray-300 text-xs" />
                            </div>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="showEditForm = false" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700">
                                Cancelar
                            </button>
                            <button type="submit" :disabled="editForm.processing" class="px-4 py-2 rounded-lg bg-[#465FFF] text-white text-xs font-semibold">
                                {{ editForm.processing ? 'Guardando...' : 'Guardar Cambios' }}
                            </button>
                        </div>
                    </form>

                    <!-- Indicadores Zenfi -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
                        <div class="rounded-xl border border-gray-200 p-4 bg-gray-50/50">
                            <span class="text-xs leading-4 font-bold uppercase text-gray-500 block">Cuentas Activas</span>
                            <span class="text-lg font-extrabold text-gray-900">{{ selectedReport.cuentas_activas ?? '—' }}</span>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-4 bg-gray-50/50">
                            <span class="text-xs leading-4 font-bold uppercase text-gray-500 block">Consultas Buró</span>
                            <span class="text-lg font-extrabold text-gray-900">{{ selectedReport.consultas_buro ?? '—' }}</span>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-4 bg-gray-50/50">
                            <span class="text-xs leading-4 font-bold uppercase text-gray-500 block">Alertas</span>
                            <span class="text-lg font-extrabold" :class="selectedReport.alertas > 0 ? 'text-red-600' : 'text-emerald-700'">
                                {{ selectedReport.alertas ?? '—' }}
                            </span>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-4 bg-gray-50/50">
                            <span class="text-xs leading-4 font-bold uppercase text-gray-500 block">Puntualidad</span>
                            <span class="text-lg font-extrabold" :class="puntualidadClass(selectedReport.puntualidad)">
                                {{ selectedReport.puntualidad !== null ? selectedReport.puntualidad + '%' : '—' }}
                            </span>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-4 bg-gray-50/50">
                            <span class="text-xs leading-4 font-bold uppercase text-gray-500 block">Uso Créditos</span>
                            <span class="text-lg font-extrabold" :class="usoClass(selectedReport.uso_creditos)">
                                {{ selectedReport.uso_creditos !== null ? selectedReport.uso_creditos + '%' : '—' }}
                            </span>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-4 bg-gray-50/50">
                            <span class="text-xs leading-4 font-bold uppercase text-gray-500 block">Experiencia</span>
                            <span class="text-lg font-extrabold text-gray-900">
                                {{ selectedReport.anos_experiencia !== null ? selectedReport.anos_experiencia + ' años' : '—' }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="selectedReport.puntos === null && selectedReport.estatus_calificacion"
                        class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-xs font-medium text-amber-900"
                    >
                        Nota Zenfi: {{ selectedReport.estatus_calificacion }}
                    </div>

                    <div v-if="aiError" class="rounded-xl border border-red-200 bg-red-50 px-4 py-4 text-xs font-medium text-red-700">
                        {{ aiError }}
                    </div>

                    <!-- Bloque Diagnóstico IA (Groq) -->
                    <div
                        v-if="selectedReport.ai_analysis"
                        class="rounded-2xl border border-[#465FFF]/25 bg-gradient-to-br from-[#F8FAFF] to-white p-4 sm:p-6 space-y-4"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-[#465FFF]">
                                    Resumen Ejecutivo IA (Groq)
                                </span>
                                <span
                                    class="px-2 py-1 rounded-full border text-xs leading-4 font-bold"
                                    :class="levelBadgeClass(selectedReport.ai_analysis.nivel)"
                                >
                                    {{ selectedReport.ai_analysis.nivel }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="copyAiSummary"
                                    class="px-2 py-1 rounded-lg border border-gray-300 bg-white text-xs leading-4 font-semibold text-gray-700 hover:bg-gray-50"
                                >
                                    {{ aiCopied ? 'Copiado' : 'Copiar Resumen' }}
                                </button>
                            </div>
                        </div>

                        <div class="border-l-4 border-[#465FFF] pl-4 space-y-1">
                            <p class="text-xs font-bold text-[#465FFF]">
                                {{ selectedReport.ai_analysis.puntos_resumen }}
                            </p>
                            <p class="text-xs sm:text-sm text-gray-800 leading-relaxed">
                                {{ selectedReport.ai_analysis.resumen_general }}
                            </p>
                        </div>

                        <!-- Hallazgos y Recomendaciones -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="rounded-xl border border-gray-200 bg-white p-4 space-y-2">
                                <h4 class="text-xs leading-4 font-bold uppercase tracking-wider text-gray-500">
                                    Hallazgos Clave
                                </h4>
                                <ul class="space-y-2">
                                    <li
                                        v-for="(h, i) in selectedReport.ai_analysis.hallazgos_clave"
                                        :key="'h-' + i"
                                        class="flex items-start gap-2 text-xs text-gray-700 leading-relaxed"
                                    >
                                        <span class="mt-2 h-1.5 w-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                        <span>{{ h }}</span>
                                    </li>
                                </ul>
                            </div>

                            <div class="rounded-xl border border-gray-200 bg-white p-4 space-y-2">
                                <h4 class="text-xs leading-4 font-bold uppercase tracking-wider text-emerald-700">
                                    Recomendaciones para Mejorar
                                </h4>
                                <ol class="space-y-2">
                                    <li
                                        v-for="(rec, i) in selectedReport.ai_analysis.recomendaciones"
                                        :key="'rec-' + i"
                                        class="flex items-start gap-2 text-xs text-gray-800 leading-relaxed"
                                    >
                                        <span class="mt-1 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs leading-4 font-bold text-white">
                                            {{ i + 1 }}
                                        </span>
                                        <span>{{ rec }}</span>
                                    </li>
                                </ol>
                            </div>
                        </div>

                        <!-- Explicación por Imagen -->
                        <div v-if="selectedReport.ai_analysis.imagenes_explicadas?.length" class="space-y-2">
                            <h4 class="text-xs leading-4 font-bold uppercase tracking-wider text-gray-500">
                                Qué Explica Cada Imagen ({{ selectedReport.ai_analysis.imagenes_explicadas.length }})
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div
                                    v-for="(imgExp, i) in selectedReport.ai_analysis.imagenes_explicadas"
                                    :key="'exp-' + i"
                                    class="rounded-xl border border-gray-200/90 bg-white p-4 space-y-1"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs leading-4 font-bold text-[#465FFF] truncate">
                                            {{ imgExp.categoria || 'Captura' }}
                                        </span>
                                        <button
                                            v-if="imgExp.archivo"
                                            type="button"
                                            @click="openLightboxByFilename(imgExp.archivo)"
                                            class="text-xs leading-4 font-semibold text-gray-500 hover:text-[#465FFF] underline shrink-0"
                                        >
                                            Ver foto
                                        </button>
                                    </div>
                                    <p v-if="imgExp.archivo" class="text-xs leading-4 font-mono tabular-nums text-gray-500 truncate">
                                        {{ imgExp.archivo }}
                                    </p>
                                    <p class="text-xs text-gray-700 leading-relaxed">
                                        {{ imgExp.explicacion }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <p class="text-xs leading-4 text-gray-500">
                            Generado: {{ formatDateTime(selectedReport.ai_generated_at) }}
                            | Modo lectura de fotos:
                            <strong class="text-gray-600">
                                {{ selectedReport.ai_analysis.lectura_imagenes === 'vision' ? 'Groq Vision' : (selectedReport.ai_analysis.lectura_imagenes === 'ocr' ? 'OCR + Groq' : 'Concentrado + Categorías') }}
                            </strong>
                        </p>
                    </div>

                    <div
                        v-else
                        class="rounded-xl border border-dashed border-[#465FFF]/35 bg-[#F8FAFF] p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                    >
                        <div>
                            <p class="text-xs sm:text-sm font-bold text-gray-800">
                                Diagnóstico IA pendiente para este afiliado
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                Genera el resumen de sus puntos, la explicación de cada captura de Zenfi y recomendaciones concretas para mejorar su perfil.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="runAiAnalysis"
                            :disabled="aiLoading"
                            class="px-4 py-2 rounded-lg bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5] disabled:opacity-60 shrink-0"
                        >
                            {{ aiLoading ? 'Analizando...' : 'Generar Resumen IA' }}
                        </button>
                    </div>

                    <!-- Galería de Capturas Zenfi + Carga masiva en un solo movimiento -->
                    <div class="space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-700">
                                Galería de Capturas Zenfi ({{ selectedReport.images?.length || 0 }})
                            </h3>
                            <span class="text-xs leading-4 text-gray-500">
                                Sube todas las fotos juntas; el sistema y la IA las separan solas
                            </span>
                        </div>

                        <!-- Zona de carga masiva (Drag & Drop o selección múltiple en un solo movimiento) -->
                        <div
                            @dragover.prevent="isDraggingUpload = true"
                            @dragleave.prevent="isDraggingUpload = false"
                            @drop.prevent="handleDropFiles"
                            class="rounded-xl border-2 border-dashed p-4 transition-colors space-y-4"
                            :class="isDraggingUpload ? 'border-[#465FFF] bg-[#ECF3FF]/60' : 'border-gray-300 bg-gray-50/70'"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-gray-800">
                                        Subir o actualizar todas las capturas de Zenfi en un solo paso
                                    </p>
                                    <p class="text-xs leading-4 text-gray-500 mt-1">
                                        Arrastra aquí o selecciona varias imágenes a la vez (hasta 25). Se clasifican automáticamente (Calificación, Alertas, Puntualidad, Uso, Buró) y se actualiza el resumen IA.
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    <input
                                        ref="uploadFileInput"
                                        type="file"
                                        multiple
                                        accept="image/jpeg,image/png,image/webp"
                                        @change="handleUploadFiles"
                                        class="hidden"
                                    />
                                    <button
                                        type="button"
                                        @click="uploadFileInput?.click()"
                                        :disabled="uploadLoading"
                                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-800 hover:bg-gray-50 disabled:opacity-50"
                                    >
                                        Seleccionar Fotos
                                    </button>
                                </div>
                            </div>

                            <div
                                v-if="selectedUploadFiles.length > 0"
                                class="pt-2 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                            >
                                <div class="flex flex-wrap items-center gap-4 text-xs">
                                    <span class="px-2 py-1 rounded-full bg-[#ECF3FF] text-[#465FFF] font-bold">
                                        {{ selectedUploadFiles.length }} {{ selectedUploadFiles.length === 1 ? 'imagen lista' : 'imágenes listas' }}
                                    </span>
                                    <label class="inline-flex items-center gap-2 text-gray-700 font-medium cursor-pointer select-none">
                                        <input
                                            v-model="replaceExisting"
                                            type="checkbox"
                                            class="rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]"
                                        />
                                        <span>Reemplazar capturas anteriores</span>
                                    </label>
                                    <button
                                        type="button"
                                        @click="clearSelectedUploadFiles"
                                        class="text-xs leading-4 text-gray-500 hover:text-gray-700 underline"
                                    >
                                        Limpiar
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    @click="submitBatchUpload"
                                    :disabled="uploadLoading"
                                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5] disabled:opacity-60 shrink-0"
                                >
                                    <svg v-if="uploadLoading" class="size-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                    <span>{{ uploadLoading ? `Subiendo y analizando ${selectedUploadFiles.length} fotos...` : 'Subir, Separar y Analizar con IA' }}</span>
                                </button>
                            </div>

                            <div
                                v-if="uploadSuccessMsg"
                                class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-700"
                            >
                                {{ uploadSuccessMsg }}
                            </div>
                        </div>

                        <!-- Filtros de categoría de fotos -->
                        <div v-if="reportImageCategories.length > 1" class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                @click="activeImgCategory = 'all'"
                                class="px-2 py-1 rounded-lg text-xs leading-4 font-semibold border transition-colors"
                                :class="activeImgCategory === 'all' ? 'bg-[#465FFF] text-white border-[#465FFF]' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
                            >
                                Todas ({{ selectedReport.images.length }})
                            </button>
                            <button
                                v-for="cat in reportImageCategories"
                                :key="cat.key"
                                type="button"
                                @click="activeImgCategory = cat.key"
                                class="px-2 py-1 rounded-lg text-xs leading-4 font-semibold border transition-colors"
                                :class="activeImgCategory === cat.key ? 'bg-[#465FFF] text-white border-[#465FFF]' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
                            >
                                {{ cat.label }} ({{ cat.count }})
                            </button>
                        </div>

                        <div v-if="reportImages.length > 0" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 3xl:grid-cols-5 gap-4">
                            <button
                                v-for="(img, idx) in reportImages"
                                :key="img.path + idx"
                                type="button"
                                @click="openLightbox(idx)"
                                class="group text-left rounded-xl border border-gray-200 overflow-hidden bg-gray-50 hover:border-[#465FFF] transition-all focus:outline-none"
                            >
                                <div class="aspect-[9/14] w-full bg-gray-100 overflow-hidden">
                                    <img
                                        :src="`/storage/${img.path}`"
                                        :alt="img.file_name"
                                        loading="lazy"
                                        class="h-full w-full object-cover object-top group-hover:scale-105 transition-transform duration-200"
                                    />
                                </div>
                                <div class="p-2 bg-white space-y-1">
                                    <span class="text-xs leading-4 font-bold uppercase tracking-wider text-[#465FFF] block truncate">
                                        {{ img.label || imageCategories[img.category] || 'Captura' }}
                                    </span>
                                    <span class="text-xs leading-4 text-gray-600 block truncate" :title="img.file_name">
                                        {{ img.file_name }}
                                    </span>
                                </div>
                            </button>
                        </div>
                        <p v-else class="text-xs text-gray-500 italic">
                            Este afiliado no tiene capturas registradas todavía.
                        </p>
                    </div>

                    <!-- Desglose por otorgante (Excel cols K..AL si existen) -->
                    <div v-if="selectedReport.detalle_cuentas?.length" class="space-y-2 pt-2 border-t border-gray-100">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-700">
                            Desglose de Créditos Registrado en Excel ({{ selectedReport.detalle_cuentas.length }})
                        </h3>
                        <div class="overflow-x-auto rounded-xl border border-gray-200">
                            <table class="min-w-full divide-y divide-gray-200 text-xs">
                                <thead class="sticky top-0 z-10 bg-gray-50/90 backdrop-blur-md text-xs leading-4 font-bold text-gray-500">
                                    <tr>
                                        <th class="px-4 py-2 text-left">Tipo / Otorgante</th>
                                        <th class="px-4 py-2 text-center">Uso de Crédito</th>
                                        <th class="px-4 py-2 text-center">Puntualidad</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="(d, idx) in selectedReport.detalle_cuentas" :key="'det-' + idx">
                                        <td class="px-4 py-2 font-medium text-gray-800">{{ d.tipo }}</td>
                                        <td class="px-4 py-2 text-center" :class="usoClass(d.uso)">
                                            {{ d.uso !== null && d.uso !== undefined ? d.uso + '%' : '—' }}
                                        </td>
                                        <td class="px-4 py-2 text-center" :class="puntualidadClass(d.puntualidad)">
                                            {{ d.puntualidad !== null && d.puntualidad !== undefined ? d.puntualidad + '%' : '—' }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- LIGHTBOX INMERSIVO PANTALLA COMPLETA PARA VER CAPTURAS -->
        <Teleport to="body">
            <Transition name="zenfi-modal">
                <div
                    v-if="activeLightboxImage"
                    class="fixed inset-0 z-[105] flex flex-col bg-gray-950/95 backdrop-blur-md"
                    @click.self="lightboxIndex = null"
                >
                    <header class="px-6 py-4 border-b border-white/10 bg-gray-950/70 backdrop-blur-md flex items-center justify-between gap-4 shrink-0">
                        <div class="min-w-0">
                            <span class="text-xs leading-4 font-semibold uppercase tracking-wider text-[#93A8FF] block tabular-nums">
                                {{ activeLightboxImage.label || activeLightboxImage.category }} · {{ lightboxIndex + 1 }} / {{ reportImages.length }}
                            </span>
                            <span class="text-sm leading-5 text-white truncate block">{{ activeLightboxImage.file_name }}</span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a
                                :href="`/storage/${activeLightboxImage.path}`"
                                target="_blank"
                                class="inline-flex items-center h-8 px-4 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition-colors"
                            >
                                Abrir original
                            </a>
                            <button
                                type="button"
                                @click="lightboxIndex = null"
                                class="inline-flex items-center h-8 px-4 rounded-lg bg-white hover:bg-gray-100 text-xs font-semibold text-gray-900 transition-colors"
                            >
                                Cerrar · Esc
                            </button>
                        </div>
                    </header>

                    <div class="relative flex-1 flex items-center justify-center p-6 overflow-auto" @click.self="lightboxIndex = null">
                        <button
                            v-if="reportImages.length > 1"
                            type="button"
                            @click="prevLightbox"
                            class="fixed left-6 top-1/2 -translate-y-1/2 z-10 h-10 px-4 rounded-full border border-white/15 bg-gray-900/80 hover:bg-gray-800 backdrop-blur-md text-white text-xs font-semibold transition-colors"
                        >
                            Anterior
                        </button>
                        <img
                            :src="`/storage/${activeLightboxImage.path}`"
                            :alt="activeLightboxImage.file_name"
                            class="max-h-[calc(100vh-120px)] max-w-[92vw] rounded-xl shadow-[0_24px_48px_-12px_rgba(0,0,0,0.65)] ring-1 ring-white/10 object-contain bg-white"
                        />
                        <button
                            v-if="reportImages.length > 1"
                            type="button"
                            @click="nextLightbox"
                            class="fixed right-6 top-1/2 -translate-y-1/2 z-10 h-10 px-4 rounded-full border border-white/15 bg-gray-900/80 hover:bg-gray-800 backdrop-blur-md text-white text-xs font-semibold transition-colors"
                        >
                            Siguiente
                        </button>
                    </div>
                </div>
            </Transition>
        </Teleport>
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
