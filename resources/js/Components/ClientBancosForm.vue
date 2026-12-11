<script setup>
import { watch } from 'vue';
import AppInput from '@/Components/AppInput.vue';

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
    bancosDisponibles: {
        type: Array,
        default: () => [],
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
</script>

<template>
    <div class="bg-white p-6 rounded-2xl border border-gray-200 shadow-theme-xs">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-5 pb-3 border-b border-gray-100">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                    Cuentas Bancarias, Tarjetas y Créditos
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Cada producto alimenta automáticamente los concentrados de Saldos, Bancos y Cortes/Pagos.
                </p>
            </div>
            <button
                type="button"
                @click="agregarBanco"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50"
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
                class="p-4 bg-gray-50/75 rounded-xl border border-gray-200 relative"
            >
                <button
                    type="button"
                    @click="eliminarBanco(index)"
                    class="absolute top-3 right-3 text-gray-400 hover:text-[#F04438]"
                    title="Eliminar producto bancario"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>

                <!-- Fila 1: Banco, Producto, Categoría, Abierta -->
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 pr-8">
                    <div class="md:col-span-4">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Banco / Institución</label>
                        <select
                            v-model="banco.banco"
                            class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10"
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
                            class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10"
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
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 mt-3">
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
                <div v-if="banco.categoria === 'debito'" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mt-3 p-3 bg-white rounded-xl border border-gray-200">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Saldo Disponible ($)</label>
                        <input
                            type="number"
                            step="0.01"
                            v-model="banco.saldo"
                            placeholder="0.00"
                            class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm text-gray-800 focus:border-[#465FFF] focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Fecha / Nota de Saldo</label>
                        <input
                            type="text"
                            v-model="banco.fecha_saldo"
                            placeholder="YYYY-MM-DD"
                            class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm text-gray-800 focus:border-[#465FFF] focus:outline-none"
                        />
                    </div>
                </div>

                <!-- Fila 3: Importes y Fechas (TDC / Crédito) -->
                <div v-if="isCreditCategory(banco)" class="mt-3 p-3.5 bg-white rounded-xl border border-amber-200/80 space-y-3">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Límite ($)</label>
                            <input type="number" step="0.01" v-model="banco.limite" placeholder="0.00" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Disponible ($)</label>
                            <input type="number" step="0.01" v-model="banco.disponible" placeholder="0.00" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-red-700 mb-1">Adeudo / Pago ($)</label>
                            <input type="number" step="0.01" v-model="banco.adeudo_pago" placeholder="0.00" class="h-9 w-full rounded-lg border border-red-200 px-2.5 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Pago Mínimo ($)</label>
                            <input type="number" step="0.01" v-model="banco.pago_minimo" placeholder="0.00" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs text-gray-800" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-amber-800 mb-1">Día Corte (1-31)</label>
                            <input type="number" min="1" max="31" v-model="banco.fecha_corte" placeholder="Ej. 15" class="h-9 w-full rounded-lg border border-amber-300 px-2.5 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Fecha Corte Exacta</label>
                            <input type="text" v-model="banco.fecha_corte_exacta" placeholder="YYYY-MM-DD" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-red-800 mb-1">Día Pago (1-31)</label>
                            <input type="number" min="1" max="31" v-model="banco.fecha_pago" placeholder="Ej. 5" class="h-9 w-full rounded-lg border border-red-300 px-2.5 text-xs text-gray-800" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Fecha Pago Exacta</label>
                            <input type="text" v-model="banco.fecha_pago_exacta" placeholder="YYYY-MM-DD" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs text-gray-800" />
                        </div>
                    </div>
                </div>

                <!-- Detalles avanzados colapsables -->
                <details class="mt-3 rounded-lg border border-gray-200 bg-white px-3.5 py-2.5">
                    <summary class="cursor-pointer text-xs font-semibold text-gray-600 hover:text-[#465FFF] select-none">
                        Tarjetas (Física / Digital), NIP/Token y Datos Bancarios Extra
                    </summary>

                    <div class="mt-3 pt-3 border-t border-gray-100 space-y-4">
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">No. Cliente</label>
                                <input type="text" v-model="banco.cliente_banco" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">Sucursal</label>
                                <input type="text" v-model="banco.sucursal" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">Fecha Apertura</label>
                                <input type="text" v-model="banco.fecha_apertura" placeholder="YYYY-MM-DD" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">NIP App</label>
                                <input type="text" v-model="banco.nip_app" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">Token / Clave Seg.</label>
                                <input type="text" v-model="banco.token_app" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs" />
                            </div>
                        </div>

                        <div v-if="banco.tarjeta_fisica">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Tarjeta Física</p>
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                                <div class="col-span-2">
                                    <input type="text" v-model="banco.tarjeta_fisica.numero" placeholder="Número (16 dígitos)" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs font-mono" />
                                </div>
                                <input type="text" v-model="banco.tarjeta_fisica.vigencia" placeholder="Vigencia (MM/AA)" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs" />
                                <input type="text" v-model="banco.tarjeta_fisica.cvv" placeholder="CVV" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs" />
                                <div class="grid grid-cols-2 gap-1.5">
                                    <input type="text" v-model="banco.tarjeta_fisica.nip" placeholder="NIP" class="h-9 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                                    <input type="text" v-model="banco.tarjeta_fisica.cc" placeholder="CC" class="h-9 w-full rounded-lg border border-gray-300 px-2 text-xs" />
                                </div>
                            </div>
                        </div>

                        <div v-if="banco.tarjeta_digital">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Tarjeta Digital</p>
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                                <div class="col-span-2">
                                    <input type="text" v-model="banco.tarjeta_digital.numero" placeholder="Número digital" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs font-mono" />
                                </div>
                                <input type="text" v-model="banco.tarjeta_digital.vigencia" placeholder="Vigencia (MM/AA)" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs" />
                                <input type="text" v-model="banco.tarjeta_digital.cvv" placeholder="CVV" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs" />
                                <input type="text" v-model="banco.tarjeta_digital.nip" placeholder="NIP" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs" />
                            </div>
                        </div>

                        <div v-if="bancaLineaKeys(banco).length > 0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Banca en Línea</p>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <div v-for="k in bancaLineaKeys(banco)" :key="k">
                                    <label class="block text-[11px] font-medium text-gray-600 mb-1 capitalize">{{ formatKeyLabel(k) }}</label>
                                    <input type="text" v-model="banco.banca_linea[k]" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs font-mono" />
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">ID Crédito</label>
                                <input type="text" v-model="banco.id_credito" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs font-mono" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">Observaciones</label>
                                <input type="text" v-model="banco.observaciones" class="h-9 w-full rounded-lg border border-gray-300 px-2.5 text-xs" />
                            </div>
                        </div>
                    </div>
                </details>
            </div>
        </div>
    </div>
</template>
