<script setup>
import { Link } from '@inertiajs/vue3';
import { Building2 } from 'lucide-vue-next';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
</script>

<template>
    <div class="min-h-screen flex flex-col items-center justify-center bg-clay-50 px-4 relative overflow-hidden">
        <!-- Decorative background elements -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="absolute top-20 left-10 w-72 h-72 bg-brand-blue-100/50 rounded-full blur-3xl" />
            <div class="absolute bottom-20 right-10 w-72 h-72 bg-brand-green-100/50 rounded-full blur-3xl" />
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-96 h-96 bg-brand-blue-50/30 rounded-full blur-3xl" />
        </div>

        <div class="relative flex w-full max-w-md flex-col items-center">
            <!-- Logo -->
            <div class="flex justify-center mb-8">
                <ApplicationLogo :width="220" />
            </div>

            <!-- Brand header -->
            <Link href="/" class="flex items-center gap-3 mb-8 group">
                <div class="clay-avatar-brand-blue h-12 w-12 group-hover:shadow-clay-raised-lg transition-shadow">
                    <Building2 class="h-6 w-6" />
                </div>
                <div class="text-left">
                    <p class="font-bold text-clay-900 text-lg group-hover:text-brand-blue-600 transition-colors">Pratibha Pratiksha</p>
                    <p class="text-sm text-clay-500">Hostel Management System</p>
                </div>
            </Link>

            <!-- Main card -->
            <div class="w-full clay-card-brand border-brand-blue-200 p-8 relative">
                <slot />
            </div>

            <!-- Footer -->
            <p class="mt-6 text-center text-xs text-clay-400">
                © {{ new Date().getFullYear() }} Pratibha Pratiksha. All rights reserved.
            </p>
        </div>
    </div>
</template>