<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import { ref, computed } from 'vue';

const props = defineProps({
    users: Array,
});

const search = ref('');

const filteredUsers = computed(() => {
    return props.users.filter(user => 
        user.name.toLowerCase().includes(search.value.toLowerCase()) ||
        user.email.toLowerCase().includes(search.value.toLowerCase()) ||
        (user.apodo && user.apodo.toLowerCase().includes(search.value.toLowerCase()))
    );
});

const deleteForm = useForm({});

const deleteUser = (id) => {
    if (confirm('¿Estás seguro de que deseas eliminar este usuario? Esta acción no se puede deshacer.')) {
        deleteForm.delete(route('users.destroy', id));
    }
};

const getRoleBadge = (role) => {
    if (role === 'administrador') return 'bg-purple-50 text-purple-700 border-purple-200';
    if (role === 'atencion_al_cliente') return 'bg-amber-50 text-amber-700 border-amber-200';
    return 'bg-blue-50 text-blue-700 border-blue-200';
};

const getRoleLabel = (role) => {
    if (role === 'administrador') return 'Admin';
    if (role === 'vendedor') return 'Vendedor';
    if (role === 'atencion_al_cliente') return 'Atención';
    return role;
};
</script>

<template>
    <Head title="Gestión de Equipo" />

    <AuthenticatedLayout>
        <div class="min-h-screen py-6 px-4 sm:px-6 lg:px-8 bg-gray-100 flex justify-center text-left font-sans transition-colors duration-300">
            <div class="w-full max-w-[1400px] flex flex-col gap-6">
                
                <!-- HEADER DE SECCIÓN -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 animate-fade-in group">
                    <div class="flex items-center gap-4">
                        <div class="bg-white p-3 rounded-2xl shadow-sm border border-gray-200 group-hover:shadow-md transition-all">
                            <svg class="w-6 h-6 text-[#0091DA]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                        </div>
                        <div>
                            <h1 class="text-2xl font-black text-gray-900 tracking-tight">Gestión de Equipo</h1>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mt-0.5 flex items-center gap-2">
                                <span class="w-2 h-2 bg-[#84BD00] rounded-full animate-pulse"></span>
                                Administración de Usuarios y Accesos
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        <div class="relative flex-1 sm:w-64">
                            <input v-model="search" type="text" placeholder="Buscar por nombre o correo..." 
                                   class="w-full bg-white border-gray-300 rounded-xl px-4 py-2.5 text-xs font-bold text-gray-700 focus:ring-[#0091DA] focus:border-[#0091DA] shadow-sm transition-all" />
                            <svg class="w-4 h-4 absolute right-4 top-1/2 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </div>
                        <Link :href="route('users.create')">
                            <AppButton variant="primary" class="shadow-xl shadow-blue-500/20 py-3 px-8 text-[10px] font-black uppercase tracking-widest transition-all bg-[#0091DA]">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                                Nuevo Usuario
                            </AppButton>
                        </Link>
                    </div>
                </div>

                <!-- TABLA DE USUARIOS -->
                <div class="bg-white rounded-2xl shadow-xl border border-gray-300 overflow-hidden relative animate-fade-in" style="animation-delay: 0.1s;">
                    <div class="h-2 w-full bg-gradient-to-r from-[#0091DA] via-[#84BD00] to-[#FFC20E]"></div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-gray-200">
                                    <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-left whitespace-nowrap">Usuario</th>
                                    <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center whitespace-nowrap w-40">Rol / Puesto</th>
                                    <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-left whitespace-nowrap">Contacto Principal</th>
                                    <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center whitespace-nowrap">Alta en Sistema</th>
                                    <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right pr-10 w-40">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="user in filteredUsers" :key="user.id" class="hover:bg-slate-50/80 transition-all duration-150 group">
                                    <!-- INFO USUARIO -->
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-4">
                                            <div class="h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center border border-gray-200 overflow-hidden shrink-0">
                                                <img v-if="user.foto_path" :src="'/storage/' + user.foto_path" class="h-full w-full object-cover" />
                                                <span v-else class="text-xs font-black text-[#0091DA]">{{ user.name.charAt(0) }}</span>
                                            </div>
                                            <div class="flex flex-col leading-tight text-left">
                                                <span class="text-xs font-black text-gray-900 uppercase tracking-tight">{{ user.name }}</span>
                                                <span class="text-[9px] font-bold text-gray-400 mt-1 uppercase tracking-wider italic">
                                                    {{ user.apodo ? '@' + user.apodo : 'SIN APODO' }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- ROL -->
                                    <td class="px-6 py-4 text-center">
                                        <span :class="getRoleBadge(user.rol)" class="px-3 py-1 rounded-full font-black text-[9px] uppercase tracking-widest border shadow-sm inline-block">
                                            {{ getRoleLabel(user.rol) }}
                                        </span>
                                    </td>

                                    <!-- CORREO -->
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <svg class="h-3 w-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2-2v10a2 2 0 002 2z" /></svg>
                                            <span class="text-[11px] font-bold text-gray-600 lowercase">{{ user.email }}</span>
                                        </div>
                                    </td>

                                    <!-- FECHA ALTA -->
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex flex-col items-center">
                                            <span class="text-[10px] font-black text-gray-700 tracking-tighter">{{ new Date(user.created_at).toLocaleDateString('es-MX', { year: 'numeric', month: 'short', day: 'numeric' }) }}</span>
                                            <span class="text-[8px] font-bold text-gray-400 uppercase tracking-widest">{{ new Date(user.created_at).toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' }) }}</span>
                                        </div>
                                    </td>

                                    <!-- ACCIONES -->
                                    <td class="px-6 py-4 whitespace-nowrap text-right pr-6">
                                        <div class="flex justify-end gap-2">
                                            <Link :href="route('users.edit', user.id)" class="p-2 rounded-lg bg-blue-50 text-[#0091DA] hover:bg-[#0091DA] hover:text-white transition-all shadow-sm border border-blue-100" title="Editar Colaborador">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            </Link>
                                            <button @click="deleteUser(user.id)" 
                                                    class="p-2 rounded-lg bg-red-50 text-[#E30613] hover:bg-[#E30613] hover:text-white transition-all shadow-sm border border-red-100" 
                                                    title="Eliminar del Equipo"
                                                    v-if="user.id !== $page.props.auth.user.id">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <tr v-if="filteredUsers.length === 0">
                                    <td colspan="5" class="px-6 py-20 text-center">
                                         <div class="flex flex-col items-center gap-4">
                                              <div class="w-12 h-12 bg-slate-50 rounded-full flex items-center justify-center text-slate-300 border border-slate-100">
                                                   <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                              </div>
                                              <p class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] italic">No se encontraron colaboradores</p>
                                         </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- FOOTER INFORMATIVO -->
                <div class="flex justify-between items-center px-2 animate-fade-in" style="animation-delay: 0.2s;">
                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">
                        Mostrando {{ filteredUsers.length }} colaboradores registrados en el sistema
                    </p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>
