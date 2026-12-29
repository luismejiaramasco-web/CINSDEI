<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    clientId: {
        type: [Number, String],
        required: true,
    },
    credentials: {
        type: Object,
        default: () => ({
            fiel: { has_cer: false, has_key: false, has_password: false, password: null, cer_name: null, key_name: null, valid_to: null },
            csd: { has_cer: false, has_key: false, has_password: false, password: null, cer_name: null, key_name: null, valid_to: null },
        }),
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const forms = {
    fiel: useForm({ cer_file: null, key_file: null, password: '' }),
    csd: useForm({ cer_file: null, key_file: null, password: '' }),
};

const showPassword = ref({ fiel: false, csd: false });
const copiedKey = ref(null);
const cerInputs = ref({});
const keyInputs = ref({});

const items = [
    {
        key: 'fiel',
        title: 'FIEL (e.firma)',
        subtitle: 'Certificado (.cer), llave privada (.key) y contraseña de e.firma del SAT.',
    },
    {
        key: 'csd',
        title: 'CSD (Sellos Digitales)',
        subtitle: 'Certificado (.cer), llave privada (.key) y contraseña para facturación.',
    },
];

const credData = (key) => props.credentials?.[key] || {};

const statusBadge = (key) => {
    const c = credData(key);
    if (c.has_cer && c.has_key && c.has_password) {
        return { label: 'Completa', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
    }
    if (c.has_cer || c.has_key || c.has_password) {
        return { label: 'Incompleta', cls: 'bg-amber-50 text-amber-700 border-amber-200' };
    }
    return { label: 'Sin cargar', cls: 'bg-gray-100 text-gray-500 border-gray-200' };
};

const onFileChange = (key, field, event) => {
    forms[key][field] = event.target.files?.[0] || null;
};

const saveCredential = (key) => {
    const form = forms[key];
    form.post(route('clients.sat-credentials.store', { client: props.clientId, type: key }), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            if (cerInputs.value[key]) cerInputs.value[key].value = '';
            if (keyInputs.value[key]) keyInputs.value[key].value = '';
        },
    });
};

const deleteCredential = (key, title) => {
    if (!confirm(`¿Eliminar los archivos .cer, .key y contraseña de ${title}?`)) {
        return;
    }
    router.delete(route('clients.sat-credentials.destroy', { client: props.clientId, type: key }), {
        preserveScroll: true,
    });
};

const copyPassword = async (key) => {
    const pwd = credData(key).password;
    if (!pwd) return;
    try {
        await navigator.clipboard.writeText(pwd);
        copiedKey.value = key;
        setTimeout(() => {
            if (copiedKey.value === key) copiedKey.value = null;
        }, 2000);
    } catch {
        // Ignorar si el navegador bloquea portapapeles
    }
};
</script>

