<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, usePage, router } from "@inertiajs/vue3";

import { ref, onMounted, onBeforeUnmount } from "vue";

import {
    Building2,
    BedDouble,
    Users,
    Wallet,
    MessageSquareWarning,
    CalendarDays,
    TrendingUp,
    Download,
    ChevronRight,
    AlertTriangle,
    FileText,
    Clock,
    IndianRupee,
    Receipt,
    XCircle,
    CheckCircle,
    LogOut,
    CalendarCheck,
    ClipboardList,
    Siren,
    ClipboardCheck,
    UserCheck,
    Gavel,
    Ticket,
    Inbox,
} from "lucide-vue-next";

const props = defineProps({
    stats: Object,
    occupancyTrend: Array,
    recentActivity: Array,
    sessionBilling: Object,
    latestComplaints: Array,
    latestLeaves: Array,
    latestCheckouts: Array,
    latestRoomChanges: Array,
    latestNotices: Array,
    latestEmergencies: Array,
    latestApplications: Array,
    misReports: Array,
});

const liveLeaves = ref([...(props.latestLeaves ?? [])]);
const pendingLeavesCount = ref(props.stats?.leaves?.pending ?? 0);

const liveComplaints = ref([...(props.latestComplaints ?? [])]);
const pendingComplaintsCount = ref(props.stats?.complaints?.open ?? 0);

const liveCheckouts = ref([...(props.latestCheckouts ?? [])]);
const pendingCheckoutsCount = ref(props.stats?.checkouts?.pending ?? 0);

const liveRoomChanges = ref([...(props.latestRoomChanges ?? [])]);
const pendingRoomChangesCount = ref(props.stats?.roomChanges?.pending ?? 0);

const liveEmergencies = ref([...(props.latestEmergencies ?? [])]);
const pendingEmergenciesCount = ref(props.stats?.emergencies?.active ?? 0);

const liveApplications = ref([...(props.latestApplications ?? [])]);
const pendingApplicationsCount = ref(props.stats?.applications?.pending ?? 0);

