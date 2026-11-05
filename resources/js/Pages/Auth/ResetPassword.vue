<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    email: {
        type: String,
        required: true,
    },
    token: {
        type: String,
        required: true,
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Restablecer Contraseña" />

        <div class="w-full max-w-md mx-auto">
            <div class="mb-6 sm:mb-8">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Restablecer Contraseña</h1>
                <p class="text-sm text-gray-500 mt-2">
                    Ingresa tu nueva contraseña para acceder nuevamente a tu cuenta.
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5">
                <div>
                    <InputLabel for="email" value="Correo Electrónico" class="mb-1.5" />
                    <TextInput
                        id="email"
                        type="email"
                        class="w-full"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                    />
                    <InputError class="mt-1" :message="form.errors.email" />
                </div>

                <div>
                    <InputLabel for="password" value="Nueva Contraseña" class="mb-1.5" />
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
                    <InputLabel for="password_confirmation" value="Confirmar Contraseña" class="mb-1.5" />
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

                <div>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full inline-flex items-center justify-center rounded-lg bg-[#465FFF] py-3 px-5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50 transition-colors"
                    >
                        <span v-if="form.processing">Guardando...</span>
                        <span v-else>Restablecer Contraseña</span>
                    </button>
                </div>

                <div class="text-center pt-2">
                    <Link :href="route('login')" class="text-xs font-semibold text-[#465FFF] hover:text-[#3641F5]">
                        Volver a Iniciar Sesión
                    </Link>
                </div>
            </form>
        </div>
    </GuestLayout>
</template>
