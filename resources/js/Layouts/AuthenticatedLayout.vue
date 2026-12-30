<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import PWAInstallBanner from '@/Components/PWAInstallBanner.vue';
import ToastNotification from '@/Components/ToastNotification.vue';
import { useTheme } from '@/composables/useTheme';
import { Link, router, usePage } from '@inertiajs/vue3';

const { themeMode, isDark, themeLabel, cycleTheme } = useTheme();

const SIDEBAR_STORAGE_KEY = 'cinsdei_sidebar_open';
const isSidebarOpen = ref(true);
const isMobileSidebarOpen = ref(false);
const isMobileSearchOpen = ref(false);
const globalSearch = ref('');

const toggleSidebar = () => {
    isSidebarOpen.value = !isSidebarOpen.value;
    try {
        localStorage.setItem(SIDEBAR_STORAGE_KEY, isSidebarOpen.value ? '1' : '0');
    } catch {
        // Ignorar si el almacenamiento está bloqueado
    }
};

const openMobileSidebar = () => {
    isMobileSidebarOpen.value = true;
};

const closeMobileSidebar = () => {
    isMobileSidebarOpen.value = false;
};

const submitGlobalSearch = () => {
    const q = globalSearch.value.trim();
    if (!q) return;
    isMobileSearchOpen.value = false;
    router.get(route('clients.index'), { search: q });
};

const handleKeydown = (e) => {
    if (e.key === 'Escape' && isMobileSidebarOpen.value) {
        isMobileSidebarOpen.value = false;
    }
};

const handleResize = () => {
    if (window.innerWidth >= 1024 && isMobileSidebarOpen.value) {
        isMobileSidebarOpen.value = false;
    }
};

let removeNavigateListener = null;

// Timbre corporativo CINSDEI (Web Audio API, sin archivos externos) al recibir Push con la app abierta
const playCinsdeiNotificationChime = () => {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const now = ctx.currentTime;
        const notes = [
            { freq: 880, start: 0.0, dur: 0.14 },    // A5
            { freq: 1108.73, start: 0.12, dur: 0.14 }, // C#6
            { freq: 1318.51, start: 0.24, dur: 0.24 }, // E6
        ];
        for (const n of notes) {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(n.freq, now + n.start);
            gain.gain.setValueAtTime(0.0001, now + n.start);
            gain.gain.exponentialRampToValueAtTime(0.18, now + n.start + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + n.start + n.dur);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + n.start);
            osc.stop(now + n.start + n.dur + 0.02);
        }
        setTimeout(() => ctx.close().catch(() => {}), 800);
    } catch {
        // Ignorar si el navegador bloquea autoplay sin interacción previa
    }
};

const handleSwMessage = (event) => {
    if (event?.data?.type === 'CINSDEI_PUSH_RECEIVED') {
        playCinsdeiNotificationChime();
    }
};

onMounted(() => {
    try {
        const saved = localStorage.getItem(SIDEBAR_STORAGE_KEY);
        if (saved === '0') isSidebarOpen.value = false;
    } catch {
        // Ignorar
    }
    window.addEventListener('keydown', handleKeydown);
    window.addEventListener('resize', handleResize);
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', handleSwMessage);
    }
    removeNavigateListener = router.on('navigate', () => {
        isMobileSidebarOpen.value = false;
    });
    checkDevicePushStatus();
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
    window.removeEventListener('resize', handleResize);
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.removeEventListener('message', handleSwMessage);
    }
    if (removeNavigateListener) removeNavigateListener();
});

const page = usePage();
const userRole = computed(() => page.props.auth?.user?.rol || '');
const userPermissions = computed(() => page.props.auth?.permissions || []);
const can = (permission) => userPermissions.value.includes(permission);
const facturacionUrl = computed(() => page.props.facturacion_url || 'https://facturacion.cinsdei.com');

