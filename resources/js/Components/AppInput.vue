<script setup>
import { onMounted, ref } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        required: false,
    },
    label: {
        type: String,
        default: null,
    },
    error: {
        type: String,
        default: null,
    },
    type: {
        type: String,
        default: 'text',
    },
    placeholder: {
        type: String,
        default: '',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    uppercase: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['update:modelValue']);
const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <div class="w-full">
        <label v-if="label" class="block text-xs font-semibold text-[#1C2434] uppercase tracking-wider mb-2">
            {{ label }}
        </label>

        <div class="relative">
            <input
                ref="input"
                :type="type"
                :class="[
                    'w-full px-4 py-2.5 bg-white border rounded-md text-[#1C2434] text-sm font-normal focus:ring-2 focus:ring-offset-0 transition-all placeholder-[#8A99AD] disabled:opacity-60 disabled:cursor-not-allowed shadow-sm',
                    error 
                        ? 'border-[#D34053] focus:border-[#D34053] focus:ring-[#D34053]/20' 
                        : 'border-[#E2E8F0] focus:border-[#3C50E0] focus:ring-[#3C50E0]/20'
                ]"
                :value="modelValue"
                @input="$emit('update:modelValue', $event.target.value)"
                :placeholder="placeholder"
                :disabled="disabled"
            />
            
            <div v-if="error" class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                <svg class="h-5 w-5 text-[#D34053]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <p v-if="error" class="text-xs text-[#D34053] mt-1.5 font-medium animate-fade-in-up">
            {{ error }}
        </p>
    </div>
</template>

<style scoped>
.animate-fade-in-up { animation: fadeInUp 0.2s ease-out forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }
</style>