<script setup>
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Modal from "@/Components/Modal.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import ResidentLayout from "@/Layouts/ResidentLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import {
    AlertTriangle,
    ArrowRight,
    ArrowRightLeft,
    Building2,
    CalendarDays,
    ChevronDown,
    ChevronUp,
    CircleHelp,
    Clock3,
    CreditCard,
    FileText,
    FolderOpen,
    Headphones,
    HelpCircle,
    Mail,
    MapPin,
    Megaphone,
    MessageCircle,
    MessageSquareWarning,
    Phone,
    Plus,
    Send,
    ShieldAlert,
    Siren,
    UserRound,
    WalletCards,
    X,
} from "lucide-vue-next";
import { computed, ref } from "vue";

const props = defineProps({
    contact: {
        type: Object,
        required: true,
    },

    currentStay: {
        type: Object,
        default: null,
    },

    recentRequests: {
        type: Array,
        default: () => [],
    },

    faqs: {
        type: Array,
        default: () => [],
    },
});

const supportOpen = ref(false);
const expandedFaq = ref(null);

const form = useForm({
    subject: "",
    message: "",
    priority: "medium",
});

const quickLinks = [
    {
        label: "Billing",
        description: "Invoices and dues",
        route: "resident.billing.index",
        icon: CreditCard,
        classes: "clay-badge-cyan",
    },
    {
        label: "Payments",
        description: "Payments and receipts",
        route: "resident.payments.index",
        icon: WalletCards,
        classes: "clay-badge-green",
    },
    {
        label: "Leaves",
        description: "Leave applications",
        route: "resident.leaves.index",
        icon: CalendarDays,
        classes: "clay-badge-blue",
    },
    {
        label: "Complaints",
        description: "Report hostel issues",
        route: "resident.complaints.index",
        icon: MessageSquareWarning,
        classes: "clay-badge-amber",
    },
    {
        label: "Room Change",
        description: "Room transfer request",
        route: "resident.room-change-requests.index",
        icon: ArrowRightLeft,
        classes: "clay-badge-purple",
    },
    {
        label: "Documents",
        description: "KYC and records",
        route: "resident.documents.index",
        icon: FolderOpen,
        classes: "clay-badge-cyan",
    },
    {
        label: "Notices",
        description: "Hostel announcements",
        route: "resident.notices.index",
        icon: Megaphone,
        classes: "clay-badge-blue",
    },
    {
        label: "My Profile",
        description: "Update profile details",
        route: "resident.profile.index",
        icon: UserRound,
        classes: "clay-badge-gray",
    },
];

const statusClasses = {
    open: "clay-badge-blue",

    in_progress: "clay-badge-amber",

    resolved: "clay-badge-green",

    escalated: "clay-badge-red",

    rejected: "clay-badge-gray",
};

const priorityClasses = {
    low: "clay-badge-gray",

    medium: "clay-badge-blue",

    high: "clay-badge-amber",
};

const cleanPhone = (value) => {
    return String(value || "").replace(/[^+\d]/g, "");
};

const whatsappLink = (number) => {
    const clean = String(number || "").replace(/\D/g, "");

    const message = encodeURIComponent(
        `Hello, I am a resident of ${props.contact.hostel_name}. I need assistance.`,
    );

    return `https://wa.me/${clean}?text=${message}`;
};

const officePhoneLink = computed(() => {
    return `tel:${cleanPhone(props.contact.office_phone)}`;
});

const receptionPhoneLink = computed(() => {
    return `tel:${cleanPhone(props.contact.reception_phone)}`;
});

const wardenPhoneLink = computed(() => {
    return `tel:${cleanPhone(props.contact.warden_phone)}`;
});

const emergencyPhoneLink = computed(() => {
    return `tel:${cleanPhone(props.contact.emergency_phone)}`;
});

const officeEmailLink = computed(() => {
    return `mailto:${props.contact.office_email}`;
});

const toggleFaq = (index) => {
    expandedFaq.value = expandedFaq.value === index ? null : index;
};

const openSupportForm = () => {
    form.reset();
    form.clearErrors();
    form.priority = "medium";
    supportOpen.value = true;
};

