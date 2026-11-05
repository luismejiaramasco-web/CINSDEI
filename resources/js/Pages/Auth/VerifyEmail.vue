<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout>
        <Head title="Verificación de Correo" />

        <div class="w-full max-w-md mx-auto">
            <div class="mb-6 sm:mb-8">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Verifica tu Correo</h1>
                <p class="text-sm text-gray-500 mt-2">
                    Te enviamos un enlace de verificación a tu correo. Haz clic en el enlace para activar tu cuenta.
                </p>
            </div>

            <div
                class="mb-4 rounded-lg bg-[#E8F8F0] p-3 text-sm font-medium text-[#12B76A] border border-[#12B76A]/20"
                v-if="verificationLinkSent"
            >
                Se ha enviado un nuevo enlace de verificación a tu correo.
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full inline-flex items-center justify-center rounded-lg bg-[#465FFF] py-3 px-5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50 transition-colors"
                >
                    Reenviar Correo de Verificación
                </button>

                <div class="text-center pt-2">
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="text-xs font-semibold text-gray-500 hover:text-gray-800"
                    >
                        Cerrar Sesión
                    </Link>
                </div>
            </form>
        </div>
    </GuestLayout>
</template>
