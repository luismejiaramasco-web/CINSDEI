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

// === 1. LÓGICA DE PERFIL (FOTO, NOMBRE, APODO) ===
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
        onSuccess: () => {
            // El usuario se actualizó
        },
    });
};
</script>

<template>
    <Head title="Mi Perfil" />

    <AuthenticatedLayout>
        <div class="min-h-screen py-10 px-4 sm:px-6 lg:px-8 bg-gray-100 flex flex-col items-center gap-8">
            
            <div class="w-full max-w-4xl animate-fade-in">
                <h2 class="text-3xl font-black text-gray-900 tracking-tight">Configuración de Cuenta</h2>
                <p class="text-base font-medium text-gray-600 mt-1">
                    Administra tu información personal y seguridad.
                </p>
            </div>

            <div class="w-full max-w-4xl bg-white rounded-2xl shadow-xl border border-gray-300 overflow-hidden relative animate-fade-in" style="animation-delay: 0.1s;">
                <div class="h-1.5 w-full bg-gradient-to-r from-[#0091DA] via-[#E30613] via-[#84BD00] to-[#FFC20E]"></div>
                
                <div class="p-8 sm:p-10">
                    <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2 border-b border-gray-200 pb-4">
                        <svg class="w-6 h-6 text-[#0091DA]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        Información del Perfil
                    </h3>

                    <form @submit.prevent="submitProfile" class="space-y-8">
                        
                        <div class="flex flex-col md:flex-row gap-8">
                            
                            <div class="flex flex-col items-center justify-start pt-2">
                                <div class="relative group cursor-pointer" @click="selectNewPhoto" title="Cambiar foto">
                                    <input ref="photoInput" type="file" class="hidden" @change="updatePhotoPreview" accept="image/*">
                                    
                                    <div class="h-24 w-24 rounded-full overflow-hidden border-4 border-white shadow-lg relative bg-gray-50 ring-2 ring-gray-100 group-hover:ring-[#0091DA] transition-all">
                                        <img v-if="photoPreview" :src="photoPreview" class="h-full w-full object-cover" />
                                        <div v-else class="h-full w-full flex items-center justify-center bg-[#0091DA] text-white text-2xl font-bold">
                                            {{ user.name.charAt(0) }}
                                        </div>
                                        
                                        <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                        </div>
                                    </div>
                                    
                                    <div class="absolute bottom-0 right-0 bg-white rounded-full p-1.5 shadow-md border border-gray-200 text-[#0091DA]">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                    </div>
                                </div>
                                <button type="button" @click="selectNewPhoto" class="mt-3 text-xs font-bold text-[#0091DA] hover:underline uppercase tracking-wide">
                                    Cambiar Foto
                                </button>
                            </div>

                            <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Nombre Completo</label>
                                    <input v-model="form.name" type="text" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 font-bold focus:ring-2 focus:ring-[#0091DA]/20 focus:border-[#0091DA] transition-all" />
                                    <div v-if="form.errors.name" class="text-[#E30613] text-xs mt-1 font-bold">{{ form.errors.name }}</div>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Apodo / Alias</label>
                                    <input v-model="form.apodo" type="text" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 font-bold focus:ring-2 focus:ring-[#0091DA]/20 focus:border-[#0091DA] transition-all" placeholder="Ej. Ventas Norte" />
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Correo Electrónico</label>
                                    <input v-model="form.email" type="email" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 font-bold focus:ring-2 focus:ring-[#0091DA]/20 focus:border-[#0091DA] transition-all" />
                                    <div v-if="form.errors.email" class="text-[#E30613] text-xs mt-1 font-bold">{{ form.errors.email }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-4 border-t border-gray-100">
                            <button type="submit" :disabled="form.processing" class="bg-[#0091DA] text-white px-8 py-3 rounded-xl font-bold text-sm shadow-md shadow-blue-200 hover:bg-[#007bb8] hover:-translate-y-0.5 transition-all disabled:opacity-50 flex items-center gap-2">
                                <span v-if="form.processing">Guardando...</span>
                                <span v-else>Guardar Cambios</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- SMTP Config Section -->
            <div class="w-full max-w-4xl bg-white rounded-2xl shadow-xl border border-gray-300 overflow-hidden relative animate-fade-in" style="animation-delay: 0.15s;">
                <div class="h-1.5 w-full bg-gradient-to-r from-purple-500 to-indigo-600"></div>
                <div class="p-8 sm:p-10">
                    <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2 border-b border-gray-200 pb-4">
                        <svg class="w-6 h-6 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                        Configuración de Correo (SMTP) y Plantilla
                    </h3>

                    <form @submit.prevent="submitProfile" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Servidor SMTP (Host)</label>
                                <input v-model="form.smtp_settings.host" type="text" placeholder="ej. smtp.gmail.com" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 font-bold focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" />
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Puerto</label>
                                <input v-model="form.smtp_settings.port" type="number" placeholder="ej. 587 o 465" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 font-bold focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" />
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Usuario (Correo Electrónico)</label>
                                <input v-model="form.smtp_settings.username" type="text" placeholder="tu@correo.com" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 font-bold focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" />
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Contraseña SMTP</label>
                                <input v-model="form.smtp_settings.password" type="password" placeholder="Deja en blanco para no cambiar" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 font-bold focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" />
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Cifrado</label>
                                <select v-model="form.smtp_settings.encryption" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 font-bold focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all">
                                    <option value="">Ninguno</option>
                                    <option value="tls">TLS</option>
                                    <option value="ssl">SSL</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-6">
                            <label class="block text-sm font-bold text-gray-700 mb-2">Asunto del Correo (Cotizaciones)</label>
                            <p class="text-xs text-gray-500 mb-2">Puedes usar etiquetas como: <b>[Nombre del cliente]</b>, <b>[Folio]</b>, <b>[Total]</b></p>
                            <input v-model="form.mail_subject" type="text" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 font-medium focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" placeholder="Ej. Tu cotización solicitada - [Folio]" />
                        </div>

                        <div class="mt-6">
                            <label class="block text-sm font-bold text-gray-700 mb-2">Plantilla del Correo (Cotizaciones)</label>
                            <p class="text-xs text-gray-500 mb-2">Personaliza el mensaje que se enviará junto con el PDF de la cotización. Usa etiquetas dinámicas: <b>[Nombre del cliente]</b>, <b>[Folio]</b>, <b>[Total]</b>.</p>
                            <textarea v-model="form.mail_template" rows="5" class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 font-medium focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" placeholder="Ej. Hola [Nombre del cliente],\nAdjunto enviamos la cotización [Folio] por un total de $[Total]...\nSaludos cordiales."></textarea>
                        </div>

                        <div class="flex justify-end pt-4 border-t border-gray-100">
                            <button type="submit" :disabled="form.processing" class="bg-indigo-600 text-white px-8 py-3 rounded-xl font-bold text-sm shadow-md shadow-indigo-200 hover:bg-indigo-700 hover:-translate-y-0.5 transition-all disabled:opacity-50 flex items-center gap-2">
                                <span v-if="form.processing">Guardando...</span>
                                <span v-else>Guardar SMTP y Plantilla</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="w-full max-w-4xl bg-white rounded-2xl shadow-xl border border-gray-300 overflow-hidden relative animate-fade-in" style="animation-delay: 0.2s;">
                <div class="h-1.5 w-full bg-[#FFC20E]"></div>
                <div class="p-8 sm:p-10">
                    <h3 class="text-xl font-bold text-gray-900 mb-2 flex items-center gap-2">
                        <svg class="w-6 h-6 text-[#FFC20E]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        Seguridad
                    </h3>
                    <p class="text-sm text-gray-500 mb-6">Asegúrate de usar una contraseña larga y segura para proteger tu cuenta.</p>
                    
                    <div class="space-y-6">
                        <UpdatePasswordForm class="max-w-xl" />
                    </div>
                </div>
            </div>

            <div class="w-full max-w-4xl bg-white rounded-2xl shadow-xl border border-gray-300 overflow-hidden relative animate-fade-in" style="animation-delay: 0.3s;">
                <div class="h-1.5 w-full bg-[#E30613]"></div>
                <div class="p-8 sm:p-10">
                    <h3 class="text-xl font-bold text-[#E30613] mb-2 flex items-center gap-2">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                        Zona de Peligro
                    </h3>
                    <p class="text-sm text-gray-500 mb-6">Una vez que elimines tu cuenta, no hay vuelta atrás. Por favor, asegúrate antes de continuar.</p>
                    
                    <div class="space-y-6">
                        <DeleteUserForm class="max-w-xl" />
                    </div>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
</style>