// Íconos SVG oficiales de TailAdmin v2 (reactivos al cambiar de ruta y filtrados por permiso)
const navigation = computed(() => {
    void page.url;
    return [
        { 
            name: 'Dashboard', 
            href: route('dashboard'), 
            current: route().current('dashboard'),
            permission: 'dashboard.view',
            iconPath: 'M5.5 3.25C4.25736 3.25 3.25 4.25736 3.25 5.5V8.99998C3.25 10.2426 4.25736 11.25 5.5 11.25H9C10.2426 11.25 11.25 10.2426 11.25 8.99998V5.5C11.25 4.25736 10.2426 3.25 9 3.25H5.5ZM4.75 5.5C4.75 5.08579 5.08579 4.75 5.5 4.75H9C9.41421 4.75 9.75 5.08579 9.75 5.5V8.99998C9.75 9.41419 9.41421 9.74998 9 9.74998H5.5C5.08579 9.74998 4.75 9.41419 4.75 8.99998V5.5ZM5.5 12.75C4.25736 12.75 3.25 13.7574 3.25 15V18.5C3.25 19.7426 4.25736 20.75 5.5 20.75H9C10.2426 20.75 11.25 19.7427 11.25 18.5V15C11.25 13.7574 10.2426 12.75 9 12.75H5.5ZM4.75 15C4.75 14.5858 5.08579 14.25 5.5 14.25H9C9.41421 14.25 9.75 14.5858 9.75 15V18.5C9.75 18.9142 9.41421 19.25 9 19.25H5.5C5.08579 19.25 4.75 18.9142 4.75 18.5V15ZM12.75 5.5C12.75 4.25736 13.7574 3.25 15 3.25H18.5C19.7426 3.25 20.75 4.25736 20.75 5.5V8.99998C20.75 10.2426 19.7426 11.25 18.5 11.25H15C13.7574 11.25 12.75 10.2426 12.75 8.99998V5.5ZM15 4.75C14.5858 4.75 14.25 5.08579 14.25 5.5V8.99998C14.25 9.41419 14.5858 9.74998 15 9.74998H18.5C18.9142 9.74998 19.25 9.41419 19.25 8.99998V5.5C19.25 5.08579 18.9142 4.75 18.5 4.75H15ZM15 12.75C13.7574 12.75 12.75 13.7574 12.75 15V18.5C12.75 19.7426 13.7574 20.75 15 20.75H18.5C19.7426 20.75 20.75 19.7427 20.75 18.5V15C20.75 13.7574 19.7426 12.75 18.5 12.75H15ZM14.25 15C14.25 14.5858 14.25 14.25 15 14.25H18.5C18.9142 14.25 19.25 14.5858 19.25 15V18.5C19.25 18.9142 18.9142 19.25 18.5 19.25H15C14.5858 19.25 14.25 18.9142 14.25 18.5V15Z'
        },
        { 
            name: 'Agenda', 
            href: route('agenda.index'), 
            current: route().current('agenda.*'),
            permission: 'agenda.view',
            iconPath: 'M8 2C8.41421 2 8.75 2.33579 8.75 2.75V3.75H15.25V2.75C15.25 2.33579 15.5858 2 16 2C16.4142 2 16.75 2.33579 16.75 2.75V3.75H18.5C19.7426 3.75 20.75 4.75736 20.75 6V9V19C20.75 20.2426 19.7426 21.25 18.5 21.25H5.5C4.25736 21.25 3.25 20.2426 3.25 19V9V6C3.25 4.75736 4.25736 3.75 5.5 3.75H7.25V2.75C7.25 2.33579 7.58579 2 8 2ZM8 5.25H5.5C5.08579 5.25 4.75 5.58579 4.75 6V8.25H19.25V6C19.25 5.58579 18.9142 5.25 18.5 5.25H16H8ZM19.25 9.75H4.75V19C4.75 19.4142 5.08579 19.75 5.5 19.75H18.5C18.9142 19.75 19.25 19.4142 19.25 19V9.75Z'
        },
        { 
            name: 'Afiliados', 
            href: route('clients.index'), 
            current: route().current('clients.*'),
            permission: 'clients.view',
            iconPath: 'M14.109 5.104a2.947 2.947 0 11.001 5.39m1.687 2.727c3.802.224 5.024 2.788 5.416 4.47.186.797-.47 1.458-1.289 1.458H17.59m-5.839-11.35a2.947 2.947 0 11-5.894 0 2.947 2.947 0 015.894 0zM8.75 13.205c4.234 0 5.554 2.726 5.964 4.486.186.797-.47 1.458-1.29 1.458H4.076c-.818 0-1.475-.662-1.29-1.458.411-1.76 1.73-4.486 5.964-4.486z',
            isStroke: true
        },
        { 
            name: 'Reloj Checador', 
            href: route('asistencias.index'), 
            current: route().current('asistencias.*'),
            permission: 'checador.view',
            iconPath: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
            isStroke: true
        },
        {
            name: 'Intranet',
            href: route('intranet.index'),
            current: route().current('intranet.*'),
            permission: 'intranet.view',
            iconPath: 'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21',
            isStroke: true
        },
    ].filter((item) => can(item.permission));
});

const concentradosNavigation = computed(() => {
    void page.url;
    return [
        {
            name: 'Saldos',
            href: route('concentrados.saldos'),
            current: route().current('concentrados.saldos'),
            permission: 'concentrados.saldos',
            iconPath: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            isStroke: true
        },
        {
            name: 'Matriz de Bancos',
            href: route('concentrados.bancos'),
            current: route().current('concentrados.bancos'),
            permission: 'concentrados.bancos',
            iconPath: 'M3 21h18M3 10h18M5 6l7-3 7 3M4 10v11M20 10v11M8 14v3M12 14v3M16 14v3',
            isStroke: true
        },
        {
            name: 'Cortes y Pagos',
            href: route('concentrados.cortes-pagos'),
            current: route().current('concentrados.cortes-pagos'),
            permission: 'concentrados.cortes_pagos',
            iconPath: 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
            isStroke: true
        },
        {
            name: 'Terminales MP',
            href: route('concentrados.terminales'),
            current: route().current('concentrados.terminales'),
            permission: 'concentrados.terminales',
            iconPath: 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z',
            isStroke: true
        },
        {
            name: 'Observaciones Financieras',
            href: route('concentrados.observaciones-financieras'),
            current: route().current('concentrados.observaciones-financieras'),
            permission: 'concentrados.observaciones',
            iconPath: 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            isStroke: true
        },
        {
            name: 'Créditos Automotrices',
            href: route('concentrados.creditos-automotrices'),
            current: route().current('concentrados.creditos-automotrices'),
            permission: 'concentrados.creditos_automotrices',
            iconPath: 'M5 13l1.5-4.5A2 2 0 018.4 7h7.2a2 2 0 011.9 1.5L19 13m-14 0h14m-14 0v5a1 1 0 001 1h1a1 1 0 001-1v-1h8v1a1 1 0 001 1h1a1 1 0 001-1v-5M7.5 16h.01M16.5 16h.01',
            isStroke: true
        },
    ].filter((item) => can(item.permission));
});

