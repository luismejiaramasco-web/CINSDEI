<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    user: Object,
});

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    rol: props.user.rol,
    apodo: props.user.apodo || '',
    password: '',
    password_confirmation: '',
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
        <div class="space-y-6 max-w-3xl mx-auto">
            <!-- Header TailAdmin -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Link :href="route('users.index')" class="p-2 hover:bg-gray-100 rounded-lg transition-colors border border-gray-200 bg-white shadow-theme-xs">
                        <svg class="w-5 h-5 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Editar Colaborador</h1>
                        <p class="text-sm text-gray-500 mt-0.5">Modificando perfil de {{ user.name }}.</p>
                    </div>
                </div>
                <Link :href="route('users.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                    Cancelar
                </Link>
            </div>

            <!-- Card TailAdmin -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                <form @submit.prevent="submit" class="space-y-6">
                    
                    <!-- Ficha de Identidad -->
                    <div>
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                Información del Usuario
                            </h3>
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
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                Acceso y Privilegios
                            </h3>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Rol de Usuario *</label>
                                <select id="role" v-model="form.rol" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" required>
                                    <option value="vendedor">Vendedor / Consultor</option>
                                    <option value="atencion_al_cliente">Atención al Afiliado (Solo Lectura)</option>
                                    <option value="administrador">Administrador de Sistema</option>
                                </select>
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

                    <!-- Footer -->
                    <div class="flex justify-end gap-3 pt-6 border-t border-gray-100">
                        <Link :href="route('users.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                            Cancelar
                        </Link>
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-6 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                            {{ form.processing ? 'Guardando...' : 'Actualizar Colaborador' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
