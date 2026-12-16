<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import {
    ArrowRight,
    CheckCircle2,
    ClipboardCheck,
    Eye,
    Search,
} from "lucide-vue-next";
import { onBeforeUnmount, ref, watch } from "vue";

const props = defineProps({
    requests: Object,
    filters: Object,
    stats: Object,
});

const search = ref(props.filters.search || "");
const status = ref(props.filters.status || "");

let timer = null;

let convertTimer = null;

const convertToHindi = () => {
    clearTimeout(convertTimer);

    convertTimer = setTimeout(async () => {
        const textToConvert = search.value.trim();

        if (!textToConvert) {
            return;
        }

        const parts = textToConvert.split(",");

        const convertedParts = await Promise.all(
            parts.map(async (part) => {
                const trimmedPart = part.trim();

                if (
                    !trimmedPart ||
                    /^\d+$/.test(trimmedPart) ||
                    !/[a-zA-Z]/.test(trimmedPart)
                ) {
                    return part;
                }

                try {
                    const response = await fetch(
                        `https://inputtools.google.com/request?text=${encodeURIComponent(
                            trimmedPart,
                        )}&itc=hi-t-i0-und&num=5&cp=0&cs=1&ie=utf-8&oe=utf-8&app=test`,
                    );

                    const data = await response.json();

                    if (data?.[0] === "SUCCESS") {
                        const hindi = data?.[1]?.[0]?.[1]?.[0];

                        if (hindi) {
                            return hindi;
                        }
                    }
                } catch (error) {
                    console.error("Hindi conversion failed:", error);
                }

                return part;
            }),
        );

        if (search.value.trim() !== textToConvert) {
            return;
        }

        search.value = convertedParts
            .map((part) => part.trim())
            .filter(Boolean)
            .join(", ");
    }, 300);
};

onBeforeUnmount(() => {
    clearTimeout(timer);
    clearTimeout(convertTimer);
});

