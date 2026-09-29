<script setup>
import { onMounted, onUnmounted, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: '2xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
    // 'success' (verde/azul), 'danger' (rojo), 'info' (azul)
    type: {
        type: String,
        default: 'info', 
    },
    title: {
        type: String,
        default: null
    },
    raw: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['close']);

const close = () => {
    if (props.closeable) {
        emit('close');
    }
};

// Cierra con la tecla ESC
const closeOnEscape = (e) => {
    if (e.key === 'Escape' && props.show) close();
};

onMounted(() => document.addEventListener('keydown', closeOnEscape));
onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);
    document.body.style.overflow = ''; // Limpiar al desmontar por seguridad
});

// Bloquea el scroll del body cuando el modal está abierto
watch(
    () => props.show,
    (show) => {
        if (show) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    }
);

// Clases dinámicas según el tipo
const headerColor = {
    success: 'bg-[#0091DA]', // O tu verde #388E3C
    danger: 'bg-[#E30613]',
    info: 'bg-[#0091DA]',
    warning: 'bg-[#FFC20E]'
};
const iconColor = {
    success: 'text-[#0091DA] bg-blue-50 border-blue-100',
    danger: 'text-[#E30613] bg-red-50 border-red-100',
    info: 'text-[#0091DA] bg-blue-50 border-blue-100',
    warning: 'text-[#FFC20E] bg-yellow-50 border-yellow-100',
};

const maxWidthClass = {
    'sm': 'sm:max-w-sm',
    'md': 'sm:max-w-md',
    'lg': 'sm:max-w-lg',
    'xl': 'sm:max-w-xl',
    '2xl': 'sm:max-w-2xl',
    '3xl': 'sm:max-w-3xl',
    '4xl': 'sm:max-w-4xl',
    '5xl': 'sm:max-w-5xl',
    '6xl': 'sm:max-w-6xl',
    '7xl': 'sm:max-w-7xl',
    'full': 'sm:max-w-full',
}[props.maxWidth] || 'sm:max-w-lg';
</script>

<template>
    <Teleport to="body">
        <transition leave-active-class="duration-200">
            <div v-show="show" class="fixed inset-0 overflow-y-auto px-4 py-6 sm:px-0 z-[60] flex items-center justify-center font-sans transition-all duration-300">
                
                <transition
                    enter-active-class="ease-out duration-300"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="ease-in duration-200"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div v-show="show" class="fixed inset-0 transform transition-all" @click="close">
                        <div class="absolute inset-0 bg-slate-900/80 backdrop-blur-md" />
                    </div>
                </transition>

                <transition
                    enter-active-class="ease-out duration-300"
                    enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                    leave-active-class="ease-in duration-200"
                    leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                    leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                >
                    <div v-show="show" class="mb-6 bg-white rounded-2xl overflow-hidden shadow-2xl transform transition-all sm:w-full sm:mx-auto border border-gray-200"
                        :class="maxWidthClass">
                        
                        <!-- MODO NORMAL CON DECORACIÓN -->
                        <template v-if="!raw">
                            <div class="h-2 w-full absolute top-0 left-0 z-10" :class="headerColor[type] || headerColor.info"></div>

                            <div class="p-6 sm:p-10 text-center relative z-20">
                                <div v-if="title" class="mx-auto flex items-center justify-center h-20 w-20 rounded-full border-4 mb-6 shadow-md transition-colors"
                                    :class="iconColor[type] || iconColor.info">
                                    <slot name="icon">
                                        <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </slot>
                                </div>

                                <h3 v-if="title" class="text-2xl font-black text-slate-900 mb-3 tracking-tighter uppercase transition-colors">
                                    {{ title }}
                                </h3>

                                <div class="text-xs sm:text-sm text-gray-500 mb-8 font-black uppercase tracking-wide leading-relaxed transition-colors">
                                    <slot />
                                </div>

                                <div class="flex flex-col gap-3">
                                    <slot name="footer" />
                                </div>
                            </div>
                        </template>

                        <!-- MODO RAW PARA CONTENIDO TOTALMENTE PERSONALIZADO -->
                        <template v-else>
                            <slot />
                        </template>
                    </div>
                </transition>
            </div>
        </transition>
    </Teleport>
</template>