<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ClientSatCredentialsCard from '@/Components/ClientSatCredentialsCard.vue';
import OnlyOfficeModal from '@/Components/OnlyOfficeModal.vue';
import { uploadBankContractsChunked } from '@/utils/chunkedBankContractUpload';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    client: Object,
    sat_credentials: Object,
});

// === NAVEGACIÓN PRINCIPAL DE PESTAÑAS ===
const initialTab = (() => {
    if (typeof window !== 'undefined') {
        const t = new URLSearchParams(window.location.search).get('tab');
        if (['expediente', 'bancos', 'datos', 'bitacora'].includes(t)) return t;
    }
    return 'expediente';
})();
const activeTab = ref(initialTab);

// === BITÁCORA Y CALENDARIO ===
const form = useForm({
    content: '',
    file: null,
});
const showCalendar = ref(false);
const fileInput = ref(null);
const bitacoraFilter = ref('todo'); // 'todo' | 'movimientos' | 'notas'

const googleMapsQuery = computed(() => {
    const c = props.client;
    return [
        c.calle,
        c.numero_ext ? `#${c.numero_ext}` : null,
        c.colonia,
        c.municipio,
        c.estado,
        c.cp ? `CP ${c.cp}` : null,
    ].filter(Boolean).join(', ');
});

const googleMapsUrl = computed(() => `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(googleMapsQuery.value)}`);
const googleMapsEmbedUrl = computed(() => `https://maps.google.com/maps?q=${encodeURIComponent(googleMapsQuery.value)}&t=&z=15&ie=UTF8&iwloc=B&output=embed`);

const currentDate = ref(new Date());
const selectedDate = ref(null);
const year = computed(() => currentDate.value.getFullYear());
const month = computed(() => currentDate.value.getMonth());
const monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
const shortMonths = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

const calendarDays = computed(() => {
    const daysInMonth = new Date(year.value, month.value + 1, 0).getDate();
    const firstDayOfWeek = new Date(year.value, month.value, 1).getDay();
    const days = [];
    for (let i = 0; i < firstDayOfWeek; i++) days.push(null);
    for (let i = 1; i <= daysInMonth; i++) days.push(new Date(year.value, month.value, i));
    return days;
});
const prevMonth = () => { currentDate.value = new Date(year.value, month.value - 1, 1); };
const nextMonth = () => { currentDate.value = new Date(year.value, month.value + 1, 1); };

const toLocalISO = (date) => {
    if (!date) return '';
    const d = new Date(date);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const hasNotes = (date) => {
    if (!date) return false;
    const dateStr = toLocalISO(date);
    const inComments = (props.client.comments || []).some((c) => toLocalISO(c.created_at) === dateStr);
    const inLogs = (props.client.activity_logs || []).some((l) => toLocalISO(l.created_at) === dateStr);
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

const triggerFileInput = () => fileInput.value?.click();
const handleFileChange = (e) => { if (e.target.files?.[0]) form.file = e.target.files[0]; };
const removeFile = () => { form.file = null; if (fileInput.value) fileInput.value.value = null; };

const submitComment = () => {
    form.post(route('clients.comments.store', props.client.id), {
        onSuccess: () => {
            form.reset();
            removeFile();
            selectedDate.value = null;
        },
        preserveScroll: true,
    });
};

const totalActivityCount = computed(() => {
    const comments = (props.client.comments || []).length;
    const logs = (props.client.activity_logs || []).filter((l) => l.action !== 'comentar').length;
    return comments + logs;
});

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
        hour12: true,
    }).format(new Date(dateString));
};

const formatJustDate = (date) => {
    if (!date) return '';
    return new Intl.DateTimeFormat('es-MX', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(date);
};

const formatMoney = (val) => Number(val || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const getInitials = (name) => name ? name.split(' ').map((n) => n[0]).join('').substring(0, 2).toUpperCase() : '??';
const isImage = (path) => !!path && ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(path.split('.').pop().toLowerCase());
const getFileUrl = (path) => `/storage/${path}`;

const processingSummary = ref(false);
const refreshSummary = () => {
    processingSummary.value = true;
    form.post(route('clients.summary.generate', props.client.id), {
        preserveScroll: true,
        onFinish: () => { processingSummary.value = false; },
    });
};

const copied = ref(false);
const copyToClipboard = async () => {
    try {
        await navigator.clipboard.writeText(googleMapsUrl.value);
        copied.value = true;
        setTimeout(() => { copied.value = false; }, 2000);
    } catch {
        // Silencioso
    }
};

const copiedTextKey = ref('');
const copyValue = async (text, key) => {
    if (!text) return;
    try {
        await navigator.clipboard.writeText(String(text));
        copiedTextKey.value = key;
        setTimeout(() => { if (copiedTextKey.value === key) copiedTextKey.value = ''; }, 1800);
    } catch {
        // Silencioso
    }
};

const renderCommentText = (text) => {
    if (!text) return '';
    const escaped = text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
    return escaped.replace(/(https?:\/\/[^\s]+)/g, (url) => {
        return `<a href="${url}" target="_blank" rel="noopener noreferrer" class="text-[#465FFF] font-semibold underline underline-offset-2 hover:text-[#3641F5] break-all">${url}</a>`;
    });
};

// === EXPEDIENTE MENSUAL DE DOCUMENTOS ===
const nowDoc = new Date();
const initialDocPeriod = (() => {
    const docs = props.client.documents || [];
    const curY = nowDoc.getFullYear();
    const curM = nowDoc.getMonth() + 1;
    if (docs.some((d) => Number(d.year) === curY && Number(d.month) === curM) || docs.length === 0) {
        return { year: curY, month: curM };
    }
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
    const docYears = (props.client.documents || []).map((d) => Number(d.year));
    return Array.from(new Set([...years, ...docYears])).sort((a, b) => b - a);
});

const docsForSelectedPeriod = computed(() => {
    return (props.client.documents || []).filter((d) =>
        Number(d.year) === Number(selectedDocYear.value) &&
        Number(d.month) === Number(selectedDocMonth.value)
    );
});

const getDocForType = (typeKey) => docsForSelectedPeriod.value.find((d) => d.document_type === typeKey);

const hasDocsInMonth = (m) => (props.client.documents || []).some((d) =>
    Number(d.year) === Number(selectedDocYear.value) && Number(d.month) === Number(m)
);

const formatDocSize = (bytes) => {
    if (!bytes) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const selectedDocIds = ref([]);
watch([selectedDocYear, selectedDocMonth, docsForSelectedPeriod], () => {
    const currentPeriodIds = docsForSelectedPeriod.value.map((d) => d.id);
    selectedDocIds.value = selectedDocIds.value.filter((id) => currentPeriodIds.includes(id));
});

const isAllDocsSelected = computed(() => {
    if (docsForSelectedPeriod.value.length === 0) return false;
    return docsForSelectedPeriod.value.every((d) => selectedDocIds.value.includes(d.id));
});

const isExpedienteCompleto = computed(() => docsForSelectedPeriod.value.length >= catalogDocumentTypes.length);

const toggleSelectAllDocs = () => {
    selectedDocIds.value = isAllDocsSelected.value ? [] : docsForSelectedPeriod.value.map((d) => d.id);
};

const toggleDocSelection = (docId) => {
    const idx = selectedDocIds.value.indexOf(docId);
    if (idx > -1) selectedDocIds.value.splice(idx, 1);
    else selectedDocIds.value.push(docId);
};

const downloadZipUrl = computed(() => {
    const params = new URLSearchParams();
    params.set('year', selectedDocYear.value);
    params.set('month', selectedDocMonth.value);
    if (selectedDocIds.value.length > 0) params.set('ids', selectedDocIds.value.join(','));
    return `${route('clients.documents.zip', props.client.id)}?${params.toString()}`;
});

const countDocsInMonth = (m) => (props.client.documents || []).filter((d) =>
    Number(d.year) === Number(selectedDocYear.value) && Number(d.month) === Number(m)
).length;

const dragOverDocKey = ref(null);

const uploadDocFile = (file, docTypeKey, docTitle, inputEl = null) => {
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
            dragOverDocKey.value = null;
            if (inputEl) inputEl.value = '';
        },
    });
};

const handleDocUpload = (event, docTypeKey, docTitle) => {
    uploadDocFile(event.target.files?.[0], docTypeKey, docTitle, event.target);
};

const handleDocDrop = (event, docTypeKey, docTitle) => {
    dragOverDocKey.value = null;
    const file = event.dataTransfer?.files?.[0];
    if (file) uploadDocFile(file, docTypeKey, docTitle);
};

const docExtStyle = (doc) => {
    const ext = String(doc?.file_extension || doc?.file_name?.split('.').pop() || '').toLowerCase();
    if (ext === 'pdf') return { label: 'PDF', cls: 'bg-rose-50 text-rose-600 border-rose-100' };
    if (['doc', 'docx'].includes(ext)) return { label: ext.toUpperCase(), cls: 'bg-blue-50 text-blue-600 border-blue-100' };
    if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext)) return { label: 'IMG', cls: 'bg-indigo-50 text-indigo-600 border-indigo-100' };
    return { label: (ext || 'DOC').toUpperCase().slice(0, 4), cls: 'bg-gray-100 text-gray-600 border-gray-200' };
};

const isWordExt = (extOrDoc) => {
    const ext = typeof extOrDoc === 'string'
        ? extOrDoc.toLowerCase()
        : String(extOrDoc?.file_extension || extOrDoc?.file_name?.split('.').pop() || '').toLowerCase();
    return ['docx', 'doc', 'odt', 'rtf'].includes(ext);
};

const onlyOfficeEditor = ref({
    show: false,
    configUrl: '',
    title: '',
});

const openWordDocumentEditor = (doc, label) => {
    onlyOfficeEditor.value = {
        show: true,
        configUrl: route('onlyoffice.documents.config', doc.id),
        title: `${label || doc.title || 'Documento'} — ${doc.file_name || ''}`.trim(),
    };
};

const openWordContractEditor = (bankIndex, contractIndex, contrato) => {
    onlyOfficeEditor.value = {
        show: true,
        configUrl: route('onlyoffice.contracts.config', { client: props.client.id, bankIndex, contractIndex }),
        title: contrato?.name || 'Contrato Word',
    };
};

const closeOnlyOfficeEditor = () => {
    onlyOfficeEditor.value = { show: false, configUrl: '', title: '' };
    setTimeout(() => {
        router.reload({ only: ['client'], preserveScroll: true });
    }, 900);
};

const openDocPreview = (doc, label) => {
    const url = `/storage/${doc.file_path}`;
    const ext = String(doc.file_extension || doc.file_name?.split('.').pop() || '').toLowerCase();
    if (isWordExt(ext)) {
        openWordDocumentEditor(doc, label);
        return;
    }
    if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext)) {
        verifImageViewer.value = {
            url,
            banco: label || doc.title || 'Documento',
            producto: doc.file_name,
            uploaded_at: doc.created_at ? formatDate(doc.created_at) : null,
            verified_by: doc.user?.name || null,
        };
        return;
    }
    if (ext === 'pdf') {
        contractViewer.value = {
            name: `${label} — ${doc.file_name}`,
            ext: 'pdf',
            viewUrl: url,
            downloadUrl: url,
        };
        return;
    }
    window.open(url, '_blank', 'noopener');
};