const adminNavigation = computed(() => {
    void page.url;
    return [
        { 
            name: 'Usuarios y Permisos', 
            href: route('users.index'), 
            current: route().current('users.*'), 
            permission: 'users.manage',
            iconPath: 'M12 3.5C7.30558 3.5 3.5 7.30558 3.5 12C3.5 14.1526 4.3002 16.1184 5.61936 17.616C6.17279 15.3096 8.24852 13.5955 10.7246 13.5955H13.2746C15.7509 13.5955 17.8268 15.31 18.38 17.6167C19.6996 16.119 20.5 14.153 20.5 12C20.5 7.30558 16.6944 3.5 12 3.5ZM17.0246 18.8566V18.8455C17.0246 16.7744 15.3457 15.0955 13.2746 15.0955H10.7246C8.65354 15.0955 6.97461 16.7744 6.97461 18.8455V18.856C8.38223 19.8895 10.1198 20.5 12 20.5C13.8798 20.5 15.6171 19.8898 17.0246 18.8566ZM2 12C2 6.47715 6.47715 2 12 2C17.5228 2 22 6.47715 22 12C22 17.5228 17.5228 22 12 22C6.47715 22 2 17.5228 2 12ZM11.9991 7.25C10.8847 7.25 9.98126 8.15342 9.98126 9.26784C9.98126 10.3823 10.8847 11.2857 11.9991 11.2857C13.1135 11.2857 14.0169 10.3823 14.0169 9.26784C14.0169 8.15342 13.1135 7.25 11.9991 7.25ZM8.48126 9.26784C8.48126 7.32499 10.0563 5.75 11.9991 5.75C13.9419 5.75 15.5169 7.32499 15.5169 9.26784C15.5169 11.2107 13.9419 12.7857 11.9991 12.7857C10.0563 12.7857 8.48126 11.2107 8.48126 9.26784Z'
        },
        {
            name: 'Bitácora de Actividad',
            href: route('audit.index'),
            current: route().current('audit.*'),
            permission: 'audit.view',
            iconPath: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
            isStroke: true
        },
        {
            name: 'Empresa',
            href: route('company.edit'),
            current: route().current('company.*'),
            permission: 'company.manage',
            iconPath: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
            isStroke: true
        },
    ].filter((item) => can(item.permission));
});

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

const pushBusy = ref(false);
const pushFeedback = ref('');
const pushSubscribedLocal = ref(false);
const showPushUpdateModal = ref(false);
const isIOSDevice = ref(false);
const isStandalonePwa = ref(false);
const PUSH_PROMPT_SESSION_KEY = 'cinsdei_push_prompt_dismissed';

const pushEnabledCount = computed(() => Number(page.props.auth?.push_subscriptions_count || 0));
const paymentAlertsAllowed = computed(() => Boolean(page.props.auth?.user?.notify_payment_reminders));
const isPushActive = computed(() => pushSubscribedLocal.value || pushEnabledCount.value > 0);
const needsIosHomeScreen = computed(() => isIOSDevice.value && !isStandalonePwa.value);

const ensureServiceWorkerReady = async () => {
    const existingRegs = await navigator.serviceWorker.getRegistrations();
    for (const reg of existingRegs) {
        const scriptUrl = reg.active?.scriptURL || reg.installing?.scriptURL || reg.waiting?.scriptURL || '';
        if (scriptUrl.includes('/build/sw.js')) {
            await reg.unregister();
        }
    }

    const registration = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
    registration.update().catch(() => {});

    if (registration.active) {
        return registration;
    }

    const worker = registration.installing || registration.waiting;
    if (worker) {
        await new Promise((resolve, reject) => {
            const timer = setTimeout(() => reject(new Error('Tiempo de espera agotado al activar el Service Worker.')), 10000);
            const onStateChange = () => {
                if (worker.state === 'activated' || registration.active) {
                    clearTimeout(timer);
                    worker.removeEventListener('statechange', onStateChange);
                    resolve();
                } else if (worker.state === 'redundant') {
                    clearTimeout(timer);
                    worker.removeEventListener('statechange', onStateChange);
                    reject(new Error('El Service Worker no se pudo instalar. Recarga la página e intenta de nuevo.'));
                }
            };
            worker.addEventListener('statechange', onStateChange);
            if (worker.state === 'installed') {
                worker.postMessage({ type: 'SKIP_WAITING' });
            }
        });
    }

    if (registration.active) {
        return registration;
    }

    return await Promise.race([
        navigator.serviceWorker.ready,
        new Promise((_, reject) => setTimeout(() => reject(new Error('El Service Worker tardó demasiado en responder. Recarga con Ctrl+Shift+R.')), 10000)),
    ]);
};

