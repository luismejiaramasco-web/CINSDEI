<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    navigation: Array,
});

const emit = defineEmits(['open-menu']);
</script>

<template>
    <nav class="lg:hidden fixed bottom-0 left-0 right-0 bg-white/95 backdrop-blur-md border-t border-gray-200 z-[100] pb-[env(safe-area-inset-bottom)] shadow-theme-sm">
        <div class="flex justify-around items-center h-16 px-1">
            <Link v-for="item in navigation" :key="item.name" :href="item.href"
                class="flex flex-col items-center justify-center flex-1 py-1 transition-colors select-none group relative"
                :class="item.current ? 'text-[#465FFF]' : 'text-gray-400 hover:text-gray-600'"
            >
                <div v-if="item.current" class="absolute -top-[1px] left-1/2 -translate-x-1/2 w-8 h-[2.5px] bg-[#465FFF] rounded-b-full"></div>

                <div class="relative flex items-center justify-center h-6 w-6">
                    <svg 
                        class="size-6 transition-transform duration-150"
                        :class="{ 'scale-105': item.current }"
                        viewBox="0 0 24 24"
                        :fill="item.isStroke ? 'none' : 'currentColor'"
                        :stroke="item.isStroke ? 'currentColor' : 'none'"
                        :stroke-width="item.isStroke ? '1.5' : '0'"
                        stroke-linecap="round" 
                        stroke-linejoin="round"
                    >
                        <path :d="item.iconPath" fill-rule="evenodd" clip-rule="evenodd" />
                    </svg>
                </div>
                <span class="text-[11px] font-medium mt-1 leading-none tracking-tight"
                    :class="item.current ? 'font-semibold text-[#465FFF]' : 'text-gray-500'">
                    {{ item.name }}
                </span>
            </Link>

            <!-- Botón de Menú (Bottom Sheet Trigger) -->
            <button @click="emit('open-menu')"
                type="button"
                class="flex flex-col items-center justify-center flex-1 py-1 text-gray-400 hover:text-gray-600 group select-none transition-colors"
            >
                <div class="flex items-center justify-center h-6 w-6">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="4" y1="6" x2="20" y2="6"></line>
                        <line x1="4" y1="12" x2="20" y2="12"></line>
                        <line x1="4" y1="18" x2="20" y2="18"></line>
                    </svg>
                </div>
                <span class="text-[11px] font-medium mt-1 leading-none tracking-tight text-gray-500">
                    Más
                </span>
            </button>
        </div>
    </nav>
</template>

<style scoped>
/* Evitar selección de texto en la navegación */
nav {
    -webkit-tap-highlight-color: transparent;
    user-select: none;
}
</style>
