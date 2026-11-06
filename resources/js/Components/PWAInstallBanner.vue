<script setup>
import { ref, onMounted } from 'vue';
import AppButton from '@/Components/AppButton.vue';

const showBanner = ref(false);
const deferredPrompt = ref(null);
const isIOS = ref(false);

const STORAGE_KEY = 'pwa_banner_dismissed_until';

onMounted(() => {
    // Detect iOS
    isIOS.value = 
        (/iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream) || 
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

    // Initial check for iOS instructions (if not standalone)
    if (isIOS.value && !window.navigator.standalone) {
        showBanner.value = true;
    }

    // Listen for automatic prompt (Android/Chrome/Edge)
    window.addEventListener('beforeinstallprompt', (e) => {
        // Prevent default browser prompt
        e.preventDefault();
        // Save the event
        deferredPrompt.value = e;
        // Show our custom banner
        showBanner.value = true;
    });

    // Hide if already installed
    window.addEventListener('appinstalled', () => {
        showBanner.value = false;
        deferredPrompt.value = null;
    });
});

const handleInstall = async () => {
    if (!deferredPrompt.value) return;

    // Show the native prompt
    deferredPrompt.value.prompt();
    
    // Wait for user choice
    const { outcome } = await deferredPrompt.value.userChoice;
    
    if (outcome === 'accepted') {
        showBanner.value = false;
    }
    
    deferredPrompt.value = null;
};

const dismissBanner = () => {
    showBanner.value = false;
};
</script>

<template>
    <div v-if="showBanner" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-[100] w-[95%] max-w-[500px] animate-slide-up">
        <div class="bg-white rounded-2xl shadow-theme-lg border border-gray-200 overflow-hidden relative border-t-4 border-t-[#465FFF]">
            
            <!-- CONTENIDO -->
            <div class="p-5 flex items-center gap-4">
                <!-- LOGO/ICONO -->
                <div class="h-12 w-12 bg-[#ECF3FF] rounded-xl flex items-center justify-center border border-[#465FFF]/20 shrink-0">
                    <img src="/images/icons/icon-192x192.png" alt="SipNet" class="h-8 w-8 object-contain" />
                </div>

                <div class="flex-1">
                    <h4 class="text-sm font-semibold text-gray-800 leading-tight">Optimiza tu Experiencia</h4>
                    <p class="text-xs text-gray-500 mt-1 leading-relaxed">
                        Instala <span class="text-[#465FFF] font-semibold">AgendaSIPNET</span> en tu dispositivo para mayor rapidez.
                    </p>
                </div>

                <button @click="dismissBanner" class="p-2 hover:bg-gray-100 rounded-lg transition-colors text-gray-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- ACCIONES -->
            <div class="px-5 pb-5 pt-1">
                <template v-if="!isIOS">
                    <AppButton @click="handleInstall" variant="primary" class="w-full py-2.5 text-xs font-semibold shadow-theme-xs">
                        Instalar Aplicación
                    </AppButton>
                </template>
                
                <template v-else>
                    <div class="bg-gray-50 rounded-xl p-3 border border-gray-200">
                        <div class="flex items-center gap-2 text-xs font-semibold text-[#465FFF]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Para instalar en iPhone/iPad:
                        </div>
                        <p class="text-xs text-gray-600 mt-1.5 flex items-center gap-1.5 leading-snug">
                            Toca <svg class="h-4 w-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 19v-7m0 0l-3 3m3-3l3 3M7 10h10M5 8h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V10a2 2 0 012-2z" /></svg> (Compartir) y luego <span class="font-semibold text-gray-900">"Añadir a pantalla de inicio"</span>.
                        </p>
                    </div>
                </template>
            </div>
            
            <!-- DECORACIÓN LADOS -->
            <div class="absolute top-0 right-0 h-full w-1 bg-gradient-to-b from-[#84BD00] to-[#FFC20E] opacity-50"></div>
        </div>
    </div>
</template>

<style scoped>
.animate-slide-up {
    animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translate(-1/2, 50px);
    }
    to {
        opacity: 1;
        transform: translate(-1/2, 0);
    }
}
</style>