const checkDevicePushStatus = async () => {
    isIOSDevice.value =
        (/iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    isStandalonePwa.value =
        window.navigator.standalone === true ||
        window.matchMedia('(display-mode: standalone)').matches;

    let hasLocalSubscription = false;

    if ('serviceWorker' in navigator && 'PushManager' in window) {
        try {
            const reg = await navigator.serviceWorker.getRegistration('/');
            const sub = reg ? await reg.pushManager.getSubscription() : null;
            if (sub) {
                hasLocalSubscription = true;
                pushSubscribedLocal.value = true;
                if (pushEnabledCount.value === 0) {
                    axios.post(route('push.subscribe'), sub.toJSON()).catch(() => {});
                }
            }
        } catch {
            // Ignorar si el navegador restringe consulta inicial
        }
    }

    if (paymentAlertsAllowed.value && !hasLocalSubscription) {
        let dismissed = false;
        try {
            dismissed = sessionStorage.getItem(PUSH_PROMPT_SESSION_KEY) === '1';
        } catch {
            dismissed = false;
        }
        if (!dismissed) {
            showPushUpdateModal.value = true;
        }
    }
};

const dismissPushUpdateModal = () => {
    showPushUpdateModal.value = false;
    try {
        sessionStorage.setItem(PUSH_PROMPT_SESSION_KEY, '1');
    } catch {
        // Ignorar
    }
};

const subscribeToPush = async () => {
    pushFeedback.value = '';

    if (needsIosHomeScreen.value) {
        pushFeedback.value = 'En iPhone debes abrir CINSDEI desde el icono de tu Pantalla de inicio (Compartir -> Añadir a pantalla de inicio).';
        return;
    }

    if (!('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
        pushFeedback.value = 'Este navegador no soporta notificaciones de CINSDEI App (en iPhone usa iOS 16.4+ desde el icono en pantalla de inicio).';
        return;
    }

    const vapidPublicKey = page.props.vapid_public_key || import.meta.env.VITE_VAPID_PUBLIC_KEY;
    if (!vapidPublicKey) {
        pushFeedback.value = 'Falta configurar VAPID_PUBLIC_KEY en el servidor.';
        return;
    }

    pushBusy.value = true;
    try {
        // En iOS Safari PWA, requestPermission debe ser el primer await directo del toque del usuario
        const permission = Notification.permission === 'granted'
            ? 'granted'
            : await Notification.requestPermission();

        if (permission !== 'granted') {
            pushFeedback.value = 'Permiso bloqueado. Habilita notificaciones para CINSDEI en los ajustes del navegador o de iPhone.';
            return;
        }

        const registration = await ensureServiceWorkerReady();
        const appServerKey = urlBase64ToUint8Array(vapidPublicKey);

        let subscription = await registration.pushManager.getSubscription();
        if (!subscription) {
            try {
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: appServerKey,
                });
            } catch (subErr) {
                // Si existía una clave VAPID anterior, limpiar suscripción vieja y reintentar una vez
                const stale = await registration.pushManager.getSubscription();
                if (stale) {
                    await stale.unsubscribe();
                    subscription = await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: appServerKey,
                    });
                } else {
                    throw subErr;
                }
            }
        }

        await axios.post(route('push.subscribe'), subscription.toJSON());
        pushSubscribedLocal.value = true;
        pushFeedback.value = 'Dispositivo vinculado correctamente a CINSDEI App.';
        showPushUpdateModal.value = false;
    } catch (e) {
        console.error('Error suscribiendo a push:', e);
        pushFeedback.value = e?.response?.data?.message || e?.message || 'No se pudo activar las notificaciones en este dispositivo.';
    } finally {
        pushBusy.value = false;
    }
};

const sendTestPush = async () => {
    pushFeedback.value = '';
    pushBusy.value = true;
    try {
        const { data } = await axios.post(route('push.test'));
        pushFeedback.value = data?.message || 'Notificación de prueba enviada.';
    } catch (e) {
        pushFeedback.value = e?.response?.data?.message || 'Error al enviar notificación de prueba.';
    } finally {
        pushBusy.value = false;
    }
};
</script>

