<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    navigation: Array,
});

const emit = defineEmits(['open-menu']);
</script>

<template>
    <nav class="lg:hidden fixed bottom-0 left-0 right-0 bg-white/90 backdrop-blur-xl border-t border-slate-200 z-[100] pb-[env(safe-area-inset-bottom)] shadow-[0_-5px_20px_-10px_rgba(0,0,0,0.1)]">
        <div class="flex justify-around items-center h-16 px-2">
            <Link v-for="item in navigation" :key="item.name" :href="item.href"
                class="flex flex-col items-center justify-center flex-1 transition-all duration-300"
                :class="item.current ? 'text-[#0091DA]' : 'text-slate-400'"
            >
                <div class="relative">
                    <svg class="h-6 w-6 mb-1 transition-transform duration-300 transform" :class="{ 'scale-110 active:scale-90': item.current }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                    </svg>
                    <div v-if="item.current" class="absolute -bottom-2 left-1/2 -translate-x-1/2 w-1 h-1 bg-[#0091DA] rounded-full shadow-[0_0_8px_#0091DA]"></div>
                </div>
                <span class="text-[9px] font-black uppercase tracking-tighter">{{ item.name }}</span>
            </Link>

            <!-- Botón de Menú (Bottom Sheet Trigger) -->
            <button @click="emit('open-menu')"
                class="flex flex-col items-center justify-center flex-1 text-slate-400 group active:scale-95 transition-all"
            >
                <div class="h-6 w-6 mb-1 flex flex-col justify-center gap-[3px]">
                    <div class="h-[2px] w-6 bg-slate-400 group-hover:bg-[#0091DA] rounded-full transition-all"></div>
                    <div class="h-[2px] w-4 bg-slate-400 group-hover:bg-[#0091DA] rounded-full transition-all ml-auto"></div>
                    <div class="h-[2px] w-6 bg-slate-400 group-hover:bg-[#0091DA] rounded-full transition-all"></div>
                </div>
                <span class="text-[9px] font-black uppercase tracking-tighter">Opciones</span>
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
