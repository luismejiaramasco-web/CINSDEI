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
        <label v-if="label" class="block text-sm font-medium text-gray-700 mb-1.5">
            {{ label }}
        </label>

        <div class="relative">
            <input
                ref="input"
                :type="type"
                :class="[
                    'h-11 w-full px-4 py-2.5 bg-white border rounded-lg text-gray-800 text-sm shadow-theme-xs transition-all placeholder:text-gray-400 disabled:opacity-60 disabled:cursor-not-allowed outline-none',
                    error 
                        ? 'border-[#F04438] focus:border-[#F04438] focus:ring-3 focus:ring-[#F04438]/10' 
                        : 'border-gray-300 focus:border-[#465FFF] focus:ring-3 focus:ring-[#465FFF]/10'
                ]"
                :value="modelValue"
                @input="$emit('update:modelValue', $event.target.value)"
                :placeholder="placeholder"
                :disabled="disabled"
            />
            
            <div v-if="error" class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                <svg class="h-5 w-5 text-[#F04438]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <p v-if="error" class="text-xs text-[#F04438] mt-1.5 font-medium animate-fade-in-up">
            {{ error }}
        </p>
    </div>
</template>

<style scoped>
.animate-fade-in-up { animation: fadeInUp 0.2s ease-out forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }
</style>
