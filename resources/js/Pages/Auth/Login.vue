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
        <Head title="Iniciar Sesión - CINSDEI" />

        <!-- Mitad Izquierda: Formulario de Acceso -->
        <div class="flex w-full flex-1 flex-col justify-center bg-white/95 px-6 py-12 sm:px-12 lg:w-1/2">
            <div class="login-rise mx-auto w-full max-w-md">
                <!-- Marca -->
                <div class="mb-8 flex items-center gap-4">
                    <div class="flex size-10 items-center justify-center rounded-xl border border-gray-200/80 bg-white p-2 shadow-theme-xs">
                        <ApplicationLogo class="h-full w-auto" />
                    </div>
                    <div>
                        <span class="block text-base leading-6 font-semibold tracking-tight text-gray-900">CINSDEI</span>
                        <span class="block text-xs leading-4 text-gray-500">Plataforma Operativa</span>
                    </div>
                </div>

                <!-- Encabezado -->
                <div class="mb-8">
                    <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-[#465FFF]">Acceso Corporativo</p>
                    <h1 class="mt-1 text-2xl leading-8 font-semibold tracking-tight text-gray-900">
                        Iniciar Sesión
                    </h1>
                    <p class="mt-2 text-sm leading-5 text-gray-500">
                        Ingresa tus credenciales autorizadas para continuar.
                    </p>
                </div>

                <!-- Alerta de estado -->
                <div v-if="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50/80 px-4 py-4 text-sm leading-5 font-medium text-emerald-800">
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <!-- Correo -->
                    <div>
                        <label for="email" class="mb-2 block text-sm leading-5 font-medium text-gray-700">
                            Correo Electrónico <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="email"
                            type="email"
                            v-model="form.email"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="operador@cinsdei.com"
                            class="h-10 w-full rounded-lg border border-gray-300 bg-white px-4 text-sm leading-5 text-gray-900 shadow-theme-xs placeholder:text-gray-400 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15 focus:outline-none transition-colors"
                            :class="{ 'border-[#F04438] focus:border-[#F04438] focus:ring-[#F04438]/15': form.errors.email }"
                        />
                        <p v-if="form.errors.email" class="mt-2 text-xs leading-4 font-medium text-[#F04438]">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- Contraseña -->
                    <div>
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <label for="password" class="block text-sm leading-5 font-medium text-gray-700">
                                Contraseña <span class="text-rose-600">*</span>
                            </label>
                            <Link
                                v-if="canResetPassword"
                                :href="route('password.request')"
                                class="text-xs leading-4 font-semibold text-[#465FFF] hover:text-[#3641F5] transition-colors"
                            >
                                ¿Olvidaste tu contraseña?
                            </Link>
                        </div>
                        <div class="relative">
                            <input
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                v-model="form.password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white pl-4 pr-10 text-sm leading-5 text-gray-900 shadow-theme-xs placeholder:text-gray-400 focus:border-[#465FFF] focus:ring-2 focus:ring-[#465FFF]/15 focus:outline-none transition-colors"
                                :class="{ 'border-[#F04438] focus:border-[#F04438] focus:ring-[#F04438]/15': form.errors.password }"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                                class="absolute top-1/2 right-2 -translate-y-1/2 inline-flex size-8 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-gray-800 transition-colors"
                            >
                                <svg v-if="!showPassword" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg v-else class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="mt-2 text-xs leading-4 font-medium text-[#F04438]">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Recordar sesión -->
                    <div class="flex items-center justify-between">
                        <label class="flex items-center cursor-pointer select-none">
                            <Checkbox name="remember" v-model:checked="form.remember" />
                            <span class="ms-2 text-sm leading-5 text-gray-700">
                                Mantener sesión iniciada
                            </span>
                        </label>
                    </div>

                    <!-- CTA Principal -->
                    <div class="pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex h-10 w-full items-center justify-center rounded-lg bg-[#465FFF] px-4 text-sm leading-5 font-semibold text-white shadow-theme-xs transition-all hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-50 select-none"
                        >
                            <span v-if="form.processing" class="mr-2 size-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                            {{ form.processing ? 'Verificando acceso...' : 'Entrar al Sistema' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Mitad Derecha: Portada Editorial CINSDEI -->
        <div class="login-cover relative hidden min-h-screen w-full items-center justify-center bg-[#0B1120] lg:flex lg:w-1/2 overflow-hidden select-none">
            <div class="absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-[#465FFF]/80 via-[#465FFF]/30 to-emerald-400/60"></div>

            <!-- Grid Shape Top-Right -->
            <div class="absolute top-0 right-0 w-full max-w-[440px] pointer-events-none opacity-40">
                <img src="/images/shape/grid-01.svg" alt="" class="w-full" />
            </div>

            <!-- Grid Shape Bottom-Left -->
            <div class="absolute bottom-0 left-0 w-full max-w-[440px] rotate-180 pointer-events-none opacity-40">
                <img src="/images/shape/grid-01.svg" alt="" class="w-full" />
            </div>

            <!-- Contenido Editorial -->
            <div class="login-rise login-delay relative z-10 flex max-w-md flex-col px-10">
                <div class="mb-6 flex size-16 items-center justify-center rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-md shadow-[0_24px_48px_-12px_rgba(0,0,0,0.45)]">
                    <ApplicationLogo class="h-full w-auto" />
                </div>

                <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-[#93A8FF]">
                    Centro de Operación Integral
                </p>
                <h2 class="mt-2 text-2xl leading-8 font-semibold tracking-tight text-white">
                    Control centralizado de afiliados, finanzas y asistencia.
                </h2>
                <p class="mt-4 text-sm leading-6 text-gray-300">
                    Gestiona expedientes mensuales, concentrados bancarios, agenda de vencimientos y reloj checador desde un solo entorno seguro.
                </p>

                <div class="mt-8 grid grid-cols-3 gap-4 border-t border-white/10 pt-6">
                    <div>
                        <span class="block text-sm leading-5 font-semibold text-white">Expedientes</span>
                        <span class="mt-1 block text-xs leading-4 text-gray-300">Control 9/9 mensual</span>
                    </div>
                    <div>
                        <span class="block text-sm leading-5 font-semibold text-white">Finanzas</span>
                        <span class="mt-1 block text-xs leading-4 text-gray-300">Saldos y cortes</span>
                    </div>
                    <div>
                        <span class="block text-sm leading-5 font-semibold text-white">Asistencia</span>
                        <span class="mt-1 block text-xs leading-4 text-gray-300">Kiosco en vivo</span>
                    </div>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>

<style scoped>
.login-cover {
    background-image:
        radial-gradient(640px 320px at 15% 15%, rgba(70, 95, 255, 0.24), transparent 65%),
        radial-gradient(520px 280px at 85% 85%, rgba(18, 183, 106, 0.16), transparent 65%);
}

@keyframes loginRise {
    from {
        opacity: 0;
        transform: translateY(8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.login-rise {
    animation: loginRise 240ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.login-delay {
    animation-delay: 60ms;
}

@media (prefers-reduced-motion: reduce) {
    .login-rise,
    .login-delay {
        animation: none !important;
        transition: none !important;
    }
}
</style>
