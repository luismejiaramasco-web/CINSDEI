<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';
import AppButton from '@/Components/AppButton.vue';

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
    <Head title="Editar Colaborador" />

    <AuthenticatedLayout>
        <div class="min-h-screen py-6 px-4 sm:px-6 lg:px-8 bg-gray-100 flex justify-center text-left font-sans transition-colors duration-300">
            <div class="w-full max-w-[800px]">
                
                <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4 animate-fade-in">
                    <div>
                        <div class="flex items-center gap-3">
                            <Link :href="route('users.index')" class="p-2 hover:bg-white rounded-full transition-all mr-2 shadow-sm border border-gray-200 bg-white group">
                                <svg class="w-5 h-5 text-gray-700 group-hover:text-[#0091DA]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" /></svg>
                            </Link>
                            <div>
                                <h1 class="text-2xl font-black text-gray-900 tracking-tight">Editar Perfil de Equipo</h1>
                                <p class="text-[10px] font-black text-gray-500 mt-0.5 uppercase tracking-widest leading-tight italic">Modificando: {{ user.name }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-xl border border-gray-300 overflow-hidden relative">
                    <div class="h-2 w-full bg-gradient-to-r from-[#0091DA] via-[#84BD00] to-[#FFC20E]"></div>
                    
                    <div class="p-6 sm:p-8">
                        <form @submit.prevent="submit" class="space-y-8">
                    
                            <!-- SECCIÓN 1: DATOS GENERALES -->
                            <div>
                                <h3 class="text-gray-900 font-black text-base mb-6 flex items-center gap-3 border-b border-gray-200 pb-4 text-left">
                                    <div class="bg-blue-50 p-2 rounded-lg text-[#0091DA]"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg></div>
                                    Ficha de Identidad Actualizada
                                </h3>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 block">Nombre Completo *</label>
                                        <TextInput id="name" type="text" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-[#0091DA]" v-model="form.name" required />
                                        <InputError class="mt-2 text-left" :message="form.errors.name" />
                                    </div>
                                    <div class="text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 block">Apodo / Atajo de Vendedor</label>
                                        <TextInput id="apodo" type="text" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-[#0091DA]" v-model="form.apodo" />
                                        <InputError class="mt-2 text-left" :message="form.errors.apodo" />
                                    </div>
                                    <div class="md:col-span-2 text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 block">Correo Electrónico *</label>
                                        <TextInput id="email" type="email" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-[#0091DA]" v-model="form.email" required />
                                        <InputError class="mt-2 text-left" :message="form.errors.email" />
                                    </div>
                                </div>
                            </div>

                            <!-- SECCIÓN 2: SEGURIDAD Y ROL -->
                            <div class="pt-2">
                                <h3 class="text-gray-900 font-black text-base mb-6 flex items-center gap-3 border-b border-gray-200 pb-4 text-left">
                                    <div class="bg-gray-50 p-2 rounded-lg text-slate-500"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 00-2 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg></div>
                                    Acceso y Privilegios
                                </h3>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 block text-left">Rol de Usuario *</label>
                                        <select id="role" v-model="form.rol" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-[#0091DA] transition-all cursor-pointer appearance-none" required>
                                            <option value="vendedor">Vendedor / Consultor</option>
                                            <option value="atencion_al_cliente">Atención al Cliente (Solo Lectura)</option>
                                            <option value="administrador">Administrador de Sistema</option>
                                        </select>
                                    </div>
                                    
                                    <div class="hidden md:block"></div>

                                    <div class="text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 block">Nueva Contraseña (Opcional)</label>
                                        <TextInput id="password" type="password" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-[#0091DA]" v-model="form.password" placeholder="Dejar en blanco para no cambiar" />
                                        <InputError class="mt-2 text-left" :message="form.errors.password" />
                                    </div>
                                    <div class="text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 block">Confirmar Nueva Contraseña</label>
                                        <TextInput id="password_confirmation" type="password" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-[#0091DA]" v-model="form.password_confirmation" />
                                        <InputError class="mt-2 text-left" :message="form.errors.password_confirmation" />
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row justify-end gap-4 pt-10 border-t border-gray-200">
                                <Link :href="route('users.index')" class="w-full sm:w-auto">
                                    <AppButton variant="secondary" class="w-full flex justify-center py-3.5 px-8 font-black text-[10px] uppercase tracking-widest bg-gray-200 text-gray-600 hover:bg-gray-300">
                                        CANCELAR
                                    </AppButton>
                                </Link>
                                <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full sm:w-auto flex justify-center py-3.5 px-12 font-black text-[10px] uppercase tracking-widest shadow-xl shadow-blue-500/20">
                                    {{ form.processing ? 'ACTUALIZANDO...' : 'GUARDAR CAMBIOS' }}
                                </AppButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>
