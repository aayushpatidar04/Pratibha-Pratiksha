<script setup>
import Checkbox from "@/Components/Checkbox.vue";
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";

const props = defineProps({
    canResetPassword: Boolean,
    status: String,
    auth: {
        type: Object,
        default: () => ({
            resident: null,
        }),
    },
});

const form = useForm({
    email: "",
    password: "",
    remember: false,
});

const submit = () => {
    form.post("/login", {
        onFinish: () => form.reset("password"),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Log in" />

        <!-- Resident already authenticated -->
        <template v-if="props.auth?.resident">
            <div class="text-center clay-card-brand p-8 border-brand-green-200">
                <h1 class="mb-1 text-xl font-bold text-clay-900">Welcome back</h1>
                <p class="mb-6 text-sm text-clay-600">You are already logged in as a resident.</p>
                <Link :href="route('resident.dashboard')" class="clay-btn-primary w-full justify-center">
                    Open Resident Dashboard
                </Link>
            </div>
        </template>

        <!-- Normal login -->
        <template v-else>
            <h1 class="mb-1 text-xl font-bold text-clay-900">Welcome back</h1>
            <p class="mb-6 text-sm text-clay-600">Sign in to manage your hostel dashboard</p>

            <div v-if="status" class="mb-4 clay-card-brand p-3 border-brand-green-200 text-sm font-medium text-brand-green-800">{{ status }}</div>

            <form @submit.prevent="submit" class="space-y-5">
                <div>
                    <InputLabel for="email" value="Email" />
                    <TextInput
                        id="email"
                        type="email"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                        :error="form.errors.email"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <div>
                    <InputLabel for="password" value="Password" />
                    <TextInput
                        id="password"
                        type="password"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        :error="form.errors.password"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm text-clay-600">
                        <Checkbox v-model:checked="form.remember" />
                        Remember me
                    </label>

                    <Link v-if="canResetPassword" href="/forgot-password" class="text-sm text-brand-blue-600 hover:text-brand-blue-700 transition-colors">Forgot password?</Link>
                </div>

                <PrimaryButton class="w-full justify-center" :disabled="form.processing" variant="primary" size="lg" type="submit" :loading="form.processing">
                    Log in
                </PrimaryButton>

                <p class="text-center text-sm text-clay-600">Don't have an account? <Link href="/register" class="text-brand-blue-600 hover:text-brand-blue-700 transition-colors">Register</Link></p>
                <p class="text-center text-sm text-clay-600"><Link href="/resident/login" class="text-brand-blue-600 hover:text-brand-blue-700 transition-colors">Login as a Resident</Link></p>
            </form>
        </template>
    </GuestLayout>
</template>