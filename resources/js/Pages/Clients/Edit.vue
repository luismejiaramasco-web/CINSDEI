<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import AppInput from '@/Components/AppInput.vue';
import AppModal from '@/Components/AppModal.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';

// RECIBIMOS EL CLIENTE Y LOS REGÍMENES
const props = defineProps({
    client: Object,
    regimenes: Array
});

// 1. ESTADO
const showModal = ref(false);

// 2. CORRECCIÓN DE DATOS (Normalización de contactos)
const normalizarContactos = (data) => {
    if (Array.isArray(data) && data.length > 0) return data;
    if (typeof data === 'object' && data !== null) {
        const arrayData = Object.values(data);
        if (arrayData.length > 0) return arrayData;
    }
    return [{ nombre: '', puesto: '', telefono: '', whatsapp: '', email: '' }];
};

// 3. FORMULARIO
const form = useForm({
    _method: 'PUT',
    tipo_persona: props.client.tipo_persona || 'fisica',
    rfc: props.client.rfc || '',
    razon_social: props.client.razon_social || '',
    sat_regimen_fiscal: props.client.sat_regimen_fiscal || '',
    cp: props.client.cp || '',
    calle: props.client.calle || '',
    numero_ext: props.client.numero_ext || '',
    numero_int: props.client.numero_int || '',
    colonia: props.client.colonia || '',
    municipio: props.client.municipio || '',
    estado: props.client.estado || '',
    constancia_file: null,
    remote_access_system: props.client.remote_access_system || '',
    remote_access_id: props.client.remote_access_id || '',
    remote_access_password: props.client.remote_access_password || '',
    contactos: normalizarContactos(props.client.contactos)
});

// 4. REGÍMENES DINÁMICOS
const regimenesDisponibles = computed(() => props.regimenes || []);

// 5. FUNCIONES
const agregarContacto = () => form.contactos.push({ nombre: '', puesto: '', telefono: '', whatsapp: '', email: '' });
const eliminarContacto = (index) => { if(form.contactos.length > 1) form.contactos.splice(index, 1); };

const colonias = ref([]);
const cargandoCP = ref(false);

onMounted(async () => {
    if(form.cp && form.cp.length === 5) await buscarCP(false);
});

const buscarCP = async (limpiarSeleccion = true) => {
    if (form.cp.length === 5) {
        cargandoCP.value = true;
        try {
            const response = await fetch(`/api/cp/${form.cp}`);
            const data = await response.json();
            if (data.length > 0) {
                colonias.value = data;
                form.municipio = data[0].municipio;
                form.estado = data[0].estado;
                if(limpiarSeleccion) {
                    form.colonia = data.length === 1 ? data[0].asentamiento : '';
                }
            }
        } catch (error) { console.error(error); } 
        finally { cargandoCP.value = false; }
    }
};

const submit = () => {
    form.post(route('clients.update', props.client.id), {
        forceFormData: true,
        onSuccess: () => showModal.value = true
    });
};

const irDashboard = () => router.get(route('dashboard'));
</script>

