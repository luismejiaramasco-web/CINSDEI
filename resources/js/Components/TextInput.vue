<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="rounded-md border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm text-[#1C2434] shadow-sm focus:border-[#3C50E0] focus:ring-1 focus:ring-[#3C50E0] outline-none transition-all placeholder-[#8A99AD]"
        v-model="model"
        ref="input"
    />
</template>
