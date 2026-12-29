<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import { ref, computed } from 'vue';

const props = defineProps({
    users: Array,
    totalPermissions: { type: Number, default: 0 },
    canManageAdmins: { type: Boolean, default: false },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);

const search = ref('');
const roleFilter = ref('todos');
const statusFilter = ref('todos');

const filteredUsers = computed(() => {
    const q = search.value.trim().toLowerCase();
    return (props.users || []).filter((user) => {
        if (roleFilter.value !== 'todos' && user.rol !== roleFilter.value) return false;
        if (statusFilter.value === 'activos' && !user.activo) return false;
        if (statusFilter.value === 'inactivos' && user.activo) return false;
        if (!q) return true;
        return (
            user.name.toLowerCase().includes(q) ||
            user.email.toLowerCase().includes(q) ||
            (user.apodo && user.apodo.toLowerCase().includes(q))
        );
    });
});

const deleteForm = useForm({});

const canEditUser = (user) => props.canManageAdmins || user.rol !== 'administrador';

const canToggleOrDelete = (user) =>
    user.id !== currentUserId.value &&
    user.id !== 1 &&
    (props.canManageAdmins || user.rol !== 'administrador');

const toggleActive = (user) => {
    const action = user.activo ? 'desactivar' : 'reactivar';
    if (confirm(`¿Deseas ${action} la cuenta de ${user.name}?`)) {
        router.patch(route('users.toggle-active', user.id), {}, { preserveScroll: true });
    }
};

const deleteUser = (user) => {
    if (confirm(`¿Estás seguro de que deseas eliminar a ${user.name}? Esta acción no se puede deshacer.`)) {
        deleteForm.delete(route('users.destroy', user.id), { preserveScroll: true });
    }
};

const getRoleBadge = (role) => {
    if (role === 'administrador') return 'bg-purple-50 text-purple-700 border border-purple-200';
    if (role === 'atencion_al_cliente') return 'bg-amber-50 text-amber-700 border border-amber-200';
    return 'bg-blue-50 text-blue-700 border border-blue-200';
};

const getRoleLabel = (role) => {
    if (role === 'administrador') return 'Administrador';
    if (role === 'vendedor') return 'Vendedor';
    if (role === 'atencion_al_cliente') return 'Atención';
    return role;
};
</script>

<template>
    <Head title="Usuarios y Permisos" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Encabezado Ejecutivo + Resumen de Cuentas -->
            <section class="page-hero page-rise rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
                <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/45"></div>
                <div class="p-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div>
                        <p class="text-xs leading-4 font-semibold uppercase tracking-wider text-gray-500">Administración de Accesos</p>
                        <h1 class="mt-1 text-2xl leading-8 font-semibold text-gray-900 tracking-tight">Usuarios y Permisos</h1>
                        <p class="text-sm leading-5 text-gray-500 mt-1">Alta, administración, suspensión y control de acceso por módulo.</p>
                    </div>

                    <AppButton :href="route('users.create')" variant="primary" class="h-10 active:scale-[0.98] shrink-0">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        Nuevo Usuario
                    </AppButton>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 border-t border-gray-100 bg-gray-50/40">
                    <div class="px-4 sm:px-6 py-4">
                        <span class="text-xs leading-4 font-medium text-gray-500 block">Total Usuarios</span>
                        <span class="mt-1 block text-2xl leading-8 font-bold text-gray-900 tabular-nums">{{ (users || []).length }}</span>
                    </div>
                    <div class="px-4 sm:px-6 py-4">
                        <span class="text-xs leading-4 font-medium text-gray-500 block">Cuentas Activas</span>
                        <span class="mt-1 block text-2xl leading-8 font-bold text-emerald-700 tabular-nums">{{ (users || []).filter((u) => u.activo).length }}</span>
                    </div>
                    <div class="px-4 sm:px-6 py-4">
                        <span class="text-xs leading-4 font-medium text-gray-500 block">Permisos Configurables</span>
                        <span class="mt-1 block text-2xl leading-8 font-bold text-[#465FFF] tabular-nums">{{ totalPermissions }}</span>
                    </div>
                </div>
            </section>

            <!-- TABLA -->
            <div class="bg-white/95 rounded-2xl shadow-theme-sm border border-gray-200/80 overflow-hidden flex flex-col">
                <div class="p-4 sm:p-6 border-b border-gray-100 flex flex-col lg:flex-row justify-between items-stretch lg:items-center gap-4">
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1">
                        <div class="relative w-full sm:max-w-xs">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input
                                v-model="search"
                                type="text"
                                class="w-full pl-10 pr-4 py-2 bg-transparent border border-gray-200 rounded-lg text-sm text-gray-800 placeholder-gray-400 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF] transition-colors"
                                placeholder="Buscar por nombre, correo o apodo..."
                            />
                        </div>

                        <select
                            v-model="roleFilter"
                            class="h-10 rounded-lg border border-gray-200 bg-white pl-4 pr-8 text-sm text-gray-700 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                        >
                            <option value="todos">Todos los roles</option>
                            <option value="administrador">Administrador</option>
                            <option value="vendedor">Vendedor</option>
                            <option value="atencion_al_cliente">Atención</option>
                        </select>

                        <select
                            v-model="statusFilter"
                            class="h-10 rounded-lg border border-gray-200 bg-white pl-4 pr-8 text-sm text-gray-700 focus:border-[#465FFF] focus:ring-1 focus:ring-[#465FFF]"
                        >
                            <option value="todos">Todos los estados</option>
                            <option value="activos">Activos</option>
                            <option value="inactivos">Suspendidos</option>
                        </select>
                    </div>

                    <div class="text-xs text-gray-500 font-medium">
                        Mostrando <span class="font-semibold text-gray-800">{{ filteredUsers.length }}</span> de {{ users.length }} usuarios
                    </div>
                </div>

                <!-- DESKTOP TABLE -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left whitespace-nowrap">
                        <thead class="sticky top-0 z-10 border-b border-gray-200/70 bg-gray-50/90 backdrop-blur-md text-gray-500 text-xs font-medium">
                            <tr>
                                <th class="px-6 py-4">Usuario</th>
                                <th class="px-4 py-4 text-center">Rol</th>
                                <th class="px-4 py-4 text-center">Estado</th>
                                <th class="px-4 py-4 text-center">Permisos</th>
                                <th class="px-4 py-4 text-center">Alertas App</th>
                                <th class="px-4 py-4">Correo</th>
                                <th class="px-6 py-4 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr
                                v-for="user in filteredUsers"
                                :key="user.id"
                                class="hover:bg-gray-50/60 transition-colors"
                                :class="{ 'opacity-65 bg-gray-50/40': !user.activo }"
                            >
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-4">
                                        <div class="h-10 w-9 rounded-full bg-gray-100 flex items-center justify-center border border-gray-200 overflow-hidden shrink-0">
                                            <img v-if="user.foto_path" :src="'/storage/' + user.foto_path" class="h-full w-full object-cover" />
                                            <span v-else class="text-xs font-semibold text-[#465FFF]">{{ user.name.charAt(0) }}</span>
                                        </div>
                                        <div class="flex flex-col">
                                            <span class="font-medium text-gray-800">{{ user.name }}</span>
                                            <span class="text-xs text-gray-500" v-if="user.apodo">@{{ user.apodo }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-4 text-center">
                                    <span :class="getRoleBadge(user.rol)" class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium">
                                        {{ getRoleLabel(user.rol) }}
                                    </span>
                                </td>

                                <td class="px-4 py-4 text-center">
                                    <span
                                        class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium border"
                                        :class="user.activo ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200'"
                                    >
                                        {{ user.activo ? 'Activo' : 'Suspendido' }}
                                    </span>
                                </td>

                                <td class="px-4 py-4 text-center">
                                    <span
                                        v-if="user.rol === 'administrador'"
                                        class="inline-flex items-center px-2 py-1 rounded-md text-xs font-medium bg-purple-50 text-purple-700"
                                    >
                                        Acceso total
                                    </span>
                                    <div v-else class="inline-flex items-center gap-2">
                                        <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-700">
                                            {{ user.permissions_count }} / {{ user.total_permissions }}
                                        </span>
                                        <span
                                            v-if="user.custom_permissions"
                                            class="text-xs leading-4 font-semibold uppercase text-[#465FFF]"
                                        >
                                            Personalizado
                                        </span>
                                    </div>
                                </td>

                                <td class="px-4 py-4 text-center">
                                    <div v-if="user.notify_payment_reminders" class="inline-flex flex-col items-center gap-1">
                                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs leading-4 font-semibold bg-[#ECF3FF] text-[#465FFF] border border-[#465FFF]/20">
                                            Activas (7/3/0d)
                                        </span>
                                        <span
                                            class="text-xs leading-4"
                                            :class="user.push_subscriptions_count > 0 ? 'text-emerald-700 font-medium' : 'text-amber-700'"
                                        >
                                            {{ user.push_subscriptions_count > 0 ? `${user.push_subscriptions_count} disp. vinculado` : 'Falta activar campana' }}
                                        </span>
                                    </div>
                                    <span v-else class="text-xs leading-4 text-gray-500">Desactivadas</span>
                                </td>

                                <td class="px-4 py-4 text-sm text-gray-600">
                                    {{ user.email }}
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            v-if="canEditUser(user)"
                                            :href="route('users.edit', user.id)"
                                            class="inline-flex items-center gap-2 px-2 h-8 rounded-lg border border-gray-200 bg-white text-xs font-medium text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors"
                                            title="Editar usuario y permisos"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                            </svg>
                                            Permisos
                                        </Link>

                                        <button
                                            v-if="canToggleOrDelete(user)"
                                            type="button"
                                            @click="toggleActive(user)"
                                            class="inline-flex items-center px-2 h-8 rounded-lg border text-xs font-medium shadow-theme-xs transition-colors"
                                            :class="user.activo
                                                ? 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100'
                                                : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'"
                                            :title="user.activo ? 'Suspender acceso' : 'Reactivar acceso'"
                                        >
                                            {{ user.activo ? 'Suspender' : 'Activar' }}
                                        </button>

                                        <button
                                            v-if="canToggleOrDelete(user)"
                                            type="button"
                                            @click="deleteUser(user)"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors"
                                            title="Eliminar usuario"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="filteredUsers.length === 0">
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500 text-sm">
                                    No se encontraron usuarios con ese filtro.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- MOBILE CARDS -->
                <div class="md:hidden divide-y divide-gray-100 bg-white">
                    <div
                        v-for="user in filteredUsers"
                        :key="user.id"
                        class="p-4 space-y-4"
                        :class="{ 'opacity-70 bg-gray-50/60': !user.activo }"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-4 min-w-0">
                                <div class="h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center border border-gray-200 overflow-hidden shrink-0">
                                    <img v-if="user.foto_path" :src="'/storage/' + user.foto_path" class="h-full w-full object-cover" />
                                    <span v-else class="text-sm font-semibold text-[#465FFF]">{{ user.name.charAt(0) }}</span>
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-sm font-semibold text-gray-800 truncate">{{ user.name }}</h4>
                                    <p class="text-xs text-gray-500 truncate">{{ user.email }}</p>
                                </div>
                            </div>
                            <span
                                class="inline-flex items-center px-2 py-1 rounded-full text-xs leading-4 font-medium border shrink-0"
                                :class="user.activo ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200'"
                            >
                                {{ user.activo ? 'Activo' : 'Suspendido' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span :class="getRoleBadge(user.rol)" class="inline-flex items-center px-2 py-1 rounded-full font-medium">
                                {{ getRoleLabel(user.rol) }}
                            </span>
                            <span class="px-2 py-1 rounded-md bg-gray-100 text-gray-700 font-medium">
                                {{ user.rol === 'administrador' ? 'Acceso total' : `${user.permissions_count}/${user.total_permissions} permisos` }}
                            </span>
                            <span
                                v-if="user.notify_payment_reminders"
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-full font-medium border"
                                :class="user.push_subscriptions_count > 0
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : 'bg-amber-50 text-amber-700 border-amber-200'"
                            >
                                {{ user.push_subscriptions_count > 0 ? 'Alertas pago · App' : 'Alertas pago · sin disp.' }}
                            </span>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-1">
                            <Link
                                v-if="canEditUser(user)"
                                :href="route('users.edit', user.id)"
                                class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-xs font-medium text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF]"
                            >
                                Editar / Permisos
                            </Link>
                            <button
                                v-if="canToggleOrDelete(user)"
                                type="button"
                                @click="toggleActive(user)"
                                class="px-4 py-2 rounded-lg border text-xs font-medium"
                                :class="user.activo
                                    ? 'border-amber-200 bg-amber-50 text-amber-700'
                                    : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
                            >
                                {{ user.activo ? 'Suspender' : 'Activar' }}
                            </button>
                            <button
                                v-if="canToggleOrDelete(user)"
                                type="button"
                                @click="deleteUser(user)"
                                class="px-4 py-2 rounded-lg border border-red-200 bg-red-50 text-xs font-medium text-red-700"
                            >
                                Eliminar
                            </button>
                        </div>
                    </div>
                    <div v-if="filteredUsers.length === 0" class="p-8 text-center text-sm text-gray-500">
                        No se encontraron usuarios.
                    </div>
                </div>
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
