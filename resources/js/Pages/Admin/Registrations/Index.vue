<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { usePermissions } from "@/Composables/usePermissions";

import {
    Search,
    Eye,
    CheckCircle,
    XCircle,
    Banknote,
    IndianRupee,
    AlertTriangle,
    Phone,
    User,
    Languages,
} from "lucide-vue-next";
import { ref, onBeforeUnmount } from "vue";

const props = defineProps({
    applications: Object,
    filters: Object,
    stats: Object,
});

const {
    can,
    canAny,
} = usePermissions();

const search = ref(props.filters?.search || "");
const statusFilter = ref(props.filters?.status || "all");

const statusColors = {
    pending: "clay-badge-warning",
    paid: "clay-badge-primary",
    approved: "clay-badge-success",
    rejected: "clay-badge-danger",
};

const paymentStatusColors = {
    pending_verification: "clay-badge-warning",
    paid: "clay-badge-success",
    failed: "clay-badge-danger",
};

const applyFilters = () => {
    router.get(
        "/registrations",
        { search: search.value, status: statusFilter.value },
        { preserveState: true, replace: true },
    );
};

let searchTimeout = null;
const debounceSearch = () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 400);
};

// Hindi search toggle: when ON, typed English is transliterated to Hindi
// (Devanagari) via Google Input Tools — same approach as the residents
// search in Pages/Residents/Index.vue. Applicant names are stored in
// Devanagari, so converting the search text lets the user find applicants
// by typing in English. When OFF, no conversion runs.
const hindiSearch = ref(false);
let convertTimer = null;

const convertToHindi = () => {
    if (!hindiSearch.value) return;

    clearTimeout(convertTimer);

    // 300ms so the conversion settles before the 400ms debounceSearch
    // timer fires — the server then receives the Hindi text directly.
    convertTimer = setTimeout(async () => {
        if (!hindiSearch.value) return;

        const textToConvert = search.value;

        if (!textToConvert || !textToConvert.trim()) return;

        try {
            // Split search by comma
            const parts = textToConvert.split(",");

            const convertedParts = await Promise.all(
                parts.map(async (part) => {
                    const trimmedPart = part.trim();

                    // Numeric, or already Hindi (no Latin letters):
                    // don't convert
                    if (
                        /^\d+$/.test(trimmedPart) ||
                        !/[a-zA-Z]/.test(trimmedPart)
                    ) {
                        return trimmedPart;
                    }

                    // Otherwise convert the part to Hindi
                    try {
                        const response = await fetch(
                            `https://inputtools.google.com/request?text=${encodeURIComponent(trimmedPart)}&itc=hi-t-i0-und&num=5&cp=0&cs=1&ie=utf-8&oe=utf-8&app=test`,
                        );

                        const data = await response.json();

                        if (
                            data &&
                            data[0] === "SUCCESS" &&
                            data[1]?.[0]?.[1]?.[0]
                        ) {
                            return data[1][0][1][0];
                        }
                    } catch (error) {
                        console.error(
                            `Failed to transliterate "${trimmedPart}":`,
                            error,
                        );
                    }

                    // If API fails, keep original text
                    return trimmedPart;
                }),
            );

            // Skip if the user toggled back to English, or kept typing,
            // while the request was in flight (the next keystroke will
            // trigger a fresh conversion)
            if (!hindiSearch.value || search.value !== textToConvert)
                return;

            // Join all parts back with comma + space
            search.value = convertedParts.join(", ");
        } catch (error) {
            console.error("Transliteration failed:", error);
        }

        // Re-trigger the search with the converted text — search.value
        // changed programmatically, so @input/debounceSearch will not
        // re-fire. This also resets the pending debounceSearch timer if
        // the conversion finished after it had already fired.
        debounceSearch();
    }, 300);
};

const toggleHindiSearch = () => {
    hindiSearch.value = !hindiSearch.value;

    if (!hindiSearch.value) {
        // Cancel any pending conversion when switching back to English
        clearTimeout(convertTimer);
    } else {
        // Convert any text already typed in the search box
        convertToHindi();
    }
};

// Single @input handler (duplicate @input attributes are not allowed):
// schedule the search and the Hindi conversion together.
const onSearchInput = () => {
    debounceSearch();
    convertToHindi();
};

onBeforeUnmount(() => {
    clearTimeout(convertTimer);
    clearTimeout(searchTimeout);
});

// Rejecting can be done right from the list. Approving needs a room/bed picked,
// so that always happens on the detail page instead of a one-click action here.
const reject = (id) => {
    const remarks = prompt("Rejection reason (optional):");
    if (remarks === null) return; // cancelled
    router.post(
        `/registrations/${id}/reject`,
        { remarks },
        { preserveScroll: true },
    );
};

const markCashPaid = (id) => {
    if (!confirm("Mark this cash payment as received?")) return;
    router.post(
        `/registrations/${id}/mark-cash-paid`,
        {},
        { preserveScroll: true },
    );
};

