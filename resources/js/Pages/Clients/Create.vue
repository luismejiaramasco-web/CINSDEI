<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import AppInput from '@/Components/AppInput.vue';
import AppModal from '@/Components/AppModal.vue';
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';

const props = defineProps({
    regimenes: Array
});

const showModal = ref(false);

const form = useForm({
    tipo_persona: 'fisica',
    rfc: '', 
    razon_social: '', 
    sat_regimen_fiscal: '',
    cp: '', 
    calle: '', 
    numero_ext: '', 
    numero_int: '',
    colonia: '', 
    municipio: '', 
    estado: '',
    constancia_file: null,
    remote_access_system: '',
    remote_access_id: '',
    remote_access_password: '',
    contactos: [{ nombre: '', puesto: '', telefono: '', whatsapp: '', email: '' }]
});

const regimenesDisponibles = computed(() => {
    if (!props.regimenes) return [];
    return props.regimenes;
});

watch(() => form.tipo_persona, () => form.sat_regimen_fiscal = '');

const agregarContacto = () => form.contactos.push({ nombre: '', puesto: '', telefono: '', whatsapp: '', email: '' });
const eliminarContacto = (index) => { if(form.contactos.length > 1) form.contactos.splice(index, 1); };

const colonias = ref([]);
const cargandoCP = ref(false);
const buscarCP = async () => {
    if (form.cp.length === 5) {
        cargandoCP.value = true;
        try {
            const response = await fetch(`/api/cp/${form.cp}`);
            const data = await response.json();
            if (data.length > 0) {
                colonias.value = data;
                form.municipio = data[0].municipio;
                form.estado = data[0].estado;
                form.colonia = data.length === 1 ? data[0].asentamiento : '';
            }
        } catch (error) { console.error(error); } 
        finally { cargandoCP.value = false; }
    }
};

const submit = () => {
    form.post(route('clients.store'), {
        forceFormData: true,
        onSuccess: () => { 
            showModal.value = true;
            form.reset(); 
            form.contactos = [{ nombre: '', puesto: '', telefono: '', whatsapp: '', email: '' }]; 
        }
    });
};

const irDashboard = () => router.get(route('dashboard'));
</script>

