<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import AppInput from '@/Components/AppInput.vue';
import AppModal from '@/Components/AppModal.vue';
import ClientBancosForm from '@/Components/ClientBancosForm.vue';
import ClientSatCredentialsCard from '@/Components/ClientSatCredentialsCard.vue';
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, watch } from 'vue';

const props = defineProps({
    client: Object,
    sat_credentials: Object,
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
                    <button type="button" @click="showModal = false" class="flex-1 rounded-lg bg-[#465FFF] px-4 py-2 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5]">
                        Seguir Editando
                    </button>
                    <button type="button" @click="irDashboard" class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                        Volver al Dashboard
                    </button>
                </div>
            </template>
        </AppModal>

        <div class="space-y-6 max-w-5xl mx-auto">
            <!-- Encabezado Ejecutivo + Navegación rápida de secciones -->
            <section class="clients-hero clients-rise rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 text-xs text-gray-500">
                            <Link :href="route('clients.index')" class="font-medium hover:text-[#465FFF]">Afiliados</Link>
                            <span>/</span>
                            <Link :href="route('clients.show', client.id)" class="font-medium hover:text-[#465FFF] truncate">{{ client.clave ? `${client.clave} — ` : '' }}{{ client.razon_social }}</Link>
                            <span>/</span>
                            <span class="font-semibold text-gray-700">Editar</span>
                        </div>
                        <h1 class="mt-1 text-2xl font-semibold text-gray-900 tracking-tight leading-8">Editar Afiliado</h1>
                        <p class="text-sm text-gray-500 mt-1">Actualización de datos para CFDI 4.0 y operaciones de {{ client.razon_social }}.</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <Link :href="route('clients.show', client.id)" class="inline-flex items-center justify-center h-10 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                            Ver Expediente
                        </Link>
                    </div>
                </div>

                <div class="border-t border-gray-100 bg-gray-50/50 px-6 py-2 overflow-x-auto">
                    <nav class="flex items-center gap-2 min-w-max text-xs font-semibold">
                        <a href="#sec-identidad" class="h-8 inline-flex items-center px-4 rounded-lg text-gray-600 hover:bg-white hover:text-[#465FFF] transition-colors">1. Datos Fiscales</a>
                        <a href="#sec-domicilio" class="h-8 inline-flex items-center px-4 rounded-lg text-gray-600 hover:bg-white hover:text-[#465FFF] transition-colors">2. Domicilio</a>
                        <a href="#sec-contactos" class="h-8 inline-flex items-center px-4 rounded-lg text-gray-600 hover:bg-white hover:text-[#465FFF] transition-colors">3. Contactos ({{ form.contactos.length }})</a>
                        <a v-if="$page.props.auth.permissions?.includes('clients.sat_credentials') && sat_credentials" href="#sec-sat" class="h-8 inline-flex items-center px-4 rounded-lg text-gray-600 hover:bg-white hover:text-[#465FFF] transition-colors">4. FIEL y CSD</a>
                        <a href="#sec-bancos" class="h-8 inline-flex items-center px-4 rounded-lg text-gray-600 hover:bg-white hover:text-[#465FFF] transition-colors">Bancos ({{ form.bancos.length }})</a>
                    </nav>
                </div>
            </section>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Banner de Errores Global -->
                <div v-if="Object.keys(form.errors).length > 0" class="p-4 rounded-xl bg-red-50 border border-red-200 text-[#F04438] text-sm">
                    <p class="font-semibold mb-1">Por favor verifica los siguientes campos:</p>
                    <ul class="list-disc list-inside text-xs space-y-1">
                        <li v-for="(error, key) in form.errors" :key="key">{{ error }}</li>
                    </ul>
                </div>

                <!-- Tarjeta 1: Identidad Fiscal -->
                <div id="sec-identidad" class="scroll-mt-24 rounded-2xl border border-gray-200/80 bg-white/95 p-6 shadow-theme-sm">
                    <div class="border-b border-gray-100 pb-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h3 class="text-base leading-6 font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                </svg>
                                Datos Fiscales
                            </h3>
                            <p class="text-xs text-gray-500 mt-1">Tipo de persona y datos ante el SAT.</p>
                        </div>

                        <div class="inline-flex rounded-lg bg-gray-100 p-1 border border-gray-200">
                            <button type="button" @click="form.tipo_persona = 'fisica'" 
                                class="rounded-md px-4 py-2 text-xs font-semibold transition-all"
                                :class="form.tipo_persona === 'fisica' ? 'bg-white text-[#465FFF] shadow-theme-xs' : 'text-gray-500 hover:text-gray-800'">
                                Persona Física
                            </button>
                            <button type="button" @click="form.tipo_persona = 'moral'" 
                                class="rounded-md px-4 py-2 text-xs font-semibold transition-all"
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
                            <label class="block text-sm font-medium text-gray-700 mb-2">Especialidades en Padrón de Proveedores</label>
                            <textarea v-model="form.especialidades" rows="2" placeholder="Ej. Venta de alimentos e instrumentos de limpieza en general (jarcería)..." class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10"></textarea>
                        </div>
                        <div class="md:col-span-12">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Actividades en Constancia de Situación Fiscal</label>
                            <textarea v-model="form.actividades_padron" rows="2" placeholder="Ej. Otros intermediarios de comercio al por mayor, Comercio al por menor en tiendas de abarrotes..." class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10"></textarea>
                        </div>
                        <div class="md:col-span-12">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Régimen Fiscal (SAT)</label>
                            <select v-model="form.sat_regimen_fiscal" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10">
                                <option value="">Selecciona una opción...</option>
                                <option v-for="regimen in regimenesDisponibles" :key="regimen.id" :value="regimen.id">{{ regimen.id }} - {{ regimen.texto }}</option>
                            </select>
                            <div v-if="form.errors.sat_regimen_fiscal" class="text-[#F04438] text-xs mt-1 font-medium">{{ form.errors.sat_regimen_fiscal }}</div>
                        </div>

                        <!-- Constancia Fiscal -->
                        <div class="md:col-span-12">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Constancia de Situación Fiscal (PDF)</label>
                            
                            <div v-if="client.constancia_path" class="mb-4 flex items-center justify-between p-4 bg-[#12B76A]/10 border border-[#12B76A]/20 rounded-xl">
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
                                <div class="bg-white p-2 rounded-lg shadow-theme-xs text-[#465FFF] border border-gray-200">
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
                                    <p v-if="form.constancia_file" class="mt-2 text-xs text-[#12B76A] font-semibold flex items-center gap-1">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Archivo seleccionado: {{ form.constancia_file.name }}
                                    </p>
                                    <p v-else class="mt-1 text-xs leading-4 text-gray-500">Si seleccionas un archivo nuevo, reemplazará al actual (máx. 20MB en formato PDF).</p>
                                </div>
                            </div>
                            <div v-if="form.errors.constancia_file" class="text-[#F04438] text-xs mt-1 font-medium">{{ form.errors.constancia_file }}</div>
                        </div>
                    </div>
                </div>

                <!-- Tarjeta 2: Domicilio Fiscal -->
                <div id="sec-domicilio" class="scroll-mt-24 rounded-2xl border border-gray-200/80 bg-white/95 p-6 shadow-theme-sm">
                    <div class="border-b border-gray-100 pb-4 mb-6">
                        <h3 class="text-base leading-6 font-semibold text-gray-800 flex items-center gap-2">
                            <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Domicilio Fiscal
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">Ubicación física y fiscal registrada.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <AppInput label="Código Postal *" v-model="form.cp" @input="buscarCP" :error="form.errors.cp" maxlength="5" placeholder="00000" />
                            <div v-if="cargandoCP" class="text-xs text-[#465FFF] font-medium mt-1 animate-pulse">Buscando SEPOMEX...</div>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Colonia</label>
                            <select v-model="form.colonia" :disabled="colonias.length === 0" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10 disabled:bg-gray-50">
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
                <div id="sec-contactos" class="scroll-mt-24 rounded-2xl border border-gray-200/80 bg-white/95 p-6 shadow-theme-sm">
                    <div class="border-b border-gray-100 pb-4 mb-6 flex items-center justify-between">
                        <div>
                            <h3 class="text-base leading-6 font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                Contactos Clave
                            </h3>
                            <p class="text-xs text-gray-500 mt-1">Personas de contacto en la empresa.</p>
                        </div>
                        <button type="button" @click="agregarContacto" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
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
                            <button type="button" @click="eliminarContacto(index)" class="absolute top-3 right-3 text-gray-500 hover:text-[#F04438]" title="Eliminar contacto">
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

                <!-- Tarjeta 3.5: FIEL y CSD (almacenamiento privado) -->
                <div v-if="$page.props.auth.permissions?.includes('clients.sat_credentials') && sat_credentials" id="sec-sat" class="scroll-mt-24">
                    <ClientSatCredentialsCard :client-id="client.id" :credentials="sat_credentials" />
                </div>

                <!-- Tarjeta 4: Cuentas Bancarias -->
                <div id="sec-bancos" class="scroll-mt-24">
                    <ClientBancosForm
                        v-model="form.bancos"
                        :bancos-disponibles="bancosDisponibles"
                        :client-id="client.id"
                        :saved-bancos-count="(client.bancos || []).length"
                    />
                </div>

                <!-- Barra de Acciones Fija (Sticky) -->
                <div class="sticky bottom-4 z-20 rounded-2xl border border-gray-200/70 bg-white/85 backdrop-blur-md px-6 py-4 shadow-[0_12px_32px_-8px_rgba(16,24,40,0.14)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="text-xs text-gray-500 min-w-0 truncate">
                        <span class="font-semibold text-gray-800">{{ form.clave ? `${form.clave} · ` : '' }}{{ form.razon_social || client.razon_social }}</span>
                        <span v-if="form.isDirty" class="ml-2 inline-flex items-center rounded-full bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700">Cambios sin guardar</span>
                    </div>
                    <div class="flex items-center justify-end gap-2 shrink-0">
                        <Link :href="route('clients.show', client.id)" class="inline-flex items-center justify-center h-10 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                            Cancelar
                        </Link>
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center h-10 rounded-lg bg-[#465FFF] px-6 text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] transition-all disabled:opacity-50">
                            <span v-if="form.processing">Guardando...</span>
                            <span v-else>Actualizar Afiliado</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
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

@media (prefers-reduced-motion: reduce) {
    .clients-rise {
        animation: none !important;
        transition: none !important;
    }
}
</style>
