<script setup>
import { ref, onMounted } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import PWAInstallBanner from '@/Components/PWAInstallBanner.vue';
import ToastNotification from '@/Components/ToastNotification.vue';
import BottomNavigation from '@/Components/BottomNavigation.vue';
import MobileBottomMenu from '@/Components/MobileBottomMenu.vue';
import { Link, usePage } from '@inertiajs/vue3';

const showingNavigationDropdown = ref(false);
const isSidebarOpen = ref(true);
const showMobileMenu = ref(false);

const toggleSidebar = () => {
    isSidebarOpen.value = !isSidebarOpen.value;
};

const navigation = [
    { name: 'Inicio', href: route('dashboard'), icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', current: route().current('dashboard') },
    { name: 'Agenda', href: route('agenda.index'), icon: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', current: route().current('agenda.*') },
    { name: 'Clientes', href: route('clients.index'), icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z', current: route().current('clients.*') },
    { name: 'Ventas', href: route('quotations.index'), icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', current: route().current('quotations.*') },
];

const adminNavigation = [
    { name: 'Productos', href: route('products.index'), icon: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', current: route().current('products.*'), roles: ['administrador', 'vendedor'] },
    { name: 'Usuarios', href: route('users.index'), icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', current: route().current('users.*'), roles: ['administrador'] },
];

const catalogNavigation = [
    { name: 'Series / Folios', href: route('series.index'), icon: 'M7 20l4-16m2 16l4-16M6 9h14M4 15h14', current: route().current('series.*') },
    { name: 'Impuestos', href: route('taxes.index'), icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', current: route().current('taxes.*') },
];

const userRole = usePage().props.auth.user.rol;

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding)
        .replace(/\-/g, '+')
        .replace(/_/g, '/');

    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);

    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

const subscribeToPush = async () => {
    try {
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            alert('Las notificaciones Push no son soportadas en este navegador.');
            return;
        }

        const registration = await navigator.serviceWorker.ready;
        const vapidPublicKey = import.meta.env.VITE_VAPID_PUBLIC_KEY;

        const subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(vapidPublicKey)
        });

        await axios.post('/push-subscription', subscription);
        alert('¡Notificaciones Push activadas exitosamente!');
    } catch (e) {
        console.error('Error suscribiendo a push:', e);
        if (Notification.permission === 'denied') {
            alert('Debes permitir las notificaciones en tu navegador.');
        } else {
            alert('Hubo un error al activar las notificaciones.');
        }
    }
};
</script>

<template>
    <div class="min-h-[100dvh] bg-slate-50 font-sans selection:bg-blue-100 selection:text-blue-900 overflow-x-hidden">
        <!-- PWA Banner -->
        <PWAInstallBanner />

        <!-- Toasts -->
        <div v-if="$page.props.flash?.success" class="fixed top-20 sm:top-5 right-0 sm:right-5 z-[150] w-full sm:max-w-sm p-4 sm:p-0">
            <ToastNotification :message="$page.props.flash.success" type="success" />
        </div>
        <div v-if="$page.props.flash?.error" class="fixed top-20 sm:top-5 right-0 sm:right-5 z-[150] w-full sm:max-w-sm p-4 sm:p-0">
            <ToastNotification :message="$page.props.flash.error" type="error" />
        </div>

        <!-- SIDEBAR (DESKTOP) -->
        <aside 
            class="fixed inset-y-0 left-0 z-50 bg-white border-r border-slate-200 transition-all duration-300 ease-in-out hidden lg:flex flex-col"
            :class="isSidebarOpen ? 'w-64' : 'w-20'"
        >
            <!-- Logo area -->
            <div class="h-20 flex items-center px-6 border-b border-slate-50 shrink-0">
                <Link :href="route('dashboard')" class="flex items-center gap-3">
                    <ApplicationLogo class="h-10 w-auto" />
                    <span v-if="isSidebarOpen" class="font-black text-slate-900 tracking-tighter text-xl">AgendaSipNet</span>
                </Link>
            </div>

            <!-- Nav Links -->
            <nav class="flex-1 overflow-y-auto py-6 px-3 space-y-8 custom-scrollbar">
                <!-- Main Section -->
                <div class="space-y-1">
                    <p v-if="isSidebarOpen" class="px-3 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4">Operaciones</p>
                    <Link v-for="item in navigation" :key="item.name" :href="item.href"
                        class="flex items-center p-3 rounded-xl transition-all duration-200 group"
                        :class="item.current ? 'bg-blue-50 text-[#0091DA]' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900'">
                        <svg class="h-5 w-5 shrink-0" :class="item.current ? 'text-[#0091DA]' : 'text-slate-400 group-hover:text-slate-600'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                        </svg>
                        <span v-if="isSidebarOpen" class="ml-3 font-bold text-sm">{{ item.name }}</span>
                    </Link>
                </div>

                <!-- Admin Section -->
                <div class="space-y-1">
                    <p v-if="isSidebarOpen" class="px-3 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4">Administración</p>
                    <template v-for="item in adminNavigation" :key="item.name">
                        <Link v-if="!item.roles || item.roles.includes(userRole)" :href="item.href"
                            class="flex items-center p-3 rounded-xl transition-all duration-200 group"
                            :class="item.current ? 'bg-red-50 text-[#E30613]' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900'">
                            <svg class="h-5 w-5 shrink-0" :class="item.current ? 'text-[#E30613]' : 'text-slate-400 group-hover:text-slate-600'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                            </svg>
                            <span v-if="isSidebarOpen" class="ml-3 font-bold text-sm">{{ item.name }}</span>
                        </Link>
                    </template>
                </div>

                <!-- Catalogs Section -->
                <div class="space-y-1">
                    <p v-if="isSidebarOpen" class="px-3 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4">Catálogos</p>
                    <Link v-for="item in catalogNavigation" :key="item.name" :href="item.href"
                        class="flex items-center p-3 rounded-xl transition-all duration-200 group"
                        :class="item.current ? 'bg-green-50 text-[#84BD00]' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900'">
                        <svg class="h-5 w-5 shrink-0" :class="item.current ? 'text-[#84BD00]' : 'text-slate-400 group-hover:text-slate-600'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                        </svg>
                        <span v-if="isSidebarOpen" class="ml-3 font-bold text-sm">{{ item.name }}</span>
                    </Link>
                </div>
            </nav>

            <!-- Bottom area -->
            <div class="p-4 border-t border-slate-100 italic transition-all">
                <button @click="toggleSidebar" class="w-full flex items-center justify-center p-2 rounded-xl bg-slate-50 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition-all">
                    <svg class="h-5 w-5 transition-transform duration-300" :class="!isSidebarOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                </button>
            </div>
        </aside>

        <!-- MAIN LAYOUT -->
        <div class="transition-all duration-300 ease-in-out" :class="isSidebarOpen ? 'lg:ml-64' : 'lg:ml-20'">
            
            <!-- TOP NAVBAR -->
            <nav class="sticky top-0 z-40 bg-white/90 backdrop-blur-xl border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between safe-top-padding" style="height: auto; min-height: 4rem;">
                <!-- Left Hand -->
                <div class="flex items-center gap-4">
                    <div class="lg:hidden flex items-center gap-2">
                        <ApplicationLogo class="h-8 w-auto" />
                        <span class="font-black text-slate-900 tracking-tighter text-base">AgendaSipNet</span>
                    </div>
                    <div class="hidden lg:block h-1.5 w-full bg-gradient-to-r from-[#6F1132] via-[#C09B57] to-[#6F1132] absolute top-0 left-0 rounded-full opacity-50"></div>
                </div>

                <!-- Right Hand -->
                <div class="flex items-center gap-2 sm:gap-4">
                    <button @click="subscribeToPush" title="Activar Notificaciones Push" class="p-2 text-slate-400 hover:text-slate-600 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </button>
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button class="flex items-center gap-3 p-1.5 rounded-2xl hover:bg-slate-50 transition-all group">
                                <div class="h-10 w-10 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 flex items-center justify-center shrink-0 shadow-sm group-hover:shadow-md transition-all">
                                    <img v-if="$page.props.auth.user.foto_path" :src="'/storage/' + $page.props.auth.user.foto_path" class="h-full w-full object-cover" />
                                    <span v-else class="font-black text-blue-600 text-sm capitalize">{{ $page.props.auth.user.name.charAt(0) }}</span>
                                </div>
                                <div class="hidden sm:block text-left">
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-1">Operador</p>
                                    <p class="text-xs font-black text-slate-900 max-w-[120px] truncate">{{ $page.props.auth.user.name }}</p>
                                </div>
                                <svg class="h-4 w-4 text-slate-400 group-hover:text-slate-600 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </template>
                        <template #content>
                            <div class="p-2 border-b border-slate-50 lg:hidden">
                                <p class="text-xs font-black text-slate-900 px-3 truncate">{{ $page.props.auth.user.name }}</p>
                            </div>
                            <DropdownLink :href="route('company.edit')" class="font-bold text-xs text-slate-600 hover:text-[#0091DA] hover:bg-blue-50 py-3">Configuración Empresa</DropdownLink>
                            <DropdownLink :href="route('profile.edit')" class="font-bold text-xs text-slate-600 hover:text-[#0091DA] hover:bg-blue-50 py-3">Mi Perfil</DropdownLink>
                            <div class="border-t border-slate-50 my-1"></div>
                            <DropdownLink :href="route('logout')" method="post" as="button" class="font-black text-xs text-red-600 hover:bg-red-50 py-3 text-left w-full">Cerrar Sesión</DropdownLink>
                        </template>
                    </Dropdown>
                </div>
            </nav>

            <!-- PAGE CONTENT WITH IOS TRANSITIONS -->
            <main class="relative z-10 pb-32 lg:pb-0">
                <header v-if="$slots.header" class="bg-white/50 border-b border-slate-100">
                    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
                        <slot name="header" />
                    </div>
                </header>

                <div class="p-0 sm:p-6 lg:p-8">
                    <Transition 
                        name="ios-slide" 
                        mode="out-in"
                        appear
                    >
                        <div :key="$page.url" class="page-container">
                            <slot />
                        </div>
                    </Transition>
                </div>
            </main>
        </div>

        <!-- MOBILE NATIVE NAVIGATION -->
        <BottomNavigation 
            :navigation="navigation" 
            @open-menu="showMobileMenu = true" 
        />

        <MobileBottomMenu 
            :show="showMobileMenu" 
            :user="$page.props.auth.user" 
            @close="showMobileMenu = false" 
        />
    </div>
</template>

<style>
.custom-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

/* IOS STYLE TRANSITIONS */
.ios-slide-enter-active,
.ios-slide-leave-active {
  transition: all 0.2s cubic-bezier(0.32, 0.72, 0, 1);
}

.ios-slide-enter-from {
  opacity: 0;
  transform: translateX(30px);
}

.ios-slide-leave-to {
  opacity: 0;
  transform: translateX(-30px);
}

.page-container {
    width: 100%;
}

/* Fix for safe area in mobile */
.safe-top-padding {
    padding-top: env(safe-area-inset-top, 0px);
}

@supports (padding-top: env(safe-area-inset-top)) {
    nav.sticky { 
        min-height: calc(4rem + env(safe-area-inset-top, 0px)) !important; 
    }
    
    .lg\:ml-64, .lg\:ml-20 {
        /* Ensure content doesn't jump */
    }
}

/* App Native Feel Tweaks */
body {
    -webkit-overflow-scrolling: touch;
    overscroll-behavior-y: none;
    padding-bottom: env(safe-area-inset-bottom, 0px);
}
</style>