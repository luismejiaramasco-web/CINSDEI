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
    const baseClasses = "flex items-center justify-center px-6 py-3 rounded-xl font-bold text-sm transition-all duration-300 transform active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed gap-2";
    
    const variants = {
        primary: "bg-[#0091DA] hover:bg-[#007BB8] text-white shadow-lg shadow-blue-500/20",
        secondary: "bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200",
        danger: "bg-[#E30613] hover:bg-[#C20510] text-white shadow-lg shadow-red-500/20",
        success: "bg-[#84BD00] hover:bg-[#6D9B00] text-white shadow-lg shadow-green-500/20",
        warning: "bg-[#FFC20E] hover:bg-[#E5AF0D] text-white shadow-lg shadow-yellow-500/20",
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