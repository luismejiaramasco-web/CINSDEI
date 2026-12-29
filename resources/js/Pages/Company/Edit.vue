<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    company: Object,
});

const form = useForm({
    nombre: props.company?.nombre || '',
    rfc: props.company?.rfc || '',
    direccion: props.company?.direccion || '',
    codigo_postal: props.company?.codigo_postal || '',
    telefono: props.company?.telefono || '',
    email: props.company?.email || '',
    logo: null,
});

const submit = () => {
    form.post(route('company.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.logo = null;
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
</script>

<template>
    <Head title="Configuración de Empresa" />

    <AuthenticatedLayout>
        <div class="space-y-6 max-w-4xl mx-auto">
            <section class="page-hero page-rise rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="p-6">
                    <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Identidad Institucional</p>
                    <h1 class="mt-1 text-2xl leading-8 font-semibold text-gray-900 tracking-tight">Configuración de Empresa</h1>
                    <p class="text-sm leading-5 text-gray-500 mt-1">Datos institucionales, dirección fiscal y logotipo oficial.</p>
                </div>
            </section>

            <div class="rounded-2xl border border-gray-200/80 bg-white/95 p-6 sm:p-8 shadow-theme-sm">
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
                                <p class="text-xs text-gray-500 mt-1">Este logo representará institucionalmente a tu empresa.</p>
                                <p class="text-xs text-[#465FFF] font-semibold mt-2">Formatos: JPG, PNG, SVG (Máx. 2MB)</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nombre / Razón Social *</label>
                                <TextInput id="nombre" type="text" class="w-full" v-model="form.nombre" required placeholder="Nombre de la empresa" />
                                <InputError class="mt-1" :message="form.errors.nombre" />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">RFC</label>
                                <TextInput id="rfc" type="text" class="w-full uppercase" v-model="form.rfc" placeholder="XAXX010101000" />
                                <InputError class="mt-1" :message="form.errors.rfc" />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Dirección Completa</label>
                                <textarea id="direccion" class="w-full rounded-lg border border-gray-300 bg-transparent p-4 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10" v-model="form.direccion" rows="2" placeholder="Calle, número, colonia, municipio, estado"></textarea>
                                <InputError class="mt-1" :message="form.errors.direccion" />
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Código Postal</label>
                                <TextInput id="codigo_postal" type="text" maxlength="5" class="w-full" v-model="form.codigo_postal" placeholder="Ej. 43800" />
                                <InputError class="mt-1" :message="form.errors.codigo_postal" />
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Teléfono de Contacto</label>
                                <TextInput id="telefono" type="text" class="w-full" v-model="form.telefono" placeholder="Ej. 55 1234 5678" />
                                <InputError class="mt-1" :message="form.errors.telefono" />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Correo Electrónico de Empresa</label>
                                <TextInput id="email" type="email" class="w-full" v-model="form.email" placeholder="contacto@empresa.com" />
                                <InputError class="mt-1" :message="form.errors.email" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-4 border-t border-gray-100 pt-6">
                            <div v-if="form.recentlySuccessful" class="text-sm font-medium text-[#12B76A]">Cambios guardados correctamente</div>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center justify-center rounded-lg h-10 bg-[#465FFF] px-6 text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-50 transition-all transition-colors"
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