<template>
    <Head title="Nuevo Cliente" />

    <AuthenticatedLayout>
        <AppModal :show="showModal" type="success" maxWidth="sm" title="Guardado" @close="irDashboard">
            <template #icon>
                <svg class="h-8 w-8 text-[#12B76A]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
            </template>
            <p class="text-sm text-gray-600">El cliente se ha registrado correctamente en el sistema.</p>
            <template #footer>
                <div class="flex flex-col sm:flex-row gap-2 w-full">
                    <button type="button" @click="showModal = false" class="flex-1 rounded-lg bg-[#12B76A] px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#0e9a59]">
                        Registrar Otro
                    </button>
                    <button type="button" @click="irDashboard" class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                        Ir al Dashboard
                    </button>
                </div>
            </template>
        </AppModal>

        <div class="space-y-6 max-w-5xl mx-auto">
            <!-- Header TailAdmin -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Alta de Cliente</h1>
                    <p class="text-sm text-gray-500 mt-1">Registro de nueva entidad fiscal para cotizaciones y operaciones.</p>
                </div>
                <Link :href="route('clients.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                    Cancelar
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Tarjeta 1: Identidad Fiscal -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                </svg>
                                Identidad Fiscal
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Define el tipo de persona y los datos ante el SAT.</p>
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
                        <div class="md:col-span-4">
                            <AppInput label="RFC *" v-model="form.rfc" :error="form.errors.rfc" :maxlength="form.tipo_persona === 'fisica' ? 13 : 12" placeholder="XAXX010101000" />
                        </div>
                        <div class="md:col-span-8">
                            <AppInput label="Razón Social / Nombre Completo *" v-model="form.razon_social" :error="form.errors.razon_social" placeholder="Identificación fiscal oficial" />
                        </div>
                        <div class="md:col-span-12">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Régimen Fiscal (SAT) *</label>
                            <select v-model="form.sat_regimen_fiscal" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10">
                                <option value="">Selecciona una opción...</option>
                                <option v-for="regimen in regimenesDisponibles" :key="regimen.id" :value="regimen.id">{{ regimen.id }} - {{ regimen.texto }}</option>
                            </select>
                            <div v-if="form.errors.sat_regimen_fiscal" class="text-[#F04438] text-xs mt-1 font-medium">{{ form.errors.sat_regimen_fiscal }}</div>
                        </div>

                        <div class="md:col-span-12">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Constancia de Situación Fiscal (PDF) *</label>
                            <div class="flex flex-col sm:flex-row gap-4 items-center p-4 bg-gray-50/75 border-2 border-dashed border-gray-300 rounded-xl hover:border-[#465FFF] transition-colors">
                                <div class="bg-white p-2.5 rounded-lg shadow-theme-xs text-[#465FFF] border border-gray-200">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div class="flex-1 w-full text-center sm:text-left">
                                    <input type="file" @input="form.constancia_file = $event.target.files[0]" accept=".pdf"
                                        class="block w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#465FFF] file:text-white hover:file:bg-[#3641F5] cursor-pointer" />
                                    <p class="mt-1 text-[11px] text-gray-400">PDF con tamaño máximo de 2MB.</p>
                                </div>
                            </div>
                            <div v-if="form.errors.constancia_file" class="text-[#F04438] text-xs mt-1 font-medium">{{ form.errors.constancia_file }}</div>
                        </div>
                    </div>
                </div>

                <!-- Tarjeta 2: Domicilio de Operaciones -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-4 mb-6">
                        <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                            <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Domicilio de Operaciones
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Dirección fiscal y física del cliente.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <AppInput label="Código Postal *" v-model="form.cp" @input="buscarCP" :error="form.errors.cp" maxlength="5" placeholder="00000" />
                            <div v-if="cargandoCP" class="text-xs text-[#465FFF] font-medium mt-1 animate-pulse">Consultando SEPOMEX...</div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Colonia / Asentamiento *</label>
                            <select v-model="form.colonia" :disabled="colonias.length === 0" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10 disabled:bg-gray-50">
                                <option value="">{{ colonias.length === 0 ? 'Esperando CP...' : 'Selecciona una colonia' }}</option>
                                <option v-for="col in colonias" :key="col.id" :value="col.asentamiento">{{ col.asentamiento }}</option>
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <AppInput label="Calle y Referencia Principal *" v-model="form.calle" placeholder="Calle, entre avenidas, etc." />
                        </div>
                        <div>
                            <AppInput label="Número Ext. *" v-model="form.numero_ext" placeholder="S/N" />
                        </div>
                        <div>
                            <AppInput label="Número Int." v-model="form.numero_int" placeholder="Piso / Depto" />
                        </div>
                        <div>
                            <AppInput label="Municipio" v-model="form.municipio" disabled />
                        </div>
                        <div class="md:col-span-3">
                            <AppInput label="Estado" v-model="form.estado" disabled />
                        </div>
                    </div>
                </div>

                <!-- Tarjeta 3: Contactos Clave -->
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

                    <div class="space-y-4">
                        <div v-for="(contacto, index) in form.contactos" :key="index" class="p-4 bg-gray-50/75 rounded-xl border border-gray-200 relative">
                            <button v-if="form.contactos.length > 1" type="button" @click="eliminarContacto(index)" class="absolute top-3 right-3 text-gray-400 hover:text-[#F04438]" title="Eliminar contacto">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </button>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                <div class="md:col-span-6"><AppInput label="Nombre del Contacto *" v-model="contacto.nombre" placeholder="Responsable directo" /></div>
                                <div class="md:col-span-6"><AppInput label="Cargo / Departamento" v-model="contacto.puesto" placeholder="Ej. Compras, Operaciones" /></div>
                                <div class="md:col-span-4"><AppInput label="Teléfono" v-model="contacto.telefono" placeholder="10 dígitos" /></div>
                                <div class="md:col-span-4"><AppInput label="WhatsApp" v-model="contacto.whatsapp" placeholder="Con +52" /></div>
                                <div class="md:col-span-4"><AppInput label="Correo Corporativo" v-model="contacto.email" type="email" placeholder="mail@empresa.com" /></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tarjeta 4: Acceso Remoto -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-4 mb-6">
                        <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                            <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            Acceso Remoto (Opcional)
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Credenciales de soporte remoto como AnyDesk o TeamViewer.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Sistema</label>
                            <select v-model="form.remote_access_system" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10">
                                <option value="">Ninguno</option>
                                <option value="AnyDesk">AnyDesk</option>
                                <option value="TeamViewer">TeamViewer</option>
                                <option value="RustDesk">RustDesk</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                        <div><AppInput label="ID de Conexión" v-model="form.remote_access_id" placeholder="ID de acceso" :error="form.errors.remote_access_id" /></div>
                        <div><AppInput label="Contraseña" v-model="form.remote_access_password" placeholder="Contraseña o PIN" :error="form.errors.remote_access_password" /></div>
                    </div>
                </div>

                <!-- Footer Acciones -->
                <div class="flex justify-end gap-3 pb-6">
                    <Link :href="route('clients.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                        Descartar
                    </Link>
                    <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-6 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                        <span v-if="form.processing">Guardando...</span>
                        <span v-else>Guardar Cliente</span>
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
