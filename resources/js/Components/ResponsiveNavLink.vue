<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: { type: String, required: true },
    active: { type: Boolean },
});
</script>

<template>
    <Link :href="href" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all duration-200 w-full" :class="active ? 'bg-brand-blue-50 text-brand-blue-700 shadow-clay-pressed-sm' : 'text-clay-700 hover:bg-clay-50 hover:text-clay-900'"><slot /></Link>
</template>