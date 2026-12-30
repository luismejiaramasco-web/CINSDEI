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
    fecha_nacimiento: props.user.fecha_nacimiento || '',
    activo: props.user.activo !== false,
    notify_payment_reminders: Boolean(props.user.notify_payment_reminders),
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
            <section class="page-hero page-rise rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 text-xs leading-4 text-gray-500">
                            <Link :href="route('users.index')" class="font-medium hover:text-[#465FFF]">Usuarios y Permisos</Link>
                            <span>/</span>
                            <span class="font-semibold text-gray-700">{{ user.name }}</span>
                        </div>
                        <h1 class="mt-1 text-2xl leading-8 font-semibold text-gray-900 tracking-tight">Editar Usuario y Permisos</h1>
                        <p class="text-sm leading-5 text-gray-500 mt-1">Modificando perfil y accesos de {{ user.name }}.</p>
                    </div>
                    <Link :href="route('users.index')" class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 shrink-0">
                        Volver al listado
                    </Link>
                </div>
            </section>

            <div class="rounded-2xl border border-gray-200/80 bg-white/95 p-6 shadow-theme-sm">
                <form @submit.prevent="submit" class="space-y-6">
                    <!-- Información del Usuario -->
                    <div>
                        <div class="border-b border-gray-100 pb-4 mb-4">
                            <h3 class="text-base font-semibold text-gray-800">Información del Usuario</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nombre Completo *</label>
                                <TextInput id="name" type="text" class="w-full" v-model="form.name" required />
                                <InputError class="mt-1" :message="form.errors.name" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Apodo / Alias</label>
                                <TextInput id="apodo" type="text" class="w-full" v-model="form.apodo" />
                                <InputError class="mt-1" :message="form.errors.apodo" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Correo Electrónico *</label>
                                <TextInput id="email" type="email" class="w-full" v-model="form.email" required />
                                <InputError class="mt-1" :message="form.errors.email" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Fecha de nacimiento (cumpleaños)</label>
                                <TextInput id="fecha_nacimiento" type="date" class="w-full" v-model="form.fecha_nacimiento" />
                                <InputError class="mt-1" :message="form.errors.fecha_nacimiento" />
                            </div>
                        </div>
                    </div>

                    <!-- Seguridad y Rol -->
                    <div class="pt-2">
                        <div class="border-b border-gray-100 pb-4 mb-4">
                            <h3 class="text-base font-semibold text-gray-800">Acceso, Rol y Estado</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Rol Base *</label>
                                <select
                                    id="role"
                                    v-model="form.rol"
                                    :disabled="user.id === 1"
                                    class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/10 disabled:bg-gray-100 disabled:text-gray-500"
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
                                    class="flex items-center gap-4 h-10 w-full rounded-lg border border-gray-200 px-4 select-none"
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

                            <div class="md:col-span-2">
                                <label class="flex items-start gap-4 rounded-xl border border-gray-200 bg-gray-50/70 p-4 cursor-pointer select-none hover:border-[#465FFF]/40 transition-colors">
                                    <input
                                        type="checkbox"
                                        v-model="form.notify_payment_reminders"
                                        class="mt-1 h-4 w-4 rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]"
                                    />
                                    <div>
                                        <span class="block text-sm font-semibold text-gray-900">
                                            Notificaciones en CINSDEI App de fechas límite de pago
                                        </span>
                                        <span class="block text-xs leading-4 text-gray-500 mt-1">
                                            Envía recordatorios a la app instalada 7 días antes, 3 días antes y el día límite de cada pago (TDC y créditos automotrices). Aplica únicamente si esta casilla está activa.
                                        </span>
                                    </div>
                                </label>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nueva Contraseña (Opcional)</label>
                                <TextInput id="password" type="password" class="w-full" v-model="form.password" placeholder="Dejar en blanco para conservar" />
                                <InputError class="mt-1" :message="form.errors.password" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Confirmar Nueva Contraseña</label>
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

                    <div class="sticky bottom-4 z-20 rounded-2xl border border-gray-200/70 bg-white/85 backdrop-blur-md px-6 py-4 shadow-[0_12px_32px_-8px_rgba(16,24,40,0.14)] flex items-center justify-between gap-4">
                        <span class="text-xs leading-4 text-gray-500 truncate">{{ form.name || user.name }}</span>
                        <div class="flex items-center gap-2 shrink-0">
                            <Link :href="route('users.index')" class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                                Cancelar
                            </Link>
                            <button type="submit" :disabled="form.processing" class="inline-flex h-10 items-center justify-center rounded-lg bg-[#465FFF] px-6 text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] active:scale-[0.98] transition-all disabled:opacity-50">
                                {{ form.processing ? 'Guardando...' : 'Guardar Cambios' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.page-hero {
    background-image:
        radial-gradient(640px 220px at 0% 0%, rgba(70, 95, 255, 0.065), transparent 65%),
        radial-gradient(480px 200px at 100% 0%, rgba(18, 183, 106, 0.05), transparent 65%);
}

@keyframes pageRise {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.page-rise {
    animation: pageRise 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.page-modal-enter-active,
.page-modal-leave-active,
.zenfi-modal-enter-active,
.zenfi-modal-leave-active {
    transition: opacity 180ms cubic-bezier(0.22, 1, 0.36, 1);
}

.page-modal-enter-from,
.page-modal-leave-to,
.zenfi-modal-enter-from,
.zenfi-modal-leave-to {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .page-rise,
    .page-modal-enter-active,
    .page-modal-leave-active,
    .zenfi-modal-enter-active,
    .zenfi-modal-leave-active {
        animation: none !important;
        transition: none !important;
    }
}
</style>
