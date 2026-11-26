<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineProps({ status: String });
const form = useForm({ email: '' });
const submit = () => form.post('/forgot-password');
</script>

<template>
    <GuestLayout>
        <Head title="Forgot Password" />
        <h1 class="mb-2 text-xl font-bold text-clay-900">Forgot your password?</h1>
        <p class="mb-6 text-sm text-clay-600">We'll email you a link to reset it.</p>

        <div v-if="status" class="mb-4 clay-card-brand p-3 border-brand-green-200 text-sm font-medium text-brand-green-800">{{ status }}</div>

        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" v-model="form.email" required autofocus :error="form.errors.email" />
                <InputError :message="form.errors.email" />
            </div>
            <PrimaryButton type="submit" class="w-full justify-center" :disabled="form.processing" variant="primary" size="lg">Email Password Reset Link</PrimaryButton>
        </form>
    </GuestLayout>
</template>