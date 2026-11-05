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
    const baseClasses = "inline-flex items-center justify-center px-4 py-2.5 rounded-lg font-medium text-sm transition-all duration-200 active:translate-y-px disabled:opacity-50 disabled:cursor-not-allowed gap-2 select-none shadow-theme-xs";
    
    const variants = {
        primary: "bg-[#465FFF] hover:bg-[#3641F5] text-white hover:shadow-theme-sm",
        secondary: "bg-gray-100 hover:bg-gray-200 text-gray-700 border border-gray-200",
        danger: "bg-[#F04438] hover:bg-[#D92D20] text-white hover:shadow-theme-sm",
        success: "bg-[#12B76A] hover:bg-[#039855] text-white hover:shadow-theme-sm",
        warning: "bg-[#F79009] hover:bg-[#DC6803] text-white hover:shadow-theme-sm",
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
