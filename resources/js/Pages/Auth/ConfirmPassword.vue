<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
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

        <div class="w-full max-w-md mx-auto">
            <div class="mb-6 sm:mb-8">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Área Segura</h1>
                <p class="text-sm text-gray-500 mt-2">
                    Esta es un área protegida. Por favor, confirma tu contraseña para continuar.
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5">
                <div>
                    <InputLabel for="password" value="Contraseña" class="mb-1.5" />
                    <TextInput
                        id="password"
                        type="password"
                        class="w-full"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        autofocus
                    />
                    <InputError class="mt-1" :message="form.errors.password" />
                </div>

                <div>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full inline-flex items-center justify-center rounded-lg bg-[#465FFF] py-3 px-5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50 transition-colors"
                    >
                        Confirmar
                    </button>
                </div>
            </form>
        </div>
    </GuestLayout>
</template>
