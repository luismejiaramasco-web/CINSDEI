<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import PWAInstallBanner from '@/Components/PWAInstallBanner.vue';
import ToastNotification from '@/Components/ToastNotification.vue';
import { Link, usePage } from '@inertiajs/vue3';

const isSidebarOpen = ref(true);
const isMobileSidebarOpen = ref(false);

const toggleSidebar = () => {
    isSidebarOpen.value = !isSidebarOpen.value;
};

// Íconos SVG oficiales de TailAdmin v2
const navigation = [
    { 
        name: 'Dashboard', 
        href: route('dashboard'), 
        current: route().current('dashboard'),
        // TailAdmin Dashboard Icon (Grid 4 squares)
        iconPath: 'M5.5 3.25C4.25736 3.25 3.25 4.25736 3.25 5.5V8.99998C3.25 10.2426 4.25736 11.25 5.5 11.25H9C10.2426 11.25 11.25 10.2426 11.25 8.99998V5.5C11.25 4.25736 10.2426 3.25 9 3.25H5.5ZM4.75 5.5C4.75 5.08579 5.08579 4.75 5.5 4.75H9C9.41421 4.75 9.75 5.08579 9.75 5.5V8.99998C9.75 9.41419 9.41421 9.74998 9 9.74998H5.5C5.08579 9.74998 4.75 9.41419 4.75 8.99998V5.5ZM5.5 12.75C4.25736 12.75 3.25 13.7574 3.25 15V18.5C3.25 19.7426 4.25736 20.75 5.5 20.75H9C10.2426 20.75 11.25 19.7427 11.25 18.5V15C11.25 13.7574 10.2426 12.75 9 12.75H5.5ZM4.75 15C4.75 14.5858 5.08579 14.25 5.5 14.25H9C9.41421 14.25 9.75 14.5858 9.75 15V18.5C9.75 18.9142 9.41421 19.25 9 19.25H5.5C5.08579 19.25 4.75 18.9142 4.75 18.5V15ZM12.75 5.5C12.75 4.25736 13.7574 3.25 15 3.25H18.5C19.7426 3.25 20.75 4.25736 20.75 5.5V8.99998C20.75 10.2426 19.7426 11.25 18.5 11.25H15C13.7574 11.25 12.75 10.2426 12.75 8.99998V5.5ZM15 4.75C14.5858 4.75 14.25 5.08579 14.25 5.5V8.99998C14.25 9.41419 14.5858 9.74998 15 9.74998H18.5C18.9142 9.74998 19.25 9.41419 19.25 8.99998V5.5C19.25 5.08579 18.9142 4.75 18.5 4.75H15ZM15 12.75C13.7574 12.75 12.75 13.7574 12.75 15V18.5C12.75 19.7426 13.7574 20.75 15 20.75H18.5C19.7426 20.75 20.75 19.7427 20.75 18.5V15C20.75 13.7574 19.7426 12.75 18.5 12.75H15ZM14.25 15C14.25 14.5858 14.25 14.25 15 14.25H18.5C18.9142 14.25 19.25 14.5858 19.25 15V18.5C19.25 18.9142 18.9142 19.25 18.5 19.25H15C14.5858 19.25 14.25 18.9142 14.25 18.5V15Z'
    },
    { 
        name: 'Agenda', 
        href: route('agenda.index'), 
        current: route().current('agenda.*'),
        // TailAdmin Calendar Icon
        iconPath: 'M8 2C8.41421 2 8.75 2.33579 8.75 2.75V3.75H15.25V2.75C15.25 2.33579 15.5858 2 16 2C16.4142 2 16.75 2.33579 16.75 2.75V3.75H18.5C19.7426 3.75 20.75 4.75736 20.75 6V9V19C20.75 20.2426 19.7426 21.25 18.5 21.25H5.5C4.25736 21.25 3.25 20.2426 3.25 19V9V6C3.25 4.75736 4.25736 3.75 5.5 3.75H7.25V2.75C7.25 2.33579 7.58579 2 8 2ZM8 5.25H5.5C5.08579 5.25 4.75 5.58579 4.75 6V8.25H19.25V6C19.25 5.58579 18.9142 5.25 18.5 5.25H16H8ZM19.25 9.75H4.75V19C4.75 19.4142 5.08579 19.75 5.5 19.75H18.5C18.9142 19.75 19.25 19.4142 19.25 19V9.75Z'
    },
    { 
        name: 'Clientes', 
        href: route('clients.index'), 
        current: route().current('clients.*'),
        // TailAdmin User Group Icon
        iconPath: 'M14.109 5.104a2.947 2.947 0 11.001 5.39m1.687 2.727c3.802.224 5.024 2.788 5.416 4.47.186.797-.47 1.458-1.289 1.458H17.59m-5.839-11.35a2.947 2.947 0 11-5.894 0 2.947 2.947 0 015.894 0zM8.75 13.205c4.234 0 5.554 2.726 5.964 4.486.186.797-.47 1.458-1.29 1.458H4.076c-.818 0-1.475-.662-1.29-1.458.411-1.76 1.73-4.486 5.964-4.486z',
        isStroke: true
    },
    { 
        name: 'Ventas', 
        href: route('quotations.index'), 
        current: route().current('quotations.*'),
        // TailAdmin Tables/Invoices Icon
        iconPath: 'M3.25 5.5C3.25 4.25736 4.25736 3.25 5.5 3.25H18.5C19.7426 3.25 20.75 4.25736 20.75 5.5V18.5C20.75 19.7426 19.7426 20.75 18.5 20.75H5.5C4.25736 20.75 3.25 19.7426 3.25 18.5V5.5ZM5.5 4.75C5.08579 4.75 4.75 5.08579 4.75 5.5V8.58325L19.25 8.58325V5.5C19.25 5.08579 18.9142 4.75 18.5 4.75H5.5ZM19.25 10.0833H15.416V13.9165H19.25V10.0833ZM13.916 10.0833L10.083 10.0833V13.9165L13.916 13.9165V10.0833ZM8.58301 10.0833H4.75V13.9165H8.58301V10.0833ZM4.75 18.5V15.4165H8.58301V19.25H5.5C5.08579 19.25 4.75 18.9142 4.75 18.5ZM10.083 19.25V15.4165L13.916 15.4165V19.25H10.083ZM15.416 19.25V15.4165H19.25V18.5C19.25 18.9142 18.9142 19.25 18.5 19.25H15.416Z'
    },
];

