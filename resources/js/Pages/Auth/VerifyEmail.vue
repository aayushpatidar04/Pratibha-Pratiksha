<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: { type: String },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <GuestLayout>
        <Head title="Email Verification" />

        <div class="mb-4 clay-card-brand p-4 border-brand-blue-200 text-sm text-clay-600">
            Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn't receive the email, we will gladly send you another.
        </div>

        <div v-if="verificationLinkSent" class="mb-4 clay-card-brand p-3 border-brand-green-200 text-sm font-medium text-brand-green-800">
            A new verification link has been sent to the email address you provided during registration.
        </div>

        <form @submit.prevent="submit">
            <div class="mt-4 flex items-center justify-between gap-3">
                <PrimaryButton type="submit" :disabled="form.processing" variant="primary" size="lg">Resend Verification Email</PrimaryButton>
                <Link :href="route('logout')" method="post" as="button" class="text-sm text-clay-600 hover:text-clay-900 transition-colors underline">Log Out</Link>
            </div>
        </form>
    </GuestLayout>
</template>