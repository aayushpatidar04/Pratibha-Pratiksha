<script setup>
import { Link } from "@inertiajs/vue3";

defineProps({
    href: {
        type: String,
        default: "#",
    },

    label: {
        type: String,
        required: true,
    },

    active: {
        type: Boolean,
        default: false,
    },

    disabled: {
        type: Boolean,
        default: false,
    },

    badge: {
        type: [Number, String],
        default: null,
    },

    badgeTone: {
        type: String,
        default: "indigo",
    },
});

const badgeClasses = {
    indigo: "clay-badge-indigo",
    blue: "clay-badge-blue",
    amber: "clay-badge-amber",
    red: "clay-badge-red",
    green: "clay-badge-green",
    purple: "clay-badge-purple",
};
</script>

<template>
    <component
        :is="disabled ? 'div' : Link"
        :href="disabled ? undefined : href"
        class="group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all duration-200"
        :class="[
            active
                ? 'bg-brand-blue-50 text-brand-blue-700 shadow-clay-pressed-sm'
                : disabled
                  ? 'cursor-not-allowed text-clay-300'
                  : 'text-clay-600 hover:bg-clay-50 hover:text-clay-900 hover:shadow-clay-raised-sm',
        ]"
    >
        <span
            class="shrink-0 transition-colors"
            :class="
                active
                    ? 'text-brand-blue-600'
                    : 'text-clay-400 group-hover:text-clay-600'
            "
        >
            <slot name="icon" />
        </span>

        <span class="min-w-0 truncate">
            {{ label }}
        </span>

        <span
            v-if="badge !== null && badge !== undefined && Number(badge) > 0"
            class="inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-bold"
            :class="badgeClasses[badgeTone] || badgeClasses.indigo"
        >
            {{ Number(badge) > 99 ? "99+" : badge }}
        </span>

        <span v-else-if="badge === 'active'" class="relative flex h-3 w-3">
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span>
            <span class="relative inline-flex h-3 w-3 rounded-full bg-red-500"></span>
        </span>
    </component>
</template>