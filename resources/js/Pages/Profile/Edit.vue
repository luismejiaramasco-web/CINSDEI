<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    mustVerifyEmail: Boolean,
    status: String,
});

const user = usePage().props.auth.user;

const form = useForm({
    _method: 'PATCH', 
    name: user.name,
    apodo: user.apodo || '', 
    email: user.email,
    foto: null, 
    smtp_settings: user.smtp_settings || {
        host: '',
        port: '',
        username: '',
        password: '',
        encryption: ''
    },
    mail_template: user.mail_template || '',
    mail_subject: user.mail_subject || '',
});

const photoInput = ref(null);
const photoPreview = ref(user.foto_path ? `/storage/${user.foto_path}` : null);

const selectNewPhoto = () => {
    photoInput.value.click();
};

const updatePhotoPreview = () => {
    const photo = photoInput.value.files[0];
    if (!photo) return;

    form.foto = photo;

    const reader = new FileReader();
    reader.onload = (e) => {
        photoPreview.value = e.target.result;
    };
    reader.readAsDataURL(photo);
};

const submitProfile = () => {
    form.post(route('profile.update'), {
        preserveScroll: true,
        onSuccess: () => {},
    });
};
</script>

<template>
    <Head title="Mi Perfil" />

    <AuthenticatedLayout>
        <div class="space-y-6 max-w-5xl mx-auto">
            <!-- Header TailAdmin -->
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Configuración de Cuenta</h1>
                <p class="text-sm text-gray-500 mt-1">
                    Administra tu información personal, correo SMTP y seguridad de acceso.
                </p>
            </div>

            <!-- Profile Info Card -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        Información del Perfil
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Actualiza tus datos de contacto y avatar.</p>
                </div>

                <form @submit.prevent="submitProfile" class="space-y-6">
                    <div class="flex flex-col md:flex-row gap-8">
                        <div class="flex flex-col items-center justify-start pt-2">
                            <div class="relative group cursor-pointer" @click="selectNewPhoto" title="Cambiar foto">
                                <input ref="photoInput" type="file" class="hidden" @change="updatePhotoPreview" accept="image/*">
                                
                                <div class="h-24 w-24 rounded-full overflow-hidden border-2 border-gray-200 shadow-theme-xs relative bg-gray-50 ring-2 ring-gray-100 group-hover:ring-[#465FFF] transition-all">
                                    <img v-if="photoPreview" :src="photoPreview" class="h-full w-full object-cover" />
                                    <div v-else class="h-full w-full flex items-center justify-center bg-[#465FFF] text-white text-2xl font-bold">
                                        {{ user.name.charAt(0) }}
                                    </div>
                                    
                                    <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                        <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </div>
                                </div>
                                
                                <div class="absolute bottom-0 right-0 bg-white rounded-full p-1.5 shadow-theme-xs border border-gray-200 text-[#465FFF]">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                </div>
                            </div>
                            <button type="button" @click="selectNewPhoto" class="mt-2 text-xs font-semibold text-[#465FFF] hover:text-[#3641F5]">
                                Cambiar Foto
                            </button>
                        </div>

                        <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nombre Completo</label>
                                <input v-model="form.name" type="text" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" />
                                <div v-if="form.errors.name" class="text-[#F04438] text-xs mt-1 font-medium">{{ form.errors.name }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Apodo / Alias</label>
                                <input v-model="form.apodo" type="text" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" placeholder="Ej. Ventas Norte" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Correo Electrónico</label>
                                <input v-model="form.email" type="email" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" />
                                <div v-if="form.errors.email" class="text-[#F04438] text-xs mt-1 font-medium">{{ form.errors.email }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-gray-100">
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                            <span v-if="form.processing">Guardando...</span>
                            <span v-else>Guardar Cambios</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- SMTP Config Section -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        Configuración de Correo (SMTP) y Plantilla
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Configura el servidor para envío de cotizaciones a clientes.</p>
                </div>

                <form @submit.prevent="submitProfile" class="space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Servidor SMTP (Host)</label>
                            <input v-model="form.smtp_settings.host" type="text" placeholder="ej. smtp.gmail.com" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Puerto</label>
                            <input v-model="form.smtp_settings.port" type="number" placeholder="ej. 587 o 465" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Usuario (Correo Electrónico)</label>
                            <input v-model="form.smtp_settings.username" type="text" placeholder="tu@correo.com" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Contraseña SMTP</label>
                            <input v-model="form.smtp_settings.password" type="password" placeholder="Deja en blanco para no cambiar" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" />
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Cifrado</label>
                            <select v-model="form.smtp_settings.encryption" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10">
                                <option value="">Ninguno</option>
                                <option value="tls">TLS</option>
                                <option value="ssl">SSL</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Asunto del Correo (Cotizaciones)</label>
                        <p class="text-xs text-gray-400 mb-2">Variables disponibles: <b>[Nombre del cliente]</b>, <b>[Folio]</b>, <b>[Total]</b></p>
                        <input v-model="form.mail_subject" type="text" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" placeholder="Ej. Tu cotización solicitada - [Folio]" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Plantilla del Mensaje</label>
                        <textarea v-model="form.mail_template" rows="4" class="w-full rounded-lg border border-gray-300 bg-transparent p-4 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" placeholder="Ej. Hola [Nombre del cliente], adjuntamos la cotización [Folio]..."></textarea>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-gray-100">
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                            <span v-if="form.processing">Guardando...</span>
                            <span v-else>Guardar SMTP y Plantilla</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Security Section -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#F79009]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        Seguridad
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Mantén tu cuenta protegida usando una contraseña segura.</p>
                </div>
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <!-- Danger Zone -->
            <div class="rounded-2xl border border-red-200 bg-white p-5 md:p-6 shadow-theme-xs">
                <div class="border-b border-red-100 pb-4 mb-6">
                    <h3 class="text-lg font-semibold text-[#F04438] flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#F04438]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Zona de Peligro
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Al eliminar tu cuenta, todos los datos asociados serán removidos permanentemente.</p>
                </div>
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
