<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import AppInput from '@/Components/AppInput.vue';
import AppModal from '@/Components/AppModal.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';

const props = defineProps({
    regimenes: Array
});

// 1. ESTADO
const showModal = ref(false);

// 2. FORMULARIO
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

// 3. CATÁLOGOS DINÁMICOS DEL SAT
const regimenesDisponibles = computed(() => {
    if (!props.regimenes) return [];
    
    // Filtrar regímenes según tipo de persona si es necesario, 
    // pero el catálogo del SAT ya los tiene. 
    // Algunos aplican solo a Física (605, 612...) y otros a Moral (601, 603...)
    // Por simplicidad mostramos los que correspondan al tipo de persona
    // Nota: El ID del régimen indica a quién aplica, pero aquí el usuario 
    // puede elegir de la lista completa filtrada por lógica simple si se desea.
    return props.regimenes;
});

watch(() => form.tipo_persona, () => form.sat_regimen_fiscal = '');

// 4. FUNCIONES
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
        
        <AppModal :show="showModal" type="success" maxWidth="sm" title="¡Guardado!" @close="irDashboard">
            <template #icon>
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                </svg>
            </template>
            <p>El cliente se ha registrado correctamente en el sistema.</p>
            <template #footer>
                <AppButton variant="success" @click="showModal = false" class="w-full justify-center">Registrar Otro</AppButton>
                <AppButton variant="secondary" @click="irDashboard" class="w-full justify-center">Ir al Dashboard</AppButton>
            </template>
        </AppModal>

        <div class="min-h-screen py-6 px-4 sm:px-6 lg:px-8">
            <div class="max-w-5xl mx-auto flex flex-col gap-6 font-sans">
                
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 animate-fade-in">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-950 tracking-tight flex items-center gap-2 transition-colors text-left">
                             <div class="w-2 h-8 bg-[#0091DA] rounded-full shadow-[0_0_10px_rgba(0,145,218,0.3)]"></div>
                             Alta de Cliente
                        </h2>
                        <p class="text-xs font-black text-slate-500 mt-0.5 tracking-wide transition-colors uppercase text-left">
                            Registro de nueva entidad fiscal para operaciones
                        </p>
                    </div>
                    <AppButton variant="secondary" @click="irDashboard" class="w-full sm:w-auto text-xs font-black">
                        CANCELAR
                    </AppButton>
                </div>

                <form @submit.prevent="submit" class="animate-fade-in flex flex-col gap-6" style="animation-delay: 0.1s;">
                    
                    <!-- BLOQUE 1: IDENTIDAD FISCAL -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden text-left">
                        <div class="h-1 w-full bg-gradient-to-r from-[#0091DA] via-slate-700 to-[#0091DA] opacity-80"></div>
                        <div class="p-6">
                            <h3 class="text-xs font-black text-[#0091DA] uppercase tracking-[0.2em] mb-6 flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                                Identidad Fiscal
                            </h3>

                            <div class="flex justify-start mb-8">
                                <div class="p-1 rounded-lg bg-slate-100 border border-slate-200 flex gap-1">
                                    <button type="button" @click="form.tipo_persona = 'fisica'" 
                                        class="px-5 py-2 rounded-md font-black text-[10px] uppercase tracking-widest transition-all"
                                        :class="form.tipo_persona === 'fisica' ? 'bg-white text-[#0091DA] shadow-sm ring-1 ring-slate-200' : 'text-slate-400 hover:text-slate-600'">
                                        Física
                                    </button>
                                    <button type="button" @click="form.tipo_persona = 'moral'" 
                                        class="px-5 py-2 rounded-md font-black text-[10px] uppercase tracking-widest transition-all"
                                        :class="form.tipo_persona === 'moral' ? 'bg-white text-[#84BD00] shadow-sm ring-1 ring-slate-200' : 'text-slate-400 hover:text-slate-600'">
                                        Moral
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                                <div class="md:col-span-4">
                                    <AppInput label="RFC *" v-model="form.rfc" :error="form.errors.rfc" :maxlength="form.tipo_persona === 'fisica' ? 13 : 12" placeholder="XAXX010101000" />
                                </div>
                                <div class="md:col-span-8">
                                    <AppInput label="Razón Social / Nombre Completo *" v-model="form.razon_social" :error="form.errors.razon_social" placeholder="Identificación fiscal oficial" />
                                </div>
                                <div class="md:col-span-12">
                                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1.5">Régimen Fiscal (SAT) *</label>
                                    <div class="relative group">
                                        <select v-model="form.sat_regimen_fiscal" class="w-full pl-4 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-black text-slate-950 focus:ring-2 focus:ring-[#0091DA]/10 focus:border-[#0091DA] appearance-none transition-all shadow-sm">
                                            <option value="">Selecciona una opción...</option>
                                            <option v-for="regimen in regimenesDisponibles" :key="regimen.id" :value="regimen.id">{{ regimen.id }} - {{ regimen.texto }}</option>
                                        </select>
                                        <div class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-slate-400">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7" /></svg>
                                        </div>
                                    </div>
                                    <div v-if="form.errors.sat_regimen_fiscal" class="text-red-600 text-[10px] font-bold mt-1 uppercase">{{ form.errors.sat_regimen_fiscal }}</div>
                                </div>

                                <div class="md:col-span-12">
                                    <label class="block text-[10px] font-black text-[#0091DA] uppercase tracking-widest mb-2">VALIDACIÓN: Constancia de Situación Fiscal (PDF) *</label>
                                    <div class="flex flex-col sm:flex-row gap-4 items-center p-4 bg-[#0091DA]/5 border-2 border-dashed border-[#0091DA]/20 rounded-xl group hover:border-[#0091DA]/40 transition-all">
                                        <div class="bg-white p-2.5 rounded-lg shadow-sm text-[#0091DA] group-hover:scale-105 transition-transform border border-slate-100">
                                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                        </div>
                                        <div class="flex-1 w-full text-center sm:text-left">
                                            <input type="file" @input="form.constancia_file = $event.target.files[0]" accept=".pdf"
                                                class="block w-full text-[10px] text-slate-500 file:mr-4 file:py-1.5 file:px-4 file:rounded file:border-0 file:text-[10px] file:font-black file:uppercase file:tracking-widest file:bg-[#0091DA] file:text-white hover:file:bg-slate-900 cursor-pointer" />
                                            <p class="mt-1 text-[9px] font-black text-slate-400 uppercase tracking-tighter">PDF MÁX: 2MB</p>
                                        </div>
                                    </div>
                                    <div v-if="form.errors.constancia_file" class="text-red-600 text-[10px] font-bold mt-1 uppercase">{{ form.errors.constancia_file }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BLOQUE 2: UBICACIÓN Y LOGÍSTICA -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden text-left" style="animation-delay: 0.15s;">
                        <div class="h-1 w-full bg-gradient-to-r from-slate-900 via-slate-700 to-slate-900 opacity-80"></div>
                        <div class="p-6">
                            <h3 class="text-xs font-black text-slate-900 uppercase tracking-[0.2em] mb-6 flex items-center gap-2">
                                <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                Domicilio de Operaciones
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                <div>
                                    <AppInput label="Código Postal *" v-model="form.cp" @input="buscarCP" :error="form.errors.cp" maxlength="5" placeholder="00000" />
                                    <div v-if="cargandoCP" class="text-[9px] text-[#0091DA] font-black mt-1 uppercase animate-pulse">Consultando SEP...</div>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1.5">Colonia / Asentamiento *</label>
                                    <div class="relative group">
                                        <select v-model="form.colonia" :disabled="colonias.length === 0" class="w-full pl-4 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-black text-slate-950 focus:ring-2 focus:ring-slate-950/5 focus:border-slate-950 disabled:bg-slate-100 appearance-none transition-all shadow-sm">
                                            <option value="">{{ colonias.length === 0 ? 'Esperando CP...' : 'Selecciona una colonia' }}</option>
                                            <option v-for="col in colonias" :key="col.id" :value="col.asentamiento">{{ col.asentamiento }}</option>
                                        </select>
                                        <div class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-slate-400">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7" /></svg>
                                        </div>
                                    </div>
                                </div>
                                <div class="md:col-span-3"> <AppInput label="Calle y Referencia Principal *" v-model="form.calle" placeholder="Calle, entre avenidas, etc." /></div>
                                <div><AppInput label="Número Ext. *" v-model="form.numero_ext" placeholder="S/N" /></div>
                                <div><AppInput label="Número Int." v-model="form.numero_int" placeholder="Piso / Depto" /></div>
                                <div class="md:col-span-3 grid grid-cols-2 gap-4">
                                    <AppInput label="Municipio" v-model="form.municipio" disabled />
                                    <AppInput label="Estado" v-model="form.estado" disabled />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BLOQUE 3: ESTRUCTURA INTERNA (CONTACTOS) -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden text-left" style="animation-delay: 0.2s;">
                        <div class="h-1 w-full bg-gradient-to-r from-[#84BD00] via-slate-700 to-[#84BD00] opacity-80"></div>
                        <div class="p-6">
                            <div class="flex justify-between items-center mb-6">
                                <h3 class="text-xs font-black text-[#84BD00] uppercase tracking-[0.2em] flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                    Contactos Clave
                                </h3>
                                <button type="button" @click="agregarContacto" class="px-3 py-1.5 bg-[#84BD00] text-white rounded-lg text-[10px] font-black uppercase tracking-widest shadow-sm hover:shadow-md transition-all flex items-center gap-1.5 group">
                                    <svg class="w-3.5 h-3.5 transition-transform group-hover:rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                                    AGREGAR
                                </button>
                            </div>

                            <div class="flex flex-col gap-4">
                                <div v-for="(contacto, index) in form.contactos" :key="index" class="p-5 bg-slate-50/50 rounded-xl border border-slate-200 relative group transition-all hover:bg-white animate-fade-in text-left">
                                    <button v-if="form.contactos.length > 1" type="button" @click="eliminarContacto(index)" class="absolute top-4 right-4 text-slate-300 hover:text-red-600 transition-colors">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                    </button>

                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                                        <div class="md:col-span-6"><AppInput label="Nombre del Contacto *" v-model="contacto.nombre" placeholder="Responsable directo" /></div>
                                        <div class="md:col-span-4"><AppInput label="Cargo / Departamento" v-model="contacto.puesto" placeholder="Ej. Compras, Operaciones" /></div>
                                        <div class="md:col-span-3"><AppInput label="Teléfono Business" v-model="contacto.telefono" placeholder="10 dígitos" /></div>
                                        <div class="md:col-span-3"><AppInput label="WhatsApp" v-model="contacto.whatsapp" placeholder="Con +52" /></div>
                                        <div class="md:col-span-6"><AppInput label="Correo Corporativo" v-model="contacto.email" type="email" placeholder="mail@empresa.com" /></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BLOQUE 4: ACCESO REMOTO -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden text-left" style="animation-delay: 0.25s;">
                        <div class="h-1 w-full bg-gradient-to-r from-purple-500 via-slate-700 to-purple-500 opacity-80"></div>
                        <div class="p-6">
                            <h3 class="text-xs font-black text-purple-600 uppercase tracking-[0.2em] mb-6 flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                Acceso Remoto
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                <div>
                                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1.5">Sistema</label>
                                    <div class="relative group">
                                        <select v-model="form.remote_access_system" class="w-full pl-4 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-black text-slate-950 focus:ring-2 focus:ring-purple-500/10 focus:border-purple-500 appearance-none transition-all shadow-sm">
                                            <option value="">Ninguno</option>
                                            <option value="AnyDesk">AnyDesk</option>
                                            <option value="TeamViewer">TeamViewer</option>
                                            <option value="RustDesk">RustDesk</option>
                                            <option value="Otro">Otro</option>
                                        </select>
                                        <div class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-slate-400">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7" /></svg>
                                        </div>
                                    </div>
                                    <div v-if="form.errors.remote_access_system" class="text-red-600 text-[10px] font-bold mt-1 uppercase">{{ form.errors.remote_access_system }}</div>
                                </div>
                                <div><AppInput label="ID de Conexión" v-model="form.remote_access_id" placeholder="ID de acceso" :error="form.errors.remote_access_id" /></div>
                                <div><AppInput label="Contraseña" v-model="form.remote_access_password" placeholder="Contraseña o PIN" :error="form.errors.remote_access_password" /></div>
                            </div>
                        </div>
                    </div>

                    <!-- ACCIÓN FINAL -->
                    <div class="flex flex-col sm:flex-row justify-end gap-3 pb-10">
                        <AppButton variant="secondary" @click="irDashboard" class="w-full sm:w-auto text-xs font-black py-3 px-8 order-2 sm:order-1">
                            DESCARTAR
                        </AppButton>
                        <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full sm:w-auto text-xs font-black shadow-lg shadow-[#0091DA]/20 py-3 px-10 order-1 sm:order-2">
                             <div class="flex items-center gap-2">
                                <span v-if="!form.processing">GUARDAR CLIENTE</span>
                                <div v-else class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
                             </div>
                        </AppButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>