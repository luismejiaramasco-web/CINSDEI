<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ClientSatCredentialsCard from '@/Components/ClientSatCredentialsCard.vue';
import { uploadBankContractsChunked } from '@/utils/chunkedBankContractUpload';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    client: Object,
    sat_credentials: Object,
});

const form = useForm({ 
    content: '', 
    file: null 
});

const showCalendar = ref(false);
const fileInput = ref(null); 
const activeMobileTab = ref('expediente'); 

const googleMapsQuery = computed(() => {
    const c = props.client;
    const parts = [
        c.calle,
        c.numero_ext ? `#${c.numero_ext}` : null,
        c.colonia,
        c.municipio,
        c.estado,
        c.cp ? `CP ${c.cp}` : null
    ].filter(Boolean);
    
    return parts.join(', ');
});

const googleMapsUrl = computed(() => {
    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(googleMapsQuery.value)}`;
});

const googleMapsEmbedUrl = computed(() => {
    return `https://maps.google.com/maps?q=${encodeURIComponent(googleMapsQuery.value)}&t=&z=15&ie=UTF8&iwloc=B&output=embed`;
});

// Lógica Calendario
const currentDate = ref(new Date());
const selectedDate = ref(null);
const year = computed(() => currentDate.value.getFullYear());
const month = computed(() => currentDate.value.getMonth());
const monthNames = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];
const calendarDays = computed(() => {
    const daysInMonth = new Date(year.value, month.value + 1, 0).getDate();
    const firstDayOfWeek = new Date(year.value, month.value, 1).getDay();
    let days = [];
    for (let i = 0; i < firstDayOfWeek; i++) days.push(null);
    for (let i = 1; i <= daysInMonth; i++) days.push(new Date(year.value, month.value, i));
    return days;
});
const prevMonth = () => currentDate.value = new Date(year.value, month.value - 1, 1);
const nextMonth = () => currentDate.value = new Date(year.value, month.value + 1, 1);

const toLocalISO = (date) => {
    if (!date) return '';
    const d = new Date(date);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const hasNotes = (date) => {
    if (!date) return false;
    const dateStr = toLocalISO(date);
    const inComments = (props.client.comments || []).some(comment => toLocalISO(comment.created_at) === dateStr);
    const inLogs = (props.client.activity_logs || []).some(log => toLocalISO(log.created_at) === dateStr);
    return inComments || inLogs;
};
const selectDay = (date) => {
    if (!date) return;
    if (selectedDate.value && date.getTime() === selectedDate.value.getTime()) {
        selectedDate.value = null; 
    } else {
        selectedDate.value = date;
    }
};

const triggerFileInput = () => fileInput.value.click();
const handleFileChange = (e) => { if (e.target.files[0]) form.file = e.target.files[0]; };
const removeFile = () => { form.file = null; if (fileInput.value) fileInput.value.value = null; };

const submitComment = () => {
    form.post(route('clients.comments.store', props.client.id), {
        onSuccess: () => {
            form.reset();
            removeFile(); 
            selectedDate.value = null; 
        },
        preserveScroll: true
    });
};

const bitacoraFilter = ref('todo'); // 'todo' | 'movimientos' | 'notas'

const filteredTimeline = computed(() => {
    const selStr = selectedDate.value ? toLocalISO(selectedDate.value) : null;
    const items = [];

    if (bitacoraFilter.value !== 'movimientos') {
        (props.client.comments || []).forEach((c) => {
            if (!selStr || toLocalISO(c.created_at) === selStr) {
                items.push({ kind: 'comment', sortTs: new Date(c.created_at).getTime(), data: c });
            }
        });
    }

    if (bitacoraFilter.value !== 'notas') {
        (props.client.activity_logs || []).forEach((l) => {
            // Las notas manuales ya se muestran completas en comments
            if (l.action === 'comentar') return;
            if (!selStr || toLocalISO(l.created_at) === selStr) {
                items.push({ kind: 'log', sortTs: new Date(l.created_at).getTime(), data: l });
            }
        });
    }

    return items.sort((a, b) => b.sortTs - a.sortTs);
});

const formatDate = (dateString) => {
    if (!dateString) return '';
    return new Intl.DateTimeFormat('es-MX', { 
        day: 'numeric', 
        month: 'short', 
        hour: '2-digit', 
        minute: '2-digit',
        hour12: true 
    }).format(new Date(dateString));
};
const formatJustDate = (date) => {
    if(!date) return '';
    return new Intl.DateTimeFormat('es-MX', { 
        weekday: 'short',
        day: 'numeric', 
        month: 'short',
        year: 'numeric'
    }).format(date);
};
const getInitials = (name) => name ? name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase() : '??';
const isImage = (path) => {
    if (!path) return false;
    const ext = path.split('.').pop().toLowerCase();
    return ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext);
};
const getFileUrl = (path) => `/storage/${path}`;

const processingSummary = ref(false);
const refreshSummary = () => {
    processingSummary.value = true;
    form.post(route('clients.summary.generate', props.client.id), {
        preserveScroll: true,
        onFinish: () => {
            processingSummary.value = false;
        }
    });
};
const copied = ref(false);
const copyToClipboard = async () => {
    try {
        await navigator.clipboard.writeText(googleMapsUrl.value);
        copied.value = true;
        setTimeout(() => copied.value = false, 2000);
    } catch (err) {
        console.error('Error al copiar: ', err);
    }
};

const renderCommentText = (text) => {
    if (!text) return '';
    const escaped = text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
    const urlRegex = /(https?:\/\/[^\s]+)/g;
    return escaped.replace(urlRegex, (url) => {
        return `<a href="${url}" target="_blank" rel="noopener noreferrer" class="text-[#465FFF] font-semibold underline underline-offset-2 hover:text-[#3641F5] break-all">${url}</a>`;
    });
};

// === EXPEDIENTE MENSUAL DE DOCUMENTOS ===
const nowDoc = new Date();
const initialDocPeriod = (() => {
    const docs = props.client.documents || [];
    const curY = nowDoc.getFullYear();
    const curM = nowDoc.getMonth() + 1;
    const hasCurrent = docs.some(d => Number(d.year) === curY && Number(d.month) === curM);
    if (hasCurrent || docs.length === 0) {
        return { year: curY, month: curM };
    }
    // Si el mes actual está vacío, abrir en el mes más reciente con documentos cargados
    const sorted = [...docs].sort((a, b) => (Number(b.year) * 100 + Number(b.month)) - (Number(a.year) * 100 + Number(a.month)));
    return { year: Number(sorted[0].year), month: Number(sorted[0].month) };
})();
const selectedDocYear = ref(initialDocPeriod.year);
const selectedDocMonth = ref(initialDocPeriod.month);
const uploadingDocType = ref(null);

const catalogDocumentTypes = [
    { key: 'datos_bancarios', label: 'Datos Bancarios (Carátula)', desc: 'Carátula de cuenta bancaria y CLABE' },
    { key: 'opinion_cumplimiento', label: 'Opinión de Cumplimiento', desc: 'Opinión positiva del SAT (32-D)' },
    { key: 'padron_proveedores', label: 'Padrón de Proveedores', desc: 'Registro en padrón o cédula' },
    { key: 'comprobante_domicilio', label: 'Comprobante de Domicilio', desc: 'Comprobante no mayor a 3 meses' },
    { key: 'ine', label: 'INE / Identificación', desc: 'Identificación oficial vigente' },
    { key: 'hoja_membretada', label: 'Hoja Membretada (PDF)', desc: 'Formato u hoja oficial membretada en PDF' },
    { key: 'hoja_membretada_docx', label: 'Hoja Membretada (Word)', desc: 'Formato editable en Word (.docx)' },
    { key: 'tarjeta_presentacion', label: 'Tarjeta de Presentación', desc: 'Tarjeta de contacto institucional' },
    { key: 'constancia_fiscal', label: 'Constancia Situación Fiscal', desc: 'Cédula fiscal actualizada del SAT' },
];

const availableDocYears = computed(() => {
    const currentY = nowDoc.getFullYear();
    const years = [currentY + 1, currentY, currentY - 1, currentY - 2];
    const docYears = (props.client.documents || []).map(d => Number(d.year));
    return Array.from(new Set([...years, ...docYears])).sort((a, b) => b - a);
});

const docsForSelectedPeriod = computed(() => {
    return (props.client.documents || []).filter(d => 
        Number(d.year) === Number(selectedDocYear.value) && 
        Number(d.month) === Number(selectedDocMonth.value)
    );
});

