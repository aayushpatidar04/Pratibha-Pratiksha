<script setup>
import ResidentLayout from "@/Layouts/ResidentLayout.vue";
import { Head } from "@inertiajs/vue3";
import {
    Archive,
    BedDouble,
    Building2,
    CalendarClock,
    CalendarDays,
    CheckCircle2,
    CircleAlert,
    Clock3,
    DoorOpen,
    IndianRupee,
    MapPin,
    Package,
    PackageCheck,
    PackageOpen,
    ShieldCheck,
    UserCheck,
    TriangleAlert,
} from "lucide-vue-next";

defineProps({
    stay: {
        type: Object,
        default: null,
    },

    assignedAssets: {
        type: Array,
        default: () => [],
    },

    assetSummary: {
        type: Object,
        default: () => ({
            total_types: 0,
            total_quantity: 0,
            active_quantity: 0,
            damaged_quantity: 0,
            missing_quantity: 0,
        }),
    },
});

const money = (value) => {
    return Number(value || 0).toLocaleString("en-IN", {
        style: "currency",
        currency: "INR",
        minimumFractionDigits: 2,
    });
};

const formatDate = (value) => {
    if (!value) return "—";
    const date = new Date(value);
    if (isNaN(date)) return "—"; // invalid date
    return new Intl.DateTimeFormat("en-IN", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    }).format(date);
};

const formatDateTime = (value) => {
    if (!value) return "—";

    return new Intl.DateTimeFormat("en-IN", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    }).format(new Date(value));
};

const conditionClasses = {
    new: "clay-badge-blue",
    good: "clay-badge-green",
    fair: "clay-badge-amber",
    damaged: "clay-badge-red",
    stained: "clay-badge-amber",
    missing: "clay-badge-red",
};

const returnStatusClasses = {
    pending: "clay-badge-amber",
    approved: "clay-badge-green",
    hold: "clay-badge-amber",
    rejected: "clay-badge-red",
};

const assetStatus = (asset) => {
    if (asset.is_returned) {
        return {
            label: "Returned",
            classes: "clay-badge-green",
        };
    }

    if (asset.missing_quantity > 0) {
        return {
            label: "Missing Item",
            classes: "clay-badge-red",
        };
    }

    if (asset.returned_damaged_quantity > 0) {
        return {
            label: "Damage Recorded",
            classes: "clay-badge-amber",
        };
    }

    return {
        label: "Assigned",
        classes: "clay-badge-blue",
    };
};

const humanize = (value) => {
    if (!value) {
        return "—";
    }

    return String(value)
        .replaceAll("_", " ")
        .replace(/\b\w/g, (character) => character.toUpperCase());
};
</script>

