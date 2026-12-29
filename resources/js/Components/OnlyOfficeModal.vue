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

const modalRootRef = ref(null);
const loading = ref(false);
const errorMessage = ref('');
const docTitle = ref('');
const canEdit = ref(true);
const hasUnsavedChanges = ref(false);
const isFullscreen = ref(false);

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

const toggleFullscreen = async () => {
    try {
        if (!document.fullscreenElement && modalRootRef.value?.requestFullscreen) {
            await modalRootRef.value.requestFullscreen();
        } else if (document.fullscreenElement && document.exitFullscreen) {
            await document.exitFullscreen();
        }
    } catch {
        // Ignorar si el navegador restringe pantalla completa
    }
};

const onFullscreenChange = () => {
    isFullscreen.value = Boolean(document.fullscreenElement);
};

const mountEditor = async () => {
    if (!props.configUrl) return;
    destroyEditor();
    loading.value = true;
    errorMessage.value = '';
    hasUnsavedChanges.value = false;
    docTitle.value = props.fallbackTitle;

    try {
        const isMobile = window.innerWidth < 768;
        const sep = props.configUrl.includes('?') ? '&' : '?';
        const url = `${props.configUrl}${sep}theme=${isDark.value ? 'dark' : 'light'}&device=${isMobile ? 'mobile' : 'desktop'}`;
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
                onDocumentStateChange: (evt) => {
                    hasUnsavedChanges.value = Boolean(evt?.data);
                },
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
    if (document.fullscreenElement && document.exitFullscreen) {
        document.exitFullscreen().catch(() => {});
    }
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
            document.addEventListener('fullscreenchange', onFullscreenChange);
            mountEditor();
        } else {
            destroyEditor();
            document.body.style.overflow = '';
            window.removeEventListener('keydown', onKeydown);
            document.removeEventListener('fullscreenchange', onFullscreenChange);
        }
    }
);

onBeforeUnmount(() => {
    destroyEditor();
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKeydown);
    document.removeEventListener('fullscreenchange', onFullscreenChange);
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            ref="modalRootRef"
            class="fixed inset-0 z-[95] flex flex-col"
            :class="isDark ? 'bg-[#121214] text-[#F2F3F5]' : 'bg-gray-100 text-gray-900'"
        >
            <!-- Barra superior minimalista (sincronizada con tema claro/oscuro) -->
            <header
                class="flex items-center justify-between gap-2 px-3 sm:px-4 h-12 border-b shrink-0 pt-safe pl-safe pr-safe"
                :class="isDark ? 'bg-[#1A1B1E] border-[#27292E]' : 'bg-white border-gray-200'"
            >
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex h-7 px-2 shrink-0 items-center justify-center rounded-md bg-[#3D52C4] text-[11px] font-bold tracking-wide text-white">
                        WORD
                    </span>
                    <h3 class="text-xs sm:text-sm font-semibold truncate" :title="docTitle">{{ docTitle }}</h3>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span
                        v-if="!loading && !errorMessage && canEdit"
                        class="hidden sm:inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium transition-colors"
                        :class="hasUnsavedChanges
                            ? (isDark ? 'bg-amber-500/15 border-amber-500/30 text-amber-300' : 'bg-amber-50 border-amber-200 text-amber-700')
                            : (isDark ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300' : 'bg-emerald-50 border-emerald-200 text-emerald-700')"
                    >
                        <span class="size-1.5 rounded-full" :class="hasUnsavedChanges ? 'bg-amber-400 animate-pulse' : 'bg-emerald-400'"></span>
                        {{ hasUnsavedChanges ? 'Editando · Ctrl+S para guardar' : 'Guardado en CINSDEI' }}
                    </span>

                    <button
                        type="button"
                        @click="toggleFullscreen"
                        :title="isFullscreen ? 'Salir de pantalla completa' : 'Pantalla completa'"
                        class="hidden sm:inline-flex h-8 w-8 items-center justify-center rounded-lg border transition-colors"
                        :class="isDark
                            ? 'border-[#363840] bg-[#232428] text-[#C5C7CE] hover:bg-[#2C2E33] hover:text-white'
                            : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50 hover:text-gray-900'"
                    >
                        <svg v-if="!isFullscreen" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5v-4m0 4h-4m4 0l-5-5" />
                        </svg>
                        <svg v-else class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        @click="handleClose"
                        class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-[#3D52C4] px-3 text-xs font-semibold text-white hover:bg-[#4D63D9] transition-colors"
                    >
                        Listo · Cerrar
                    </button>
                </div>
            </header>

            <!-- Cuerpo del editor ocupando 100% del espacio restante -->
            <div class="relative flex-1 w-full min-h-0" :class="isDark ? 'bg-[#121214]' : 'bg-gray-100'">
                <div
                    v-if="loading"
                    class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-3"
                    :class="isDark ? 'bg-[#121214]' : 'bg-gray-50'"
                >
                    <div class="h-8 w-8 animate-spin rounded-full border-2 border-[#363840] border-t-[#465FFF]"></div>
                    <p class="text-xs font-medium" :class="isDark ? 'text-[#C5C7CE]' : 'text-gray-600'">Abriendo documento en editor Word...</p>
                </div>

                <div
                    v-if="errorMessage"
                    class="absolute inset-0 z-20 flex items-center justify-center p-6"
                    :class="isDark ? 'bg-[#121214]' : 'bg-gray-50'"
                >
                    <div
                        class="w-full max-w-md rounded-2xl border p-6 space-y-4 text-center"
                        :class="isDark ? 'border-[#27292E] bg-[#1A1B1E]' : 'border-gray-200 bg-white shadow-theme-md'"
                    >
                        <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-rose-500/15 text-rose-400">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold">No se pudo abrir el editor Word</h4>
                            <p class="mt-1.5 text-xs leading-5" :class="isDark ? 'text-[#94A3B8]' : 'text-gray-600'">{{ errorMessage }}</p>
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
                                class="inline-flex h-9 items-center rounded-lg border px-4 text-xs font-semibold transition-colors"
                                :class="isDark ? 'border-[#363840] bg-[#232428] text-[#E4E5E9] hover:bg-[#2C2E33]' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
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