const getDocForType = (typeKey) => {
    return docsForSelectedPeriod.value.find(d => d.document_type === typeKey);
};

const hasDocsInMonth = (m) => {
    return (props.client.documents || []).some(d => 
        Number(d.year) === Number(selectedDocYear.value) && Number(d.month) === Number(m)
    );
};

const formatDocSize = (bytes) => {
    if (!bytes) return '';
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};

const selectedDocIds = ref([]);

watch([selectedDocYear, selectedDocMonth, docsForSelectedPeriod], () => {
    const currentPeriodIds = docsForSelectedPeriod.value.map(d => d.id);
    selectedDocIds.value = selectedDocIds.value.filter(id => currentPeriodIds.includes(id));
});

const isAllDocsSelected = computed(() => {
    if (docsForSelectedPeriod.value.length === 0) return false;
    return docsForSelectedPeriod.value.every(d => selectedDocIds.value.includes(d.id));
});

const isExpedienteCompleto = computed(() => {
    return docsForSelectedPeriod.value.length >= catalogDocumentTypes.length;
});

const toggleSelectAllDocs = () => {
    if (isAllDocsSelected.value) {
        selectedDocIds.value = [];
    } else {
        selectedDocIds.value = docsForSelectedPeriod.value.map(d => d.id);
    }
};

const toggleDocSelection = (docId) => {
    const idx = selectedDocIds.value.indexOf(docId);
    if (idx > -1) {
        selectedDocIds.value.splice(idx, 1);
    } else {
        selectedDocIds.value.push(docId);
    }
};

const downloadZipUrl = computed(() => {
    const params = new URLSearchParams();
    params.set('year', selectedDocYear.value);
    params.set('month', selectedDocMonth.value);
    if (selectedDocIds.value.length > 0) {
        params.set('ids', selectedDocIds.value.join(','));
    }
    return route('clients.documents.zip', props.client.id) + '?' + params.toString();
});

const handleDocUpload = (event, docTypeKey, docTitle) => {
    const file = event.target.files[0];
    if (!file) return;

    uploadingDocType.value = docTypeKey;
    const formData = new FormData();
    formData.append('document_type', docTypeKey);
    formData.append('title', docTitle);
    formData.append('year', selectedDocYear.value);
    formData.append('month', selectedDocMonth.value);
    formData.append('file', file);

    router.post(route('clients.documents.store', props.client.id), formData, {
        preserveScroll: true,
        forceFormData: true,
        onFinish: () => {
            uploadingDocType.value = null;
            if (event.target) event.target.value = '';
        }
    });
};

const handleDeleteDoc = (doc) => {
    if (!confirm(`¿Eliminar ${doc.title || doc.file_name} del expediente?`)) {
        return;
    }
    router.delete(route('clients.documents.destroy', [props.client.id, doc.id]), {
        preserveScroll: true
    });
};

// === CONTRATOS POR BANCO (SUBIDA DIRECTA Y VISOR PDF/WORD) ===
const uploadingBankIdx = ref(null);
const bankUploadProgress = ref(0);
const bankContractError = ref('');
const contractViewer = ref(null);

// === VERIFICACIÓN DE ACCESO BANCA (IMAGEN -> LISTA PARA DEPOSITAR) ===
const uploadingVerifBankIdx = ref(null);
const bankVerifError = ref('');
const verifImageViewer = ref(null); // { url, banco, producto, uploaded_at, verified_by }

const handleBankVerificationUpload = async (event, bankIndex) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;

    bankVerifError.value = '';
    uploadingVerifBankIdx.value = bankIndex;
    const formData = new FormData();
    formData.append('image', file);

    try {
        await window.axios.post(
            route('clients.bancos.verificacion.store', { client: props.client.id, bankIndex }),
            formData
        );
        router.reload({ only: ['client'], preserveScroll: true });
    } catch (err) {
        bankVerifError.value = err?.response?.data?.message || err?.response?.data?.error || 'No se pudo subir la imagen de verificación.';
    } finally {
        uploadingVerifBankIdx.value = null;
    }
};

const handleDeleteBankVerification = async (bankIndex) => {
    if (!confirm('¿Eliminar la imagen de verificación de acceso a banca de este banco?')) return;
    bankVerifError.value = '';
    try {
        await window.axios.delete(
            route('clients.bancos.verificacion.destroy', { client: props.client.id, bankIndex })
        );
        router.reload({ only: ['client'], preserveScroll: true });
    } catch (err) {
        bankVerifError.value = err?.response?.data?.error || 'No se pudo eliminar la verificación.';
    }
};

const getBankContractUrl = (bankIndex, contractIndex, download = false) => {
    const base = route('clients.bancos.contratos.view', {
        client: props.client.id,
        bankIndex,
        contractIndex,
    });
    return download ? `${base}?download=1` : base;
};

const openBankContractViewer = (bankIndex, contractIndex, contrato) => {
    contractViewer.value = {
        name: contrato.name || 'Contrato',
        ext: (contrato.ext || '').toLowerCase(),
        viewUrl: getBankContractUrl(bankIndex, contractIndex, false),
        downloadUrl: getBankContractUrl(bankIndex, contractIndex, true),
    };
};

const handleBankContractUpload = async (event, bankIndex) => {
    const selected = Array.from(event.target.files || []);
    event.target.value = '';
    if (!selected.length) return;

    bankContractError.value = '';
    uploadingBankIdx.value = bankIndex;
    bankUploadProgress.value = 0;

    try {
        await uploadBankContractsChunked({
            url: route('clients.bancos.contratos.chunk', { client: props.client.id, bankIndex }),
            files: selected,
            onProgress: (pct) => {
                bankUploadProgress.value = pct;
            },
        });
        router.reload({ only: ['client'], preserveScroll: true });
    } catch (err) {
        const status = err?.response?.status;
        bankContractError.value = status === 413
            ? 'El servidor rechazó el bloque (413). Verifica que Nginx/PHP permitan al menos 20M.'
            : (err?.response?.data?.message || err?.response?.data?.error || 'No se pudo subir el contrato.');
    } finally {
        uploadingBankIdx.value = null;
        bankUploadProgress.value = 0;
    }
};

const handleDeleteBankContract = async (bankIndex, contractIndex, contrato) => {
    if (!confirm(`¿Eliminar el contrato "${contrato.name}" de este banco?`)) return;
    bankContractError.value = '';
    try {
        await window.axios.delete(
            route('clients.bancos.contratos.destroy', {
                client: props.client.id,
                bankIndex,
                contractIndex,
            })
        );
        router.reload({ only: ['client'], preserveScroll: true });
    } catch (err) {
        bankContractError.value = err?.response?.data?.error || 'No se pudo eliminar el contrato.';
    }
};
</script>