<template>
    <Head title="My Stay" />

    <ResidentLayout title="My Stay">
        <div v-if="stay" class="space-y-6 clay-card p-6">
            <section class="p-6 overflow-hidden rounded-clay-xxl clay-card-brand border-brand-blue-200 text-white shadow-clay-raised-lg" style="background: linear-gradient(135deg, #0891b2 0%, #06b6d4 55%, #22d3ee 100%);">
                <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
                    <div>
                        <p class="text-sm text-cyan-100">
                            Current accommodation
                        </p>

                        <h2 class="mt-1 text-2xl font-bold">
                            {{ stay.building?.name || "Building" }}
                        </h2>

                        <p class="mt-2 text-sm text-cyan-100">
                            {{
                                stay.floor?.name ||
                                `Floor ${stay.floor?.floor_number || "—"}`
                            }}
                            · Room
                            {{ stay.room?.room_number || "—" }}
                            · Bed
                            {{ stay.bed?.bed_number || "—" }}
                        </p>
                    </div>

                    <span class="inline-flex w-fit rounded-full bg-white/15 px-4 py-2 text-xs font-bold uppercase tracking-wide">
                        {{ stay.status }}
                    </span>
                </div>
            </section>

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-clay-xxl clay-card p-5">
                    <Building2 class="h-6 w-6 text-brand-blue-600" />

                    <p class="mt-3 text-xs text-clay-400">
                        Building and Floor
                    </p>

                    <p class="mt-1 text-lg font-bold text-clay-900">
                        {{ stay.building?.name || "—" }}
                    </p>

                    <p class="text-xs text-clay-500">
                        {{
                            stay.floor?.name ||
                            `Floor ${stay.floor?.floor_number || "—"}`
                        }}
                    </p>
                </div>

                <div class="rounded-clay-xxl clay-card p-5">
                    <DoorOpen class="h-6 w-6 text-brand-blue-600" />

                    <p class="mt-3 text-xs text-clay-400">Room</p>

                    <p class="mt-1 text-lg font-bold text-clay-900">
                        {{ stay.room?.room_number || "—" }}
                    </p>

                    <p class="text-xs text-clay-500">
                        Capacity: {{ stay.room?.capacity || "—" }}
                    </p>
                </div>

                <div class="rounded-clay-xxl clay-card p-5">
                    <BedDouble class="h-6 w-6 text-brand-green-600" />

                    <p class="mt-3 text-xs text-clay-400">Bed</p>

                    <p class="mt-1 text-lg font-bold text-clay-900">
                        {{ stay.bed?.bed_number || "—" }}
                    </p>

                    <p class="text-xs capitalize text-clay-500">
                        {{ stay.bed?.status || "—" }}
                    </p>
                </div>

                <div class="rounded-clay-xxl clay-card p-5">
                    <ShieldCheck class="h-6 w-6 text-amber-600" />

                    <p class="mt-3 text-xs text-clay-400">Security Deposit</p>

                    <p class="mt-1 text-lg font-bold text-clay-900">
                        {{ money(stay.deposit_amount) }}
                    </p>

                    <p class="text-xs text-clay-500">Refundable deposit</p>
                </div>
            </section>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <section class="rounded-clay-xxl clay-card">
                    <div class="border-b border-clay-200 px-5 py-4">
                        <h3 class="text-sm font-bold text-clay-900">
                            Stay Timeline
                        </h3>

                        <p class="text-xs text-clay-400">
                            Check-in and checkout information.
                        </p>
                    </div>

                    <div class="space-y-5 p-5">
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-clay-xl clay-badge-green">
                                <CalendarDays class="h-5 w-5" />
                            </div>

                            <div>
                                <p class="text-xs text-clay-400">
                                    Check-in Date
                                </p>

                                <p class="text-sm font-semibold text-clay-900">
                                    {{ formatDate(stay.check_in_date) }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-clay-xl clay-badge-blue">
                                <CalendarClock class="h-5 w-5" />
                            </div>

                            <div>
                                <p class="text-xs text-clay-400">
                                    Expected Check-out
                                </p>

                                <p class="text-sm font-semibold text-clay-900">
                                    {{ formatDate(stay.expected_check_out_date) }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-clay-xl clay-badge-gray">
                                <CheckCircle2 class="h-5 w-5" />
                            </div>

                            <div>
                                <p class="text-xs text-clay-400">
                                    Actual Check-out
                                </p>

                                <p class="text-sm font-semibold text-clay-900">
                                    {{ formatDate(stay.actual_check_out_date) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="rounded-clay-xxl clay-card">
                    <div class="border-b border-clay-200 px-5 py-4">
                        <h3 class="text-sm font-bold text-clay-900">
                            Billing Information
                        </h3>

                        <p class="text-xs text-clay-400">
                            Rent and billing basis for this stay.
                        </p>
                    </div>

                    <div class="space-y-5 p-5">
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-clay-xl clay-badge-blue">
                                <IndianRupee class="h-5 w-5" />
                            </div>

                            <div>
                                <p class="text-xs text-clay-400">
                                    Billing Basis
                                </p>

                                <p class="text-sm font-semibold capitalize text-clay-900">
                                    {{
                                        (
                                            stay.billing_basis ||
                                            stay.bill_type ||
                                            "monthly"
                                        ).replaceAll("_", " ")
                                    }}
                                </p>
                            </div>
                        </div>

                        <div v-if="stay.billing_basis === 'daily'" class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-clay-xl clay-badge-green">
                                <IndianRupee class="h-5 w-5" />
                            </div>

                            <div>
                                <p class="text-xs text-clay-400">Daily Rate</p>

                                <p class="text-sm font-semibold text-clay-900">
                                    {{ money(stay.daily_rate) }} / day
                                </p>
                            </div>
                        </div>

                        <div v-else class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-clay-xl clay-badge-green">
                                <IndianRupee class="h-5 w-5" />
                            </div>

                            <div>
                                <p class="text-xs text-clay-400">
                                    Monthly Rent
                                </p>

                                <p class="text-sm font-semibold text-clay-900">
                                    {{ money(stay.rent_amount) }} / month
                                </p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <section class="overflow-hidden rounded-clay-xxl clay-card">
                <div class="flex flex-col gap-4 border-b border-clay-200 px-5 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-bold text-clay-900">
                            <Package class="h-5 w-5 text-brand-blue-600" />

                            Assigned Assets
                        </h2>

                        <p class="mt-1 text-xs text-clay-500">
                            Items issued to you during check-in for your current hostel stay.
                        </p>
                    </div>

                    <span class="inline-flex w-fit rounded-full clay-badge-blue px-3 py-1.5 text-xs font-bold">
                        {{ assetSummary.active_quantity || 0 }} item{{ Number(assetSummary.active_quantity || 0) === 1 ? "" : "s" }} currently assigned
                    </span>
                </div>

                <div v-if="assignedAssets.length" class="p-5">
                    <!-- Summary -->
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                        <div class="rounded-clay-xxl clay-card p-4">
                            <p class="text-2xl font-bold text-clay-900">
                                {{ assetSummary.total_types || 0 }}
                            </p>

                            <p class="mt-1 text-xs text-clay-500">
                                Asset Types
                            </p>
                        </div>

                        <div class="rounded-clay-xxl clay-card bg-brand-blue-100 p-4">
                            <p class="text-2xl font-bold text-brand-blue-700">
                                {{ assetSummary.total_quantity || 0 }}
                            </p>

                            <p class="mt-1 text-xs text-brand-blue-600">
                                Issued Quantity
                            </p>
                        </div>

                        <div class="rounded-clay-xxl clay-card bg-brand-blue-100 p-4">
                            <p class="text-2xl font-bold text-brand-blue-700">
                                {{ assetSummary.active_quantity || 0 }}
                            </p>

                            <p class="mt-1 text-xs text-brand-blue-600">
                                With Resident
                            </p>
                        </div>

                        <div class="rounded-clay-xxl clay-card bg-amber-100 p-4">
                            <p class="text-2xl font-bold text-amber-700">
                                {{ assetSummary.damaged_quantity || 0 }}
                            </p>

                            <p class="mt-1 text-xs text-amber-600">Damaged</p>
                        </div>

                        <div class="rounded-clay-xxl clay-card bg-red-100 p-4">
                            <p class="text-2xl font-bold text-red-700">
                                {{ assetSummary.missing_quantity || 0 }}
                            </p>

                            <p class="mt-1 text-xs text-red-600">Missing</p>
                        </div>
                    </div>

                    <!-- Asset cards -->
                    <div class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <article v-for="asset in assignedAssets" :key="asset.id" class="clay-card p-5">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex min-w-0 items-start gap-3">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-clay-xl clay-badge-blue">
                                        <PackageOpen class="h-5 w-5" />
                                    </div>

                                    <div class="min-w-0">
                                        <h3 class="truncate text-sm font-bold text-clay-900">
                                            {{ asset.item_name }}
                                        </h3>

                                        <p class="mt-1 text-xs text-clay-500">
                                            {{ humanize(asset.category) }} · {{ asset.quantity }} {{ asset.unit }}
                                        </p>
                                    </div>
                                </div>

                                <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold" :class="assetStatus(asset).classes">
                                    {{ assetStatus(asset).label }}
                                </span>
                            </div>

                            <div class="mt-5 grid grid-cols-2 gap-3">
                                <div class="rounded-clay-xl clay-card p-3">
                                    <p class="text-[10px] font-semibold uppercase tracking-wide text-clay-400">
                                        Issued Quantity
                                    </p>

                                    <p class="mt-1 text-sm font-bold text-clay-900">
                                        {{ asset.quantity }} {{ asset.unit }}
                                    </p>
                                </div>

                                <div class="rounded-clay-xl clay-card p-3">
                                    <p class="text-[10px] font-semibold uppercase tracking-wide text-clay-400">
                                        Currently With You
                                    </p>

                                    <p class="mt-1 text-sm font-bold text-clay-900">
                                        {{ asset.outstanding_quantity }} {{ asset.unit }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold" :class="conditionClasses[asset.condition_at_issue] || conditionClasses.good">
                                    Issued: {{ humanize(asset.condition_at_issue) }}
                                </span>

                                <span v-if="asset.returned_good_quantity > 0" class="rounded-full clay-badge-green px-2.5 py-1 text-[10px] font-bold">
                                    Good return: {{ asset.returned_good_quantity }}
                                </span>

                                <span v-if="asset.returned_damaged_quantity > 0" class="rounded-full clay-badge-amber px-2.5 py-1 text-[10px] font-bold">
                                    Damaged: {{ asset.returned_damaged_quantity }}
                                </span>

                                <span v-if="asset.missing_quantity > 0" class="rounded-full clay-badge-red px-2.5 py-1 text-[10px] font-bold">
                                    Missing: {{ asset.missing_quantity }}
                                </span>
                            </div>

                            <div class="mt-4 grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                                <div>
                                    <p class="text-clay-400">Assigned At</p>

                                    <p class="mt-1 font-semibold text-clay-700">
                                        {{ formatDateTime(asset.assigned_at) }}
                                    </p>
                                </div>

                                <div v-if="asset.returned_at">
                                    <p class="text-clay-400">Returned At</p>

                                    <p class="mt-1 font-semibold text-clay-700">
                                        {{ formatDateTime(asset.returned_at) }}
                                    </p>
                                </div>
                            </div>

                            <div v-if="asset.issue_notes" class="mt-4 rounded-clay-xl clay-card-brand border-brand-blue-200 p-3">
                                <p class="text-[10px] font-bold uppercase tracking-wide text-brand-blue-700">
                                    Issue Notes
                                </p>

                                <p class="mt-1 text-xs leading-5 text-brand-blue-800">
                                    {{ asset.issue_notes }}
                                </p>
                            </div>

                            <div v-if="asset.return_notes" class="mt-3 rounded-clay-xl clay-badge-amber p-3">
                                <p class="text-[10px] font-bold uppercase tracking-wide text-amber-700">
                                    Return Notes
                                </p>

                                <p class="mt-1 text-xs leading-5 text-amber-800">
                                    {{ asset.return_notes }}
                                </p>
                            </div>

                            <div v-if="asset.return_review_status && asset.return_review_status !== 'pending'" class="mt-4 flex items-center justify-between gap-3 border-t border-clay-200 pt-4">
                                <span class="text-xs text-clay-500">
                                    Return Review
                                </span>

                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold" :class="returnStatusClasses[asset.return_review_status] || returnStatusClasses.pending">
                                    {{ humanize(asset.return_review_status) }}
                                </span>
                            </div>
                        </article>
                    </div>

                    <div class="mt-5 flex items-start gap-3 rounded-clay-xl clay-badge-amber p-4">
                        <TriangleAlert class="mt-0.5 h-5 w-5 shrink-0 text-amber-700" />

                        <p class="text-xs leading-5 text-amber-700">
                            Please keep the assigned hostel assets in good condition. Damage or missing items may be reviewed during checkout and can affect settlement of your deposit.
                        </p>
                    </div>
                </div>

                <div v-else class="px-6 py-14 text-center">
                    <Archive class="mx-auto h-11 w-11 text-clay-300" />

                    <h3 class="mt-3 text-sm font-bold text-clay-700">
                        No assets assigned
                    </h3>

                    <p class="mt-1 text-xs text-clay-500">
                        No student inventory items are currently recorded against this stay.
                    </p>
                </div>
            </section>

            <section class="rounded-clay-md clay-card">
                <div class="border-b border-clay-200 px-5 py-4">
                    <h3 class="text-sm font-bold text-clay-900">
                        Check-in and Checkout Status
                    </h3>
                </div>

                <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                    <div class="rounded-clay-md clay-card p-4">
                        <div class="flex items-center gap-2">
                            <UserCheck class="h-5 w-5 text-brand-green-600" />

                            <p class="text-sm font-semibold text-clay-900">
                                Check-in
                            </p>
                        </div>

                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-clay-500">Status</dt>

                                <dd class="font-semibold" :class="stay.check_in_status ? 'text-brand-green-700' : 'text-amber-700'">
                                    {{ stay.check_in_status ? "Completed" : "Pending" }}
                                </dd>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-clay-500">Checked in at</dt>

                                <dd class="text-right font-medium text-clay-900">
                                    {{ formatDateTime(stay.checked_in_at) }}
                                </dd>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-clay-500">Processed by</dt>

                                <dd class="text-right font-medium text-clay-900">
                                    {{ stay.checked_in_by || "—" }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-clay-md clay-card p-4">
                        <div class="flex items-center gap-2">
                            <CircleAlert class="h-5 w-5 text-amber-600" />

                            <p class="text-sm font-semibold text-clay-900">
                                Checkout
                            </p>
                        </div>

                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-clay-500">Request Status</dt>

                                <dd class="font-semibold capitalize text-clay-900">
                                    {{ (stay.checkout_status || "not_requested").replaceAll("_", " ") }}
                                </dd>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-clay-500">Reviewed by</dt>

                                <dd class="text-right font-medium text-clay-900">
                                    {{ stay.checkout_reviewed_by || "—" }}
                                </dd>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-clay-500">Reviewed at</dt>

                                <dd class="text-right font-medium text-clay-900">
                                    {{ formatDateTime(stay.checkout_reviewed_at) }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </section>

            <section v-if="stay.notes || stay.checkout_notes" class="rounded-clay-md clay-card p-5">
                <h3 class="text-sm font-bold text-clay-900">Stay Notes</h3>

                <div class="mt-4 space-y-4">
                    <div v-if="stay.notes">
                        <p class="text-xs font-semibold uppercase tracking-wide text-clay-400">
                            General Notes
                        </p>

                        <p class="mt-1 whitespace-pre-line text-sm text-clay-700">
                            {{ stay.notes }}
                        </p>
                    </div>

                    <div v-if="stay.checkout_notes">
                        <p class="text-xs font-semibold uppercase tracking-wide text-clay-400">
                            Checkout Notes
                        </p>

                        <p class="mt-1 whitespace-pre-line text-sm text-clay-700">
                            {{ stay.checkout_notes }}
                        </p>
                    </div>
                </div>
            </section>
        </div>

        <div v-else class="rounded-clay-xl border-2 border-dashed border-clay-300 clay-card px-6 py-16 text-center">
            <MapPin class="mx-auto h-12 w-12 text-clay-300" />

            <h2 class="mt-4 text-lg font-bold text-clay-800">
                No Current Stay Found
            </h2>

            <p class="mx-auto mt-2 max-w-md text-sm text-clay-500">
                You do not currently have an active or upcoming room allotment. Contact the hostel office for assistance.
            </p>
        </div>
    </ResidentLayout>
</template>
