<script setup>
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Modal from "@/Components/Modal.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import ResidentLayout from "@/Layouts/ResidentLayout.vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import {
    AlertOctagon,
    AlertTriangle,
    Brain,
    CheckCircle2,
    ChevronRight,
    CircleAlert,
    Clock3,
    Flame,
    HeartPulse,
    HelpCircle,
    Home,
    MapPin,
    MessageSquareText,
    ShieldAlert,
    Siren,
    Sparkles,
    Utensils,
    UserRoundX,
    Waves,
    X,
} from "lucide-vue-next";
import { computed, ref } from "vue";

const props = defineProps({
    alerts: {
        type: Object,
        required: true,
    },

    stats: {
        type: Object,
        default: () => ({}),
    },

    filters: {
        type: Object,
        default: () => ({}),
    },

    currentStay: {
        type: Object,
        default: null,
    },

    hasActiveAlert: {
        type: Boolean,
        default: false,
    },
});

const createOpen = ref(false);
const confirmOpen = ref(false);

const filterStatus = ref(props.filters?.status || "all");

const filterCategory = ref(props.filters?.category || "all");

const form = useForm({
    category: "medical",
    description: "",
    location: "",
});

const categories = [
    {
        value: "medical",
        label: "Medical Emergency",
        description:
            "Injury, severe illness, breathing issue, unconsciousness or urgent medical help.",
        icon: HeartPulse,
        className: "clay-badge-danger",
    },
    {
        value: "fire",
        label: "Fire",
        description:
            "Fire, smoke, burning smell, electrical spark or gas-related danger.",
        icon: Flame,
        className: "clay-badge-warning",
    },
    {
        value: "theft",
        label: "Theft",
        description:
            "Theft, missing belongings, suspicious person or attempted break-in.",
        icon: ShieldAlert,
        className: "clay-badge-warning",
    },
    {
        value: "stuck_in_lift",
        label: "Stuck in Lift",
        description: "Lift is stuck or you are unable to exit safely.",
        icon: AlertOctagon,
        className: "clay-badge-info",
    },
    {
        value: "need_food",
        label: "Need Food",
        description:
            "Food is urgently required due to illness, isolation or another emergency.",
        icon: Utensils,
        className: "clay-badge-success",
    },
    {
        value: "disaster",
        label: "Disaster",
        description:
            "Flooding, earthquake, structural damage or another major emergency.",
        icon: Waves,
        className: "clay-badge-primary",
    },
    {
        value: "domestic_violence",
        label: "Domestic Violence",
        description:
            "Immediate support is needed regarding abuse or domestic violence.",
        icon: UserRoundX,
        className: "clay-badge-danger",
    },
    {
        value: "threat",
        label: "Threat",
        description: "Someone is threatening, stalking or intimidating you.",
        icon: ShieldAlert,
        className: "clay-badge-danger",
    },
    {
        value: "violence",
        label: "Violence",
        description:
            "Physical fight, assault or violent behaviour is occurring.",
        icon: AlertTriangle,
        className: "clay-badge-danger",
    },
    {
        value: "suicidal",
        label: "Self-Harm Emergency",
        description:
            "You or someone nearby may be at immediate risk of self-harm.",
        icon: Brain,
        className: "clay-badge-danger",
    },
    {
        value: "mental_depression",
        label: "Mental Health Emergency",
        description:
            "Severe distress, panic, depression or urgent emotional support is needed.",
        icon: Brain,
        className: "clay-badge-primary",
    },
    {
        value: "others",
        label: "Other Emergency",
        description:
            "Any urgent situation that does not match the available categories.",
        icon: HelpCircle,
        className: "clay-badge-info",
    },
];

const statusOptions = [
    {
        value: "all",
        label: "All Alerts",
    },
    {
        value: "active",
        label: "Active",
    },
    {
        value: "escalated",
        label: "Escalated",
    },
    {
        value: "resolved",
        label: "Resolved",
    },
];

const statusClasses = {
    active: "clay-badge-red",
    escalated: "clay-badge-amber",
    resolved: "clay-badge-green",
};