<template>
    <Head :title="client.razon_social" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header TailAdmin -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="size-11 sm:size-12 rounded-xl flex items-center justify-center font-bold text-base shadow-theme-xs shrink-0"
                        :class="client.tipo_persona === 'fisica' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-[#E8F8F0] text-[#12B76A]'">
                        <svg v-if="client.tipo_persona === 'fisica'" class="size-5 sm:size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <svg v-else class="size-5 sm:size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                            <h1 class="text-lg sm:text-2xl font-bold text-gray-800 tracking-tight break-words">{{ client.razon_social }}</h1>
                            <span v-if="client.clave" class="rounded-md bg-blue-50 px-2 py-0.5 text-[11px] sm:text-xs font-mono font-bold text-blue-700 border border-blue-200">
                                Clave: {{ client.clave }}
                            </span>
                            <span class="rounded-md bg-gray-100 px-2 py-0.5 text-[11px] sm:text-xs font-mono font-medium text-gray-600 border border-gray-200">
                                {{ client.rfc }}
                            </span>
                            <span v-if="client.curp" class="rounded-md bg-purple-50 px-2 py-0.5 text-[11px] sm:text-xs font-mono font-medium text-purple-700 border border-purple-200">
                                CURP: {{ client.curp }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5">{{ client.tipo_persona === 'fisica' ? 'Persona Física' : 'Persona Moral' }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 w-full sm:w-auto sm:flex sm:items-center">
                    <Link :href="route('clients.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 sm:px-4 py-2 sm:py-2.5 text-xs sm:text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 w-full sm:w-auto">
                        Volver
                    </Link>
                    <Link v-if="$page.props.auth.permissions?.includes('clients.edit')" :href="route('clients.edit', client.id)" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-3 sm:px-4 py-2 sm:py-2.5 text-xs sm:text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] w-full sm:w-auto">
                        Editar Afiliado
                    </Link>
                </div>
            </div>

            <!-- Segmented Control Tabs (Mobile Only) -->
            <div class="lg:hidden flex rounded-xl bg-gray-200/80 p-1 select-none gap-1">
                <button 
                    type="button"
                    @click="activeMobileTab = 'expediente'"
                    class="flex-1 py-2 text-xs font-bold rounded-lg transition-all flex items-center justify-center gap-1"
                    :class="activeMobileTab === 'expediente' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                >
                    <svg class="size-3.5" :class="activeMobileTab === 'expediente' ? 'text-[#12B76A]' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Expediente
                </button>
                <button 
                    type="button"
                    @click="activeMobileTab = 'bancos'"
                    class="flex-1 py-2 text-xs font-bold rounded-lg transition-all flex items-center justify-center gap-1"
                    :class="activeMobileTab === 'bancos' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                >
                    <svg class="size-3.5" :class="activeMobileTab === 'bancos' ? 'text-[#465FFF]' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                    Bancos
                    <span v-if="client.bancos?.length" class="px-1.5 py-0.2 rounded-full text-[10px] bg-[#ECF3FF] text-[#465FFF] font-bold">
                        {{ client.bancos.length }}
                    </span>
                </button>
                <button 
                    type="button"
                    @click="activeMobileTab = 'bitacora'"
                    class="flex-1 py-2 text-xs font-bold rounded-lg transition-all flex items-center justify-center gap-1"
                    :class="activeMobileTab === 'bitacora' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                >
                    <svg class="size-3.5" :class="activeMobileTab === 'bitacora' ? 'text-[#465FFF]' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                    </svg>
                    Bitácora
                    <span v-if="client.comments?.length" class="px-1.5 py-0.2 rounded-full text-[10px] bg-gray-100 text-gray-700 font-bold">
                        {{ client.comments.length }}
                    </span>
                </button>
            </div>

            <!-- Contenido Principal: Grid de 2 Columnas -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <!-- Columna Izquierda: Expediente Digital (5 columnas) -->
                <div 
                    class="lg:col-span-5 space-y-6"
                    :class="activeMobileTab === 'expediente' ? 'block' : 'hidden lg:block'"
                >
                    
                    <!-- EXPEDIENTE DE DOCUMENTOS MENSUAL CARD -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                    </svg>
                                    Expediente de Documentos
                                </h3>
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-[#ECF3FF] text-[#465FFF]">
                                    {{ docsForSelectedPeriod.length }} / {{ catalogDocumentTypes.length }} subidos
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                Gestión de documentos por mes y año (PDF, Word o imágenes).
                            </p>
                        </div>

                        <!-- SELECTOR DE AÑO Y MES (CARPETAS) -->
                        <div class="space-y-3 mb-5">
                            <!-- Fila Año y Selector Rápido -->
                            <div class="flex items-center justify-between gap-2">
                                <label class="text-xs font-medium text-gray-500">Año del Expediente:</label>
                                <select 
                                    v-model="selectedDocYear" 
                                    class="text-xs font-semibold text-gray-800 bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1 focus:ring-1 focus:ring-[#465FFF] focus:border-[#465FFF]"
                                >
                                    <option v-for="y in availableDocYears" :key="y" :value="y">{{ y }}</option>
                                </select>
                            </div>

                            <!-- Barra de Meses en Miniatura (Grid 6x2 o Scroll) -->
                            <div class="grid grid-cols-6 gap-1 sm:gap-1.5 p-1 bg-gray-50 rounded-xl border border-gray-100">
                                <button
                                    v-for="(mName, idx) in ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic']"
                                    :key="idx"
                                    type="button"
                                    @click="selectedDocMonth = idx + 1"
                                    class="py-1 text-[11px] font-semibold rounded-lg text-center transition-all relative"
                                    :class="selectedDocMonth === (idx + 1)
                                        ? 'bg-[#465FFF] text-white shadow-theme-xs' 
                                        : 'text-gray-600 hover:bg-white hover:text-gray-900'"
                                >
                                    {{ mName }}
                                    <!-- Indicador de que ese mes tiene documentos subidos -->
                                    <span 
                                        v-if="hasDocsInMonth(idx + 1) && selectedDocMonth !== (idx + 1)" 
                                        class="absolute top-0.5 right-0.5 size-1.5 rounded-full bg-[#12B76A]"
                                    ></span>
                                </button>
                            </div>

                            <!-- Banner de Carpeta Activa -->
                            <div class="flex items-center justify-between p-2.5 bg-gray-50/80 border border-gray-200/80 rounded-xl text-xs">
                                <span class="font-medium text-gray-700 flex items-center gap-1.5">
                                    <svg class="size-3.5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h4l2 2h4a2 2 0 012 2v1M5 19h14a2 2 0 002-2v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5a2 2 0 01-2 2z" />
                                    </svg>
                                    Carpeta: <strong>{{ monthNames[selectedDocMonth - 1] }} {{ selectedDocYear }}</strong>
                                </span>
                                <span class="text-[11px] text-gray-500">
                                    {{ docsForSelectedPeriod.length }} archivo(s)
                                </span>
                            </div>
                        </div>

                        <!-- BARRA DE SELECCIÓN Y DESCARGA EN ZIP CON RFC -->
                        <div v-if="docsForSelectedPeriod.length > 0" class="mb-4 p-3.5 bg-gradient-to-r from-[#ECF3FF] to-blue-50/50 border border-[#465FFF]/25 rounded-xl shadow-theme-xs space-y-2.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <label class="inline-flex items-center gap-2 cursor-pointer select-none text-xs font-semibold text-gray-800">
                                    <input 
                                        type="checkbox" 
                                        :checked="isAllDocsSelected" 
                                        @change="toggleSelectAllDocs"
                                        class="rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]/20 size-4 cursor-pointer"
                                    />
                                    <span>Seleccionar todos ({{ selectedDocIds.length }}/{{ docsForSelectedPeriod.length }})</span>
                                </label>

                                <span v-if="isExpedienteCompleto" class="inline-flex items-center gap-1 text-[11px] font-bold text-[#12B76A] bg-[#12B76A]/15 px-2.5 py-0.5 rounded-full border border-[#12B76A]/20">
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                    Expediente Completo
                                </span>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-2 border-t border-[#465FFF]/15">
                                <div class="text-[11px] text-gray-500">
                                    Nombre ZIP: <span class="font-mono font-bold text-gray-800 bg-white px-1.5 py-0.5 rounded border border-gray-200">{{ client.rfc }}_Expediente_{{ selectedDocYear }}_{{ String(selectedDocMonth).padStart(2, '0') }}.zip</span>
                                </div>

                                <a 
                                    :href="downloadZipUrl" 
                                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold text-white bg-[#465FFF] hover:bg-[#3641F5] shadow-theme-xs transition-colors shrink-0"
                                    :title="'Descargar ' + (selectedDocIds.length > 0 ? selectedDocIds.length + ' documento(s)' : 'todo el mes') + ' en formato ZIP'"
                                >
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    <span>Descargar ZIP {{ selectedDocIds.length > 0 ? `(${selectedDocIds.length})` : '(Todo el mes)' }}</span>
                                </a>
                            </div>
                        </div>

                        <!-- LISTA DE DOCUMENTOS CATALOGADOS -->
                        <div class="space-y-3">
                            <div 
                                v-for="item in catalogDocumentTypes" 
                                :key="item.key"
                                class="p-3 rounded-xl border transition-all"
                                :class="getDocForType(item.key) 
                                    ? 'border-[#12B76A]/30 bg-[#12B76A]/5' 
                                    : 'border-gray-200 bg-white hover:border-gray-300'"
                            >
                                <div class="flex items-start justify-between gap-2.5">
                                    <!-- Checkbox selector para ZIP cuando el archivo está cargado -->
                                    <div v-if="getDocForType(item.key)" class="pt-0.5 shrink-0">
                                        <input 
                                            type="checkbox" 
                                            :checked="selectedDocIds.includes(getDocForType(item.key).id)"
                                            @change="toggleDocSelection(getDocForType(item.key).id)"
                                            class="rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]/20 size-4 cursor-pointer"
                                            title="Seleccionar para descargar en ZIP"
                                        />
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs font-bold text-gray-800">{{ item.label }}</span>
                                            <span 
                                                v-if="getDocForType(item.key)"
                                                class="px-1.5 py-0.2 rounded-full text-[10px] font-semibold bg-[#12B76A]/15 text-[#12B76A]"
                                            >
                                                Cargado
                                            </span>
                                            <span 
                                                v-else
                                                class="px-1.5 py-0.2 rounded-full text-[10px] font-medium bg-gray-100 text-gray-500"
                                            >
                                                Pendiente
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-gray-400 mt-0.5 truncate">{{ item.desc }}</p>

                                        <!-- Detalles del archivo cargado -->
                                        <div v-if="getDocForType(item.key)" class="mt-2 text-[11px] text-gray-600 flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-gray-500 truncate max-w-[180px]">
                                                {{ getDocForType(item.key).file_name }}
                                            </span>
                                            <span class="text-gray-400">•</span>
                                            <span class="uppercase text-gray-500 font-semibold text-[10px]">
                                                {{ getDocForType(item.key).file_extension || 'FILE' }}
                                            </span>
                                            <span v-if="getDocForType(item.key).file_size" class="text-gray-400">
                                                ({{ formatDocSize(getDocForType(item.key).file_size) }})
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Acciones por documento -->
                                    <div class="shrink-0 flex items-center gap-1 mt-0.5">
                                        <!-- Documento Cargado: Ver, Reemplazar, Eliminar -->
                                        <template v-if="getDocForType(item.key)">
                                            <a 
                                                :href="'/storage/' + getDocForType(item.key).file_path" 
                                                target="_blank"
                                                class="p-1.5 rounded-lg text-gray-600 hover:text-[#465FFF] hover:bg-[#ECF3FF] transition-colors"
                                                title="Ver / Descargar"
                                            >
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                                </svg>
                                            </a>
                                            
                                            <!-- Botón Reemplazar -->
                                            <label 
                                                class="p-1.5 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 cursor-pointer transition-colors"
                                                title="Reemplazar archivo"
                                            >
                                                <input 
                                                    type="file" 
                                                    class="hidden" 
                                                    accept=".pdf,.doc,.docx,image/png,image/jpeg,image/webp,image/jpg" 
                                                    @change="handleDocUpload($event, item.key, item.label)" 
                                                    :disabled="uploadingDocType === item.key"
                                                />
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                                </svg>
                                            </label>

                                            <!-- Botón Eliminar -->
                                            <button 
                                                type="button" 
                                                @click="handleDeleteDoc(getDocForType(item.key))" 
                                                class="p-1.5 rounded-lg text-gray-400 hover:text-[#F04438] hover:bg-red-50 transition-colors"
                                                title="Eliminar archivo"
                                            >
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </template>

                                        <!-- Documento Pendiente: Botón Subir -->
                                        <template v-else>
                                            <label 
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-[#ECF3FF] hover:border-[#465FFF] hover:text-[#465FFF] cursor-pointer shadow-theme-xs transition-colors"
                                            >
                                                <input 
                                                    type="file" 
                                                    class="hidden" 
                                                    accept=".pdf,.doc,.docx,image/png,image/jpeg,image/webp,image/jpg" 
                                                    @change="handleDocUpload($event, item.key, item.label)" 
                                                    :disabled="uploadingDocType === item.key"
                                                />
                                                <svg v-if="uploadingDocType !== item.key" class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                                </svg>
                                                <span>{{ uploadingDocType === item.key ? 'Subiendo...' : 'Subir' }}</span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- FIEL y CSD (Credenciales SAT Privadas) -->
                    <ClientSatCredentialsCard
                        v-if="$page.props.auth.permissions?.includes('clients.sat_credentials') && sat_credentials"
                        :client-id="client.id"
                        :credentials="sat_credentials"
                        :compact="true"
                    />

                    <!-- Créditos Automotrices Anexados al Afiliado -->
                    <div
                        v-if="client.automotive_credits && client.automotive_credits.length > 0"
                        class="rounded-2xl border border-violet-200 bg-white p-5 md:p-6 shadow-theme-xs space-y-4"
                    >
                        <div class="border-b border-gray-100 pb-3 flex items-center justify-between gap-2">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-4 h-4 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l1.5-4.5A2 2 0 018.4 7h7.2a2 2 0 011.9 1.5L19 13m-14 0h14m-14 0v5a1 1 0 001 1h1a1 1 0 001-1v-1h8v1a1 1 0 001 1h1a1 1 0 001-1v-5M7.5 16h.01M16.5 16h.01" />
                                </svg>
                                Créditos Automotrices ({{ client.automotive_credits.length }})
                            </h3>
                            <Link
                                v-if="$page.props.auth.permissions?.includes('concentrados.creditos_automotrices')"
                                :href="route('concentrados.creditos-automotrices')"
                                class="text-xs font-semibold text-violet-700 hover:underline"
                            >
                                Ver reporte
                            </Link>
                        </div>

                        <div
                            v-for="credit in client.automotive_credits"
                            :key="credit.id"
                            class="rounded-xl border border-violet-100 bg-violet-50/40 p-4 space-y-3 text-xs"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="font-bold text-gray-900 text-sm">
                                        {{ credit.vehiculo_marca }} {{ credit.vehiculo_linea }}
                                        <span v-if="credit.vehiculo_modelo" class="text-gray-500 font-semibold">({{ credit.vehiculo_modelo }})</span>
                                    </p>
                                    <p v-if="credit.vehiculo_serie" class="font-mono text-[11px] text-gray-500 mt-0.5">
                                        Serie: {{ credit.vehiculo_serie }}
                                    </p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-violet-100 text-violet-800 font-semibold">
                                    {{ credit.plazo_meses }} meses
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 bg-white rounded-lg p-2.5 border border-violet-100">
                                <div>
                                    <span class="text-gray-400 block">Acreedor</span>
                                    <span class="font-semibold text-gray-800">{{ credit.acreedor }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-400 block">Inicio</span>
                                    <span class="font-semibold text-gray-800">{{ credit.fecha_inicio ? String(credit.fecha_inicio).slice(0, 10) : '-' }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-400 block">Monto Crédito</span>
                                    <span class="font-semibold text-gray-800">${{ Number(credit.monto_credito || 0).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-400 block">Total a Pagar</span>
                                    <span class="font-bold text-[#465FFF]">${{ Number(credit.monto_total_pagar || 0).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                                </div>
                            </div>

                            <div class="space-y-1">
                                <p class="font-semibold text-violet-800">{{ credit.fecha_pago_texto }}</p>
                                <div v-if="credit.pago_inicial_fecha" class="flex justify-between bg-amber-50 border border-amber-200 rounded px-2.5 py-1">
                                    <span>{{ credit.pago_inicial_concepto || 'Pago Inicial' }} ({{ String(credit.pago_inicial_fecha).slice(0, 10) }})</span>
                                    <strong>${{ Number(credit.pago_inicial_importe || 0).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</strong>
                                </div>
                                <div v-for="(tier, tIdx) in credit.pagos_detalle || []" :key="tIdx" class="flex justify-between bg-white border border-gray-200 rounded px-2.5 py-1">
                                    <span class="text-gray-700">{{ tier.etiqueta }}</span>
                                    <strong class="text-gray-900">${{ Number(tier.importe || 0).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</strong>
                                </div>
                            </div>

                            <div v-if="(credit.instituciones_pago || []).length" class="space-y-1">
                                <p class="font-semibold text-gray-600">Instituciones de Pago:</p>
                                <p v-for="(inst, iIdx) in credit.instituciones_pago" :key="iIdx" class="bg-white border border-gray-200 rounded px-2.5 py-1 text-gray-700">
                                    {{ inst }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Datos Fiscales Card -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                Información Fiscal y Padrón
                            </h3>
                        </div>
                        <dl class="space-y-3 text-sm">
                            <div v-if="client.clave">
                                <dt class="text-xs font-medium text-gray-400">Clave Padrón</dt>
                                <dd class="text-gray-800 font-semibold font-mono mt-0.5">{{ client.clave }}</dd>
                            </div>
                            <div v-if="client.curp">
                                <dt class="text-xs font-medium text-gray-400">CURP</dt>
                                <dd class="text-gray-800 font-medium font-mono mt-0.5">{{ client.curp }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-gray-400">Régimen Fiscal</dt>
                                <dd class="text-gray-800 font-medium mt-0.5">{{ client.regimen_fiscal || 'Sin régimen especificado' }}</dd>
                            </div>
                            <div v-if="client.especialidades">
                                <dt class="text-xs font-medium text-gray-400">Especialidades en Padrón de Proveedores</dt>
                                <dd class="text-gray-800 font-medium mt-0.5 text-xs whitespace-pre-line bg-gray-50 p-2.5 rounded-lg border border-gray-100">{{ client.especialidades }}</dd>
                            </div>
                            <div v-if="client.actividades_padron">
                                <dt class="text-xs font-medium text-gray-400">Actividades en Constancia de Situación Fiscal</dt>
                                <dd class="text-gray-800 font-medium mt-0.5 text-xs whitespace-pre-line bg-gray-50 p-2.5 rounded-lg border border-gray-100">{{ client.actividades_padron }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-gray-400">Constancia del SAT</dt>
                                <dd class="mt-1">
                                    <a v-if="client.constancia_path" :href="'/storage/' + client.constancia_path" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-[#ECF3FF] px-3 py-1.5 text-xs font-semibold text-[#465FFF] hover:bg-[#d8e6ff]">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                        Descargar Constancia (PDF)
                                    </a>
                                    <span v-else class="text-xs text-gray-400 italic">No cargada</span>
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Domicilio y Mapa Card -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                        <div class="border-b border-gray-100 pb-3 mb-4 flex items-center justify-between">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                Ubicación
                            </h3>
                            <div class="flex items-center gap-2">
                                <a 
                                    :href="googleMapsUrl" 
                                    target="_blank" 
                                    class="text-xs text-[#12B76A] hover:text-[#0e9a59] font-medium inline-flex items-center gap-1"
                                    title="Abrir en app de Mapas"
                                >
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                    <span>Abrir Mapa</span>
                                </a>
                                <button 
                                    type="button"
                                    @click="copyToClipboard" 
                                    class="text-xs text-[#465FFF] hover:text-[#3641F5] font-medium inline-flex items-center gap-1"
                                    title="Copiar enlace"
                                >
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" /></svg>
                                    <span>{{ copied ? 'Copiado' : 'Copiar' }}</span>
                                </button>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <p class="text-sm font-medium text-gray-800">
                                {{ client.calle }} <span v-if="client.numero_ext">#{{ client.numero_ext }}</span>
                            </p>
                            <p class="text-xs text-gray-500">Col. {{ client.colonia }}, CP {{ client.cp }}</p>
                            <p class="text-xs font-semibold text-gray-700 uppercase">{{ client.municipio }}, {{ client.estado }}</p>

                            <div class="rounded-xl overflow-hidden border border-gray-200 h-44 relative mt-3">
                                <iframe 
                                    width="100%" 
                                    height="100%" 
                                    frameborder="0" 
                                    style="border:0" 
                                    :src="googleMapsEmbedUrl" 
                                    allowfullscreen
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade">
                                </iframe>
                            </div>
                        </div>
                    </div>

                    <!-- Contactos Card -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                Contactos Clave
                            </h3>
                        </div>
                        <div v-if="client.contactos && client.contactos.length > 0" class="space-y-3">
                            <div v-for="(contact, idx) in client.contactos" :key="idx" class="rounded-xl border border-gray-100 bg-gray-50/75 p-3.5 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-semibold text-gray-800">{{ contact.nombre }}</span>
                                    <span class="text-[11px] font-medium text-gray-500">{{ contact.puesto || 'Contacto' }}</span>
                                </div>
                                <div v-if="contact.email">
                                    <a :href="'mailto:' + contact.email" class="text-xs text-gray-600 hover:text-[#465FFF] flex items-center gap-1.5 truncate">
                                        <svg class="size-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                        {{ contact.email }}
                                    </a>
                                </div>
                                <div v-if="contact.whatsapp || contact.telefono" class="flex flex-wrap items-center gap-2 pt-0.5">
                                    <a 
                                        v-if="contact.telefono" 
                                        :href="'tel:' + contact.telefono" 
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-gray-200 text-xs text-gray-700 hover:text-[#465FFF] shadow-theme-xs font-medium"
                                    >
                                        <svg class="size-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                        {{ contact.telefono }}
                                    </a>
                                    <a 
                                        v-if="contact.whatsapp" 
                                        :href="'https://wa.me/52' + contact.whatsapp.replace(/\D/g, '')" 
                                        target="_blank" 
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#E8F8F0] border border-[#12B76A]/20 text-xs text-[#12B76A] hover:bg-[#d0f2df] shadow-theme-xs font-semibold"
                                    >
                                        WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>
                        <p v-else class="text-xs text-gray-400 italic">No hay contactos registrados.</p>
                    </div>

                </div>

                <!-- Columna Derecha: Cuentas Bancarias, Tarjetas y Créditos (7 columnas) -->
                <div 
                    class="lg:col-span-7"
                    :class="activeMobileTab === 'bancos' ? 'block' : 'hidden lg:block'"
                >
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                        <div class="border-b border-gray-100 pb-3 mb-4 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                    </svg>
                                    Cuentas Bancarias, Tarjetas y Créditos
                                </h3>
                                <span v-if="client.bancos?.length" class="text-xs font-semibold px-2 py-0.5 rounded-full bg-[#ECF3FF] text-[#465FFF]">
                                    {{ client.bancos.length }}
                                </span>
                            </div>
                            <Link :href="route('clients.edit', client.id)" class="text-xs font-semibold text-[#465FFF] hover:underline">
                                Gestionar
                            </Link>
                        </div>
                        <div v-if="client.bancos && client.bancos.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div
                                v-for="(b, idx) in client.bancos"
                                :key="idx"
                                class="rounded-xl border p-3.5 space-y-2 transition-colors"
                                :class="b.verificacion_banca?.path || b.lista_para_depositar ? 'border-emerald-300 bg-emerald-50/25' : 'border-gray-100 bg-gray-50/75'"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <div>
                                        <span class="text-xs font-bold text-gray-900 uppercase">{{ b.banco || 'BANCO NO ESPECIFICADO' }}</span>
                                        <span v-if="b.producto" class="block text-[11px] font-medium text-gray-600">{{ b.producto }}</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1">
                                        <span
                                            v-if="b.verificacion_banca?.path || b.lista_para_depositar"
                                            class="inline-flex items-center gap-1 text-[10px] bg-emerald-600 text-white font-bold px-2 py-0.5 rounded-full shadow-xs"
                                        >
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            Lista para depositar
                                        </span>
                                        <span v-if="b.abierta" class="text-[10px] bg-emerald-50 text-emerald-700 font-semibold px-2 py-0.5 rounded-full">Abierta</span>
                                        <span class="text-[10px] bg-blue-50 text-[#465FFF] font-semibold px-2 py-0.5 rounded-full uppercase">
                                            {{ b.categoria || (b.tiene_tdc ? 'tdc' : 'debito') }}
                                        </span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-1.5 text-xs text-gray-600">
                                    <div v-if="b.cuenta_clabe">
                                        <span class="font-medium text-gray-400">CLABE: </span>
                                        <span class="font-mono bg-white px-2 py-0.5 rounded border border-gray-200 text-[11px]">{{ b.cuenta_clabe }}</span>
                                    </div>
                                    <div v-if="b.numero_cuenta && b.numero_cuenta !== b.cuenta_clabe">
                                        <span class="font-medium text-gray-400">Cuenta: </span>
                                        <span class="font-mono bg-white px-2 py-0.5 rounded border border-gray-200 text-[11px]">{{ b.numero_cuenta }}</span>
                                    </div>
                                    <div v-if="b.saldo !== null && b.saldo !== undefined && b.saldo !== ''" class="bg-emerald-50/70 border border-emerald-200/70 rounded-lg px-2.5 py-1.5 flex items-center justify-between">
                                        <span class="text-[11px] font-medium text-emerald-800">Saldo Disponible</span>
                                        <span class="font-mono font-bold text-emerald-900">${{ Number(b.saldo).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</span>
                                    </div>
                                    <div v-if="b.usuario || b.password" class="flex flex-wrap gap-2 pt-0.5">
                                        <span v-if="b.usuario" class="font-mono bg-white px-2 py-0.5 rounded border border-gray-200 text-[11px]">Usr: {{ b.usuario }}</span>
                                        <span v-if="b.password" class="font-mono bg-white px-2 py-0.5 rounded border border-gray-200 text-[11px]">Pass: {{ b.password }}</span>
                                        <span v-if="b.nip_app" class="font-mono bg-white px-2 py-0.5 rounded border border-gray-200 text-[11px]">NIP: {{ b.nip_app }}</span>
                                        <span v-if="b.token_app" class="font-mono bg-white px-2 py-0.5 rounded border border-gray-200 text-[11px]">Token: {{ b.token_app }}</span>
                                    </div>
                                </div>

                                <div v-if="b.tiene_tdc || b.categoria === 'tdc' || b.categoria === 'credito'" class="pt-2 border-t border-gray-200/60 space-y-2">
                                    <div v-if="b.limite !== null || b.disponible !== null || b.adeudo_pago !== null || b.pago_minimo !== null" class="grid grid-cols-2 gap-1.5 text-[11px]">
                                        <div v-if="b.limite !== null && b.limite !== undefined" class="bg-white p-1.5 rounded border border-gray-200">
                                            <span class="text-gray-400 block">Límite</span>
                                            <span class="font-mono font-semibold text-gray-800">${{ Number(b.limite).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                                        </div>
                                        <div v-if="b.disponible !== null && b.disponible !== undefined" class="bg-white p-1.5 rounded border border-gray-200">
                                            <span class="text-gray-400 block">Disponible</span>
                                            <span class="font-mono font-semibold text-emerald-700">${{ Number(b.disponible).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                                        </div>
                                        <div v-if="b.adeudo_pago !== null && b.adeudo_pago !== undefined" class="bg-red-50/70 p-1.5 rounded border border-red-200/70">
                                            <span class="text-red-700 block">Adeudo / Pago</span>
                                            <span class="font-mono font-bold text-red-900">${{ Number(b.adeudo_pago).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                                        </div>
                                        <div v-if="b.pago_minimo !== null && b.pago_minimo !== undefined" class="bg-white p-1.5 rounded border border-gray-200">
                                            <span class="text-gray-400 block">Mínimo</span>
                                            <span class="font-mono font-semibold text-gray-800">${{ Number(b.pago_minimo).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                                        </div>
                                    </div>
                                    <div v-if="b.fecha_corte || b.fecha_pago" class="grid grid-cols-2 gap-2 text-xs">
                                        <div class="bg-amber-50 p-2 rounded-lg border border-amber-200/60">
                                            <span class="text-[10px] text-amber-700 font-medium block">Corte:</span>
                                            <span class="font-bold text-amber-900">{{ b.fecha_corte_exacta || ('Día ' + (b.fecha_corte || 'N/A')) }}</span>
                                        </div>
                                        <div class="bg-red-50 p-2 rounded-lg border border-red-200/60">
                                            <span class="text-[10px] text-red-700 font-medium block">Pago:</span>
                                            <span class="font-bold text-red-900">{{ b.fecha_pago_exacta || ('Día ' + (b.fecha_pago || 'N/A')) }}</span>
                                        </div>
                                    </div>
                                </div>

                                <details v-if="b.tarjeta_fisica || b.tarjeta_digital || b.banca_linea || b.cliente_banco || b.sucursal || b.observaciones" class="pt-1.5 border-t border-gray-200/60">
                                    <summary class="cursor-pointer text-[11px] font-semibold text-[#465FFF] select-none">
                                        Ver tarjetas y detalles
                                    </summary>
                                    <div class="mt-2 space-y-1.5 text-[11px] text-gray-600">
                                        <div v-if="b.cliente_banco || b.sucursal || b.fecha_apertura" class="flex flex-wrap gap-2">
                                            <span v-if="b.cliente_banco">Cliente: <strong class="font-mono">{{ b.cliente_banco }}</strong></span>
                                            <span v-if="b.sucursal">Suc: <strong class="font-mono">{{ b.sucursal }}</strong></span>
                                            <span v-if="b.fecha_apertura">Apertura: <strong>{{ b.fecha_apertura }}</strong></span>
                                        </div>
                                        <div v-if="b.tarjeta_fisica" class="bg-white p-2 rounded border border-gray-200 font-mono">
                                            <span class="font-sans font-semibold text-gray-500 block mb-0.5">Tarjeta Física:</span>
                                            <div>{{ b.tarjeta_fisica.numero || '-' }}</div>
                                            <div class="text-[10px] text-gray-500">
                                                Vig: {{ b.tarjeta_fisica.vigencia || '-' }} | CVV: {{ b.tarjeta_fisica.cvv || '-' }} | NIP: {{ b.tarjeta_fisica.nip || '-' }}
                                            </div>
                                        </div>
                                        <div v-if="b.tarjeta_digital" class="bg-white p-2 rounded border border-gray-200 font-mono">
                                            <span class="font-sans font-semibold text-gray-500 block mb-0.5">Tarjeta Digital:</span>
                                            <div>{{ b.tarjeta_digital.numero || '-' }}</div>
                                            <div class="text-[10px] text-gray-500">
                                                Vig: {{ b.tarjeta_digital.vigencia || '-' }} | CVV: {{ b.tarjeta_digital.cvv || '-' }} | NIP: {{ b.tarjeta_digital.nip || '-' }}
                                            </div>
                                        </div>
                                        <div v-if="b.banca_linea && Object.keys(b.banca_linea).length > 0" class="bg-white p-2 rounded border border-gray-200">
                                            <span class="font-semibold text-gray-500 block mb-0.5">Banca en Línea:</span>
                                            <div v-for="(val, key) in b.banca_linea" :key="key" class="flex justify-between gap-2 text-[10px]">
                                                <span class="text-gray-400 capitalize">{{ String(key).replace(/_/g, ' ') }}:</span>
                                                <span class="font-mono text-gray-800">{{ val }}</span>
                                            </div>
                                        </div>
                                        <div v-if="b.observaciones" class="text-gray-500 italic">{{ b.observaciones }}</div>
                                    </div>
                                </details>

                                <!-- Verificación de Acceso Banca (Imagen -> Lista para depositar) -->
                                <div class="pt-2 border-t border-gray-200/70 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-bold text-gray-700 flex items-center gap-1.5">
                                            <svg
                                                class="w-3.5 h-3.5"
                                                :class="b.verificacion_banca?.path ? 'text-emerald-600' : 'text-gray-400'"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                stroke-width="2.2"
                                            >
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            Verificación de acceso banca
                                        </span>
                                        <label
                                            v-if="$page.props.auth.permissions?.includes('clients.edit')"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] font-semibold bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-50 cursor-pointer transition-colors"
                                            :class="uploadingVerifBankIdx === idx ? 'opacity-60 pointer-events-none' : ''"
                                        >
                                            <input
                                                type="file"
                                                class="hidden"
                                                accept="image/jpeg,image/png,image/webp,image/*"
                                                :disabled="uploadingVerifBankIdx === idx"
                                                @change="handleBankVerificationUpload($event, idx)"
                                            />
                                            <span>{{ uploadingVerifBankIdx === idx ? 'Subiendo...' : (b.verificacion_banca?.path ? 'Cambiar imagen' : '+ Subir imagen') }}</span>
                                        </label>
                                    </div>

                                    <div
                                        v-if="b.verificacion_banca?.path"
                                        class="flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-white p-2"
                                    >
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <button
                                                type="button"
                                                @click="verifImageViewer = { url: '/storage/' + b.verificacion_banca.path, banco: b.banco, producto: b.producto, uploaded_at: b.verificacion_banca.uploaded_at, verified_by: b.verificacion_banca.verified_by }"
                                                class="h-10 w-10 rounded-md overflow-hidden border border-emerald-200 shrink-0 bg-gray-100 hover:opacity-85 transition-opacity"
                                                title="Ver imagen de verificación"
                                            >
                                                <img :src="'/storage/' + b.verificacion_banca.path" class="h-full w-full object-cover" alt="Verificación banca" />
                                            </button>
                                            <div class="min-w-0">
                                                <p class="text-[11px] font-bold text-emerald-700 flex items-center gap-1">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                    Lista para depositar
                                                </p>
                                                <p class="text-[10px] text-gray-400 truncate">
                                                    {{ b.verificacion_banca.uploaded_at || '' }}
                                                    <span v-if="b.verificacion_banca.verified_by"> · {{ b.verificacion_banca.verified_by }}</span>
                                                </p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <button
                                                type="button"
                                                @click="verifImageViewer = { url: '/storage/' + b.verificacion_banca.path, banco: b.banco, producto: b.producto, uploaded_at: b.verificacion_banca.uploaded_at, verified_by: b.verificacion_banca.verified_by }"
                                                class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[11px] font-semibold hover:bg-emerald-100"
                                            >
                                                Ver
                                            </button>
                                            <button
                                                v-if="$page.props.auth.permissions?.includes('clients.edit')"
                                                type="button"
                                                @click="handleDeleteBankVerification(idx)"
                                                class="px-1.5 py-0.5 rounded text-rose-500 text-[11px] hover:bg-rose-50"
                                                title="Quitar verificación"
                                            >
                                                ×
                                            </button>
                                        </div>
                                    </div>
                                    <p v-else class="text-[11px] text-gray-400 italic">
                                        Pendiente: sube la captura de acceso a la banca para marcarla lista para depositar.
                                    </p>
                                </div>

                                <!-- Contratos del Banco (PDF / Word pesados) -->
                                <div class="pt-2 border-t border-gray-200/70 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-bold text-gray-700 flex items-center gap-1">
                                            Contratos (PDF / Word)
                                            <span v-if="b.contratos?.length" class="px-1.5 py-0.2 rounded-full text-[10px] bg-[#ECF3FF] text-[#465FFF]">
                                                {{ b.contratos.length }}
                                            </span>
                                        </span>
                                        <label
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] font-semibold bg-white border border-[#465FFF]/30 text-[#465FFF] hover:bg-[#ECF3FF] cursor-pointer transition-colors"
                                            :class="uploadingBankIdx === idx ? 'opacity-60 pointer-events-none' : ''"
                                        >
                                            <input
                                                type="file"
                                                class="hidden"
                                                accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                                multiple
                                                :disabled="uploadingBankIdx === idx"
                                                @change="handleBankContractUpload($event, idx)"
                                            />
                                            <span>{{ uploadingBankIdx === idx ? `Subiendo ${bankUploadProgress}%` : '+ Subir Contrato' }}</span>
                                        </label>
                                    </div>

                                    <div v-if="uploadingBankIdx === idx" class="w-full h-1.5 rounded-full bg-gray-200 overflow-hidden">
                                        <div class="h-full bg-[#465FFF] transition-all duration-200" :style="{ width: `${bankUploadProgress}%` }"></div>
                                    </div>

                                    <div v-if="b.contratos && b.contratos.length > 0" class="space-y-1.5">
                                        <div
                                            v-for="(contrato, cIdx) in b.contratos"
                                            :key="contrato.path || cIdx"
                                            class="flex items-center justify-between gap-1.5 bg-white rounded-lg border border-gray-200 px-2.5 py-1.5 text-[11px]"
                                        >
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <span
                                                    class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase shrink-0"
                                                    :class="(contrato.ext || '').toLowerCase() === 'pdf' ? 'bg-rose-100 text-rose-700' : 'bg-blue-100 text-blue-700'"
                                                >
                                                    {{ contrato.ext || 'DOC' }}
                                                </span>
                                                <span class="truncate text-gray-800 font-medium" :title="contrato.name">{{ contrato.name }}</span>
                                                <span v-if="contrato.size" class="text-[10px] text-gray-400 shrink-0">({{ formatDocSize(contrato.size) }})</span>
                                            </div>
                                            <div class="flex items-center gap-1 shrink-0">
                                                <button
                                                    type="button"
                                                    @click="openBankContractViewer(idx, cIdx, contrato)"
                                                    class="px-2 py-0.5 rounded bg-[#ECF3FF] text-[#465FFF] font-semibold hover:bg-[#DDE9FF]"
                                                >
                                                    Ver
                                                </button>
                                                <a
                                                    :href="getBankContractUrl(idx, cIdx, true)"
                                                    class="px-1.5 py-0.5 rounded border border-gray-200 text-gray-600 hover:bg-gray-50"
                                                    title="Descargar contrato"
                                                >
                                                    Desc.
                                                </a>
                                                <button
                                                    type="button"
                                                    @click="handleDeleteBankContract(idx, cIdx, contrato)"
                                                    class="px-1.5 py-0.5 rounded text-rose-500 hover:bg-rose-50"
                                                    title="Eliminar contrato"
                                                >
                                                    ×
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <p v-else class="text-[11px] text-gray-400 italic">Sin contratos cargados.</p>
                                </div>
                            </div>
                        </div>
                        <p v-if="bankContractError" class="mt-3 text-xs text-rose-600 font-medium">{{ bankContractError }}</p>
                        <p v-if="bankVerifError" class="mt-2 text-xs text-rose-600 font-medium">{{ bankVerifError }}</p>
                        <p v-else-if="!client.bancos || client.bancos.length === 0" class="text-xs text-gray-400 italic">No hay cuentas bancarias registradas.</p>
                    </div>
                </div>

            </div>

            <!-- Bloque Inferior Ancho Completo: Bitácora de Actividad -->
            <div 
                class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs flex-col"
                :class="activeMobileTab === 'bitacora' ? 'flex' : 'hidden lg:flex'"
            >
                    <!-- Encabezado Bitácora -->
                    <div class="p-3.5 sm:p-5 border-b border-gray-100 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                </svg>
                                Bitácora de Actividad
                            </h3>
                            <span v-if="selectedDate" class="inline-flex items-center gap-1 rounded-full bg-[#ECF3FF] px-2.5 py-0.5 text-xs font-semibold text-[#465FFF]">
                                {{ formatJustDate(selectedDate) }}
                                <button @click="selectedDate = null" class="hover:text-red-600 font-bold ml-1">✕</button>
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5 text-[11px] font-semibold">
                                <button
                                    v-for="tab in [{k:'todo',l:'Todo'},{k:'movimientos',l:'Movimientos'},{k:'notas',l:'Notas'}]"
                                    :key="tab.k"
                                    type="button"
                                    @click="bitacoraFilter = tab.k"
                                    class="px-2.5 py-1 rounded-md transition-colors"
                                    :class="bitacoraFilter === tab.k ? 'bg-white text-[#465FFF] shadow-xs' : 'text-gray-600 hover:text-gray-900'"
                                >
                                    {{ tab.l }}
                                </button>
                            </div>
                            <button @click="showCalendar = true" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                                <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                Filtrar por Fecha
                            </button>
                        </div>
                    </div>

                    <!-- Resumen IA opcional -->
                    <div v-if="client.ai_summary" class="p-3.5 sm:p-5 border-b border-gray-100 bg-[#F9FAFB]">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-[#465FFF] flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                                Resumen con IA
                            </span>
                            <button @click="refreshSummary" :disabled="processingSummary" class="text-xs text-gray-400 hover:text-[#465FFF] disabled:opacity-50">
                                <span v-if="processingSummary">Actualizando...</span>
                                <span v-else>Actualizar</span>
                            </button>
                        </div>
                        <p class="text-xs text-gray-600 leading-relaxed whitespace-pre-line">{{ client.ai_summary }}</p>
                    </div>

                    <!-- Lista Combinada: Movimientos Automáticos + Comentarios -->
                    <div class="flex-1 p-3.5 sm:p-5 space-y-3.5 overflow-y-auto max-h-[55vh] sm:max-h-[520px] lg:max-h-[600px] no-scrollbar">
                        <div v-if="filteredTimeline.length === 0" class="py-12 text-center">
                            <svg class="w-12 h-12 text-gray-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                            </svg>
                            <p class="text-sm font-medium text-gray-500">No hay actividad registrada.</p>
                        </div>

                        <template v-for="entry in filteredTimeline" :key="entry.kind + '-' + entry.data.id">
                            <!-- Movimiento automático del sistema -->
                            <div v-if="entry.kind === 'log'" class="flex gap-2.5 sm:gap-3">
                                <div class="size-8 sm:size-9 rounded-full bg-blue-50 border border-blue-200 flex items-center justify-center text-[11px] font-bold text-[#465FFF] shrink-0 overflow-hidden mt-0.5">
                                    <img v-if="entry.data.user?.foto_path" :src="'/storage/' + entry.data.user.foto_path" class="h-full w-full object-cover" />
                                    <span v-else>{{ getInitials(entry.data.user_name) }}</span>
                                </div>
                                <div class="flex-1 min-w-0 rounded-xl bg-blue-50/40 px-3.5 py-2.5 border border-blue-100 space-y-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="text-xs font-bold text-gray-900 truncate">{{ entry.data.user_name }}</span>
                                            <span class="px-1.5 py-0.2 rounded bg-white border border-blue-200 text-[10px] font-semibold text-[#465FFF]">
                                                {{ entry.data.module }}
                                            </span>
                                            <span class="px-1.5 py-0.2 rounded bg-gray-100 text-[10px] font-semibold uppercase text-gray-600">
                                                {{ entry.data.action }}
                                            </span>
                                        </div>
                                        <span class="text-[11px] text-gray-400 font-medium shrink-0">{{ formatDate(entry.data.created_at) }}</span>
                                    </div>
                                    <p class="text-xs text-gray-800 leading-snug">{{ entry.data.description }}</p>
                                </div>
                            </div>

                            <!-- Nota manual -->
                            <div v-else class="flex gap-2.5 sm:gap-3">
                                <div class="size-8 sm:size-9 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-xs font-semibold text-gray-700 shrink-0 overflow-hidden mt-0.5">
                                    <img v-if="entry.data.user?.foto_path" :src="'/storage/' + entry.data.user.foto_path" class="h-full w-full object-cover" />
                                    <span v-else>{{ getInitials(entry.data.user?.name) }}</span>
                                </div>
                                <div class="flex-1 min-w-0 rounded-2xl bg-gray-50/80 p-3 sm:p-4 border border-gray-200/80 space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs sm:text-sm font-bold text-gray-900 truncate">{{ entry.data.user?.name }}</span>
                                        <span class="text-[11px] text-gray-400 font-medium shrink-0">{{ formatDate(entry.data.created_at) }}</span>
                                    </div>
                                    <div class="text-xs sm:text-sm text-gray-800 leading-relaxed whitespace-pre-wrap break-words" v-html="renderCommentText(entry.data.content)"></div>
                                    <div v-if="entry.data.file_path" class="mt-2.5 pt-1">
                                        <img v-if="isImage(entry.data.file_path)" :src="getFileUrl(entry.data.file_path)" class="max-w-full sm:max-w-xs rounded-xl border border-gray-200 shadow-theme-xs cursor-pointer hover:opacity-95" onclick="window.open(this.src)" />
                                        <a v-else :href="getFileUrl(entry.data.file_path)" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-white border border-gray-200 px-3 py-1.5 text-xs font-medium text-[#465FFF] shadow-theme-xs hover:bg-gray-50">
                                            <svg class="size-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                            Descargar archivo adjunto
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Input / Formulario de Envío Ergonómico -->
                    <div class="p-3 sm:p-4 border-t border-gray-100 bg-gray-50/40 rounded-b-2xl">
                        <div v-if="form.file" class="flex items-center justify-between bg-[#ECF3FF] px-3 py-1.5 rounded-lg mb-2 text-xs text-[#465FFF]">
                            <div class="flex items-center gap-1.5 truncate">
                                <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                </svg>
                                <span class="truncate">{{ form.file.name }}</span>
                            </div>
                            <button type="button" @click="removeFile" class="text-gray-400 hover:text-red-500 font-bold ml-2">✕</button>
                        </div>

                        <form @submit.prevent="submitComment" class="space-y-2.5">
                            <input type="file" ref="fileInput" @change="handleFileChange" class="hidden" accept="image/*,.pdf,.doc,.docx">
                            
                            <textarea 
                                v-model="form.content" 
                                rows="2" 
                                placeholder="Escribe un comentario, nota o llamada con el cliente..." 
                                class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 placeholder:text-gray-400 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10 resize-none transition-all"
                                required
                            ></textarea>

                            <div class="flex items-center justify-between gap-2">
                                <button 
                                    type="button" 
                                    @click="triggerFileInput" 
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 shadow-theme-xs transition-colors" 
                                    title="Adjuntar archivo o imagen"
                                >
                                    <svg class="size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                    </svg>
                                    <span>Adjuntar</span>
                                </button>

                                <button 
                                    type="submit" 
                                    :disabled="!form.content && !form.file" 
                                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#465FFF] px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50 transition-colors"
                                >
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                    </svg>
                                    <span>Publicar Nota</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        <!-- Modal Calendario -->
        <Teleport to="body">
            <div v-if="showCalendar" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm">
                <div class="bg-white rounded-2xl shadow-theme-lg border border-gray-200 max-w-sm w-full p-6">
                    <div class="flex justify-between items-center mb-4">
                        <span class="text-xs font-semibold text-gray-500 uppercase">{{ monthNames[month] }} {{ year }}</span>
                        <div class="flex items-center gap-1">
                            <button @click="prevMonth" class="p-1 text-gray-500 hover:text-gray-800 rounded">‹</button>
                            <button @click="nextMonth" class="p-1 text-gray-500 hover:text-gray-800 rounded">›</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-7 gap-1 text-center text-xs">
                        <span v-for="d in ['D','L','M','M','J','V','S']" :key="d" class="font-semibold text-gray-400 py-1">{{ d }}</span>
                        <div v-for="(date, i) in calendarDays" :key="i" class="p-1">
                            <button v-if="date" @click="selectDay(date)" class="w-8 h-8 rounded-lg flex items-center justify-center text-xs transition-colors"
                                :class="[
                                    selectedDate && date.getTime() === selectedDate.getTime() ? 'bg-[#465FFF] text-white font-bold' : 'hover:bg-gray-100 text-gray-700',
                                    hasNotes(date) && (!selectedDate || date.getTime() !== selectedDate.getTime()) ? 'border border-[#465FFF] text-[#465FFF] font-semibold' : ''
                                ]">
                                {{ date.getDate() }}
                            </button>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100 flex justify-end">
                        <button @click="showCalendar = false" class="text-xs font-semibold text-gray-600 hover:text-gray-800">
                            Cerrar
                        </button>
                    </div>
                </div>
            </div>

            <!-- Visor Modal de Imagen de Verificación de Acceso Banca -->
            <div
                v-if="verifImageViewer"
                class="fixed inset-0 z-[105] flex items-center justify-center p-4 bg-gray-900/75 backdrop-blur-xs"
                @click.self="verifImageViewer = null"
            >
                <div class="w-full max-w-2xl rounded-2xl bg-white border border-gray-200 shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                    <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between gap-3 bg-emerald-50/70">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-emerald-700 flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                Verificación de acceso banca · Lista para depositar
                            </p>
                            <h3 class="text-sm font-bold text-gray-900 truncate">
                                {{ verifImageViewer.banco }} <span v-if="verifImageViewer.producto">— {{ verifImageViewer.producto }}</span>
                            </h3>
                        </div>
                        <button
                            type="button"
                            @click="verifImageViewer = null"
                            class="px-2.5 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-bold text-gray-600 hover:bg-gray-100"
                        >
                            Cerrar
                        </button>
                    </div>
                    <div class="flex-1 overflow-auto bg-gray-950/5 p-4 flex items-center justify-center">
                        <img :src="verifImageViewer.url" class="max-h-[70vh] w-auto rounded-lg shadow-sm border border-gray-200" alt="Verificación de acceso banca" />
                    </div>
                    <div v-if="verifImageViewer.uploaded_at || verifImageViewer.verified_by" class="px-4 py-2.5 border-t border-gray-100 text-xs text-gray-500 flex justify-between">
                        <span>Verificado: {{ verifImageViewer.uploaded_at || '-' }}</span>
                        <span v-if="verifImageViewer.verified_by">Por: {{ verifImageViewer.verified_by }}</span>
                    </div>
                </div>
            </div>

            <!-- Visor Modal de Contratos PDF / Word -->
            <div
                v-if="contractViewer"
                class="fixed inset-0 z-[100] flex items-center justify-center p-2 sm:p-4 bg-gray-900/70 backdrop-blur-xs"
                @click.self="contractViewer = null"
            >
                <div class="w-full max-w-5xl h-[90vh] rounded-2xl bg-white border border-gray-200 shadow-2xl flex flex-col overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between gap-3 bg-gray-50">
                        <div class="flex items-center gap-2 min-w-0">
                            <span
                                class="px-2 py-0.5 rounded text-[10px] font-bold uppercase shrink-0"
                                :class="contractViewer.ext === 'pdf' ? 'bg-rose-100 text-rose-700' : 'bg-blue-100 text-blue-700'"
                            >
                                {{ contractViewer.ext || 'DOC' }}
                            </span>
                            <h3 class="text-sm font-bold text-gray-900 truncate">{{ contractViewer.name }}</h3>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a
                                :href="contractViewer.viewUrl"
                                target="_blank"
                                class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-100"
                            >
                                Abrir en pestaña
                            </a>
                            <a
                                :href="contractViewer.downloadUrl"
                                class="px-3 py-1.5 rounded-lg bg-[#465FFF] text-xs font-semibold text-white hover:bg-[#3641F5]"
                            >
                                Descargar
                            </a>
                            <button
                                type="button"
                                @click="contractViewer = null"
                                class="px-2.5 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-bold text-gray-600 hover:bg-gray-100"
                            >
                                Cerrar
                            </button>
                        </div>
                    </div>
                    <div class="flex-1 bg-gray-100">
                        <iframe :src="contractViewer.viewUrl" class="w-full h-full border-0"></iframe>
                    </div>
                </div>
            </div>
        </Teleport>
    </AuthenticatedLayout>
</template>