const handleRealtimeNotification = (event) => {
    const notification = event?.detail;

    if (!notification?.type) {
        return;
    }

    const p = notification.payload ?? {};

    // -----------------------------------------
    // New Leave Request
    // -----------------------------------------

    if (notification.type === "leave_request_created") {
        const leaveId = p.leave_id ?? notification.id ?? Date.now();

        // Prevent duplicate entries
        if (
            !liveLeaves.value.some(
                (leave) => Number(leave.id) === Number(leaveId),
            )
        ) {
            liveLeaves.value.unshift({
                id: leaveId,
                residentName: p.residentName ?? "Resident",
                reason: p.reason ?? "",
                fromDate: p.fromDate ?? null,
                toDate: p.toDate ?? null,
                status: p.status ?? "parent_approval_pending",
            });

            liveLeaves.value = liveLeaves.value.slice(0, 5);

            pendingLeavesCount.value += 1;
        }

        return;
    }

    // -----------------------------------------
    // New Complaint
    // -----------------------------------------
    if (notification.type === "complaint_submitted") {
        const complaintId = p.complaint_id ?? notification.id ?? Date.now();

        // Prevent duplicate entries
        if (
            !liveComplaints.value.some(
                (complaint) => Number(complaint.id) === Number(complaintId),
            )
        ) {
            liveComplaints.value.unshift({
                id: complaintId,
                residentName: p.residentName ?? "Resident",
                complaintType: p.complaintType ?? "Complaint",
                reason: p.reason ?? "",
                createdAt: p.createdAt ?? null,
                status: p.status ?? "open",
            });

            liveComplaints.value = liveComplaints.value.slice(0, 5);

            pendingComplaintsCount.value += 1;
        }

        return;
    }

    if (notification.type === "checkout_request_created") {
        const checkoutId = p.checkout_id ?? notification.id ?? Date.now();

        // Prevent duplicate entries
        if (
            !liveCheckouts.value.some(
                (checkout) => Number(checkout.id) === Number(checkoutId),
            )
        ) {
            liveCheckouts.value.unshift({
                id: checkoutId,
                residentName: p.residentName ?? "Resident",
                reason: p.reason ?? "",
                checkoutDate: p.checkoutDate ?? null,
                status: p.status ?? "pending",
            });

            liveCheckouts.value = liveCheckouts.value.slice(0, 5);

            pendingCheckoutsCount.value += 1;
        }

        return;
    }

    if (notification.type === "room_change_request_created") {
        const roomChangeId = p.room_change_id ?? notification.id ?? Date.now();

        // Prevent duplicate entries
        if (
            !liveRoomChanges.value.some(
                (roomChange) => Number(roomChange.id) === Number(roomChangeId),
            )
        ) {
            liveRoomChanges.value.unshift({
                id: roomChangeId,
                residentName: p.residentName ?? "Resident",
                reason: p.reason ?? "",
                status: p.status ?? "pending",
                createdAt: p.createdAt ?? null,
            });

            liveRoomChanges.value = liveRoomChanges.value.slice(0, 5);

            pendingRoomChangesCount.value += 1;
        }

        return;
    }

    if (notification.type === "emergency_alert_raised") {
        const alertId = p.alert_id ?? notification.id ?? Date.now();

        if (
            !liveEmergencies.value.some(
                (alert) => Number(alert.id) === Number(alertId),
            )
        ) {
            liveEmergencies.value.unshift({
                id: alertId,
                residentName: p.residentName ?? "Resident",
                category: p.category ?? "Emergency",
                description: p.description ?? "",
                location: p.location ?? "",
                status: p.status ?? "active",
                createdAt: p.createdAt ?? null,
            });

            liveEmergencies.value = liveEmergencies.value.slice(0, 5);

            pendingEmergenciesCount.value += 1;
        }

        return;
    }

    if (notification.type === "registration_created") {
        const appId = p.application_id ?? notification.id ?? Date.now();

        if (
            !liveApplications.value.some(
                (app) => Number(app.id) === Number(appId)
            )
        ) {
            liveApplications.value.unshift({
                id: appId,
                applicationNo: p.application_no ?? '-',
                studentName: p.studentName ?? "Student",
                roomType: p.room_type ?? '-',
                paymentMethod: p.payment_method ?? '-',
                status: p.status ?? "pending",
                paymentStatus: p.payment_status ?? "pending",
                createdAt: p.createdAt ?? null,
            });

            liveApplications.value =
                liveApplications.value.slice(0, 5);

            pendingApplicationsCount.value += 1;
        }

        return;
    }
};

onMounted(() => {
    window.addEventListener(
        "app-notification-received",
        handleRealtimeNotification,
    );

    window.addEventListener("app-notification-received", (event) => {});
});

onBeforeUnmount(() => {
    window.removeEventListener(
        "app-notification-received",
        handleRealtimeNotification,
    );
});

const occupancyRate = () => {
    const cap = props.stats.rooms.totalCapacity || 0;
    const occ = props.stats.rooms.occupiedBeds || 0;
    return cap ? Math.round((occ / cap) * 100) : 0;
};

