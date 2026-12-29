<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';
import AppInput from '@/Components/AppInput.vue';
import { uploadBankContractsChunked } from '@/utils/chunkedBankContractUpload';

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
    bancosDisponibles: {
        type: Array,
        default: () => [],
    },
    clientId: {
        type: [Number, String],
        default: null,
    },
    savedBancosCount: {
        type: Number,
        default: 0,
    },
});

const emit = defineEmits(['update:modelValue']);

const createEmptyBanco = () => ({
    banco: '',
    codigo_banco: '',
    producto: 'Cuenta Nomina',
    categoria: 'debito',
    abierta: true,
    cuenta_clabe: '',
    numero_cuenta: '',
    cliente_banco: '',
    sucursal: '',
    fecha_apertura: '',
    id_credito: '',
    usuario: '',
    password: '',
    nip_app: '',
    token_app: '',
    banca_linea: {},
    tarjeta_fisica: { numero: '', vigencia: '', cvv: '', nip: '', cc: '' },
    tarjeta_digital: { numero: '', vigencia: '', cvv: '', nip: '' },
    saldo: '',
    fecha_saldo: '',
    tiene_tdc: false,
    fecha_corte: '',
    fecha_corte_exacta: '',
    fecha_pago: '',
    fecha_pago_exacta: '',
    limite: '',
    disponible: '',
    adeudo_pago: '',
    pago_minimo: '',
    observaciones: '',
    contratos: [],
    contratos_files: [],
    lista_para_depositar: false,
    verificacion_banca: null,
    verificacion_banca_file: null,
});

const normalizeRow = (banco) => {
    if (!banco.tarjeta_fisica || typeof banco.tarjeta_fisica !== 'object') {
        banco.tarjeta_fisica = { numero: '', vigencia: '', cvv: '', nip: '', cc: '' };
    }
    if (!banco.tarjeta_digital || typeof banco.tarjeta_digital !== 'object') {
        banco.tarjeta_digital = { numero: '', vigencia: '', cvv: '', nip: '' };
    }
    if (!banco.banca_linea || typeof banco.banca_linea !== 'object') {
        banco.banca_linea = {};
    }
    if (!banco.categoria) {
        banco.categoria = banco.tiene_tdc ? 'tdc' : 'debito';
    }
    if (!Array.isArray(banco.contratos)) {
        banco.contratos = [];
    }
    if (!Array.isArray(banco.contratos_files)) {
        banco.contratos_files = [];
    }
    if (banco.verificacion_banca === undefined) {
        banco.verificacion_banca = null;
    }
    if (banco.verificacion_banca_file === undefined) {
        banco.verificacion_banca_file = null;
    }
    if (banco.lista_para_depositar === undefined) {
        banco.lista_para_depositar = Boolean(banco.verificacion_banca?.path);
    }
};

watch(
    () => props.modelValue,
    (list) => {
        if (Array.isArray(list)) {
            list.forEach(normalizeRow);
        }
    },
    { immediate: true }
);

const agregarBanco = () => {
    emit('update:modelValue', [...props.modelValue, createEmptyBanco()]);
};

const eliminarBanco = (index) => {
    const next = [...props.modelValue];
    next.splice(index, 1);
    emit('update:modelValue', next);
};

const onCategoriaChange = (banco) => {
    banco.tiene_tdc = banco.categoria === 'tdc' || banco.categoria === 'credito';
};

const isCreditCategory = (banco) => {
    return banco.categoria === 'tdc' || banco.categoria === 'credito' || !!banco.tiene_tdc;
};

const bancaLineaKeys = (banco) => {
    return banco.banca_linea && typeof banco.banca_linea === 'object'
        ? Object.keys(banco.banca_linea)
        : [];
};

const formatKeyLabel = (key) => {
    return String(key).replace(/_/g, ' ');
};

// === CONTRATOS POR BANCO (PDF / WORD PESADOS) ===
const uploadingBankIdx = ref(null);
const uploadProgress = ref(0);
const contractError = ref('');
const viewerModal = ref(null); // { name, ext, viewUrl, downloadUrl }

