<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    laravelVersion: {
        type: String,
        required: true,
    },
    phpVersion: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Head title="CINSDEI — Plataforma Operativa" />

    <div class="welcome-stage relative flex min-h-screen flex-col justify-between bg-[#0B1120] text-white antialiased selection:bg-[#465FFF] selection:text-white overflow-hidden">
        <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/80 via-[#465FFF]/30 to-emerald-400/60"></div>

        <!-- Barra Superior Translúcida -->
        <header class="relative z-10 mx-auto flex w-full max-w-6xl items-center justify-between px-6 py-6">
            <div class="flex items-center gap-4">
                <div class="flex size-10 items-center justify-center rounded-xl border border-white/15 bg-white/10 p-2 backdrop-blur-md">
                    <ApplicationLogo class="h-full w-auto" />
                </div>
                <div>
                    <span class="block text-base leading-6 font-semibold tracking-tight text-white">CINSDEI</span>
                    <span class="block text-xs leading-4 text-gray-300">Plataforma Operativa</span>
                </div>
            </div>

            <nav v-if="canLogin" class="flex items-center gap-2">
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-[#465FFF] px-4 text-sm leading-5 font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] transition-all"
                >
                    Ir al Panel
                </Link>

                <template v-else>
                    <Link
                        :href="route('login')"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-[#465FFF] px-4 text-sm leading-5 font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] transition-all"
                    >
                        Iniciar Sesión
                    </Link>

                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="inline-flex h-10 items-center justify-center rounded-lg border border-white/15 bg-white/10 px-4 text-sm leading-5 font-medium text-white backdrop-blur-md hover:bg-white/15 transition-colors"
                    >
                        Crear Cuenta
                    </Link>
                </template>
            </nav>
        </header>

        <!-- Centro Editorial Pantalla Completa -->
        <main class="welcome-rise relative z-10 mx-auto flex w-full max-w-6xl flex-1 flex-col justify-center px-6 py-12">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-4 py-1 text-xs leading-4 font-semibold text-[#93A8FF] backdrop-blur-md">
                    <span class="size-2 rounded-full bg-emerald-400"></span>
                    Sistema Corporativo Activo
                </span>

                <h1 class="mt-6 text-4xl leading-tight font-semibold tracking-tight text-white sm:text-5xl">
                    Operación integral de afiliados, finanzas y asistencia en un solo lugar.
                </h1>

                <p class="mt-4 text-base leading-6 text-gray-300">
                    Centraliza expedientes digitales, concentrados bancarios, calendario de cortes y pagos, control de asistencia y facturación desde una plataforma rápida y auditable.
                </p>

                <div v-if="canLogin" class="mt-8 flex flex-wrap items-center gap-4">
                    <Link
                        :href="$page.props.auth.user ? route('dashboard') : route('login')"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#465FFF] px-6 text-sm leading-5 font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] transition-all"
                    >
                        <span>{{ $page.props.auth.user ? 'Entrar al Dashboard' : 'Acceder a la Plataforma' }}</span>
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </Link>
                </div>
            </div>

            <div class="mt-12 grid grid-cols-1 divide-y divide-white/10 border-t border-white/10 pt-8 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <div class="py-4 sm:py-0 sm:pr-6">
                    <p class="text-sm leading-5 font-semibold text-white">Afiliados y Expedientes</p>
                    <p class="mt-1 text-xs leading-4 text-gray-300">Seguimiento mensual 9/9, sellos FIEL/CSD y contratos bancarios.</p>
                </div>
                <div class="py-4 sm:px-6 sm:py-0">
                    <p class="text-sm leading-5 font-semibold text-white">Concentrados Financieros</p>
                    <p class="mt-1 text-xs leading-4 text-gray-300">Saldos, matriz de bancos, cortes TDC, terminales y créditos.</p>
                </div>
                <div class="py-4 sm:pl-6 sm:py-0">
                    <p class="text-sm leading-5 font-semibold text-white">Agenda y Reloj Checador</p>
                    <p class="mt-1 text-xs leading-4 text-gray-300">Vencimientos programados, kiosco en vivo y reportes semanales.</p>
                </div>
            </div>
        </main>

        <footer class="relative z-10 mx-auto flex w-full max-w-6xl items-center justify-between border-t border-white/10 px-6 py-6 text-xs leading-4 text-gray-300">
            <span>CINSDEI</span>
            <span class="tabular-nums">Entorno seguro · Laravel {{ laravelVersion }}</span>
        </footer>
    </div>
</template>

<style scoped>
.welcome-stage {
    background-image:
        radial-gradient(720px 360px at 10% 10%, rgba(70, 95, 255, 0.24), transparent 65%),
        radial-gradient(560px 300px at 90% 85%, rgba(18, 183, 106, 0.16), transparent 65%);
}

@keyframes welcomeRise {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

.welcome-rise {
    animation: welcomeRise 240ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

@media (prefers-reduced-motion: reduce) {
    .welcome-rise {
        animation: none !important;
        transition: none !important;
    }
}
</style>