const cards = [
    {
        label: "Total Buildings",
        value: () => props.stats.buildings.total,
        sub: () => `${props.stats.buildings.active} active`,
        icon: Building2,
        color: "blue",
        route: "buildings.index",
    },
    {
        label: "Active Residents",
        value: () => props.stats.residents.active,
        sub: () => `${props.stats.residents.total} total`,
        icon: Users,
        color: "green",
        route: "residents.index",
        filter: { status: "active" },
    },
    {
        label: "Occupancy Rate",
        value: () => occupancyRate() + "%",
        sub: () => "of total capacity",
        icon: TrendingUp,
        color: "amber",
        route: "analytics.index",
    },
    {
        label: "Vacant Beds",
        value: () => props.stats.beds.vacant,
        sub: () => `of ${props.stats.beds.total} total`,
        icon: BedDouble,
        color: "green",
        route: "rooms.index",
        filter: { vacancy: "true" },
    },
    // {
    //     label: "Fee Collection",
    //     value: () =>
    //         "₹" +
    //         Number(props.stats.fees.paidAmount || 0).toLocaleString("en-IN"),
    //     sub: () => `${props.stats.fees.pending} pending invoices`,
    //     icon: Wallet,
    //     color: "blue",
    // },
    {
        label: "Open Complaints",
        value: () => pendingComplaintsCount.value,
        sub: () => `${props.stats.complaints.resolved} resolved`,
        icon: MessageSquareWarning,
        color: "red",
        route: "complaints.index",
        filter: { status: "open" },
    },
    {
        label: "Pending Leaves",
        value: () => pendingLeavesCount.value,
        sub: () => `${props.stats.leaves.approved} approved`,
        icon: CalendarDays,
        color: "purple",
        route: "leaves.index",
        filter: { final_status: "parent_approval_pending" },
    },
    {
        label: "Pending Checkouts",
        value: () => pendingCheckoutsCount.value,
        sub: () => `${props.stats.checkouts.readyForExit} ready for exit`,
        icon: LogOut,
        color: "amber",
        route: "checkout-requests.index",
        filter: { status: "pending" },
    },
    {
        label: "Room Changes",
        value: () => pendingRoomChangesCount.value,
        sub: () => `${props.stats.roomChanges.approved} approved`,
        icon: ClipboardList,
        color: "indigo",
        route: "room-change-requests.index",
        filter: { status: "pending" },
    },
    {
        label: "Active Notices",
        value: () => props.stats.notices.published,
        sub: () =>
            props.stats.notices.requiresAck > 0
                ? props.stats.notices.requiresAck + " need acknowledgement"
                : "no ack required",
        icon: Inbox,
        color: "blue",
        route: "notices.index",
        filter: { status: "published" },
    },
    {
        label: "Emergency Alerts",
        value: () => pendingEmergenciesCount.value,
        sub: () =>
            props.stats.emergencies.escalated > 0
                ? props.stats.emergencies.escalated + " escalated"
                : "all clear",
        icon: Siren,
        color: "red",
        route: "emergency.index",
        filter: { status: "active" },
    },
    {
        label: "Applications",
        value: () => pendingApplicationsCount.value,
        sub: () => `${props.stats.applications.approved} approved`,
        icon: UserCheck,
        color: "teal",
        route: "admin.registrations.index",
        filter: { status: "pending" },
    },
];

const colorClasses = {
    blue: { bg: 'bg-brand-blue-50', icon: 'bg-brand-blue-100 text-brand-blue-700', border: 'border-brand-blue-200', text: 'text-brand-blue-700' },
    purple: { bg: 'bg-purple-50', icon: 'bg-purple-100 text-purple-700', border: 'border-purple-200', text: 'text-purple-700' },
    green: { bg: 'bg-brand-green-50', icon: 'bg-brand-green-100 text-brand-green-700', border: 'border-brand-green-200', text: 'text-brand-green-700' },
    amber: { bg: 'bg-amber-50', icon: 'bg-amber-100 text-amber-700', border: 'border-amber-200', text: 'text-amber-700' },
    red: { bg: 'bg-red-50', icon: 'bg-red-100 text-red-700', border: 'border-red-200', text: 'text-red-700' },
    indigo: { bg: 'bg-indigo-50', icon: 'bg-indigo-100 text-indigo-700', border: 'border-indigo-200', text: 'text-indigo-700' },
    teal: { bg: 'bg-teal-50', icon: 'bg-teal-100 text-teal-700', border: 'border-teal-200', text: 'text-teal-700' },
};

const maxTrend = () => Math.max(...props.occupancyTrend.map((m) => m.total), 1);

// Navigation functions for stat cards
const navigateTo = (url) => {
    router.visit(url);
};

const navigateWithFilter = (baseRoute, params = {}) => {
    const query = new URLSearchParams(params).toString();
    const url = route(baseRoute) + (query ? `?${query}` : '');
    router.visit(url);
};

const statusColors = {
    open: "clay-badge-red",
    in_progress: "clay-badge-amber",
    pending: "clay-badge-amber",
    parent_approval_pending: "clay-badge-amber",
    approved: "clay-badge-green",
    resolved: "clay-badge-green",
    under_admin_review: "clay-badge-amber",
    assigned_to_warden: "clay-badge-blue",
    warden_review_in_progress: "clay-badge-purple",
    warden_approved: "clay-badge-green",
    ready_for_exit: "clay-badge-teal",
    completed: "clay-badge-gray",
    active: "clay-badge-red",
    escalated: "bg-orange-100 text-orange-700",
    published: "clay-badge-green",
    rejected: "clay-badge-red",
    cancelled: "clay-badge-gray",
};