const adminNavigation = [
    { 
        name: 'Productos', 
        href: route('products.index'), 
        current: route().current('products.*'), 
        roles: ['administrador', 'vendedor'],
        // TailAdmin Box / Products Icon
        iconPath: 'M12 21.072V11.029m0 0c-.23 0-.46-.053-.67-.159m.67.159c.23 0 .46-.053.671-.159m0 0a1.5 1.5 0 01-1.341 0m1.341 0l7.55-3.774M11.33 10.87L3.78 7.096m16.441 0a1.499 1.499 0 00-.592-.533L12.67 3.084a1.5 1.5 0 00-1.341 0L4.372 6.563c-.247.123-.45.309-.592.533m16.441 0a1.5 1.5 0 01.237.808v8.19a1.5 1.5 0 01-.83 1.341l-6.957 3.479a1.5 1.5 0 01-1.341 0l-6.958-3.479a1.5 1.5 0 01-.829-1.342V7.904c0-.292.085-.571.237-.808',
        isStroke: true
    },
    { 
        name: 'Usuarios', 
        href: route('users.index'), 
        current: route().current('users.*'), 
        roles: ['administrador'],
        // TailAdmin User Profile Icon
        iconPath: 'M12 3.5C7.30558 3.5 3.5 7.30558 3.5 12C3.5 14.1526 4.3002 16.1184 5.61936 17.616C6.17279 15.3096 8.24852 13.5955 10.7246 13.5955H13.2746C15.7509 13.5955 17.8268 15.31 18.38 17.6167C19.6996 16.119 20.5 14.153 20.5 12C20.5 7.30558 16.6944 3.5 12 3.5ZM17.0246 18.8566V18.8455C17.0246 16.7744 15.3457 15.0955 13.2746 15.0955H10.7246C8.65354 15.0955 6.97461 16.7744 6.97461 18.8455V18.856C8.38223 19.8895 10.1198 20.5 12 20.5C13.8798 20.5 15.6171 19.8898 17.0246 18.8566ZM2 12C2 6.47715 6.47715 2 12 2C17.5228 2 22 6.47715 22 12C22 17.5228 17.5228 22 12 22C6.47715 22 2 17.5228 2 12ZM11.9991 7.25C10.8847 7.25 9.98126 8.15342 9.98126 9.26784C9.98126 10.3823 10.8847 11.2857 11.9991 11.2857C13.1135 11.2857 14.0169 10.3823 14.0169 9.26784C14.0169 8.15342 13.1135 7.25 11.9991 7.25ZM8.48126 9.26784C8.48126 7.32499 10.0563 5.75 11.9991 5.75C13.9419 5.75 15.5169 7.32499 15.5169 9.26784C15.5169 11.2107 13.9419 12.7857 11.9991 12.7857C10.0563 12.7857 8.48126 11.2107 8.48126 9.26784Z'
    },
];