const statusIcon = (status) => {
    if (status === "resolved") {
        return CheckCircle2;
    }

    if (status === "escalated") {
        return AlertTriangle;
    }

    return Siren;
};

const categoryIcon = (category) => {
    return (
        categories.find((item) => item.value === category)?.icon || CircleAlert
    );
};

const selectedCategory = computed(() => {
    return categories.find((category) => category.value === form.category);
});

const applyFilters = () => {
    router.get(
        route("resident.emergency.index"),
        {
            status:
                filterStatus.value !== "all" ? filterStatus.value : undefined,

            category:
                filterCategory.value !== "all"
                    ? filterCategory.value
                    : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const clearFilters = () => {
    filterStatus.value = "all";
    filterCategory.value = "all";

    router.get(
        route("resident.emergency.index"),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const openAlertModal = () => {
    form.reset();
    form.clearErrors();

    form.category = "medical";
    form.location = props.currentStay
        ? [
              props.currentStay.building_name,
              props.currentStay.room_number
                  ? `Room ${props.currentStay.room_number}`
                  : null,
              props.currentStay.bed_number
                  ? `Bed ${props.currentStay.bed_number}`
                  : null,
          ]
              .filter(Boolean)
              .join(" · ")
        : "";

    createOpen.value = true;
};

const requestSubmitConfirmation = () => {
    form.clearErrors();

    if (!form.category) {
        form.setError("category", "Please select an emergency category.");

        return;
    }

    createOpen.value = false;
    confirmOpen.value = true;
};

const submitAlert = () => {
    form.post(route("resident.emergency.store"), {
        preserveScroll: true,

        onSuccess: () => {
            confirmOpen.value = false;
            createOpen.value = false;

            form.reset();
            form.clearErrors();
        },

        onError: () => {
            confirmOpen.value = false;
            createOpen.value = true;
        },
    });
};

const formatDateTime = (value) => {
    if (!value) {
        return "—";
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat("en-IN", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    }).format(date);
};

const activeAlert = computed(() => {
    return props.alerts.data?.find((alert) =>
        ["active", "escalated"].includes(alert.status),
    );
});
</script>

<template>
    <Head title="Emergency SOS" />

    <ResidentLayout title="Emergency SOS">
        <div class="space-y-6">
            <!-- Emergency hero -->
            <section
                class="overflow-hidden rounded-3xl bg-clay-50 border border-clay-200 shadow-clay-raised p-6 md:p-8"
            >
                <div
                    class="grid grid-cols-1 gap-8 md:grid-cols-[1fr_auto] md:items-center"
                >
                    <div>
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[linear-gradient(135deg,#002375_0%,#045B29_100%)]"
                            >
                                <Siren class="h-8 w-8 text-white" />
                            </div>

                            <div>
                                <p
                                    class="text-xs font-bold uppercase tracking-[0.2em] text-brand-blue-700"
                                >
                                    Emergency Assistance
                                </p>

                                <h1 class="mt-1 text-2xl font-bold text-slate-900 md:text-3xl">
                                    Need urgent help?
                                </h1>
                            </div>
                        </div>

                        <p
                            class="mt-5 max-w-2xl text-sm leading-6 text-slate-600"
                        >
                            Raise an SOS alert only when immediate assistance is
                            required. Your resident details and current hostel
                            location will be shared with the administration.
                        </p>

                        <div
                            v-if="currentStay"
                            class="mt-5 inline-flex flex-wrap items-center gap-2 rounded-xl clay-bg-primary px-4 py-3 text-xs text-brand-blue-700"
                        >
                            <MapPin class="h-4 w-4" />

                            {{
                                currentStay.building_name || "Current Building"
                            }}

                            <span>·</span>

                            Room
                            {{ currentStay.room_number || "—" }}

                            <span>·</span>

                            Bed
                            {{ currentStay.bed_number || "—" }}
                        </div>
                    </div>

                    <button
                        type="button"
                        :disabled="hasActiveAlert"
                        class="group relative flex h-36 w-36 shrink-0 flex-col items-center justify-center rounded-full border-4 bg-red-600 shadow-clay-raised text-white transition hover:scale-105 disabled:cursor-not-allowed disabled:opacity-60 md:h-40 md:w-40"
                        @click="openAlertModal"
                    >
                        <Siren
                            class="h-10 w-10 transition group-hover:scale-110"
                        />

                        <span class="mt-2 text-lg font-black"> SOS </span>

                        <span
                            class="mt-1 text-[10px] font-semibold uppercase tracking-wider"
                        >
                            {{
                                hasActiveAlert ? "Alert Active" : "Raise Alert"
                            }}
                        </span>
                    </button>
                </div>
            </section>

            <!-- Active alert -->
            <section
                v-if="activeAlert"
                class="overflow-hidden rounded-lg bg-clay-50 border border-clay-200 shadow-clay-raised p-5"
            >
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-start gap-4">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl clay-bg-primary text-white"
                        >
                            <component
                                :is="statusIcon(activeAlert.status)"
                                class="h-6 w-6"
                            />
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900">
                                    {{ activeAlert.category_label }}
                                </h2>

                                <span
                                    class="rounded-full border px-2.5 py-1 text-[10px] font-bold"
                                    :class="statusClasses[activeAlert.status]"
                                >
                                    {{ activeAlert.status_label }}
                                </span>
                            </div>

                            <p class="mt-1 text-xs text-slate-500">
                                Raised
                                {{ formatDateTime(activeAlert.created_at) }}
                                ·
                                {{
                                    activeAlert.location ||
                                    "Location not provided"
                                }}
                            </p>

                            <p class="mt-2 text-sm leading-6 text-slate-700">
                                {{
                                    activeAlert.description ||
                                    "Emergency assistance requested."
                                }}
                            </p>
                        </div>
                    </div>

                    <Link
                        :href="
                            route('resident.emergency.show', {
                                alert: activeAlert.id,
                            })
                        "
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl clay-btn-primary px-4 py-2.5 text-sm font-semibold text-white"
                    >
                        Track Alert
                        <ChevronRight class="h-4 w-4" />
                    </Link>
                </div>
            </section>

            <!-- Safety warning -->
            <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div
                    class="rounded-lg bg-clay-50 border border-clay-200 shadow-clay-raised p-5"
                >
                    <AlertTriangle class="h-6 w-6 text-amber-600" />

                    <h3 class="mt-3 text-sm font-bold text-slate-900">
                        Use for genuine emergencies
                    </h3>

                    <p class="mt-1 text-xs leading-5 text-slate-600">
                        Routine maintenance and normal complaints should be
                        submitted from the Complaints section.
                    </p>
                </div>

                <div class="rounded-lg bg-clay-50 border border-clay-200 shadow-clay-raised p-5">
                    <MapPin class="h-6 w-6 text-brand-blue-600" />

                    <h3 class="mt-3 text-sm font-bold text-slate-900">
                        Mention your exact location
                    </h3>

                    <p class="mt-1 text-xs leading-5 text-slate-600">
                        Update the location field if you are not currently in
                        your assigned room.
                    </p>
                </div>

                <div class="rounded-lg bg-clay-50 border border-clay-200 shadow-clay-raised p-5">
                    <MessageSquareText class="h-6 w-6 text-emerald-600" />

                    <h3 class="mt-3 text-sm font-bold text-slate-900">
                        Give brief, useful details
                    </h3>

                    <p class="mt-1 text-xs leading-5 text-slate-600">
                        Describe what happened and whether anyone is injured or
                        in immediate danger.
                    </p>
                </div>
            </section>

            <!-- Stats -->
            <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <button
                    v-for="item in [
                        {
                            key: 'all',
                            label: 'Total Alerts',
                            count: stats.total,
                            icon: Siren,
                        },
                        {
                            key: 'active',
                            label: 'Active',
                            count: stats.active,
                            icon: CircleAlert,
                        },
                        {
                            key: 'escalated',
                            label: 'Escalated',
                            count: stats.escalated,
                            icon: AlertTriangle,
                        },
                        {
                            key: 'resolved',
                            label: 'Resolved',
                            count: stats.resolved,
                            icon: CheckCircle2,
                        },
                    ]"
                    :key="item.key"
                    type="button"
                    class="rounded-2xl bg-white border border-clay-200 shadow-clay-raised p-4 text-left transition hover:-translate-y-0.5 hover:shadow-clay-pressed"
                    :class="
                        filterStatus === item.key
                            ? 'border-brand-blue-400 ring-2 ring-brand-blue-100'
                            : ''
                    "
                    @click="
                        filterStatus = item.key;
                        applyFilters();
                    "
                >
                    <component :is="item.icon" class="h-5 w-5 text-brand-blue-600" />

                    <p class="mt-3 text-2xl font-bold text-slate-900">
                        {{ item.count || 0 }}
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        {{ item.label }}
                    </p>
                </button>
            </section>

            <!-- Filters -->
            <section
                class="rounded-lg bg-white border border-clay-200 shadow-clay-raised p-4"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <select
                        v-model="filterStatus"
                        class="w-full rounded-xl border-clay-300 bg-white text-sm focus:border-brand-blue-500 focus:ring-brand-blue-500 focus:ring-1 sm:w-auto clay-input"
                        @change="applyFilters"
                    >
                        <option
                            v-for="status in statusOptions"
                            :key="status.value"
                            :value="status.value"
                        >
                            {{ status.label }}
                        </option>
                    </select>

                    <select
                        v-model="filterCategory"
                        class="w-full rounded-xl border-clay-300 bg-white text-sm focus:border-brand-blue-500 focus:ring-brand-blue-500 focus:ring-1 sm:w-auto clay-input"
                        @change="applyFilters"
                    >
                        <option value="all">All Categories</option>

                        <option
                            v-for="category in categories"
                            :key="category.value"
                            :value="category.value"
                        >
                            {{ category.label }}
                        </option>
                    </select>

                    <button
                        v-if="
                            filterStatus !== 'all' || filterCategory !== 'all'
                        "
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl clay-btn-secondary px-4 py-2.5 text-sm font-semibold"
                        @click="clearFilters"
                    >
                        <X class="h-4 w-4" />
                        Clear
                    </button>
                </div>
            </section>

            <!-- History -->
            <section v-if="alerts.data?.length" class="space-y-4">
                <article
                    v-for="alert in alerts.data"
                    :key="alert.id"
                    class="overflow-hidden rounded-2xl bg-white border shadow-clay-raised transition hover:shadow-clay-pressed"
                    :class="
                        alert.status === 'active'
                            ? 'border-red-300'
                            : alert.status === 'escalated'
                              ? 'border-amber-300'
                              : alert.status === 'resolved'
                                ? 'border-green-300'
                                : 'border-clay-200'
                    "
                >
                    <div class="p-5">
                        <div
                            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div class="flex items-start gap-3">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[linear-gradient(135deg,#002375_0%,#045B29_100%)] text-white"
                                >
                                    <component
                                        :is="categoryIcon(alert.category)"
                                        class="h-5 w-5"
                                    />
                                </div>

                                <div>
                                    <h3
                                        class="text-base font-bold text-slate-900"
                                    >
                                        {{ alert.category_label }}
                                    </h3>

                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ formatDateTime(alert.created_at) }}
                                    </p>
                                </div>
                            </div>

                            <span
                                class="inline-flex w-fit items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold"
                                :class="statusClasses[alert.status]"
                            >
                                <component
                                    :is="statusIcon(alert.status)"
                                    class="h-3.5 w-3.5"
                                />

                                {{ alert.status_label }}
                            </span>
                        </div>

                        <div
                            class="mt-4 grid grid-cols-1 gap-3 rounded-xl bg-clay-50 p-4 sm:grid-cols-2"
                        >
                            <div>
                                <p class="text-xs text-slate-400">Location</p>

                                <p
                                    class="mt-1 text-sm font-semibold text-slate-700"
                                >
                                    {{ alert.location || "Not provided" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-400">
                                    Assigned To
                                </p>

                                <p
                                    class="mt-1 text-sm font-semibold text-slate-700"
                                >
                                    {{
                                        alert.assigned_to || "Not assigned yet"
                                    }}
                                </p>
                            </div>
                        </div>

                        <p
                            v-if="alert.description"
                            class="mt-4 line-clamp-3 whitespace-pre-line text-sm leading-6 text-slate-600"
                        >
                            {{ alert.description }}
                        </p>

                        <div
                            v-if="
                                alert.status === 'resolved' &&
                                alert.resolution_notes
                            "
                            class="mt-4 rounded-xl clay-bg-success p-4"
                        >
                            <p
                                class="text-xs font-semibold uppercase tracking-wide text-emerald-700"
                            >
                                Resolution
                            </p>

                            <p
                                class="mt-2 line-clamp-2 text-sm text-emerald-800"
                            >
                                {{ alert.resolution_notes }}
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-between border-t border-clay-100 bg-clay-50 px-5 py-3"
                    >
                        <p class="text-[10px] text-slate-400">
                            Alert #{{ alert.id }}
                        </p>

                        <Link
                            :href="
                                route('resident.emergency.show', {
                                    alert: alert.id,
                                })
                            "
                            class="inline-flex items-center gap-2 rounded-lg clay-btn-secondary px-3 py-2 text-xs font-semibold"
                        >
                            View Details
                            <ChevronRight class="h-4 w-4" />
                        </Link>
                    </div>
                </article>
            </section>

            <!-- Empty -->
            <section
                v-else
                class="rounded-2xl bg-white border-2 border-dashed border-clay-200 p-6 py-16 text-center"
            >
                <ShieldAlert class="mx-auto h-12 w-12 text-slate-300" />

                <h3 class="mt-4 text-base font-bold text-slate-700">
                    No emergency alerts found
                </h3>

                <p class="mt-1 text-sm text-slate-500">
                    Your emergency alert history will appear here.
                </p>
            </section>

            <!-- Pagination -->
            <div
                v-if="alerts.links?.length > 3"
                class="flex flex-wrap items-center justify-center gap-1"
            >
                <template v-for="link in alerts.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        class="rounded-lg px-3 py-2 text-xs font-medium"
                        :class="
                            link.active
                                ? 'clay-bg-primary text-white'
                                : 'bg-white text-slate-600 hover:bg-clay-50'
                        "
                        preserve-scroll
                    />

                    <span
                        v-else
                        v-html="link.label"
                        class="cursor-not-allowed rounded-lg bg-white px-3 py-2 text-xs text-slate-300"
                    />
                </template>
            </div>
        </div>

        <!-- Create SOS modal -->
        <Modal :show="createOpen" maxWidth="2xl" @close="createOpen = false" title="Raise Emergency Alert">
            <form
                class="flex max-h-[90vh] flex-col overflow-hidden"
                @submit.prevent="requestSubmitConfirmation"
            >
                <p class="mt-1 text-xs text-red-700">
                    Select the emergency type and give your exact
                    location.
                </p>

                <div class="min-h-0 flex-1 space-y-3 overflow-y-auto p-2">
                    <div>
                        <InputLabel value="Emergency Category *" />

                        <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <label
                                v-for="category in categories"
                                :key="category.value"
                                class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                                :class="
                                    form.category === category.value
                                        ? `${category.className} ring-2 ring-offset-1`
                                        : 'border-clay-200 bg-white hover:border-brand-blue-200'
                                "
                            >
                                <input
                                    v-model="form.category"
                                    type="radio"
                                    :value="category.value"
                                    class="sr-only"
                                />

                                <div
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white shadow-sm"
                                >
                                    <component
                                        :is="category.icon"
                                        class="h-4 w-4"
                                    />
                                </div>

                                <div>
                                    <p class="text-sm font-bold">
                                        {{ category.label }}
                                    </p>

                                    <p
                                        class="mt-1 text-xs leading-5 opacity-80"
                                    >
                                        {{ category.description }}
                                    </p>
                                </div>
                            </label>
                        </div>

                        <InputError
                            class="mt-2"
                            :message="form.errors.category"
                        />
                    </div>

                    <div>
                        <InputLabel value="Current Location" />

                        <div class="relative mt-1">
                            <MapPin
                                class="absolute left-3 top-3 h-4 w-4 text-slate-400"
                            />

                            <input
                                v-model="form.location"
                                type="text"
                                maxlength="200"
                                class="w-full rounded-xl border-clay-300 bg-white py-2.5 pl-10 text-sm focus:border-brand-blue-500 focus:ring-brand-blue-500 focus:ring-1 clay-input"
                                placeholder="Example: Main Building, Room 202, Bathroom"
                            />
                        </div>

                        <InputError
                            class="mt-1"
                            :message="form.errors.location"
                        />

                        <p class="mt-1 text-[10px] text-slate-400">
                            Update this if you are not in your assigned room.
                        </p>
                    </div>

                    <div>
                        <InputLabel value="Description" />

                        <textarea
                            v-model="form.description"
                            rows="5"
                            maxlength="3000"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm focus:border-brand-blue-500 focus:ring-brand-blue-500 focus:ring-1 clay-input"
                            placeholder="Briefly explain what happened, who needs help and whether anyone is injured..."
                        ></textarea>

                        <div
                            class="mt-1 flex items-start justify-between gap-4"
                        >
                            <InputError :message="form.errors.description" />

                            <span class="text-[10px] text-slate-400">
                                {{ form.description.length }}/3000
                            </span>
                        </div>
                    </div>

                    <div class="rounded-xl clay-bg-danger p-4">
                        <p class="text-xs font-semibold leading-5 text-red-700">
                            By submitting this alert, you confirm that immediate
                            hostel assistance is required. Your resident and
                            room details will be shared with staff.
                        </p>
                    </div>
                </div>

                <div
                    class="flex shrink-0 justify-end gap-3 border-t border-clay-100 bg-white px-6 py-4"
                >
                    <button
                        type="button"
                        class="rounded-xl clay-btn-secondary px-4 py-2.5 text-sm font-semibold"
                        @click="createOpen = false"
                    >
                        Cancel
                    </button>

                    <PrimaryButton class="!clay-bg-danger hover:!bg-red-700" type="submit">
                        <Siren class="mr-2 h-4 w-4" />
                        Continue
                    </PrimaryButton>
                </div>
            </form>
        </Modal>

        <!-- Final confirmation -->
        <Modal :show="confirmOpen" maxWidth="md" @close="confirmOpen = false" title="Confirm Emergency Alert">
            <div class="p-2">
                <p class="mt-2 text-center text-sm leading-6 text-slate-500">
                    You are about to send an urgent emergency notification to
                    hostel staff.
                </p>

                <div
                    class="mt-2 rounded-2xl clay-bg-danger p-2"
                >
                    <p
                        class="text-xs font-semibold uppercase tracking-wide text-red-700"
                    >
                        Emergency Type
                    </p>

                    <div class="mt-2 flex items-center gap-3">
                        <component
                            :is="selectedCategory?.icon || Siren"
                            class="h-5 w-5 text-red-700"
                        />

                        <p class="font-bold text-red-900">
                            {{ selectedCategory?.label }}
                        </p>
                    </div>

                    <p
                        class="mt-4 text-xs font-semibold uppercase tracking-wide text-red-700"
                    >
                        Location
                    </p>

                    <p class="mt-1 text-sm text-red-900">
                        {{ form.location || "No location provided" }}
                    </p>
                </div>

                <div class="mt-6 flex justify-center gap-3">
                    <button
                        type="button"
                        class="rounded-xl clay-btn-secondary px-4 py-2.5 text-sm font-semibold"
                        @click="
                            confirmOpen = false;
                            createOpen = true;
                        "
                    >
                        Go Back
                    </button>

                    <button
                        type="button"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-2 rounded-xl clay-bg-danger px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700 disabled:opacity-50"
                        @click="submitAlert"
                    >
                        <Siren class="h-4 w-4" />

                        {{ form.processing ? "Sending..." : "Send SOS Alert" }}
                    </button>
                </div>
            </div>
        </Modal>
    </ResidentLayout>
</template>