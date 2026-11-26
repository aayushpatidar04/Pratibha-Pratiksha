<script setup>
defineProps({
    color: {
        type: String,
        default: 'gray',
    },
    variant: {
        type: String,
        default: 'soft', // soft, clay, outline
    },
    size: {
        type: String,
        default: 'md', // sm, md, lg
    },
});

const colorMap = {
    gray: { soft: 'bg-clay-100 text-clay-700 border-clay-200', clay: 'clay-badge-clay-gray', outline: 'border-clay-300 text-clay-700 bg-transparent' },
    green: { soft: 'bg-brand-green-100 text-brand-green-800 border-brand-green-200', clay: 'clay-badge-green', outline: 'border-brand-green-300 text-brand-green-700 bg-transparent' },
    red: { soft: 'bg-red-100 text-red-800 border-red-200', clay: 'clay-badge-red', outline: 'border-red-300 text-red-700 bg-transparent' },
    amber: { soft: 'bg-amber-100 text-amber-800 border-amber-200', clay: 'clay-badge-amber', outline: 'border-amber-300 text-amber-700 bg-transparent' },
    blue: { soft: 'bg-brand-blue-100 text-brand-blue-800 border-brand-blue-200', clay: 'clay-badge-blue', outline: 'border-brand-blue-300 text-brand-blue-700 bg-transparent' },
    pink: { soft: 'bg-pink-100 text-pink-800 border-pink-200', clay: 'clay-badge-pink', outline: 'border-pink-300 text-pink-700 bg-transparent' },
    purple: { soft: 'bg-purple-100 text-purple-800 border-purple-200', clay: 'clay-badge-purple', outline: 'border-purple-300 text-purple-700 bg-transparent' },
    indigo: { soft: 'bg-indigo-100 text-indigo-800 border-indigo-200', clay: 'clay-badge-indigo', outline: 'border-indigo-300 text-indigo-700 bg-transparent' },
    teal: { soft: 'bg-teal-100 text-teal-800 border-teal-200', clay: 'clay-badge-teal', outline: 'border-teal-300 text-teal-700 bg-transparent' },
};

const sizeClasses = {
    sm: 'px-2 py-0.5 text-[10px]',
    md: 'px-2.5 py-0.5 text-xs',
    lg: 'px-3 py-1 text-sm',
};
</script>

<template>
    <span
        class="inline-flex items-center font-semibold rounded-full capitalize transition-all duration-200"
        :class="[sizeClasses[size], colorMap[color]?.[variant] || colorMap.gray.soft]"
    >
        <slot />
    </span>
</template>

<style scoped>
.clay-badge-clay-gray {
    @apply clay-badge bg-clay-100 text-clay-700 border-clay-200;
}
.clay-badge-pink {
    @apply clay-badge bg-pink-100 text-pink-800 border-pink-200;
}
.clay-badge-purple {
    @apply clay-badge bg-purple-100 text-purple-800 border-purple-200;
}
.clay-badge-teal {
    @apply clay-badge bg-teal-100 text-teal-800 border-teal-200;
}
</style>