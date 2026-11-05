<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Recuperar Contraseña" />

        <div class="w-full max-w-md mx-auto">
            <div class="mb-6 sm:mb-8">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Recuperar Contraseña</h1>
                <p class="text-sm text-gray-500 mt-2">
                    Ingresa tu correo electrónico registrado y te enviaremos un enlace para restablecer tu contraseña.
                </p>
            </div>

            <div v-if="status" class="mb-4 rounded-lg bg-[#E8F8F0] p-3 text-sm font-medium text-[#12B76A] border border-[#12B76A]/20">
                {{ status }}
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
                        placeholder="tu@correo.com"
                    />
                    <InputError class="mt-1" :message="form.errors.email" />
                </div>

                <div>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full inline-flex items-center justify-center rounded-lg bg-[#465FFF] py-3 px-5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50 transition-colors"
                    >
                        <span v-if="form.processing">Enviando enlace...</span>
                        <span v-else>Enviar Enlace de Recuperación</span>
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
