<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Crear Cuenta" />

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
                        <h1 class="text-2xl leading-8 font-semibold tracking-tight text-gray-900">Crear Cuenta</h1>
                        <p class="mt-2 text-sm leading-5 text-gray-500">
                            Ingresa tus datos para registrar una cuenta en CINSDEI.
                        </p>
                    </div>

                    <form @submit.prevent="submit" class="space-y-4">
                        <div>
                            <InputLabel for="name" value="Nombre Completo" class="mb-2" />
                            <TextInput
                                id="name"
                                type="text"
                                class="w-full"
                                v-model="form.name"
                                required
                                autofocus
                                autocomplete="name"
                                placeholder="Juan Pérez"
                            />
                            <InputError class="mt-1" :message="form.errors.name" />
                        </div>

                        <div>
                            <InputLabel for="email" value="Correo Electrónico" class="mb-2" />
                            <TextInput
                                id="email"
                                type="email"
                                class="w-full"
                                v-model="form.email"
                                required
                                autocomplete="username"
                                placeholder="tu@correo.com"
                            />
                            <InputError class="mt-1" :message="form.errors.email" />
                        </div>

                        <div>
                            <InputLabel for="password" value="Contraseña" class="mb-2" />
                            <TextInput
                                id="password"
                                type="password"
                                class="w-full"
                                v-model="form.password"
                                required
                                autocomplete="new-password"
                            />
                            <InputError class="mt-1" :message="form.errors.password" />
                        </div>

                        <div>
                            <InputLabel for="password_confirmation" value="Confirmar Contraseña" class="mb-2" />
                            <TextInput
                                id="password_confirmation"
                                type="password"
                                class="w-full"
                                v-model="form.password_confirmation"
                                required
                                autocomplete="new-password"
                            />
                            <InputError class="mt-1" :message="form.errors.password_confirmation" />
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-[#465FFF] px-4 text-sm leading-5 font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-50 transition-all"
                            >
                                <span v-if="form.processing">Registrando...</span>
                                <span v-else>Crear Cuenta</span>
                            </button>
                        </div>

                        <div class="border-t border-gray-100 pt-4 text-center">
                            <span class="text-xs leading-4 text-gray-500">¿Ya tienes cuenta? </span>
                            <Link :href="route('login')" class="text-xs leading-4 font-semibold text-[#465FFF] hover:text-[#3641F5]">
                                Inicia Sesión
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
