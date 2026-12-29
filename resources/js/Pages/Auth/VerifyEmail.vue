<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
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

        <div class="flex min-h-screen w-full items-center justify-center px-6 py-12">
            <div class="auth-card w-full max-w-md overflow-hidden rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="p-8">
                    <div class="mb-6 flex items-center gap-4">
                        <div class="flex size-10 items-center justify-center rounded-xl border border-gray-200/80 bg-white p-2 shadow-theme-xs">
                            <ApplicationLogo class="h-full w-auto" />
                        </div>
                        <span class="text-base leading-6 font-semibold tracking-tight text-gray-900">CINSDEI</span>
                    </div>

                    <div class="mb-6">
                        <h1 class="text-2xl leading-8 font-semibold tracking-tight text-gray-900">Verifica tu Correo</h1>
                        <p class="mt-2 text-sm leading-5 text-gray-500">
                            Te enviamos un enlace de verificación a tu correo. Haz clic en el enlace para activar tu cuenta.
                        </p>
                    </div>

                    <div
                        class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50/80 p-4 text-sm leading-5 font-medium text-emerald-800"
                        v-if="verificationLinkSent"
                    >
                        Se ha enviado un nuevo enlace de verificación a tu correo.
                    </div>

                    <form @submit.prevent="submit" class="space-y-4">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-[#465FFF] px-4 text-sm leading-5 font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-50 transition-all"
                        >
                            Reenviar Correo de Verificación
                        </button>

                        <div class="border-t border-gray-100 pt-4 text-center">
                            <Link
                                :href="route('logout')"
                                method="post"
                                as="button"
                                class="text-xs leading-4 font-semibold text-gray-500 hover:text-gray-900"
                            >
                                Cerrar Sesión
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>

<style scoped>
@keyframes authRise {
    from { opacity: 0; transform: translateY(6px); }
    to { opacity: 1; transform: translateY(0); }
}
.auth-card { animation: authRise 220ms cubic-bezier(0.22, 1, 0.36, 1) both; }
@media (prefers-reduced-motion: reduce) { .auth-card { animation: none !important; } }
</style>
