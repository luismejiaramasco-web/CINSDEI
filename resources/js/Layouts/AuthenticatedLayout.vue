<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import PWAInstallBanner from '@/Components/PWAInstallBanner.vue';
import ToastNotification from '@/Components/ToastNotification.vue';
import BottomNavigation from '@/Components/BottomNavigation.vue';
import MobileBottomMenu from '@/Components/MobileBottomMenu.vue';
import { Link, usePage } from '@inertiajs/vue3';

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
    <div class="flex h-screen overflow-hidden bg-[#F1F5F9] font-sans">
        <!-- PWA Banner -->
        <PWAInstallBanner />

        <!-- Toasts -->
        <div v-if="$page.props.flash?.success" class="fixed top-20 sm:top-5 right-0 sm:right-5 z-[150] w-full sm:max-w-sm p-4 sm:p-0">
            <ToastNotification :message="$page.props.flash.success" type="success" />
        </div>
        <div v-if="$page.props.flash?.error" class="fixed top-20 sm:top-5 right-0 sm:right-5 z-[150] w-full sm:max-w-sm p-4 sm:p-0">
            <ToastNotification :message="$page.props.flash.error" type="error" />
        </div>

        <!-- TAILADMIN SIDEBAR -->
        <aside 
            class="hidden lg:flex flex-col bg-[#1C2434] transition-all duration-300 ease-in-out shrink-0 z-50 select-none"
            :class="isSidebarOpen ? 'w-64' : 'w-20'"
        >
            <!-- Logo area -->
            <div class="h-20 flex items-center justify-between px-6 border-b border-[#2E3A47]">
                <Link :href="route('dashboard')" class="flex items-center gap-3">
                    <ApplicationLogo class="h-9 w-auto" />
                    <span v-if="isSidebarOpen" class="font-bold text-white text-lg tracking-tight">AgendaSipNet</span>
                </Link>
                <button 
                    v-if="isSidebarOpen"
                    @click="toggleSidebar" 
                    class="text-[#8A99AD] hover:text-white p-1 rounded-md transition-colors"
                    title="Colapsar menú"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 overflow-y-auto py-6 px-4 space-y-6 tailadmin-scrollbar">
                <!-- Operaciones -->
                <div>
                    <h3 v-if="isSidebarOpen" class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-[#8A99AD]">
                        Operaciones
                    </h3>
                    <div class="space-y-1">
                        <Link 
                            v-for="item in navigation" 
                            :key="item.name" 
                            :href="item.href"
                            class="group relative flex items-center gap-3 rounded-lg py-2.5 px-3 font-medium transition-colors duration-200"
                            :class="item.current ? 'bg-[#333A48] text-white shadow-sm' : 'text-[#DEE4EE] hover:bg-[#333A48] hover:text-white'"
                            :title="!isSidebarOpen ? item.name : ''"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                            </svg>
                            <span v-if="isSidebarOpen" class="text-sm font-medium">{{ item.name }}</span>
                        </Link>
                    </div>
                </div>

                <!-- Administración -->
                <div>
                    <h3 v-if="isSidebarOpen" class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-[#8A99AD]">
                        Administración
                    </h3>
                    <div class="space-y-1">
                        <template v-for="item in adminNavigation" :key="item.name">
                            <Link 
                                v-if="!item.roles || item.roles.includes(userRole)" 
                                :href="item.href"
                                class="group relative flex items-center gap-3 rounded-lg py-2.5 px-3 font-medium transition-colors duration-200"
                                :class="item.current ? 'bg-[#333A48] text-white shadow-sm' : 'text-[#DEE4EE] hover:bg-[#333A48] hover:text-white'"
                                :title="!isSidebarOpen ? item.name : ''"
                            >
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                                </svg>
                                <span v-if="isSidebarOpen" class="text-sm font-medium">{{ item.name }}</span>
                            </Link>
                        </template>
                    </div>
                </div>

                <!-- Catálogos -->
                <div>
                    <h3 v-if="isSidebarOpen" class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-[#8A99AD]">
                        Catálogos
                    </h3>
                    <div class="space-y-1">
                        <Link 
                            v-for="item in catalogNavigation" 
                            :key="item.name" 
                            :href="item.href"
                            class="group relative flex items-center gap-3 rounded-lg py-2.5 px-3 font-medium transition-colors duration-200"
                            :class="item.current ? 'bg-[#333A48] text-white shadow-sm' : 'text-[#DEE4EE] hover:bg-[#333A48] hover:text-white'"
                            :title="!isSidebarOpen ? item.name : ''"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                            </svg>
                            <span v-if="isSidebarOpen" class="text-sm font-medium">{{ item.name }}</span>
                        </Link>
                    </div>
                </div>
            </nav>

            <!-- Bottom collapse button for collapsed state -->
            <div v-if="!isSidebarOpen" class="p-3 border-t border-[#2E3A47] flex justify-center">
                <button 
                    @click="toggleSidebar" 
                    class="p-2 text-[#8A99AD] hover:text-white hover:bg-[#333A48] rounded-lg transition-colors"
                    title="Expandir menú"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                    </svg>
                </button>
            </div>
        </aside>

        <!-- CONTENT AREA (HEADER + MAIN) -->
        <div class="relative flex flex-1 flex-col overflow-y-auto overflow-x-hidden">
            <!-- TAILADMIN TOP NAVBAR -->
            <header class="sticky top-0 z-40 flex w-full bg-white border-b border-stroke shadow-sm">
                <div class="flex flex-grow items-center justify-between py-3.5 px-4 md:px-6 2xl:px-8">
                    <!-- Left Hand: Toggle & Brand for Mobile -->
                    <div class="flex items-center gap-3 sm:gap-4">
                        <button 
                            @click="toggleSidebar" 
                            class="p-2 rounded-lg border border-stroke bg-white hover:bg-[#F1F5F9] text-slate-600 transition-colors hidden lg:flex"
                            title="Alternar menú lateral"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <div class="lg:hidden flex items-center gap-2">
                            <ApplicationLogo class="h-8 w-auto" />
                            <span class="font-bold text-slate-900 text-base">AgendaSipNet</span>
                        </div>
                    </div>

                    <!-- Right Hand: Push notifications & User Dropdown -->
                    <div class="flex items-center gap-3 2xl:gap-6">
                        <!-- Push Notification Bell -->
                        <button 
                            @click="subscribeToPush" 
                            title="Activar Notificaciones Push"
                            class="relative flex h-9.5 w-9.5 items-center justify-center rounded-full border border-stroke bg-[#F1F5F9] text-slate-600 hover:text-[#3C50E0] transition-colors p-2"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </button>

                        <!-- TailAdmin User Profile Dropdown -->
                        <Dropdown align="right" width="56">
                            <template #trigger>
                                <button class="flex items-center gap-3 select-none text-left">
                                    <div class="hidden text-right lg:block">
                                        <span class="block text-sm font-medium text-black truncate max-w-[150px]">
                                            {{ $page.props.auth.user.name }}
                                        </span>
                                        <span class="block text-xs font-normal text-[#8A99AD] capitalize">
                                            {{ userRole || 'Operador' }}
                                        </span>
                                    </div>
                                    <div class="h-10 w-10 rounded-full overflow-hidden border border-stroke bg-slate-100 flex items-center justify-center shrink-0">
                                        <img 
                                            v-if="$page.props.auth.user.foto_path" 
                                            :src="'/storage/' + $page.props.auth.user.foto_path" 
                                            class="h-full w-full object-cover" 
                                            alt="User Avatar"
                                        />
                                        <span v-else class="font-bold text-[#3C50E0] text-sm uppercase">
                                            {{ $page.props.auth.user.name.charAt(0) }}
                                        </span>
                                    </div>
                                    <svg class="h-4 w-4 text-slate-400 hidden sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                            </template>
                            <template #content>
                                <div class="px-4 py-3 border-b border-stroke lg:hidden">
                                    <p class="text-sm font-medium text-slate-900 truncate">{{ $page.props.auth.user.name }}</p>
                                    <p class="text-xs text-[#8A99AD] capitalize">{{ userRole || 'Operador' }}</p>
                                </div>
                                <DropdownLink :href="route('profile.edit')" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:text-[#3C50E0] hover:bg-[#F1F5F9] transition-colors">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    Mi Perfil
                                </DropdownLink>
                                <DropdownLink :href="route('company.edit')" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:text-[#3C50E0] hover:bg-[#F1F5F9] transition-colors">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                    Configuración Empresa
                                </DropdownLink>
                                <div class="border-t border-stroke my-1"></div>
                                <DropdownLink :href="route('logout')" method="post" as="button" class="flex items-center gap-2 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-colors w-full text-left font-medium">
                                    <svg class="h-4 w-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    Cerrar Sesión
                                </DropdownLink>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </header>

            <!-- MAIN PAGE WRAPPER -->
            <main class="w-full flex-1">
                <div class="mx-auto max-w-screen-2xl p-4 md:p-6 2xl:p-10 pb-28 lg:pb-10">
                    <!-- Page Header Slot (Breadcrumb / Title) -->
                    <div v-if="$slots.header" class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <slot name="header" />
                    </div>

                    <!-- Page Body Slot -->
                    <slot />
                </div>
            </main>
        </div>

        <!-- MOBILE NATIVE NAVIGATION (PWA) -->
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
.tailadmin-scrollbar::-webkit-scrollbar {
    width: 5px;
}
.tailadmin-scrollbar::-webkit-scrollbar-track {
    background: #1C2434;
}
.tailadmin-scrollbar::-webkit-scrollbar-thumb {
    background: #333A48;
    border-radius: 4px;
}
.tailadmin-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #475569;
}
</style>
