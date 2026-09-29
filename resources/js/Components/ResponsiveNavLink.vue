<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
    },
});

const classes = computed(() =>
    props.active
        ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-[#0091DA] text-start text-base font-black text-[#0091DA] bg-blue-50 focus:outline-none transition duration-150 ease-in-out uppercase tracking-wider text-[11px]'
        : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-bold text-gray-500 hover:text-gray-800 hover:bg-gray-50 hover:border-gray-300 focus:outline-none transition duration-150 ease-in-out uppercase tracking-wider text-[11px]',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