const handleDeleteDoc = (doc) => {
    if (!confirm(`¿Eliminar ${doc.title || doc.file_name} del expediente?`)) return;
    router.delete(route('clients.documents.destroy', [props.client.id, doc.id]), { preserveScroll: true });
};

// === BANCOS: RESUMEN, FILTROS, ACORDEÓN LIMPIO, VERIFICACIÓN Y CONTRATOS ===
const bankSearch = ref('');
const bankFilter = ref('todas'); // 'todas' | 'listas' | 'debito' | 'tdc'
const expandedBanks = ref({});

const toggleBankExpand = (idx) => {
    expandedBanks.value[idx] = !expandedBanks.value[idx];
};

const isBankVerified = (b) => !!(b?.verificacion_banca?.path || b?.lista_para_depositar);
const isBankCredit = (b) => !!(b?.tiene_tdc || b?.categoria === 'tdc' || b?.categoria === 'credito');

const bankSummary = computed(() => {
    const list = props.client.bancos || [];
    let verified = 0;
    let totalSaldo = 0;
    let totalAdeudo = 0;
    let tdcCount = 0;
    let debitoCount = 0;

    list.forEach((b) => {
        if (isBankVerified(b)) verified++;
        if (isBankCredit(b)) tdcCount++;
        else debitoCount++;
        if (b.saldo !== null && b.saldo !== undefined && b.saldo !== '') totalSaldo += Number(b.saldo) || 0;
        if (b.adeudo_pago !== null && b.adeudo_pago !== undefined && b.adeudo_pago !== '') totalAdeudo += Number(b.adeudo_pago) || 0;
    });

    return { total: list.length, verified, totalSaldo, totalAdeudo, tdcCount, debitoCount };
});

// Conserva el índice original (origIdx) porque las rutas de contratos/verificación usan el índice real en client.bancos
const filteredBanks = computed(() => {
    const q = bankSearch.value.trim().toLowerCase();
    return (props.client.bancos || [])
        .map((bank, origIdx) => ({ bank, origIdx }))
        .filter(({ bank }) => {
            if (bankFilter.value === 'listas' && !isBankVerified(bank)) return false;
            if (bankFilter.value === 'tdc' && !isBankCredit(bank)) return false;
            if (bankFilter.value === 'debito' && isBankCredit(bank)) return false;
            if (q) {
                const hay = [bank.banco, bank.producto, bank.cuenta_clabe, bank.numero_cuenta, bank.categoria]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
});

const uploadingBankIdx = ref(null);
const bankUploadProgress = ref(0);
const bankContractError = ref('');
const contractViewer = ref(null);

const uploadingVerifBankIdx = ref(null);
const bankVerifError = ref('');
const verifImageViewer = ref(null);

const onGlobalKeydown = (e) => {
    if (e.key !== 'Escape') return;
    if (verifImageViewer.value) { verifImageViewer.value = null; return; }
    if (contractViewer.value) { contractViewer.value = null; return; }
    if (showCalendar.value) { showCalendar.value = false; }
};
onMounted(() => window.addEventListener('keydown', onGlobalKeydown));
onUnmounted(() => window.removeEventListener('keydown', onGlobalKeydown));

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
        await window.axios.delete(route('clients.bancos.verificacion.destroy', { client: props.client.id, bankIndex }));
        router.reload({ only: ['client'], preserveScroll: true });
    } catch (err) {
        bankVerifError.value = err?.response?.data?.error || 'No se pudo eliminar la verificación.';
    }
};

const getBankContractUrl = (bankIndex, contractIndex, download = false) => {
    const base = route('clients.bancos.contratos.view', { client: props.client.id, bankIndex, contractIndex });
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
            onProgress: (pct) => { bankUploadProgress.value = pct; },
        });
        expandedBanks.value[bankIndex] = true;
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
        await window.axios.delete(route('clients.bancos.contratos.destroy', { client: props.client.id, bankIndex, contractIndex }));
        router.reload({ only: ['client'], preserveScroll: true });
    } catch (err) {
        bankContractError.value = err?.response?.data?.error || 'No se pudo eliminar el contrato.';
    }
};

// === PULIDO VISUAL Y ACCESOS RÁPIDOS ===
const docStatusFilter = ref('todos'); // 'todos' | 'pendientes' | 'cargados'
const revealedSecrets = ref({});

const primaryContact = computed(() => (props.client.contactos || []).find((c) => c?.whatsapp || c?.telefono) || null);

const expedientePct = computed(() => {
    if (!catalogDocumentTypes.length) return 0;
    return Math.min(100, Math.round((docsForSelectedPeriod.value.length / catalogDocumentTypes.length) * 100));
});

const filteredDocumentTypes = computed(() => {
    return catalogDocumentTypes.filter((item) => {
        const hasDoc = !!getDocForType(item.key);
        if (docStatusFilter.value === 'pendientes') return !hasDoc;
        if (docStatusFilter.value === 'cargados') return hasDoc;
        return true;
    });
});

const allVisibleBanksExpanded = computed(() => {
    if (!filteredBanks.value.length) return false;
    return filteredBanks.value.every(({ origIdx }) => !!expandedBanks.value[origIdx]);
});

const toggleExpandAllBanks = () => {
    const next = !allVisibleBanksExpanded.value;
    filteredBanks.value.forEach(({ origIdx }) => {
        expandedBanks.value[origIdx] = next;
    });
};

const maskSecret = (val, bankIdx) => {
    if (!val) return '';
    return revealedSecrets.value[bankIdx] ? String(val) : '••••••';
};

const bankBrand = (rawName) => {
    const name = String(rawName || '').toUpperCase();
    if (name.includes('BBVA')) return { code: 'BB', cls: 'bg-[#004481]/10 text-[#004481] border-[#004481]/20' };
    if (name.includes('BANAMEX') || name.includes('CITIBANAMEX')) return { code: 'BX', cls: 'bg-[#056DAE]/10 text-[#056DAE] border-[#056DAE]/20' };
    if (name.includes('SANTANDER')) return { code: 'SA', cls: 'bg-[#EC0000]/10 text-[#C80000] border-[#EC0000]/20' };
    if (name.includes('BANORTE')) return { code: 'BN', cls: 'bg-[#EB0029]/10 text-[#C80022] border-[#EB0029]/20' };
    if (name.includes('HSBC')) return { code: 'HS', cls: 'bg-[#DB0011]/10 text-[#B8000E] border-[#DB0011]/20' };
    if (name.includes('SCOTIA')) return { code: 'SC', cls: 'bg-[#EC111A]/10 text-[#C40D14] border-[#EC111A]/20' };
    if (name.includes('INBURSA')) return { code: 'IN', cls: 'bg-[#003366]/10 text-[#003366] border-[#003366]/20' };
    if (name.includes('MERCADO')) return { code: 'MP', cls: 'bg-[#009EE3]/10 text-[#007BB5] border-[#009EE3]/25' };
    if (name.includes('NU ')) return { code: 'NU', cls: 'bg-[#820AD1]/10 text-[#7209B7] border-[#820AD1]/20' };
    if (name === 'NU') return { code: 'NU', cls: 'bg-[#820AD1]/10 text-[#7209B7] border-[#820AD1]/20' };
    if (name.includes('STORI')) return { code: 'ST', cls: 'bg-[#00A86B]/10 text-[#008755] border-[#00A86B]/20' };
    if (name.includes('PLATA')) return { code: 'PL', cls: 'bg-slate-900/10 text-slate-800 border-slate-300' };
    if (name.includes('DIDI')) return { code: 'DD', cls: 'bg-[#FF6600]/10 text-[#D95300] border-[#FF6600]/25' };
    if (name.includes('AZTECA')) return { code: 'AZ', cls: 'bg-emerald-600/10 text-emerald-700 border-emerald-600/20' };
    if (name.includes('BAJIO')) return { code: 'BJ', cls: 'bg-purple-700/10 text-purple-800 border-purple-700/20' };
    if (name.includes('AFIRME')) return { code: 'AF', cls: 'bg-green-700/10 text-green-800 border-green-700/20' };
    if (name.includes('SPIN')) return { code: 'SP', cls: 'bg-indigo-600/10 text-indigo-700 border-indigo-600/20' };
    if (name.includes('KLAR')) return { code: 'KL', cls: 'bg-sky-600/10 text-sky-700 border-sky-600/20' };
    const clean = name.replace(/[^A-Z]/g, '');
    return { code: (clean.slice(0, 2) || 'BK'), cls: 'bg-gray-100 text-gray-700 border-gray-200' };
};
</script>

