<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition duration-150 ease-in-out hover:bg-gray-50 focus:outline-none focus:ring-3 focus:ring-gray-200 active:translate-y-px disabled:opacity-50"
    >
        <slot />
    </button>
</template>