watch([search, status], () => {
    clearTimeout(timer);

    timer = setTimeout(() => {
        router.get(
            route(
                "warden-checkout-inspections.index",
            ),
            {
                search:
                    search.value || undefined,

                status:
                    status.value || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }, 350);
});

const label = (value) =>
    String(value || "")
        .replaceAll("_", " ")
        .replace(/\b\w/g, (character) =>
            character.toUpperCase(),
        );

const formatDate = (value) => {
    if (!value) return "—";

    return new Intl.DateTimeFormat(
        "en-IN",
        {
            day: "2-digit",
            month: "short",
            year: "numeric",
        },
    ).format(
        new Date(
            `${String(value).slice(0, 10)}T00:00:00`,
        ),
    );
};

const money = (value) =>
    Number(value || 0).toLocaleString(
        "en-IN",
        {
            style: "currency",
            currency: "INR",
        },
    );
</script>

<template>
    <Head title="Checkout Inspections" />

    <AuthenticatedLayout>
        <template #header>
            Checkout Inspections
        </template>

        <div class="space-y-6">
            <section class="clay-card overflow-hidden bg-[linear-gradient(135deg,#3b0764_0%,#7c3aed_52%,#a78bfa_100%)] p-6">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl clay-bg-white-15">
                        <ClipboardCheck
                            class="h-7 w-7 text-white"
                        />
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-white/80">
                            Warden Operations
                        </p>

                        <h1 class="mt-1 text-2xl font-bold text-white">
                            Checkout Inspections
                        </h1>

                        <p class="mt-2 text-sm text-white/70">
                            Review assigned rooms and
                            resident assets before final
                            checkout approval.
                        </p>
                    </div>
                </div>
            </section>

            <section class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <div class="clay-card clay-card-violet-light p-4">
                    <p class="text-2xl font-bold text-violet-700">
                        {{ stats.pending || 0 }}
                    </p>
                    <p class="text-xs text-violet-600">Pending</p>
                </div>

                <div class="clay-card clay-card-blue-light p-4">
                    <p class="text-2xl font-bold text-brand-blue-700">
                        {{ stats.in_progress || 0 }}
                    </p>
                    <p class="text-xs text-brand-blue-600">In Progress</p>
                </div>

                <div class="clay-card clay-card-success-light p-4">
                    <p class="text-2xl font-bold text-emerald-700">
                        {{ stats.approved || 0 }}
                    </p>
                    <p class="text-xs text-emerald-600">Approved</p>
                </div>

                <div class="clay-card clay-card-warning-light p-4">
                    <p class="text-2xl font-bold text-orange-700">
                        {{ stats.on_hold || 0 }}
                    </p>
                    <p class="text-xs text-orange-600">On Hold</p>
                </div>
            </section>

            <section class="clay-card p-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div class="relative">
                        <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" />

                        <input
                            v-model="search"
                            type="search"
                            class="w-full clay-input pl-10"
                            placeholder="Search resident..."
                            @input="convertToHindi"
                        />
                    </div>

                    <select
                        v-model="status"
                        class="w-full clay-input"
                    >
                        <option value="">All Inspections</option>

                        <option value="assigned_to_warden">Pending</option>

                        <option value="warden_review_in_progress">In Progress</option>

                        <option value="warden_approved">Approved</option>

                        <option value="on_hold">On Hold</option>

                        <option value="warden_rejected">Rejected</option>
                    </select>
                </div>
            </section>

<section class="clay-card overflow-hidden">
                <div v-if="requests.data.length" class="clay-border-y">
                    <article
                        v-for="request in requests.data"
                        :key="request.id"
                        class="p-5 transition hover:bg-clay-50"
                    >
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-sm font-bold text-gray-900">
                                        {{ request.resident.name }}
                                    </h2>

                                    <span class="text-xs text-gray-400">
                                        {{ request.resident.resident_code }}
                                    </span>

                                    <span
                                        class="clay-badge text-[10px]"
                                        :class="[
                                            request.status === 'assigned_to_warden'
                                                ? 'clay-badge-violet'
                                                : request.status === 'warden_review_in_progress'
                                                ? 'clay-badge-info'
                                                : request.status === 'warden_approved'
                                                ? 'clay-badge-success'
                                                : request.status === 'on_hold'
                                                ? 'clay-badge-warning'
                                                : 'clay-badge-error',
                                        ]"
                                    >
                                        {{ label(request.status) }}
                                    </span>

                                    <span
                                        v-if="request.is_short_notice"
                                        class="clay-badge clay-badge-error text-[10px]"
                                    >
                                        Short Notice
                                    </span>
                                </div>

                                <p class="mt-2 text-xs text-gray-500">
                                    {{ request.stay.building }}
                                    · Room {{ request.stay.room }}
                                    · Bed {{ request.stay.bed }}
                                </p>

                                <p class="mt-2 text-sm font-semibold text-gray-700">
                                    Planned checkout:
                                    {{ formatDate(request.requested_checkout_date) }}
                                </p>

                                <p class="mt-1 text-xs text-gray-500">
                                    Outstanding:
                                    {{ money(request.outstanding_amount_at_request) }}
                                </p>
                            </div>

                            <Link
                                :href="
                                    route('warden-checkout-inspections.show', {
                                        checkoutRequest: request.id,
                                    })
                                "
                                class="inline-flex items-center justify-center gap-2 rounded-xl clay-btn-primary text-sm"
                            >
                                <Eye class="h-4 w-4" />

                                {{
                                    request.status === 'assigned_to_warden'
                                        ? 'Start Inspection'
                                        : 'Open Inspection'
                                }}

                                <ArrowRight class="h-4 w-4" />
                            </Link>
                        </div>
                    </article>
                </div>

                <div v-else class="px-6 py-16 text-center">
                    <CheckCircle2 class="mx-auto h-12 w-12 text-emerald-300" />

                    <p class="mt-3 text-sm font-bold text-gray-700">
                        No inspections found
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Assigned checkout inspections will appear here.
                    </p>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>