const formatFileSize = (bytes) => {
    if (!bytes) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

const getContractViewUrl = (bankIndex, contractIndex, download = false) => {
    if (!props.clientId) return '#';
    const base = route('clients.bancos.contratos.view', {
        client: props.clientId,
        bankIndex,
        contractIndex,
    });
    return download ? `${base}?download=1` : base;
};

const openViewer = (bankIndex, contractIndex, contrato) => {
    viewerModal.value = {
        name: contrato.name || 'Contrato',
        ext: (contrato.ext || '').toLowerCase(),
        viewUrl: getContractViewUrl(bankIndex, contractIndex, false),
        downloadUrl: getContractViewUrl(bankIndex, contractIndex, true),
    };
};

const handleContractSelect = async (event, banco, bankIndex) => {
    const selected = Array.from(event.target.files || []);
    event.target.value = '';
    if (!selected.length) return;
    contractError.value = '';

    // Si estamos editando una cuenta ya guardada en BD, subimos por bloques de 10 MB (soporta varios GB incluso con Cloudflare)
    if (props.clientId && bankIndex < props.savedBancosCount) {
        uploadingBankIdx.value = bankIndex;
        uploadProgress.value = 0;

        try {
            const data = await uploadBankContractsChunked({
                url: route('clients.bancos.contratos.chunk', { client: props.clientId, bankIndex }),
                files: selected,
                onProgress: (pct) => {
                    uploadProgress.value = pct;
                },
            });
            if (data?.contratos) {
                banco.contratos = data.contratos;
            }
        } catch (err) {
            const status = err?.response?.status;
            contractError.value = status === 413
                ? 'El servidor rechazó el bloque (413). Verifica que Nginx/PHP permitan al menos 20M.'
                : (err?.response?.data?.message || err?.response?.data?.error || 'No se pudo subir el contrato.');
        } finally {
            uploadingBankIdx.value = null;
            uploadProgress.value = 0;
        }
        return;
    }

    // Para cuentas nuevas aún sin guardar (Create o fila recién agregada en Edit), se adjuntan al guardar el formulario
    banco.contratos_files = [...(banco.contratos_files || []), ...selected];
};

const removePendingFile = (banco, fileIdx) => {
    banco.contratos_files.splice(fileIdx, 1);
};

const deleteSavedContract = async (banco, bankIndex, contractIndex, contrato) => {
    if (!confirm(`¿Eliminar el contrato "${contrato.name}"?`)) return;
    contractError.value = '';

    if (props.clientId && bankIndex < props.savedBancosCount) {
        try {
            const { data } = await window.axios.delete(
                route('clients.bancos.contratos.destroy', {
                    client: props.clientId,
                    bankIndex,
                    contractIndex,
                })
            );
            if (data?.contratos) {
                banco.contratos = data.contratos;
            }
        } catch (err) {
            contractError.value = err?.response?.data?.error || 'No se pudo eliminar el contrato.';
        }
    } else {
        banco.contratos.splice(contractIndex, 1);
    }
};
// === VERIFICACIÓN DE ACCESO BANCA (IMAGEN -> LISTA PARA DEPOSITAR) ===
const uploadingVerifIdx = ref(null);
const verifError = ref('');
const verifPreviewModal = ref(null);

const onGlobalKeydown = (e) => {
    if (e.key !== 'Escape') return;
    if (verifPreviewModal.value) { verifPreviewModal.value = null; return; }
    if (viewerModal.value) { viewerModal.value = null; }
};
onMounted(() => window.addEventListener('keydown', onGlobalKeydown));
onUnmounted(() => window.removeEventListener('keydown', onGlobalKeydown));

const handleVerificationSelect = async (event, banco, bankIndex) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    verifError.value = '';

    if (props.clientId && bankIndex < props.savedBancosCount) {
        uploadingVerifIdx.value = bankIndex;
        const formData = new FormData();
        formData.append('image', file);
        try {
            const { data } = await window.axios.post(
                route('clients.bancos.verificacion.store', { client: props.clientId, bankIndex }),
                formData
            );
            banco.verificacion_banca = data?.verificacion_banca || null;
            banco.lista_para_depositar = Boolean(data?.lista_para_depositar);
        } catch (err) {
            verifError.value = err?.response?.data?.message || err?.response?.data?.error || 'No se pudo subir la imagen de verificación.';
        } finally {
            uploadingVerifIdx.value = null;
        }
        return;
    }

    // Para filas nuevas antes de guardar el formulario
    banco.verificacion_banca_file = file;
    banco.lista_para_depositar = true;
};

