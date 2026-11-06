<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    canResetPassword: { type: Boolean },
    status: { type: String },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Iniciar Sesión - AgendaSipNet" />

        <!-- LEFT HALF: FORMULARIO OFICIAL TAILADMIN -->
        <div class="flex w-full flex-1 flex-col justify-center px-6 sm:px-12 lg:w-1/2 py-10 max-w-lg mx-auto">
            <div class="w-full">
                <!-- Mobile brand logo -->
                <div class="mb-6 lg:hidden flex items-center gap-3">
                    <ApplicationLogo class="h-10 w-auto" />
                    <span class="text-xl font-bold text-gray-900 tracking-tight">AgendaSipNet</span>
                </div>

                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight mb-2">
                        Iniciar Sesión
                    </h1>
                    <p class="text-sm text-gray-500">
                        Ingresa tu correo y contraseña para acceder a la plataforma.
                    </p>
                </div>

                <!-- Status alert -->
                <div v-if="status" class="mb-6 text-sm font-medium text-[#12B76A] bg-green-50 border border-green-200 p-3 rounded-lg">
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="space-y-5">
                    <!-- Email -->
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700">
                            Correo Electrónico <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="email"
                            type="email"
                            v-model="form.email"
                            required
                            autofocus
                            placeholder="operador@agendasipnet.com"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-[#465FFF] focus:ring-3 focus:ring-[#465FFF]/10 focus:outline-none transition-all"
                            :class="{ 'border-[#F04438] focus:border-[#F04438] focus:ring-[#F04438]/10': form.errors.email }"
                        />
                        <p v-if="form.errors.email" class="text-xs text-[#F04438] mt-1.5 font-medium">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700">
                            Contraseña <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                v-model="form.password"
                                required
                                placeholder="••••••••"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pe-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-[#465FFF] focus:ring-3 focus:ring-[#465FFF]/10 focus:outline-none transition-all"
                                :class="{ 'border-[#F04438] focus:border-[#F04438] focus:ring-[#F04438]/10': form.errors.password }"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute top-1/2 right-3.5 -translate-y-1/2 cursor-pointer text-gray-400 hover:text-gray-600 transition-colors p-1"
                            >
                                <svg v-if="!showPassword" class="h-5 w-5 text-gray-500 hover:text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg v-else class="h-5 w-5 text-gray-400 hover:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="text-xs text-[#F04438] mt-1.5 font-medium">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Checkbox & Forgot Password -->
                    <div class="flex items-center justify-between">
                        <label class="flex items-center cursor-pointer select-none">
                            <Checkbox name="remember" v-model:checked="form.remember" />
                            <span class="ms-2.5 text-sm text-gray-700">
                                Mantener sesión iniciada
                            </span>
                        </label>

                        <Link
                            v-if="canResetPassword"
                            :href="route('password.request')"
                            class="text-sm font-medium text-[#465FFF] hover:text-[#3641F5] transition-colors"
                        >
                            ¿Olvidaste tu contraseña?
                        </Link>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex w-full items-center justify-center rounded-lg bg-[#465FFF] px-4 py-3 text-sm font-medium text-white shadow-theme-xs transition-all hover:bg-[#3641F5] active:translate-y-px disabled:opacity-50 select-none"
                        >
                            <span v-if="form.processing" class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                            Entrar al Sistema
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- RIGHT HALF: COVER OFICIAL TAILADMIN -->
        <div class="relative hidden min-h-screen w-full items-center justify-center bg-[#0C1024] lg:flex lg:w-1/2 overflow-hidden select-none">
            <!-- Grid Shape Top-Right -->
            <div class="absolute top-0 right-0 w-full max-w-[450px] pointer-events-none opacity-60">
                <img src="/images/shape/grid-01.svg" alt="grid shape" class="w-full" />
            </div>

            <!-- Grid Shape Bottom-Left -->
            <div class="absolute bottom-0 left-0 w-full max-w-[450px] rotate-180 pointer-events-none opacity-60">
                <img src="/images/shape/grid-01.svg" alt="grid shape" class="w-full" />
            </div>

            <!-- Cover Content -->
            <div class="relative z-10 flex flex-col items-center text-center px-10 max-w-md">
                <div class="h-20 w-20 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center p-3 mb-6 shadow-2xl">
                    <ApplicationLogo class="h-full w-auto" />
                </div>

                <h2 class="text-3xl font-extrabold text-white tracking-tight mb-3">
                    AgendaSipNet
                </h2>

                <p class="text-sm text-gray-400 leading-relaxed">
                    Plataforma integral para control operativo, cotizaciones, agenda y seguimiento de clientes industriales.
                </p>

                <div class="mt-8 flex items-center gap-2">
                    <span class="h-1.5 w-8 rounded-full bg-[#465FFF]"></span>
                    <span class="h-1.5 w-2 rounded-full bg-white/20"></span>
                    <span class="h-1.5 w-2 rounded-full bg-white/20"></span>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>
