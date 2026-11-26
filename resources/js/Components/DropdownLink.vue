<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: { type: String, required: true },
    dangerous: { type: Boolean, default: false },
});
</script>

<template>
    <Link
        :href="href"
        class="block w-full px-4 py-2.5 text-sm text-clay-700 transition-colors hover:bg-clay-50 hover:text-clay-900"
        :class="dangerous ? 'text-red-600 hover:bg-red-50' : ''"
    >
        <slot />
    </Link>
</template>