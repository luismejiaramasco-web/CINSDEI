<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import OnlyOfficeModal from '@/Components/OnlyOfficeModal.vue';
import { Head, useForm, router, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    announcements: { type: Array, default: () => [] },
    documents: { type: Array, default: () => [] },
    links: { type: Array, default: () => [] },
    requests: { type: Array, default: () => [] },
    directory: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);

const validTabs = ['avisos', 'documentos', 'enlaces', 'solicitudes', 'directorio'];
const initialTab = (() => {
    if (typeof window !== 'undefined') {
        const t = new URLSearchParams(window.location.search).get('tab');
        if (validTabs.includes(t)) return t;
    }
    return 'avisos';
})();
const activeTab = ref(initialTab);

// === FILTROS ===
const docCategory = ref('todos');
const docSearch = ref('');
const linkCategory = ref('todos');
const reqFilter = ref('todas');
const dirSearch = ref('');

// === MODALES ===
const showAnnouncementModal = ref(false);
const showDocModal = ref(false);
const showLinkModal = ref(false);
const showRequestModal = ref(false);
const reviewingRequest = ref(null);
const previewModal = ref(null); // { title, url, ext }
const onlyOfficeEditor = ref({ show: false, configUrl: '', title: '' });

// === FORMULARIOS ===
const announcementForm = useForm({
    title: '',
    body: '',
    category: 'aviso',
    is_pinned: false,
    notify_push: false,
    expires_at: '',
});

const docForm = useForm({
    title: '',
    category: 'formato',
    description: '',
    file: null,
});

const linkForm = useForm({
    title: '',
    url: '',
    category: 'operacion',
    description: '',
});

const requestForm = useForm({
    type: 'permiso',
    subject: '',
    details: '',
    date_from: '',
    date_to: '',
});

const reviewForm = useForm({
    status: 'aprobada',
    admin_note: '',
});

// === LISTAS FILTRADAS Y CONTEOS ===
const pendingRequestsCount = computed(() => props.requests.filter((r) => r.status === 'pendiente').length);

