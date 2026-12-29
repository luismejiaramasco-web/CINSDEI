<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    modules: { type: Array, default: () => [] },
    role: { type: String, default: 'vendedor' },
    roleDefaults: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['update:modelValue']);

const isAdmin = computed(() => props.role === 'administrador');

const allKeys = computed(() =>
    props.modules.flatMap((m) => m.permissions.map((p) => p.key))
);

const selectedSet = computed(() => new Set(props.modelValue || []));

const toggleOne = (key) => {
    const next = new Set(selectedSet.value);
    if (next.has(key)) next.delete(key);
    else next.add(key);
    emit('update:modelValue', Array.from(next));
};

const isModuleAllSelected = (mod) =>
    mod.permissions.length > 0 && mod.permissions.every((p) => selectedSet.value.has(p.key));

const moduleSelectedCount = (mod) =>
    mod.permissions.filter((p) => selectedSet.value.has(p.key)).length;

const toggleModule = (mod) => {
    const next = new Set(selectedSet.value);
    const allOn = isModuleAllSelected(mod);
    mod.permissions.forEach((p) => {
        if (allOn) next.delete(p.key);
        else next.add(p.key);
    });
    emit('update:modelValue', Array.from(next));
};

const selectAll = () => emit('update:modelValue', [...allKeys.value]);
const clearAll = () => emit('update:modelValue', []);
const applyRoleDefaults = () => {
    const defaults = props.roleDefaults?.[props.role] || [];
    emit('update:modelValue', [...defaults]);
};
</script>

<template>
    <div class="pt-2 space-y-4">
        <div class="border-b border-gray-100 pb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Accesos y Restricciones por Módulo
                </h3>
                <p class="text-xs text-gray-500 mt-1">
                    Activa o bloquea exactamente qué módulos y funciones puede usar este colaborador.
                </p>
            </div>

            <div v-if="!isAdmin" class="flex flex-wrap items-center gap-2">
                <span class="text-xs leading-4 font-semibold text-gray-700 bg-gray-100 px-2 py-1 rounded-md tabular-nums">
                    {{ selectedSet.size }} / {{ allKeys.length }} activos
                </span>
                <button
                    type="button"
                    @click="selectAll"
                    class="px-2 py-1 text-xs font-medium rounded-md border border-gray-200 bg-white text-gray-700 hover:bg-gray-50"
                >
                    Todo
                </button>
                <button
                    type="button"
                    @click="clearAll"
                    class="px-2 py-1 text-xs font-medium rounded-md border border-gray-200 bg-white text-gray-700 hover:bg-gray-50"
                >
                    Ninguno
                </button>
                <button
                    type="button"
                    @click="applyRoleDefaults"
                    class="px-2 py-1 text-xs font-medium rounded-md border border-blue-200 bg-blue-50 text-[#465FFF] hover:bg-blue-100"
                >
                    Predeterminados del rol
                </button>
            </div>
        </div>

        <div
            v-if="isAdmin"
            class="rounded-xl border border-purple-200 bg-purple-50/70 p-4 text-sm text-purple-900"
        >
            <p class="font-semibold">Acceso completo automático</p>
            <p class="text-xs text-purple-700 mt-1">
                Los usuarios con rol Administrador tienen acceso sin restricciones a todos los módulos y funciones del sistema. Si deseas restringir módulos específicos, asigna el rol Vendedor o Atención al Afiliado.
            </p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="mod in modules"
                :key="mod.key"
                class="rounded-xl border border-gray-200 bg-gray-50/50 overflow-hidden"
            >
                <div class="px-4 py-2 bg-white border-b border-gray-200 flex items-center justify-between gap-2">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            :checked="isModuleAllSelected(mod)"
                            @change="toggleModule(mod)"
                            class="h-4 w-4 rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]"
                        />
                        <span class="text-sm font-semibold text-gray-800">{{ mod.label }}</span>
                    </label>
                    <span class="text-xs leading-4 font-medium text-gray-500 tabular-nums">
                        {{ moduleSelectedCount(mod) }}/{{ mod.permissions.length }}
                    </span>
                </div>

                <div class="p-4 space-y-2">
                    <label
                        v-for="perm in mod.permissions"
                        :key="perm.key"
                        class="flex items-start gap-2 px-2 py-2 rounded-lg hover:bg-white cursor-pointer select-none transition-colors"
                    >
                        <input
                            type="checkbox"
                            :checked="selectedSet.has(perm.key)"
                            @change="toggleOne(perm.key)"
                            class="mt-1 h-4 w-4 rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF]"
                        />
                        <span class="text-xs font-medium text-gray-700 leading-snug">{{ perm.label }}</span>
                    </label>
                </div>
            </div>
        </div>
    </div>
</template>
