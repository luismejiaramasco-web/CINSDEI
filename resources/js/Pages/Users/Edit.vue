<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PermissionsMatrix from '@/Pages/Users/PermissionsMatrix.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    user: Object,
    userPermissions: { type: Array, default: () => [] },
    permissionModules: { type: Array, default: () => [] },
    roleDefaults: { type: Object, default: () => ({}) },
    canAssignAdmin: { type: Boolean, default: false },
    isProtectedUser: { type: Boolean, default: false },
});

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    rol: props.user.rol,
    apodo: props.user.apodo || '',
    activo: props.user.activo !== false,
    password: '',
    password_confirmation: '',
    permissions: [...(props.userPermissions || [])],
});

const submit = () => {
    form.put(route('users.update', props.user.id), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head :title="'Editar: ' + user.name" />

    <AuthenticatedLayout>
        <div class="space-y-6 max-w-4xl mx-auto">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Link :href="route('users.index')" class="p-2 hover:bg-gray-100 rounded-lg transition-colors border border-gray-200 bg-white shadow-theme-xs">
                        <svg class="w-5 h-5 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Editar Usuario y Permisos</h1>
                        <p class="text-sm text-gray-500 mt-0.5">Modificando perfil y accesos de {{ user.name }}.</p>
                    </div>
                </div>
                <Link :href="route('users.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                    Cancelar
                </Link>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                <form @submit.prevent="submit" class="space-y-6">
                    <!-- Información del Usuario -->
                    <div>
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800">Información del Usuario</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nombre Completo *</label>
                                <TextInput id="name" type="text" class="w-full" v-model="form.name" required />
                                <InputError class="mt-1" :message="form.errors.name" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Apodo / Alias</label>
                                <TextInput id="apodo" type="text" class="w-full" v-model="form.apodo" />
                                <InputError class="mt-1" :message="form.errors.apodo" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Correo Electrónico *</label>
                                <TextInput id="email" type="email" class="w-full" v-model="form.email" required />
                                <InputError class="mt-1" :message="form.errors.email" />
                            </div>
                        </div>
                    </div>

                    <!-- Seguridad y Rol -->
                    <div class="pt-2">
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800">Acceso, Rol y Estado</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Rol Base *</label>
                                <select
                                    id="role"
                                    v-model="form.rol"
                                    :disabled="user.id === 1"
                                    class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10 disabled:bg-gray-100 disabled:text-gray-500"
                                    required
                                >
                                    <option value="vendedor">Vendedor / Consultor</option>
                                    <option value="atencion_al_cliente">Atención al Afiliado</option>
                                    <option v-if="canAssignAdmin || user.rol === 'administrador'" value="administrador">Administrador de Sistema</option>
                                </select>
                                <InputError class="mt-1" :message="form.errors.rol" />
                            </div>

                            <div class="flex items-end">
                                <label
                                    class="flex items-center gap-3 h-11 w-full rounded-lg border border-gray-200 px-4 select-none"
                                    :class="isProtectedUser ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : 'bg-gray-50/70 cursor-pointer'"
                                >
                                    <input
                                        type="checkbox"
                                        v-model="form.activo"
                                        :disabled="isProtectedUser"
                                        class="h-4 w-4 rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]"
                                    />
                                    <span class="text-sm font-medium">
                                        {{ isProtectedUser ? 'Cuenta protegida (siempre activa)' : 'Cuenta activa (permitir inicio de sesión)' }}
                                    </span>
                                </label>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nueva Contraseña (Opcional)</label>
                                <TextInput id="password" type="password" class="w-full" v-model="form.password" placeholder="Dejar en blanco para conservar" />
                                <InputError class="mt-1" :message="form.errors.password" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Confirmar Nueva Contraseña</label>
                                <TextInput id="password_confirmation" type="password" class="w-full" v-model="form.password_confirmation" />
                                <InputError class="mt-1" :message="form.errors.password_confirmation" />
                            </div>
                        </div>
                    </div>

                    <!-- Permisos por Módulo y Función -->
                    <PermissionsMatrix
                        v-model="form.permissions"
                        :modules="permissionModules"
                        :role="form.rol"
                        :role-defaults="roleDefaults"
                    />
                    <InputError class="mt-1" :message="form.errors.permissions" />

                    <div class="flex justify-end gap-3 pt-6 border-t border-gray-100">
                        <Link :href="route('users.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                            Cancelar
                        </Link>
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-6 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                            {{ form.processing ? 'Guardando...' : 'Guardar Cambios' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
