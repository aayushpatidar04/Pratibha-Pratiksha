<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: [String, Number, null],
    required: false,
});

const props = defineProps({
    id: {
        type: String,
        required: false,
    },
    type: {
        type: String,
        default: 'text',
    },
    placeholder: {
        type: String,
        default: '',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    required: {
        type: Boolean,
        default: false,
    },
    autocomplete: {
        type: String,
        default: 'off',
    },
    autofocus: {
        type: Boolean,
        default: false,
    },
    readonly: {
        type: Boolean,
        default: false,
    },
    error: {
        type: String,
        default: '',
    },
    success: {
        type: Boolean,
        default: false,
    },
    icon: {
        type: String,
        default: '',
    },
});

const input = ref(null);

onMounted(() => {
    if (input.value && props.autofocus) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <div class="relative">
        <input
            ref="input"
            :id="id"
            :type="type"
            :placeholder="placeholder"
            :disabled="disabled"
            :required="required"
            :autocomplete="autocomplete"
            :readonly="readonly"
            :class="inputClasses"
            v-model="model"
            class="clay-input"
        />
        <template v-if="icon">
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                <component :is="icon" class="h-5 w-5 text-clay-400" />
            </div>
        </template>
    </div>
</template>

<script>
export default {
    computed: {
        inputClasses() {
            const classes = [];
            if (this.error) {
                classes.push('border-red-400 focus:border-red-500 focus:ring-red-500/20');
            } else if (this.success) {
                classes.push('border-emerald-400 focus:border-emerald-500 focus:ring-emerald-500/20');
            }
            if (this.icon) {
                classes.push('pr-10');
            }
            return classes.join(' ');
        },
    },
};
</script>