<template>
    <div class="flex h-[100dvh] w-full overflow-hidden bg-gray-50 font-sans text-gray-800 antialiased">
        <!-- PWA Banner -->
        <PWAInstallBanner />

        <!-- Aviso de actualización y activación de notificaciones Push (solo usuarios con alertas habilitadas) -->
        <div
            v-if="showPushUpdateModal"
            class="fixed inset-0 z-[140] flex items-end sm:items-center justify-center bg-gray-900/45 backdrop-blur-[2px] p-4"
        >
            <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-lg overflow-hidden">
                <div class="border-t-4 border-t-[#465FFF] p-6 space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="size-10 rounded-xl bg-[#ECF3FF] text-[#465FFF] flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="inline-flex items-center rounded-full bg-[#ECF3FF] px-2 py-0.5 text-[11px] font-semibold text-[#465FFF]">
                                Actualización disponible
                            </span>
                            <h3 class="mt-1 text-base font-semibold text-gray-900">
                                Activar alertas de fechas límite de pago
                            </h3>
                            <p v-if="!needsIosHomeScreen" class="mt-1 text-xs leading-5 text-gray-600">
                                Actualizamos CINSDEI para enviarte recordatorios automáticos 7 días antes, 3 días antes y el mismo día del pago. Toca el botón para finalizar la actualización y habilitar las notificaciones en este dispositivo.
                            </p>
                            <p v-else class="mt-1 text-xs leading-5 text-gray-600">
                                Tienes alertas de pago activadas. En iPhone, Apple solo permite notificaciones desde la app instalada: abre CINSDEI desde el icono de tu <span class="font-semibold text-gray-900">Pantalla de inicio</span> (o usa Compartir → Añadir a pantalla de inicio) y toca actualizar.
                            </p>
                        </div>
                    </div>

                    <p
                        v-if="pushFeedback"
                        class="rounded-lg bg-[#ECF3FF] border border-[#465FFF]/20 p-2 text-xs leading-4 font-medium text-[#465FFF]"
                    >
                        {{ pushFeedback }}
                    </p>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="dismissPushUpdateModal"
                            class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors"
                        >
                            Más tarde
                        </button>
                        <button
                            v-if="!needsIosHomeScreen"
                            type="button"
                            :disabled="pushBusy"
                            @click="subscribeToPush"
                            class="inline-flex h-10 items-center justify-center rounded-lg bg-[#465FFF] px-4 text-xs font-semibold text-white hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-50 transition-all"
                        >
                            {{ pushBusy ? 'Actualizando...' : 'Actualizar y activar notificaciones' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Toasts -->
        <div v-if="$page.props.flash?.success" class="fixed top-20 sm:top-5 right-0 sm:right-5 z-[150] w-full sm:max-w-sm p-4 sm:p-0 pt-safe">
            <ToastNotification :message="$page.props.flash.success" type="success" />
        </div>
        <div v-if="$page.props.flash?.error" class="fixed top-20 sm:top-5 right-0 sm:right-5 z-[150] w-full sm:max-w-sm p-4 sm:p-0 pt-safe">
            <ToastNotification :message="$page.props.flash.error" type="error" />
        </div>

        <!-- Mobile Backdrop (por encima del header sticky y tablas) -->
        <div 
            v-if="isMobileSidebarOpen"
            @click="closeMobileSidebar"
            class="fixed inset-0 z-[60] bg-gray-900/55 backdrop-blur-sm lg:hidden"
            aria-hidden="true"
        ></div>

        <!-- TAILADMIN v2 SIDEBAR (Desktop lg+ colapsable + Drawer móvil/tablet safe-area iOS) -->
        <aside 
            class="fixed inset-y-0 left-0 z-[70] flex h-[100dvh] flex-col border-r border-gray-200 bg-white transition-all duration-200 lg:static lg:z-auto select-none pt-safe pb-safe shrink-0"
            :class="[
                isMobileSidebarOpen ? 'translate-x-0 w-72 max-w-[85vw] shadow-2xl' : '-translate-x-full w-72 lg:translate-x-0 lg:shadow-none',
                isSidebarOpen ? 'lg:w-64 xl:w-72 px-4' : 'lg:w-20 px-4'
            ]"
        >
            <!-- Sidebar Header -->
            <div class="flex items-center justify-between py-4 lg:py-6 border-b border-gray-100 shrink-0">
                <Link :href="route('dashboard')" @click="closeMobileSidebar" class="flex items-center gap-2 min-w-0">
                    <ApplicationLogo class="h-8 lg:h-10 w-auto shrink-0" />
                    <span v-if="isSidebarOpen || isMobileSidebarOpen" class="font-extrabold text-gray-900 text-xl tracking-tight truncate">
                        CINS<span class="text-[#465FFF]">DEI</span>
                    </span>
                </Link>
                
                <button 
                    type="button"
                    @click="closeMobileSidebar"
                    aria-label="Cerrar menú"
                    class="lg:hidden inline-flex h-10 w-11 items-center justify-center text-gray-500 hover:text-gray-800 hover:bg-gray-100 rounded-xl shrink-0"
                >
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <div class="flex-1 overflow-y-auto overscroll-contain py-6 space-y-6 no-scrollbar">
                <!-- Operaciones -->
                <div v-if="navigation.length > 0 || can('facturacion.access')">
                    <h3 v-if="isSidebarOpen || isMobileSidebarOpen" class="mb-2 px-4 text-xs leading-4 font-bold uppercase tracking-wider text-gray-500">
                        Operaciones
                    </h3>
                    <ul class="flex flex-col gap-1">
                        <li v-for="item in navigation" :key="item.name">
                            <Link 
                                :href="item.href"
                                @click="closeMobileSidebar"
                                class="menu-item group"
                                :class="[
                                    item.current ? 'menu-item-active' : 'menu-item-inactive',
                                    !isSidebarOpen && !isMobileSidebarOpen ? 'justify-center px-2' : ''
                                ]"
                                :title="!isSidebarOpen ? item.name : ''"
                            >
                                <svg 
                                    class="size-5 shrink-0" 
                                    :class="item.current ? 'menu-item-icon-active' : 'menu-item-icon-inactive'"
                                    width="20" 
                                    height="20" 
                                    viewBox="0 0 24 24" 
                                    :fill="item.isStroke ? 'none' : 'currentColor'"
                                    :stroke="item.isStroke ? 'currentColor' : 'none'"
                                    :stroke-width="item.isStroke ? '1.6' : '0'"
                                    stroke-linecap="round" 
                                    stroke-linejoin="round"
                                >
                                    <path :d="item.iconPath" fill-rule="evenodd" clip-rule="evenodd" />
                                </svg>
                                <span v-if="isSidebarOpen || isMobileSidebarOpen" class="text-sm font-medium truncate">
                                    {{ item.name }}
                                </span>
                            </Link>
                        </li>
                        <li v-if="can('facturacion.access')">
                            <a
                                :href="facturacionUrl"
                                @click="closeMobileSidebar"
                                class="menu-item group menu-item-inactive"
                                :class="!isSidebarOpen && !isMobileSidebarOpen ? 'justify-center px-2' : ''"
                                :title="!isSidebarOpen ? 'Facturación CINSDEI' : ''"
                            >
                                <svg
                                    class="size-5 shrink-0 menu-item-icon-inactive"
                                    width="20"
                                    height="20"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span v-if="isSidebarOpen || isMobileSidebarOpen" class="text-sm font-medium truncate flex-1">
                                    Facturación CINSDEI
                                </span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Concentrados -->
                <div v-if="concentradosNavigation.length > 0">
                    <h3 v-if="isSidebarOpen || isMobileSidebarOpen" class="mb-2 px-4 text-xs leading-4 font-bold uppercase tracking-wider text-gray-500">
                        Concentrados
                    </h3>
                    <ul class="flex flex-col gap-1">
                        <li v-for="item in concentradosNavigation" :key="item.name">
                            <Link 
                                :href="item.href"
                                @click="closeMobileSidebar"
                                class="menu-item group"
                                :class="[
                                    item.current ? 'menu-item-active' : 'menu-item-inactive',
                                    !isSidebarOpen && !isMobileSidebarOpen ? 'justify-center px-2' : ''
                                ]"
                                :title="!isSidebarOpen ? item.name : ''"
                            >
                                <svg 
                                    class="size-5 shrink-0" 
                                    :class="item.current ? 'menu-item-icon-active' : 'menu-item-icon-inactive'"
                                    width="20" 
                                    height="20" 
                                    viewBox="0 0 24 24" 
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round" 
                                    stroke-linejoin="round"
                                >
                                    <path :d="item.iconPath" />
                                </svg>
                                <span v-if="isSidebarOpen || isMobileSidebarOpen" class="text-sm font-medium truncate">
                                    {{ item.name }}
                                </span>
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- Administración -->
                <div v-if="adminNavigation.length > 0">
                    <h3 v-if="isSidebarOpen || isMobileSidebarOpen" class="mb-2 px-4 text-xs leading-4 font-bold uppercase tracking-wider text-gray-500">
                        Administración
                    </h3>
                    <ul class="flex flex-col gap-1">
                        <li v-for="item in adminNavigation" :key="item.name">
                            <Link 
                                :href="item.href"
                                @click="closeMobileSidebar"
                                class="menu-item group"
                                :class="[
                                    item.current ? 'menu-item-active' : 'menu-item-inactive',
                                    !isSidebarOpen && !isMobileSidebarOpen ? 'justify-center px-2' : ''
                                ]"
                                :title="!isSidebarOpen ? item.name : ''"
                            >
                                <svg 
                                    class="size-5 shrink-0" 
                                    :class="item.current ? 'menu-item-icon-active' : 'menu-item-icon-inactive'"
                                    width="20" 
                                    height="20" 
                                    viewBox="0 0 24 24" 
                                    :fill="item.isStroke ? 'none' : 'currentColor'"
                                    :stroke="item.isStroke ? 'currentColor' : 'none'"
                                    :stroke-width="item.isStroke ? '1.6' : '0'"
                                    stroke-linecap="round" 
                                    stroke-linejoin="round"
                                >
                                    <path :d="item.iconPath" fill-rule="evenodd" clip-rule="evenodd" />
                                </svg>
                                <span v-if="isSidebarOpen || isMobileSidebarOpen" class="text-sm font-medium truncate">
                                    {{ item.name }}
                                </span>
                            </Link>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Sidebar Footer / Collapse toggle (Desktop lg+) -->
            <div class="py-4 border-t border-gray-100 hidden lg:flex justify-center shrink-0">
                <button 
                    type="button"
                    @click="toggleSidebar"
                    class="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors w-full flex items-center justify-center gap-2"
                    :title="isSidebarOpen ? 'Colapsar menú' : 'Expandir menú'"
                >
                    <svg class="size-5 transition-transform duration-200" :class="!isSidebarOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                    <span v-if="isSidebarOpen" class="text-xs font-medium text-gray-500">Colapsar menú</span>
                </button>
            </div>

            <!-- Mobile User Section & Logout -->
            <div class="lg:hidden py-4 border-t border-gray-100 space-y-2 shrink-0">
                <div class="flex items-center gap-4 px-2">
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
                        <p class="text-xs text-gray-500 capitalize">{{ userRole || 'Operador' }}</p>
                    </div>
                </div>
                <div class="flex flex-col gap-1">
                    <Link 
                        :href="route('profile.edit')" 
                        @click="closeMobileSidebar"
                        class="flex items-center gap-2 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 rounded-lg"
                    >
                        <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        Mi Perfil
                    </Link>
                    <Link 
                        v-if="can('company.manage')"
                        :href="route('company.edit')" 
                        @click="closeMobileSidebar"
                        class="flex items-center gap-2 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 rounded-lg"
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
                        class="flex items-center gap-2 px-4 py-2 text-xs font-medium text-[#F04438] hover:bg-red-50 rounded-lg w-full text-left"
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
        <div class="relative flex min-w-0 flex-1 flex-col overflow-hidden">
            <!-- TAILADMIN v2 HEADER (fijo arriba del contenedor de scroll + safe-area iOS PWA) -->
            <header class="z-30 flex w-full shrink-0 flex-col border-b border-gray-200/70 bg-white/85 backdrop-blur-md pt-safe pl-safe pr-safe">
                <div class="mx-auto flex w-full max-w-[1600px] 3xl:max-w-[2080px] 4xl:max-w-[2400px] items-center justify-between gap-2 px-3 py-2 sm:px-6 lg:px-8 3xl:px-10">
                    <!-- Left: Toggle Sidebar, Mobile Logo & Search Input -->
                    <div class="flex items-center gap-2 sm:gap-4 min-w-0">
                        <!-- Desktop Sidebar Toggle Button -->
                        <button 
                            type="button"
                            @click="toggleSidebar"
                            aria-label="Alternar menú lateral"
                            class="hidden lg:inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] border border-gray-300 bg-white text-gray-500 shadow-theme-xs transition-all hover:bg-gray-50 hover:text-gray-800"
                            title="Alternar menú lateral"
                        >
                            <svg width="16" height="12" viewBox="0 0 16 12" fill="none">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M0.583 1C0.583 0.586 0.919 0.25 1.333 0.25H14.667C15.08 0.25 15.417 0.586 15.417 1C15.417 1.414 15.08 1.75 14.667 1.75L1.333 1.75C0.919 1.75 0.583 1.414 0.583 1ZM0.583 11C0.583 10.586 0.919 10.25 1.333 10.25L14.667 10.25C15.08 10.25 15.417 10.586 15.417 11C15.417 11.414 15.08 11.75 14.667 11.75L1.333 11.75C0.919 11.75 0.583 11.414 0.583 11ZM1.333 5.25C0.919 5.25 0.583 5.586 0.583 6C0.583 6.414 0.919 6.75 1.333 6.75L8 6.75C8.414 6.75 8.75 6.414 8.75 6C8.75 5.586 8.414 5.25 8 5.25L1.333 5.25Z" fill="currentColor"/>
                            </svg>
                        </button>

                        <!-- Mobile/Tablet Hamburger Button (44x44 mínimo táctil para iOS PWA) -->
                        <button 
                            type="button"
                            @click="openMobileSidebar"
                            aria-label="Abrir menú de navegación"
                            :aria-expanded="isMobileSidebarOpen"
                            class="lg:hidden inline-flex h-10 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-xl border border-gray-300 bg-white text-gray-700 shadow-theme-xs active:bg-gray-100 hover:bg-gray-50 cursor-pointer"
                        >
                            <svg class="h-6 w-6 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <!-- Mobile Brand Logo -->
                        <Link :href="route('dashboard')" class="flex items-center gap-2 lg:hidden min-w-0">
                            <ApplicationLogo class="h-8 w-auto shrink-0" />
                            <span class="font-bold text-gray-900 text-sm tracking-tight truncate">
                                CINS<span class="text-[#465FFF]">DEI</span>
                            </span>
                        </Link>

                        <!-- Global Affiliate Search Input (Desktop md+) -->
                        <form v-if="can('clients.view')" @submit.prevent="submitGlobalSearch" class="hidden md:block w-64 lg:w-80 xl:w-96 3xl:w-[460px]">
                            <div class="relative flex h-10 w-full items-center rounded-[10px] border border-gray-200 bg-gray-50/60 focus-within:bg-white focus-within:border-[#465FFF] shadow-theme-xs transition-colors">
                                <div class="flex items-center ps-4 pointer-events-none text-gray-500">
                                    <svg class="size-4" viewBox="0 0 20 20" fill="none">
                                        <path d="M14.382 14.383l3.325 3.326m-1.249-8.334a7.082 7.082 0 01-7.083 7.081 7.082 7.082 0 110-14.163 7.082 7.082 0 017.083 7.082z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </div>
                                <input 
                                    v-model="globalSearch"
                                    type="text" 
                                    placeholder="Buscar afiliado por clave, nombre o RFC..." 
                                    class="h-full w-full bg-transparent ps-2 pe-4 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none border-none ring-0 focus:ring-0"
                                />
                            </div>
                        </form>
                    </div>

                    <!-- Right: Mobile Search, Notifications & User Profile -->
                    <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                        <!-- Mobile Search Toggle (< md) -->
                        <button
                            v-if="can('clients.view')"
                            type="button"
                            @click="isMobileSearchOpen = !isMobileSearchOpen"
                            aria-label="Buscar afiliado"
                            title="Buscar afiliado"
                            class="md:hidden inline-flex h-10 w-10 items-center justify-center rounded-[10px] border border-gray-200 bg-white text-gray-500 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 transition-colors"
                            :class="isMobileSearchOpen ? 'border-[#465FFF] text-[#465FFF] bg-[#ECF3FF]/50' : ''"
                        >
                            <svg class="size-5" viewBox="0 0 20 20" fill="none">
                                <path d="M14.382 14.383l3.325 3.326m-1.249-8.334a7.082 7.082 0 01-7.083 7.081 7.082 7.082 0 110-14.163 7.082 7.082 0 017.083 7.082z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>

                        <!-- Theme Switcher (Sistema / Claro / Oscuro) -->
                        <button
                            type="button"
                            @click="cycleTheme"
                            :title="themeLabel"
                            :aria-label="themeLabel"
                            class="relative inline-flex h-10 w-10 items-center justify-center rounded-[10px] border border-gray-200 bg-white text-gray-500 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 transition-colors"
                        >
                            <!-- Icono Sistema (Monitor) -->
                            <svg v-if="themeMode === 'system'" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <!-- Icono Oscuro (Luna) -->
                            <svg v-else-if="isDark" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                            </svg>
                            <!-- Icono Claro (Sol) -->
                            <svg v-else class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span
                                v-if="themeMode === 'system'"
                                class="absolute bottom-1 right-1 size-1.5 rounded-full bg-[#465FFF]"
                            ></span>
                        </button>
                        <!-- Push Notification Bell Dropdown -->
                        <Dropdown align="right" width="72">
                            <template #trigger>
                                <button
                                    type="button"
                                    title="Notificaciones CINSDEI App"
                                    aria-label="Notificaciones CINSDEI App"
                                    class="relative inline-flex h-10 w-10 items-center justify-center rounded-[10px] border border-gray-200 bg-white text-gray-500 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 transition-colors"
                                >
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                    </svg>
                                    <span
                                        v-if="isPushActive"
                                        class="absolute top-2 right-2 size-2 rounded-full bg-emerald-500 ring-2 ring-white"
                                    ></span>
                                </button>
                            </template>
                            <template #content>
                                <div class="p-4 space-y-4" @click.stop>
                                    <div class="border-b border-gray-100 pb-2">
                                        <p class="text-sm font-semibold text-gray-900">Notificaciones CINSDEI App</p>
                                        <p class="text-xs leading-4 text-gray-500 mt-1">
                                            Avisos 7 días antes, 3 días antes y el día del pago.
                                        </p>
                                    </div>

                                    <div class="space-y-2 text-xs leading-4">
                                        <div class="flex items-center justify-between">
                                            <span class="text-gray-500">Alertas de pago:</span>
                                            <span
                                                class="font-semibold"
                                                :class="paymentAlertsAllowed ? 'text-emerald-700' : 'text-gray-500'"
                                            >
                                                {{ paymentAlertsAllowed ? 'Activadas' : 'Desactivadas' }}
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-gray-500">Este dispositivo:</span>
                                            <span
                                                class="font-semibold"
                                                :class="pushSubscribedLocal ? 'text-emerald-700' : 'text-amber-700'"
                                            >
                                                {{ pushSubscribedLocal ? 'Vinculado' : 'Sin vincular' }}
                                            </span>
                                        </div>
                                    </div>

                                    <p v-if="!paymentAlertsAllowed" class="rounded-lg bg-gray-50 border border-gray-200 p-2 text-xs leading-4 text-gray-600">
                                        Un administrador debe activar tu casilla en Usuarios y Permisos para recibir recordatorios de pago.
                                    </p>

                                    <p v-if="pushFeedback" class="rounded-lg bg-[#ECF3FF] border border-[#465FFF]/20 p-2 text-xs leading-4 font-medium text-[#465FFF]">
                                        {{ pushFeedback }}
                                    </p>

                                    <div class="flex flex-col gap-2">
                                        <button
                                            type="button"
                                            :disabled="pushBusy"
                                            @click.stop="subscribeToPush"
                                            class="inline-flex h-8 w-full items-center justify-center rounded-lg bg-[#465FFF] px-4 text-xs font-semibold text-white hover:bg-[#3641F5] active:scale-[0.98] disabled:opacity-50 transition-all"
                                        >
                                            {{ pushBusy ? 'Procesando...' : (pushSubscribedLocal ? 'Re-vincular este dispositivo' : 'Activar en este dispositivo') }}
                                        </button>
                                        <button
                                            v-if="isPushActive"
                                            type="button"
                                            :disabled="pushBusy"
                                            @click.stop="sendTestPush"
                                            class="inline-flex h-8 w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-4 text-xs font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-50 transition-colors"
                                        >
                                            Enviar notificación de prueba
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </Dropdown>

                        <!-- TailAdmin v2 User Dropdown -->
                        <Dropdown align="right" width="60">
                            <template #trigger>
                                <button type="button" class="flex items-center gap-2 select-none text-left cursor-pointer">
                                    <div class="size-10 overflow-hidden rounded-lg border border-gray-200 bg-gray-100 flex items-center justify-center shrink-0 shadow-theme-xs">
                                        <img 
                                            v-if="$page.props.auth.user.foto_path" 
                                            :src="'/storage/' + $page.props.auth.user.foto_path" 
                                            class="size-10 object-cover" 
                                            alt="Avatar"
                                        />
                                        <span v-else class="font-bold text-[#465FFF] text-base uppercase">
                                            {{ $page.props.auth.user.name.charAt(0) }}
                                        </span>
                                    </div>
                                    <span class="hidden sm:block max-w-[140px] md:max-w-[200px] truncate text-sm font-medium text-gray-700">
                                        {{ $page.props.auth.user.name }}
                                    </span>
                                    <svg class="size-4 text-gray-400 hidden sm:block" viewBox="0 0 20 20" fill="none">
                                        <path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                            </template>
                            <template #content>
                                <div class="px-4 py-4 border-b border-gray-100">
                                    <span class="block text-sm font-semibold text-gray-800 truncate">
                                        {{ $page.props.auth.user.name }}
                                    </span>
                                    <span class="block text-xs text-gray-500 capitalize mt-1">
                                        {{ userRole || 'Operador' }}
                                    </span>
                                </div>
                                <DropdownLink :href="route('profile.edit')" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#465FFF]">
                                    <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    Mi Perfil
                                </DropdownLink>
                                <DropdownLink v-if="can('company.manage')" :href="route('company.edit')" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#465FFF]">
                                    <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                    Configuración Empresa
                                </DropdownLink>
                                <div class="border-t border-gray-100 my-1"></div>
                                <DropdownLink :href="route('logout')" method="post" as="button" class="flex items-center gap-2 px-4 py-2 text-sm text-[#F04438] hover:bg-red-50 w-full text-left font-medium">
                                    <svg class="size-4 text-[#F04438]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    Cerrar Sesión
                                </DropdownLink>
                            </template>
                        </Dropdown>
                    </div>
                </div>
                <!-- Barra de búsqueda rápida móvil (< md) -->
                <div v-if="isMobileSearchOpen && can('clients.view')" class="md:hidden border-t border-gray-100 bg-white/95 px-3 py-2">
                    <form @submit.prevent="submitGlobalSearch" class="flex items-center gap-2">
                        <div class="relative flex h-10 flex-1 items-center rounded-xl border border-gray-200 bg-gray-50 focus-within:bg-white focus-within:border-[#465FFF] transition-colors">
                            <div class="flex items-center ps-3 pointer-events-none text-gray-500">
                                <svg class="size-4" viewBox="0 0 20 20" fill="none">
                                    <path d="M14.382 14.383l3.325 3.326m-1.249-8.334a7.082 7.082 0 01-7.083 7.081 7.082 7.082 0 110-14.163 7.082 7.082 0 017.083 7.082z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <input
                                v-model="globalSearch"
                                type="search"
                                placeholder="Buscar afiliado por clave, nombre o RFC..."
                                class="h-full w-full bg-transparent ps-2 pe-3 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none border-none ring-0 focus:ring-0"
                            />
                        </div>
                        <button
                            type="submit"
                            class="inline-flex h-10 shrink-0 items-center justify-center rounded-xl bg-[#465FFF] px-3 text-xs font-semibold text-white hover:bg-[#3641F5]"
                        >
                            Ir
                        </button>
                    </form>
                </div>
            </header>

            <!-- MAIN CONTENT WRAPPER (scroll independiente del header para que el botón hamburguesa nunca quede tapado) -->
            <main class="w-full flex-1 overflow-y-auto overflow-x-hidden pb-safe pl-safe pr-safe">
                <div class="mx-auto w-full max-w-[1600px] 3xl:max-w-[2080px] 4xl:max-w-[2400px] px-3 py-4 sm:p-6 2xl:p-8 3xl:px-10 3xl:py-8 pb-10">
                    <!-- Page Header Slot -->
                    <div v-if="$slots.header" class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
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
