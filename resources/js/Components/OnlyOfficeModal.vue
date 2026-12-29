<script setup>
import { ref, watch, onBeforeUnmount, nextTick } from 'vue';
import { useTheme } from '@/composables/useTheme';

const props = defineProps({
    show: { type: Boolean, default: false },
    configUrl: { type: String, default: '' },
    fallbackTitle: { type: String, default: 'Documento Word' },
});

const emit = defineEmits(['close']);
const { isDark } = useTheme();

const loading = ref(false);
const errorMessage = ref('');
const docTitle = ref('');
const canEdit = ref(true);
let editorInstance = null;
let loadedScriptSrc = '';

const loadDocsApiScript = (src) => {
    return new Promise((resolve, reject) => {
        if (window.DocsAPI && loadedScriptSrc === src) {
            resolve();
            return;
        }
        const existing = document.querySelector(`script[data-onlyoffice-src="${src}"]`);
        if (existing) {
            if (window.DocsAPI) {
                loadedScriptSrc = src;
                resolve();
            } else {
                existing.addEventListener('load', () => {
                    loadedScriptSrc = src;
                    resolve();
                }, { once: true });
                existing.addEventListener('error', () => reject(new Error('No se pudo cargar el editor ONLYOFFICE desde ' + src)), { once: true });
            }
            return;
        }
        const script = document.createElement('script');
        script.src = src;
        script.async = true;
        script.dataset.onlyofficeSrc = src;
        script.onload = () => {
            loadedScriptSrc = src;
            resolve();
        };
        script.onerror = () => reject(new Error('No se pudo conectar con el servidor de ONLYOFFICE Docs. Verifica que el contenedor Docker esté activo.'));
        document.head.appendChild(script);
    });
};

const destroyEditor = () => {
    if (editorInstance && typeof editorInstance.destroyEditor === 'function') {
        try {
            editorInstance.destroyEditor();
        } catch {
            // Ignorar si ya fue destruido
        }
    }
    editorInstance = null;
};

const mountEditor = async () => {
    if (!props.configUrl) return;
    destroyEditor();
    loading.value = true;
    errorMessage.value = '';
    docTitle.value = props.fallbackTitle;

    try {
        const sep = props.configUrl.includes('?') ? '&' : '?';
        const url = `${props.configUrl}${sep}theme=${isDark.value ? 'dark' : 'light'}`;
        const { data } = await window.axios.get(url);

        docTitle.value = data.fileName || data.title || props.fallbackTitle;
        canEdit.value = Boolean(data.canEdit);

        await loadDocsApiScript(data.editorScriptUrl);
        await nextTick();

        if (!window.DocsAPI) {
            throw new Error('DocsAPI no respondió correctamente desde ONLYOFFICE.');
        }

        const config = {
            ...data.config,
            width: '100%',
            height: '100%',
            events: {
                onError: (evt) => {
                    const desc = evt?.data?.errorDescription || 'Error interno en el editor ONLYOFFICE.';
                    errorMessage.value = desc;
                },
            },
        };

        editorInstance = new window.DocsAPI.DocEditor('onlyoffice-editor-root', config);
    } catch (err) {
        errorMessage.value = err?.response?.data?.message || err?.message || 'No se pudo abrir el editor de Word.';
    } finally {
        loading.value = false;
    }
};

const handleClose = () => {
    destroyEditor();
    emit('close');
};

const onKeydown = (e) => {
    if (e.key === 'Escape' && props.show && errorMessage.value) {
        handleClose();
    }
};

watch(
    () => [props.show, props.configUrl],
    ([isOpen, url]) => {
        if (isOpen && url) {
            document.body.style.overflow = 'hidden';
            window.addEventListener('keydown', onKeydown);
            mountEditor();
        } else {
            destroyEditor();
            document.body.style.overflow = '';
            window.removeEventListener('keydown', onKeydown);
        }
    }
);

onBeforeUnmount(() => {
    destroyEditor();
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="fixed inset-0 z-[95] flex flex-col bg-[#121214] text-[#F2F3F5]"
        >
            <!-- Barra superior compacta del editor -->
            <header class="flex items-center justify-between gap-3 px-4 py-2.5 bg-[#1A1B1E] border-b border-[#27292E] shrink-0 pt-safe">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#3D52C4] text-xs font-bold text-white">
                        DOCX
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold text-[#F2F3F5] truncate">{{ docTitle }}</h3>
                        <p class="text-[11px] text-[#8F939E] truncate">
                            {{ canEdit ? 'Editor Word integrado · Guardado automático activo (Ctrl+S para guardar al instante)' : 'Modo solo lectura' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span
                        v-if="!loading && !errorMessage && canEdit"
                        class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 px-2.5 py-1 text-[11px] font-medium text-emerald-300"
                    >
                        <span class="size-1.5 rounded-full bg-emerald-400"></span>
                        Conectado a CINSDEI
                    </span>
                    <button
                        type="button"
                        @click="handleClose"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[#363840] bg-[#232428] px-3.5 text-xs font-semibold text-[#F2F3F5] hover:bg-[#2C2E33] transition-colors"
                    >
                        Guardar y cerrar
                    </button>
                </div>
            </header>

            <!-- Cuerpo del editor -->
            <div class="relative flex-1 w-full min-h-0 bg-[#121214]">
                <div v-if="loading" class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-3 bg-[#121214]">
                    <div class="h-8 w-8 animate-spin rounded-full border-2 border-[#363840] border-t-[#465FFF]"></div>
                    <p class="text-xs font-medium text-[#C5C7CE]">Abriendo documento en editor Word...</p>
                </div>

                <div v-if="errorMessage" class="absolute inset-0 z-20 flex items-center justify-center p-6 bg-[#121214]">
                    <div class="w-full max-w-md rounded-2xl border border-[#27292E] bg-[#1A1B1E] p-6 space-y-4 text-center">
                        <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-rose-500/15 text-rose-400">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-[#F2F3F5]">No se pudo abrir el editor Word</h4>
                            <p class="mt-1.5 text-xs leading-5 text-[#94A3B8]">{{ errorMessage }}</p>
                        </div>
                        <div class="flex items-center justify-center gap-2 pt-2">
                            <button
                                type="button"
                                @click="mountEditor"
                                class="inline-flex h-9 items-center rounded-lg bg-[#3D52C4] px-4 text-xs font-semibold text-white hover:bg-[#4D63D9]"
                            >
                                Reintentar
                            </button>
                            <button
                                type="button"
                                @click="handleClose"
                                class="inline-flex h-9 items-center rounded-lg border border-[#363840] bg-[#232428] px-4 text-xs font-semibold text-[#E4E5E9] hover:bg-[#2C2E33]"
                            >
                                Cerrar
                            </button>
                        </div>
                    </div>
                </div>

                <div id="onlyoffice-editor-root" class="h-full w-full"></div>
            </div>
        </div>
    </Teleport>
</template>