const filteredDocuments = computed(() => {
    const q = docSearch.value.trim().toLowerCase();
    return props.documents.filter((d) => {
        if (docCategory.value !== 'todos' && d.category !== docCategory.value) return false;
        if (q) {
            const hay = `${d.title} ${d.file_name} ${d.description || ''}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

const filteredLinks = computed(() => {
    if (linkCategory.value === 'todos') return props.links;
    return props.links.filter((l) => l.category === linkCategory.value);
});

const filteredRequests = computed(() => {
    if (reqFilter.value === 'todas') return props.requests;
    return props.requests.filter((r) => r.status === reqFilter.value);
});

const filteredDirectory = computed(() => {
    const q = dirSearch.value.trim().toLowerCase();
    if (!q) return props.directory;
    return props.directory.filter((m) => {
        const hay = `${m.name} ${m.apodo || ''} ${m.puesto || ''} ${m.email || ''} ${m.rol || ''}`.toLowerCase();
        return hay.includes(q);
    });
});

// === HELPERS ===
const announcementCatBadge = (cat) => ({
    urgente: 'bg-rose-50 text-rose-700 border-rose-200',
    politica: 'bg-purple-50 text-purple-700 border-purple-200',
    evento: 'bg-amber-50 text-amber-700 border-amber-200',
    aviso: 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/20',
}[cat] || 'bg-gray-100 text-gray-700 border-gray-200');

const announcementCatLabel = (cat) => ({
    urgente: 'Urgente',
    politica: 'Política',
    evento: 'Evento',
    aviso: 'Aviso',
}[cat] || 'Aviso');

const docCatLabel = (cat) => ({
    manual: 'Manual',
    formato: 'Formato',
    politica: 'Política',
    contrato: 'Contrato',
    otro: 'Otro',
}[cat] || 'Documento');

const linkCatLabel = (cat) => ({
    sat: 'SAT / Fiscal',
    bancos: 'Bancos',
    operacion: 'Operación',
    soporte: 'Soporte',
    otro: 'Otro',
}[cat] || 'Enlace');

const reqTypeLabel = (type) => ({
    vacaciones: 'Vacaciones',
    permiso: 'Permiso',
    papeleria: 'Papelería / Insumos',
    soporte: 'Soporte / TI',
    otro: 'Otro',
}[type] || type);

const reqStatusBadge = (status) => ({
    pendiente: 'bg-amber-50 text-amber-700 border-amber-200',
    aprobada: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    rechazada: 'bg-rose-50 text-rose-700 border-rose-200',
}[status] || 'bg-gray-100 text-gray-700 border-gray-200');

const isWordExt = (ext) => ['docx', 'doc', 'odt', 'rtf'].includes(String(ext || '').toLowerCase());

const formatSize = (bytes) => {
    const b = Number(bytes || 0);
    if (!b) return '';
    if (b < 1024) return `${b} B`;
    if (b < 1024 * 1024) return `${(b / 1024).toFixed(1)} KB`;
    return `${(b / (1024 * 1024)).toFixed(1)} MB`;
};

const formatDateShort = (val) => {
    if (!val) return '';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return String(val).slice(0, 10);
    return d.toLocaleDateString('es-MX', { day: '2-digit', month: 'short', year: 'numeric' });
};

// === ACCIONES ===
const submitAnnouncement = () => {
    announcementForm.post(route('intranet.announcements.store'), {
        preserveScroll: true,
        onSuccess: () => {
            announcementForm.reset();
            showAnnouncementModal.value = false;
        },
    });
};

const togglePin = (item) => {
    router.patch(route('intranet.announcements.pin', item.id), {}, { preserveScroll: true });
};

const deleteAnnouncement = (item) => {
    if (!confirm(`¿Eliminar el aviso "${item.title}"?`)) return;
    router.delete(route('intranet.announcements.destroy', item.id), { preserveScroll: true });
};

const onDocFileChange = (e) => {
    const file = e.target.files?.[0] || null;
    docForm.file = file;
    if (file && !docForm.title) {
        docForm.title = file.name.replace(/\.[^.]+$/, '');
    }
};

const submitDocument = () => {
    docForm.post(route('intranet.documents.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            docForm.reset();
            showDocModal.value = false;
        },
    });
};

const openDocument = (doc) => {
    const ext = String(doc.file_extension || doc.file_name?.split('.').pop() || '').toLowerCase();
    if (isWordExt(ext)) {
        onlyOfficeEditor.value = {
            show: true,
            configUrl: route('onlyoffice.intranet.config', doc.id),
            title: `${doc.title} — ${doc.file_name}`,
        };
        return;
    }
    const url = `/storage/${doc.file_path}`;
    if (['pdf', 'png', 'jpg', 'jpeg', 'webp'].includes(ext)) {
        previewModal.value = { title: doc.title, fileName: doc.file_name, url, ext };
        return;
    }
    window.open(url, '_blank', 'noopener');
};

const closeOnlyOffice = () => {
    onlyOfficeEditor.value = { show: false, configUrl: '', title: '' };
    setTimeout(() => router.reload({ only: ['documents'], preserveScroll: true }), 900);
};

const deleteDocument = (doc) => {
    if (!confirm(`¿Eliminar "${doc.title}" de la biblioteca?`)) return;
    router.delete(route('intranet.documents.destroy', doc.id), { preserveScroll: true });
};

const submitLink = () => {
    linkForm.post(route('intranet.links.store'), {
        preserveScroll: true,
        onSuccess: () => {
            linkForm.reset();
            showLinkModal.value = false;
        },
    });
};

const deleteLink = (link) => {
    if (!confirm(`¿Eliminar el acceso "${link.title}"?`)) return;
    router.delete(route('intranet.links.destroy', link.id), { preserveScroll: true });
};

const submitRequest = () => {
    requestForm.post(route('intranet.requests.store'), {
        preserveScroll: true,
        onSuccess: () => {
            requestForm.reset();
            showRequestModal.value = false;
        },
    });
};

const openReviewModal = (req, status) => {
    reviewingRequest.value = req;
    reviewForm.status = status;
    reviewForm.admin_note = req.admin_note || '';
};

const submitReview = () => {
    if (!reviewingRequest.value) return;
    reviewForm.patch(route('intranet.requests.review', reviewingRequest.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            reviewingRequest.value = null;
            reviewForm.reset();
        },
    });
};

const deleteRequest = (req) => {
    if (!confirm(`¿Eliminar la solicitud "${req.subject}"?`)) return;
    router.delete(route('intranet.requests.destroy', req.id), { preserveScroll: true });
};
</script>

<template>
    <Head title="Intranet" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Hero corporativo -->
            <section class="intranet-hero rounded-2xl border border-gray-200/80 bg-white shadow-theme-sm overflow-hidden">
                <div class="p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Portal interno del equipo</p>
                        <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-900">Intranet CINSDEI</h1>
                        <p class="mt-1 text-sm text-gray-500">
                            Comunicados oficiales, biblioteca de formatos, accesos de trabajo, solicitudes y directorio.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="showRequestModal = true"
                            class="inline-flex h-10 items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors"
                        >
                            + Nueva Solicitud
                        </button>
                        <button
                            v-if="canManage && activeTab === 'documentos'"
                            type="button"
                            @click="showDocModal = true"
                            class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#465FFF] px-4 text-xs font-semibold text-white hover:bg-[#3641F5] transition-colors"
                        >
                            + Subir Documento
                        </button>
                        <button
                            v-else-if="canManage && activeTab === 'enlaces'"
                            type="button"
                            @click="showLinkModal = true"
                            class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#465FFF] px-4 text-xs font-semibold text-white hover:bg-[#3641F5] transition-colors"
                        >
                            + Nuevo Enlace
                        </button>
                        <button
                            v-else-if="canManage"
                            type="button"
                            @click="showAnnouncementModal = true"
                            class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#465FFF] px-4 text-xs font-semibold text-white hover:bg-[#3641F5] transition-colors"
                        >
                            + Publicar Aviso
                        </button>
                    </div>
                </div>

                <!-- KPIs -->
                <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 divide-x divide-gray-100 border-t border-gray-100 bg-gray-50/40">
                    <button type="button" @click="activeTab = 'avisos'" class="px-4 sm:px-6 py-4 text-left hover:bg-gray-50/80 transition-colors">
                        <span class="text-xs font-medium text-gray-500 block">Avisos activos</span>
                        <span class="mt-1 block text-2xl font-bold text-gray-900 tabular-nums">{{ announcements.length }}</span>
                    </button>
                    <button type="button" @click="activeTab = 'documentos'" class="px-4 sm:px-6 py-4 text-left hover:bg-gray-50/80 transition-colors">
                        <span class="text-xs font-medium text-gray-500 block">Documentos internos</span>
                        <span class="mt-1 block text-2xl font-bold text-[#465FFF] tabular-nums">{{ documents.length }}</span>
                    </button>
                    <button type="button" @click="activeTab = 'solicitudes'" class="px-4 sm:px-6 py-4 text-left hover:bg-gray-50/80 transition-colors">
                        <span class="text-xs font-medium text-gray-500 block">Solicitudes pendientes</span>
                        <span class="mt-1 block text-2xl font-bold tabular-nums" :class="pendingRequestsCount > 0 ? 'text-amber-700' : 'text-emerald-700'">
                            {{ pendingRequestsCount }}
                        </span>
                    </button>
                    <button type="button" @click="activeTab = 'directorio'" class="px-4 sm:px-6 py-4 text-left hover:bg-gray-50/80 transition-colors">
                        <span class="text-xs font-medium text-gray-500 block">Colaboradores</span>
                        <span class="mt-1 block text-2xl font-bold text-emerald-700 tabular-nums">{{ directory.length }}</span>
                    </button>
                </div>
            </section>

            <!-- Barra de pestañas -->
            <div class="overflow-x-auto no-scrollbar">
                <div class="inline-flex min-w-full sm:min-w-0 items-center gap-1 rounded-2xl border border-gray-200/80 bg-white p-1.5 shadow-theme-xs">
                    <button
                        v-for="t in [
                            { key: 'avisos', label: 'Avisos', count: announcements.length },
                            { key: 'documentos', label: 'Documentos', count: documents.length },
                            { key: 'enlaces', label: 'Accesos Rápidos', count: links.length },
                            { key: 'solicitudes', label: 'Solicitudes', count: pendingRequestsCount },
                            { key: 'directorio', label: 'Directorio', count: directory.length },
                        ]"
                        :key="t.key"
                        type="button"
                        @click="activeTab = t.key"
                        class="inline-flex items-center gap-2 whitespace-nowrap rounded-xl px-4 py-2 text-xs font-semibold transition-all"
                        :class="activeTab === t.key ? 'bg-[#ECF3FF] text-[#465FFF] shadow-theme-xs' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'"
                    >
                        <span>{{ t.label }}</span>
                        <span class="rounded-full bg-gray-100 px-1.5 py-0.5 text-[11px] tabular-nums text-gray-600">
                            {{ t.count }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- ==================== TAB 1: AVISOS ==================== -->
            <section v-if="activeTab === 'avisos'" class="space-y-4">
                <div v-if="announcements.length === 0" class="rounded-2xl border border-dashed border-gray-200 bg-white p-10 text-center">
                    <p class="text-sm font-semibold text-gray-800">Sin avisos publicados</p>
                    <p class="mt-1 text-xs text-gray-500">Aquí aparecerán comunicados oficiales, políticas y recordatorios internos.</p>
                </div>

                <article
                    v-for="item in announcements"
                    :key="item.id"
                    class="rounded-2xl border bg-white p-5 sm:p-6 shadow-theme-xs space-y-3"
                    :class="item.is_pinned ? 'border-[#465FFF]/40' : 'border-gray-200/80'"
                >
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    v-if="item.is_pinned"
                                    class="inline-flex items-center rounded-full bg-[#ECF3FF] px-2 py-0.5 text-[11px] font-semibold text-[#465FFF]"
                                >
                                    Fijado
                                </span>
                                <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold" :class="announcementCatBadge(item.category)">
                                    {{ announcementCatLabel(item.category) }}
                                </span>
                                <span class="text-xs text-gray-500">
                                    {{ item.user?.name || 'Administración' }} · {{ formatDateShort(item.created_at) }}
                                </span>
                                <span v-if="item.expires_at" class="text-xs text-gray-400">
                                    · Vigente hasta {{ formatDateShort(item.expires_at) }}
                                </span>
                            </div>
                            <h2 class="text-base font-semibold text-gray-900">{{ item.title }}</h2>
                        </div>

                        <div v-if="canManage" class="flex items-center gap-1.5 shrink-0">
                            <button
                                type="button"
                                @click="togglePin(item)"
                                class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50"
                            >
                                {{ item.is_pinned ? 'Desfijar' : 'Fijar' }}
                            </button>
                            <button
                                type="button"
                                @click="deleteAnnouncement(item)"
                                class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:opacity-90"
                            >
                                Eliminar
                            </button>
                        </div>
                    </div>

                    <p class="whitespace-pre-line text-sm leading-6 text-gray-700">{{ item.body }}</p>
                </article>
            </section>

            <!-- ==================== TAB 2: DOCUMENTOS ==================== -->
            <section v-else-if="activeTab === 'documentos'" class="space-y-4">
                <div class="rounded-2xl border border-gray-200/80 bg-white p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-for="cat in ['todos', 'formato', 'manual', 'politica', 'contrato', 'otro']"
                            :key="cat"
                            type="button"
                            @click="docCategory = cat"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
                            :class="docCategory === cat ? 'bg-[#ECF3FF] text-[#465FFF]' : 'text-gray-600 hover:bg-gray-100'"
                        >
                            {{ cat === 'todos' ? 'Todos' : docCatLabel(cat) }}
                        </button>
                    </div>
                    <div class="flex items-center gap-2">
                        <input
                            v-model="docSearch"
                            type="search"
                            placeholder="Buscar documento..."
                            class="h-9 w-full sm:w-56 rounded-xl border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800"
                        />
                        <button
                            v-if="canManage"
                            type="button"
                            @click="showDocModal = true"
                            class="inline-flex h-9 shrink-0 items-center rounded-xl bg-[#465FFF] px-3 text-xs font-semibold text-white hover:bg-[#3641F5]"
                        >
                            + Subir
                        </button>
                    </div>
                </div>

                <div v-if="filteredDocuments.length === 0" class="rounded-2xl border border-dashed border-gray-200 bg-white p-10 text-center">
                    <p class="text-sm font-semibold text-gray-800">Sin documentos en esta categoría</p>
                    <p class="mt-1 text-xs text-gray-500">Sube formatos Word editables, manuales operativos o políticas internas.</p>
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 3xl:grid-cols-4 gap-4">
                    <div
                        v-for="doc in filteredDocuments"
                        :key="doc.id"
                        class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-theme-xs flex flex-col justify-between gap-4"
                    >
                        <div class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <span
                                    class="inline-flex rounded-md border px-2 py-0.5 text-[11px] font-bold uppercase"
                                    :class="isWordExt(doc.file_extension) ? 'bg-blue-50 text-blue-700 border-blue-200' : (doc.file_extension === 'pdf' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-gray-100 text-gray-700 border-gray-200')"
                                >
                                    {{ doc.file_extension || 'DOC' }}
                                </span>
                                <span class="text-[11px] font-medium text-gray-500">{{ docCatLabel(doc.category) }}</span>
                            </div>
                            <h3 class="text-sm font-semibold text-gray-900 leading-snug">{{ doc.title }}</h3>
                            <p v-if="doc.description" class="text-xs text-gray-500 line-clamp-2">{{ doc.description }}</p>
                            <p class="text-[11px] font-mono text-gray-500 truncate" :title="doc.file_name">
                                {{ doc.file_name }} <span v-if="doc.file_size">· {{ formatSize(doc.file_size) }}</span>
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-gray-100">
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="openDocument(doc)"
                                    class="rounded-lg bg-[#ECF3FF] px-3 py-1.5 text-xs font-semibold text-[#465FFF] hover:opacity-90"
                                >
                                    {{ isWordExt(doc.file_extension) ? (canManage ? 'Editar Word' : 'Ver en Word') : 'Ver' }}
                                </button>
                                <a
                                    :href="'/storage/' + doc.file_path"
                                    :download="doc.file_name"
                                    class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50"
                                >
                                    Descargar
                                </a>
                            </div>
                            <button
                                v-if="canManage"
                                type="button"
                                @click="deleteDocument(doc)"
                                class="rounded-lg p-1.5 text-gray-500 hover:bg-rose-50 hover:text-rose-600"
                                title="Eliminar"
                            >
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ==================== TAB 3: ACCESOS RÁPIDOS ==================== -->
            <section v-else-if="activeTab === 'enlaces'" class="space-y-4">
                <div class="rounded-2xl border border-gray-200/80 bg-white p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-for="cat in ['todos', 'sat', 'bancos', 'operacion', 'soporte', 'otro']"
                            :key="cat"
                            type="button"
                            @click="linkCategory = cat"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
                            :class="linkCategory === cat ? 'bg-[#ECF3FF] text-[#465FFF]' : 'text-gray-600 hover:bg-gray-100'"
                        >
                            {{ cat === 'todos' ? 'Todos' : linkCatLabel(cat) }}
                        </button>
                    </div>
                    <button
                        v-if="canManage"
                        type="button"
                        @click="showLinkModal = true"
                        class="inline-flex h-9 items-center rounded-xl bg-[#465FFF] px-3 text-xs font-semibold text-white hover:bg-[#3641F5]"
                    >
                        + Nuevo Enlace
                    </button>
                </div>

                <div v-if="filteredLinks.length === 0" class="rounded-2xl border border-dashed border-gray-200 bg-white p-10 text-center">
                    <p class="text-sm font-semibold text-gray-800">Sin accesos rápidos registrados</p>
                    <p class="mt-1 text-xs text-gray-500">Agrega portales frecuentes como SAT, bancos, IMSS o herramientas del equipo.</p>
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 3xl:grid-cols-4 gap-4">
                    <div
                        v-for="link in filteredLinks"
                        :key="link.id"
                        class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-theme-xs flex flex-col justify-between gap-3"
                    >
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600">
                                    {{ linkCatLabel(link.category) }}
                                </span>
                                <button
                                    v-if="canManage"
                                    type="button"
                                    @click="deleteLink(link)"
                                    class="text-xs text-gray-400 hover:text-rose-600"
                                >
                                    Eliminar
                                </button>
                            </div>
                            <h3 class="text-sm font-semibold text-gray-900">{{ link.title }}</h3>
                            <p v-if="link.description" class="text-xs text-gray-500">{{ link.description }}</p>
                        </div>

                        <a
                            :href="link.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-between rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-semibold text-[#465FFF] hover:border-[#465FFF]/40 transition-colors"
                        >
                            <span class="truncate">{{ link.url.replace(/^https?:\/\//, '') }}</span>
                            <svg class="size-4 shrink-0 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                            </svg>
                        </a>
                    </div>
                </div>
            </section>

            <!-- ==================== TAB 4: SOLICITUDES ==================== -->
            <section v-else-if="activeTab === 'solicitudes'" class="space-y-4">
                <div class="rounded-2xl border border-gray-200/80 bg-white p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-for="st in [
                                { key: 'todas', label: 'Todas' },
                                { key: 'pendiente', label: 'Pendientes' },
                                { key: 'aprobada', label: 'Aprobadas' },
                                { key: 'rechazada', label: 'Rechazadas' },
                            ]"
                            :key="st.key"
                            type="button"
                            @click="reqFilter = st.key"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
                            :class="reqFilter === st.key ? 'bg-[#ECF3FF] text-[#465FFF]' : 'text-gray-600 hover:bg-gray-100'"
                        >
                            {{ st.label }}
                        </button>
                    </div>
                    <button
                        type="button"
                        @click="showRequestModal = true"
                        class="inline-flex h-9 items-center rounded-xl bg-[#465FFF] px-3 text-xs font-semibold text-white hover:bg-[#3641F5]"
                    >
                        + Nueva Solicitud
                    </button>
                </div>

                <div v-if="filteredRequests.length === 0" class="rounded-2xl border border-dashed border-gray-200 bg-white p-10 text-center">
                    <p class="text-sm font-semibold text-gray-800">No hay solicitudes con ese filtro</p>
                    <p class="mt-1 text-xs text-gray-500">Solicita permisos, vacaciones, insumos o soporte desde el botón superior.</p>
                </div>

                <div v-else class="space-y-3">
                    <div
                        v-for="req in filteredRequests"
                        :key="req.id"
                        class="rounded-2xl border border-gray-200/80 bg-white p-4 sm:p-5 shadow-theme-xs space-y-3"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold capitalize" :class="reqStatusBadge(req.status)">
                                        {{ req.status }}
                                    </span>
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600">
                                        {{ reqTypeLabel(req.type) }}
                                    </span>
                                    <span class="text-xs text-gray-500">
                                        {{ req.user?.name }} · {{ formatDateShort(req.created_at) }}
                                    </span>
                                </div>
                                <h3 class="text-sm font-semibold text-gray-900">{{ req.subject }}</h3>
                                <p v-if="req.date_from" class="text-xs font-mono text-gray-500">
                                    Fechas: {{ formatDateShort(req.date_from) }}
                                    <span v-if="req.date_to && req.date_to !== req.date_from">al {{ formatDateShort(req.date_to) }}</span>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                <button
                                    v-if="canManage && req.status === 'pendiente'"
                                    type="button"
                                    @click="openReviewModal(req, 'aprobada')"
                                    class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:opacity-90"
                                >
                                    Aprobar
                                </button>
                                <button
                                    v-if="canManage && req.status === 'pendiente'"
                                    type="button"
                                    @click="openReviewModal(req, 'rechazada')"
                                    class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:opacity-90"
                                >
                                    Rechazar
                                </button>
                                <button
                                    v-if="canManage || (req.user_id === currentUserId && req.status === 'pendiente')"
                                    type="button"
                                    @click="deleteRequest(req)"
                                    class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-600 hover:text-rose-600"
                                >
                                    Eliminar
                                </button>
                            </div>
                        </div>

                        <p v-if="req.details" class="text-xs leading-5 text-gray-700 whitespace-pre-line">{{ req.details }}</p>

                        <div v-if="req.admin_note || req.reviewer" class="rounded-xl bg-gray-50 border border-gray-100 px-3 py-2 text-xs text-gray-600">
                            <span class="font-semibold">{{ req.reviewer?.name || 'Administración' }}:</span>
                            {{ req.admin_note || (req.status === 'aprobada' ? 'Solicitud aprobada.' : 'Solicitud rechazada.') }}
                        </div>
                    </div>
                </div>
            </section>

            <!-- ==================== TAB 5: DIRECTORIO ==================== -->
            <section v-else-if="activeTab === 'directorio'" class="space-y-4">
                <div class="rounded-2xl border border-gray-200/80 bg-white p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-gray-500">Colaboradores activos sincronizados desde Usuarios y Reloj Checador.</p>
                    <input
                        v-model="dirSearch"
                        type="search"
                        placeholder="Buscar por nombre, puesto o correo..."
                        class="h-9 w-full sm:w-64 rounded-xl border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800"
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 3xl:grid-cols-4 gap-4">
                    <div
                        v-for="member in filteredDirectory"
                        :key="member.key"
                        class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-theme-xs flex items-start gap-3"
                    >
                        <div class="size-11 rounded-xl border border-gray-200 bg-[#ECF3FF] text-[#465FFF] flex items-center justify-center font-bold text-sm uppercase overflow-hidden shrink-0">
                            <img v-if="member.foto_path" :src="'/storage/' + member.foto_path" class="size-11 object-cover" :alt="member.name" />
                            <span v-else>{{ (member.name || 'U').charAt(0) }}</span>
                        </div>
                        <div class="min-w-0 flex-1 space-y-1">
                            <h3 class="text-sm font-semibold text-gray-900 truncate">{{ member.name }}</h3>
                            <p class="text-xs text-gray-500 truncate">
                                {{ member.puesto || (member.rol ? member.rol.replace(/_/g, ' ') : 'Colaborador') }}
                            </p>
                            <a
                                v-if="member.email"
                                :href="'mailto:' + member.email"
                                class="block text-xs font-medium text-[#465FFF] hover:underline truncate"
                            >
                                {{ member.email }}
                            </a>
                            <p v-if="member.hora_entrada" class="text-[11px] font-mono text-gray-500">
                                Entrada: {{ member.hora_entrada }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- ==================== MODALES ==================== -->
        <!-- Modal Nuevo Aviso -->
        <div v-if="showAnnouncementModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-sm p-4" @click.self="showAnnouncementModal = false">
            <form @submit.prevent="submitAnnouncement" class="w-full max-w-lg max-h-[90dvh] overflow-y-auto rounded-2xl border border-gray-200 bg-white shadow-theme-lg">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">Publicar comunicado interno</h3>
                    <button type="button" @click="showAnnouncementModal = false" class="text-gray-500 hover:text-gray-800 text-xl leading-none">&times;</button>
                </div>
                <div class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Título *</label>
                        <input v-model="announcementForm.title" type="text" required maxlength="180" class="w-full h-10 rounded-xl border-gray-300 text-sm" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Categoría</label>
                            <select v-model="announcementForm.category" class="w-full h-10 rounded-xl border-gray-300 text-sm">
                                <option value="aviso">Aviso general</option>
                                <option value="urgente">Urgente</option>
                                <option value="politica">Política interna</option>
                                <option value="evento">Evento / Junta</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Vigente hasta (opcional)</label>
                            <input v-model="announcementForm.expires_at" type="date" class="w-full h-10 rounded-xl border-gray-300 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Mensaje *</label>
                        <textarea v-model="announcementForm.body" rows="4" required class="w-full rounded-xl border-gray-300 text-sm"></textarea>
                    </div>
                    <div class="space-y-2 pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input v-model="announcementForm.is_pinned" type="checkbox" class="rounded border-gray-300 text-[#465FFF]" />
                            <span class="font-medium text-gray-700">Fijar este aviso hasta arriba</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input v-model="announcementForm.notify_push" type="checkbox" class="rounded border-gray-300 text-[#465FFF]" />
                            <span class="font-medium text-gray-700">Enviar notificación push a todos los dispositivos en CINSDEI App</span>
                        </label>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/70 flex justify-end gap-2">
                    <button type="button" @click="showAnnouncementModal = false" class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700">Cancelar</button>
                    <button type="submit" :disabled="announcementForm.processing" class="rounded-xl bg-[#465FFF] px-4 py-2 text-xs font-semibold text-white hover:bg-[#3641F5] disabled:opacity-60">
                        {{ announcementForm.processing ? 'Publicando...' : 'Publicar' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Modal Subir Documento -->
        <div v-if="showDocModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-sm p-4" @click.self="showDocModal = false">
            <form @submit.prevent="submitDocument" class="w-full max-w-lg max-h-[90dvh] overflow-y-auto rounded-2xl border border-gray-200 bg-white shadow-theme-lg">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">Subir documento a Intranet</h3>
                    <button type="button" @click="showDocModal = false" class="text-gray-500 hover:text-gray-800 text-xl leading-none">&times;</button>
                </div>
                <div class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Archivo (PDF, Word, Excel, imagen) *</label>
                        <input type="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.rtf,.png,.jpg,.jpeg,.webp" @change="onDocFileChange" class="w-full text-xs text-gray-700" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Título *</label>
                            <input v-model="docForm.title" type="text" required maxlength="180" class="w-full h-10 rounded-xl border-gray-300 text-sm" />
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Categoría</label>
                            <select v-model="docForm.category" class="w-full h-10 rounded-xl border-gray-300 text-sm">
                                <option value="formato">Formato / Machote</option>
                                <option value="manual">Manual operativo</option>
                                <option value="politica">Política / Reglamento</option>
                                <option value="contrato">Contrato base</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Descripción (opcional)</label>
                        <input v-model="docForm.description" type="text" maxlength="500" class="w-full h-10 rounded-xl border-gray-300 text-sm" />
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/70 flex justify-end gap-2">
                    <button type="button" @click="showDocModal = false" class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700">Cancelar</button>
                    <button type="submit" :disabled="docForm.processing" class="rounded-xl bg-[#465FFF] px-4 py-2 text-xs font-semibold text-white hover:bg-[#3641F5] disabled:opacity-60">
                        {{ docForm.processing ? 'Subiendo...' : 'Guardar Documento' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Modal Nuevo Enlace -->
        <div v-if="showLinkModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-sm p-4" @click.self="showLinkModal = false">
            <form @submit.prevent="submitLink" class="w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border border-gray-200 bg-white shadow-theme-lg">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">Agregar acceso rápido</h3>
                    <button type="button" @click="showLinkModal = false" class="text-gray-500 hover:text-gray-800 text-xl leading-none">&times;</button>
                </div>
                <div class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Nombre *</label>
                        <input v-model="linkForm.title" type="text" required placeholder="Ej. Portal SAT" class="w-full h-10 rounded-xl border-gray-300 text-sm" />
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">URL (https://...) *</label>
                        <input v-model="linkForm.url" type="url" required placeholder="https://www.sat.gob.mx" class="w-full h-10 rounded-xl border-gray-300 text-sm" />
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Categoría</label>
                        <select v-model="linkForm.category" class="w-full h-10 rounded-xl border-gray-300 text-sm">
                            <option value="sat">SAT / Fiscal</option>
                            <option value="bancos">Bancos</option>
                            <option value="operacion">Operación</option>
                            <option value="soporte">Soporte</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Nota breve (opcional)</label>
                        <input v-model="linkForm.description" type="text" maxlength="255" class="w-full h-10 rounded-xl border-gray-300 text-sm" />
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/70 flex justify-end gap-2">
                    <button type="button" @click="showLinkModal = false" class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700">Cancelar</button>
                    <button type="submit" :disabled="linkForm.processing" class="rounded-xl bg-[#465FFF] px-4 py-2 text-xs font-semibold text-white hover:bg-[#3641F5] disabled:opacity-60">
                        Guardar Enlace
                    </button>
                </div>
            </form>
        </div>

        <!-- Modal Nueva Solicitud -->
        <div v-if="showRequestModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-sm p-4" @click.self="showRequestModal = false">
            <form @submit.prevent="submitRequest" class="w-full max-w-lg max-h-[90dvh] overflow-y-auto rounded-2xl border border-gray-200 bg-white shadow-theme-lg">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">Nueva solicitud interna</h3>
                    <button type="button" @click="showRequestModal = false" class="text-gray-500 hover:text-gray-800 text-xl leading-none">&times;</button>
                </div>
                <div class="p-6 space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Tipo *</label>
                            <select v-model="requestForm.type" class="w-full h-10 rounded-xl border-gray-300 text-sm">
                                <option value="permiso">Permiso</option>
                                <option value="vacaciones">Vacaciones</option>
                                <option value="papeleria">Papelería / Insumos</option>
                                <option value="soporte">Soporte / TI</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Asunto *</label>
                            <input v-model="requestForm.subject" type="text" required maxlength="180" placeholder="Ej. Permiso el viernes por la tarde" class="w-full h-10 rounded-xl border-gray-300 text-sm" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Fecha inicio (opcional)</label>
                            <input v-model="requestForm.date_from" type="date" class="w-full h-10 rounded-xl border-gray-300 text-sm" />
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Fecha fin (opcional)</label>
                            <input v-model="requestForm.date_to" type="date" class="w-full h-10 rounded-xl border-gray-300 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Detalles</label>
                        <textarea v-model="requestForm.details" rows="3" class="w-full rounded-xl border-gray-300 text-sm"></textarea>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/70 flex justify-end gap-2">
                    <button type="button" @click="showRequestModal = false" class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700">Cancelar</button>
                    <button type="submit" :disabled="requestForm.processing" class="rounded-xl bg-[#465FFF] px-4 py-2 text-xs font-semibold text-white hover:bg-[#3641F5] disabled:opacity-60">
                        {{ requestForm.processing ? 'Enviando...' : 'Enviar Solicitud' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Modal Resolver Solicitud -->
        <div v-if="reviewingRequest" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-sm p-4" @click.self="reviewingRequest = null">
            <form @submit.prevent="submitReview" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">
                        {{ reviewForm.status === 'aprobada' ? 'Aprobar solicitud' : 'Rechazar solicitud' }}
                    </h3>
                    <button type="button" @click="reviewingRequest = null" class="text-gray-500 hover:text-gray-800 text-xl leading-none">&times;</button>
                </div>
                <div class="p-6 space-y-3 text-xs">
                    <p class="font-semibold text-gray-800">{{ reviewingRequest.subject }}</p>
                    <p class="text-gray-500">Solicitante: {{ reviewingRequest.user?.name }}</p>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Comentario (opcional)</label>
                        <textarea v-model="reviewForm.admin_note" rows="3" placeholder="Nota para el colaborador..." class="w-full rounded-xl border-gray-300 text-sm"></textarea>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/70 flex justify-end gap-2">
                    <button type="button" @click="reviewingRequest = null" class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700">Cancelar</button>
                    <button
                        type="submit"
                        :disabled="reviewForm.processing"
                        class="rounded-xl px-4 py-2 text-xs font-semibold text-white disabled:opacity-60"
                        :class="reviewForm.status === 'aprobada' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'"
                    >
                        Confirmar
                    </button>
                </div>
            </form>
        </div>

        <!-- Visor PDF / Imagen -->
        <Teleport to="body">
            <div v-if="previewModal" class="fixed inset-0 z-[95] flex flex-col bg-gray-950/95 backdrop-blur-md">
                <header class="px-4 py-3 border-b border-white/10 bg-[#1A1B1E] flex items-center justify-between gap-3 shrink-0">
                    <h3 class="text-sm font-semibold text-white truncate">{{ previewModal.title }}</h3>
                    <div class="flex items-center gap-2 shrink-0">
                        <a :href="previewModal.url" :download="previewModal.fileName" class="rounded-lg bg-[#3D52C4] px-3 py-1.5 text-xs font-semibold text-white">Descargar</a>
                        <button type="button" @click="previewModal = null" class="rounded-lg bg-white/10 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/20">Cerrar</button>
                    </div>
                </header>
                <div class="flex-1 min-h-0 flex items-center justify-center p-4 overflow-auto">
                    <iframe v-if="previewModal.ext === 'pdf'" :src="previewModal.url" class="w-full h-full rounded-xl bg-white border-0"></iframe>
                    <img v-else :src="previewModal.url" :alt="previewModal.title" class="max-h-full max-w-full object-contain rounded-xl" />
                </div>
            </div>
        </Teleport>

        <!-- Editor Word Integrado (ONLYOFFICE Docs) -->
        <OnlyOfficeModal
            :show="onlyOfficeEditor.show"
            :config-url="onlyOfficeEditor.configUrl"
            :fallback-title="onlyOfficeEditor.title"
            @close="closeOnlyOffice"
        />
    </AuthenticatedLayout>
</template>
