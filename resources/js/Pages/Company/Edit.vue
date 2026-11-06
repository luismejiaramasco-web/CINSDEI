<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    company: Object,
    regimenes: Array,
});

const form = useForm({
    nombre: props.company?.nombre || '',
    rfc: props.company?.rfc || '',
    sat_regimen_fiscal: props.company?.sat_regimen_fiscal || '',
    direccion: props.company?.direccion || '',
    codigo_postal: props.company?.codigo_postal || '',
    telefono: props.company?.telefono || '',
    email: props.company?.email || '',
    logo: null,
    csd_cer: null,
    csd_key: null,
    csd_password: '',
});

const submit = () => {
    form.post(route('company.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.logo = null;
            form.csd_cer = null;
            form.csd_key = null;
            form.csd_password = '';
        }
    });
};

const logoPreview = ref(null);
const logoError = ref(false);
const onLogoChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

const onCerChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.csd_cer = file;
    }
};

const onKeyChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.csd_key = file;
    }
};
</script>

<template>
    <Head title="Configuración de Empresa" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Configuración de Empresa</h1>
                <p class="text-sm text-gray-500 mt-1">Datos fiscales, logo institucional y credenciales de timbrado</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs">
                <form @submit.prevent="submit" class="space-y-6">
                        
                        <!-- LOGO SECTION -->
                        <div class="flex items-center gap-8 border-b border-gray-100 pb-8">
                            <div class="shrink-0">
                                <div class="h-32 w-32 rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden relative group">
                                    <img v-if="logoPreview" :src="logoPreview" class="h-full w-full object-contain" />
                                    <img v-else-if="company?.logo_path && !logoError" :src="'/storage/' + company.logo_path" @error="logoError = true" class="h-full w-full object-contain" />
                                    <svg v-else class="h-12 w-12 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor font-thin">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <label class="absolute inset-0 bg-black/50 flex items-center justify-center cursor-pointer opacity-0 group-hover:opacity-100 transition-opacity">
                                        <span class="text-white text-xs font-bold">Cambiar Logo</span>
                                        <input type="file" class="hidden" @change="onLogoChange" accept="image/*" />
                                    </label>
                                </div>
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-gray-900">Logo Institucional</h3>
                                <p class="text-xs text-gray-500 mt-1">Este logo se utilizará en tus cotizaciones y facturas PDF.</p>
                                <p class="text-xs text-[#465FFF] font-semibold mt-2">Formatos: JPG, PNG, SVG (Máx. 2MB)</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Razón Social (sin régimen societario para CFDI 4.0) *</label>
                                <TextInput id="nombre" type="text" class="w-full" v-model="form.nombre" required placeholder="Nombre de la empresa" />
                                <InputError class="mt-1" :message="form.errors.nombre" />
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">RFC del Emisor *</label>
                                <TextInput id="rfc" type="text" class="w-full uppercase" v-model="form.rfc" placeholder="XAXX010101000" />
                                <InputError class="mt-1" :message="form.errors.rfc" />
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Régimen Fiscal (SAT) *</label>
                                <select id="sat_regimen_fiscal" v-model="form.sat_regimen_fiscal" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10">
                                    <option value="">Selecciona un régimen...</option>
                                    <option v-for="regimen in regimenes" :key="regimen.id" :value="regimen.id">
                                        {{ regimen.id }} - {{ regimen.texto }}
                                    </option>
                                </select>
                                <InputError class="mt-1" :message="form.errors.sat_regimen_fiscal" />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Dirección Fiscal Completa</label>
                                <textarea id="direccion" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" v-model="form.direccion" rows="2" placeholder="Calle, número, colonia, municipio, estado"></textarea>
                                <InputError class="mt-1" :message="form.errors.direccion" />
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Código Postal Fiscal *</label>
                                <TextInput id="codigo_postal" type="text" maxlength="5" class="w-full" v-model="form.codigo_postal" placeholder="Ej. 43800" />
                                <InputError class="mt-1" :message="form.errors.codigo_postal" />
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Teléfono de Contacto</label>
                                <TextInput id="telefono" type="text" class="w-full" v-model="form.telefono" placeholder="Ej. 55 1234 5678" />
                                <InputError class="mt-1" :message="form.errors.telefono" />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Correo Electrónico de Empresa</label>
                                <TextInput id="email" type="email" class="w-full" v-model="form.email" placeholder="contacto@empresa.com" />
                                <InputError class="mt-1" :message="form.errors.email" />
                            </div>
                        </div>

                        <!-- CSD CERTIFICATES SECTION -->
                        <div class="border-t border-gray-100 pt-8 mt-8">
                            <h3 class="text-base font-semibold text-gray-800 mb-1">Certificado de Sello Digital (CSD) para Timbrado SAT</h3>
                            <p class="text-xs text-gray-500 mb-6">Archivos requeridos para sellar electrónicamente tus facturas ante el SAT y Finkok.</p>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 bg-gray-50/75 p-6 rounded-2xl border border-gray-200">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Archivo Certificado (.cer)</label>
                                    <input id="csd_cer" type="file" @change="onCerChange" accept=".cer" class="mt-2 block w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#465FFF] file:text-white hover:file:bg-[#3641F5] cursor-pointer" />
                                    <p v-if="company?.csd_cer_path" class="text-xs text-[#12B76A] font-medium mt-2 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        Certificado .cer cargado
                                    </p>
                                    <p v-else class="text-xs text-amber-600 font-medium mt-2">Sin archivo .cer</p>
                                    <InputError class="mt-1" :message="form.errors.csd_cer" />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Archivo Llave Privada (.key)</label>
                                    <input id="csd_key" type="file" @change="onKeyChange" accept=".key" class="mt-2 block w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#465FFF] file:text-white hover:file:bg-[#3641F5] cursor-pointer" />
                                    <p v-if="company?.csd_key_path" class="text-xs text-[#12B76A] font-medium mt-2 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        Llave .key cargada
                                    </p>
                                    <p v-else class="text-xs text-amber-600 font-medium mt-2">Sin archivo .key</p>
                                    <InputError class="mt-1" :message="form.errors.csd_key" />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Contraseña de la Llave Privada</label>
                                    <TextInput id="csd_password" type="password" class="w-full" v-model="form.csd_password" placeholder="Contraseña CSD" />
                                    <p v-if="company?.csd_password" class="text-xs text-[#12B76A] font-medium mt-2 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        Contraseña configurada
                                    </p>
                                    <p v-else class="text-xs text-amber-600 font-medium mt-2">Sin contraseña</p>
                                    <InputError class="mt-1" :message="form.errors.csd_password" />
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-4 border-t border-gray-100 pt-6">
                            <div v-if="form.recentlySuccessful" class="text-sm font-medium text-[#12B76A]">Cambios guardados correctamente</div>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-6 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50 transition-colors"
                            >
                                <span v-if="form.processing">Guardando...</span>
                                <span v-else>Guardar Cambios</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
    </AuthenticatedLayout>
</template>
