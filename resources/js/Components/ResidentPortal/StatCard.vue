<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        default: '—',
    },
    subtitle: {
        type: String,
        default: '',
    },
    tone: {
        type: String,
        default: 'indigo',
    },
    trend: {
        type: Object,
        default: null,
    },
});

const toneClasses = {
    indigo: { bg: 'bg-brand-blue-50', icon: 'bg-brand-blue-100 text-brand-blue-700', border: 'border-brand-blue-200', text: 'text-brand-blue-700' },
    emerald: { bg: 'bg-brand-green-50', icon: 'bg-brand-green-100 text-brand-green-700', border: 'border-brand-green-200', text: 'text-brand-green-700' },
    amber: { bg: 'bg-amber-50', icon: 'bg-amber-100 text-amber-700', border: 'border-amber-200', text: 'text-amber-700' },
    blue: { bg: 'bg-brand-blue-50', icon: 'bg-brand-blue-100 text-brand-blue-700', border: 'border-brand-blue-200', text: 'text-brand-blue-700' },
    red: { bg: 'bg-red-50', icon: 'bg-red-100 text-red-700', border: 'border-red-200', text: 'text-red-700' },
    purple: { bg: 'bg-purple-50', icon: 'bg-purple-100 text-purple-700', border: 'border-purple-200', text: 'text-purple-700' },
    teal: { bg: 'bg-teal-50', icon: 'bg-teal-100 text-teal-700', border: 'border-teal-200', text: 'text-teal-700' },
};
</script>

<template>
    <div
        class="clay-card-brand p-5 relative overflow-hidden"
        :class="toneClasses[tone]?.border || toneClasses.indigo.border"
    >
        <div class="absolute inset-0 bg-gradient-to-br from-transparent via-white/50 to-transparent" />
        <div class="relative flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <p class="text-xs font-medium uppercase tracking-wide text-clay-500">
                    {{ title }}
                </p>

                <p class="mt-2 truncate text-2xl font-bold text-clay-900">
                    {{ value }}
                </p>

                <p v-if="subtitle" class="mt-1 truncate text-xs text-clay-500">
                    {{ subtitle }}
                </p>

                <div v-if="trend" class="mt-3 flex items-center gap-1.5" :class="trend.up ? 'text-brand-green-600' : 'text-red-600'">
                    <svg class="h-3.5 w-3.5" :class="trend.up ? 'rotate-0' : 'rotate-180'" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V17a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                    </svg>
                    <span class="text-xs font-medium">{{ trend.value }}%</span>
                    <span class="text-xs text-clay-500">vs last period</span>
                </div>
            </div>

            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl"
                :class="toneClasses[tone]?.icon || toneClasses.indigo.icon"
            >
                <slot name="icon" />
            </div>
        </div>
    </div>
</template>