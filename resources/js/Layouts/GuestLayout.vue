<script setup>
import PWAInstallBanner from '@/Components/PWAInstallBanner.vue';
</script>

<template>
    <div class="guest-canvas min-h-screen bg-gray-50 font-sans text-gray-800 antialiased selection:bg-[#ECF3FF] selection:text-[#465FFF]">
        <!-- PWA Banner -->
        <PWAInstallBanner />

        <!-- Main Wrapper -->
        <div class="relative flex min-h-screen w-full flex-col justify-center lg:flex-row">
            <slot />
        </div>
    </div>
</template>

<style scoped>
.guest-canvas {
    background-image:
        radial-gradient(640px 260px at 0% 0%, rgba(70, 95, 255, 0.055), transparent 65%),
        radial-gradient(520px 240px at 100% 100%, rgba(18, 183, 106, 0.045), transparent 65%);
}
</style>