<template>
    <Head title="Editar Cliente" />

    <AuthenticatedLayout>
        
        <AppModal :show="showModal" type="success" maxWidth="sm" title="¡Actualizado!" @close="irDashboard">
            <template #icon>
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>
            </template>
            <p>La información del cliente se ha actualizado correctamente.</p>
            <template #footer>
                <AppButton variant="secondary" @click="irDashboard" class="w-full justify-center">Volver al Dashboard</AppButton>
            </template>
        </AppModal>

        <div class="min-h-screen py-10 px-4 sm:px-6 lg:px-8 bg-gray-100 flex justify-center text-left">
            <div class="w-full max-w-7xl">
                
                <div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4">
                    <div>
                        <h2 class="text-3xl font-black text-gray-900 tracking-tight">Editar Cliente</h2>
                        <p class="text-base font-medium text-gray-600 mt-1 uppercase text-[10px] tracking-widest">Actualización de datos para CFDI 4.0</p>
                    </div>
                    <AppButton variant="secondary" @click="irDashboard" class="w-auto">Cancelar</AppButton>
                </div>

                <div class="bg-white rounded-2xl shadow-xl border border-gray-300 overflow-hidden relative">
                    <div class="h-2 w-full bg-gradient-to-r from-[#0091DA] via-[#E30613] to-[#84BD00]"></div>

                    <div class="p-6 sm:p-10">
                        <form @submit.prevent="submit" class="space-y-10">
                            
                            <div class="flex justify-center">
                                <div class="p-1.5 rounded-xl bg-gray-100 border border-gray-200 flex shadow-inner w-full sm:w-auto">
                                    <button type="button" @click="form.tipo_persona = 'fisica'" class="flex-1 sm:flex-none px-6 sm:px-10 py-3 rounded-lg font-bold text-sm transition-all duration-300" :class="form.tipo_persona === 'fisica' ? 'bg-white text-[#0091DA] shadow-md ring-1 ring-black/5' : 'text-gray-500'">
                                        Persona Física
                                    </button>
                                    <button type="button" @click="form.tipo_persona = 'moral'" class="flex-1 sm:flex-none px-6 sm:px-10 py-3 rounded-lg font-bold text-sm transition-all duration-300" :class="form.tipo_persona === 'moral' ? 'bg-white text-[#84BD00] shadow-md ring-1 ring-black/5' : 'text-gray-500'">
                                        Persona Moral
                                    </button>
                                </div>
                            </div>

                            <div>
                                <h3 class="text-gray-900 font-black text-lg mb-6 flex items-center gap-3 border-b border-gray-200 pb-4">
                                    <div class="bg-blue-50 p-2 rounded-lg text-[#0091DA]"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg></div>
                                    Datos Fiscales
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <AppInput label="RFC" v-model="form.rfc" :error="form.errors.rfc" :maxlength="form.tipo_persona === 'fisica' ? 13 : 12" placeholder="XAXX010101000" />
                                    <div class="md:col-span-2">
                                        <AppInput label="Razón Social" v-model="form.razon_social" :error="form.errors.razon_social" placeholder="Nombre o Razón Social" />
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="block text-sm font-bold text-gray-700 mb-2 font-black text-[10px] tracking-widest">Régimen Fiscal (SAT)</label>
                                        <select v-model="form.sat_regimen_fiscal" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-xs font-bold focus:ring-[#0091DA] focus:border-[#0091DA] appearance-none transition-all">
                                            <option value="">Selecciona una opción...</option>
                                            <option v-for="regimen in regimenesDisponibles" :key="regimen.id" :value="regimen.id">{{ regimen.id }} - {{ regimen.texto }}</option>
                                        </select>
                                        <div v-if="form.errors.sat_regimen_fiscal" class="text-red-500 text-xs mt-1">{{ form.errors.sat_regimen_fiscal }}</div>
                                    </div>

                                    <!-- ACTUALIZAR CONSTANCIA -->
                                    <div class="md:col-span-3">
                                        <label class="block text-sm font-bold text-gray-700 mb-2 font-black text-[10px] tracking-widest text-[#0091DA]">Actualizar Constancia de Situación Fiscal (PDF)</label>
                                        
                                        <div v-if="client.constancia_path" class="mb-3 flex items-center gap-3 p-3 bg-green-50 border border-green-100 rounded-xl">
                                            <svg class="w-5 h-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                            <span class="text-[10px] font-black uppercase text-green-700">Ya existe un documento cargado</span>
                                            <a :href="'/storage/' + client.constancia_path" target="_blank" class="text-[9px] font-black text-blue-600 underline uppercase ml-auto">Ver Actual</a>
                                        </div>

                                        <div class="flex flex-col sm:flex-row gap-4 items-center p-6 bg-blue-50/50 border-2 border-dashed border-blue-200 rounded-2xl group hover:border-[#0091DA] transition-all">
                                            <div class="bg-white p-3 rounded-xl shadow-sm text-[#0091DA] group-hover:scale-110 transition-transform">
                                                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-6 3h6m-3-9v4m0 0v4m0-4h4m-4 0H9" /></svg>
                                            </div>
                                            <div class="flex-1 w-full">
                                                <input 
                                                    type="file" 
                                                    @input="form.constancia_file = $event.target.files[0]"
                                                    accept=".pdf"
                                                    class="block w-full text-xs text-slate-500
                                                        file:mr-4 file:py-2.5 file:px-4
                                                        file:rounded-xl file:border-0
                                                        file:text-[10px] file:font-black file:uppercase file:tracking-widest
                                                        file:bg-[#0091DA] file:text-white
                                                        hover:file:bg-[#007bb8] cursor-pointer"
                                                />
                                                <p class="mt-2 text-[10px] font-bold text-gray-400 uppercase tracking-tighter">Si subes uno nuevo, se reemplazará el anterior.</p>
                                            </div>
                                        </div>
                                        <div v-if="form.errors.constancia_file" class="text-red-500 text-xs mt-2 font-bold">{{ form.errors.constancia_file }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-2">
                                <h3 class="text-gray-900 font-black text-lg mb-6 flex items-center gap-3 border-b border-gray-200 pb-4">
                                    <div class="bg-yellow-50 p-2 rounded-lg text-[#FFC20E]"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg></div>
                                    Domicilio Fiscal
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 text-left">
                                    <div>
                                        <AppInput label="C.P." v-model="form.cp" @input="buscarCP" :error="form.errors.cp" maxlength="5" placeholder="00000" />
                                        <div v-if="cargandoCP" class="text-[10px] text-[#0091DA] font-black mt-1 uppercase">Buscando...</div>
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="block text-sm font-bold text-gray-700 mb-2 font-black text-[10px] tracking-widest">Colonia</label>
                                        <select v-model="form.colonia" :disabled="colonias.length === 0" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-xs font-bold disabled:bg-gray-100 transition-all">
                                            <option value="">{{ colonias.length === 0 ? 'Ingresa el CP primero...' : 'Selecciona una colonia' }}</option>
                                            <option v-for="col in colonias" :key="col.id" :value="col.asentamiento">{{ col.asentamiento }}</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-2"><AppInput label="Calle" v-model="form.calle" /></div>
                                    <div><AppInput label="No. Ext" v-model="form.numero_ext" /></div>
                                    <div><AppInput label="No. Int" v-model="form.numero_int" placeholder="(Opcional)" /></div>
                                    <div class="md:col-span-2"><AppInput label="Municipio" v-model="form.municipio" disabled /></div>
                                    <div class="md:col-span-2"><AppInput label="Estado" v-model="form.estado" disabled /></div>
                                </div>
                            </div>

                            <!-- SECCIÓN 3: CONTACTOS -->
                            <div class="pt-2">
                                <h3 class="text-gray-900 font-black text-lg mb-6 flex items-center justify-between border-b border-gray-200 pb-4">
                                    <div class="flex items-center gap-3">
                                        <div class="bg-green-50 p-2 rounded-lg text-[#84BD00]"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg></div>
                                        Personal de Contacto
                                    </div>
                                    <button type="button" @click="agregarContacto" class="px-4 py-2 bg-[#84BD00] text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-md hover:bg-green-700 transition-all flex items-center gap-2">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                                        Agregar Contacto
                                    </button>
                                </h3>

                                <div class="space-y-6">
                                    <div v-for="(contacto, index) in form.contactos" :key="index" class="bg-gray-50 p-6 rounded-2xl border border-gray-200 relative group transition-all hover:border-[#84BD00]/50 hover:shadow-lg animate-fade-in">
                                        <button v-if="form.contactos.length > 1" type="button" @click="eliminarContacto(index)" class="absolute -top-2 -right-2 bg-red-600 text-white p-1.5 rounded-full shadow-lg hover:bg-red-700 transition-all opacity-0 group-hover:opacity-100 z-10">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>

                                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                            <div class="lg:col-span-2">
                                                <AppInput :label="'Nombre del Contacto ' + (index + 1) + ' *'" v-model="contacto.nombre" required placeholder="Nombre completo" />
                                            </div>
                                            <div>
                                                <AppInput label="Puesto / Cargo" v-model="contacto.puesto" placeholder="Ej. Compras, Director" />
                                            </div>
                                            <div>
                                                <AppInput label="Teléfono Directo" v-model="contacto.telefono" placeholder="10 dígitos" />
                                            </div>
                                            <div>
                                                <AppInput label="WhatsApp" v-model="contacto.whatsapp" placeholder="Con clave de país" />
                                            </div>
                                            <div>
                                                <AppInput label="Correo Electrónico" v-model="contacto.email" type="email" placeholder="ejemplo@correo.com" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- SECCIÓN 4: ACCESO REMOTO -->
                            <div class="pt-2">
                                <h3 class="text-gray-900 font-black text-lg mb-6 flex items-center justify-between border-b border-gray-200 pb-4">
                                    <div class="flex items-center gap-3">
                                        <div class="bg-purple-50 p-2 rounded-lg text-purple-600"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg></div>
                                        Acceso Remoto
                                    </div>
                                </h3>

                                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-200 text-left">
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                        <div>
                                            <label class="block text-sm font-bold text-gray-700 mb-2 font-black text-[10px] tracking-widest">Sistema</label>
                                            <select v-model="form.remote_access_system" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-xs font-bold focus:ring-purple-600 focus:border-purple-600 appearance-none transition-all">
                                                <option value="">Ninguno</option>
                                                <option value="AnyDesk">AnyDesk</option>
                                                <option value="TeamViewer">TeamViewer</option>
                                                <option value="RustDesk">RustDesk</option>
                                                <option value="Otro">Otro</option>
                                            </select>
                                            <div v-if="form.errors.remote_access_system" class="text-red-500 text-xs mt-1">{{ form.errors.remote_access_system }}</div>
                                        </div>
                                        <div>
                                            <AppInput label="ID de Conexión" v-model="form.remote_access_id" placeholder="ID de acceso" :error="form.errors.remote_access_id" />
                                        </div>
                                        <div>
                                            <AppInput label="Contraseña" v-model="form.remote_access_password" placeholder="Contraseña o PIN" :error="form.errors.remote_access_password" />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row justify-end gap-4 pt-8 border-t border-gray-200">
                                <AppButton variant="secondary" @click="irDashboard" class="w-full sm:w-auto">Cancelar</AppButton>
                                <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full sm:w-auto">
                                    {{ form.processing ? 'Guardando...' : 'Guardar Cambios' }}
                                </AppButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>