<template>
    <Head :title="client.razon_social" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Breadcrumb TailAdmin -->
            <div class="flex items-center justify-between gap-2 text-xs text-gray-500">
                <div class="flex items-center gap-2 min-w-0">
                    <Link :href="route('clients.index')" class="hover:text-[#465FFF] font-medium shrink-0">Afiliados</Link>
                    <span>/</span>
                    <span class="font-semibold text-gray-700 truncate">
                        {{ client.clave ? `${client.clave} — ` : '' }}{{ client.razon_social }}
                    </span>
                </div>
            </div>

            <!-- Tarjeta de Perfil Ejecutiva + KPIs + Pestañas -->
            <section class="clients-hero clients-rise rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div
                    class="h-[2px] w-full"
                    :class="client.tipo_persona === 'fisica'
                        ? 'bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45'
                        : 'bg-gradient-to-r from-emerald-500/75 via-[#465FFF]/25 to-[#465FFF]/45'"
                ></div>
                <div class="p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div class="flex items-start sm:items-center gap-4 min-w-0">
                        <div
                            class="size-14 rounded-2xl flex items-center justify-center font-bold text-lg shrink-0 border"
                            :class="client.tipo_persona === 'fisica'
                                ? 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/20'
                                : 'bg-emerald-50 text-emerald-700 border-emerald-200/80'"
                        >
                            {{ getInitials(client.razon_social) }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    v-if="client.clave"
                                    type="button"
                                    @click="copyValue(client.clave, 'hdr-clave')"
                                    class="inline-flex items-center gap-1 rounded-md bg-[#ECF3FF] px-2 py-1 text-xs font-mono tabular-nums font-bold text-[#465FFF] hover:bg-[#DDE9FF] transition-colors"
                                    title="Clic para copiar clave"
                                >
                                    <span>{{ client.clave }}</span>
                                    <span v-if="copiedTextKey === 'hdr-clave'" class="font-sans text-xs font-semibold">Copiada</span>
                                </button>
                                <span
                                    class="inline-flex items-center rounded-md px-2 py-1 text-xs font-semibold"
                                    :class="client.tipo_persona === 'fisica' ? 'bg-gray-100 text-gray-700' : 'bg-emerald-50 text-emerald-700'"
                                >
                                    {{ client.tipo_persona === 'fisica' ? 'Persona Física' : 'Persona Moral' }}
                                </span>
                            </div>

                            <h1 class="mt-1 text-2xl font-semibold text-gray-900 tracking-tight break-words leading-8">
                                {{ client.razon_social }}
                            </h1>

                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500">
                                <button
                                    type="button"
                                    @click="copyValue(client.rfc, 'hdr-rfc')"
                                    class="inline-flex items-center gap-1 font-mono tabular-nums text-gray-700 hover:text-[#465FFF] transition-colors"
                                    title="Clic para copiar RFC"
                                >
                                    <span>RFC: <strong class="text-gray-900">{{ client.rfc }}</strong></span>
                                    <span class="font-sans text-xs font-semibold text-[#465FFF]">
                                        {{ copiedTextKey === 'hdr-rfc' ? 'Copiado' : 'Copiar' }}
                                    </span>
                                </button>
                                <template v-if="client.curp">
                                    <span class="text-gray-300">|</span>
                                    <span class="font-mono tabular-nums text-gray-600">CURP: {{ client.curp }}</span>
                                </template>
                                <template v-if="client.municipio || client.estado">
                                    <span class="text-gray-300 hidden sm:inline">|</span>
                                    <span class="hidden sm:inline text-gray-500">{{ [client.municipio, client.estado].filter(Boolean).join(', ') }}</span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <Link
                            :href="route('clients.index')"
                            class="inline-flex items-center justify-center h-10 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
                        >
                            Volver
                        </Link>
                        <a
                            v-if="primaryContact?.whatsapp"
                            :href="'https://wa.me/52' + primaryContact.whatsapp.replace(/\D/g, '')"
                            target="_blank"
                            class="inline-flex items-center justify-center h-10 rounded-lg border border-emerald-200 bg-emerald-50 px-4 text-sm font-semibold text-emerald-700 hover:bg-emerald-100 transition-colors"
                        >
                            WhatsApp
                        </a>
                        <Link
                            v-if="$page.props.auth.permissions?.includes('clients.edit')"
                            :href="route('clients.edit', client.id)"
                            class="inline-flex items-center justify-center h-10 rounded-lg bg-[#465FFF] px-4 text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] transition-all"
                        >
                            Editar Afiliado
                        </Link>
                    </div>
                </div>

                <!-- Banda de 4 KPIs Limpios -->
                <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 divide-x divide-gray-100 border-t border-gray-100 bg-gray-50/40">
                    <button
                        type="button"
                        @click="activeTab = 'expediente'"
                        class="px-6 py-4 text-left hover:bg-gray-50 transition-colors"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs leading-4 font-medium text-gray-500">
                                Expediente ({{ shortMonths[selectedDocMonth - 1] }} {{ selectedDocYear }})
                            </span>
                            <span class="text-xs leading-4 font-mono tabular-nums font-semibold" :class="isExpedienteCompleto ? 'text-emerald-600' : 'text-gray-500'">
                                {{ expedientePct }}%
                            </span>
                        </div>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-lg font-bold text-gray-900 font-mono tabular-nums">
                                {{ docsForSelectedPeriod.length }}/{{ catalogDocumentTypes.length }}
                            </span>
                            <span
                                class="text-xs leading-4 font-semibold"
                                :class="isExpedienteCompleto ? 'text-emerald-600' : 'text-amber-600'"
                            >
                                {{ isExpedienteCompleto ? 'Completo' : `Faltan ${catalogDocumentTypes.length - docsForSelectedPeriod.length}` }}
                            </span>
                        </div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-gray-200/80 overflow-hidden">
                            <div
                                class="h-full rounded-full transition-all duration-300"
                                :class="isExpedienteCompleto ? 'bg-emerald-500' : 'bg-[#465FFF]'"
                                :style="{ width: `${expedientePct}%` }"
                            ></div>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="activeTab = 'bancos'"
                        class="px-6 py-4 text-left hover:bg-gray-50 transition-colors"
                    >
                        <span class="text-xs leading-4 font-medium text-gray-500 block">Cuentas Bancarias</span>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-lg font-bold text-gray-900 font-mono tabular-nums">{{ bankSummary.total }}</span>
                            <span class="text-xs leading-4 font-semibold text-emerald-600">
                                {{ bankSummary.verified }} listas para depositar
                            </span>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="activeTab = 'bancos'"
                        class="px-6 py-4 text-left hover:bg-gray-50 transition-colors"
                    >
                        <span class="text-xs leading-4 font-medium text-gray-500 block">Saldo / Adeudo</span>
                        <div class="mt-1 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                            <span class="text-base font-bold font-mono tabular-nums text-emerald-700">
                                ${{ formatMoney(bankSummary.totalSaldo) }}
                            </span>
                            <span v-if="bankSummary.totalAdeudo > 0" class="text-xs font-mono tabular-nums font-semibold text-rose-600">
                                -${{ formatMoney(bankSummary.totalAdeudo) }}
                            </span>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="activeTab = 'bitacora'"
                        class="px-6 py-4 text-left hover:bg-gray-50 transition-colors"
                    >
                        <span class="text-xs leading-4 font-medium text-gray-500 block">Bitácora de Actividad</span>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-lg font-bold text-gray-900 font-mono tabular-nums">{{ totalActivityCount }}</span>
                            <span class="text-xs leading-4 text-gray-500">registros</span>
                        </div>
                    </button>
                </div>

                <!-- Navegación de Pestañas TailAdmin -->
                <div class="border-t border-gray-200/70 px-4 sm:px-6 bg-white/85 backdrop-blur-md overflow-x-auto no-scrollbar">
                    <nav class="flex items-center gap-1 sm:gap-6 min-w-max">
                        <button
                            type="button"
                            @click="activeTab = 'expediente'"
                            class="relative py-4 px-2 text-xs sm:text-sm font-semibold border-b-2 transition-colors flex items-center gap-2"
                            :class="activeTab === 'expediente'
                                ? 'border-[#465FFF] text-[#465FFF]'
                                : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Expediente</span>
                            <span
                                class="px-2 py-1 rounded-full text-xs leading-4 font-mono tabular-nums"
                                :class="activeTab === 'expediente' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-600'"
                            >
                                {{ docsForSelectedPeriod.length }}/{{ catalogDocumentTypes.length }}
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'bancos'"
                            class="relative py-4 px-2 text-xs sm:text-sm font-semibold border-b-2 transition-colors flex items-center gap-2"
                            :class="activeTab === 'bancos'
                                ? 'border-[#465FFF] text-[#465FFF]'
                                : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Bancos y Cuentas</span>
                            <span
                                class="px-2 py-1 rounded-full text-xs leading-4 font-mono tabular-nums"
                                :class="activeTab === 'bancos' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-600'"
                            >
                                {{ bankSummary.total }}
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'datos'"
                            class="relative py-4 px-2 text-xs sm:text-sm font-semibold border-b-2 transition-colors flex items-center gap-2"
                            :class="activeTab === 'datos'
                                ? 'border-[#465FFF] text-[#465FFF]'
                                : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Datos Fiscales, SAT y Contacto</span>
                            <span
                                v-if="client.automotive_credits?.length"
                                class="px-2 py-1 rounded-full text-xs leading-4 font-mono tabular-nums bg-gray-100 text-gray-600"
                            >
                                +{{ client.automotive_credits.length }} auto
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'bitacora'"
                            class="relative py-4 px-2 text-xs sm:text-sm font-semibold border-b-2 transition-colors flex items-center gap-2"
                            :class="activeTab === 'bitacora'
                                ? 'border-[#465FFF] text-[#465FFF]'
                                : 'border-transparent text-gray-500 hover:text-gray-800'"
                        >
                            <span>Bitácora</span>
                            <span
                                class="px-2 py-1 rounded-full text-xs leading-4 font-mono tabular-nums"
                                :class="activeTab === 'bitacora' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-gray-100 text-gray-600'"
                            >
                                {{ totalActivityCount }}
                            </span>
                        </button>
                    </nav>
                </div>
            </section>

            <!-- =================================================================== -->
            <!-- PESTAÑA 1: EXPEDIENTE DIGITAL (GESTOR DE CARPETAS TAILADMIN)        -->
            <!-- =================================================================== -->
            <div v-if="activeTab === 'expediente'" class="clients-panel-enter rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <!-- Barra superior de carpeta, progreso y acciones -->
                <div class="p-6 border-b border-gray-100 space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="flex items-start gap-4 min-w-0">
                            <div
                                class="size-10 rounded-xl border flex items-center justify-center shrink-0"
                                :class="isExpedienteCompleto
                                    ? 'bg-emerald-50 text-emerald-600 border-emerald-200/70'
                                    : 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/15'"
                            >
                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-semibold text-gray-900">
                                        {{ monthNames[selectedDocMonth - 1] }} {{ selectedDocYear }}
                                    </h2>
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs leading-4 font-semibold"
                                        :class="isExpedienteCompleto ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                    >
                                        {{ docsForSelectedPeriod.length }} de {{ catalogDocumentTypes.length }} documentos
                                        <template v-if="isExpedienteCompleto"> · Completo</template>
                                    </span>
                                </div>
                                <div class="mt-2 flex items-center gap-4 max-w-md">
                                    <div class="h-1.5 flex-1 rounded-full bg-gray-100 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-300"
                                            :class="isExpedienteCompleto ? 'bg-emerald-500' : 'bg-[#465FFF]'"
                                            :style="{ width: `${expedientePct}%` }"
                                        ></div>
                                    </div>
                                    <span class="text-xs leading-4 font-mono tabular-nums font-semibold text-gray-500 shrink-0">{{ expedientePct }}%</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <select
                                v-model="selectedDocYear"
                                class="h-10 rounded-lg border border-gray-300 bg-white px-4 text-xs font-semibold text-gray-700 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/10"
                            >
                                <option v-for="y in availableDocYears" :key="y" :value="y">{{ y }}</option>
                            </select>

                            <label
                                v-if="docsForSelectedPeriod.length > 0"
                                class="inline-flex items-center gap-2 h-10 px-4 rounded-lg border border-gray-200 bg-gray-50 text-xs font-medium text-gray-700 cursor-pointer select-none hover:bg-gray-100"
                            >
                                <input
                                    type="checkbox"
                                    :checked="isAllDocsSelected"
                                    @change="toggleSelectAllDocs"
                                    class="rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]/20 size-3.5 cursor-pointer"
                                />
                                <span>Seleccionar todos</span>
                            </label>

                            <a
                                v-if="docsForSelectedPeriod.length > 0"
                                :href="downloadZipUrl"
                                class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-[#465FFF] text-white text-xs font-semibold hover:bg-[#3641F5] shadow-theme-xs transition-colors"
                                :title="`${client.rfc}_Expediente_${selectedDocYear}_${String(selectedDocMonth).padStart(2, '0')}.zip`"
                            >
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>Descargar ZIP {{ selectedDocIds.length > 0 ? `(${selectedDocIds.length})` : `(${docsForSelectedPeriod.length})` }}</span>
                            </a>
                        </div>
                    </div>

                    <!-- Selector horizontal de 12 meses + filtro de estado -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="grid grid-cols-4 sm:grid-cols-6 md:grid-cols-12 gap-1 p-1 bg-gray-100/80 rounded-xl flex-1">
                            <button
                                v-for="(mName, idx) in shortMonths"
                                :key="idx"
                                type="button"
                                @click="selectedDocMonth = idx + 1"
                                class="py-2 px-1 text-xs font-semibold rounded-lg text-center transition-all flex flex-col items-center justify-center leading-tight"
                                :class="selectedDocMonth === (idx + 1)
                                    ? 'bg-white text-[#465FFF] shadow-theme-xs'
                                    : 'text-gray-600 hover:text-gray-900'"
                            >
                                <span>{{ mName }}</span>
                                <span
                                    v-if="countDocsInMonth(idx + 1) > 0"
                                    class="text-xs leading-4 font-mono tabular-nums mt-1"
                                    :class="countDocsInMonth(idx + 1) >= catalogDocumentTypes.length ? 'text-emerald-600 font-bold' : 'text-gray-400'"
                                >
                                    {{ countDocsInMonth(idx + 1) }}/{{ catalogDocumentTypes.length }}
                                </span>
                                <span v-else class="text-xs leading-4 text-transparent mt-1">0</span>
                            </button>
                        </div>

                        <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-1 text-xs font-medium shrink-0 self-start lg:self-auto">
                            <button
                                v-for="df in [
                                    { k: 'todos', l: `Todos (${catalogDocumentTypes.length})` },
                                    { k: 'pendientes', l: `Faltantes (${catalogDocumentTypes.length - docsForSelectedPeriod.length})` },
                                    { k: 'cargados', l: `Cargados (${docsForSelectedPeriod.length})` },
                                ]"
                                :key="df.k"
                                type="button"
                                @click="docStatusFilter = df.k"
                                class="px-2 py-1 rounded-md transition-colors"
                                :class="docStatusFilter === df.k ? 'bg-white text-[#465FFF] font-semibold shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                            >
                                {{ df.l }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Grid 3x3 de Tarjetas de Documentos con Drag & Drop y Vista Previa -->
                <div class="p-6 bg-gray-50/40">
                    <div v-if="filteredDocumentTypes.length === 0" class="py-12 text-center text-sm text-gray-500">
                        {{ docStatusFilter === 'pendientes' ? 'Todos los documentos de este mes están completos.' : 'No hay documentos en este filtro.' }}
                    </div>

                    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 3xl:grid-cols-4 gap-4">
                        <div
                            v-for="item in filteredDocumentTypes"
                            :key="item.key"
                            @dragover.prevent="dragOverDocKey = item.key"
                            @dragleave.prevent="dragOverDocKey = dragOverDocKey === item.key ? null : dragOverDocKey"
                            @drop.prevent="handleDocDrop($event, item.key, item.label)"
                            class="group rounded-2xl border bg-white p-4 flex flex-col justify-between gap-4 transition-all"
                            :class="[
                                dragOverDocKey === item.key
                                    ? 'border-[#465FFF] ring-2 ring-[#465FFF]/20 bg-[#ECF3FF]/20'
                                    : getDocForType(item.key)
                                        ? 'border-gray-200 hover:border-gray-300 shadow-theme-xs'
                                        : 'border-gray-200/80 hover:border-gray-300'
                            ]"
                        >
                            <!-- Cabecera de la tarjeta -->
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex items-start gap-4 min-w-0">
                                    <div
                                        v-if="getDocForType(item.key)"
                                        class="size-10 rounded-xl border flex items-center justify-center font-mono tabular-nums font-bold text-xs leading-4 shrink-0"
                                        :class="docExtStyle(getDocForType(item.key)).cls"
                                    >
                                        {{ docExtStyle(getDocForType(item.key)).label }}
                                    </div>
                                    <div
                                        v-else
                                        class="size-10 rounded-xl border border-dashed border-gray-200 bg-gray-50 flex items-center justify-center text-gray-500 shrink-0"
                                    >
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>

                                    <div class="min-w-0">
                                        <h3 class="text-sm font-semibold text-gray-900 leading-snug">{{ item.label }}</h3>
                                        <p class="text-xs leading-4 text-gray-500 mt-1 line-clamp-1">{{ item.desc }}</p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <input
                                        v-if="getDocForType(item.key)"
                                        type="checkbox"
                                        :checked="selectedDocIds.includes(getDocForType(item.key).id)"
                                        @change="toggleDocSelection(getDocForType(item.key).id)"
                                        class="rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]/20 size-4 cursor-pointer"
                                        title="Incluir en ZIP"
                                    />
                                    <span
                                        v-else
                                        class="inline-flex items-center rounded-full bg-gray-100 px-2 py-1 text-xs leading-4 font-semibold text-gray-500"
                                    >
                                        Pendiente
                                    </span>
                                </div>
                            </div>

                            <!-- Cuerpo: Archivo cargado -->
                            <template v-if="getDocForType(item.key)">
                                <div class="border-t border-gray-100 pt-2 text-xs">
                                    <p
                                        class="font-mono tabular-nums text-gray-800 truncate text-xs leading-4"
                                        :title="getDocForType(item.key).file_name"
                                    >
                                        {{ getDocForType(item.key).file_name }}
                                    </p>
                                    <div class="mt-1 flex items-center justify-between text-xs leading-4 text-gray-500">
                                        <span class="inline-flex items-center gap-1 text-emerald-700 font-medium">
                                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                            Cargado
                                        </span>
                                        <span v-if="getDocForType(item.key).file_size">{{ formatDocSize(getDocForType(item.key).file_size) }}</span>
                                    </div>
                                </div>

                                <!-- Acciones -->
                                <div class="flex items-center justify-between gap-2 pt-1 border-t border-gray-100">
                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="openDocPreview(getDocForType(item.key), item.label)"
                                            class="px-4 py-2 rounded-lg bg-[#ECF3FF] text-[#465FFF] text-xs font-semibold hover:bg-[#DCE7FF] transition-colors"
                                        >
                                            {{ isWordExt(getDocForType(item.key)) ? 'Editar Word' : 'Vista previa' }}
                                        </button>
                                        <a
                                            :href="'/storage/' + getDocForType(item.key).file_path"
                                            target="_blank"
                                            class="px-2 py-2 rounded-lg border border-gray-200 bg-white text-xs font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-50 transition-colors"
                                            title="Abrir en nueva pestaña"
                                        >
                                            Abrir
                                        </a>
                                    </div>

                                    <div class="flex items-center gap-1">
                                        <label
                                            class="px-2 py-2 rounded-lg text-xs font-medium text-gray-500 hover:text-gray-900 hover:bg-gray-100 cursor-pointer transition-colors"
                                            title="Reemplazar archivo (también puedes arrastrar aquí)"
                                        >
                                            <input
                                                type="file"
                                                class="hidden"
                                                accept=".pdf,.doc,.docx,image/png,image/jpeg,image/webp,image/jpg"
                                                :disabled="uploadingDocType === item.key"
                                                @change="handleDocUpload($event, item.key, item.label)"
                                            />
                                            <span>{{ uploadingDocType === item.key ? 'Subiendo...' : 'Cambiar' }}</span>
                                        </label>
                                        <button
                                            type="button"
                                            @click="handleDeleteDoc(getDocForType(item.key))"
                                            class="p-2 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                            title="Eliminar documento"
                                        >
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </template>

                            <!-- Cuerpo: Zona Drag & Drop para documento pendiente -->
                            <template v-else>
                                <label
                                    class="flex flex-col items-center justify-center rounded-xl border border-dashed border-gray-200 bg-gray-50/50 px-4 py-4 text-center cursor-pointer hover:border-[#465FFF] hover:bg-[#ECF3FF]/30 transition-colors"
                                >
                                    <input
                                        type="file"
                                        class="hidden"
                                        accept=".pdf,.doc,.docx,image/png,image/jpeg,image/webp,image/jpg"
                                        :disabled="uploadingDocType === item.key"
                                        @change="handleDocUpload($event, item.key, item.label)"
                                    />
                                    <svg class="size-5 text-gray-400 group-hover:text-[#465FFF] transition-colors mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <span class="text-xs font-semibold text-gray-700 group-hover:text-[#465FFF]">
                                        {{ uploadingDocType === item.key ? 'Subiendo archivo...' : 'Subir o arrastrar archivo' }}
                                    </span>
                                    <span class="text-xs leading-4 text-gray-500 mt-1">PDF, Word o Imagen</span>
                                </label>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- PESTAÑA 2: BANCOS Y CUENTAS (LISTA EXPANDIBLE LIMPIA TAILADMIN)     -->
            <!-- =================================================================== -->
            <div v-else-if="activeTab === 'bancos'" class="clients-panel-enter rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <!-- Barra superior con filtros y búsqueda -->
                <div class="p-6 border-b border-gray-100 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">Cuentas Bancarias, Tarjetas y Créditos</h2>
                            <p class="text-xs text-gray-500 mt-1">
                                Haz clic en cualquier cuenta para desplegar accesos, tarjetas, verificación de banca y contratos.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                v-if="filteredBanks.length > 0"
                                type="button"
                                @click="toggleExpandAllBanks"
                                class="inline-flex items-center justify-center px-4 py-2 rounded-lg border border-gray-200 bg-gray-50 text-xs font-semibold text-gray-700 hover:bg-gray-100"
                            >
                                {{ allVisibleBanksExpanded ? 'Contraer todo' : 'Expandir todo' }}
                            </button>
                            <Link
                                v-if="$page.props.auth.permissions?.includes('clients.edit')"
                                :href="route('clients.edit', client.id)"
                                class="inline-flex items-center justify-center px-4 py-2 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50"
                            >
                                Gestionar Cuentas
                            </Link>
                        </div>
                    </div>

                    <div v-if="bankSummary.total > 0" class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-for="f in [
                                    { key: 'todas', label: `Todas (${bankSummary.total})` },
                                    { key: 'listas', label: `Listas para depositar (${bankSummary.verified})` },
                                    { key: 'debito', label: `Débito / Empresarial (${bankSummary.debitoCount})` },
                                    { key: 'tdc', label: `TDC / Crédito (${bankSummary.tdcCount})` },
                                ]"
                                :key="f.key"
                                type="button"
                                @click="bankFilter = f.key"
                                class="px-4 py-2 rounded-lg text-xs font-medium transition-colors border"
                                :class="bankFilter === f.key
                                    ? 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/30 font-semibold'
                                    : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
                            >
                                {{ f.label }}
                            </button>
                        </div>

                        <input
                            v-model="bankSearch"
                            type="text"
                            placeholder="Buscar banco, producto o CLABE..."
                            class="w-full md:w-64 h-10 rounded-lg border border-gray-300 bg-white px-4 text-xs text-gray-800 placeholder:text-gray-400 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/10"
                        />
                    </div>

                    <p v-if="bankContractError" class="text-xs text-rose-600 font-medium bg-rose-50 border border-rose-200 rounded-lg px-4 py-2">{{ bankContractError }}</p>
                    <p v-if="bankVerifError" class="text-xs text-rose-600 font-medium bg-rose-50 border border-rose-200 rounded-lg px-4 py-2">{{ bankVerifError }}</p>
                </div>

                <!-- Lista vacía -->
                <div v-if="filteredBanks.length === 0" class="p-10 text-center text-sm text-gray-500">
                    {{ bankSummary.total === 0 ? 'No hay cuentas bancarias registradas para este afiliado.' : 'Ninguna cuenta coincide con el filtro actual.' }}
                </div>

                <!-- Filas limpias expandibles -->
                <div v-else class="divide-y divide-gray-100">
                    <div
                        v-for="{ bank: b, origIdx: idx } in filteredBanks"
                        :key="idx"
                        class="transition-colors"
                    >
                        <!-- Fila Resumen Compacta -->
                        <div class="px-6 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 hover:bg-gray-50/70">
                            <!-- Banco + Monograma de Marca + Producto + Estatus -->
                            <div
                                class="flex items-center gap-4 min-w-0 lg:w-[32%] cursor-pointer"
                                @click="toggleBankExpand(idx)"
                            >
                                <div
                                    class="size-10 rounded-xl border flex items-center justify-center font-bold text-xs tracking-tight shrink-0 relative"
                                    :class="bankBrand(b.banco).cls"
                                >
                                    <span>{{ bankBrand(b.banco).code }}</span>
                                    <span
                                        v-if="isBankVerified(b)"
                                        class="absolute -bottom-1 -right-1 size-4 rounded-full bg-emerald-500 text-white flex items-center justify-center ring-2 ring-white"
                                        title="Lista para depositar"
                                    >
                                        <svg class="size-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-bold text-gray-900 uppercase tracking-tight">
                                            {{ b.banco || 'BANCO NO ESPECIFICADO' }}
                                        </span>
                                        <span class="text-xs leading-4 font-semibold px-2 py-1 rounded-md bg-gray-100 text-gray-600 uppercase">
                                            {{ b.categoria || (b.tiene_tdc ? 'tdc' : 'debito') }}
                                        </span>
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                        <span v-if="b.producto" class="truncate">{{ b.producto }}</span>
                                        <span v-if="isBankVerified(b)" class="text-emerald-700 font-semibold">
                                            · Lista para depositar
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- CLABE / Cuenta con Copiar -->
                            <div class="lg:w-[26%] text-xs space-y-1">
                                <div v-if="b.cuenta_clabe" class="flex items-center gap-2">
                                    <span class="text-gray-500">CLABE:</span>
                                    <span class="font-mono tabular-nums text-gray-800 font-medium">{{ b.cuenta_clabe }}</span>
                                    <button
                                        type="button"
                                        @click.stop="copyValue(b.cuenta_clabe, `clabe-${idx}`)"
                                        class="text-xs leading-4 font-semibold text-[#465FFF] hover:underline ml-1"
                                    >
                                        {{ copiedTextKey === `clabe-${idx}` ? 'Copiada' : 'Copiar' }}
                                    </button>
                                </div>
                                <div v-if="b.numero_cuenta && b.numero_cuenta !== b.cuenta_clabe" class="flex items-center gap-2">
                                    <span class="text-gray-500">Cuenta:</span>
                                    <span class="font-mono tabular-nums text-gray-700">{{ b.numero_cuenta }}</span>
                                    <button
                                        type="button"
                                        @click.stop="copyValue(b.numero_cuenta, `cta-${idx}`)"
                                        class="text-xs leading-4 font-semibold text-[#465FFF] hover:underline ml-1"
                                    >
                                        {{ copiedTextKey === `cta-${idx}` ? 'Copiada' : 'Copiar' }}
                                    </button>
                                </div>
                                <span v-if="!b.cuenta_clabe && !b.numero_cuenta" class="text-gray-500">Sin CLABE/Cuenta</span>
                            </div>

                            <!-- Saldo / Adeudo / Corte -->
                            <div class="lg:w-[20%] text-xs">
                                <div v-if="b.saldo !== null && b.saldo !== undefined && b.saldo !== ''" class="font-mono tabular-nums font-bold text-emerald-700 text-sm">
                                    ${{ formatMoney(b.saldo) }}
                                    <span class="text-xs leading-4 font-sans font-normal text-gray-500">disp.</span>
                                </div>
                                <div v-if="b.adeudo_pago !== null && b.adeudo_pago !== undefined && b.adeudo_pago !== ''" class="font-mono tabular-nums font-bold text-rose-600 text-sm">
                                    ${{ formatMoney(b.adeudo_pago) }}
                                    <span class="text-xs leading-4 font-sans font-normal text-gray-500">adeudo</span>
                                </div>
                                <div v-if="b.fecha_corte || b.fecha_pago" class="text-xs leading-4 text-gray-500 mt-1">
                                    Corte: <strong>{{ b.fecha_corte_exacta || ('Día ' + (b.fecha_corte || '-')) }}</strong>
                                    · Pago: <strong>{{ b.fecha_pago_exacta || ('Día ' + (b.fecha_pago || '-')) }}</strong>
                                </div>
                            </div>

                            <!-- Acciones rápidas y botón expandir -->
                            <div class="flex flex-wrap items-center justify-end gap-2 lg:w-[24%] shrink-0">
                                <span
                                    v-if="b.contratos?.length"
                                    class="inline-flex items-center px-2 py-1 rounded-md bg-gray-100 text-gray-700 text-xs leading-4 font-medium"
                                >
                                    {{ b.contratos.length }} contrato{{ b.contratos.length === 1 ? '' : 's' }}
                                </span>

                                <button
                                    type="button"
                                    @click="toggleBankExpand(idx)"
                                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border text-xs font-semibold transition-colors"
                                    :class="expandedBanks[idx]
                                        ? 'border-[#465FFF] bg-[#ECF3FF] text-[#465FFF]'
                                        : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                                >
                                    <span>{{ expandedBanks[idx] ? 'Ocultar' : 'Detalles' }}</span>
                                    <svg
                                        class="size-3.5 transition-transform"
                                        :class="expandedBanks[idx] ? 'rotate-180' : ''"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Barra de progreso si está subiendo contrato en esta cuenta -->
                        <div v-if="uploadingBankIdx === idx" class="px-6 pb-4">
                            <div class="flex items-center justify-between text-xs leading-4 font-semibold text-[#465FFF] mb-1">
                                <span>Subiendo contrato...</span>
                                <span>{{ bankUploadProgress }}%</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-gray-200 overflow-hidden">
                                <div class="h-full bg-[#465FFF] transition-all duration-200" :style="{ width: `${bankUploadProgress}%` }"></div>
                            </div>
                        </div>

                        <!-- Panel Expandido Limpio en 3 Columnas separadas por hairlines -->
                        <Transition name="clients-drawer">
                            <div v-if="expandedBanks[idx]" class="bg-gray-50/60 border-t border-gray-100 grid grid-cols-1 lg:grid-cols-3 divide-y lg:divide-y-0 lg:divide-x divide-gray-200/80 text-xs">
                            <!-- Columna 1: Accesos, Tarjetas y Detalles Financieros -->
                            <div class="p-6 space-y-4">
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">Accesos y Tarjetas</h4>
                                    <button
                                        v-if="b.password || b.nip_app || b.token_app || b.tarjeta_fisica?.cvv || b.tarjeta_digital?.cvv"
                                        type="button"
                                        @click="revealedSecrets[idx] = !revealedSecrets[idx]"
                                        class="text-xs leading-4 font-semibold text-[#465FFF] hover:underline"
                                    >
                                        {{ revealedSecrets[idx] ? 'Ocultar claves' : 'Mostrar claves' }}
                                    </button>
                                </div>

                                <div v-if="b.limite !== null || b.disponible !== null || b.pago_minimo !== null" class="grid grid-cols-2 gap-2 pb-2 border-b border-gray-100">
                                    <div v-if="b.limite !== null && b.limite !== undefined">
                                        <span class="text-xs leading-4 text-gray-500 block">Límite</span>
                                        <span class="font-mono tabular-nums font-semibold text-gray-800">${{ formatMoney(b.limite) }}</span>
                                    </div>
                                    <div v-if="b.disponible !== null && b.disponible !== undefined">
                                        <span class="text-xs leading-4 text-gray-500 block">Disponible</span>
                                        <span class="font-mono tabular-nums font-semibold text-emerald-700">${{ formatMoney(b.disponible) }}</span>
                                    </div>
                                    <div v-if="b.pago_minimo !== null && b.pago_minimo !== undefined">
                                        <span class="text-xs leading-4 text-gray-500 block">Pago mínimo</span>
                                        <span class="font-mono tabular-nums font-semibold text-gray-800">${{ formatMoney(b.pago_minimo) }}</span>
                                    </div>
                                </div>

                                <dl class="space-y-2">
                                    <div v-if="b.usuario" class="flex items-center justify-between gap-2">
                                        <dt class="text-gray-500">Usuario</dt>
                                        <dd class="flex items-center gap-2 font-mono tabular-nums text-gray-800">
                                            <span>{{ b.usuario }}</span>
                                            <button type="button" @click="copyValue(b.usuario, `usr-${idx}`)" class="font-sans text-xs leading-4 font-semibold text-[#465FFF] hover:underline">
                                                {{ copiedTextKey === `usr-${idx}` ? 'OK' : 'Copiar' }}
                                            </button>
                                        </dd>
                                    </div>
                                    <div v-if="b.password" class="flex items-center justify-between gap-2">
                                        <dt class="text-gray-500">Contraseña</dt>
                                        <dd class="flex items-center gap-2 font-mono tabular-nums text-gray-800">
                                            <span>{{ maskSecret(b.password, idx) }}</span>
                                            <button type="button" @click="copyValue(b.password, `pwd-${idx}`)" class="font-sans text-xs leading-4 font-semibold text-[#465FFF] hover:underline">
                                                {{ copiedTextKey === `pwd-${idx}` ? 'OK' : 'Copiar' }}
                                            </button>
                                        </dd>
                                    </div>
                                    <div v-if="b.nip_app" class="flex items-center justify-between gap-2">
                                        <dt class="text-gray-500">NIP App</dt>
                                        <dd class="flex items-center gap-2 font-mono tabular-nums text-gray-800">
                                            <span>{{ maskSecret(b.nip_app, idx) }}</span>
                                            <button type="button" @click="copyValue(b.nip_app, `nip-${idx}`)" class="font-sans text-xs leading-4 font-semibold text-[#465FFF] hover:underline">
                                                {{ copiedTextKey === `nip-${idx}` ? 'OK' : 'Copiar' }}
                                            </button>
                                        </dd>
                                    </div>
                                    <div v-if="b.token_app" class="flex items-center justify-between gap-2">
                                        <dt class="text-gray-500">Token</dt>
                                        <dd class="flex items-center gap-2 font-mono tabular-nums text-gray-800">
                                            <span>{{ maskSecret(b.token_app, idx) }}</span>
                                            <button type="button" @click="copyValue(b.token_app, `tok-${idx}`)" class="font-sans text-xs leading-4 font-semibold text-[#465FFF] hover:underline">
                                                {{ copiedTextKey === `tok-${idx}` ? 'OK' : 'Copiar' }}
                                            </button>
                                        </dd>
                                    </div>
                                    <div v-if="b.cliente_banco" class="flex justify-between gap-2">
                                        <dt class="text-gray-500">No. Cliente</dt>
                                        <dd class="font-mono tabular-nums text-gray-800">{{ b.cliente_banco }}</dd>
                                    </div>
                                    <div v-if="b.sucursal" class="flex justify-between gap-2">
                                        <dt class="text-gray-500">Sucursal</dt>
                                        <dd class="font-mono tabular-nums text-gray-800">{{ b.sucursal }}</dd>
                                    </div>
                                    <div v-if="b.fecha_apertura" class="flex justify-between gap-2">
                                        <dt class="text-gray-500">Apertura</dt>
                                        <dd class="text-gray-800">{{ b.fecha_apertura }}</dd>
                                    </div>
                                </dl>

                                <div v-if="b.tarjeta_fisica" class="pt-2 border-t border-gray-100">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs leading-4 font-semibold text-gray-500">Tarjeta Física</span>
                                        <button v-if="b.tarjeta_fisica.numero" type="button" @click="copyValue(b.tarjeta_fisica.numero, `tf-${idx}`)" class="text-xs leading-4 font-semibold text-[#465FFF] hover:underline">
                                            {{ copiedTextKey === `tf-${idx}` ? 'Copiada' : 'Copiar' }}
                                        </button>
                                    </div>
                                    <div class="font-mono tabular-nums text-gray-800 mt-1">{{ b.tarjeta_fisica.numero || '-' }}</div>
                                    <div class="text-xs leading-4 font-mono tabular-nums text-gray-500">
                                        Vig: {{ b.tarjeta_fisica.vigencia || '-' }} · CVV: {{ b.tarjeta_fisica.cvv ? maskSecret(b.tarjeta_fisica.cvv, idx) : '-' }} · NIP: {{ b.tarjeta_fisica.nip ? maskSecret(b.tarjeta_fisica.nip, idx) : '-' }}
                                    </div>
                                </div>

                                <div v-if="b.tarjeta_digital" class="pt-2 border-t border-gray-100">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs leading-4 font-semibold text-gray-500">Tarjeta Digital</span>
                                        <button v-if="b.tarjeta_digital.numero" type="button" @click="copyValue(b.tarjeta_digital.numero, `td-${idx}`)" class="text-xs leading-4 font-semibold text-[#465FFF] hover:underline">
                                            {{ copiedTextKey === `td-${idx}` ? 'Copiada' : 'Copiar' }}
                                        </button>
                                    </div>
                                    <div class="font-mono tabular-nums text-gray-800 mt-1">{{ b.tarjeta_digital.numero || '-' }}</div>
                                    <div class="text-xs leading-4 font-mono tabular-nums text-gray-500">
                                        Vig: {{ b.tarjeta_digital.vigencia || '-' }} · CVV: {{ b.tarjeta_digital.cvv ? maskSecret(b.tarjeta_digital.cvv, idx) : '-' }} · NIP: {{ b.tarjeta_digital.nip ? maskSecret(b.tarjeta_digital.nip, idx) : '-' }}
                                    </div>
                                </div>

                                <div v-if="b.banca_linea && Object.keys(b.banca_linea).length > 0" class="pt-2 border-t border-gray-100 space-y-1">
                                    <span class="text-xs leading-4 font-semibold text-gray-500 block">Banca en Línea</span>
                                    <div v-for="(val, key) in b.banca_linea" :key="key" class="flex justify-between gap-2 text-xs leading-4">
                                        <span class="text-gray-500 capitalize">{{ String(key).replace(/_/g, ' ') }}</span>
                                        <span class="font-mono tabular-nums text-gray-800">{{ val }}</span>
                                    </div>
                                </div>

                                <p v-if="b.observaciones" class="pt-2 border-t border-gray-100 text-gray-500 italic">{{ b.observaciones }}</p>
                                <p v-if="!b.usuario && !b.password && !b.tarjeta_fisica && !b.tarjeta_digital && !b.observaciones && !b.cliente_banco" class="text-gray-500 italic">
                                    Sin credenciales o tarjetas adicionales registradas.
                                </p>
                            </div>

                            <!-- Columna 2: Verificación de Acceso Banca -->
                            <div class="p-6 flex flex-col justify-between gap-4">
                                <div class="space-y-4">
                                    <div class="flex items-center justify-between gap-2">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">Verificación de Banca</h4>
                                        <label
                                            v-if="$page.props.auth.permissions?.includes('clients.edit')"
                                            class="inline-flex items-center px-2 py-1 rounded-lg border border-gray-300 bg-white text-xs leading-4 font-semibold text-gray-700 hover:border-emerald-500 hover:text-emerald-700 cursor-pointer transition-colors"
                                            :class="uploadingVerifBankIdx === idx ? 'opacity-60 pointer-events-none' : ''"
                                        >
                                            <input
                                                type="file"
                                                class="hidden"
                                                accept="image/jpeg,image/png,image/webp,image/*"
                                                :disabled="uploadingVerifBankIdx === idx"
                                                @change="handleBankVerificationUpload($event, idx)"
                                            />
                                            <span>{{ uploadingVerifBankIdx === idx ? 'Subiendo...' : (b.verificacion_banca?.path ? 'Cambiar' : '+ Subir captura') }}</span>
                                        </label>
                                    </div>

                                    <div v-if="b.verificacion_banca?.path" class="space-y-2">
                                        <button
                                            type="button"
                                            @click="verifImageViewer = { url: '/storage/' + b.verificacion_banca.path, banco: b.banco, producto: b.producto, uploaded_at: b.verificacion_banca.uploaded_at, verified_by: b.verificacion_banca.verified_by }"
                                            class="block w-full h-36 rounded-lg overflow-hidden border border-gray-200 bg-gray-100 hover:opacity-90 transition-opacity"
                                        >
                                            <img :src="'/storage/' + b.verificacion_banca.path" class="w-full h-full object-cover" alt="Verificación de acceso banca" />
                                        </button>
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="text-xs font-semibold text-emerald-700">Lista para depositar</p>
                                                <p class="text-xs leading-4 text-gray-500 truncate">
                                                    {{ b.verificacion_banca.uploaded_at || '' }}
                                                    <span v-if="b.verificacion_banca.verified_by"> · {{ b.verificacion_banca.verified_by }}</span>
                                                </p>
                                            </div>
                                            <button
                                                v-if="$page.props.auth.permissions?.includes('clients.edit')"
                                                type="button"
                                                @click="handleDeleteBankVerification(idx)"
                                                class="text-xs font-medium text-rose-600 hover:underline shrink-0"
                                            >
                                                Quitar
                                            </button>
                                        </div>
                                    </div>

                                    <p v-else class="text-xs text-gray-500 py-4 text-center border border-dashed border-gray-200 rounded-lg">
                                        Sube una captura del acceso a la banca para marcar esta cuenta como lista para depositar.
                                    </p>
                                </div>
                            </div>

                            <!-- Columna 3: Contratos PDF / Word -->
                            <div class="p-6 space-y-4">
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">
                                        Contratos ({{ b.contratos?.length || 0 }})
                                    </h4>
                                    <label
                                        class="inline-flex items-center px-2 py-1 rounded-lg border border-[#465FFF]/30 bg-[#ECF3FF] text-xs leading-4 font-semibold text-[#465FFF] hover:bg-[#DDE9FF] cursor-pointer transition-colors"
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
                                        <span>{{ uploadingBankIdx === idx ? `${bankUploadProgress}%` : '+ Subir Contrato' }}</span>
                                    </label>
                                </div>

                                <div v-if="b.contratos && b.contratos.length > 0" class="divide-y divide-gray-100 border border-gray-100 rounded-lg">
                                    <div
                                        v-for="(contrato, cIdx) in b.contratos"
                                        :key="contrato.path || cIdx"
                                        class="p-2 flex items-center justify-between gap-2"
                                    >
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span
                                                class="px-2 py-1 rounded text-xs leading-4 font-bold uppercase shrink-0"
                                                :class="(contrato.ext || '').toLowerCase() === 'pdf' ? 'bg-rose-50 text-rose-700' : 'bg-blue-50 text-blue-700'"
                                            >
                                                {{ contrato.ext || 'DOC' }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-medium text-gray-800" :title="contrato.name">{{ contrato.name }}</p>
                                                <p v-if="contrato.size" class="text-xs leading-4 text-gray-500">{{ formatDocSize(contrato.size) }}</p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <button
                                                v-if="isWordExt(contrato.ext || contrato.name?.split('.').pop())"
                                                type="button"
                                                @click="openWordContractEditor(idx, cIdx, contrato)"
                                                class="px-2 py-1 rounded-md bg-[#ECF3FF] text-[#465FFF] text-xs leading-4 font-semibold hover:opacity-90"
                                                title="Editar en Word integrado"
                                            >
                                                Editar
                                            </button>
                                            <button
                                                type="button"
                                                @click="openBankContractViewer(idx, cIdx, contrato)"
                                                class="px-2 py-1 rounded-md bg-gray-100 text-gray-700 text-xs leading-4 font-semibold hover:text-[#465FFF]"
                                            >
                                                Ver
                                            </button>
                                            <a
                                                :href="getBankContractUrl(idx, cIdx, true)"
                                                class="px-2 py-1 rounded-md text-gray-500 text-xs leading-4 hover:bg-gray-100"
                                                title="Descargar"
                                            >
                                                Desc.
                                            </a>
                                            <button
                                                type="button"
                                                @click="handleDeleteBankContract(idx, cIdx, contrato)"
                                                class="px-2 py-1 rounded-md text-rose-500 hover:bg-rose-50"
                                                title="Eliminar"
                                            >
                                                ×
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <p v-else class="text-xs text-gray-500 py-4 text-center border border-dashed border-gray-200 rounded-lg">
                                    Sin contratos PDF o Word cargados.
                                </p>
                            </div>
                            </div>
                        </Transition>
                    </div>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- PESTAÑA 3: DATOS FISCALES, SAT, CRÉDITOS Y CONTACTO                 -->
            <!-- =================================================================== -->
            <div v-else-if="activeTab === 'datos'" class="clients-panel-enter grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Columna Principal (7 col) -->
                <div class="lg:col-span-7 space-y-6">
                    <!-- Información Fiscal y Padrón -->
                    <div class="rounded-2xl border border-gray-200/80 bg-white/95 p-6 shadow-theme-sm">
                        <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-4">
                            <h2 class="text-base font-semibold text-gray-900">Información Fiscal y Padrón</h2>
                            <a
                                v-if="client.constancia_path"
                                :href="'/storage/' + client.constancia_path"
                                target="_blank"
                                class="inline-flex items-center gap-2 rounded-lg bg-[#ECF3FF] px-4 py-2 text-xs font-semibold text-[#465FFF] hover:bg-[#DCE7FF]"
                            >
                                Descargar Constancia PDF
                            </a>
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                            <div>
                                <dt class="text-xs text-gray-500">Clave Padrón</dt>
                                <dd class="font-mono tabular-nums font-semibold text-gray-900 mt-1">{{ client.clave || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">RFC</dt>
                                <dd class="font-mono tabular-nums font-semibold text-gray-900 mt-1">{{ client.rfc }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">CURP</dt>
                                <dd class="font-mono tabular-nums text-gray-800 mt-1">{{ client.curp || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Tipo de Persona</dt>
                                <dd class="text-gray-800 mt-1">{{ client.tipo_persona === 'fisica' ? 'Persona Física' : 'Persona Moral' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-gray-500">Régimen Fiscal</dt>
                                <dd class="text-gray-800 font-medium mt-1">{{ client.regimen_fiscal || 'Sin régimen especificado' }}</dd>
                            </div>
                            <div v-if="client.especialidades" class="sm:col-span-2">
                                <dt class="text-xs text-gray-500">Especialidades en Padrón de Proveedores</dt>
                                <dd class="text-sm leading-5 text-gray-700 mt-2 whitespace-pre-line border-l-2 border-[#465FFF]/30 pl-4 py-1">{{ client.especialidades }}</dd>
                            </div>
                            <div v-if="client.actividades_padron" class="sm:col-span-2">
                                <dt class="text-xs text-gray-500">Actividades en Constancia de Situación Fiscal</dt>
                                <dd class="text-sm leading-5 text-gray-700 mt-2 whitespace-pre-line border-l-2 border-gray-200 pl-4 py-1">{{ client.actividades_padron }}</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- FIEL y CSD -->
                    <ClientSatCredentialsCard
                        v-if="$page.props.auth.permissions?.includes('clients.sat_credentials') && sat_credentials"
                        :client-id="client.id"
                        :credentials="sat_credentials"
                        :compact="false"
                    />

                    <!-- Créditos Automotrices -->
                    <div
                        v-if="client.automotive_credits && client.automotive_credits.length > 0"
                        class="rounded-2xl border border-gray-200/80 bg-white/95 p-6 shadow-theme-sm space-y-4"
                    >
                        <div class="border-b border-gray-100 pb-4 flex items-center justify-between">
                            <h2 class="text-base font-semibold text-gray-900">
                                Créditos Automotrices ({{ client.automotive_credits.length }})
                            </h2>
                            <Link
                                v-if="$page.props.auth.permissions?.includes('concentrados.creditos_automotrices')"
                                :href="route('concentrados.creditos-automotrices')"
                                class="text-xs font-semibold text-[#465FFF] hover:underline"
                            >
                                Ver concentrado
                            </Link>
                        </div>

                        <div class="divide-y divide-gray-100">
                            <div
                                v-for="credit in client.automotive_credits"
                                :key="credit.id"
                                class="py-4 first:pt-0 last:pb-0 space-y-4 text-xs"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="font-semibold text-gray-900 text-sm leading-5">
                                            {{ credit.vehiculo_marca }} {{ credit.vehiculo_linea }}
                                            <span v-if="credit.vehiculo_modelo" class="text-gray-500 font-medium">({{ credit.vehiculo_modelo }})</span>
                                        </p>
                                        <p v-if="credit.vehiculo_serie" class="font-mono tabular-nums text-xs leading-4 text-gray-500 mt-1">Serie: {{ credit.vehiculo_serie }}</p>
                                    </div>
                                    <span class="px-2 py-1 rounded-full bg-[#ECF3FF] text-[#465FFF] font-semibold">
                                        {{ credit.plazo_meses }} meses
                                    </span>
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 border-y border-gray-100 py-4">
                                    <div>
                                        <span class="text-gray-500 block">Acreedor</span>
                                        <span class="font-semibold text-gray-800">{{ credit.acreedor }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 block">Inicio</span>
                                        <span class="font-semibold text-gray-800 tabular-nums">{{ credit.fecha_inicio ? String(credit.fecha_inicio).slice(0, 10) : '-' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 block">Monto Crédito</span>
                                        <span class="font-mono tabular-nums font-semibold text-gray-800">${{ formatMoney(credit.monto_credito) }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 block">Total a Pagar</span>
                                        <span class="font-mono tabular-nums font-bold text-[#465FFF]">${{ formatMoney(credit.monto_total_pagar) }}</span>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <p class="font-semibold text-gray-700">{{ credit.fecha_pago_texto }}</p>
                                    <div v-if="credit.pago_inicial_fecha" class="flex justify-between bg-amber-50/70 border border-amber-200/70 rounded-lg px-4 py-2">
                                        <span>{{ credit.pago_inicial_concepto || 'Pago Inicial' }} ({{ String(credit.pago_inicial_fecha).slice(0, 10) }})</span>
                                        <strong class="font-mono tabular-nums">${{ formatMoney(credit.pago_inicial_importe) }}</strong>
                                    </div>
                                    <div v-if="(credit.pagos_detalle || []).length" class="divide-y divide-gray-100 border-t border-gray-100">
                                        <div v-for="(tier, tIdx) in credit.pagos_detalle" :key="tIdx" class="flex justify-between py-2">
                                            <span class="text-gray-700">{{ tier.etiqueta }}</span>
                                            <strong class="font-mono tabular-nums text-gray-900">${{ formatMoney(tier.importe) }}</strong>
                                        </div>
                                    </div>
                                </div>

                                <div v-if="(credit.instituciones_pago || []).length" class="space-y-1">
                                    <p class="font-semibold text-gray-500">Instituciones de Pago:</p>
                                    <ul class="divide-y divide-gray-100 text-gray-700">
                                        <li v-for="(inst, iIdx) in credit.instituciones_pago" :key="iIdx" class="py-2">
                                            {{ inst }}
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Columna Secundaria: Domicilio y Contactos (5 col) -->
                <div class="lg:col-span-5 space-y-6">
                    <!-- Domicilio -->
                    <div class="rounded-2xl border border-gray-200/80 bg-white/95 p-6 shadow-theme-sm space-y-4">
                        <div class="border-b border-gray-100 pb-4 flex items-center justify-between">
                            <h2 class="text-base font-semibold text-gray-900">Domicilio</h2>
                            <div class="flex items-center gap-4 text-xs">
                                <a :href="googleMapsUrl" target="_blank" class="font-semibold text-[#465FFF] hover:underline">Abrir Mapa</a>
                                <button type="button" @click="copyToClipboard" class="font-medium text-gray-500 hover:text-gray-800">
                                    {{ copied ? 'Copiado' : 'Copiar' }}
                                </button>
                            </div>
                        </div>

                        <div class="text-sm text-gray-800 space-y-1">
                            <p class="font-medium">{{ client.calle }} <span v-if="client.numero_ext">#{{ client.numero_ext }}</span></p>
                            <p class="text-xs text-gray-500">Col. {{ client.colonia }}, CP {{ client.cp }}</p>
                            <p class="text-xs font-semibold text-gray-600 uppercase">{{ client.municipio }}, {{ client.estado }}</p>
                        </div>

                        <div class="rounded-xl overflow-hidden border border-gray-200 h-48">
                            <iframe
                                width="100%"
                                height="100%"
                                frameborder="0"
                                style="border:0"
                                :src="googleMapsEmbedUrl"
                                allowfullscreen
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                            ></iframe>
                        </div>
                    </div>

                    <!-- Contactos Clave -->
                    <div class="rounded-2xl border border-gray-200/80 bg-white/95 p-6 shadow-theme-sm">
                        <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-4 mb-4">Contactos Clave</h2>
                        <div v-if="client.contactos && client.contactos.length > 0" class="divide-y divide-gray-100">
                            <div v-for="(contact, idx) in client.contactos" :key="idx" class="py-4 first:pt-0 last:pb-0 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-semibold text-gray-900">{{ contact.nombre }}</span>
                                    <span class="text-xs text-gray-500">{{ contact.puesto || 'Contacto' }}</span>
                                </div>
                                <a v-if="contact.email" :href="'mailto:' + contact.email" class="block text-xs text-gray-600 hover:text-[#465FFF] truncate">
                                    {{ contact.email }}
                                </a>
                                <div v-if="contact.telefono || contact.whatsapp" class="flex flex-wrap gap-2 pt-1">
                                    <a v-if="contact.telefono" :href="'tel:' + contact.telefono" class="px-2 py-1 rounded-lg border border-gray-200 text-xs font-medium text-gray-700 hover:border-[#465FFF]">
                                        {{ contact.telefono }}
                                    </a>
                                    <a v-if="contact.whatsapp" :href="'https://wa.me/52' + contact.whatsapp.replace(/\D/g, '')" target="_blank" class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100">
                                        WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>
                        <p v-else class="text-xs text-gray-500">No hay contactos registrados.</p>
                    </div>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- PESTAÑA 4: BITÁCORA DE ACTIVIDAD                                    -->
            <!-- =================================================================== -->
            <div v-else class="clients-panel-enter rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-semibold text-gray-900">Bitácora de Actividad</h2>
                        <span v-if="selectedDate" class="inline-flex items-center gap-1 rounded-full bg-[#ECF3FF] px-2 py-1 text-xs font-semibold text-[#465FFF]">
                            {{ formatJustDate(selectedDate) }}
                            <button type="button" @click="selectedDate = null" class="hover:text-rose-600 font-bold ml-1">×</button>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-1 text-xs font-medium">
                            <button
                                v-for="tab in [{ k: 'todo', l: 'Todo' }, { k: 'movimientos', l: 'Movimientos' }, { k: 'notas', l: 'Notas' }]"
                                :key="tab.k"
                                type="button"
                                @click="bitacoraFilter = tab.k"
                                class="px-4 py-1 rounded-md transition-colors"
                                :class="bitacoraFilter === tab.k ? 'bg-white text-[#465FFF] font-semibold shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                            >
                                {{ tab.l }}
                            </button>
                        </div>
                        <button
                            type="button"
                            @click="showCalendar = true"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Filtrar por Fecha
                        </button>
                    </div>
                </div>

                <!-- Resumen IA opcional -->
                <div v-if="client.ai_summary" class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#465FFF]">Resumen con IA</span>
                        <button type="button" @click="refreshSummary" :disabled="processingSummary" class="text-xs text-gray-500 hover:text-[#465FFF] disabled:opacity-50">
                            {{ processingSummary ? 'Actualizando...' : 'Actualizar' }}
                        </button>
                    </div>
                    <p class="text-xs text-gray-600 leading-relaxed whitespace-pre-line">{{ client.ai_summary }}</p>
                </div>

                <!-- Formulario rápido para publicar nota -->
                <div class="p-6 border-b border-gray-100 bg-gray-50/40">
                    <div v-if="form.file" class="flex items-center justify-between bg-[#ECF3FF] px-4 py-2 rounded-lg mb-2 text-xs text-[#465FFF]">
                        <span class="truncate">{{ form.file.name }}</span>
                        <button type="button" @click="removeFile" class="text-gray-500 hover:text-rose-600 font-bold ml-2">×</button>
                    </div>

                    <form @submit.prevent="submitComment" class="space-y-2">
                        <input type="file" ref="fileInput" @change="handleFileChange" class="hidden" accept="image/*,.pdf,.doc,.docx">
                        <textarea
                            v-model="form.content"
                            rows="2"
                            placeholder="Escribe una nota, seguimiento o llamada con el afiliado..."
                            class="w-full rounded-xl border border-gray-300 bg-white p-4 text-sm text-gray-800 placeholder:text-gray-400 focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10 resize-none"
                            required
                        ></textarea>
                        <div class="flex items-center justify-between gap-2">
                            <button
                                type="button"
                                @click="triggerFileInput"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50"
                            >
                                Adjuntar archivo
                            </button>
                            <button
                                type="submit"
                                :disabled="!form.content && !form.file"
                                class="inline-flex items-center px-4 py-2 rounded-lg bg-[#465FFF] text-xs font-semibold text-white hover:bg-[#3641F5] disabled:opacity-50"
                            >
                                Publicar Nota
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Línea de tiempo limpia con carril vertical -->
                <div class="p-6 max-h-[600px] overflow-y-auto">
                    <div v-if="filteredTimeline.length === 0" class="py-10 text-center text-sm text-gray-500">
                        No hay actividad registrada para este filtro.
                    </div>

                    <div v-else class="relative border-l-2 border-gray-100 ml-4 space-y-6 pl-6">
                        <template v-for="entry in filteredTimeline" :key="entry.kind + '-' + entry.data.id">
                            <!-- Movimiento automático -->
                            <div v-if="entry.kind === 'log'" class="relative">
                                <span class="absolute -left-[31px] top-1 size-3 rounded-full bg-[#465FFF] ring-4 ring-white"></span>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="text-xs font-semibold text-gray-900 truncate">{{ entry.data.user_name }}</span>
                                        <span class="px-2 py-1 rounded bg-gray-100 text-xs leading-4 font-medium text-gray-600">{{ entry.data.module }}</span>
                                    </div>
                                    <span class="text-xs leading-4 text-gray-500 shrink-0">{{ formatDate(entry.data.created_at) }}</span>
                                </div>
                                <p class="text-xs text-gray-600 mt-1">{{ entry.data.description }}</p>
                            </div>

                            <!-- Nota manual -->
                            <div v-else class="relative">
                                <span class="absolute -left-[35px] top-1 size-5 rounded-full bg-gray-100 border border-gray-200 text-gray-700 flex items-center justify-center text-xs leading-4 font-bold overflow-hidden ring-4 ring-white">
                                    <img v-if="entry.data.user?.foto_path" :src="'/storage/' + entry.data.user.foto_path" class="h-full w-full object-cover" />
                                    <span v-else>{{ getInitials(entry.data.user?.name) }}</span>
                                </span>
                                <div class="rounded-xl border border-gray-200/80 bg-gray-50/60 p-4 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs sm:text-sm font-semibold text-gray-900 truncate">{{ entry.data.user?.name }}</span>
                                        <span class="text-xs leading-4 text-gray-500 shrink-0">{{ formatDate(entry.data.created_at) }}</span>
                                    </div>
                                    <div class="text-xs sm:text-sm text-gray-700 leading-relaxed whitespace-pre-wrap break-words" v-html="renderCommentText(entry.data.content)"></div>
                                    <div v-if="entry.data.file_path" class="pt-1">
                                        <button
                                            v-if="isImage(entry.data.file_path)"
                                            type="button"
                                            @click="verifImageViewer = { url: getFileUrl(entry.data.file_path), banco: entry.data.user?.name || 'Adjunto de Bitácora', producto: formatDate(entry.data.created_at), uploaded_at: null, verified_by: null }"
                                            class="block text-left group/img"
                                        >
                                            <img :src="getFileUrl(entry.data.file_path)" class="max-w-full sm:max-w-xs rounded-xl border border-gray-200 cursor-pointer group-hover/img:opacity-90 transition-opacity" alt="Adjunto de bitácora" />
                                        </button>
                                        <a v-else :href="getFileUrl(entry.data.file_path)" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-medium text-[#465FFF] hover:bg-gray-50">
                                            Descargar archivo adjunto
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODALES -->
        <Teleport to="body">
            <!-- Calendario -->
            <Transition name="clients-modal">
                <div v-if="showCalendar" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm" @click.self="showCalendar = false">
                    <div class="bg-white/95 backdrop-blur-xl rounded-2xl shadow-[0_24px_48px_-12px_rgba(16,24,40,0.22)] border border-gray-200/80 max-w-sm w-full p-6">
                        <div class="flex justify-between items-center mb-4">
                            <span class="text-xs font-semibold text-gray-500 uppercase">{{ monthNames[month] }} {{ year }}</span>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="prevMonth" class="p-1 text-gray-500 hover:text-gray-800 rounded">‹</button>
                                <button type="button" @click="nextMonth" class="p-1 text-gray-500 hover:text-gray-800 rounded">›</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-7 gap-1 text-center text-xs">
                            <span v-for="d in ['D','L','M','M','J','V','S']" :key="d" class="font-semibold text-gray-500 py-1">{{ d }}</span>
                            <div v-for="(date, i) in calendarDays" :key="i" class="p-1">
                                <button
                                    v-if="date"
                                    type="button"
                                    @click="selectDay(date)"
                                    class="w-8 h-8 rounded-lg flex items-center justify-center text-xs transition-colors"
                                    :class="[
                                        selectedDate && date.getTime() === selectedDate.getTime() ? 'bg-[#465FFF] text-white font-bold' : 'hover:bg-gray-100 text-gray-700',
                                        hasNotes(date) && (!selectedDate || date.getTime() !== selectedDate.getTime()) ? 'border border-[#465FFF] text-[#465FFF] font-semibold' : ''
                                    ]"
                                >
                                    {{ date.getDate() }}
                                </button>
                            </div>
                        </div>
                        <div class="mt-4 pt-4 border-t border-gray-100 flex justify-end">
                            <button type="button" @click="showCalendar = false" class="text-xs font-semibold text-gray-600 hover:text-gray-800">Cerrar</button>
                        </div>
                    </div>
                </div>
            </Transition>

            <!-- Visor Inmersivo Pantalla Completa: Imagen (Verificación / Expediente / Bitácora) -->
            <Transition name="clients-modal">
                <div v-if="verifImageViewer" class="fixed inset-0 z-[105] flex flex-col bg-gray-950/95 backdrop-blur-md" @click.self="verifImageViewer = null">
                    <header class="px-6 py-4 border-b border-white/10 bg-gray-950/70 backdrop-blur-md flex items-center justify-between gap-4 shrink-0">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-emerald-400">Vista previa a pantalla completa</p>
                            <h3 class="text-base leading-6 font-semibold text-white truncate">
                                {{ verifImageViewer.banco }} <span v-if="verifImageViewer.producto" class="text-gray-300 font-normal">— {{ verifImageViewer.producto }}</span>
                            </h3>
                            <p v-if="verifImageViewer.uploaded_at || verifImageViewer.verified_by" class="text-xs text-gray-300 mt-1">
                                <span v-if="verifImageViewer.uploaded_at">{{ verifImageViewer.uploaded_at }}</span>
                                <span v-if="verifImageViewer.verified_by"> · {{ verifImageViewer.verified_by }}</span>
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a :href="verifImageViewer.url" target="_blank" class="inline-flex items-center h-8 px-4 rounded-lg border border-white/15 bg-white/10 text-xs font-semibold text-white hover:bg-white/20 transition-colors">
                                Abrir original
                            </a>
                            <button type="button" @click="verifImageViewer = null" class="inline-flex items-center h-8 px-4 rounded-lg bg-white text-xs font-semibold text-gray-900 hover:bg-gray-100 transition-colors">
                                Cerrar · Esc
                            </button>
                        </div>
                    </header>
                    <div class="flex-1 overflow-auto p-6 flex items-center justify-center" @click.self="verifImageViewer = null">
                        <img :src="verifImageViewer.url" class="max-h-[calc(100vh-120px)] max-w-[94vw] w-auto object-contain rounded-xl shadow-[0_24px_48px_-12px_rgba(0,0,0,0.65)] ring-1 ring-white/10" alt="Vista previa" />
                    </div>
                </div>
            </Transition>

            <!-- Visor Inmersivo Pantalla Completa: Documentos y Contratos PDF / Word -->
            <Transition name="clients-modal">
                <div v-if="contractViewer" class="fixed inset-0 z-[100] flex flex-col bg-gray-950/95 backdrop-blur-md">
                    <header class="px-6 py-4 border-b border-white/10 bg-gray-950/70 backdrop-blur-md flex items-center justify-between gap-4 shrink-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="px-2 py-1 rounded-md text-xs leading-4 font-bold uppercase shrink-0" :class="contractViewer.ext === 'pdf' ? 'bg-rose-500/20 text-rose-300 ring-1 ring-rose-400/30' : 'bg-blue-500/20 text-blue-300 ring-1 ring-blue-400/30'">
                                {{ contractViewer.ext || 'DOC' }}
                            </span>
                            <h3 class="text-base leading-6 font-semibold text-white truncate">{{ contractViewer.name }}</h3>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a :href="contractViewer.viewUrl" target="_blank" class="inline-flex items-center h-8 px-4 rounded-lg border border-white/15 bg-white/10 text-xs font-semibold text-white hover:bg-white/20 transition-colors">Abrir en pestaña</a>
                            <a :href="contractViewer.downloadUrl" class="inline-flex items-center h-8 px-4 rounded-lg bg-[#465FFF] text-xs font-semibold text-white hover:bg-[#3641F5] transition-colors">Descargar</a>
                            <button type="button" @click="contractViewer = null" class="inline-flex items-center h-8 px-4 rounded-lg bg-white text-xs font-semibold text-gray-900 hover:bg-gray-100 transition-colors">Cerrar · Esc</button>
                        </div>
                    </header>
                    <div class="flex-1 bg-white">
                        <iframe :src="contractViewer.viewUrl" class="w-full h-full border-0"></iframe>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Editor Word Integrado (ONLYOFFICE Docs) -->
        <OnlyOfficeModal
            :show="onlyOfficeEditor.show"
            :config-url="onlyOfficeEditor.configUrl"
            :fallback-title="onlyOfficeEditor.title"
            @close="closeOnlyOfficeEditor"
        />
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

.clients-panel-enter {
    animation: clientsRise 170ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.clients-drawer-enter-active,
.clients-drawer-leave-active {
    transition: opacity 160ms cubic-bezier(0.22, 1, 0.36, 1), transform 160ms cubic-bezier(0.22, 1, 0.36, 1);
}

.clients-drawer-enter-from,
.clients-drawer-leave-to {
    opacity: 0;
    transform: translateY(-4px);
}

.clients-modal-enter-active,
.clients-modal-leave-active {
    transition: opacity 180ms cubic-bezier(0.22, 1, 0.36, 1);
}

.clients-modal-enter-from,
.clients-modal-leave-to {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .clients-rise,
    .clients-panel-enter,
    .clients-drawer-enter-active,
    .clients-drawer-leave-active,
    .clients-modal-enter-active,
    .clients-modal-leave-active {
        animation: none !important;
        transition: none !important;
    }
}
</style>
