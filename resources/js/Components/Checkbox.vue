<script setup>
import { computed } from 'vue';

const emit = defineEmits(['update:checked']);

const props = defineProps({
    checked: {
        type: [Array, Boolean],
        required: true,
    },
    value: {
        default: null,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const proxyChecked = computed({
    get() {
        return props.checked;
    },
    set(val) {
        emit('update:checked', val);
    },
});
</script>

<template>
    <label class="inline-flex items-center cursor-pointer">
        <input
            type="checkbox"
            :value="value"
            v-model="proxyChecked"
            :disabled="disabled"
            class="clay-checkbox h-4 w-4 rounded border-clay-300 text-brand-blue-600 transition-colors focus-visible-ring"
        />
    </label>
</template>

<style scoped>
.clay-checkbox {
    appearance: none;
    background: linear-gradient(145deg, #ffffff, #f1f5f9);
    border: 2px solid #cbd5e1;
    box-shadow: inset 2px 2px 4px #cbd5e1, inset -2px -2px 4px #ffffff;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

.clay-checkbox:checked {
    background: linear-gradient(135deg, #002375, #4338ca);
    border-color: transparent;
    box-shadow: 2px 2px 4px rgba(0, 35, 117, 0.3), -2px -2px 4px rgba(255, 255, 255, 0.3);
}

.clay-checkbox:checked::after {
    content: '';
    display: block;
    width: 5px;
    height: 9px;
    margin: 1px auto 0;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}

.clay-checkbox:hover:not(:disabled) {
    box-shadow: inset 2px 2px 4px #cbd5e1, inset -2px -2px 4px #ffffff, 0 0 0 2px rgba(0, 35, 117, 0.1);
}

.clay-checkbox:disabled {
    @apply opacity-50 cursor-not-allowed;
}
</style>