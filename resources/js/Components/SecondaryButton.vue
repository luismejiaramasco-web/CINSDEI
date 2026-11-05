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
        class="inline-flex items-center justify-center rounded-md border border-[#E2E8F0] bg-[#F1F5F9] px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-[#1C2434] shadow-sm transition duration-150 ease-in-out hover:bg-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-[#3C50E0] focus:ring-offset-2 disabled:opacity-25"
    >
        <slot />
    </button>
</template>
