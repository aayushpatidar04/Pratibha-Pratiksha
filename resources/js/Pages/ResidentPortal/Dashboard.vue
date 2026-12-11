<script setup>
import StatCard from "@/Components/ResidentPortal/StatCard.vue";
import ResidentLayout from "@/Layouts/ResidentLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import {
    AlertTriangle,
    ArrowRight,
    BedDouble,
    Bike,
    Building2,
    CalendarDays,
    CheckCircle2,
    CircleAlert,
    Clock3,
    Coffee,
    Cookie,
    CreditCard,
    FileText,
    FolderOpen,
    Home,
    IndianRupee,
    KeyRound,
    Megaphone,
    MessageSquareWarning,
    Moon,
    ReceiptText,
    Send,
    ShieldCheck,
    Siren,
    Soup,
    UtensilsCrossed,
    WalletCards,
} from "lucide-vue-next";
import { computed } from "vue";

const props = defineProps({
    resident: Object,
    currentStay: Object,
    billingSummary: Object,
    recentInvoices: Array,
    recentPayments: Array,
    summaryCounts: Object,
    leaveSummary: Object,
    latestComplaint: Object,
    latestRoomRequest: Object,
    activeEmergency: Object,
    recentNotices: Array,
    todayMenus: Array,
    kycSummary: Object,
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

    if (Number.isNaN(date.getTime())) {
        return "—";
    }

    return new Intl.DateTimeFormat("en-IN", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    }).format(date);
};

const formatDateTime = (value) => {
    if (!value) return "—";

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return "—";
    }

    return new Intl.DateTimeFormat("en-IN", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    }).format(date);
};

const humanize = (value) => {
    return String(value || "")
        .replaceAll("_", " ")
        .replace(/\b\w/g, (character) => character.toUpperCase());
};

const statusClass = (status) => {
    return (
        {
            paid: "clay-badge-green",
            unpaid: "clay-badge-amber",
            partial: "clay-badge-blue",
            overdue: "clay-badge-red",
            pending: "clay-badge-amber",
            parent_approval_pending: "bg-orange-100 text-orange-700",
            approved: "clay-badge-green",
            rejected: "clay-badge-red",
            cancelled: "clay-badge-gray",
            open: "clay-badge-blue",
            in_progress: "clay-badge-amber",
            escalated: "clay-badge-red",
            resolved: "clay-badge-green",
        }[status] ?? "clay-badge-gray"
    );
};

const noticePriorityClass = {
    normal: "clay-badge-blue",
    important: "clay-badge-amber",
    urgent: "clay-badge-red",
};

const kycClass = computed(() => {
    return (
        {
            complete: "clay-card-brand border-brand-green-200",
            pending_verification: "clay-card-brand border-amber-200",
            incomplete: "clay-card-brand border-red-200",
        }[props.kycSummary?.status] ?? "clay-card-brand border-clay-200"
    );
});

const meals = [
    {
        key: "breakfast",
        label: "प्रातराश",
        icon: Coffee,
    },
    {
        key: "lunch",
        label: "भोजन",
        icon: Soup,
    },
    {
        key: "snacks",
        label: "स्वल्पाहार",
        icon: Cookie,
    },
    {
        key: "dinner",
        label: "संध्याकालीन भोज",
        icon: Moon,
    },
];

const menuFor = (mealType) => {
    return props.todayMenus?.find((menu) => menu.meal_type === mealType);
};

const splitItems = (items) => {
    return String(items || "")
        .split(/\n|,/)
        .map((item) => item.trim())
        .filter(Boolean);
};

const hasUrgentAttention = computed(() => {
    return Boolean(
        props.activeEmergency ||
        Number(props.summaryCounts?.acknowledgements_pending || 0) > 0 ||
        props.resident?.must_change_password,
    );
});
</script>

