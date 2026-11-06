<script setup>
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    show: Boolean,
    user: Object,
});

const emit = defineEmits(['close']);
</script>

<template>
    <Teleport to="body">
        <!-- Backdrop -->
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="show" @click="emit('close')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[110]"></div>
        </Transition>

        <!-- Bottom Sheet Drawer -->
        <Transition
            enter-active-class="transition duration-400 ease-[cubic-bezier(0.32,0.72,0,1)] transform"
            enter-from-class="translate-y-full"
            enter-to-class="translate-y-0"
            leave-active-class="transition duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] transform"
            leave-from-class="translate-y-0"
            leave-to-class="translate-y-full"
        >
            <div v-if="show" class="fixed bottom-0 left-0 right-0 bg-white rounded-t-3xl shadow-theme-lg z-[120] max-h-[85vh] overflow-hidden flex flex-col border-t border-gray-200 transition-all">
                <!-- Swipe Handle -->
                <div class="flex justify-center p-3 shrink-0">
                    <div @click="emit('close')" class="w-10 h-1 bg-gray-300 rounded-full cursor-pointer hover:bg-gray-400 transition-colors"></div>
                </div>

                <div class="overflow-y-auto px-5 pb-[env(safe-area-inset-bottom,2rem)] pt-1 custom-scrollbar">
                    <!-- User Header -->
                    <div class="flex items-center gap-3.5 mb-6 p-4 bg-gray-50/75 rounded-2xl border border-gray-200">
                        <div class="h-12 w-12 rounded-xl overflow-hidden border border-gray-200 bg-white flex items-center justify-center shrink-0 shadow-theme-xs">
                            <img v-if="user.foto_path" :src="'/storage/' + user.foto_path" class="h-full w-full object-cover" />
                            <span v-else class="text-lg font-bold text-[#465FFF] capitalize">{{ user.name.charAt(0) }}</span>
                        </div>
                        <div class="truncate">
                            <p class="text-sm font-semibold text-gray-800 leading-tight truncate">{{ user.name }}</p>
                            <p class="text-xs text-gray-500 capitalize mt-0.5">{{ user.rol.replace('_', ' ') }}</p>
                        </div>
                    </div>

                    <!-- Navigation Links -->
                    <div class="space-y-5">
                        <!-- Administración -->
                        <div>
                            <p class="px-1 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2.5">Administración</p>
                            <div class="grid grid-cols-1 gap-2">
                                <Link :href="route('products.index')" @click="emit('close')" class="flex items-center p-3 rounded-xl bg-gray-50/75 border border-gray-200 hover:border-[#465FFF] transition-all group">
                                    <div class="p-2 bg-white rounded-lg shadow-theme-xs text-gray-500 group-hover:text-[#465FFF] border border-gray-100">
                                        <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                    </div>
                                    <span class="ml-3 text-sm font-medium text-gray-700">Productos y Servicios</span>
                                </Link>
                                <Link :href="route('users.index')" @click="emit('close')" class="flex items-center p-3 rounded-xl bg-gray-50/75 border border-gray-200 hover:border-[#465FFF] transition-all group">
                                    <div class="p-2 bg-white rounded-lg shadow-theme-xs text-gray-500 group-hover:text-[#465FFF] border border-gray-100">
                                        <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                    </div>
                                    <span class="ml-3 text-sm font-medium text-gray-700">Usuarios del Sistema</span>
                                </Link>
                                <Link :href="route('series.index')" @click="emit('close')" class="flex items-center p-3 rounded-xl bg-gray-50/75 border border-gray-200 hover:border-[#465FFF] transition-all group">
                                    <div class="p-2 bg-white rounded-lg shadow-theme-xs text-gray-500 group-hover:text-[#465FFF] border border-gray-100">
                                        <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" /></svg>
                                    </div>
                                    <span class="ml-3 text-sm font-medium text-gray-700">Series y Folios</span>
                                </Link>
                                <Link :href="route('taxes.index')" @click="emit('close')" class="flex items-center p-3 rounded-xl bg-gray-50/75 border border-gray-200 hover:border-[#465FFF] transition-all group">
                                    <div class="p-2 bg-white rounded-lg shadow-theme-xs text-gray-500 group-hover:text-[#465FFF] border border-gray-100">
                                        <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1" /></svg>
                                    </div>
                                    <span class="ml-3 text-sm font-medium text-gray-700">Configuración de Impuestos</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Configuración -->
                        <div>
                            <p class="px-1 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2.5">Ajustes</p>
                            <div class="grid grid-cols-2 gap-3">
                                <Link :href="route('company.edit')" @click="emit('close')" class="flex flex-col items-center justify-center p-4 rounded-xl bg-gray-50/75 border border-gray-200 hover:border-[#465FFF] group transition-all">
                                    <svg class="w-5 h-5 text-gray-500 group-hover:text-[#465FFF] mb-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                    <span class="text-xs font-medium text-gray-700 group-hover:text-[#465FFF]">Empresa</span>
                                </Link>
                                <Link :href="route('profile.edit')" @click="emit('close')" class="flex flex-col items-center justify-center p-4 rounded-xl bg-gray-50/75 border border-gray-200 hover:border-[#465FFF] group transition-all">
                                    <svg class="w-5 h-5 text-gray-500 group-hover:text-[#465FFF] mb-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                    <span class="text-xs font-medium text-gray-700 group-hover:text-[#465FFF]">Mi Perfil</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Cerrar Sesión -->
                        <div class="pt-2 pb-6">
                            <Link :href="route('logout')" method="post" as="button" class="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-[#F04438] hover:bg-[#D92D20] text-white font-medium text-sm shadow-theme-xs transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                                Cerrar Sesión
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
</style>