const submitSupportRequest = () => {
    form.post(route("resident.support.store"), {
        preserveScroll: true,

        onSuccess: () => {
            supportOpen.value = false;
            form.reset();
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

const humanize = (value) => {
    return String(value || "")
        .replaceAll("_", " ")
        .replace(/\b\w/g, (character) => character.toUpperCase());
};
</script>

<template>
    <Head title="Help & Support" />

    <ResidentLayout title="Help & Support">
        <div class="space-y-6 clay-card p-6">
            <!-- Hero -->
            <section class="overflow-hidden rounded-clay-2xl clay-card-brand border-brand-blue-200 text-white shadow-clay-raised-lg" style="background: linear-gradient(135deg, #0f766e 0%, #14b8a6 52%, #5eead4 100%);">
                <div class="flex flex-col gap-6 p-6 md:flex-row md:items-center md:justify-between md:p-8">
                    <div>
                        <div class="flex items-center gap-3">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-clay-2xl border border-white/20 bg-black/10">
                                <Headphones class="h-7 w-7" />
                            </div>

                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-white">
                                    Resident Assistance
                                </p>

                                <h1 class="mt-1 text-2xl font-extrabold text-white md:text-3xl">
                                    Help & Support
                                </h1>
                            </div>
                        </div>

                        <p class="mt-5 max-w-2xl text-sm font-medium leading-6 text-white">
                            Contact the hostel office, find answers to common questions, or submit a general support request.
                        </p>

                        <div v-if="currentStay" class="mt-5 inline-flex flex-wrap items-center gap-2 rounded-clay-xl border border-white/20 bg-black/10 px-4 py-3 text-xs font-semibold text-white">
                            <Building2 class="h-4 w-4" />

                            {{ currentStay.building_name || "Current Building" }}

                            <span>·</span>

                            Room {{ currentStay.room_number || "—" }}
                        </div>
                    </div>

                    <button type="button" class="inline-flex items-center justify-center gap-2 clay-btn-primary px-5 py-3 text-sm font-bold" @click="openSupportForm">
                        <Plus class="h-4 w-4" />
                        Submit Support Request
                    </button>
                </div>
            </section>

            <!-- Emergency warning -->
            <section class="flex flex-col gap-4 rounded-clay-xl clay-badge-red p-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <ShieldAlert class="mt-0.5 h-6 w-6 shrink-0 text-red-700" />

                    <div>
                        <p class="text-sm font-bold text-red-900">
                            Is this an emergency?
                        </p>

                        <p class="mt-1 text-xs leading-5 text-red-700">
                            Do not use a normal support request for urgent medical, safety, fire, violence, or threat situations.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a :href="emergencyPhoneLink" class="inline-flex items-center gap-2 clay-btn-secondary px-4 py-2.5 text-sm font-bold text-red-700">
                        <Phone class="h-4 w-4" />
                        Call Emergency
                    </a>

                    <Link :href="route('resident.emergency.index')" class="inline-flex items-center gap-2 clay-btn-primary px-4 py-2.5 text-sm font-bold">
                        <Siren class="h-4 w-4" />
                        Raise SOS
                    </Link>
                </div>
            </section>

            <!-- Contact cards -->
            <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-clay-xl clay-badge-blue p-5">
                    <div class="flex h-11 w-11 items-center justify-center rounded-clay-xl clay-badge-blue">
                        <Building2 class="h-5 w-5" />
                    </div>

                    <h2 class="mt-4 text-sm font-bold text-brand-blue-900">
                        Hostel Office
                    </h2>

                    <p class="mt-1 text-xs text-brand-blue-600">
                        General administration assistance
                    </p>

                    <div class="mt-4 space-y-2">
                        <a :href="officePhoneLink" class="flex items-center gap-2 text-xs font-semibold text-brand-blue-800">
                            <Phone class="h-4 w-4" />
                            {{ contact.office_phone }}
                        </a>

                        <a :href="officeEmailLink" class="flex items-center gap-2 break-all text-xs font-semibold text-brand-blue-800">
                            <Mail class="h-4 w-4 shrink-0" />
                            {{ contact.office_email }}
                        </a>
                    </div>
                </article>

                <article class="rounded-clay-xl clay-badge-green p-5">
                    <div class="flex h-11 w-11 items-center justify-center rounded-clay-xl clay-badge-green">
                        <MessageCircle class="h-5 w-5" />
                    </div>

                    <h2 class="mt-4 text-sm font-bold text-brand-green-900">
                        WhatsApp Support
                    </h2>

                    <p class="mt-1 text-xs text-brand-green-600">
                        Message the hostel office
                    </p>

                    <a :href="whatsappLink(contact.office_whatsapp)" target="_blank" rel="noopener" class="mt-4 inline-flex items-center gap-2 clay-btn-primary px-4 py-2.5 text-xs font-bold">
                        <MessageCircle class="h-4 w-4" />
                        Open WhatsApp
                    </a>
                </article>

                <article class="rounded-clay-xl clay-badge-purple p-5">
                    <div class="flex h-11 w-11 items-center justify-center rounded-clay-xl clay-badge-purple">
                        <UserRound class="h-5 w-5" />
                    </div>

                    <h2 class="mt-4 text-sm font-bold text-violet-900">
                        {{ contact.warden_name }}
                    </h2>

                    <p class="mt-1 text-xs text-violet-600">
                        Warden assistance
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <a :href="wardenPhoneLink" class="inline-flex items-center gap-1.5 clay-btn-secondary px-3 py-2 text-xs font-semibold text-violet-700">
                            <Phone class="h-3.5 w-3.5" />
                            Call
                        </a>

                        <a :href="whatsappLink(contact.warden_whatsapp)" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 clay-btn-primary px-3 py-2 text-xs font-semibold">
                            <MessageCircle class="h-3.5 w-3.5" />
                            WhatsApp
                        </a>
                    </div>
                </article>

                <article class="rounded-clay-xl clay-badge-amber p-5">
                    <div class="flex h-11 w-11 items-center justify-center rounded-clay-xl clay-badge-amber">
                        <Clock3 class="h-5 w-5" />
                    </div>

                    <h2 class="mt-4 text-sm font-bold text-amber-900">
                        Office Timings
                    </h2>

                    <p class="mt-2 text-xs leading-5 text-amber-700">
                        {{ contact.office_timings }}
                    </p>

                    <a :href="receptionPhoneLink" class="mt-3 inline-flex items-center gap-2 text-xs font-bold text-amber-800">
                        <Phone class="h-4 w-4" />
                        Reception: {{ contact.reception_phone }}
                    </a>
                </article>
            </section>

            <!-- Address -->
            <section class="flex items-start gap-3 rounded-clay-xl clay-card p-5">
                <MapPin class="mt-0.5 h-5 w-5 shrink-0 text-brand-blue-600" />

                <div>
                    <p class="text-sm font-bold text-clay-900">
                        Hostel Office Address
                    </p>

                    <p class="mt-1 text-sm leading-6 text-clay-600">
                        {{ contact.office_address }}
                    </p>
                </div>
            </section>

            <!-- Quick links -->
            <section class="rounded-clay-xl clay-card p-5">
                <div>
                    <h2 class="text-base font-bold text-clay-900">
                        Quick Help
                    </h2>

                    <p class="mt-1 text-xs text-clay-500">
                        Open the relevant resident service directly.
                    </p>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <Link v-for="item in quickLinks" :key="item.label" :href="route(item.route)" class="group flex items-center gap-3 rounded-clay-xl clay-card transition hover:shadow-clay-raised-lg" :class="item.classes">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-clay-lg clay-badge-blue">
                            <component :is="item.icon" class="h-5 w-5" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold">{{ item.label }}</p>

                            <p class="mt-0.5 truncate text-[11px] opacity-80">
                                {{ item.description }}
                            </p>
                        </div>

                        <ArrowRight class="h-4 w-4 shrink-0 opacity-50 transition group-hover:translate-x-0.5" />
                    </Link>
                </div>
            </section>

            <!-- FAQ -->
            <section class="rounded-clay-xl clay-card">
                <div class="border-b border-clay-200 px-5 py-4">
                    <h2 class="flex items-center gap-2 text-base font-bold text-clay-900">
                        <CircleHelp class="h-5 w-5 text-brand-blue-600" />
                        Frequently Asked Questions
                    </h2>

                    <p class="mt-1 text-xs text-clay-500">
                        Common resident portal and hostel questions.
                    </p>
                </div>

                <div class="divide-y divide-clay-200">
                    <article v-for="(faq, index) in faqs" :key="faq.question">
                        <button type="button" class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left hover:bg-clay-50" @click="toggleFaq(index)">
                            <span class="text-sm font-semibold text-clay-800">
                                {{ faq.question }}
                            </span>

                            <ChevronUp v-if="expandedFaq === index" class="h-4 w-4 shrink-0 text-brand-blue-600" />

                            <ChevronDown v-else class="h-4 w-4 shrink-0 text-clay-400" />
                        </button>

                        <div v-if="expandedFaq === index" class="px-5 pb-5">
                            <p class="rounded-clay-xl clay-card p-4 text-sm leading-6 text-clay-600">
                                {{ faq.answer }}
                            </p>
                        </div>
                    </article>
                </div>
            </section>

            <!-- Recent support requests -->
            <section class="rounded-clay-xl clay-card">
                <div class="flex flex-col gap-3 border-b border-clay-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-clay-900">
                            Recent Support Requests
                        </h2>

                        <p class="mt-1 text-xs text-clay-500">
                            General support requests submitted through this page.
                        </p>
                    </div>

                    <button type="button" class="inline-flex items-center justify-center gap-2 clay-btn-primary px-4 py-2.5 text-sm font-semibold" @click="openSupportForm">
                        <Plus class="h-4 w-4" />
                        New Request
                    </button>
                </div>

                <div v-if="recentRequests.length" class="divide-y divide-clay-200">
                    <article v-for="request in recentRequests" :key="request.id" class="px-5 py-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-clay-900">
                                    {{ request.title }}
                                </p>

                                <p class="mt-1 line-clamp-2 text-xs leading-5 text-clay-500">
                                    {{ request.description }}
                                </p>

                                <p class="mt-2 text-[10px] text-clay-400">
                                    {{ formatDateTime(request.created_at) }}
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-wrap gap-2">
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold" :class="priorityClasses[request.priority]">
                                    {{ humanize(request.priority) }}
                                </span>

                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold" :class="statusClasses[request.status]">
                                    {{ humanize(request.status) }}
                                </span>
                            </div>
                        </div>

                        <div v-if="request.resolution_notes" class="mt-4 rounded-clay-xl clay-badge-green p-3">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-brand-green-700">
                                Administration Response
                            </p>

                            <p class="mt-1 text-xs leading-5 text-brand-green-800">
                                {{ request.resolution_notes }}
                            </p>
                        </div>
                    </article>
                </div>

                <div v-else class="px-6 py-12 text-center">
                    <HelpCircle class="mx-auto h-10 w-10 text-clay-300" />

                    <p class="mt-3 text-sm font-bold text-clay-700">
                        No support requests yet
                    </p>

                    <p class="mt-1 text-xs text-clay-500">
                        Use the support form for questions that do not fit another service.
                    </p>
                </div>
            </section>
        </div>

        <!-- Support request modal -->
        <Modal :show="supportOpen" maxWidth="lg" @close="supportOpen = false" title="Submit Support Request">
            <form class="clay-card p-6" @submit.prevent="submitSupportRequest">
                <p class="mt-1 text-sm text-clay-500">
                    Use this for general assistance. Maintenance issues should be submitted from Complaints.
                </p>

                <div class="mt-2 space-y-2">
                    <div>
                        <InputLabel value="Subject *" />

                        <input v-model="form.subject" type="text" required maxlength="200" class="mt-1 w-full clay-input" placeholder="Briefly describe what you need help with" />

                        <InputError class="mt-1" :message="form.errors.subject" />
                    </div>

                    <div>
                        <InputLabel value="Priority *" />

                        <select v-model="form.priority" required class="mt-1 w-full clay-input">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>

                        <InputError class="mt-1" :message="form.errors.priority" />
                    </div>

                    <div>
                        <InputLabel value="Message *" />

                        <textarea v-model="form.message" rows="6" required maxlength="5000" class="mt-1 w-full clay-input" placeholder="Explain your question or support requirement"></textarea>

                        <InputError class="mt-1" :message="form.errors.message" />
                    </div>

                    <div class="flex items-start gap-3 rounded-clay-xl clay-badge-amber p-4">
                        <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-amber-700" />

                        <p class="text-xs leading-5 text-amber-700">
                            For immediate safety or medical assistance, use Emergency SOS instead of this form.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3 border-t border-clay-200 pt-4">
                    <button type="button" class="clay-btn-secondary px-4 py-2.5 text-sm font-semibold" @click="supportOpen = false">
                        Cancel
                    </button>

                    <PrimaryButton :disabled="form.processing" type="submit">
                        <Send class="mr-2 h-4 w-4" />
                        {{ form.processing ? "Submitting..." : "Submit Request" }}
                    </PrimaryButton>
                </div>
            </form>
        </Modal>
    </ResidentLayout>
</template>