<template>
    <Head title="Resident Dashboard" />

    <ResidentLayout title="Dashboard">
        <div class="space-y-6">
            <!-- Welcome -->
            <section class="clay-card-brand p-6 md:p-8 rounded-clay-xxl overflow-hidden relative">
                <div class="absolute inset-0 bg-gradient-to-br from-brand-blue-600 via-brand-blue-300 to-brand-green-600" />
                <div class="relative flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                    <div>
                        <p class="text-sm font-medium text-clay-100">Welcome back</p>

                        <h2 class="mt-1 text-2xl font-extrabold text-clay-900 md:text-3xl">{{ resident.name }}</h2>

                        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full border border-clay-300 bg-clay-50/50 px-3 py-1.5 font-semibold text-clay-600">{{ resident.resident_code }}</span>

                            <span v-if="resident.course" class="rounded-full border border-clay-300 bg-clay-50/50 px-3 py-1.5 font-semibold text-clay-600">{{ resident.course }}</span>

                            <span v-if="resident.institute" class="rounded-full border border-clay-300 bg-clay-50/50 px-3 py-1.5 font-semibold text-clay-600">{{ resident.institute }}</span>
                        </div>
                    </div>

                    <div v-if="currentStay" class="bg-white/10 backdrop-blur-sm border border-brand-green-800 rounded-clay-lg p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-clay-900">Current Accommodation</p>

                        <p class="mt-2 text-lg font-bold text-clay-900">{{ currentStay.building || "—" }}</p>

                        <p class="mt-1 text-sm text-clay-900">Floor {{ currentStay.floor || "—" }} · Room {{ currentStay.room || "—" }} · Bed {{ currentStay.bed || "—" }}</p>
                    </div>
                </div>
            </section>

            <!-- Attention alerts -->
            <section v-if="hasUrgentAttention" class="space-y-3">
                <Link
                    v-if="activeEmergency"
                    :href="route('resident.emergency.index')"
                    class="flex items-start gap-3 rounded-clay-xxl clay-card-brand border-red-200 p-5 transition-all hover:shadow-clay-raised-lg"
                >
                    <Siren class="mt-0.5 h-6 w-6 shrink-0 text-red-700" />

                    <div class="flex-1">
                        <p class="text-sm font-bold text-red-900">Emergency alert is active</p>

                        <p class="mt-1 text-xs leading-5 text-red-700">
                            {{ humanize(activeEmergency.category) }}
                            ·
                            {{
                                activeEmergency.status === "escalated"
                                    ? "Escalated"
                                    : "Awaiting response"
                            }}
                        </p>
                    </div>

                    <ArrowRight class="h-5 w-5 text-red-600" />
                </Link>

                <Link
                    v-if="Number(summaryCounts?.acknowledgements_pending || 0) > 0"
                    :href="route('resident.notices.index')"
                    class="flex items-start gap-3 rounded-clay-xl clay-card-brand border-amber-200 p-5 transition-all hover:shadow-clay-raised-lg"
                >
                    <Megaphone class="mt-0.5 h-5 w-5 shrink-0 text-amber-700" />

                    <div class="flex-1">
                        <p class="text-sm font-bold text-amber-900">Notice acknowledgement required</p>

                        <p class="mt-1 text-xs text-amber-700">
                            {{ summaryCounts.acknowledgements_pending }}
                            notice{{
                                Number(summaryCounts.acknowledgements_pending) === 1 ? "" : "s"
                            }}
                            awaiting confirmation.
                        </p>
                    </div>

                    <ArrowRight class="h-5 w-5 text-amber-600" />
                </Link>

                <Link
                    v-if="resident.must_change_password"
                    :href="route('resident.profile.index')"
                    class="flex items-start gap-3 rounded-clay-xl clay-card-brand border-brand-blue-200 p-5 transition-all hover:shadow-clay-raised-lg"
                >
                    <KeyRound class="mt-0.5 h-5 w-5 shrink-0 text-brand-blue-700" />

                    <div class="flex-1">
                        <p class="text-sm font-bold text-brand-blue-900">Change your temporary password</p>

                        <p class="mt-1 text-xs text-brand-blue-700">Secure your portal account by creating a private password.</p>
                    </div>

                    <ArrowRight class="h-5 w-5 text-brand-blue-600" />
                </Link>
            </section>

            <!-- Main stats -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    title="Current Room"
                    :value="currentStay ? `Room ${currentStay.room || '—'}` : 'Not Assigned'"
                    :subtitle="currentStay ? `${currentStay.building || '—'} · Bed ${currentStay.bed || '—'}` : 'Contact hostel office'"
                    tone="indigo"
                >
                    <template #icon>
                        <BedDouble class="h-5 w-5" />
                    </template>
                </StatCard>

                <StatCard
                    title="Outstanding Balance"
                    :value="money(billingSummary?.outstanding_amount)"
                    :subtitle="billingSummary?.next_due_date ? `Next due ${formatDate(billingSummary.next_due_date)}` : 'No upcoming due'"
                    :tone="Number(billingSummary?.outstanding_amount) > 0 ? 'amber' : 'emerald'"
                >
                    <template #icon>
                        <IndianRupee class="h-5 w-5" />
                    </template>
                </StatCard>

                <StatCard
                    title="Security Deposit"
                    :value="money(currentStay?.deposit_amount)"
                    subtitle="As recorded for the current stay"
                    tone="emerald"
                >
                    <template #icon>
                        <ShieldCheck class="h-5 w-5" />
                    </template>
                </StatCard>

                <StatCard
                    title="KYC Progress"
                    :value="`${kycSummary?.percentage || 0}%`"
                    :subtitle="`${kycSummary?.verified || 0} of ${kycSummary?.required || 0} verified`"
                    :tone="kycSummary?.status === 'complete' ? 'emerald' : kycSummary?.status === 'incomplete' ? 'amber' : 'blue'"
                >
                    <template #icon>
                        <FileText class="h-5 w-5" />
                    </template>
                </StatCard>
            </section>

            <!-- Quick actions -->
            <section class="clay-card-brand p-5 border-clay-200">
                <div>
                    <h3 class="text-base font-bold text-clay-900">Quick Actions</h3>
                    <p class="mt-0.5 text-xs text-clay-500">Access frequently used resident services.</p>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 xl:grid-cols-8">
                    <Link :href="route('resident.my-stay.index')" class="group rounded-xl clay-card border-clay-200 p-4 text-center transition-all hover:shadow-clay-raised-lg hover:border-brand-blue-200">
                        <Home class="mx-auto h-6 w-6 text-brand-blue-600" />
                        <p class="mt-2 text-xs font-semibold text-clay-700">My Stay</p>
                    </Link>

                    <Link :href="route('resident.leaves.index')" class="rounded-xl clay-card border-clay-200 p-4 text-center transition-all hover:shadow-clay-raised-lg hover:border-brand-blue-200">
                        <CalendarDays class="mx-auto h-6 w-6 text-brand-blue-600" />
                        <p class="mt-2 text-xs font-semibold text-clay-700">Apply Leave</p>
                    </Link>

                    <Link :href="route('resident.complaints.index')" class="rounded-xl clay-card border-clay-200 p-4 text-center transition-all hover:shadow-clay-raised-lg hover:border-amber-200">
                        <MessageSquareWarning class="mx-auto h-6 w-6 text-amber-600" />
                        <p class="mt-2 text-xs font-semibold text-clay-700">Complaint</p>
                    </Link>

                    <Link :href="route('resident.room-change-requests.index')" class="rounded-xl clay-card border-clay-200 p-4 text-center transition-all hover:shadow-clay-raised-lg hover:border-purple-200">
                        <Send class="mx-auto h-6 w-6 text-purple-600" />
                        <p class="mt-2 text-xs font-semibold text-clay-700">Room Request</p>
                    </Link>

                    <Link :href="route('resident.emergency.index')" class="rounded-xl clay-card border-red-200 p-4 text-center transition-all hover:shadow-clay-raised-lg hover:border-red-300">
                        <Siren class="mx-auto h-6 w-6 text-red-600" />
                        <p class="mt-2 text-xs font-semibold text-red-700">Emergency</p>
                    </Link>

                    <Link :href="route('resident.billing.index')" class="rounded-xl clay-card border-clay-200 p-4 text-center transition-all hover:shadow-clay-raised-lg hover:border-brand-green-200">
                        <CreditCard class="mx-auto h-6 w-6 text-brand-green-600" />
                        <p class="mt-2 text-xs font-semibold text-clay-700">Billing</p>
                    </Link>

                    <Link :href="route('resident.documents.index')" class="rounded-xl clay-card border-clay-200 p-4 text-center transition-all hover:shadow-clay-raised-lg hover:border-cyan-200">
                        <FolderOpen class="mx-auto h-6 w-6 text-cyan-600" />
                        <p class="mt-2 text-xs font-semibold text-clay-700">Documents</p>
                    </Link>

                    <Link :href="route('resident.vehicles.index')" class="rounded-xl clay-card border-clay-200 p-4 text-center transition-all hover:shadow-clay-raised-lg hover:border-clay-300">
                        <Bike class="mx-auto h-6 w-6 text-clay-600" />
                        <p class="mt-2 text-xs font-semibold text-clay-700">Vehicles</p>
                    </Link>
                </div>
            </section>

            <!-- Today menu and notices -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <section class="clay-card-brand border-clay-200">
                    <div class="flex items-center justify-between border-b border-clay-100 px-5 py-4">
                        <div>
                            <h3 class="flex items-center gap-2 text-sm font-bold text-clay-900">
                                <UtensilsCrossed class="h-4 w-4 text-orange-600" />
                                Today's Mess Menu
                            </h3>
                            <p class="text-xs text-clay-400">Meals planned for today.</p>
                        </div>
                        <Link :href="route('resident.mess-menu.index')" class="flex items-center gap-1 text-xs font-semibold text-brand-blue-600 hover:text-brand-blue-700 transition-colors">
                            Weekly menu
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div v-if="todayMenus?.length" class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2">
                        <div v-for="meal in meals" :key="meal.key" class="rounded-xl clay-card border-clay-200 p-4">
                            <div class="flex items-center gap-2">
                                <component :is="meal.icon" class="h-4 w-4 text-orange-600" />
                                <p class="text-xs font-bold text-clay-900">{{ meal.label }}</p>
                            </div>

                            <template v-if="menuFor(meal.key)">
                                <p class="mt-2 text-xs leading-5 text-clay-600">{{ splitItems(menuFor(meal.key).items).join(", ") }}</p>
                                <p v-if="menuFor(meal.key).special_notes" class="mt-2 text-[10px] text-amber-700">{{ menuFor(meal.key).special_notes }}</p>
                            </template>

                            <p v-else class="mt-2 text-xs text-clay-300">Not added</p>
                        </div>
                    </div>

                    <div v-else class="px-5 py-12 text-center">
                        <UtensilsCrossed class="mx-auto h-9 w-9 text-clay-300" />
                        <p class="mt-2 text-sm font-medium text-clay-500">Today's menu is not available</p>
                    </div>
                </section>

                <section class="clay-card-brand border-clay-200">
                    <div class="flex items-center justify-between border-b border-clay-100 px-5 py-4">
                        <div>
                            <h3 class="flex items-center gap-2 text-sm font-bold text-clay-900">
                                <Megaphone class="h-4 w-4 text-brand-blue-600" />
                                Latest Notices
                            </h3>
                            <p class="text-xs text-clay-400">{{ summaryCounts?.unread_notices || 0 }} unread notice{{ Number(summaryCounts?.unread_notices || 0) === 1 ? "" : "s" }}</p>
                        </div>
                        <Link :href="route('resident.notices.index')" class="flex items-center gap-1 text-xs font-semibold text-brand-blue-600 hover:text-brand-blue-700 transition-colors">
                            View all
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div v-if="recentNotices?.length" class="divide-y divide-clay-100">
                        <Link
                            v-for="notice in recentNotices"
                            :key="notice.id"
                            :href="route('resident.notices.show', { notice: notice.id })"
                            class="flex items-start gap-3 px-5 py-4 hover:bg-clay-50 transition-colors"
                        >
                            <div class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full" :class="notice.is_read ? 'bg-clay-200' : 'bg-brand-blue-600'"></div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-semibold text-clay-800">{{ notice.title }}</p>
                                    <span class="rounded-full border px-2 py-0.5 text-[9px] font-bold capitalize" :class="noticePriorityClass[notice.priority]">{{ notice.priority }}</span>
                                </div>

                                <p class="mt-1 line-clamp-2 text-xs leading-5 text-clay-500">{{ notice.summary || "Open the notice to view complete details." }}</p>
                                <p class="mt-2 text-[10px] text-clay-400">{{ formatDateTime(notice.published_at) }}</p>
                            </div>

                            <ArrowRight class="mt-1 h-4 w-4 shrink-0 text-clay-300" />
                        </Link>
                    </div>

                    <div v-else class="px-5 py-12 text-center">
                        <Megaphone class="mx-auto h-9 w-9 text-clay-300" />
                        <p class="mt-2 text-sm font-medium text-clay-500">No notices available</p>
                    </div>
                </section>
            </div>

            <!-- Billing lists -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <section class="clay-card-brand border-clay-200">
                    <div class="flex items-center justify-between border-b border-clay-100 px-5 py-4">
                        <div>
                            <h3 class="text-sm font-bold text-clay-900">Recent Invoices</h3>
                            <p class="text-xs text-clay-400">Your latest hostel charges.</p>
                        </div>
                        <Link :href="route('resident.billing.index')" class="flex items-center gap-1 text-xs font-semibold text-brand-blue-600 hover:text-brand-blue-700 transition-colors">
                            View all
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div v-if="recentInvoices?.length" class="divide-y divide-clay-100">
                        <div v-for="invoice in recentInvoices" :key="invoice.id" class="flex items-center gap-3 px-5 py-4">
                            <div class="clay-avatar h-10 w-10 clay-badge-blue">
                                <ReceiptText class="h-5 w-5" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-clay-800">{{ invoice.description || invoice.invoice_number }}</p>
                                <p class="mt-0.5 text-xs text-clay-400">Due {{ formatDate(invoice.due_date) }}</p>
                            </div>

                            <div class="text-right">
                                <p class="text-sm font-bold text-clay-900">{{ money(invoice.amount) }}</p>
                                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold capitalize" :class="statusClass(invoice.status)">{{ invoice.status }}</span>
                            </div>
                        </div>
                    </div>

                    <div v-else class="px-5 py-12 text-center">
                        <ReceiptText class="mx-auto h-9 w-9 text-clay-300" />
                        <p class="mt-2 text-sm font-medium text-clay-500">No invoices found</p>
                    </div>
                </section>

                <section class="clay-card-brand border-clay-200">
                    <div class="flex items-center justify-between border-b border-clay-100 px-5 py-4">
                        <div>
                            <h3 class="text-sm font-bold text-clay-900">Recent Payments</h3>
                            <p class="text-xs text-clay-400">Recently received payments.</p>
                        </div>
                        <Link :href="route('resident.payments.index')" class="flex items-center gap-1 text-xs font-semibold text-brand-blue-600 hover:text-brand-blue-700 transition-colors">
                            View payments
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div v-if="recentPayments?.length" class="divide-y divide-clay-100">
                        <div v-for="payment in recentPayments" :key="payment.id" class="flex items-center gap-3 px-5 py-4">
                            <div class="clay-avatar h-10 w-10 clay-badge-green">
                                <WalletCards class="h-5 w-5" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-clay-800">{{ payment.receipt_number || "Payment received" }}</p>
                                <p class="mt-0.5 text-xs capitalize text-clay-400">{{ payment.payment_mode }} · {{ formatDate(payment.payment_date) }}</p>
                            </div>

                            <p class="text-sm font-bold text-brand-green-700">{{ money(payment.amount) }}</p>
                        </div>
                    </div>

                    <div v-else class="px-5 py-12 text-center">
                        <WalletCards class="mx-auto h-9 w-9 text-clay-300" />
                        <p class="mt-2 text-sm font-medium text-clay-500">No payments found</p>
                    </div>
                </section>
            </div>

            <!-- Service status -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Link :href="route('resident.leaves.index')" class="rounded-clay-xxl clay-card border-clay-200 p-5 transition-all hover:shadow-clay-raised-lg hover:border-brand-blue-200">
                    <div class="flex items-start justify-between">
                        <CalendarDays class="h-5 w-5 text-brand-blue-600" />
                        <span v-if="leaveSummary?.latest" class="rounded-full px-2 py-0.5 text-[10px] font-semibold" :class="statusClass(leaveSummary.latest.final_status)">{{ humanize(leaveSummary.latest.final_status) }}</span>
                    </div>
                    <p class="mt-3 text-2xl font-bold text-clay-900">{{ summaryCounts?.pending_leaves || 0 }}</p>
                    <p class="text-xs text-clay-500">Pending leave requests</p>
                </Link>

                <Link :href="route('resident.complaints.index')" class="rounded-clay-xxl clay-card border-clay-200 p-5 transition-all hover:shadow-clay-raised-lg hover:border-amber-200">
                    <div class="flex items-start justify-between">
                        <MessageSquareWarning class="h-5 w-5 text-amber-600" />
                        <span v-if="latestComplaint" class="rounded-full px-2 py-0.5 text-[10px] font-semibold" :class="statusClass(latestComplaint.status)">{{ humanize(latestComplaint.status) }}</span>
                    </div>
                    <p class="mt-3 text-2xl font-bold text-clay-900">{{ summaryCounts?.open_complaints || 0 }}</p>
                    <p class="text-xs text-clay-500">Open complaints</p>
                </Link>

                <Link :href="route('resident.room-change-requests.index')" class="rounded-clay-xxl clay-card border-clay-200 p-5 transition-all hover:shadow-clay-raised-lg hover:border-purple-200">
                    <Send class="h-5 w-5 text-purple-600" />
                    <p class="mt-3 text-2xl font-bold text-clay-900">{{ summaryCounts?.pending_requests || 0 }}</p>
                    <p class="text-xs text-clay-500">Pending room requests</p>
                </Link>

                <Link :href="route('resident.notices.index')" class="rounded-clay-xxl clay-card border-clay-200 p-5 transition-all hover:shadow-clay-raised-lg hover:border-brand-blue-200">
                    <CircleAlert class="h-5 w-5 text-brand-blue-600" />
                    <p class="mt-3 text-2xl font-bold text-clay-900">{{ summaryCounts?.unread_notices || 0 }}</p>
                    <p class="text-xs text-clay-500">Unread notices</p>
                </Link>
            </section>

            <!-- KYC -->
            <Link :href="route('resident.documents.index')" class="block p-5" :class="kycClass">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <CheckCircle2 v-if="kycSummary?.status === 'complete'" class="mt-0.5 h-6 w-6 shrink-0 text-brand-green-600" />
                        <Clock3 v-else-if="kycSummary?.status === 'pending_verification'" class="mt-0.5 h-6 w-6 shrink-0 text-amber-600" />
                        <AlertTriangle v-else class="mt-0.5 h-6 w-6 shrink-0 text-red-600" />

                        <div>
                            <p class="text-sm font-bold text-clay-900">KYC: {{ humanize(kycSummary?.status) }}</p>
                            <p class="mt-1 text-xs text-clay-600">{{ kycSummary?.verified || 0 }} of {{ kycSummary?.required || 0 }} required documents verified.
                                <template v-if="Number(kycSummary?.missing || 0) > 0">{{ kycSummary.missing }} document{{ Number(kycSummary.missing) === 1 ? "" : "s" }} still missing.</template>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 text-sm font-semibold text-clay-900">
                        Manage Documents
                        <ArrowRight class="h-4 w-4" />
                    </div>
                </div>
            </Link>
        </div>
    </ResidentLayout>
</template>