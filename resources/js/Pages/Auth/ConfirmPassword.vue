<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Confirmar Contraseña" />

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
                        <h1 class="text-2xl leading-8 font-semibold tracking-tight text-gray-900">Área Segura</h1>
                        <p class="mt-2 text-sm leading-5 text-gray-500">
                            Esta es un área protegida. Confirma tu contraseña para continuar.
                        </p>
                    </div>

                    <form @submit.prevent="submit" class="space-y-6">
                        <div>
                            <InputLabel for="password" value="Contraseña" class="mb-2" />
                            <TextInput
                                id="password"
                                type="password"
                                class="w-full"
                                v-model="form.password"
                                required
                                autocomplete="current-password"
                                autofocus
                            />
                            <InputError class="mt-2" :message="form.errors.password" />
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-[#465FFF] px-4 text-sm leading-5 font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-50 transition-all"
                        >
                            Confirmar
                        </button>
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
