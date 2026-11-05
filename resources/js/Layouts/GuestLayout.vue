<script setup>
import PWAInstallBanner from '@/Components/PWAInstallBanner.vue';
</script>

<template>
    <div class="min-h-screen bg-white font-sans text-gray-800 antialiased selection:bg-[#ECF3FF] selection:text-[#465FFF]">
        <!-- PWA Banner -->
        <PWAInstallBanner />

        <!-- Main Wrapper -->
        <div class="relative flex min-h-screen w-full flex-col justify-center lg:flex-row">
            <slot />
        </div>
    </div>
</template>