<template>
    <div class="rounded-2xl border border-gray-200/80 bg-white/95 shadow-theme-sm overflow-hidden">
        <div class="border-b border-gray-100 px-6 py-4">
            <h3 class="text-base leading-6 font-semibold text-gray-900 flex items-center gap-2">
                <svg class="w-4 h-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
                FIEL (e.firma) y Sellos Digitales (CSD)
            </h3>
            <p class="text-xs text-gray-500 mt-1">
                Almacenamiento privado de archivos .cer, .key y contraseñas cifradas del afiliado.
            </p>
        </div>

        <div :class="compact ? 'divide-y divide-gray-100' : 'grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-gray-100'">
            <div
                v-for="item in items"
                :key="item.key"
                class="p-6 space-y-4"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-semibold text-gray-900">{{ item.title }}</h4>
                        <p class="text-xs leading-4 text-gray-500 mt-1">{{ item.subtitle }}</p>
                    </div>
                    <span
                        class="px-2 py-1 rounded-full text-xs leading-4 font-semibold border shrink-0"
                        :class="statusBadge(item.key).cls"
                    >
                        {{ statusBadge(item.key).label }}
                    </span>
                </div>

                <!-- Archivos y contraseña actualmente guardados -->
                <div v-if="credData(item.key).has_cer || credData(item.key).has_key || credData(item.key).has_password" class="border-y border-gray-100 py-4 space-y-2 text-xs">
                    <div v-if="credData(item.key).valid_to" class="flex items-center justify-between text-xs leading-4">
                        <span class="text-gray-500 font-medium">Vigencia (.cer):</span>
                        <span class="font-mono tabular-nums font-semibold text-gray-800">Vence {{ credData(item.key).valid_to }}</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            v-if="credData(item.key).has_cer"
                            :href="route('clients.sat-credentials.download', { client: clientId, type: item.key, fileKind: 'cer' })"
                            class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-[#ECF3FF] text-[#465FFF] font-semibold text-xs leading-4 hover:bg-[#DDE9FF]"
                            :title="credData(item.key).cer_name || 'Descargar .cer'"
                        >
                            Descargar .cer
                        </a>
                        <span v-else class="px-2 py-1 rounded-lg bg-gray-100 text-gray-500 text-xs leading-4">Falta .cer</span>

                        <a
                            v-if="credData(item.key).has_key"
                            :href="route('clients.sat-credentials.download', { client: clientId, type: item.key, fileKind: 'key' })"
                            class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-[#ECF3FF] text-[#465FFF] font-semibold text-xs leading-4 hover:bg-[#DDE9FF]"
                            :title="credData(item.key).key_name || 'Descargar .key'"
                        >
                            Descargar .key
                        </a>
                        <span v-else class="px-2 py-1 rounded-lg bg-gray-100 text-gray-500 text-xs leading-4">Falta .key</span>
                    </div>

                    <div v-if="credData(item.key).has_password" class="flex items-center justify-between gap-2 pt-2 border-t border-gray-100">
                        <div class="min-w-0">
                            <span class="text-xs leading-4 uppercase tracking-wider text-gray-500 font-semibold block">Contraseña guardada</span>
                            <span class="font-mono tabular-nums text-xs text-gray-800 break-all">
                                {{ showPassword[item.key] ? credData(item.key).password : '••••••••••••' }}
                            </span>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                @click="showPassword[item.key] = !showPassword[item.key]"
                                class="px-2 py-1 rounded-md border border-gray-200 bg-gray-50 text-xs leading-4 font-semibold text-gray-700 hover:bg-gray-100"
                            >
                                {{ showPassword[item.key] ? 'Ocultar' : 'Ver' }}
                            </button>
                            <button
                                type="button"
                                @click="copyPassword(item.key)"
                                class="px-2 py-1 rounded-md border border-gray-200 bg-gray-50 text-xs leading-4 font-semibold text-[#465FFF] hover:bg-[#ECF3FF]"
                            >
                                {{ copiedKey === item.key ? 'Copiada' : 'Copiar' }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Errores de validación -->
                <div v-if="Object.keys(forms[item.key].errors).length" class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-2 text-xs leading-4 text-rose-700 space-y-1">
                    <div v-for="(err, field) in forms[item.key].errors" :key="field">{{ err }}</div>
                </div>

                <!-- Carga / Reemplazo -->
                <div class="space-y-2 pt-1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs leading-4 font-semibold text-gray-600 mb-1">Certificado (.cer)</label>
                            <input
                                :ref="(el) => (cerInputs[item.key] = el)"
                                type="file"
                                accept=".cer"
                                @change="onFileChange(item.key, 'cer_file', $event)"
                                class="block w-full text-xs leading-4 text-gray-600 file:mr-2 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-white file:text-gray-700 hover:file:bg-gray-100 border border-gray-300 rounded-lg bg-white p-1 cursor-pointer"
                            />
                        </div>
                        <div>
                            <label class="block text-xs leading-4 font-semibold text-gray-600 mb-1">Llave Privada (.key)</label>
                            <input
                                :ref="(el) => (keyInputs[item.key] = el)"
                                type="file"
                                accept=".key"
                                @change="onFileChange(item.key, 'key_file', $event)"
                                class="block w-full text-xs leading-4 text-gray-600 file:mr-2 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-white file:text-gray-700 hover:file:bg-gray-100 border border-gray-300 rounded-lg bg-white p-1 cursor-pointer"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs leading-4 font-semibold text-gray-600 mb-1">Contraseña</label>
                        <input
                            v-model="forms[item.key].password"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="credData(item.key).has_password ? 'Dejar vacío para conservar actual' : 'Escribe la contraseña de la llave .key'"
                            class="w-full h-10 rounded-lg border border-gray-300 bg-white px-4 text-xs text-gray-800 focus:border-[#465FFF] focus:outline-none focus:ring-2 focus:ring-[#465FFF]/15"
                        />
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        <button
                            v-if="credData(item.key).has_cer || credData(item.key).has_key || credData(item.key).has_password"
                            type="button"
                            @click="deleteCredential(item.key, item.title)"
                            class="text-xs leading-4 font-semibold text-rose-600 hover:underline"
                        >
                            Eliminar {{ item.key.toUpperCase() }}
                        </button>
                        <span v-else></span>

                        <button
                            type="button"
                            :disabled="forms[item.key].processing"
                            @click="saveCredential(item.key)"
                            class="inline-flex items-center gap-2 rounded-lg bg-[#465FFF] px-4 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50"
                        >
                            {{ forms[item.key].processing ? 'Guardando...' : `Guardar ${item.key.toUpperCase()}` }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