const formatCurrency = (amount) => {
    return (
        "₹" +
        Number(amount || 0).toLocaleString("en-IN", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })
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

const activityIcon = (icon) => {
    const map = {
        Users,
        LogOut,
        CheckCircle,
        CalendarCheck,
        ClipboardList,
        Siren,
        Ticket,
    };
    return map[icon] || Users;
};

const activityColor = (color) => {
    const map = {
        green: "border border-green-200",
        blue: "border border-brand-blue-200",
        purple: "border border-purple-200",
        red: "border border-red-200",
        amber: "border border-amber-200",
    };
    return map[color] || "clay-badge-gray";
};

const iconColor = (color) => {
    const map = {
        green: "text-green-600",
        blue: "text-brand-blue-600",
        purple: "text-purple-600",
        red: "text-red-600",
        amber: "text-amber-600",
    };
    return map[color] || "text-gray-600";
};
</script>

<template>
    <Head title="Dashboard" />
    <AuthenticatedLayout>
        <template #header>Dashboard</template>

        <div class="space-y-6">
            <!-- Header -->
            <div>
                <h1 class="text-2xl font-bold text-clay-900">Dashboard</h1>
                <p class="text-sm text-clay-600 mt-0.5">Real-time overview of all your hostels</p>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    v-for="card in cards"
                    :key="card.label"
                    class="clay-card-brand p-4 relative overflow-hidden cursor-pointer hover:shadow-clay-raised-lg transition-all duration-200"
                    :class="colorClasses[card.color].border"
                    @click="card.filter ? navigateWithFilter(card.route, card.filter) : navigateTo(route(card.route))"
                >
                    <div class="absolute inset-0 bg-gradient-to-br from-transparent via-white/50 to-transparent" />
                    <div class="relative flex items-start justify-between">
                        <div>
                            <p class="text-xs text-clay-600">{{ card.label }}</p>
                            <p class="text-2xl font-bold text-clay-900 mt-1">{{ card.value() }}</p>
                            <p class="text-xs text-clay-500 mt-1">{{ card.sub() }}</p>
                        </div>
                        <div class="h-9 w-9 rounded-lg flex items-center justify-center" :class="colorClasses[card.color].icon">
                            <component :is="card.icon" class="h-4.5 w-4.5" />
                        </div>
                    </div>
                    <!-- Click indicator -->
                    <div class="absolute bottom-0 right-0 opacity-0 hover:opacity-100 transition-opacity duration-200 p-2">
                        <ChevronRight class="w-4 h-4 text-clay-400" />
                    </div>
                </div>
            </div>

            <!-- Row 1: Occupancy Trend + Session Billing -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <!-- Occupancy Trend -->
                <div class="lg:col-span-2 clay-card-brand p-5 border-brand-blue-200 cursor-pointer hover:shadow-clay-raised-lg transition-all duration-200" @click="navigateTo(route('analytics.index'))">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-semibold text-clay-900">Occupancy Trend</h2>
                        <ChevronRight class="w-4 h-4 text-clay-400 opacity-0 group-hover:opacity-100 transition-opacity" />
                    </div>
                    <div class="flex items-end gap-2 h-40">
                        <div
                            v-for="m in occupancyTrend"
                            :key="m.month"
                            class="flex-1 flex flex-col items-center gap-1"
                        >
                            <div class="w-full flex flex-col justify-end h-32 gap-0.5">
                                <div
                                    class="w-full rounded-t"
                                    :style="{
                                        height: (m.occupied / maxTrend()) * 100 + '%',
                                        background: 'linear-gradient(180deg, #002375, #4338ca)',
                                    }"
                                />
                            </div>
                            <span class="text-[10px] text-clay-600">{{ m.month }}</span>
                        </div>
                    </div>
                </div>

                <!-- Session-wise Billing -->
                <div class="clay-card-brand p-5 border-brand-green-200 cursor-pointer hover:shadow-clay-raised-lg transition-all duration-200" @click="navigateTo(route('billing.index'))">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-semibold text-clay-900">Collection</h2>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-medium text-brand-green-700 clay-badge-green">{{ sessionBilling?.collectionRate ?? 0 }}%</span>
                            <ChevronRight class="w-4 h-4 text-clay-400 opacity-0 group-hover:opacity-100 transition-opacity" />
                        </div>
                    </div>

                    <!-- Donut Chart -->
                    <div class="relative w-28 h-28 mx-auto mb-4">
                        <svg class="w-full h-full -rotate-90" viewBox="0 0 36 36">
                            <path class="text-clay-200" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="currentColor" stroke-width="3" />
                            <path class="text-brand-green-500" :stroke-dasharray="`${sessionBilling?.collectionRate ?? 0}, 100`" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-lg font-bold text-clay-800">{{ sessionBilling?.collectionRate ?? 0 }}%</span>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex justify-between text-sm">
                            <span class="text-clay-700">Session Name</span>
                            <span class="font-medium text-clay-900 text-right">{{ sessionBilling?.name ?? "-" }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-clay-700">Total Bills</span>
                            <span class="font-semibold text-clay-900">{{ (sessionBilling?.totalBills ?? 0).toLocaleString() }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-clay-700">Paid Bills</span>
                            <span class="font-semibold text-brand-green-600">{{ (sessionBilling?.paidBills ?? 0).toLocaleString() }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-clay-700">Pending Bills</span>
                            <span class="font-semibold text-red-600">{{ (sessionBilling?.pendingBills ?? 0).toLocaleString() }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-clay-700">Refunded Bills</span>
                            <span class="font-semibold text-clay-900">{{ (sessionBilling?.refundedBills ?? 0).toLocaleString() }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-clay-700">Bills Processed</span>
                            <span class="font-semibold text-clay-900">{{ (sessionBilling?.billsProcessed ?? 0).toLocaleString() }}/{{ (sessionBilling?.totalBills ?? 0).toLocaleString() }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 2: Complaints + Checkout Requests -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <!-- Open Complaints -->
                <div class="clay-card-brand p-5 border-red-200 cursor-pointer hover:shadow-clay-raised-lg transition-all duration-200" @click="navigateWithFilter('complaints.index', { status: 'open' })">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-semibold text-clay-900 flex items-center gap-2">
                            <AlertTriangle class="w-4 h-4 text-red-500" />
                            Open Complaints
                        </h2>
                        <ChevronRight class="w-4 h-4 text-clay-400" />
                    </div>
                    <div class="space-y-3">
                        <div
                            v-if="liveComplaints.length"
                            v-for="complaint in liveComplaints"
                            :key="complaint.id"
                        >
                            <a
                                :href="route('complaints.index', { status: complaint.status })"
                                class="flex items-center justify-between p-3 rounded-xl clay-card hover:shadow-clay-raised-lg transition-all duration-200 border-clay-200"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="clay-avatar h-8 w-8 border border-red-200">
                                        <MessageSquareWarning class="h-4 w-4 text-red-500" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-clay-900 truncate">{{ complaint.category ?? complaint.complaintType }}</p>
                                        <p class="text-xs text-clay-600">{{ complaint.residentName }}</p>
                                        <p class="text-xs text-clay-500 mt-0.5 line-clamp-1">{{ complaint.description ?? complaint.reason }}</p>
                                    </div>
                                </div>
                                <span class="px-2 py-1 rounded-full text-[10px] font-medium uppercase tracking-wide flex-shrink-0 ml-2" :class="statusColors[complaint.status]">
                                    {{ complaint.status.replace("_", " ") }}
                                </span>
                            </a>
                        </div>
                        <div v-else class="text-sm text-clay-600 text-center py-4 flex flex-col items-center gap-2 clay-empty">
                            <XCircle class="w-8 h-8 text-clay-300" />
                            No open complaints
                        </div>
                    </div>
                </div>

                <!-- Checkout Requests -->
                <div class="clay-card-brand p-5 border-amber-200 cursor-pointer hover:shadow-clay-raised-lg transition-all duration-200" @click="navigateWithFilter('checkout-requests.index', { status: 'pending' })">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-semibold text-clay-900 flex items-center gap-2">
                            <LogOut class="w-4 h-4 text-amber-500" />
                            Checkout Requests
                        </h2>
                        <ChevronRight class="w-4 h-4 text-clay-400" />
                    </div>
                    <div class="space-y-3">
                        <div
                            v-if="liveCheckouts?.length"
                            v-for="checkout in liveCheckouts"
                            :key="checkout.id"
                        >
                            <a
                                :href="route('checkout-requests.show', { id: checkout.id })"
                                class="flex items-center justify-between p-3 rounded-xl clay-card hover:shadow-clay-raised-lg transition-all duration-200 border-clay-200"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="clay-avatar h-8 w-8 border border-amber-200">
                                        <LogOut class="h-4 w-4 text-amber-500" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-clay-900 truncate">{{ checkout.residentName }}</p>
                                        <p class="text-xs text-clay-600">Checkout request</p>
                                        <p class="text-xs text-clay-500 mt-0.5">{{ formatDate(checkout.createdAt) }}</p>
                                    </div>
                                </div>
                                <span class="px-2 py-1 rounded-full text-[10px] font-medium uppercase tracking-wide flex-shrink-0 ml-2" :class="statusColors[checkout.status]">
                                    {{ checkout.status.replace(/_/g, " ") }}
                                </span>
                            </a>
                        </div>
                        <div v-else class="text-sm text-clay-600 text-center py-4 flex flex-col items-center gap-2 clay-empty">
                            <XCircle class="w-8 h-8 text-clay-300" />
                            No pending checkout requests
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 3: Leaves + Room Changes + Notices -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <!-- Leave Requests -->
                <div class="clay-card-brand p-5 border-purple-200 cursor-pointer hover:shadow-clay-raised-lg transition-all duration-200" @click="navigateWithFilter('leaves.index', { final_status: 'parent_approval_pending' })">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-semibold text-clay-900 flex items-center gap-2">
                            <CalendarDays class="w-4 h-4 text-purple-500" />
                            Leave Requests
                        </h2>
                        <ChevronRight class="w-4 h-4 text-clay-400" />
                    </div>
                    <div class="space-y-3">
                        <div
                            v-if="liveLeaves.length"
                            v-for="leave in liveLeaves"
                            :key="leave.id"
                        >
                            <a
                                :href="route('leaves.index', { final_status: leave.status })"
                                class="flex items-start gap-3 p-3 rounded-xl clay-card hover:shadow-clay-raised-lg transition-all duration-200 border-clay-200"
                            >
                                <div class="clay-avatar h-8 w-8 border border-purple-200">
                                    <Users class="h-4 w-4 text-purple-500" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between">
                                        <p class="text-sm font-medium text-clay-900 truncate">{{ leave.residentName }}</p>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-medium uppercase flex-shrink-0 ml-2" :class="statusColors[leave.status]">
                                            {{ leave.status.replace("_", " ") }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-clay-600 mt-0.5 line-clamp-1">{{ leave.reason }}</p>
                                    <div class="flex items-center gap-1 mt-1.5 text-xs text-clay-500">
                                        <Clock class="w-3 h-3" />
                                        <span>{{ formatDate(leave.fromDate) }} - {{ formatDate(leave.toDate) }}</span>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <div v-else class="text-sm text-clay-600 text-center py-4 flex flex-col items-center gap-2 clay-empty">
                            <XCircle class="w-8 h-8 text-clay-300" />
                            No pending leave requests
                        </div>
                    </div>
                </div>

                <!-- Room Change Requests -->
                <div class="clay-card-brand p-5 border-indigo-200 cursor-pointer hover:shadow-clay-raised-lg transition-all duration-200" @click="navigateWithFilter('room-change-requests.index', { status: 'pending' })">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-semibold text-clay-900 flex items-center gap-2">
                            <ClipboardList class="w-4 h-4 text-indigo-500" />
                            Room Change Requests
                        </h2>
                        <ChevronRight class="w-4 h-4 text-clay-400" />
                    </div>
                    <div class="space-y-3">
                        <div
                            v-if="liveRoomChanges?.length"
                            v-for="change in liveRoomChanges"
                            :key="change.id"
                        >
                            <a
                                :href="route('room-change-requests.index', { status: change.status })"
                                class="flex items-start gap-3 p-3 rounded-xl clay-card hover:shadow-clay-raised-lg transition-all duration-200 border-clay-200"
                            >
                                <div class="clay-avatar h-8 w-8 border border-indigo-200">
                                    <ClipboardList class="h-4 w-4 text-indigo-500" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-clay-900 truncate">{{ change.residentName }}</p>
                                    <p class="text-xs text-clay-600 mt-0.5 line-clamp-1">{{ change.reason }}</p>
                                    <p class="text-xs text-clay-500 mt-0.5">{{ formatDate(change.createdAt) }}</p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-medium uppercase flex-shrink-0 ml-2" :class="statusColors[change.status]">
                                    {{ change.status }}
                                </span>
                            </a>
                        </div>
                        <div v-else class="text-sm text-clay-600 text-center py-4 flex flex-col items-center gap-2 clay-empty">
                            <XCircle class="w-8 h-8 text-clay-300" />
                            No pending room changes
                        </div>
                    </div>
                </div>

                <!-- Notices -->
                <div class="clay-card-brand p-5 border-brand-blue-200 cursor-pointer hover:shadow-clay-raised-lg transition-all duration-200" @click="navigateWithFilter('notices.index', { status: 'published' })">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-semibold text-clay-900 flex items-center gap-2">
                            <Inbox class="w-4 h-4 text-brand-blue-500" />
                            Published Notices
                        </h2>
                        <ChevronRight class="w-4 h-4 text-clay-400" />
                    </div>
                    <div class="space-y-3">
                        <div
                            v-if="latestNotices?.length"
                            v-for="notice in latestNotices"
                            :key="notice.id"
                        >
                            <a
                                :href="route('notices.index', { status: 'published' })"
                                class="flex items-start gap-3 p-3 rounded-xl clay-card hover:shadow-clay-raised-lg transition-all duration-200 border-clay-200"
                            >
                                <div class="clay-avatar h-8 w-8 border border-brand-blue-200">
                                    <Inbox class="h-4 w-4 text-brand-blue-500" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-1">
                                        <p class="text-sm font-medium text-clay-900 truncate">{{ notice.title }}</p>
                                        <span v-if="notice.requiresAck" class="px-1.5 py-0.5 rounded text-[9px] font-medium clay-badge-amber">ACK</span>
                                    </div>
                                    <p class="text-xs text-clay-600 capitalize mt-0.5">{{ notice.category }}</p>
                                    <p class="text-xs text-clay-500 mt-0.5">{{ formatDate(notice.publishedAt) }}</p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-medium uppercase flex-shrink-0 ml-2" :class="statusColors[notice.priority] || 'clay-badge-gray'">
                                    {{ notice.priority }}
                                </span>
                            </a>
                        </div>
                        <div v-else class="text-sm text-clay-600 text-center py-4 flex flex-col items-center gap-2 clay-empty">
                            <XCircle class="w-8 h-8 text-clay-300" />
                            No published notices
                        </div>
                    </div>
                </div>

                <!-- Emergency Alerts -->
                <div class="clay-card-brand p-5 border-red-200 cursor-pointer hover:shadow-clay-raised-lg transition-all duration-200" @click="navigateWithFilter('emergency.index', { status: 'active' })">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-semibold text-clay-900 flex items-center gap-2">
                            <Siren class="w-4 h-4 text-red-500" />
                            Emergency Alerts
                        </h2>
                        <ChevronRight class="w-4 h-4 text-clay-400" />
                    </div>
                    <div class="space-y-3">
                        <div
                            v-if="liveEmergencies?.length"
                            v-for="alert in liveEmergencies"
                            :key="alert.id"
                        >
                            <a href="support/emergency" class="flex items-start gap-3 p-3 rounded-xl clay-card hover:shadow-clay-raised-lg transition-all duration-200 border-clay-200 bg-red-50/30 border-red-200">
                                <div class="clay-avatar h-8 w-8 border border-red-200">
                                    <Siren class="h-4 w-4 text-red-500" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-clay-900 truncate">{{ alert.residentName }}</p>
                                    <p class="text-xs font-medium text-red-600 mt-0.5">{{ alert.category_label }}</p>
                                    <p class="text-xs text-clay-600 mt-0.5 line-clamp-1">{{ alert.description }}</p>
                                    <p v-if="alert.location" class="text-xs text-clay-500 mt-0.5">{{ alert.location }}</p>
                                    <p class="text-xs text-clay-500 mt-0.5">{{ formatDate(alert.createdAt) }}</p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-medium uppercase flex-shrink-0 ml-2" :class="statusColors[alert.status]">
                                    {{ alert.status }}
                                </span>
                            </a>
                        </div>
                        <div v-else class="text-sm text-clay-600 text-center py-4 flex flex-col items-center gap-2 clay-empty">
                            <XCircle class="w-8 h-8 text-clay-300" />
                            No active emergency alerts
                        </div>
                    </div>
                </div>

                <!-- Registration Applications -->
                <div class="clay-card-brand p-5 border-teal-200 cursor-pointer hover:shadow-clay-raised-lg transition-all duration-200" @click="navigateWithFilter('admin.registrations.index', { status: 'pending' })">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-semibold text-clay-900 flex items-center gap-2">
                            <UserCheck class="w-4 h-4 text-teal-500" />
                            Applications
                        </h2>
                        <ChevronRight class="w-4 h-4 text-clay-400" />
                    </div>
                    <div class="space-y-3">
                        <div
                            v-if="liveApplications?.length"
                            v-for="app in liveApplications"
                            :key="app.id"
                        >
                            <a
                                :href="route('admin.registrations.show', app.id)"
                                class="flex items-center justify-between p-3 rounded-xl clay-card hover:shadow-clay-raised-lg transition-all duration-200 border-clay-200"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="clay-avatar h-8 w-8 border border-teal-200">
                                        <UserCheck class="h-4 w-4 text-teal-500" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-clay-900 truncate">{{ app.studentName }}</p>
                                        <p class="text-xs text-clay-600">{{ app.applicationNo }}</p>
                                    </div>
                                </div>
                                <div class="flex flex-col items-end gap-1 flex-shrink-0">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-medium" :class="statusColors[app.status] || 'clay-badge-gray'">
                                        {{ app.status }}
                                    </span>
                                    <span v-if="app.paymentStatus === 'pending'" class="text-[10px] text-amber-600 font-medium">Payment pending</span>
                                </div>
                            </a>
                        </div>
                        <div v-else class="text-sm text-clay-600 text-center py-4 flex flex-col items-center gap-2 clay-empty">
                            <XCircle class="w-8 h-8 text-clay-300" />
                            No pending applications
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="clay-card-brand p-5 border-clay-200">
                    <h2 class="text-sm font-semibold text-clay-900 mb-4">Recent Activity</h2>
                    <ul class="space-y-3">
                        <li v-for="a in recentActivity" :key="a.id + a.type" class="flex items-start gap-2 text-sm">
                            <div class="clay-avatar h-6 w-6 mt-0.5 shrink-0" :class="activityColor(a.color)">
                                <component :is="activityIcon(a.icon)" class="h-3 w-3" :class="iconColor(a.color)" />
                            </div>
                            <div>
                                <p class="text-clay-700"><span class="font-medium">{{ a.name }}</span> {{ a.action }}</p>
                                <p class="text-xs text-clay-500">{{ formatDate(a.date) }}</p>
                            </div>
                        </li>
                        <li v-if="!recentActivity.length" class="text-sm text-clay-600 text-center py-4 clay-empty">No recent activity</li>
                    </ul>
                </div>
            </div>

            <!-- Row 5: MIS Reports -->
            <!-- <div class="clay-card-brand p-5 border-clay-200">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-semibold text-clay-900 flex items-center gap-2">
                        <FileText class="w-4 h-4 text-brand-blue-500" />
                        Monthly MIS Reports
                    </h2>
                </div>
                <div class="space-y-3">
                    <div
                        v-for="report in misReports"
                        :key="report.id"
                        class="flex items-center justify-between p-3 rounded-xl clay-card hover:shadow-clay-raised-lg transition-all duration-200 border-clay-200 bg-brand-blue-50/50"
                    >
                        <div class="flex items-center gap-3">
                            <div class="clay-avatar h-8 w-8 clay-badge-blue">
                                <FileText class="h-4 w-4" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-clay-900">{{ report.label }}</p>
                                <p class="text-xs text-clay-600">Generated {{ formatDate(report.generatedAt) }}</p>
                            </div>
                        </div>
                        <a
                            :href="report.url"
                            target="_blank"
                            class="clay-btn-secondary p-2 rounded-lg transition-colors"
                            title="Download Report"
                        >
                            <Download class="h-4 w-4" />
                        </a>
                    </div>
                    <div v-if="!misReports?.length" class="text-sm text-clay-600 text-center py-4 clay-empty">No reports available</div>
                </div>
            </div> -->
        </div>
    </AuthenticatedLayout>
</template>