const formatDate = (date) => {
    if (!date) return "-";
    return new Date(date).toLocaleDateString("en-IN", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    });
};

const formatCurrency = (amount) =>
    "₹" +
    Number(amount || 0).toLocaleString("en-IN", { minimumFractionDigits: 2 });
</script>

<template>
    <Head title="Registration Applications" />
    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold text-gray-900">
                    Registration Applications
                </h2>
                <p class="text-sm text-gray-700 mt-0.5">
                    Review and process incoming resident registrations
                </p>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Stats -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    class="bg-white rounded-2xl border border-clay-200 shadow-clay-raised p-4"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-slate-500">Pending Review</p>
                            <p class="text-2xl font-bold text-slate-900 mt-1">
                                {{ stats.pending }}
                            </p>
                        </div>
                        <div
                            class="h-9 w-9 rounded-xl clay-bg-warning flex items-center justify-center"
                        >
                            <AlertTriangle class="h-4.5 w-4.5 text-amber-700" />
                        </div>
                    </div>
                </div>
                <div
                    class="bg-white rounded-2xl border border-clay-200 shadow-clay-raised p-4"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-slate-500">Paid (Online)</p>
                            <p class="text-2xl font-bold text-slate-900 mt-1">
                                {{ stats.paid }}
                            </p>
                        </div>
                        <div
                            class="h-9 w-9 rounded-xl clay-bg-primary flex items-center justify-center"
                        >
                            <IndianRupee class="h-4.5 w-4.5 text-brand-blue-700" />
                        </div>
                    </div>
                </div>
                <div
                    class="bg-white rounded-2xl border border-clay-200 shadow-clay-raised p-4"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-slate-500">Approved</p>
                            <p class="text-2xl font-bold text-slate-900 mt-1">
                                {{ stats.approved }}
                            </p>
                        </div>
                        <div
                            class="h-9 w-9 rounded-xl clay-bg-success flex items-center justify-center"
                        >
                            <CheckCircle class="h-4.5 w-4.5 text-emerald-700" />
                        </div>
                    </div>
                </div>
                <div
                    class="bg-white rounded-2xl border border-clay-200 shadow-clay-raised p-4"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-slate-500">Cash Pending</p>
                            <p class="text-2xl font-bold text-slate-900 mt-1">
                                {{ stats.cash_pending }}
                            </p>
                        </div>
                        <div
                            class="h-9 w-9 rounded-xl clay-bg-warning flex items-center justify-center"
                        >
                            <Banknote class="h-4.5 w-4.5 text-amber-700" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div
                class="bg-white rounded-2xl border border-clay-200 shadow-clay-raised p-4"
            >
                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="flex flex-1 min-w-0 items-center gap-2">
                        <div class="relative flex-1 min-w-0">
                            <Search
                                class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"
                            />
                            <input
                                v-model="search"
                                @input="onSearchInput"
                                type="text"
                                placeholder="Search by name, reference, mobile..."
                                class="w-full pl-9 pr-4 py-2.5 rounded-xl border-clay-300 bg-white text-sm focus:border-brand-blue-500 focus:ring-brand-blue-500 focus:ring-1 clay-input"
                            />
                        </div>
                        <button
                            type="button"
                            class="shrink-0 px-3 py-2.5 text-md flex items-center gap-1.5"
                            :class="
                                hindiSearch
                                    ? 'clay-btn-primary'
                                    : 'clay-btn-secondary'
                            "
                            :aria-pressed="hindiSearch"
                            :title="
                                hindiSearch
                                    ? 'Hindi search ON — typed text is converted to Hindi. Click to switch to English search.'
                                    : 'English search — click to convert typed text to Hindi (हिंदी)'
                            "
                            @click="toggleHindiSearch"
                        >
                            <Languages class="h-4 w-4" />
                            {{ hindiSearch ? "हिंदी" : "EN" }}
                        </button>
                    </div>
                    <select
                        v-model="statusFilter"
                        @change="applyFilters"
                        class="px-3 py-2.5 rounded-xl border-clay-300 bg-white text-sm focus:border-brand-blue-500 focus:ring-brand-blue-500 focus:ring-1 clay-input w-32"
                    >
                        <option value="all">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
            </div>

            <!-- Table -->
            <div
                class="bg-white rounded-2xl border border-clay-200 shadow-clay-raised overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-sm text-left">
                        <thead
                            class="bg-clay-50 text-slate-500 font-medium border-b border-clay-100"
                        >
                            <tr>
                                <th class="px-4 py-3">Reference</th>
                                <th class="px-4 py-3">Student</th>
                                <th class="px-4 py-3">Contact</th>
                                <th class="px-4 py-3">Payment</th>
                                <th class="px-4 py-3">Fee</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Applied</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-clay-100">
                            <tr
                                v-for="app in applications.data"
                                :key="app.id"
                                class="hover:bg-clay-50/50"
                            >
                                <td class="px-4 py-3">
                                    <span
                                        class="font-mono text-xs font-semibold text-slate-900 bg-clay-100 px-2 py-1 rounded"
                                        >{{ app.application_no }}</span
                                    >
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <img
                                            v-if="app.student_photo"
                                            :src="`/storage/${app.student_photo}`"
                                            class="w-16 h-16 rounded-full object-cover border border-clay-200"
                                        />
                                        <div
                                            v-else
                                            class="w-16 h-16 rounded-full bg-clay-100 flex items-center justify-center"
                                        >
                                            <User
                                                class="w-4 h-4 text-slate-400"
                                            />
                                        </div>
                                        <div>
                                            <p
                                                class="font-medium text-slate-900"
                                            >
                                                {{ app.student_name }}
                                            </p>
                                            <p class="text-xs text-slate-500">
                                                {{ app.institution_name }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div
                                        class="flex items-center gap-1 text-slate-500"
                                    >
                                        <Phone class="w-3.5 h-3.5" /><span>{{
                                            app.student_mobile
                                        }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            v-if="
                                                app.payment_method ===
                                                'razorpay'
                                            "
                                            class="text-brand-blue-600"
                                            ><IndianRupee class="w-3.5 h-3.5"
                                        /></span>
                                        <span v-else class="text-emerald-600"
                                            ><Banknote class="w-3.5 h-3.5"
                                        /></span>
                                        <span class="text-xs capitalize">{{
                                            app.payment_method
                                        }}</span>
                                    </div>
                                    <span
                                        class="inline-block mt-1 text-[10px] px-1.5 py-0.5 rounded-full font-medium"
                                        :class="
                                            paymentStatusColors[
                                                app.payment_status
                                            ] || 'clay-badge-info'
                                        "
                                    >
                                        {{
                                            app.payment_status?.replace(
                                                "_",
                                                " ",
                                            ) ?? "N/A"
                                        }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    {{ formatCurrency(app.registration_fee) }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                        :class="statusColors[app.status]"
                                        >{{ app.status }}</span
                                    >
                                </td>
                                <td class="px-4 py-3 text-slate-500 text-xs">
                                    {{ formatDate(app.created_at) }}
                                </td>
                                <td class="px-4 py-3">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Link
                                            :href="`/registrations/${app.id}`"
                                            class="p-1.5 rounded-lg clay-btn-secondary text-slate-600"
                                            title="View Details"
                                        >
                                            <Eye class="w-4 h-4" />
                                        </Link>

                                        <button
                                            v-if="
                                                app.payment_method === 'cash' &&
                                                app.payment_status ===
                                                    'pending_verification'
                                            "
                                            @click="markCashPaid(app.id)"
                                            class="p-1.5 rounded-lg bg-green-600 text-white"
                                            title="Mark Cash Paid"
                                        >
                                            <Banknote class="w-4 h-4" />
                                        </button>

                                        <!-- Approve always goes through the detail page — a room/bed has to be picked -->
                                        <Link
                                            v-if="app.status !== 'approved'"
                                            :href="`/registrations/${app.id}`"
                                            class="p-1.5 rounded-lg clay-btn-primary text-white"
                                            title="Review & Approve"
                                        >
                                            <CheckCircle class="w-4 h-4" />
                                        </Link>

                                        <button
                                            v-if="
                                                app.status !== 'rejected' &&
                                                app.status !== 'approved'
                                            "
                                            @click="reject(app.id)"
                                            class="p-1.5 rounded-lg clay-btn-danger text-white"
                                            title="Reject"
                                        >
                                            <XCircle class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!applications.data.length">
                                <td
                                    colspan="8"
                                    class="px-4 py-12 text-center text-slate-500"
                                >
                                    <div
                                        class="flex flex-col items-center gap-2"
                                    >
                                        <Search class="w-8 h-8 text-slate-300" />
                                        <p>No applications found</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="applications.links?.length > 3"
                    class="px-4 py-3 border-t border-clay-100 flex items-center justify-between"
                >
                    <div class="text-xs text-slate-500">
                        Showing {{ applications.from }} to
                        {{ applications.to }} of
                        {{ applications.total }} entries
                    </div>
                    <div class="flex items-center gap-1">
                        <template
                            v-for="(link, i) in applications.links"
                            :key="i"
                        >
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                v-html="link.label"
                                class="px-3 py-1 rounded-lg text-xs font-medium"
                                :class="
                                    link.active
                                        ? 'clay-bg-primary text-white'
                                        : 'text-slate-600 hover:bg-clay-50'
                                "
                            />
                            <span
                                v-else
                                v-html="link.label"
                                class="px-3 py-1 rounded-lg text-xs font-medium opacity-50"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
