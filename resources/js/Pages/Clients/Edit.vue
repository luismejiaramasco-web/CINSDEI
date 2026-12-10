<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import AppInput from '@/Components/AppInput.vue';
import AppModal from '@/Components/AppModal.vue';
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, watch } from 'vue';

const props = defineProps({
    client: Object,
    regimenes: Array,
    sat_bancos: Array,
});

const showModal = ref(false);

const normalizarContactos = (data) => {
    if (Array.isArray(data) && data.length > 0) return data;
    if (typeof data === 'object' && data !== null) {
        const arrayData = Object.values(data);
        if (arrayData.length > 0) return arrayData;
    }
    return [];
};

const normalizarBancos = (data) => {
    if (Array.isArray(data) && data.length > 0) return data;
    if (typeof data === 'object' && data !== null) {
        const arrayData = Object.values(data);
        if (arrayData.length > 0) return arrayData;
    }
    return [];
};

const form = useForm({
    _method: 'PUT',
    clave: props.client.clave || '',
    tipo_persona: props.client.tipo_persona || 'fisica',
    rfc: props.client.rfc || '',
    curp: props.client.curp || '',
    razon_social: props.client.razon_social || '',
    especialidades: props.client.especialidades || '',
    actividades_padron: props.client.actividades_padron || '',
    sat_regimen_fiscal: props.client.sat_regimen_fiscal || '',
    cp: props.client.cp || '',
    calle: props.client.calle || '',
    numero_ext: props.client.numero_ext || '',
    numero_int: props.client.numero_int || '',
    colonia: props.client.colonia || '',
    municipio: props.client.municipio || '',
    estado: props.client.estado || '',
    constancia_file: null,
    contactos: normalizarContactos(props.client.contactos),
    bancos: normalizarBancos(props.client.bancos),
});

const regimenesDisponibles = computed(() => props.regimenes || []);
const bancosDisponibles = computed(() => props.sat_bancos || []);

const agregarContacto = () => form.contactos.push({ nombre: '', puesto: '', telefono: '', whatsapp: '', email: '' });
const eliminarContacto = (index) => form.contactos.splice(index, 1);

const agregarBanco = () => form.bancos.push({ banco: '', cuenta_clabe: '', usuario: '', password: '', tiene_tdc: false, fecha_corte: '', fecha_pago: '' });
const eliminarBanco = (index) => form.bancos.splice(index, 1);

const colonias = ref([]);
const cargandoCP = ref(false);

onMounted(async () => {
    if(form.cp && form.cp.length === 5) await buscarCP(false);
});

const buscarCP = async (limpiarSeleccion = true) => {
    const cp = String(form.cp || '').trim();
    if (cp.length === 5) {
        cargandoCP.value = true;
        try {
            const response = await fetch(`/api/cp/${cp}`);
            const data = await response.json();
            if (data.length > 0) {
                colonias.value = data;
                form.municipio = data[0].municipio;
                form.estado = data[0].estado;
                form.colonia = form.colonia || data[0].asentamiento || '';
            } else {
                colonias.value = [];
            }
        } catch (error) { 
            console.error(error); 
        } finally { 
            cargandoCP.value = false; 
        }
    }
};

watch(() => form.cp, (newVal, oldVal) => {
    if (newVal && String(newVal).trim().length === 5 && newVal !== oldVal) {
        buscarCP(true);
    }
});

const submit = () => {
    form.post(route('clients.update', props.client.id), {
        forceFormData: true,
        onSuccess: () => {
            showModal.value = true;
        }
    });
};

const irDashboard = () => router.get(route('dashboard'));
</script>