const removeVerification = async (banco, bankIndex) => {
    if (!confirm('¿Quitar la imagen de verificación de acceso banca?')) return;
    verifError.value = '';

    if (props.clientId && bankIndex < props.savedBancosCount && banco.verificacion_banca?.path) {
        try {
            await window.axios.delete(
                route('clients.bancos.verificacion.destroy', { client: props.clientId, bankIndex })
            );
            banco.verificacion_banca = null;
            banco.lista_para_depositar = false;
        } catch (err) {
            verifError.value = err?.response?.data?.error || 'No se pudo eliminar la verificación.';
        }
    } else {
        banco.verificacion_banca = null;
        banco.verificacion_banca_file = null;
        banco.lista_para_depositar = false;
    }
};
</script>

<template>
    <div class="bg-white/95 p-6 rounded-2xl border border-gray-200/80 shadow-theme-sm">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6 pb-4 border-b border-gray-100">
            <div>
                <h3 class="text-base leading-6 font-semibold text-gray-800 flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                    Cuentas Bancarias, Tarjetas y Créditos
                </h3>
                <p class="text-xs text-gray-500 mt-1">
                    Cada producto alimenta automáticamente los concentrados de Saldos, Bancos y Cortes/Pagos.
                </p>
            </div>
            <button
                type="button"
                @click="agregarBanco"
                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50"
            >
                <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Agregar Producto Bancario
            </button>
        </div>

        <div v-if="modelValue.length === 0" class="p-6 text-center bg-gray-50/60 rounded-xl border border-dashed border-gray-200">
            <p class="text-xs text-gray-500">No se han registrado cuentas bancarias para este afiliado.</p>
            <button type="button" @click="agregarBanco" class="mt-2 text-xs font-semibold text-[#465FFF] hover:underline">
                + Agregar primera cuenta bancaria
            </button>
        </div>

        <div v-else class="space-y-4">
            <div
                v-for="(banco, index) in modelValue"
                :key="index"
                class="p-4 rounded-xl border relative transition-colors"
                :class="banco.verificacion_banca?.path || banco.verificacion_banca_file || banco.lista_para_depositar ? 'bg-emerald-50/30 border-emerald-300' : 'bg-gray-50/75 border-gray-200'"
            >
                <div
                    v-if="banco.verificacion_banca?.path || banco.verificacion_banca_file || banco.lista_para_depositar"
                    class="mb-4 inline-flex items-center gap-2 rounded-full bg-emerald-600 px-2 py-1 text-xs leading-4 font-bold text-white shadow-theme-xs"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    Lista para depositar (Acceso banca verificado)
                </div>
                <button
                    type="button"
                    @click="eliminarBanco(index)"
                    class="absolute top-3 right-3 text-gray-500 hover:text-[#F04438]"
                    title="Eliminar producto bancario"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>

                <!-- Fila 1: Banco, Producto, Categoría, Abierta -->
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 pr-8">
                    <div class="md:col-span-4">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Banco / Institución</label>
                        <select
                            v-model="banco.banco"
                            class="h-10 w-full rounded-lg border border-gray-300 bg-white px-4 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10"
                        >
                            <option value="">Selecciona un banco...</option>
                            <option v-for="b in bancosDisponibles" :key="b.clave" :value="b.nombre_corto">
                                {{ b.clave }} - {{ b.nombre_corto }}
                            </option>
                        </select>
                    </div>

                    <div class="md:col-span-3">
                        <AppInput label="Producto / Tipo de Cuenta" v-model="banco.producto" placeholder="Ej. Cuenta Nomina, TDC Azul" />
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Categoría</label>
                        <select
                            v-model="banco.categoria"
                            @change="onCategoriaChange(banco)"
                            class="h-10 w-full rounded-lg border border-gray-300 bg-white px-4 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10"
                        >
                            <option value="debito">Débito / Nómina / Inversión</option>
                            <option value="tdc">Tarjeta de Crédito (TDC)</option>
                            <option value="credito">Crédito / Préstamo (CP)</option>
                            <option value="acceso">Solo Acceso App / Línea</option>
                            <option value="terminal">Terminal Point</option>
                        </select>
                    </div>

                    <div class="md:col-span-2 flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 cursor-pointer">
                            <input
                                type="checkbox"
                                v-model="banco.abierta"
                                class="rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]/20"
                            />
                            Cuenta Abierta
                        </label>
                    </div>
                </div>

                <!-- Fila 2: CLABE, Cuenta, Usuario, Contraseña -->
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mt-4">
                    <div class="md:col-span-3">
                        <AppInput label="CLABE" v-model="banco.cuenta_clabe" placeholder="18 dígitos" maxlength="30" />
                    </div>
                    <div class="md:col-span-3">
                        <AppInput label="No. de Cuenta" v-model="banco.numero_cuenta" placeholder="Número de cuenta" maxlength="50" />
                    </div>
                    <div class="md:col-span-3">
                        <AppInput label="Usuario App" v-model="banco.usuario" placeholder="Usuario" />
                    </div>
                    <div class="md:col-span-3">
                        <AppInput label="Contraseña App" v-model="banco.password" type="text" placeholder="Contraseña" />
                    </div>
                </div>

                <!-- Fila 3: Saldos (Débito) -->
                <div v-if="banco.categoria === 'debito'" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4 pt-4 border-t border-gray-200/80">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Saldo Disponible ($)</label>
                        <input
                            type="number"
                            step="0.01"
                            v-model="banco.saldo"
                            placeholder="0.00"
                            class="h-10 w-full rounded-lg border border-gray-300 px-4 text-sm text-gray-800 focus:border-[#465FFF] focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Fecha / Nota de Saldo</label>
                        <input
                            type="text"
                            v-model="banco.fecha_saldo"
                            placeholder="YYYY-MM-DD"
                            class="h-10 w-full rounded-lg border border-gray-300 px-4 text-sm text-gray-800 focus:border-[#465FFF] focus:outline-none"
                        />
                    </div>
                </div>

                <!-- Fila 3: Importes y Fechas (TDC / Crédito) -->
                <div v-if="isCreditCategory(banco)" class="mt-4 pt-4 border-t border-amber-200/80 space-y-4">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Límite ($)</label>
                            <input type="number" step="0.01" v-model="banco.limite" placeholder="0.00" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Disponible ($)</label>
                            <input type="number" step="0.01" v-model="banco.disponible" placeholder="0.00" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-red-700 mb-1">Adeudo / Pago ($)</label>
                            <input type="number" step="0.01" v-model="banco.adeudo_pago" placeholder="0.00" class="h-10 w-full rounded-lg border border-red-200 px-2 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Pago Mínimo ($)</label>
                            <input type="number" step="0.01" v-model="banco.pago_minimo" placeholder="0.00" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs text-gray-800" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-amber-800 mb-1">Día Corte (1-31)</label>
                            <input type="number" min="1" max="31" v-model="banco.fecha_corte" placeholder="Ej. 15" class="h-10 w-full rounded-lg border border-amber-300 px-2 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Fecha Corte Exacta</label>
                            <input type="text" v-model="banco.fecha_corte_exacta" placeholder="YYYY-MM-DD" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-red-800 mb-1">Día Pago (1-31)</label>
                            <input type="number" min="1" max="31" v-model="banco.fecha_pago" placeholder="Ej. 5" class="h-10 w-full rounded-lg border border-red-300 px-2 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Fecha Pago Exacta</label>
                            <input type="text" v-model="banco.fecha_pago_exacta" placeholder="YYYY-MM-DD" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs text-gray-800" />
                        </div>
                    </div>
                </div>

                <!-- Detalles avanzados colapsables -->
                <details class="mt-4 rounded-lg border border-gray-200 bg-white px-4 py-2">
                    <summary class="cursor-pointer text-xs font-semibold text-gray-600 hover:text-[#465FFF] select-none">
                        Tarjetas (Física / Digital), NIP/Token y Datos Bancarios Extra
                    </summary>

                    <div class="mt-4 pt-4 border-t border-gray-100 space-y-4">
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                            <div>
                                <label class="block text-xs leading-4 font-medium text-gray-600 mb-1">No. Cliente</label>
                                <input type="text" v-model="banco.cliente_banco" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                            </div>
                            <div>
                                <label class="block text-xs leading-4 font-medium text-gray-600 mb-1">Sucursal</label>
                                <input type="text" v-model="banco.sucursal" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                            </div>
                            <div>
                                <label class="block text-xs leading-4 font-medium text-gray-600 mb-1">Fecha Apertura</label>
                                <input type="text" v-model="banco.fecha_apertura" placeholder="YYYY-MM-DD" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                            </div>
                            <div>
                                <label class="block text-xs leading-4 font-medium text-gray-600 mb-1">NIP App</label>
                                <input type="text" v-model="banco.nip_app" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                            </div>
                            <div>
                                <label class="block text-xs leading-4 font-medium text-gray-600 mb-1">Token / Clave Seg.</label>
                                <input type="text" v-model="banco.token_app" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                            </div>
                        </div>

                        <div v-if="banco.tarjeta_fisica">
                            <p class="text-xs leading-4 font-bold uppercase tracking-wider text-gray-500 mb-2">Tarjeta Física</p>
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                                <div class="col-span-2">
                                    <input type="text" v-model="banco.tarjeta_fisica.numero" placeholder="Número (16 dígitos)" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs font-mono tabular-nums" />
                                </div>
                                <input type="text" v-model="banco.tarjeta_fisica.vigencia" placeholder="Vigencia (MM/AA)" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                                <input type="text" v-model="banco.tarjeta_fisica.cvv" placeholder="CVV" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" v-model="banco.tarjeta_fisica.nip" placeholder="NIP" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                                    <input type="text" v-model="banco.tarjeta_fisica.cc" placeholder="CC" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                                </div>
                            </div>
                        </div>

                        <div v-if="banco.tarjeta_digital">
                            <p class="text-xs leading-4 font-bold uppercase tracking-wider text-gray-500 mb-2">Tarjeta Digital</p>
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                                <div class="col-span-2">
                                    <input type="text" v-model="banco.tarjeta_digital.numero" placeholder="Número digital" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs font-mono tabular-nums" />
                                </div>
                                <input type="text" v-model="banco.tarjeta_digital.vigencia" placeholder="Vigencia (MM/AA)" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                                <input type="text" v-model="banco.tarjeta_digital.cvv" placeholder="CVV" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                                <input type="text" v-model="banco.tarjeta_digital.nip" placeholder="NIP" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                            </div>
                        </div>

                        <div v-if="bancaLineaKeys(banco).length > 0">
                            <p class="text-xs leading-4 font-bold uppercase tracking-wider text-gray-500 mb-2">Banca en Línea</p>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <div v-for="k in bancaLineaKeys(banco)" :key="k">
                                    <label class="block text-xs leading-4 font-medium text-gray-600 mb-1 capitalize">{{ formatKeyLabel(k) }}</label>
                                    <input type="text" v-model="banco.banca_linea[k]" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs font-mono tabular-nums" />
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <div>
                                <label class="block text-xs leading-4 font-medium text-gray-600 mb-1">ID Crédito</label>
                                <input type="text" v-model="banco.id_credito" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs font-mono tabular-nums" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs leading-4 font-medium text-gray-600 mb-1">Observaciones</label>
                                <input type="text" v-model="banco.observaciones" class="h-10 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                            </div>
                        </div>
                    </div>
                </details>

                <!-- Verificación de Acceso Banca (Imagen -> Lista para depositar) -->
                <div class="mt-4 pt-4 border-t space-y-2" :class="banco.verificacion_banca?.path || banco.verificacion_banca_file ? 'border-emerald-200/80' : 'border-gray-200/80'">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold text-gray-800 flex items-center gap-2">
                                <svg class="w-4 h-4" :class="banco.verificacion_banca?.path || banco.verificacion_banca_file ? 'text-emerald-600' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Verificación de acceso banca
                            </p>
                            <p class="text-xs leading-4 text-gray-500">
                                Sube una captura de pantalla del acceso a la banca para marcar esta cuenta como <strong>Lista para depositar</strong>.
                            </p>
                        </div>

                        <label
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-300 hover:bg-emerald-100 cursor-pointer transition-colors shrink-0"
                            :class="uploadingVerifIdx === index ? 'opacity-60 pointer-events-none' : ''"
                        >
                            <input
                                type="file"
                                class="hidden"
                                accept="image/jpeg,image/png,image/webp,image/*"
                                :disabled="uploadingVerifIdx === index"
                                @change="handleVerificationSelect($event, banco, index)"
                            />
                            <span>{{ uploadingVerifIdx === index ? 'Subiendo...' : (banco.verificacion_banca?.path || banco.verificacion_banca_file ? 'Cambiar imagen' : 'Subir imagen') }}</span>
                        </label>
                    </div>

                    <p v-if="verifError" class="text-xs text-rose-600 font-medium">{{ verifError }}</p>

                    <div v-if="banco.verificacion_banca?.path" class="flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-white p-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <button
                                type="button"
                                @click="verifPreviewModal = { url: '/storage/' + banco.verificacion_banca.path, banco: banco.banco, producto: banco.producto }"
                                class="h-10 w-10 rounded-md overflow-hidden border border-emerald-200 shrink-0 bg-gray-100"
                            >
                                <img :src="'/storage/' + banco.verificacion_banca.path" class="h-full w-full object-cover" alt="Verificación banca" />
                            </button>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-emerald-700 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Lista para depositar
                                </p>
                                <p class="text-xs leading-4 text-gray-500 truncate">{{ banco.verificacion_banca.name }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="verifPreviewModal = { url: '/storage/' + banco.verificacion_banca.path, banco: banco.banco, producto: banco.producto }"
                                class="px-2 py-1 rounded-md bg-emerald-50 border border-emerald-200 text-xs leading-4 font-semibold text-emerald-700 hover:bg-emerald-100"
                            >
                                Ver
                            </button>
                            <button
                                type="button"
                                @click="removeVerification(banco, index)"
                                class="px-2 py-1 rounded-md bg-white border border-rose-200 text-xs leading-4 font-semibold text-rose-600 hover:bg-rose-50"
                            >
                                Quitar
                            </button>
                        </div>
                    </div>

                    <div v-else-if="banco.verificacion_banca_file" class="flex items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50/70 px-4 py-2 text-xs">
                        <span class="truncate text-amber-900 font-medium">
                            Imagen lista para guardar: {{ banco.verificacion_banca_file.name }}
                        </span>
                        <button type="button" @click="removeVerification(banco, index)" class="text-rose-600 font-semibold text-xs leading-4 hover:underline shrink-0">
                            Quitar
                        </button>
                    </div>
                </div>

                <!-- Contratos del Banco (PDF / Word pesados) -->
                <div class="mt-4 pt-4 border-t border-gray-200/80 space-y-2">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold text-gray-800 flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                Contratos del Banco (PDF / Word)
                                <span v-if="banco.contratos?.length" class="px-2 py-1 rounded-full text-xs leading-4 font-bold bg-[#ECF3FF] text-[#465FFF]">
                                    {{ banco.contratos.length }}
                                </span>
                            </p>
                            <p class="text-xs leading-4 text-gray-500">Soporta archivos PDF, DOC y DOCX muy pesados (hasta 5 GB c/u, carga automática por bloques).</p>
                        </div>

                        <label
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold bg-[#ECF3FF] text-[#465FFF] border border-[#465FFF]/30 hover:bg-[#DDE9FF] cursor-pointer transition-colors shrink-0"
                            :class="uploadingBankIdx === index ? 'opacity-60 pointer-events-none' : ''"
                        >
                            <input
                                type="file"
                                class="hidden"
                                accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                multiple
                                :disabled="uploadingBankIdx === index"
                                @change="handleContractSelect($event, banco, index)"
                            />
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                            <span>{{ uploadingBankIdx === index ? `Subiendo ${uploadProgress}%` : 'Subir Contrato(s)' }}</span>
                        </label>
                    </div>

                    <div v-if="uploadingBankIdx === index" class="space-y-1">
                        <div class="w-full h-2 rounded-full bg-gray-100 overflow-hidden">
                            <div class="h-full bg-[#465FFF] transition-all duration-200" :style="{ width: `${uploadProgress}%` }"></div>
                        </div>
                    </div>

                    <p v-if="contractError" class="text-xs text-rose-600 font-medium">{{ contractError }}</p>

                    <!-- Contratos ya guardados -->
                    <div v-if="banco.contratos && banco.contratos.length > 0" class="space-y-2">
                        <div
                            v-for="(contrato, cIdx) in banco.contratos"
                            :key="contrato.path || cIdx"
                            class="flex items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-50/70 px-4 py-2 text-xs"
                        >
                            <div class="flex items-center gap-2 min-w-0">
                                <span
                                    class="px-2 py-1 rounded text-xs leading-4 font-bold uppercase shrink-0"
                                    :class="(contrato.ext || '').toLowerCase() === 'pdf' ? 'bg-rose-100 text-rose-700' : 'bg-blue-100 text-blue-700'"
                                >
                                    {{ contrato.ext || 'DOC' }}
                                </span>
                                <span class="font-medium text-gray-800 truncate" :title="contrato.name">{{ contrato.name }}</span>
                                <span v-if="contrato.size" class="text-xs leading-4 text-gray-500 shrink-0">({{ formatFileSize(contrato.size) }})</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    v-if="clientId && index < savedBancosCount"
                                    type="button"
                                    @click="openViewer(index, cIdx, contrato)"
                                    class="px-2 py-1 rounded-md bg-white border border-gray-200 text-xs leading-4 font-semibold text-[#465FFF] hover:bg-[#ECF3FF]"
                                >
                                    Ver
                                </button>
                                <a
                                    v-if="clientId && index < savedBancosCount"
                                    :href="getContractViewUrl(index, cIdx, true)"
                                    class="px-2 py-1 rounded-md bg-white border border-gray-200 text-xs leading-4 font-semibold text-gray-700 hover:bg-gray-100"
                                >
                                    Descargar
                                </a>
                                <button
                                    type="button"
                                    @click="deleteSavedContract(banco, index, cIdx, contrato)"
                                    class="px-2 py-1 rounded-md bg-white border border-rose-200 text-xs leading-4 font-semibold text-rose-600 hover:bg-rose-50"
                                >
                                    Eliminar
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Contratos pendientes de guardar (en alta o fila nueva) -->
                    <div v-if="banco.contratos_files && banco.contratos_files.length > 0" class="space-y-2">
                        <p class="text-xs leading-4 font-semibold text-amber-700">Por guardar al enviar el formulario:</p>
                        <div
                            v-for="(pf, pIdx) in banco.contratos_files"
                            :key="pIdx"
                            class="flex items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50/60 px-4 py-2 text-xs"
                        >
                            <span class="truncate text-amber-900 font-medium">{{ pf.name }} ({{ formatFileSize(pf.size) }})</span>
                            <button type="button" @click="removePendingFile(banco, pIdx)" class="text-rose-600 font-semibold text-xs leading-4 hover:underline shrink-0">
                                Quitar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Visor Inmersivo Pantalla Completa: Imagen de Verificación de Acceso Banca -->
        <Teleport to="body">
            <Transition name="bank-modal">
                <div
                    v-if="verifPreviewModal"
                    class="fixed inset-0 z-[105] flex flex-col bg-gray-950/95 backdrop-blur-md"
                    @click.self="verifPreviewModal = null"
                >
                    <header class="px-6 py-4 border-b border-white/10 bg-gray-950/70 backdrop-blur-md flex items-center justify-between gap-4 shrink-0">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-emerald-400">Verificación de acceso banca</p>
                            <h3 class="text-base leading-6 font-semibold text-white truncate">
                                {{ verifPreviewModal.banco }} {{ verifPreviewModal.producto ? `(${verifPreviewModal.producto})` : '' }}
                            </h3>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a :href="verifPreviewModal.url" target="_blank" class="inline-flex items-center h-8 px-4 rounded-lg border border-white/15 bg-white/10 text-xs font-semibold text-white hover:bg-white/20 transition-colors">
                                Abrir original
                            </a>
                            <button
                                type="button"
                                @click="verifPreviewModal = null"
                                class="inline-flex items-center h-8 px-4 rounded-lg bg-white text-xs font-semibold text-gray-900 hover:bg-gray-100 transition-colors"
                            >
                                Cerrar · Esc
                            </button>
                        </div>
                    </header>
                    <div class="flex-1 overflow-auto p-6 flex items-center justify-center" @click.self="verifPreviewModal = null">
                        <img :src="verifPreviewModal.url" class="max-h-[calc(100vh-120px)] max-w-[94vw] w-auto object-contain rounded-xl shadow-[0_24px_48px_-12px_rgba(0,0,0,0.65)] ring-1 ring-white/10" alt="Verificación de acceso banca" />
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Visor Inmersivo Pantalla Completa: Contratos PDF / Word -->
        <Teleport to="body">
            <Transition name="bank-modal">
                <div
                    v-if="viewerModal"
                    class="fixed inset-0 z-[100] flex flex-col bg-gray-950/95 backdrop-blur-md"
                >
                    <header class="px-6 py-4 border-b border-white/10 bg-gray-950/70 backdrop-blur-md flex items-center justify-between gap-4 shrink-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span
                                class="px-2 py-1 rounded-md text-xs leading-4 font-bold uppercase shrink-0"
                                :class="viewerModal.ext === 'pdf' ? 'bg-rose-500/20 text-rose-300 ring-1 ring-rose-400/30' : 'bg-blue-500/20 text-blue-300 ring-1 ring-blue-400/30'"
                            >
                                {{ viewerModal.ext || 'DOC' }}
                            </span>
                            <h3 class="text-base leading-6 font-semibold text-white truncate">{{ viewerModal.name }}</h3>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a
                                :href="viewerModal.viewUrl"
                                target="_blank"
                                class="inline-flex items-center h-8 px-4 rounded-lg border border-white/15 bg-white/10 text-xs font-semibold text-white hover:bg-white/20 transition-colors"
                            >
                                Abrir en pestaña
                            </a>
                            <a
                                :href="viewerModal.downloadUrl"
                                class="inline-flex items-center h-8 px-4 rounded-lg bg-[#465FFF] text-xs font-semibold text-white hover:bg-[#3641F5] transition-colors"
                            >
                                Descargar
                            </a>
                            <button
                                type="button"
                                @click="viewerModal = null"
                                class="inline-flex items-center h-8 px-4 rounded-lg bg-white text-xs font-semibold text-gray-900 hover:bg-gray-100 transition-colors"
                            >
                                Cerrar · Esc
                            </button>
                        </div>
                    </header>
                    <div class="flex-1 bg-white">
                        <iframe :src="viewerModal.viewUrl" class="w-full h-full border-0"></iframe>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
.bank-modal-enter-active,
.bank-modal-leave-active {
    transition: opacity 180ms cubic-bezier(0.22, 1, 0.36, 1);
}

.bank-modal-enter-from,
.bank-modal-leave-to {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .bank-modal-enter-active,
    .bank-modal-leave-active {
        transition: none !important;
    }
}
</style>