const catalogNavigation = [
    { 
        name: 'Series / Folios', 
        href: route('series.index'), 
        current: route().current('series.*'),
        iconPath: 'M7 20l4-16m2 16l4-16M6 9h14M4 15h14',
        isStroke: true
    },
    { 
        name: 'Impuestos', 
        href: route('taxes.index'), 
        current: route().current('taxes.*'),
        iconPath: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        isStroke: true
    },
];

const userRole = usePage().props.auth.user.rol;

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding).replace(/\-/g, '+').replace(/_/g, '/');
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
        alert('Notificaciones Push activadas exitosamente.');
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
    <div class="flex h-screen overflow-hidden bg-gray-50 font-sans text-gray-800 antialiased">
        <!-- PWA Banner -->
        <PWAInstallBanner />

        <!-- Toasts -->
        <div v-if="$page.props.flash?.success" class="fixed top-20 sm:top-5 right-0 sm:right-5 z-[150] w-full sm:max-w-sm p-4 sm:p-0">
            <ToastNotification :message="$page.props.flash.success" type="success" />
        </div>
        <div v-if="$page.props.flash?.error" class="fixed top-20 sm:top-5 right-0 sm:right-5 z-[150] w-full sm:max-w-sm p-4 sm:p-0">
            <ToastNotification :message="$page.props.flash.error" type="error" />
        </div>

        <!-- Mobile Backdrop -->
        <div 
            v-if="isMobileSidebarOpen"
            @click="isMobileSidebarOpen = false"
            class="fixed inset-0 z-40 bg-gray-900/50 backdrop-blur-xs xl:hidden"
        ></div>

        <!-- TAILADMIN v2 OFFICIAL SIDEBAR -->
        <aside 
            class="fixed top-0 left-0 z-50 flex h-screen flex-col border-r border-gray-200 bg-white px-5 transition-all duration-300 xl:static select-none"
            :class="[
                isMobileSidebarOpen ? 'translate-x-0 w-72.5' : '-translate-x-full xl:translate-x-0',
                isSidebarOpen ? 'xl:w-72.5' : 'xl:w-20'
            ]"
        >
            <!-- Sidebar Header -->
            <div class="flex items-center justify-between py-6 border-b border-gray-100">
                <Link :href="route('dashboard')" class="flex items-center gap-3">
                    <ApplicationLogo class="h-9 w-auto" />
                    <span v-if="isSidebarOpen || isMobileSidebarOpen" class="font-extrabold text-gray-900 text-xl tracking-tight">
                        Agenda<span class="text-[#465FFF]">SipNet</span>
                    </span>
                </Link>
                
                <button 
                    @click="isMobileSidebarOpen = false"
                    class="xl:hidden p-1.5 text-gray-400 hover:text-gray-700 rounded-lg"
                >
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <div class="flex-1 overflow-y-auto py-6 space-y-6 no-scrollbar">
                <!-- Operaciones -->
                <div>
                    <h3 v-if="isSidebarOpen || isMobileSidebarOpen" class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">
                        Operaciones
                    </h3>
                    <ul class="flex flex-col gap-1">
                        <li v-for="item in navigation" :key="item.name">
                            <Link 
                                :href="item.href"
                                @click="isMobileSidebarOpen = false"
                                class="menu-item group"
                                :class="item.current ? 'menu-item-active' : 'menu-item-inactive'"
                                :title="!isSidebarOpen ? item.name : ''"
                            >
                                <svg 
                                    class="size-6 shrink-0" 
                                    :class="item.current ? 'menu-item-icon-active' : 'menu-item-icon-inactive'"
                                    width="24" 
                                    height="24" 
                                    viewBox="0 0 24 24" 
                                    :fill="item.isStroke ? 'none' : 'currentColor'"
                                    :stroke="item.isStroke ? 'currentColor' : 'none'"
                                    :stroke-width="item.isStroke ? '1.5' : '0'"
                                    stroke-linecap="round" 
                                    stroke-linejoin="round"
                                >
                                    <path :d="item.iconPath" fill-rule="evenodd" clip-rule="evenodd" />
                                </svg>
                                <span v-if="isSidebarOpen || isMobileSidebarOpen" class="text-sm font-medium">
                                    {{ item.name }}
                                </span>
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- Administración -->
                <div>
                    <h3 v-if="isSidebarOpen || isMobileSidebarOpen" class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">
                        Administración
                    </h3>
                    <ul class="flex flex-col gap-1">
                        <template v-for="item in adminNavigation" :key="item.name">
                            <li v-if="!item.roles || item.roles.includes(userRole)">
                                <Link 
                                    :href="item.href"
                                    @click="isMobileSidebarOpen = false"
                                    class="menu-item group"
                                    :class="item.current ? 'menu-item-active' : 'menu-item-inactive'"
                                    :title="!isSidebarOpen ? item.name : ''"
                                >
                                    <svg 
                                        class="size-6 shrink-0" 
                                        :class="item.current ? 'menu-item-icon-active' : 'menu-item-icon-inactive'"
                                        width="24" 
                                        height="24" 
                                        viewBox="0 0 24 24" 
                                        :fill="item.isStroke ? 'none' : 'currentColor'"
                                        :stroke="item.isStroke ? 'currentColor' : 'none'"
                                        :stroke-width="item.isStroke ? '1.5' : '0'"
                                        stroke-linecap="round" 
                                        stroke-linejoin="round"
                                    >
                                        <path :d="item.iconPath" fill-rule="evenodd" clip-rule="evenodd" />
                                    </svg>
                                    <span v-if="isSidebarOpen || isMobileSidebarOpen" class="text-sm font-medium">
                                        {{ item.name }}
                                    </span>
                                </Link>
                            </li>
                        </template>
                    </ul>
                </div>

                <!-- Catálogos -->
                <div>
                    <h3 v-if="isSidebarOpen || isMobileSidebarOpen" class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">
                        Catálogos
                    </h3>
                    <ul class="flex flex-col gap-1">
                        <li v-for="item in catalogNavigation" :key="item.name">
                            <Link 
                                :href="item.href"
                                @click="isMobileSidebarOpen = false"
                                class="menu-item group"
                                :class="item.current ? 'menu-item-active' : 'menu-item-inactive'"
                                :title="!isSidebarOpen ? item.name : ''"
                            >
                                <svg 
                                    class="size-6 shrink-0" 
                                    :class="item.current ? 'menu-item-icon-active' : 'menu-item-icon-inactive'"
                                    width="24" 
                                    height="24" 
                                    viewBox="0 0 24 24" 
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                    stroke-linecap="round" 
                                    stroke-linejoin="round"
                                >
                                    <path :d="item.iconPath" />
                                </svg>
                                <span v-if="isSidebarOpen || isMobileSidebarOpen" class="text-sm font-medium">
                                    {{ item.name }}
                                </span>
                            </Link>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Sidebar Footer / Collapse toggle -->
            <div class="py-4 border-t border-gray-100 hidden xl:flex justify-center">
                <button 
                    @click="toggleSidebar"
                    class="p-2 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors w-full flex items-center justify-center gap-2"
                    :title="isSidebarOpen ? 'Colapsar menú' : 'Expandir menú'"
                >
                    <svg class="size-5 transition-transform duration-200" :class="!isSidebarOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                    <span v-if="isSidebarOpen" class="text-xs font-medium text-gray-500">Colapsar menú</span>
                </button>
            </div>

            <!-- Mobile User Section & Logout -->
            <div class="xl:hidden py-4 border-t border-gray-100 space-y-3">
                <div class="flex items-center gap-3 px-2">
                    <div class="size-10 overflow-hidden rounded-lg border border-gray-200 bg-gray-100 flex items-center justify-center shrink-0">
                        <img 
                            v-if="$page.props.auth.user.foto_path" 
                            :src="'/storage/' + $page.props.auth.user.foto_path" 
                            class="size-10 object-cover" 
                            alt="Avatar"
                        />
                        <span v-else class="font-bold text-[#465FFF] text-sm uppercase">
                            {{ $page.props.auth.user.name.charAt(0) }}
                        </span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-800 truncate">{{ $page.props.auth.user.name }}</p>
                        <p class="text-xs text-gray-400 capitalize">{{ userRole || 'Operador' }}</p>
                    </div>
                </div>
                <div class="flex flex-col gap-1">
                    <Link 
                        :href="route('profile.edit')" 
                        @click="isMobileSidebarOpen = false"
                        class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 rounded-lg"
                    >
                        <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        Mi Perfil
                    </Link>
                    <Link 
                        :href="route('company.edit')" 
                        @click="isMobileSidebarOpen = false"
                        class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 rounded-lg"
                    >
                        <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        Configuración Empresa
                    </Link>
                    <Link 
                        :href="route('logout')" 
                        method="post" 
                        as="button" 
                        class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-[#F04438] hover:bg-red-50 rounded-lg w-full text-left"
                    >
                        <svg class="size-4 text-[#F04438]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        Cerrar Sesión
                    </Link>
                </div>
            </div>
        </aside>

        <!-- CONTENT AREA (HEADER + MAIN) -->
        <div class="relative flex flex-1 flex-col overflow-y-auto overflow-x-hidden">
            <!-- TAILADMIN v2 OFFICIAL HEADER -->
            <header class="sticky top-0 z-40 flex w-full border-b border-gray-200 bg-white/95 backdrop-blur-md">
                <div class="flex grow items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
                    <!-- Left: Toggle Sidebar, Mobile Logo & Search Input -->
                    <div class="flex items-center gap-3 sm:gap-4">
                        <!-- Desktop Sidebar Toggle Button -->
                        <button 
                            type="button"
                            @click="toggleSidebar"
                            class="hidden xl:inline-flex size-10 shrink-0 items-center justify-center rounded-[10px] border border-gray-300 bg-transparent text-gray-500 shadow-theme-xs transition-all hover:bg-gray-50 hover:text-gray-800"
                            title="Alternar menú lateral"
                        >
                            <svg class="size-auto" width="16" height="12" viewBox="0 0 16 12" fill="none">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M0.583 1C0.583 0.586 0.919 0.25 1.333 0.25H14.667C15.08 0.25 15.417 0.586 15.417 1C15.417 1.414 15.08 1.75 14.667 1.75L1.333 1.75C0.919 1.75 0.583 1.414 0.583 1ZM0.583 11C0.583 10.586 0.919 10.25 1.333 10.25L14.667 10.25C15.08 10.25 15.417 10.586 15.417 11C15.417 11.414 15.08 11.75 14.667 11.75L1.333 11.75C0.919 11.75 0.583 11.414 0.583 11ZM1.333 5.25C0.919 5.25 0.583 5.586 0.583 6C0.583 6.414 0.919 6.75 1.333 6.75L8 6.75C8.414 6.75 8.75 6.414 8.75 6C8.75 5.586 8.414 5.25 8 5.25L1.333 5.25Z" fill="currentColor"/>
                            </svg>
                        </button>

                        <!-- Mobile Toggle Button -->
                        <button 
                            type="button"
                            @click="isMobileSidebarOpen = true"
                            class="xl:hidden inline-flex size-10 shrink-0 items-center justify-center rounded-[10px] border border-gray-300 bg-transparent text-gray-500 shadow-theme-xs hover:bg-gray-50"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <!-- Mobile Brand Logo -->
                        <div class="flex items-center gap-2 xl:hidden">
                            <ApplicationLogo class="h-7 w-auto" />
                            <span class="font-bold text-gray-900 text-sm tracking-tight">
                                Agenda<span class="text-[#465FFF]">SipNet</span>
                            </span>
                        </div>

                        <!-- Search Input (Desktop) -->
                        <div class="hidden md:block w-72 lg:w-96">
                            <div class="relative flex h-11 w-full items-center rounded-[10px] border border-gray-200 bg-transparent shadow-theme-xs">
                                <div class="flex items-center ps-3.5 pointer-events-none text-gray-400">
                                    <svg class="size-5" viewBox="0 0 20 20" fill="none">
                                        <path d="M14.382 14.383l3.325 3.326m-1.249-8.334a7.082 7.082 0 01-7.083 7.081 7.082 7.082 0 110-14.163 7.082 7.082 0 017.083 7.082z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </div>
                                <input 
                                    type="text" 
                                    placeholder="Buscar en el sistema..." 
                                    class="h-full w-full bg-transparent ps-3 pe-4 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none border-none ring-0 focus:ring-0"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Right: Notifications & User Profile -->
                    <div class="flex items-center gap-3">
                        <!-- Push Notification Bell -->
                        <button 
                            @click="subscribeToPush" 
                            title="Notificaciones Push"
                            class="inline-flex size-10 items-center justify-center rounded-[10px] border border-gray-200 bg-white text-gray-500 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 transition-colors"
                        >
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </button>

                        <!-- TailAdmin v2 User Dropdown -->
                        <Dropdown align="right" width="60">
                            <template #trigger>
                                <button class="flex items-center gap-3 select-none text-left cursor-pointer">
                                    <div class="size-11 overflow-hidden rounded-lg border border-gray-200 bg-gray-100 flex items-center justify-center shrink-0 shadow-theme-xs">
                                        <img 
                                            v-if="$page.props.auth.user.foto_path" 
                                            :src="'/storage/' + $page.props.auth.user.foto_path" 
                                            class="size-11 object-cover" 
                                            alt="Avatar"
                                        />
                                        <span v-else class="font-bold text-[#465FFF] text-base uppercase">
                                            {{ $page.props.auth.user.name.charAt(0) }}
                                        </span>
                                    </div>
                                    <span class="hidden sm:block text-sm font-medium text-gray-700">
                                        {{ $page.props.auth.user.name }}
                                    </span>
                                    <svg class="size-4 text-gray-400" viewBox="0 0 20 20" fill="none">
                                        <path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                            </template>
                            <template #content>
                                <div class="px-4 py-3 border-b border-gray-100">
                                    <span class="block text-sm font-semibold text-gray-800 truncate">
                                        {{ $page.props.auth.user.name }}
                                    </span>
                                    <span class="block text-xs text-gray-500 capitalize mt-0.5">
                                        {{ userRole || 'Operador' }}
                                    </span>
                                </div>
                                <DropdownLink :href="route('profile.edit')" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#465FFF]">
                                    <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    Mi Perfil
                                </DropdownLink>
                                <DropdownLink :href="route('company.edit')" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#465FFF]">
                                    <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                    Configuración Empresa
                                </DropdownLink>
                                <div class="border-t border-gray-100 my-1"></div>
                                <DropdownLink :href="route('logout')" method="post" as="button" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-[#F04438] hover:bg-red-50 w-full text-left font-medium">
                                    <svg class="size-4 text-[#F04438]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    Cerrar Sesión
                                </DropdownLink>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </header>

            <!-- MAIN CONTENT WRAPPER -->
            <main class="w-full flex-1">
                <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6 2xl:p-8 pb-8">
                    <!-- Page Header Slot -->
                    <div v-if="$slots.header" class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <slot name="header" />
                    </div>

                    <!-- Page Body Slot -->
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>

<style>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
