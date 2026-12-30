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
    fecha_nacimiento: user.fecha_nacimiento ? String(user.fecha_nacimiento).slice(0, 10) : '',
    email: user.email,
    foto: null, 
    smtp_settings: {
        host: user.smtp_settings?.host || '',
        port: user.smtp_settings?.port || '',
        username: user.smtp_settings?.username || '',
        password: '',
        encryption: user.smtp_settings?.encryption || '',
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
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.foto = null;
            if (photoInput.value) photoInput.value.value = '';
            const freshUser = usePage().props.auth?.user;
            if (freshUser?.foto_path) {
                photoPreview.value = `/storage/${freshUser.foto_path}?t=${Date.now()}`;
            }
        },
    });
};
</script>

<template>
    <Head title="Mi Perfil" />

    <AuthenticatedLayout>
        <div class="space-y-6 max-w-5xl mx-auto">
            <!-- Encabezado Ejecutivo + Navegación rápida -->
            <section class="page-hero page-rise rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="p-6">
                    <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Preferencias de Usuario</p>
                    <h1 class="mt-1 text-2xl leading-8 font-semibold text-gray-900 tracking-tight">Configuración de Cuenta</h1>
                    <p class="text-sm leading-5 text-gray-500 mt-1">
                        Administra tu información personal, correo SMTP y seguridad de acceso.
                    </p>
                </div>
                <div class="border-t border-gray-100 bg-gray-50/50 px-6 py-2 overflow-x-auto">
                    <nav class="flex items-center gap-2 min-w-max text-xs leading-4 font-semibold">
                        <a href="#sec-perfil" class="h-8 inline-flex items-center px-4 rounded-lg text-gray-600 hover:bg-white hover:text-[#465FFF] transition-colors">1. Perfil</a>
                        <a href="#sec-smtp" class="h-8 inline-flex items-center px-4 rounded-lg text-gray-600 hover:bg-white hover:text-[#465FFF] transition-colors">2. Correo SMTP</a>
                        <a href="#sec-seguridad" class="h-8 inline-flex items-center px-4 rounded-lg text-gray-600 hover:bg-white hover:text-[#465FFF] transition-colors">3. Seguridad</a>
                        <a href="#sec-peligro" class="h-8 inline-flex items-center px-4 rounded-lg text-rose-600 hover:bg-white transition-colors">Zona de Peligro</a>
                    </nav>
                </div>
            </section>

            <!-- Profile Info Card -->
            <div id="sec-perfil" class="scroll-mt-24 rounded-2xl border border-gray-200/80 bg-white/95 p-6 shadow-theme-sm">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h3 class="text-base leading-6 font-semibold text-gray-800 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        Información del Perfil
                    </h3>
                    <p class="text-xs text-gray-500 mt-1">Actualiza tus datos de contacto y avatar.</p>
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
                                
                                <div class="absolute bottom-0 right-0 bg-white rounded-full p-2 shadow-theme-xs border border-gray-200 text-[#465FFF]">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                </div>
                            </div>
                            <button type="button" @click="selectNewPhoto" class="mt-2 text-xs font-semibold text-[#465FFF] hover:text-[#3641F5]">
                                Cambiar Foto
                            </button>
                            <p class="mt-1 text-[11px] text-gray-500 text-center">JPG, PNG o WEBP (máx. 10 MB)</p>
                            <div v-if="form.errors.foto" class="text-[#F04438] text-xs mt-1 font-medium text-center max-w-[180px]">
                                {{ form.errors.foto }}
                            </div>
                        </div>

                        <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nombre Completo</label>
                                <input v-model="form.name" type="text" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" />
                                <div v-if="form.errors.name" class="text-[#F04438] text-xs mt-1 font-medium">{{ form.errors.name }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Apodo / Alias</label>
                                <input v-model="form.apodo" type="text" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" placeholder="Ej. Ventas Norte" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Correo Electrónico</label>
                                <input v-model="form.email" type="email" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" />
                                <div v-if="form.errors.email" class="text-[#F04438] text-xs mt-1 font-medium">{{ form.errors.email }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Fecha de nacimiento (cumpleaños)</label>
                                <input v-model="form.fecha_nacimiento" type="date" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" />
                                <div v-if="form.errors.fecha_nacimiento" class="text-[#F04438] text-xs mt-1 font-medium">{{ form.errors.fecha_nacimiento }}</div>
                            </div>
                        </div>
                    </div>

                    <div v-if="Object.keys(form.errors).length > 0" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 space-y-1">
                        <p class="font-semibold">No se pudo guardar el perfil:</p>
                        <p v-for="(msg, key) in form.errors" :key="key">- {{ msg }}</p>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-gray-100">
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center rounded-lg h-10 bg-[#465FFF] px-6 text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-50 transition-all">
                            <span v-if="form.processing">Guardando...</span>
                            <span v-else>Guardar Cambios</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- SMTP Config Section -->
            <div id="sec-smtp" class="scroll-mt-24 rounded-2xl border border-gray-200/80 bg-white/95 p-6 shadow-theme-sm">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h3 class="text-base leading-6 font-semibold text-gray-800 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        Configuración de Correo (SMTP) y Plantilla
                    </h3>
                    <p class="text-xs text-gray-500 mt-1">Configura el servidor para envío de cotizaciones a clientes.</p>
                </div>

                <form @submit.prevent="submitProfile" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Servidor SMTP (Host)</label>
                            <input v-model="form.smtp_settings.host" type="text" placeholder="ej. smtp.gmail.com" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Puerto</label>
                            <input v-model="form.smtp_settings.port" type="number" placeholder="ej. 587 o 465" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Usuario (Correo Electrónico)</label>
                            <input v-model="form.smtp_settings.username" type="text" placeholder="tu@correo.com" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Contraseña SMTP</label>
                            <input v-model="form.smtp_settings.password" type="password" placeholder="Deja en blanco para no cambiar" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" />
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Cifrado</label>
                            <select v-model="form.smtp_settings.encryption" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10">
                                <option value="">Ninguno</option>
                                <option value="tls">TLS</option>
                                <option value="ssl">SSL</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Asunto del Correo (Cotizaciones)</label>
                        <p class="text-xs text-gray-500 mb-2">Variables disponibles: <b>[Nombre del cliente]</b>, <b>[Folio]</b>, <b>[Total]</b></p>
                        <input v-model="form.mail_subject" type="text" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" placeholder="Ej. Tu cotización solicitada - [Folio]" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Plantilla del Mensaje</label>
                        <textarea v-model="form.mail_template" rows="4" class="w-full rounded-lg border border-gray-300 bg-transparent p-4 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" placeholder="Ej. Hola [Nombre del cliente], adjuntamos la cotización [Folio]..."></textarea>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-gray-100">
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center rounded-lg h-10 bg-[#465FFF] px-6 text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-50 transition-all">
                            <span v-if="form.processing">Guardando...</span>
                            <span v-else>Guardar SMTP y Plantilla</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Security Section -->
            <div id="sec-seguridad" class="scroll-mt-24 rounded-2xl border border-gray-200/80 bg-white/95 p-6 shadow-theme-sm">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h3 class="text-base leading-6 font-semibold text-gray-800 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#F79009]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        Seguridad
                    </h3>
                    <p class="text-xs text-gray-500 mt-1">Mantén tu cuenta protegida usando una contraseña segura.</p>
                </div>
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <!-- Danger Zone -->
            <div id="sec-peligro" class="scroll-mt-24 rounded-2xl border border-rose-200/80 bg-white/95 p-6 shadow-theme-sm">
                <div class="border-b border-red-100 pb-4 mb-6">
                    <h3 class="text-base leading-6 font-semibold text-[#F04438] flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#F04438]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Zona de Peligro
                    </h3>
                    <p class="text-xs text-gray-500 mt-1">Al eliminar tu cuenta, todos los datos asociados serán removidos permanentemente.</p>
                </div>
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.page-hero {
    background-image:
        radial-gradient(640px 220px at 0% 0%, rgba(70, 95, 255, 0.065), transparent 65%),
        radial-gradient(480px 200px at 100% 0%, rgba(18, 183, 106, 0.05), transparent 65%);
}

@keyframes pageRise {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.page-rise {
    animation: pageRise 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.page-modal-enter-active,
.page-modal-leave-active,
.zenfi-modal-enter-active,
.zenfi-modal-leave-active {
    transition: opacity 180ms cubic-bezier(0.22, 1, 0.36, 1);
}

.page-modal-enter-from,
.page-modal-leave-to,
.zenfi-modal-enter-from,
.zenfi-modal-leave-to {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .page-rise,
    .page-modal-enter-active,
    .page-modal-leave-active,
    .zenfi-modal-enter-active,
    .zenfi-modal-leave-active {
        animation: none !important;
        transition: none !important;
    }
}
</style>
