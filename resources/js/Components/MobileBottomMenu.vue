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
            <div v-if="show" class="fixed bottom-0 left-0 right-0 bg-white rounded-t-[2.5rem] shadow-2xl z-[120] max-h-[85vh] overflow-hidden flex flex-col border-t border-slate-100 italic transition-all">
                <!-- Swipe Handle -->
                <div class="flex justify-center p-3 shrink-0">
                    <div @click="emit('close')" class="w-12 h-1.5 bg-slate-200 rounded-full cursor-pointer hover:bg-slate-300 transition-colors"></div>
                </div>

                <div class="overflow-y-auto px-6 pb-[env(safe-area-inset-bottom,2rem)] pt-2 custom-scrollbar">
                    <!-- User Header -->
                    <div class="flex items-center gap-4 mb-8 p-4 bg-slate-50 rounded-3xl border border-slate-100">
                        <div class="h-14 w-14 rounded-2xl overflow-hidden border-2 border-white shadow-md bg-white flex items-center justify-center">
                            <img v-if="user.foto_path" :src="'/storage/' + user.foto_path" class="h-full w-full object-cover" />
                            <span v-else class="text-xl font-black text-[#0091DA] capitalize">{{ user.name.charAt(0) }}</span>
                        </div>
                        <div>
                            <p class="text-sm font-black text-slate-900 leading-tight">{{ user.name }}</p>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-0.5">{{ user.rol.replace('_', ' ') }}</p>
                        </div>
                    </div>

                    <!-- Navigation Links -->
                    <div class="space-y-6">
                        <!-- Administración -->
                        <div>
                            <p class="px-2 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4">Módulos Administrativos</p>
                            <div class="grid grid-cols-1 gap-2">
                                <Link :href="route('users.index')" @click="emit('close')" class="flex items-center p-4 rounded-2xl bg-slate-50 border border-transparent hover:border-slate-200 active:bg-slate-100 transition-all group">
                                    <div class="p-2 bg-white rounded-xl shadow-sm text-slate-600 group-hover:text-[#0091DA]"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg></div>
                                    <span class="ml-4 text-xs font-black text-slate-700 uppercase tracking-tight">Gestión de Usuarios</span>
                                </Link>
                                <Link :href="route('series.index')" @click="emit('close')" class="flex items-center p-4 rounded-2xl bg-slate-50 border border-transparent hover:border-slate-200 active:bg-slate-100 transition-all group">
                                    <div class="p-2 bg-white rounded-xl shadow-sm text-slate-600 group-hover:text-orange-600"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" /></svg></div>
                                    <span class="ml-4 text-xs font-black text-slate-700 uppercase tracking-tight">Series y Folios</span>
                                </Link>
                                <Link :href="route('taxes.index')" @click="emit('close')" class="flex items-center p-4 rounded-2xl bg-slate-50 border border-transparent hover:border-slate-200 active:bg-slate-100 transition-all group">
                                    <div class="p-2 bg-white rounded-xl shadow-sm text-slate-600 group-hover:text-[#84BD00]"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1" /></svg></div>
                                    <span class="ml-4 text-xs font-black text-slate-700 uppercase tracking-tight">Capa de Impuestos</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Configuración -->
                        <div>
                            <p class="px-2 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4">Ajustes Personales</p>
                            <div class="grid grid-cols-2 gap-3">
                                <Link :href="route('company.edit')" @click="emit('close')" class="flex flex-col items-center justify-center p-5 rounded-3xl bg-blue-50/50 border border-blue-100 group transition-all">
                                    <svg class="w-6 h-6 text-[#0091DA] mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                    <span class="text-[9px] font-black text-[#0091DA] uppercase tracking-widest">Empresa</span>
                                </Link>
                                <Link :href="route('profile.edit')" @click="emit('close')" class="flex flex-col items-center justify-center p-5 rounded-3xl bg-slate-50 border border-slate-200 group transition-all">
                                    <svg class="w-6 h-6 text-slate-600 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                    <span class="text-[9px] font-black text-slate-600 uppercase tracking-widest">Mi Perfil</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Cerrar Sesión -->
                        <div class="pt-4 pb-8">
                            <Link :href="route('logout')" method="post" as="button" class="w-full flex items-center justify-center p-5 rounded-[2rem] bg-red-600 text-white font-black text-xs uppercase tracking-[0.2em] shadow-lg shadow-red-500/20 active:scale-95 transition-all">
                                Finalizar Turno Operativo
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
