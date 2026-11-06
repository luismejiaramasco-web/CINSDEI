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
        <div class="space-y-6">
            <!-- HEADER TAILADMIN -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Gestión de Equipo</h1>
                    <p class="text-sm text-gray-500 mt-1">Administración de usuarios y accesos a la plataforma</p>
                </div>
                
                <AppButton :href="route('users.create')" variant="primary">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                    Nuevo Usuario
                </AppButton>
            </div>

            <!-- TABLA TAILADMIN -->
            <div class="bg-white rounded-2xl shadow-theme-xs border border-gray-200 overflow-hidden flex flex-col">
                <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-4">
                    <div class="relative w-full sm:max-w-xs">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input v-model="search" type="text" 
                            class="w-full pl-9 pr-4 py-2 bg-transparent border border-gray-200 rounded-lg text-sm text-gray-800 placeholder-gray-400 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF] transition-colors"
                            placeholder="Buscar colaborador..." />
                    </div>
                    
                    <div class="text-xs text-gray-500 font-medium">
                        Total: <span class="font-semibold text-gray-800">{{ filteredUsers.length }}</span> colaboradores
                    </div>
                </div>

                <!-- DESKTOP TABLE -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left whitespace-nowrap">
                        <thead class="border-b border-gray-100 bg-gray-50/75 text-gray-500 text-xs font-medium">
                            <tr>
                                <th class="px-6 py-3.5">Usuario</th>
                                <th class="px-6 py-3.5 text-center">Rol / Puesto</th>
                                <th class="px-6 py-3.5">Correo</th>
                                <th class="px-6 py-3.5 text-center">Fecha Alta</th>
                                <th class="px-6 py-3.5 text-right pr-6">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr v-for="user in filteredUsers" :key="user.id" class="hover:bg-gray-50/60 transition-colors">
                                <!-- INFO USUARIO -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-9 w-9 rounded-full bg-gray-100 flex items-center justify-center border border-gray-200 overflow-hidden shrink-0">
                                            <img v-if="user.foto_path" :src="'/storage/' + user.foto_path" class="h-full w-full object-cover" />
                                            <span v-else class="text-xs font-medium text-[#465FFF]">{{ user.name.charAt(0) }}</span>
                                        </div>
                                        <div class="flex flex-col">
                                            <span class="font-medium text-gray-800">{{ user.name }}</span>
                                            <span class="text-xs text-gray-500" v-if="user.apodo">@{{ user.apodo }}</span>
                                        </div>
                                    </div>
                                </td>

                                <!-- ROL -->
                                <td class="px-6 py-4 text-center">
                                    <span :class="getRoleBadge(user.rol)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize">
                                        {{ getRoleLabel(user.rol) }}
                                    </span>
                                </td>

                                <!-- CORREO -->
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ user.email }}
                                </td>

                                <!-- FECHA ALTA -->
                                <td class="px-6 py-4 text-center text-sm text-gray-500">
                                    {{ new Date(user.created_at).toLocaleDateString('es-MX', { year: 'numeric', month: 'short', day: 'numeric' }) }}
                                </td>

                                <!-- ACCIONES -->
                                <td class="px-6 py-4 whitespace-nowrap text-right pr-6">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link :href="route('users.edit', user.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar Colaborador">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                        </Link>
                                        <button @click="deleteUser(user.id)" 
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" 
                                                title="Eliminar del Equipo"
                                                v-if="user.id !== $page.props.auth.user.id">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="filteredUsers.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-gray-400 text-sm">
                                    No se encontraron colaboradores
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- MOBILE CARDS -->
                <div class="md:hidden divide-y divide-gray-100 bg-white">
                    <div v-for="user in filteredUsers" :key="user.id" class="p-4 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center border border-gray-200 overflow-hidden shrink-0">
                                    <img v-if="user.foto_path" :src="'/storage/' + user.foto_path" class="h-full w-full object-cover" />
                                    <span v-else class="text-sm font-semibold text-[#465FFF]">{{ user.name.charAt(0) }}</span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-semibold text-gray-800">{{ user.name }}</h4>
                                    <p class="text-xs text-gray-500" v-if="user.apodo">@{{ user.apodo }}</p>
                                </div>
                            </div>
                            <span :class="getRoleBadge(user.rol)" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium capitalize shrink-0">
                                {{ getRoleLabel(user.rol) }}
                            </span>
                        </div>

                        <div class="text-xs text-gray-600 bg-gray-50/75 p-2.5 rounded-lg border border-gray-100 flex justify-between items-center">
                            <span class="truncate">{{ user.email }}</span>
                            <span class="text-gray-400 shrink-0 ml-2">{{ new Date(user.created_at).toLocaleDateString('es-MX', { day: '2-digit', month: 'short' }) }}</span>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-1">
                            <Link :href="route('users.edit', user.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                            </Link>
                            <button @click="deleteUser(user.id)" 
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" 
                                    title="Eliminar"
                                    v-if="user.id !== $page.props.auth.user.id">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                            </button>
                        </div>
                    </div>
                    <div v-if="filteredUsers.length === 0" class="p-8 text-center text-sm text-gray-400">
                        No se encontraron colaboradores
                    </div>
                </div>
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
    </AuthenticatedLayout>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>
