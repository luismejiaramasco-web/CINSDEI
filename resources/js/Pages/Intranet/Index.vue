<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import OnlyOfficeModal from '@/Components/OnlyOfficeModal.vue';
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    announcements: { type: Array, default: () => [] },
    documents: { type: Array, default: () => [] },
    links: { type: Array, default: () => [] },
    requests: { type: Array, default: () => [] },
    directory: { type: Array, default: () => [] },
    teamUsers: { type: Array, default: () => [] },
    todayBirthdays: { type: Array, default: () => [] },
    upcomingBirthdays: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user || {});
const currentUserId = computed(() => currentUser.value?.id);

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
const feedFilter = ref('todos'); // todos | cumpleanos | reconocimiento | oficial
const docCategory = ref('todos');
const docSearch = ref('');
const linkCategory = ref('todos');
const reqFilter = ref('todas');
const dirSearch = ref('');

// === MODALES Y VISORES ===
const showDocModal = ref(false);
const showLinkModal = ref(false);
const showRequestModal = ref(false);
const reviewingRequest = ref(null);
const previewModal = ref(null);
const onlyOfficeEditor = ref({ show: false, configUrl: '', title: '' });
const composerImagePreview = ref(null);
const composerRef = ref(null);
const commentDrafts = ref({});
const showBirthdayInput = ref(false);

// === FORMULARIOS ===
const postForm = useForm({
    title: '',
    body: '',
    category: 'general',
    celebrated_user_id: '',
    image: null,
    is_pinned: false,
    notify_push: false,
    expires_at: '',
});

