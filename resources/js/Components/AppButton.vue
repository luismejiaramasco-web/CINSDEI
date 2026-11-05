<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: String,
    method: {
        type: String,
        default: 'get',
    },
    as: {
        type: String,
        default: 'button',
    },
    variant: {
        type: String,
        default: 'primary', // primary, secondary, danger, success, warning
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    processing: {
        type: Boolean,
        default: false,
    },
    type: {
        type: String,
        default: 'submit',
    }
});

const variantClasses = computed(() => {
    const baseClasses = "inline-flex items-center justify-center px-5 py-2.5 rounded-md font-medium text-sm transition-all duration-200 active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed gap-2 select-none shadow-sm";
    
    const variants = {
        primary: "bg-[#3C50E0] hover:bg-[#3044D6] text-white hover:shadow-md",
        secondary: "bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#1C2434] border border-[#E2E8F0]",
        danger: "bg-[#D34053] hover:bg-[#B93243] text-white hover:shadow-md",
        success: "bg-[#219653] hover:bg-[#1A7943] text-white hover:shadow-md",
        warning: "bg-[#FFA70B] hover:bg-[#E09207] text-white hover:shadow-md",
    };

    return `${baseClasses} ${variants[props.variant] || variants.primary}`;
});
</script>

<template>
    <Link v-if="href" :href="href" :class="variantClasses">
        <slot />
    </Link>

    <button v-else :type="type" :disabled="disabled || processing" :class="variantClasses">
        <span v-if="processing" class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
        <slot />
    </button>
</template>
