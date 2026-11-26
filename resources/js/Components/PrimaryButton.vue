<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    variant: {
        type: String,
        default: 'primary', // primary, secondary, danger, outline
    },
    size: {
        type: String,
        default: 'md', // sm, md, lg
    },
    loading: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        :class="buttonClasses"
        class="inline-flex items-center justify-center gap-2 font-semibold transition-all duration-200 ease-clay focus-visible-ring"
    >
        <svg
            v-if="loading"
            class="animate-spin h-4 w-4"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
        >
            <circle
                class="opacity-25"
                cx="12"
                cy="12"
                r="10"
                stroke="currentColor"
                stroke-width="4"
            />
            <path
                class="opacity-75"
                fill="currentColor"
                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
            />
        </svg>
        <slot />
    </button>
</template>

<script>
export default {
    computed: {
        buttonClasses() {
            const base = 'rounded-clay-sm px-5 py-2.5 text-sm';
            const sizes = {
                sm: 'px-3 py-1.5 text-xs',
                md: 'px-5 py-2.5 text-sm',
                lg: 'px-6 py-3 text-base',
            };
            const variants = {
                primary: 'clay-btn-primary',
                secondary: 'clay-btn-secondary',
                danger: 'clay-btn-danger',
                outline: 'clay-btn-outline',
            };
            return `${base} ${sizes[this.size]} ${variants[this.variant] || variants.primary}`;
        },
    },
};
</script>