<template>
    <Head :title="'Editar: ' + client.razon_social" />

    <AuthenticatedLayout>
        <AppModal :show="showModal" type="success" maxWidth="sm" title="Actualizado" @close="irDashboard">
            <template #icon>
                <svg class="h-8 w-8 text-[#12B76A]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
            </template>
            <p class="text-sm text-gray-600">La información del cliente se ha actualizado correctamente.</p>
            <template #footer>
                <div class="flex flex-col sm:flex-row gap-2 w-full">
                    <button type="button" @click="showModal = false" class="flex-1 rounded-lg bg-[#465FFF] px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5]">
                        Seguir Editando
                    </button>
                    <button type="button" @click="irDashboard" class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                        Volver al Dashboard
                    </button>
                </div>
            </template>
        </AppModal>

        <div class="space-y-6 max-w-5xl mx-auto">
            <!-- Header TailAdmin -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Editar Afiliado</h1>
                    <p class="text-sm text-gray-500 mt-1">Actualización de datos para CFDI 4.0 y operaciones de {{ client.razon_social }}.</p>
                </div>
                <div class="flex items-center gap-3">
                    <Link :href="route('clients.show', client.id)" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                        Ver Expediente
                    </Link>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Banner de Errores Global -->
                <div v-if="Object.keys(form.errors).length > 0" class="p-4 rounded-xl bg-red-50 border border-red-200 text-[#F04438] text-sm">
                    <p class="font-semibold mb-1">Por favor verifica los siguientes campos:</p>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        <li v-for="(error, key) in form.errors" :key="key">{{ error }}</li>
                    </ul>
                </div>

                <!-- Tarjeta 1: Identidad Fiscal -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                </svg>
                                Datos Fiscales
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Tipo de persona y datos ante el SAT.</p>
                        </div>

                        <div class="inline-flex rounded-lg bg-gray-100 p-1 border border-gray-200">
                            <button type="button" @click="form.tipo_persona = 'fisica'" 
                                class="rounded-md px-4 py-1.5 text-xs font-semibold transition-all"
                                :class="form.tipo_persona === 'fisica' ? 'bg-white text-[#465FFF] shadow-theme-xs' : 'text-gray-500 hover:text-gray-800'">
                                Persona Física
                            </button>
                            <button type="button" @click="form.tipo_persona = 'moral'" 
                                class="rounded-md px-4 py-1.5 text-xs font-semibold transition-all"
                                :class="form.tipo_persona === 'moral' ? 'bg-white text-[#465FFF] shadow-theme-xs' : 'text-gray-500 hover:text-gray-800'">
                                Persona Moral
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <div class="md:col-span-3">
                            <AppInput label="Clave Padrón" v-model="form.clave" :error="form.errors.clave" placeholder="Ej. 0002" />
                        </div>
                        <div class="md:col-span-4">
                            <AppInput label="RFC *" v-model="form.rfc" :error="form.errors.rfc" :maxlength="form.tipo_persona === 'fisica' ? 13 : 12" placeholder="XAXX010101000" />
                        </div>
                        <div class="md:col-span-5">
                            <AppInput label="CURP" v-model="form.curp" :error="form.errors.curp" maxlength="18" placeholder="18 caracteres" />
                        </div>
                        <div class="md:col-span-12">
                            <AppInput label="Razón Social / Nombre Completo *" v-model="form.razon_social" :error="form.errors.razon_social" placeholder="Nombre o Razón Social" />
                        </div>
                        <div class="md:col-span-12">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Especialidades en Padrón de Proveedores</label>
                            <textarea v-model="form.especialidades" rows="2" placeholder="Ej. Venta de alimentos e instrumentos de limpieza en general (jarcería)..." class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10"></textarea>
                        </div>
                        <div class="md:col-span-12">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Actividades en Padrón de Proveedores</label>
                            <textarea v-model="form.actividades_padron" rows="2" placeholder="Ej. Otros intermediarios de comercio al por mayor, Comercio al por menor en tiendas de abarrotes..." class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10"></textarea>
                        </div>
                        <div class="md:col-span-12">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Régimen Fiscal (SAT)</label>
                            <select v-model="form.sat_regimen_fiscal" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10">
                                <option value="">Selecciona una opción...</option>
                                <option v-for="regimen in regimenesDisponibles" :key="regimen.id" :value="regimen.id">{{ regimen.id }} - {{ regimen.texto }}</option>
                            </select>
                            <div v-if="form.errors.sat_regimen_fiscal" class="text-[#F04438] text-xs mt-1 font-medium">{{ form.errors.sat_regimen_fiscal }}</div>
                        </div>

                        <!-- Constancia Fiscal -->
                        <div class="md:col-span-12">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Constancia de Situación Fiscal (PDF)</label>
                            
                            <div v-if="client.constancia_path" class="mb-3 flex items-center justify-between p-3 bg-[#12B76A]/10 border border-[#12B76A]/20 rounded-xl">
                                <div class="flex items-center gap-2">
                                    <svg class="w-5 h-5 text-[#12B76A]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="text-xs font-semibold text-[#12B76A]">Documento cargado actualmente en expediente</span>
                                </div>
                                <a :href="'/storage/' + client.constancia_path" target="_blank" class="text-xs font-semibold text-[#465FFF] hover:underline">
                                    Ver Actual
                                </a>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-4 items-center p-4 bg-gray-50/75 border-2 border-dashed border-gray-300 rounded-xl hover:border-[#465FFF] transition-colors">
                                <div class="bg-white p-2.5 rounded-lg shadow-theme-xs text-[#465FFF] border border-gray-200">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div class="flex-1 w-full text-center sm:text-left">
                                    <input 
                                        type="file" 
                                        @change="form.constancia_file = $event.target.files[0]"
                                        accept=".pdf"
                                        class="block w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#465FFF] file:text-white hover:file:bg-[#3641F5] cursor-pointer"
                                    />
                                    <p v-if="form.constancia_file" class="mt-1.5 text-xs text-[#12B76A] font-semibold flex items-center gap-1">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Archivo seleccionado: {{ form.constancia_file.name }}
                                    </p>
                                    <p v-else class="mt-1 text-[11px] text-gray-400">Si seleccionas un archivo nuevo, reemplazará al actual (máx. 20MB en formato PDF).</p>
                                </div>
                            </div>
                            <div v-if="form.errors.constancia_file" class="text-[#F04438] text-xs mt-1 font-medium">{{ form.errors.constancia_file }}</div>
                        </div>
                    </div>
                </div>

                <!-- Tarjeta 2: Domicilio Fiscal -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-4 mb-6">
                        <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                            <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Domicilio Fiscal
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Ubicación física y fiscal registrada.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <AppInput label="Código Postal *" v-model="form.cp" @input="buscarCP" :error="form.errors.cp" maxlength="5" placeholder="00000" />
                            <div v-if="cargandoCP" class="text-xs text-[#465FFF] font-medium mt-1 animate-pulse">Buscando SEPOMEX...</div>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Colonia</label>
                            <select v-model="form.colonia" :disabled="colonias.length === 0" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10 disabled:bg-gray-50">
                                <option value="">{{ colonias.length === 0 ? 'Esperando CP...' : 'Selecciona una colonia' }}</option>
                                <option v-for="col in colonias" :key="col.id" :value="col.asentamiento">{{ col.asentamiento }}</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <AppInput label="Calle *" v-model="form.calle" placeholder="Calle, avenida o andador" />
                        </div>
                        <div>
                            <AppInput label="Número Exterior *" v-model="form.numero_ext" placeholder="S/N" />
                        </div>
                        <div>
                            <AppInput label="Número Interior" v-model="form.numero_int" placeholder="Depto, Oficina" />
                        </div>
                        <div class="md:col-span-2">
                            <AppInput label="Municipio" v-model="form.municipio" disabled />
                        </div>
                        <div class="md:col-span-2">
                            <AppInput label="Estado" v-model="form.estado" disabled />
                        </div>
                    </div>
                </div>

                <!-- Tarjeta 3: Contactos -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-4 mb-6 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                Contactos Clave
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Personas de contacto en la empresa.</p>
                        </div>
                        <button type="button" @click="agregarContacto" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                            <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar Contacto
                        </button>
                    </div>

                    <div v-if="form.contactos.length === 0" class="p-6 text-center bg-gray-50/60 rounded-xl border border-dashed border-gray-200">
                        <p class="text-xs text-gray-500">No hay contactos adicionales registrados para este afiliado.</p>
                        <button type="button" @click="agregarContacto" class="mt-2 text-xs font-semibold text-[#465FFF] hover:underline">
                            + Agregar contacto
                        </button>
                    </div>

                    <div v-else class="space-y-4">
                        <div v-for="(contacto, index) in form.contactos" :key="index" class="p-4 bg-gray-50/75 rounded-xl border border-gray-200 relative">
                            <button type="button" @click="eliminarContacto(index)" class="absolute top-3 right-3 text-gray-400 hover:text-[#F04438]" title="Eliminar contacto">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </button>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                <div class="md:col-span-6"><AppInput label="Nombre del Contacto *" v-model="contacto.nombre" :error="form.errors[`contactos.${index}.nombre`]" placeholder="Responsable directo" /></div>
                                <div class="md:col-span-6"><AppInput label="Cargo / Departamento" v-model="contacto.puesto" :error="form.errors[`contactos.${index}.puesto`]" placeholder="Ej. Compras, Operaciones" /></div>
                                <div class="md:col-span-4"><AppInput label="Teléfono" v-model="contacto.telefono" :error="form.errors[`contactos.${index}.telefono`]" placeholder="10 dígitos" /></div>
                                <div class="md:col-span-4"><AppInput label="WhatsApp" v-model="contacto.whatsapp" :error="form.errors[`contactos.${index}.whatsapp`]" placeholder="Con +52" /></div>
                                <div class="md:col-span-4"><AppInput label="Correo Corporativo" v-model="contacto.email" type="email" :error="form.errors[`contactos.${index}.email`]" placeholder="mail@empresa.com" /></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tarjeta 4: Cuentas Bancarias -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-4 mb-6 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                                Cuentas Bancarias
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Catálogo de bancos SAT, cuenta CLABE y credenciales de app.</p>
                        </div>
                        <button type="button" @click="agregarBanco" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                            <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar Banco
                        </button>
                    </div>

                    <div v-if="form.bancos.length === 0" class="p-6 text-center bg-gray-50/60 rounded-xl border border-dashed border-gray-200">
                        <p class="text-xs text-gray-500">No se han registrado cuentas bancarias para este afiliado.</p>
                        <button type="button" @click="agregarBanco" class="mt-2 text-xs font-semibold text-[#465FFF] hover:underline">
                            + Agregar primera cuenta bancaria
                        </button>
                    </div>

                    <div v-else class="space-y-4">
                        <div v-for="(banco, index) in form.bancos" :key="index" class="p-4 bg-gray-50/75 rounded-xl border border-gray-200 relative">
                            <button type="button" @click="eliminarBanco(index)" class="absolute top-3 right-3 text-gray-400 hover:text-[#F04438]" title="Eliminar cuenta bancaria">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </button>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                <div class="md:col-span-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Banco (Catálogo SAT) *</label>
                                    <select v-model="banco.banco" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10">
                                        <option value="">Selecciona un banco...</option>
                                        <option v-for="b in bancosDisponibles" :key="b.clave" :value="b.nombre_corto">
                                            {{ b.clave }} - {{ b.nombre_corto }} ({{ b.razon_social }})
                                        </option>
                                    </select>
                                </div>
                                <div class="md:col-span-4">
                                    <AppInput label="Cuenta CLABE *" v-model="banco.cuenta_clabe" placeholder="18 dígitos" maxlength="18" />
                                </div>
                                <div class="md:col-span-2">
                                    <AppInput label="Usuario" v-model="banco.usuario" placeholder="Usuario de app" />
                                </div>
                                <div class="md:col-span-2">
                                    <AppInput label="Contraseña de App" v-model="banco.password" type="text" placeholder="Clave / Contraseña" />
                                </div>

                                <!-- Opciones Tarjeta de Crédito (TDC) -->
                                <div class="md:col-span-12 pt-2 border-t border-gray-200/70">
                                    <div class="flex items-center gap-2 mb-3">
                                        <input 
                                            :id="'tdc-check-edit-' + index"
                                            type="checkbox" 
                                            v-model="banco.tiene_tdc"
                                            class="rounded border-gray-300 text-[#465FFF] shadow-theme-xs focus:ring-[#465FFF]/20"
                                        />
                                        <label :for="'tdc-check-edit-' + index" class="text-xs font-semibold text-gray-700 cursor-pointer">
                                            ¿Tiene Tarjeta de Crédito en este banco?
                                        </label>
                                    </div>

                                    <div v-if="banco.tiene_tdc" class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-white p-3.5 rounded-xl border border-gray-200">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">
                                                Día de Fecha de Corte (1 al 31) *
                                            </label>
                                            <input 
                                                type="number" 
                                                min="1" 
                                                max="31" 
                                                v-model="banco.fecha_corte" 
                                                placeholder="Ej. 15"
                                                class="h-10 w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-800 shadow-theme-xs focus:border-[#F59E0B] focus:ring-2 focus:ring-[#F59E0B]/15 focus:outline-none"
                                            />
                                            <span class="text-[11px] text-[#D97706] mt-0.5 block font-medium">Se reflejará en color ámbar en el calendario</span>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">
                                                Día de Fecha de Pago (1 al 31) *
                                            </label>
                                            <input 
                                                type="number" 
                                                min="1" 
                                                max="31" 
                                                v-model="banco.fecha_pago" 
                                                placeholder="Ej. 5"
                                                class="h-10 w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-800 shadow-theme-xs focus:border-[#EF4444] focus:ring-2 focus:ring-[#EF4444]/15 focus:outline-none"
                                            />
                                            <span class="text-[11px] text-[#DC2626] mt-0.5 block font-medium">Se reflejará en color rojo en el calendario</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Acciones -->
                <div class="flex justify-end gap-3 pb-6">
                    <Link :href="route('clients.show', client.id)" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                        Cancelar
                    </Link>
                    <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-6 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                        <span v-if="form.processing">Guardando...</span>
                        <span v-else>Actualizar Afiliado</span>
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