const birthdayForm = useForm({
    fecha_nacimiento: currentUser.value?.fecha_nacimiento ? String(currentUser.value.fecha_nacimiento).slice(0, 10) : '',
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

// === LISTAS FILTRADAS ===
const pendingRequestsCount = computed(() => props.requests.filter((r) => r.status === 'pendiente').length);
const pinnedPosts = computed(() => props.announcements.filter((a) => a.is_pinned).slice(0, 4));

const filteredFeed = computed(() => {
    if (feedFilter.value === 'todos') return props.announcements;
    if (feedFilter.value === 'oficial') {
        return props.announcements.filter((p) => ['aviso', 'urgente', 'politica', 'evento'].includes(p.category));
    }
    return props.announcements.filter((p) => p.category === feedFilter.value);
});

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

// === HELPERS VISUALES ===
const postCategoryMeta = (cat) => ({
    cumpleanos: { label: 'Cumpleaños', cls: 'bg-purple-50 text-purple-700 border-purple-200' },
    reconocimiento: { label: 'Reconocimiento', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
    urgente: { label: 'Urgente', cls: 'bg-rose-50 text-rose-700 border-rose-200' },
    politica: { label: 'Política', cls: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
    evento: { label: 'Evento', cls: 'bg-amber-50 text-amber-700 border-amber-200' },
    aviso: { label: 'Aviso oficial', cls: 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/20' },
    general: { label: 'Publicación', cls: 'bg-gray-100 text-gray-600 border-gray-200' },
}[cat] || { label: 'Publicación', cls: 'bg-gray-100 text-gray-600 border-gray-200' });

const reactionDefs = [
    { key: 'like', label: 'Me gusta' },
    { key: 'celebrate', label: 'Celebrar' },
    { key: 'love', label: 'Me encanta' },
    { key: 'clap', label: 'Aplauso' },
];

const reactionCount = (post, key) => (post.reactions || []).filter((r) => r.reaction === key).length;
const myReaction = (post) => (post.reactions || []).find((r) => r.user_id === currentUserId.value)?.reaction || null;

const docCatLabel = (cat) => ({ manual: 'Manual', formato: 'Formato', politica: 'Política', contrato: 'Contrato', otro: 'Otro' }[cat] || 'Documento');
const linkCatLabel = (cat) => ({ sat: 'SAT / Fiscal', bancos: 'Bancos', operacion: 'Operación', soporte: 'Soporte', otro: 'Otro' }[cat] || 'Enlace');
const reqTypeLabel = (type) => ({ vacaciones: 'Vacaciones', permiso: 'Permiso', papeleria: 'Papelería / Insumos', soporte: 'Soporte / TI', otro: 'Otro' }[type] || type);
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

const formatRelative = (val) => {
    if (!val) return '';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return '';
    const diffMin = Math.floor((Date.now() - d.getTime()) / 60000);
    if (diffMin < 1) return 'Hace un momento';
    if (diffMin < 60) return `Hace ${diffMin} min`;
    const diffH = Math.floor(diffMin / 60);
    if (diffH < 24) return `Hace ${diffH} h`;
    const diffD = Math.floor(diffH / 24);
    if (diffD === 1) return 'Ayer';
    if (diffD < 7) return `Hace ${diffD} días`;
    return formatDateShort(val);
};

const monthNamesShort = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const formatBirthdayLabel = (day, month) => `${String(day).padStart(2, '0')} ${monthNamesShort[(month || 1) - 1] || ''}`;

// === ACCIONES DEL MURO SOCIAL ===
const onPostImageChange = (e) => {
    const file = e.target.files?.[0] || null;
    postForm.image = file;
    composerImagePreview.value = file ? URL.createObjectURL(file) : null;
};

const clearPostImage = () => {
    postForm.image = null;
    composerImagePreview.value = null;
};

const startBirthdayWish = (person) => {
    activeTab.value = 'avisos';
    postForm.category = 'cumpleanos';
    postForm.celebrated_user_id = String(person.id);
    postForm.title = `Feliz cumpleaños, ${person.name}`;
    postForm.body = `Muchas felicidades en tu día, ${person.name}. Te deseamos mucho éxito y un excelente año en el equipo CINSDEI.`;
    setTimeout(() => {
        composerRef.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, 50);
};

const submitPost = () => {
    postForm.post(route('intranet.announcements.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            postForm.reset();
            postForm.category = 'general';
            clearPostImage();
        },
    });
};

const togglePin = (item) => {
    router.patch(route('intranet.announcements.pin', item.id), {}, { preserveScroll: true });
};

const deletePost = (item) => {
    if (!confirm(`¿Eliminar esta publicación?`)) return;
    router.delete(route('intranet.announcements.destroy', item.id), { preserveScroll: true });
};

const reactToPost = (post, reaction) => {
    router.post(route('intranet.announcements.react', post.id), { reaction }, { preserveScroll: true });
};

const submitComment = (post) => {
    const text = (commentDrafts.value[post.id] || '').trim();
    if (!text) return;
    router.post(
        route('intranet.comments.store', post.id),
        { body: text },
        {
            preserveScroll: true,
            onSuccess: () => {
                commentDrafts.value[post.id] = '';
            },
        }
    );
};

const deleteComment = (comment) => {
    router.delete(route('intranet.comments.destroy', comment.id), { preserveScroll: true });
};

const saveMyBirthday = () => {
    birthdayForm.patch(route('intranet.birthday.update'), {
        preserveScroll: true,
        onSuccess: () => {
            showBirthdayInput.value = false;
        },
    });
};

// === ACCIONES DOCUMENTOS / ENLACES / SOLICITUDES ===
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
    <Head title="Intranet Social" />

    <AuthenticatedLayout>
        <div class="space-y-5">
            <!-- Barra superior compacta de navegación social -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900">Intranet CINSDEI</h1>
                    <p class="text-xs sm:text-sm text-gray-500">Muro del equipo, cumpleaños, documentos y trámites internos.</p>
                </div>

                <div class="overflow-x-auto no-scrollbar">
                    <div class="inline-flex items-center gap-1 rounded-2xl border border-gray-200/80 bg-white p-1 shadow-theme-xs">
                        <button
                            v-for="t in [
                                { key: 'avisos', label: 'Muro', count: announcements.length },
                                { key: 'documentos', label: 'Documentos', count: documents.length },
                                { key: 'enlaces', label: 'Accesos', count: links.length },
                                { key: 'solicitudes', label: 'Solicitudes', count: pendingRequestsCount },
                                { key: 'directorio', label: 'Equipo', count: directory.length },
                            ]"
                            :key="t.key"
                            type="button"
                            @click="activeTab = t.key"
                            class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl px-3.5 py-2 text-xs font-semibold transition-all"
                            :class="activeTab === t.key ? 'bg-[#ECF3FF] text-[#465FFF] shadow-theme-xs' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'"
                        >
                            <span>{{ t.label }}</span>
                            <span
                                v-if="t.count > 0"
                                class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums"
                                :class="t.key === 'solicitudes' && pendingRequestsCount > 0 ? 'bg-amber-50 text-amber-700' : 'bg-gray-100 text-gray-600'"
                            >
                                {{ t.count }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ==================== TAB 1: MURO SOCIAL (3 COLUMNAS) ==================== -->
            <div v-if="activeTab === 'avisos'" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <!-- COLUMNA IZQUIERDA: Perfil, accesos rápidos y atajos -->
                <aside class="hidden lg:block lg:col-span-3 space-y-4 lg:sticky lg:top-4">
                    <!-- Tarjeta de perfil del colaborador -->
                    <div class="rounded-2xl border border-gray-200/80 bg-white overflow-hidden shadow-theme-xs">
                        <div class="h-14 bg-gradient-to-r from-[#3D52C4]/30 via-[#465FFF]/15 to-emerald-500/20 border-b border-gray-100"></div>
                        <div class="px-4 pb-4 -mt-7">
                            <div class="size-14 rounded-2xl border-2 border-white bg-[#ECF3FF] text-[#465FFF] flex items-center justify-center font-bold text-lg uppercase overflow-hidden shadow-theme-sm">
                                <img v-if="currentUser.foto_path" :src="'/storage/' + currentUser.foto_path" class="size-14 object-cover" :alt="currentUser.name" />
                                <span v-else>{{ (currentUser.name || 'U').charAt(0) }}</span>
                            </div>
                            <h2 class="mt-2.5 text-sm font-bold text-gray-900 truncate">{{ currentUser.name }}</h2>
                            <p class="text-xs text-gray-500 capitalize">{{ (currentUser.rol || 'Colaborador').replace(/_/g, ' ') }}</p>

                            <div class="mt-4 grid grid-cols-2 divide-x divide-gray-100 border-y border-gray-100 py-2.5 text-center">
                                <div>
                                    <span class="block text-sm font-bold text-gray-900 tabular-nums">{{ announcements.length }}</span>
                                    <span class="text-[11px] text-gray-500">Publicaciones</span>
                                </div>
                                <div>
                                    <span class="block text-sm font-bold text-gray-900 tabular-nums">{{ directory.length }}</span>
                                    <span class="text-[11px] text-gray-500">Equipo</span>
                                </div>
                            </div>

                            <div class="mt-3 flex flex-col gap-1.5">
                                <button
                                    type="button"
                                    @click="showRequestModal = true"
                                    class="w-full rounded-xl bg-[#465FFF] py-2 text-xs font-semibold text-white hover:bg-[#3641F5] transition-colors"
                                >
                                    + Nueva Solicitud
                                </button>
                                <Link
                                    :href="route('profile.edit')"
                                    class="w-full rounded-xl border border-gray-200 bg-white py-1.5 text-center text-xs font-medium text-gray-600 hover:bg-gray-50 transition-colors"
                                >
                                    Editar mi perfil
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Accesos rápidos en columna izquierda -->
                    <div class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-theme-xs space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Accesos Rápidos</h3>
                            <button type="button" @click="activeTab = 'enlaces'" class="text-xs font-semibold text-[#465FFF] hover:underline">Ver todos</button>
                        </div>
                        <div v-if="links.length === 0" class="text-xs text-gray-500">Sin enlaces agregados aún.</div>
                        <div v-else class="space-y-1.5">
                            <a
                                v-for="link in links.slice(0, 6)"
                                :key="link.id"
                                :href="link.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex items-center justify-between gap-2 rounded-xl px-2.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 transition-colors"
                            >
                                <span class="truncate">{{ link.title }}</span>
                                <svg class="size-3.5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </aside>

                <!-- COLUMNA CENTRAL: Banner cumpleaños hoy + Compositor social + Feed -->
                <main class="lg:col-span-6 space-y-4 min-w-0">
                    <!-- Banner especial de Cumpleaños de HOY -->
                    <div
                        v-if="todayBirthdays.length > 0"
                        class="rounded-2xl border border-purple-200 bg-purple-50 p-4 sm:p-5 shadow-theme-xs space-y-3"
                    >
                        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-purple-700">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.25v-1.5m0 1.5c-1.355 0-2.697.056-4.024.166C6.845 8.51 6 9.473 6 10.608v2.513m6-4.871c1.355 0 2.697.056 4.024.166C17.155 8.51 18 9.473 18 10.608v2.513M15 8.25v-1.5m-6 1.5v-1.5m12 9.75l-1.5.75a3.354 3.354 0 01-3 0 3.354 3.354 0 00-3 0 3.354 3.354 0 01-3 0 3.354 3.354 0 00-3 0 3.354 3.354 0 01-3 0L3 16.5m15-3.379a48.474 48.474 0 00-6-.371c-2.032 0-4.034.126-6 .371m12 0c.39.049.777.102 1.163.16 1.07.16 1.837 1.094 1.837 2.175v5.169c0 .621-.504 1.125-1.125 1.125H4.125A1.125 1.125 0 013 20.625v-5.17c0-1.08.768-2.014 1.837-2.174A47.78 47.78 0 016 13.12M12.265 3.11a.375.375 0 11-.53 0L12 2.845l.265.265zm-3 0a.375.375 0 11-.53 0L9 2.845l.265.265zm6 0a.375.375 0 11-.53 0L15 2.845l.265.265z" />
                            </svg>
                            <span>Hoy celebramos cumpleaños en el equipo</span>
                        </div>
                        <div class="space-y-2">
                            <div
                                v-for="b in todayBirthdays"
                                :key="b.id"
                                class="flex items-center justify-between gap-3 rounded-xl bg-white p-3 border border-purple-200/70"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="size-10 rounded-full bg-purple-50 text-purple-700 flex items-center justify-center font-bold text-sm uppercase overflow-hidden shrink-0">
                                        <img v-if="b.foto_path" :src="'/storage/' + b.foto_path" class="size-10 object-cover" :alt="b.name" />
                                        <span v-else>{{ (b.name || 'U').charAt(0) }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-900 truncate">{{ b.name }}</p>
                                        <p class="text-xs text-gray-500 truncate">{{ b.puesto || 'Colaborador CINSDEI' }} · Cumple hoy</p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    @click="startBirthdayWish(b)"
                                    class="shrink-0 rounded-xl bg-[#465FFF] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#3641F5] transition-colors"
                                >
                                    Felicitar en muro
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- COMPOSITOR SOCIAL EN LÍNEA -->
                    <form
                        ref="composerRef"
                        @submit.prevent="submitPost"
                        class="rounded-2xl border border-gray-200/80 bg-white p-4 sm:p-5 shadow-theme-xs space-y-3"
                    >
                        <div class="flex items-start gap-3">
                            <div class="size-10 rounded-xl border border-gray-200 bg-[#ECF3FF] text-[#465FFF] flex items-center justify-center font-bold text-sm uppercase overflow-hidden shrink-0">
                                <img v-if="currentUser.foto_path" :src="'/storage/' + currentUser.foto_path" class="size-10 object-cover" :alt="currentUser.name" />
                                <span v-else>{{ (currentUser.name || 'U').charAt(0) }}</span>
                            </div>

                            <div class="flex-1 min-w-0 space-y-2.5">
                                <!-- Selector rápido de tipo de publicación -->
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        v-for="opt in [
                                            { key: 'general', label: 'Publicación' },
                                            { key: 'cumpleanos', label: 'Cumpleaños' },
                                            { key: 'reconocimiento', label: 'Reconocimiento' },
                                            ...(canManage ? [
                                                { key: 'aviso', label: 'Aviso oficial' },
                                                { key: 'urgente', label: 'Urgente' },
                                                { key: 'evento', label: 'Evento' },
                                            ] : []),
                                        ]"
                                        :key="opt.key"
                                        type="button"
                                        @click="postForm.category = opt.key"
                                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold border transition-colors"
                                        :class="postForm.category === opt.key
                                            ? 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/30'
                                            : 'border-gray-200 text-gray-500 hover:bg-gray-50'"
                                    >
                                        {{ opt.label }}
                                    </button>
                                </div>

                                <!-- Selector de festejado / reconocido -->
                                <div v-if="postForm.category === 'cumpleanos' || postForm.category === 'reconocimiento'" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <select
                                        v-model="postForm.celebrated_user_id"
                                        class="h-9 w-full rounded-xl border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800"
                                    >
                                        <option value="">
                                            {{ postForm.category === 'cumpleanos' ? '¿A quién felicitas? (opcional)' : '¿A quién reconoces? (opcional)' }}
                                        </option>
                                        <option v-for="u in teamUsers" :key="u.id" :value="String(u.id)">{{ u.name }}</option>
                                    </select>
                                    <input
                                        v-model="postForm.title"
                                        type="text"
                                        maxlength="180"
                                        :placeholder="postForm.category === 'cumpleanos' ? 'Título (ej. Feliz cumpleaños)' : 'Título del reconocimiento'"
                                        class="h-9 w-full rounded-xl border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800"
                                    />
                                </div>

                                <input
                                    v-else-if="['aviso', 'urgente', 'politica', 'evento'].includes(postForm.category)"
                                    v-model="postForm.title"
                                    type="text"
                                    maxlength="180"
                                    placeholder="Título del comunicado..."
                                    class="h-9 w-full rounded-xl border border-gray-200 bg-gray-50 px-3 text-xs font-semibold text-gray-800"
                                />

                                <textarea
                                    v-model="postForm.body"
                                    rows="3"
                                    required
                                    :placeholder="postForm.category === 'cumpleanos'
                                        ? 'Escribe tu felicitación de cumpleaños...'
                                        : (postForm.category === 'reconocimiento'
                                            ? 'Reconoce el gran trabajo de un compañero...'
                                            : '¿Qué quieres compartir hoy con el equipo CINSDEI?')"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-[#465FFF] focus:bg-white focus:outline-none"
                                ></textarea>

                                <!-- Vista previa de imagen adjunta -->
                                <div v-if="composerImagePreview" class="relative inline-block">
                                    <img :src="composerImagePreview" class="max-h-52 rounded-xl border border-gray-200 object-cover" alt="Vista previa" />
                                    <button
                                        type="button"
                                        @click="clearPostImage"
                                        class="absolute top-2 right-2 size-7 rounded-full bg-gray-900/80 text-white text-sm font-bold flex items-center justify-center hover:bg-gray-900"
                                    >
                                        &times;
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Opciones y botón publicar -->
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-100">
                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                <label class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-2.5 py-1.5 font-medium text-gray-600 hover:bg-gray-50 cursor-pointer">
                                    <svg class="size-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21z" />
                                    </svg>
                                    <span>Foto</span>
                                    <input type="file" accept="image/*" class="hidden" @change="onPostImageChange" />
                                </label>

                                <label v-if="canManage" class="inline-flex items-center gap-1.5 text-gray-600 cursor-pointer">
                                    <input v-model="postForm.is_pinned" type="checkbox" class="rounded border-gray-300 text-[#465FFF]" />
                                    <span>Fijar</span>
                                </label>
                                <label v-if="canManage" class="inline-flex items-center gap-1.5 text-gray-600 cursor-pointer">
                                    <input v-model="postForm.notify_push" type="checkbox" class="rounded border-gray-300 text-[#465FFF]" />
                                    <span>Avisar en App</span>
                                </label>
                            </div>

                            <button
                                type="submit"
                                :disabled="postForm.processing || !postForm.body.trim()"
                                class="inline-flex h-9 items-center rounded-xl bg-[#465FFF] px-5 text-xs font-semibold text-white hover:bg-[#3641F5] disabled:opacity-50 transition-colors"
                            >
                                {{ postForm.processing ? 'Publicando...' : 'Publicar' }}
                            </button>
                        </div>
                    </form>

                    <!-- Filtros rápidos del muro -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-for="f in [
                                { key: 'todos', label: 'Todo el muro' },
                                { key: 'cumpleanos', label: 'Cumpleaños' },
                                { key: 'reconocimiento', label: 'Reconocimientos' },
                                { key: 'oficial', label: 'Avisos oficiales' },
                            ]"
                            :key="f.key"
                            type="button"
                            @click="feedFilter = f.key"
                            class="rounded-full px-3 py-1 text-xs font-semibold border transition-colors"
                            :class="feedFilter === f.key
                                ? 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/30'
                                : 'bg-white border-gray-200 text-gray-600 hover:bg-gray-50'"
                        >
                            {{ f.label }}
                        </button>
                    </div>

                    <!-- FEED DE PUBLICACIONES -->
                    <div v-if="filteredFeed.length === 0" class="rounded-2xl border border-dashed border-gray-200 bg-white p-10 text-center">
                        <p class="text-sm font-semibold text-gray-800">Aún no hay publicaciones aquí</p>
                        <p class="mt-1 text-xs text-gray-500">Comparte un mensaje, felicita un cumpleaños o publica el primer comunicado.</p>
                    </div>

                    <article
                        v-for="post in filteredFeed"
                        :key="post.id"
                        class="rounded-2xl border bg-white shadow-theme-xs overflow-hidden"
                        :class="post.is_pinned ? 'border-[#465FFF]/40' : (post.category === 'cumpleanos' ? 'border-purple-200' : 'border-gray-200/80')"
                    >
                        <!-- Cabecera del post -->
                        <div class="p-4 sm:p-5 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="size-10 rounded-full border border-gray-200 bg-[#ECF3FF] text-[#465FFF] flex items-center justify-center font-bold text-sm uppercase overflow-hidden shrink-0">
                                        <img v-if="post.user?.foto_path" :src="'/storage/' + post.user.foto_path" class="size-10 object-cover" :alt="post.user?.name" />
                                        <span v-else>{{ (post.user?.name || 'C').charAt(0) }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="text-sm font-bold text-gray-900 truncate">{{ post.user?.name || 'Equipo CINSDEI' }}</span>
                                            <span
                                                v-if="post.celebrated_user"
                                                class="text-xs font-medium text-gray-500"
                                            >
                                                {{ post.category === 'cumpleanos' ? 'felicitó a' : 'reconoció a' }}
                                                <strong class="text-gray-900">{{ post.celebrated_user.name }}</strong>
                                            </span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                            <span class="text-[11px] text-gray-500">{{ formatRelative(post.created_at) }}</span>
                                            <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold" :class="postCategoryMeta(post.category).cls">
                                                {{ postCategoryMeta(post.category).label }}
                                            </span>
                                            <span v-if="post.is_pinned" class="inline-flex rounded-full bg-[#ECF3FF] px-2 py-0.5 text-[10px] font-semibold text-[#465FFF]">
                                                Fijado
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div v-if="canManage || post.user_id === currentUserId" class="flex items-center gap-1 shrink-0">
                                    <button
                                        v-if="canManage"
                                        type="button"
                                        @click="togglePin(post)"
                                        class="rounded-lg px-2 py-1 text-[11px] font-medium text-gray-500 hover:bg-gray-100"
                                    >
                                        {{ post.is_pinned ? 'Desfijar' : 'Fijar' }}
                                    </button>
                                    <button
                                        type="button"
                                        @click="deletePost(post)"
                                        class="rounded-lg px-2 py-1 text-[11px] font-medium text-gray-400 hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        Eliminar
                                    </button>
                                </div>
                            </div>

                            <!-- Tarjeta destacada cuando es Cumpleaños o Reconocimiento con persona etiquetada -->
                            <div
                                v-if="(post.category === 'cumpleanos' || post.category === 'reconocimiento') && post.celebrated_user"
                                class="rounded-xl border p-3.5 flex items-center gap-3"
                                :class="post.category === 'cumpleanos' ? 'bg-purple-50 border-purple-200' : 'bg-emerald-50 border-emerald-200'"
                            >
                                <div class="size-12 rounded-full border-2 border-white bg-white flex items-center justify-center font-bold text-base uppercase overflow-hidden shrink-0">
                                    <img v-if="post.celebrated_user.foto_path" :src="'/storage/' + post.celebrated_user.foto_path" class="size-12 object-cover" :alt="post.celebrated_user.name" />
                                    <span v-else class="text-[#465FFF]">{{ post.celebrated_user.name.charAt(0) }}</span>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold uppercase tracking-wider" :class="post.category === 'cumpleanos' ? 'text-purple-700' : 'text-emerald-700'">
                                        {{ post.category === 'cumpleanos' ? 'Celebración de Cumpleaños' : 'Reconocimiento CINSDEI' }}
                                    </p>
                                    <p class="text-sm font-bold text-gray-900 truncate">{{ post.celebrated_user.name }}</p>
                                </div>
                            </div>

                            <!-- Título y cuerpo -->
                            <div class="space-y-1.5">
                                <h3
                                    v-if="post.title && post.title !== post.body.slice(0, post.title.length)"
                                    class="text-base font-semibold text-gray-900"
                                >
                                    {{ post.title }}
                                </h3>
                                <p class="whitespace-pre-line text-sm leading-6 text-gray-700">{{ post.body }}</p>
                            </div>

                            <!-- Imagen adjunta -->
                            <button
                                v-if="post.image_path"
                                type="button"
                                @click="previewModal = { title: post.title || 'Imagen', fileName: 'foto.jpg', url: '/storage/' + post.image_path, ext: 'jpg' }"
                                class="block w-full overflow-hidden rounded-xl border border-gray-200"
                            >
                                <img
                                    :src="'/storage/' + post.image_path"
                                    class="max-h-[420px] w-full object-cover hover:opacity-95 transition-opacity"
                                    :alt="post.title"
                                />
                            </button>

                            <!-- Barra de reacciones -->
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-100">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        v-for="r in reactionDefs"
                                        :key="r.key"
                                        type="button"
                                        @click="reactToPost(post, r.key)"
                                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-medium transition-colors"
                                        :class="myReaction(post) === r.key
                                            ? 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/30 font-semibold'
                                            : 'border-gray-200 text-gray-600 hover:bg-gray-50'"
                                    >
                                        <!-- Thumb up -->
                                        <svg v-if="r.key === 'like'" class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.633 10.5c.806 0 1.533-.446 2.031-1.08a9.041 9.041 0 012.861-2.4c.723-.384 1.35-.956 1.653-1.715a4.498 4.498 0 00.322-1.672V3a.75.75 0 01.75-.75A2.25 2.25 0 0116.5 4.5c0 1.152-.26 2.243-.723 3.218-.266.558.107 1.282.725 1.282h3.126c1.026 0 1.945.694 2.054 1.715.045.422.068.85.068 1.285a11.95 11.95 0 01-2.649 7.521c-.388.482-.987.729-1.605.729H13.48c-.483 0-.964-.078-1.423-.23l-3.114-1.04a4.501 4.501 0 00-1.423-.23H5.904M14.25 9h2.25M5.904 18.75c.083.205.173.405.27.602.197.4-.078.898-.523.898h-.908c-.889 0-1.713-.518-1.972-1.368a12 12 0 01-.521-3.507c0-1.553.295-3.036.831-4.398C3.387 10.203 4.167 9.75 5 9.75h1.053c.472 0 .745.556.5.96a8.958 8.958 0 00-1.302 4.665c0 1.194.232 2.333.654 3.375z" />
                                        </svg>
                                        <!-- Sparkles / Celebrate -->
                                        <svg v-else-if="r.key === 'celebrate'" class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z" />
                                        </svg>
                                        <!-- Heart -->
                                        <svg v-else-if="r.key === 'love'" class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                                        </svg>
                                        <!-- Star / Clap -->
                                        <svg v-else class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                                        </svg>
                                        <span>{{ r.label }}</span>
                                        <span v-if="reactionCount(post, r.key) > 0" class="font-bold tabular-nums">{{ reactionCount(post, r.key) }}</span>
                                    </button>
                                </div>

                                <span class="text-xs text-gray-500 tabular-nums">
                                    {{ (post.comments || []).length }} comentario(s)
                                </span>
                            </div>
                        </div>

                        <!-- Hilo de comentarios en línea -->
                        <div class="border-t border-gray-100 bg-gray-50/60 px-4 sm:px-5 py-3 space-y-2.5">
                            <div
                                v-for="c in (post.comments || [])"
                                :key="c.id"
                                class="flex items-start gap-2.5"
                            >
                                <div class="size-7 rounded-full bg-[#ECF3FF] text-[#465FFF] flex items-center justify-center text-[11px] font-bold uppercase overflow-hidden shrink-0 mt-0.5">
                                    <img v-if="c.user?.foto_path" :src="'/storage/' + c.user.foto_path" class="size-7 object-cover" :alt="c.user?.name" />
                                    <span v-else>{{ (c.user?.name || 'U').charAt(0) }}</span>
                                </div>
                                <div class="flex-1 min-w-0 rounded-xl bg-white border border-gray-200/70 px-3 py-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-semibold text-gray-900 truncate">{{ c.user?.name }}</span>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span class="text-[10px] text-gray-400">{{ formatRelative(c.created_at) }}</span>
                                            <button
                                                v-if="canManage || c.user_id === currentUserId"
                                                type="button"
                                                @click="deleteComment(c)"
                                                class="text-[10px] text-gray-400 hover:text-rose-600"
                                            >
                                                Borrar
                                            </button>
                                        </div>
                                    </div>
                                    <p class="mt-0.5 text-xs text-gray-700 whitespace-pre-line">{{ c.body }}</p>
                                </div>
                            </div>

                            <!-- Input nuevo comentario -->
                            <form @submit.prevent="submitComment(post)" class="flex items-center gap-2 pt-1">
                                <input
                                    v-model="commentDrafts[post.id]"
                                    type="text"
                                    maxlength="1200"
                                    :placeholder="post.category === 'cumpleanos' ? 'Escribe una felicitación...' : 'Escribe un comentario...'"
                                    class="h-9 flex-1 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 placeholder:text-gray-400"
                                />
                                <button
                                    type="submit"
                                    :disabled="!(commentDrafts[post.id] || '').trim()"
                                    class="inline-flex h-9 shrink-0 items-center rounded-xl bg-[#465FFF] px-3.5 text-xs font-semibold text-white hover:bg-[#3641F5] disabled:opacity-40 transition-colors"
                                >
                                    Comentar
                                </button>
                            </form>
                        </div>
                    </article>
                </main>

                <!-- COLUMNA DERECHA: Cumpleaños del equipo, avisos fijados y miembros -->
                <aside class="lg:col-span-3 space-y-4 lg:sticky lg:top-4">
                    <!-- Widget de Cumpleaños -->
                    <div class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-theme-xs space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Cumpleaños del Equipo</h3>
                            <span class="rounded-full bg-purple-50 border border-purple-200 px-2 py-0.5 text-[10px] font-bold text-purple-700">
                                30 días
                            </span>
                        </div>

                        <div v-if="todayBirthdays.length === 0 && upcomingBirthdays.length === 0" class="text-xs text-gray-500">
                            No hay cumpleaños registrados en los próximos 30 días.
                        </div>

                        <div v-else class="space-y-2.5">
                            <div
                                v-for="b in [...todayBirthdays, ...upcomingBirthdays]"
                                :key="b.id"
                                class="flex items-center justify-between gap-2"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="size-8 rounded-full bg-purple-50 text-purple-700 flex items-center justify-center text-xs font-bold uppercase overflow-hidden shrink-0">
                                        <img v-if="b.foto_path" :src="'/storage/' + b.foto_path" class="size-8 object-cover" :alt="b.name" />
                                        <span v-else>{{ (b.name || 'U').charAt(0) }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-gray-900 truncate">{{ b.name }}</p>
                                        <p class="text-[11px] text-gray-500">
                                            {{ formatBirthdayLabel(b.day, b.month) }}
                                            · <strong :class="b.days_until === 0 ? 'text-purple-700' : ''">{{ b.days_until === 0 ? 'HOY' : `en ${b.days_until}d` }}</strong>
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    @click="startBirthdayWish(b)"
                                    class="shrink-0 rounded-lg bg-[#ECF3FF] px-2 py-1 text-[11px] font-semibold text-[#465FFF] hover:opacity-90"
                                >
                                    Felicitar
                                </button>
                            </div>
                        </div>

                        <!-- Registrar mi propio cumpleaños rápido -->
                        <div class="pt-2 border-t border-gray-100">
                            <button
                                v-if="!showBirthdayInput"
                                type="button"
                                @click="showBirthdayInput = true"
                                class="text-xs font-semibold text-[#465FFF] hover:underline"
                            >
                                {{ currentUser.fecha_nacimiento ? 'Actualizar mi cumpleaños' : '+ Agregar mi fecha de cumpleaños' }}
                            </button>
                            <form v-else @submit.prevent="saveMyBirthday" class="space-y-2">
                                <label class="block text-[11px] font-medium text-gray-500">Tu fecha de nacimiento:</label>
                                <div class="flex items-center gap-1.5">
                                    <input v-model="birthdayForm.fecha_nacimiento" type="date" required class="h-8 flex-1 rounded-lg border border-gray-200 px-2 text-xs" />
                                    <button type="submit" :disabled="birthdayForm.processing" class="h-8 rounded-lg bg-[#465FFF] px-2.5 text-xs font-semibold text-white">OK</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Widget Avisos fijados -->
                    <div v-if="pinnedPosts.length > 0" class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-theme-xs space-y-2.5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Avisos Fijados</h3>
                        <div v-for="p in pinnedPosts" :key="p.id" class="border-l-2 border-[#465FFF] pl-2.5 py-0.5">
                            <p class="text-xs font-semibold text-gray-900 line-clamp-2">{{ p.title }}</p>
                            <p class="text-[11px] text-gray-500">{{ formatDateShort(p.created_at) }}</p>
                        </div>
                    </div>

                    <!-- Widget Equipo activo -->
                    <div class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-theme-xs space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Equipo CINSDEI</h3>
                            <button type="button" @click="activeTab = 'directorio'" class="text-xs font-semibold text-[#465FFF] hover:underline">Directorio</button>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="m in directory.slice(0, 12)"
                                :key="m.key"
                                type="button"
                                @click="activeTab = 'directorio'"
                                :title="m.name"
                                class="size-8 rounded-full border border-gray-200 bg-[#ECF3FF] text-[#465FFF] flex items-center justify-center text-xs font-bold uppercase overflow-hidden"
                            >
                                <img v-if="m.foto_path" :src="'/storage/' + m.foto_path" class="size-8 object-cover" :alt="m.name" />
                                <span v-else>{{ (m.name || 'U').charAt(0) }}</span>
                            </button>
                        </div>
                    </div>
                </aside>
            </div>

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
                                <button v-if="canManage" type="button" @click="deleteLink(link)" class="text-xs text-gray-400 hover:text-rose-600">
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
                                    <span class="text-xs text-gray-500">{{ req.user?.name }} · {{ formatDateShort(req.created_at) }}</span>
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
                            <a v-if="member.email" :href="'mailto:' + member.email" class="block text-xs font-medium text-[#465FFF] hover:underline truncate">
                                {{ member.email }}
                            </a>
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                <span v-if="member.hora_entrada" class="text-[11px] font-mono text-gray-500">Entrada: {{ member.hora_entrada }}</span>
                                <button
                                    v-if="member.user_id && member.user_id !== currentUserId"
                                    type="button"
                                    @click="startBirthdayWish({ id: member.user_id, name: member.name })"
                                    class="text-[11px] font-semibold text-[#465FFF] hover:underline"
                                >
                                    Felicitar en muro
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- ==================== MODALES ==================== -->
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
