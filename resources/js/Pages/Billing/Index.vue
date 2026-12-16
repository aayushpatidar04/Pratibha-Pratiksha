<!-- resources/js/Pages/Billing/Index.vue -->
<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import Modal from "@/Components/Modal.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import InputError from "@/Components/InputError.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import Badge from "@/Components/Badge.vue";
import { Head, useForm, router, Link, usePage } from "@inertiajs/vue3";
import { onBeforeUnmount, ref, reactive, computed, watch } from "vue";
import {
    Receipt,
    Plus,
    Wallet,
    IndianRupee,
    Trash2,
    CreditCard,
    FileText,
    Languages,
    Calendar,
    Settings,
    AlertTriangle,
    CheckCircle,
    XCircle,
    Pencil,
    Upload,
    Eye,
    Ban,
    User,
    History,
    RotateCcw,
    Search,
    X,
} from "lucide-vue-next";

const props = defineProps({
    invoices: Object,
    stats: Object,
    filters: Object,
    residents: Array,
    applications: Array,
    monthlyConfigs: Array,
    feeTypes: Array,
});

const page = usePage();

const statusColor = {
    pending: "amber",
    paid: "green",
    partial: "blue",
    overdue: "red",
    late_fee_pending: "purple",
    waived: "gray",
    refunded: "green",
};

const statusLabel = {
    pending: "Pending",
    paid: "Paid",
    partial: "Partial",
    overdue: "Overdue",
    late_fee_pending: "Late Fee Pending",
    waived: "Waived",
    refunded: "Refunded",
};

const filters = reactive({
    tab: props.filters?.tab || "current",
    search: props.filters?.search || "",
    status: props.filters?.status || "all",
    fee_type: props.filters?.fee_type || "all",
    resident_id: props.filters?.resident_id || "",
    month: props.filters?.month || "",
    year: props.filters?.year || "",
    deleted: props.filters?.deleted || "active",
});

const hindiSearch = ref(false);

let searchConvertTimer = null;

const convertFilterSearchToHindi = async () => {
    const textToConvert = filters.search.trim();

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

    if (filters.search.trim() !== textToConvert) {
        return;
    }

    filters.search = convertedParts
        .map((part) => part.trim())
        .filter(Boolean)
        .join(", ");
};

const convertSearchToHindi = () => {
    if (!hindiSearch.value) {
        return;
    }

    clearTimeout(searchConvertTimer);

    searchConvertTimer = setTimeout(convertFilterSearchToHindi, 300);
};

const toggleHindiSearch = () => {
    hindiSearch.value = !hindiSearch.value;

    if (hindiSearch.value) {
        convertSearchToHindi();
    } else {
        clearTimeout(searchConvertTimer);
    }
};

onBeforeUnmount(() => {
    clearTimeout(searchConvertTimer);
    Object.values(donationConvertTimers).forEach(clearTimeout);
});

const applyFilters = async () => {
    if (hindiSearch.value) {
        clearTimeout(searchConvertTimer);

        await convertFilterSearchToHindi();
    }

    router.get(
        "/billing",
        {
            tab: filters.tab,
            search: filters.search || undefined,
            status: filters.status !== "all" ? filters.status : undefined,
            fee_type: filters.fee_type !== "all" ? filters.fee_type : undefined,
            resident_id: filters.resident_id || undefined,
            month: filters.month || undefined,
            year: filters.year || undefined,
            deleted: filters.deleted !== "active" ? filters.deleted : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const clearSearch = () => {
    filters.search = "";
    applyFilters();
};

const createOpen = ref(false);
const payOpen = ref(false);
const waiveOpen = ref(false);
const payingInvoice = ref(null);
const waivingInvoice = ref(null);
const paymentProofs = ref([]);
const transactionIdChecked = ref(false);

const createForm = useForm({
    invoice_for: "resident",
    resident_id: "",
    application_id: "",
    fee_type: "hostel_fee",
    rent_amount: "",
    mess_amount: "",
    other_amount: "",
    other_title: "",
    deposit_amount: "",
    registration_amount: "",
    short_stay_amount: "",
    donation_items: [],
    donator_name: "",
    donator_address: "",
    donator_phone: "",
    due_date: "",
    late_fee_per_day: "",
    description: "",
});

const submitCreate = () => {
    const data = {
        ...createForm.data(),
        fee_type: createForm.fee_type,
        invoice_for: createForm.invoice_for,
    };

    if (createForm.invoice_for === "donation") {
        data.resident_id = null;
        data.application_id = null;
    } else {
        data.resident_id = createForm.resident_id?.id ?? createForm.resident_id;
        data.application_id =
            createForm.application_id?.id ?? createForm.application_id;
    }

    if (createForm.fee_type === "donation") {
        data.donation_items = (createForm.donation_items || []).filter(
            (i) => String(i.description || "").trim() && Number(i.amount) > 0,
        );
        delete data.donation_amount;
    }

    createForm.post("/billing", {
        data,
        onSuccess: () => {
            createForm.reset();
            createOpen.value = false;
            residentSearch.value = "";
            applicationSearch.value = "";
        },
    });
};

const payForm = useForm({
    amount: "",
    payment_mode: "cash",
    transaction_id: "",
    payment_date: new Date().toISOString().slice(0, 10),
    notes: "",
    proofs: [],
});

watch(
    () => payForm.transaction_id,
    () => {
        transactionIdChecked.value = false;
    },
);

const openPay = (inv) => {
    payingInvoice.value = inv;
    payForm.amount = inv.balance_due || 0;
    payForm.transaction_id = "";
    payForm.notes = "";
    payForm.proofs = [];
    paymentProofs.value = [];
    transactionIdChecked.value = false;
    payOpen.value = true;
};

const handleProofUpload = (e) => {
    const files = Array.from(e.target.files);
    payForm.proofs = files;
    paymentProofs.value = files.map((f) => URL.createObjectURL(f));
};

const submitPay = async () => {
    // ── DUPLICATE TRANSACTION ID CHECK ──

    if (payForm.transaction_id && !transactionIdChecked.value) {
        try {
            const response = await fetch(route("billing.check-transaction"), {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]',
                    ).content,
                },
                body: JSON.stringify({
                    transaction_id: payForm.transaction_id,
                }),
            });

            if (!response.ok) {
                throw new Error("Network response was not ok");
            }

            const data = await response.json();

            if (data.exists) {
                const msg =
                    (data.message ? data.message + "\n\n" : "") +
                    "Are you sure you want to record another payment with this same transaction ID?";

                const confirmed = window.confirm(msg);

                if (!confirmed) {
                    return;
                }
            }

            transactionIdChecked.value = true;
        } catch (err) {
            console.error("Transaction ID check failed:", err);

            alert("Could not verify transaction ID. Please try again.");

            return;
        }
    }

    // ── NORMAL SUBMISSION ──

    payForm.post(`/billing/${payingInvoice.value.id}/payments`, {
        forceFormData: true,

        preserveScroll: true,

        onSuccess: () => {
            console.log("Payment success");

            // Reset form first
            payForm.reset();

            payForm.clearErrors();

            // Clear proof previews
            paymentProofs.value = [];

            // Reset transaction check
            transactionIdChecked.value = false;

            // Clear invoice
            payingInvoice.value = null;

            // Close modal LAST
            payOpen.value = false;
        },

        onError: (errors) => {
            console.error("Payment validation errors:", errors);

            transactionIdChecked.value = false;
        },

        onFinish: () => {
            console.log("Request finished");

            transactionIdChecked.value = false;
        },
    });
};

const openWaive = (inv) => {
    waivingInvoice.value = inv;
    waiveOpen.value = true;
};

const waiveForm = useForm({
    reason: "",
});

const submitWaive = () => {
    waiveForm.post(`/billing/${waivingInvoice.value.id}/waive-late-fee`, {
        onSuccess: () => {
            waiveOpen.value = false;
            waiveForm.reset();
        },
    });
};

const destroy = (inv) => {
    if (confirm(`Move invoice ${inv.invoice_number} to deleted invoices?`)) {
        router.delete(route("billing.destroy", inv.id), {
            preserveScroll: true,
        });
    }
};

const formatCurrency = (amount) => {
    return (
        "₹" +
        Number(amount || 0).toLocaleString("en-IN", {
            minimumFractionDigits: 2,
        })
    );
};

const restoreInvoice = (inv) => {
    if (!confirm(`Restore invoice ${inv.invoice_number}?`)) {
        return;
    }

    router.patch(
        route("billing.restore", inv.id),
        {},
        {
            preserveScroll: true,
        },
    );
};

const paymentIsOverdue = computed(() => {
    if (!payingInvoice.value || !payForm.payment_date) {
        return false;
    }

    const paymentDate = new Date(`${payForm.payment_date}T00:00:00`);

    const dueDate = new Date(`${payingInvoice.value.due_date}T00:00:00`);

    return (
        paymentDate > dueDate &&
        Number(payingInvoice.value.paid_before_due_date || 0) <
            Number(payingInvoice.value.amount || 0)
    );
});

const paymentLateFee = computed(() => {
    if (!payingInvoice.value || payingInvoice.value.late_fee_waived) {
        return 0;
    }

    if (!paymentIsOverdue.value) {
        return 0;
    }

    const perDay = Number(payingInvoice.value.late_fee_per_day || 0);

    if (perDay > 0) {
        const due = new Date(`${payingInvoice.value.due_date}T00:00:00`);
        const paid = new Date(`${payForm.payment_date}T00:00:00`);
        const daysLate = Math.round((paid - due) / (1000 * 60 * 60 * 24));
        return daysLate > 0 ? Math.round(daysLate * perDay * 100) / 100 : 0;
    }

    return Number(payingInvoice.value?.late_fee_amount || 0);
});

const paymentTotalPayable = computed(() => {
    return Number(payingInvoice.value?.amount || 0) + paymentLateFee.value;
});

const paymentBalanceDue = computed(() => {
    return Math.max(
        0,
        paymentTotalPayable.value -
            Number(payingInvoice.value?.paid_amount || 0),
    );
});

const selectInvoiceTarget = (target) => {
    createForm.invoice_target = target;

    if (target === "resident") {
        createForm.application_id = null;
    } else {
        createForm.resident_id = null;
    }

    createForm.clearErrors("resident_id", "application_id");
};

const editingPaymentModeId = ref(null);

const paymentModeOptions = [
    { value: "cash", label: "Cash" },
    { value: "upi", label: "UPI" },
    { value: "card", label: "Card" },
    { value: "bank_transfer", label: "Bank Transfer" },
    { value: "other", label: "Other" },
];

const startEditPaymentMode = (payment) => {
    editingPaymentModeId.value = payment.id;
};

const cancelEditPaymentMode = () => {
    editingPaymentModeId.value = null;
};

const updatePaymentMode = (payment) => {
    router.put(
        route("billing.payments.update-mode", payment.id),
        {
            payment_mode: payment.payment_mode,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                editingPaymentModeId.value = null;
            },
        },
    );
};

const residentSearch = ref("");
const showResidentDropdown = ref(false);

const applicationSearch = ref("");
const showApplicationDropdown = ref(false);

let convertTimer = null;

const convertResidentSearchToHindi = () => {
    clearTimeout(convertTimer);

    convertTimer = setTimeout(async () => {
        const textToConvert = residentSearch.value;

        if (!textToConvert || !textToConvert.trim()) return;

        try {
            // Split address by comma
            const parts = textToConvert.split(",");

            const convertedParts = await Promise.all(
                parts.map(async (part) => {
                    const trimmedPart = part.trim();

                    // If the complete part is numeric, don't convert it
                    if (/^\d+$/.test(trimmedPart)) {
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

            // Join all parts back with comma + space
            residentSearch.value = convertedParts.join(", ");
        } catch (error) {
            console.error("Transliteration failed:", error);
        }
    }, 500);
};

const convertApplicationSearchToHindi = () => {
    clearTimeout(convertTimer);

    convertTimer = setTimeout(async () => {
        const textToConvert = applicationSearch.value;

        if (!textToConvert || !textToConvert.trim()) return;

        try {
            // Split address by comma
            const parts = textToConvert.split(",");

            const convertedParts = await Promise.all(
                parts.map(async (part) => {
                    const trimmedPart = part.trim();

                    // If the complete part is numeric, don't convert it
                    if (/^\d+$/.test(trimmedPart)) {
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

            // Join all parts back with comma + space
            applicationSearch.value = convertedParts.join(", ");
        } catch (error) {
            console.error("Transliteration failed:", error);
        }
    }, 500);
};

const donationConvertTimers = {};

const transliterateToHindi = async (text) => {
    const parts = text.split(",");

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

    return convertedParts
        .map((part) => part.trim())
        .filter(Boolean)
        .join(", ");
};

const convertDonationFieldToHindi = (timerKey, target, property) => {
    clearTimeout(donationConvertTimers[timerKey]);

    donationConvertTimers[timerKey] = setTimeout(async () => {
        const textToConvert = String(target[property] || "").trim();

        if (!textToConvert) {
            return;
        }

        const converted = await transliterateToHindi(textToConvert);

        if (String(target[property] || "").trim() !== textToConvert) {
            return;
        }

        target[property] = converted;
    }, 500);
};

const convertDonatorNameToHindi = () =>
    convertDonationFieldToHindi("donator_name", createForm, "donator_name");

const convertDonatorAddressToHindi = () =>
    convertDonationFieldToHindi(
        "donator_address",
        createForm,
        "donator_address",
    );

const donationItemTimers = new WeakMap();

const convertDonationItemToHindi = (item) => {
    clearTimeout(donationItemTimers.get(item));

    donationItemTimers.set(
        item,
        setTimeout(async () => {
            const textToConvert = String(item.description || "").trim();

            if (!textToConvert) {
                return;
            }

            const converted = await transliterateToHindi(textToConvert);

            if (String(item.description || "").trim() !== textToConvert) {
                return;
            }

            item.description = converted;
        }, 500),
    );
};

const filteredResidents = computed(() => {
    if (!residentSearch.value) return props.residents;

    const q = residentSearch.value.toLowerCase();

    return props.residents.filter((r) =>
        [
            r.first_name,
            r.last_name,
            r.resident_code,
            r.active_stay?.room?.floor?.building?.name,
            r.active_stay?.room?.room_number,
        ]
            .filter(Boolean)
            .join(" ")
            .toLowerCase()
            .includes(q),
    );
});

const filteredApplications = computed(() => {
    if (!applicationSearch.value) return props.applications;

    const q = applicationSearch.value.toLowerCase();

    return props.applications.filter((a) =>
        [a.application_no, a.student_name, a.room_type]
            .filter(Boolean)
            .join(" ")
            .toLowerCase()
            .includes(q),
    );
});

const selectedResidentLabel = computed(() => {
    const resident = props.residents.find(
        (r) => r.id == createForm.resident_id,
    );

    if (!resident) return "";

    return `${resident.first_name} ${resident.last_name} (${resident.resident_code})`;
});

const selectedApplicationLabel = computed(() => {
    const application = props.applications.find(
        (a) => a.id == createForm.application_id,
    );

    if (!application) return "";

    return `${application.application_no} - ${application.student_name}`;
});

function selectResident(id) {
    createForm.resident_id = id;
    showResidentDropdown.value = false;
    residentSearch.value = "";
}

function selectApplication(id) {
    createForm.application_id = id;
    showApplicationDropdown.value = false;
    applicationSearch.value = "";
}
</script>

<template>
    <Head title="Billing" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-clay-900">Billing</h1>
                    <p class="text-sm text-clay-600">
                        Fee invoices and payment collection
                    </p>
                </div>
            </div>
        </template>
        <div class="mb-2">
            <div class="flex gap-2 justify-end">
                <Link
                    :href="route('billing.config.index')"
                    class="px-3 py-2 text-sm rounded-clay-sm border border-clay-200 flex items-center gap-1.5 text-clay-600 hover:bg-clay-100 clay-btn-secondary"
                >
                    <Settings class="h-4 w-4" /> Monthly Config
                </Link>
                <PrimaryButton type="button" @click="createOpen = true">
                    <Plus class="h-4 w-4" /> New Invoice
                </PrimaryButton>
            </div>
        </div>

        <div class="space-y-5">
            <!-- Billing Tabs -->
            <div
                class="clay-card p-1 flex rounded-clay-lg"
            >
                <button
                    type="button"
                    @click="
                        filters.tab = 'current';
                        applyFilters();
                    "
                    class="flex-1 px-4 py-2.5 text-sm font-medium rounded-clay-lg transition"
                    :class="
                        filters.tab === 'current'
                            ? 'bg-brand-blue-600 text-white'
                            : 'text-clay-600 hover:bg-clay-100'
                    "
                >
                    Current Bills
                </button>

                <button
                    type="button"
                    @click="
                        filters.tab = 'refunded';
                        applyFilters();
                    "
                    class="flex-1 px-4 py-2.5 text-sm font-medium rounded-clay-lg transition"
                    :class="
                        filters.tab === 'refunded'
                            ? 'bg-purple-600 text-white'
                            : 'text-clay-600 hover:bg-clay-100'
                    "
                >
                    Refunded Bills
                    <span
                        v-if="stats.refundedCount"
                        class="ml-1.5 px-1.5 py-0.5 rounded-full text-[10px]"
                        :class="
                            filters.tab === 'refunded'
                                ? 'bg-white/20 text-white'
                                : 'bg-purple-50 text-purple-700'
                        "
                    >
                        {{ stats.refundedCount }}
                    </span>
                </button>
            </div>
            <!-- Enhanced Stats -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div
                    class="clay-card p-3 text-center"
                >
                    <p class="text-lg font-bold text-clay-900">
                        {{ formatCurrency(stats.totalBilled) }}
                    </p>
                    <p class="text-xs text-clay-600">Total Billed</p>
                </div>
                <div
                    class="clay-card p-3 text-center"
                >
                    <p class="text-lg font-bold text-brand-green-600">
                        {{ formatCurrency(stats.paidAmount) }}
                    </p>
                    <p class="text-xs text-clay-600">Collected</p>
                </div>
                <div
                    class="clay-card p-3 text-center"
                >
                    <p class="text-lg font-bold text-amber-600">
                        {{ stats.pendingCount }}
                    </p>
                    <p class="text-xs text-clay-600">Pending</p>
                </div>
                <div
                    class="clay-card p-3 text-center"
                >
                    <p class="text-lg font-bold text-brand-blue-600">
                        {{ stats.partialCount }}
                    </p>
                    <p class="text-xs text-clay-600">Partial</p>
                </div>
                <div
                    class="clay-card p-3 text-center"
                >
                    <p class="text-lg font-bold text-purple-600">
                        {{ stats.lateFeePendingCount }}
                    </p>
                    <p class="text-xs text-clay-600">Late Fee Pending</p>
                </div>
                <div
                    class="clay-card p-3 text-center"
                >
                    <p class="text-lg font-bold text-red-600">
                        {{ stats.overdueCount }}
                    </p>
                    <p class="text-xs text-clay-600">Overdue</p>
                </div>
            </div>

            <!-- Search and Filters -->
            <div class="space-y-3">
                <!-- Search Bar -->
                <div class="flex items-center gap-2">
                    <div class="relative flex-1 min-w-0">
                        <TextInput
                            v-model="filters.search"
                            type="text"
                            placeholder="Search by resident name, invoice number, code..."
                            class="flex-1 text-sm outline-none bg-transparent"
                            :icon="Search"
                            @input="convertSearchToHindi"
                            @keyup.enter="applyFilters"
                        />
                    </div>

                    <button
                        v-if="filters.search"
                        type="button"
                        @click="clearSearch"
                        class="p-3 text-clay-400 hover:text-clay-600"
                        title="Clear search"
                    >
                        <X class="h-4 w-4" />
                    </button>

                    <button
                        type="button"
                        @click="toggleHindiSearch"
                        class="inline-flex items-center gap-1.5 rounded-clay-lg px-3 py-2.5 text-xs font-bold transition"
                        :class="
                            hindiSearch
                                ? 'clay-btn-primary'
                                : 'clay-btn-secondary text-clay-600'
                        "
                        :aria-pressed="hindiSearch"
                        title="Toggle Hindi search"
                    >
                        <Languages class="h-4 w-4" />
                        {{ hindiSearch ? "हिंदी" : "EN" }}
                    </button>
                </div>

                <p class="text-xs text-clay-500 mt-1">
                    Press Enter to search or use the filters below
                </p>

                <!-- Filters -->
                <div class="flex flex-col sm:flex-row gap-3">
                    <select
                        v-model="filters.status"
                        @change="applyFilters"
                        class="w-auto rounded-clay-lg border-clay-200 text-sm clay-input"
                    >
                        <option value="all">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="partial">Partial</option>
                        <option value="late_fee_pending">
                            Late Fee Pending
                        </option>
                        <option value="paid">Paid</option>
                        <option value="overdue">Overdue</option>
                        <option value="waived">Waived</option>
                    </select>
                    <select
                        v-model="filters.month"
                        @change="applyFilters"
                        class="w-auto rounded-clay-lg border-clay-200 text-sm clay-input pr-8"
                    >
                        <option value="">All Months</option>
                        <option v-for="m in 12" :key="m" :value="m">
                            {{
                                new Date(2026, m - 1).toLocaleString(
                                    "default",
                                    {
                                        month: "long",
                                    },
                                )
                            }}
                        </option>
                    </select>
                    <select
                        v-model="filters.year"
                        @change="applyFilters"
                        class="w-auto rounded-clay-lg border-clay-200 text-sm clay-input pr-8"
                    >
                        <option value="">All Years</option>
                        <option value="2026">2026</option>
                        <option value="2025">2025</option>
                    </select>
                    <select
                        v-model="filters.deleted"
                        @change="applyFilters"
                        class="w-auto rounded-clay-lg border-clay-200 text-sm clay-input"
                    >
                        <option value="active">Active Invoices</option>
                        <option value="only">
                            Deleted Invoices ({{ stats.deletedCount || 0 }})
                        </option>
                        <option value="with">All Including Deleted</option>
                    </select>
                    <select
                        v-model="filters.fee_type"
                        @change="applyFilters"
                        class="w-auto rounded-clay-lg border-clay-200 text-sm clay-input"
                    >
                        <option value="all">All Fee Types</option>

                        <option
                            v-for="type in feeTypes"
                            :key="type"
                            :value="type"
                        >
                            {{
                                type
                                    .replace(/_/g, " ")
                                    .replace(/\b\w/g, (char) =>
                                        char.toUpperCase(),
                                    )
                            }}
                        </option>
                    </select>
                </div>
            </div>

            <!-- Table -->
            <div
                class="clay-card overflow-hidden"
            >
                <div class="flex items-center justify-between mb-3">
                    <div class="p-2">
                        <h2 class="text-base font-semibold text-clay-900">
                            {{
                                filters.tab === "refunded"
                                    ? "Refunded Bills"
                                    : "Current Bills"
                            }}
                        </h2>

                        <p class="text-xs text-clay-500 mt-0.5">
                            {{
                                filters.tab === "refunded"
                                    ? "Security deposits and other refunded invoices"
                                    : "Active and outstanding billing invoices"
                            }}
                        </p>
                    </div>

                    <div v-if="filters.tab === 'refunded'" class="text-right">
                        <p class="text-xs text-gray-500">Total Refunded</p>
                        <p class="text-sm font-bold text-purple-600">
                            {{ formatCurrency(stats.refundedAmount || 0) }}
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-sm">
                    <thead class="bg-clay-50 text-clay-700 text-xs uppercase">
                        <tr>
                            <th class="text-left px-4 py-3">Invoice</th>
                            <th class="text-left px-4 py-3">Resident</th>
                            <th class="text-left px-4 py-3">Items</th>
                            <th class="text-left px-4 py-3">Amount</th>
                            <th class="text-left px-4 py-3">Due</th>
                            <th class="text-left px-4 py-3">Status</th>
                            <th class="text-right px-4 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="inv in invoices.data"
                            :key="inv.id"
                            :class="{
                                'bg-red-50/40 opacity-75': inv.deleted_at,
                            }"
                        >
                            <td class="px-4 py-3">
                                <p class="font-medium text-clay-900">
                                    {{ inv.invoice_number }}
                                </p>
                                <Badge
                                    v-if="
                                        inv.fee_type === 'security_deposit' &&
                                        inv.refund_status === 'refunded'
                                    "
                                    :color="statusColor[inv.refund_status]"
                                >
                                    {{
                                        statusLabel[inv.refund_status] ||
                                        inv.refund_status
                                    }}
                                </Badge>

                                <span
                                    v-if="inv.deleted_at"
                                    class="inline-flex mt-1 rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-medium text-red-700"
                                >
                                    Deleted
                                </span>
                                <p
                                    v-if="inv.month_label"
                                    class="text-xs text-clay-600"
                                >
                                    {{ inv.month_label }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="text-clay-600">
                                        <template v-if="inv.resident">
                                            {{ inv.resident.first_name }}
                                            {{ inv.resident.last_name }}
                                        </template>
                                        <template v-else>
                                            {{ inv.application?.student_name }}
                                        </template>
                                    </div>

                                    <Link
                                        v-if="inv.resident_id"
                                        :href="
                                            route(
                                                'billing.resident.history',
                                                inv.resident_id,
                                            )
                                        "
                                        class="p-1 rounded hover:bg-clay-100 text-clay-600 hover:text-brand-blue-600"
                                        title="View Payment History"
                                    >
                                        <History class="h-3.5 w-3.5" />
                                    </Link>
                                </div>
                                <div>
                                    <p
                                        class="text-xs text-clay-900"
                                        v-if="inv.resident?.current_stay"
                                    >
                                        Room no. -
                                        {{
                                            inv.resident?.current_stay?.room
                                                ?.room_number
                                        }}
                                    </p>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-clay-600">
                                <div class="space-y-1">
                                    <div
                                        v-for="item in inv.items"
                                        :key="item.id"
                                        class="text-xs"
                                        :class="
                                            item.is_late_fee
                                                ? 'text-red-600 font-medium'
                                                : 'text-clay-600'
                                        "
                                    >
                                        {{ item.title }}:
                                        {{ formatCurrency(item.amount) }}
                                        <span
                                            v-if="item.is_late_fee"
                                            class="text-[10px] bg-red-50 px-1 rounded"
                                        >
                                            Late Fee
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-clay-900 font-medium">
                                    {{ formatCurrency(inv.amount) }}
                                </p>
                                <p
                                    v-if="
                                        inv.is_overdue &&
                                        Number(inv.late_fee_amount) > 0 &&
                                        !inv.late_fee_waived
                                    "
                                    class="text-xs text-red-600"
                                >
                                    + {{ formatCurrency(inv.late_fee_amount) }}
                                    late fee applied
                                </p>

                                <p
                                    v-else-if="
                                        Number(inv.late_fee_amount) > 0 &&
                                        !inv.late_fee_waived
                                    "
                                    class="text-xs text-clay-600"
                                >
                                    Late fee after due date:
                                    {{ formatCurrency(inv.late_fee_amount) }}
                                </p>
                                <p
                                    v-if="inv.late_fee_waived"
                                    class="text-xs text-green-600 line-through"
                                >
                                    {{ formatCurrency(inv.late_fee_amount) }}
                                    waived
                                </p>
                                <p class="text-xs text-clay-600">
                                    Paid: {{ formatCurrency(inv.paid_amount) }}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-clay-600 text-xs">
                                <div class="flex items-center gap-1">
                                    <Calendar class="h-3 w-3" />
                                    {{ inv.due_date }}
                                </div>
                                <p
                                    v-if="inv.is_overdue"
                                    class="text-red-600 font-medium mt-1"
                                >
                                    Overdue!
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <Badge :color="statusColor[inv.status]">
                                    {{ statusLabel[inv.status] || inv.status }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3">
                                <div>
                                    <div
                                        class="flex justify-end items-center gap-2 flex-wrap"
                                        v-if="!inv.deleted_at"
                                    >
                                        <!-- Current Bills Actions -->
                                        <template
                                            v-if="filters.tab === 'current'"
                                        >
                                            <!-- Record Payment -->
                                            <button
                                                v-if="inv.status !== 'paid'"
                                                @click="openPay(inv)"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-blue-700"
                                            >
                                                <CreditCard
                                                    class="h-3.5 w-3.5"
                                                />
                                                Pay
                                            </button>

                                            <!-- Waive Late Fee -->
                                            <button
                                                v-if="
                                                    inv.late_fee_amount > 0 &&
                                                    !inv.late_fee_waived &&
                                                    inv.status ===
                                                        'late_fee_pending'
                                                "
                                                @click="openWaive(inv)"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-amber-700"
                                            >
                                                <Ban class="h-3.5 w-3.5" />
                                                Waive
                                            </button>
                                        </template>

                                        <!-- Refunded Bills Actions -->
                                        <template v-else>
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-purple-50 border border-purple-200 px-3 py-1.5 text-xs font-medium text-purple-700"
                                            >
                                                <CheckCircle
                                                    class="h-3.5 w-3.5"
                                                />
                                                Refund Completed
                                            </span>
                                        </template>

                                        <!-- View Payments -->
                                        <button
                                            v-if="inv.payments?.length"
                                            @click="
                                                inv.showPayments =
                                                    !inv.showPayments
                                            "
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-200"
                                        >
                                            <Eye class="h-3.5 w-3.5" />

                                            {{ inv.payments.length }} Payments
                                        </button>

                                        <!-- PDFs -->
                                        <template
                                            v-if="inv.fee_type !== 'donation'"
                                        >
                                            <a
                                                :href="`/billing/${inv.id}/print/en`"
                                                target="_blank"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-green-700"
                                            >
                                                <FileText class="h-3.5 w-3.5" />
                                                EN
                                            </a>

                                            <a
                                                :href="
                                                    route(
                                                        'billing.print.hi',
                                                        inv.id,
                                                    )
                                                "
                                                target="_blank"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-purple-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-purple-700"
                                            >
                                                <Languages
                                                    class="h-3.5 w-3.5"
                                                />
                                                हिंदी
                                            </a>
                                        </template>

                                        <template v-else>
                                            <a
                                                :href="
                                                    route(
                                                        'billing.donation-print.hi',
                                                        inv.id,
                                                    )
                                                "
                                                target="_blank"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-purple-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-purple-700"
                                            >
                                                <FileText class="h-3.5 w-3.5" />
                                                Receipt
                                            </a>
                                        </template>

                                        <button
                                            v-if="filters.tab === 'current'"
                                            @click="destroy(inv)"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-700"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>

                                        <Link
                                            v-if="
                                                page.props.auth.user.permissions?.billing?.includes(
                                                    'edit',
                                                ) ||
                                                (page.props.auth.user.role ===
                                                    'super_admin' &&
                                                    inv.status != 'paid' &&
                                                    inv.status !=
                                                        'late_fee_pending')
                                            "
                                            :href="`/billing/${inv.id}/edit`"
                                            class="text-indigo-600 hover:text-indigo-900 rounded-lg inline-flex items-center bg-gray-200 px-3 py-1.5"
                                            title="Edit invoice"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </Link>
                                    </div>
                                    <div v-else>
                                        <button
                                            type="button"
                                            @click="restoreInvoice(inv)"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-green-700"
                                        >
                                            <RotateCcw class="h-3.5 w-3.5" />
                                            Restore
                                        </button>
                                    </div>
                                </div>

                                <!-- Payment History -->
                                <div
                                    v-if="inv.showPayments"
                                    class="mt-3 p-3 bg-gray-50 rounded-lg"
                                >
                                    <p
                                        class="text-xs font-medium text-gray-700 mb-2"
                                    >
                                        Payment History
                                    </p>
                                    <div
                                        v-for="payment in inv.payments"
                                        :key="payment.id"
                                        class="flex items-center justify-between py-1.5 border-b border-gray-200 last:border-0"
                                    >
                                        <div>
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <p
                                                    class="text-xs text-gray-900"
                                                >
                                                    {{
                                                        formatCurrency(
                                                            payment.amount,
                                                        )
                                                    }}
                                                </p>

                                                <!-- Normal display -->
                                                <button
                                                    v-if="
                                                        editingPaymentModeId !==
                                                        payment.id
                                                    "
                                                    type="button"
                                                    class="text-xs text-brand-blue-600 hover:text-brand-blue-800 hover:underline"
                                                    @click="
                                                        startEditPaymentMode(
                                                            payment,
                                                        )
                                                    "
                                                >
                                                    via
                                                    {{ payment.payment_mode }}
                                                </button>

                                                <!-- Edit mode -->
                                                <select
                                                    v-else
                                                    v-model="
                                                        payment.payment_mode
                                                    "
                                                    class="rounded-md border-gray-300 text-xs py-1"
                                                    @change="
                                                        updatePaymentMode(
                                                            payment,
                                                        )
                                                    "
                                                    @blur="
                                                        cancelEditPaymentMode
                                                    "
                                                >
                                                    <option
                                                        v-for="mode in paymentModeOptions"
                                                        :key="mode.value"
                                                        :value="mode.value"
                                                    >
                                                        {{ mode.label }}
                                                    </option>
                                                </select>
                                            </div>
                                            <p
                                                class="text-[10px] text-gray-700"
                                            >
                                                {{ payment.payment_date }} •
                                                <a
                                                    :href="
                                                        route(
                                                            'billing.payments.receipt',
                                                            payment.id,
                                                        )
                                                    "
                                                    target="_blank"
                                                    ><u>{{
                                                        payment.receipt_number
                                                    }}</u></a
                                                >
                                            </p>
                                            <p
                                                v-if="payment.transaction_id"
                                                class="text-[10px] text-gray-600"
                                            >
                                                TXN:
                                                {{ payment.transaction_id }}
                                            </p>
                                        </div>
                                        <div class="flex gap-1">
                                            <a
                                                v-for="proof in payment.proofs"
                                                :key="proof.id"
                                                :href="`storage/${proof.file_path}`"
                                                target="_blank"
                                                class="p-1 rounded bg-white border hover:bg-gray-50"
                                            >
                                                <Upload
                                                    class="h-3 w-3 text-gray-700"
                                                />
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!invoices.data.length">
                            <td
                                colspan="7"
                                class="px-4 py-10 text-center text-clay-600"
                            >
                                No invoices found
                            </td>
                        </tr>
                    </tbody>
                </table>
                </div>
                <div
                    v-if="invoices.links?.length > 3"
                    class="flex items-center justify-center gap-1 py-3 border-t border-clay-200"
                >
                    <template v-for="link in invoices.links" :key="link.label">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            v-html="link.label"
                            class="px-3 py-1 text-xs rounded-clay-lg"
                            :class="
                                link.active
                                    ? 'bg-brand-blue-600 text-white'
                                    : 'text-clay-600 hover:bg-clay-100'
                            "
                        />
                        <span
                            v-else
                            v-html="link.label"
                            class="px-3 py-1 text-xs text-clay-400"
                        />
                    </template>
                </div>
            </div>
        </div>

        <!-- Create Modal -->
        <Modal :show="createOpen" @close="createOpen = false" title="New Invoice">
            <form @submit.prevent="submitCreate" class="p-2 space-y-3">
                <!-- Global Errors -->
                <div
                    v-if="Object.keys(createForm.errors).length > 0"
                    class="p-3 bg-red-50 border border-red-200 rounded-lg"
                >
                    <p class="text-sm text-red-700 font-medium">
                        Please fix the following errors:
                    </p>
                    <ul class="text-xs text-red-600 mt-1 list-disc list-inside">
                        <li
                            v-for="(error, field) in createForm.errors"
                            :key="field"
                        >
                            {{ error }}
                        </li>
                    </ul>
                </div>

                <!-- Invoice Target -->
                <div>
                    <InputLabel value="Invoice For *" />

                    <select
                        v-model="createForm.invoice_for"
                        class="w-full rounded-clay-sm border-clay-200 text-sm clay-input"
                    >
                        <option value="resident">Existing Resident</option>
                        <option value="application">
                            Pre-Booking Application
                        </option>
                        <option value="donation">Donation (no resident)</option>
                    </select>
                </div>

                <!-- Existing Resident -->
                <!-- <div v-if="createForm.invoice_for === 'resident'">
                    <InputLabel value="Resident *" />

                    <select
                        v-model="createForm.resident_id"
                        class="w-full rounded-lg border-gray-300 text-sm"
                        :required="createForm.invoice_for === 'resident'"
                    >
                        <option value="" disabled>Select resident</option>

                        <option
                            v-for="r in residents"
                            :key="r.id"
                            :value="r.id"
                        >
                            {{ r.first_name }} {{ r.last_name }} ({{
                                r.resident_code
                            }}) ({{
                                r.active_stay?.room?.floor?.building?.name
                            }}
                            - {{ r.active_stay?.room?.floor?.name }} -
                            {{ r.active_stay?.room?.room_number }} -
                            {{ r.active_stay?.bed?.bed_number }})
                        </option>
                    </select>

                    <InputError :message="createForm.errors.resident_id" />
                </div> -->

                <div v-if="createForm.invoice_for === 'resident'">
                    <InputLabel value="Resident *" />

                    <div class="relative">
                        <button
                            type="button"
                            @click="
                                showResidentDropdown = !showResidentDropdown
                            "
                            class="w-full border border-clay-200 rounded-clay-sm px-3 py-2 text-left bg-white flex justify-between items-center clay-btn-secondary"
                        >
                            <span>
                                {{ selectedResidentLabel || "Select Resident" }}
                            </span>

                            <svg
                                class="w-4 h-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 9l-7 7-7-7"
                                />
                            </svg>
                        </button>

                        <div
                            v-if="showResidentDropdown"
                            class="absolute z-50 mt-1 w-full bg-white border border-clay-200 rounded-clay-sm shadow-clay-raised-lg max-h-96 flex flex-col"
                        >
                            <div class="p-2 border-b border-clay-200">
                                <input
                                    v-model="residentSearch"
                                    type="text"
                                    placeholder="Search resident..."
                                    class="w-full border border-clay-200 rounded-clay-lg px-3 py-2 text-sm clay-input"
                                    @input="convertResidentSearchToHindi"
                                />
                            </div>

                            <div class="overflow-y-auto">
                                <div
                                    v-for="resident in filteredResidents"
                                    :key="resident.id"
                                    @click="selectResident(resident.id)"
                                    class="p-3 cursor-pointer hover:bg-clay-50 border-b border-clay-200"
                                >
                                    <div class="font-medium">
                                        {{ resident.first_name }}
                                        {{ resident.last_name }}
                                    </div>

                                    <div class="text-xs text-clay-500">
                                        {{ resident.resident_code }}
                                    </div>

                                    <div class="text-xs text-gray-400 mt-1">
                                        {{
                                            resident.active_stay?.room?.floor
                                                ?.building?.name
                                        }}
                                        →
                                        {{
                                            resident.active_stay?.room?.floor
                                                ?.name
                                        }}
                                        →
                                        {{
                                            resident.active_stay?.room
                                                ?.room_number
                                        }}
                                        →
                                        {{
                                            resident.active_stay?.bed
                                                ?.bed_number
                                        }}
                                    </div>
                                </div>

                                <div
                                    v-if="!filteredResidents.length"
                                    class="text-center py-4 text-clay-500 text-sm"
                                >
                                    No residents found
                                </div>
                            </div>
                        </div>
                    </div>

                    <InputError :message="createForm.errors.resident_id" />
                </div>

                <!-- Pre-Booking Application -->
                <!-- <div v-if="createForm.invoice_for === 'application'">
                    <InputLabel value="Pre-Booking Application *" />

                    <select
                        v-model="createForm.application_id"
                        class="w-full rounded-lg border-gray-300 text-sm"
                        :required="createForm.invoice_for === 'application'"
                    >
                        <option value="" disabled>Select application</option>

                        <option
                            v-for="application in applications"
                            :key="application.id"
                            :value="application.id"
                        >
                            {{ application.application_no }}
                            -
                            {{ application.student_name }}
                            ({{ application.room_type }})
                        </option>
                    </select>

                    <InputError :message="createForm.errors.application_id" />
                </div> -->

                <div v-if="createForm.invoice_for === 'application'">
                    <InputLabel value="Pre-Booking Application *" />

                    <div class="relative">
                        <button
                            type="button"
                            @click="
                                showApplicationDropdown =
                                    !showApplicationDropdown
                            "
                            class="w-full border border-clay-200 rounded-clay-sm px-3 py-2 text-left bg-white flex justify-between items-center clay-btn-secondary"
                        >
                            <span>
                                {{
                                    selectedApplicationLabel ||
                                    "Select Application"
                                }}
                            </span>

                            <svg
                                class="w-4 h-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 9l-7 7-7-7"
                                />
                            </svg>
                        </button>

                        <div
                            v-if="showApplicationDropdown"
                            class="absolute z-50 mt-1 w-full bg-white border border-clay-200 rounded-clay-sm shadow-clay-raised-lg max-h-96 flex flex-col"
                        >
                            <div class="p-2 border-b border-clay-200">
                                <input
                                    v-model="applicationSearch"
                                    type="text"
                                    placeholder="Search application..."
                                    class="w-full border border-clay-200 rounded-clay-lg px-3 py-2 text-sm clay-input"
                                    @input="convertApplicationSearchToHindi"
                                />
                            </div>

                            <div class="overflow-y-auto">
                                <div
                                    v-for="application in filteredApplications"
                                    :key="application.id"
                                    @click="selectApplication(application.id)"
                                    class="p-3 cursor-pointer hover:bg-clay-50 border-b border-clay-200"
                                >
                                    <div class="font-medium">
                                        {{ application.application_no }}
                                    </div>

                                    <div class="text-sm text-clay-600">
                                        {{ application.student_name }}
                                    </div>

                                    <div class="text-xs text-gray-400">
                                        {{ application.room_type }}
                                    </div>
                                </div>

                                <div
                                    v-if="!filteredApplications.length"
                                    class="text-center py-4 text-clay-500 text-sm"
                                >
                                    No applications found
                                </div>
                            </div>
                        </div>
                    </div>

                    <InputError :message="createForm.errors.application_id" />
                </div>

                <div>
                    <InputLabel value="Fee Type *" />
                    <select
                        v-model="createForm.fee_type"
                        class="w-full rounded-clay-sm border-clay-200 text-sm clay-input"
                        required
                    >
                        <option value="hostel_fee">Hostel Fee</option>
                        <option value="security_deposit">
                            Security Deposit
                        </option>
                        <option value="registration_fee">
                            Registration Fee
                        </option>
                        <option value="short_stay">Short Stay</option>
                        <option value="donation">Donation</option>
                    </select>
                </div>

                <!-- ═══════════════════════════════════════════════ -->
                <!-- HOSTEL FEE — rent, mess, other -->
                <!-- ═══════════════════════════════════════════════ -->

                <div v-if="createForm.fee_type === 'hostel_fee'">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel value="Rent" />
                            <TextInput
                                type="number"
                                v-model="createForm.rent_amount"
                            />
                            <InputError
                                :message="createForm.errors.rent_amount"
                            />
                        </div>
                        <div>
                            <InputLabel value="Mess" />
                            <TextInput
                                type="number"
                                v-model="createForm.mess_amount"
                            />
                            <InputError
                                :message="createForm.errors.mess_amount"
                            />
                        </div>
                        <div>
                            <InputLabel value="Other Amount" />
                            <TextInput
                                type="number"
                                v-model="createForm.other_amount"
                            />
                            <InputError
                                :message="createForm.errors.other_amount"
                            />
                        </div>
                    </div>
                    <div>
                        <InputLabel value="Other Title" />
                        <TextInput
                            v-model="createForm.other_title"
                            placeholder="Electricity, Fine, etc."
                        />
                        <InputError :message="createForm.errors.other_title" />
                    </div>
                </div>

                <!-- ═══════════════════════════════════════════════ -->
                <!-- SECURITY DEPOSIT -->
                <!-- ═══════════════════════════════════════════════ -->

                <div v-if="createForm.fee_type === 'security_deposit'">
                    <InputLabel value="Deposit Amount (₹)" />
                    <TextInput
                        type="number"
                        v-model="createForm.deposit_amount"
                        min="0.01"
                        step="0.01"
                    />
                    <p class="text-xs text-clay-500 mt-1">
                        Refundable security deposit for this stay.
                    </p>
                    <InputError :message="createForm.errors.deposit_amount" />
                </div>

                <!-- ═══════════════════════════════════════════════ -->
                <!-- REGISTRATION FEE -->
                <!-- ═══════════════════════════════════════════════ -->

                <div v-if="createForm.fee_type === 'registration_fee'">
                    <InputLabel value="Registration Fee Amount (₹)" />
                    <TextInput
                        type="number"
                        v-model="createForm.registration_amount"
                        min="0.01"
                        step="0.01"
                    />
                    <p class="text-xs text-clay-500 mt-1">
                        One-time registration fee.
                    </p>
                    <InputError
                        :message="createForm.errors.registration_amount"
                    />
                </div>

                <!-- ═══════════════════════════════════════════════ -->
                <!-- SHORT STAY -->
                <!-- ═══════════════════════════════════════════════ -->

                <div v-if="createForm.fee_type === 'short_stay'">
                    <InputLabel value="Short Stay Amount (₹)" />
                    <TextInput
                        type="number"
                        v-model="createForm.short_stay_amount"
                        min="0.01"
                        step="0.01"
                    />
                    <p class="text-xs text-clay-500 mt-1">
                        Accommodation charge for the short stay period.
                    </p>
                    <InputError
                        :message="createForm.errors.short_stay_amount"
                    />
                </div>

                <!-- ═══════════════════════════════════════════════ -->
                <!-- DONATION — multi-line descriptions + donor info -->
                <!-- ═══════════════════════════════════════════════ -->

                <div v-if="createForm.fee_type === 'donation'">
                    <p class="text-sm font-medium text-clay-700 mb-2">
                        Donation Items *
                    </p>

                    <div class="space-y-2">
                        <div
                            v-for="(item, index) in createForm.donation_items"
                            :key="index"
                            class="flex flex-wrap items-center gap-2"
                        >
                            <TextInput
                                v-model="item.description"
                                placeholder="Description (e.g. General Donation, Festival Fund)"
                                class="flex-1 min-w-[180px] text-sm"
                                @input="convertDonationItemToHindi(item)"
                            />
                            <TextInput
                                type="number"
                                v-model.number="item.amount"
                                placeholder="₹ Amount"
                                min="0.01"
                                step="0.01"
                                class="w-28 text-sm"
                            />
                            <button
                                type="button"
                                @click="
                                    createForm.donation_items.splice(index, 1)
                                "
                                class="p-2 text-red-600 hover:bg-red-50 hover:bg-clay-100 rounded flex-shrink-0"
                                title="Remove"
                            >
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="
                            createForm.donation_items.push({
                                description: '',
                                amount: 0,
                            })
                        "
                        class="mt-2 text-sm text-brand-blue-600 hover:text-brand-blue-700 font-medium"
                    >
                        + Add another line
                    </button>

                    <InputError
                        :message="createForm.errors['donation_items']"
                        class="mt-1"
                    />

                    <div class="mt-4 grid grid-cols-1 gap-3">
                        <div>
                            <InputLabel value="Donator Name" />
                            <TextInput
                                v-model="createForm.donator_name"
                                placeholder="Optional"
                                @input="convertDonatorNameToHindi"
                            />
                        </div>
                        <div>
                            <InputLabel value="Donator Address" />
                            <TextInput
                                v-model="createForm.donator_address"
                                placeholder="Optional"
                                @input="convertDonatorAddressToHindi"
                            />
                        </div>
                        <div>
                            <InputLabel value="Donator Phone" />
                            <TextInput
                                v-model="createForm.donator_phone"
                                placeholder="Optional"
                            />
                        </div>
                    </div>
                </div>

                <div>
                    <InputLabel value="Due Date *" />
                    <TextInput
                        type="date"
                        v-model="createForm.due_date"
                        required
                    />
                    <InputError :message="createForm.errors.due_date" />
                </div>
                <div>
                    <InputLabel value="Late Fee Per Day" />

                    <TextInput
                        type="number"
                        v-model="createForm.late_fee_per_day"
                        min="0"
                        step="0.01"
                        class="w-full"
                        placeholder="e.g. 50"
                    />

                    <p class="text-xs text-clay-600 mt-1">
                        Charged for every day the invoice remains unpaid after
                        the due date.
                    </p>

                    <InputError :message="createForm.errors.late_fee_per_day" />
                </div>
                <div>
                    <InputLabel value="Description" />
                    <textarea
                        v-model="createForm.description"
                        rows="2"
                        class="w-full rounded-clay-sm border-clay-200 text-sm clay-input"
                    ></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="px-4 py-2 text-sm rounded-clay-sm border border-clay-200 clay-btn-danger"
                        @click="createOpen = false"
                    >
                        Cancel
                    </button>
                    <PrimaryButton :disabled="createForm.processing" type="submit"
                        >Create Invoice</PrimaryButton
                    >
                </div>
            </form>
        </Modal>

        <!-- Payment Modal with Proof Upload -->
        <Modal :show="payOpen" @close="payOpen = false" :title="`₹ Record Payment — ${ payingInvoice?.invoice_number }`">
            <form
                @submit.prevent="submitPay"
                class="p-2 space-y-3"
                v-if="payingInvoice"
            >
                <!-- Global Errors -->
                <div
                    v-if="Object.keys(payForm.errors).length > 0"
                    class="p-3 bg-red-50 border border-red-200 rounded-sm"
                >
                    <p class="text-sm text-red-700 font-medium">
                        Please fix the following errors:
                    </p>
                    <ul class="text-xs text-red-600 mt-1 list-disc list-inside">
                        <li
                            v-for="(error, field) in payForm.errors"
                            :key="field"
                        >
                            {{ error }}
                        </li>
                    </ul>
                </div>

                <div class="bg-clay-50 rounded-clay-sm p-3 text-sm clay-card">
                    <p>
                        Core Amount:
                        <span class="font-bold">{{
                            formatCurrency(payingInvoice.amount)
                        }}</span>
                    </p>
                    <p v-if="paymentIsOverdue && paymentLateFee > 0">
                        Applied Late Fee:
                        <span class="font-bold text-red-600">
                            {{ formatCurrency(paymentLateFee) }}
                        </span>
                        <span
                            v-if="Number(payingInvoice.late_fee_per_day) > 0"
                            class="text-xs text-gray-600"
                        >
                            ({{
                                formatCurrency(payingInvoice.late_fee_per_day)
                            }}/day)
                        </span>
                    </p>

<p
                            v-if="Number(payingInvoice.late_fee_amount) > 0 &&
                            !payingInvoice.late_fee_waived"
                        >
                            Late Fee if paid after {{ payingInvoice.due_date }}:
                            <span class="font-medium text-clay-700">
                                {{ formatCurrency(payingInvoice.late_fee_amount) }}
                            </span>
                        </p>

                    <p>
                        Total Payable:
                        <span class="font-bold">
                            {{ formatCurrency(paymentTotalPayable) }}
                        </span>
                    </p>

                    <p>
                        Balance Due:
                        <span class="font-bold text-amber-600">
                            {{ formatCurrency(paymentBalanceDue) }}
                        </span>
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Amount *" />
                        <TextInput
                            type="number"
                            v-model="payForm.amount"
                            :max="paymentBalanceDue"
                            step="0.01"
                            required
                        />
                        <InputError :message="payForm.errors.amount" />
                    </div>
                    <div>
                        <InputLabel value="Mode *" />
                        <select
                            v-model="payForm.payment_mode"
                            class="w-full rounded-clay-sm border-clay-200 text-sm clay-input"
                        >
                            <option value="cash">Cash</option>
                            <option value="upi">UPI</option>
                            <option value="card">Card</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="other">Other</option>
                        </select>
                        <InputError :message="payForm.errors.payment_mode" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Payment Date *" />
                        <TextInput
                            type="date"
                            v-model="payForm.payment_date"
                            required
                        />
                        <InputError :message="payForm.errors.payment_date" />
                    </div>
                    <div>
                        <InputLabel value="Transaction ID" />
                        <TextInput v-model="payForm.transaction_id" />
                        <InputError :message="payForm.errors.transaction_id" />
                    </div>
                </div>

                <!-- Proof Upload -->
                <div>
                    <InputLabel value="Payment Proof (Screenshots/Photos)" />
                    <input
                        type="file"
                        multiple
                        accept="image/*"
                        @change="handleProofUpload"
                        class="w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-brand-blue-600 hover:file:bg-blue-100"
                    />
                    <div v-if="paymentProofs.length" class="flex gap-2 mt-2">
                        <img
                            v-for="(url, i) in paymentProofs"
                            :key="i"
                            :src="url"
                            class="h-16 w-16 object-cover rounded-lg border"
                        />
                    </div>
                    <InputError :message="payForm.errors.proofs" />
                    <InputError :message="payForm.errors['proofs.0']" />
                </div>

                <div>
                    <InputLabel value="Notes" />
                    <textarea
                        v-model="payForm.notes"
                        rows="2"
                        class="w-full rounded-clay-sm border-clay-200 text-sm clay-input"
                    ></textarea>
                    <InputError :message="payForm.errors.notes" />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="px-4 py-2 text-sm rounded-clay-sm border border-clay-200 clay-btn-danger"
                        @click="payOpen = false"
                    >
                        Cancel
                    </button>
                    <PrimaryButton
                        type="submit"
                        :disabled="payForm.processing"
                        class="flex items-center justify-center"
                    >
                        <Wallet
                            v-if="!payForm.processing"
                            class="h-4 w-4 mr-1"
                        />

                        <span
                            v-else
                            class="h-4 w-4 mr-2 border-2 border-white border-t-transparent rounded-full animate-spin"
                        ></span>

                        {{
                            payForm.processing
                                ? "Submitting..."
                                : "Record Payment"
                        }}
                    </PrimaryButton>
                </div>
            </form>
        </Modal>

        <!-- Waive Late Fee Modal -->
        <Modal :show="waiveOpen" @close="waiveOpen = false" title="Waive Late Fee">
            <form
                @submit.prevent="submitWaive"
                class="p-2 space-y-3"
                v-if="waivingInvoice"
            >
                <!-- Global Errors -->
                <div
                    v-if="Object.keys(waiveForm.errors).length > 0"
                    class="p-3 bg-red-50 border border-red-200 rounded-lg"
                >
                    <p class="text-sm text-red-700 font-medium">
                        Please fix the following errors:
                    </p>
                    <ul class="text-xs text-red-600 mt-1 list-disc list-inside">
                        <li
                            v-for="(error, field) in waiveForm.errors"
                            :key="field"
                        >
                            {{ error }}
                        </li>
                    </ul>
                </div>

                <div class="bg-amber-50 rounded-clay-sm p-3 clay-card">
                    <p class="text-sm text-amber-800">
                        Invoice: {{ waivingInvoice.invoice_number }}
                    </p>
                    <p class="text-sm font-bold text-amber-900">
                        Late Fee Amount:
                        {{ formatCurrency(waivingInvoice.late_fee_amount) }}
                    </p>
                    <p class="text-xs text-amber-700 mt-1">
                        Core amount must be paid before waiving late fee.
                    </p>
                </div>

                <div>
                    <InputLabel value="Reason for Waiving *" />
                    <textarea
                        v-model="waiveForm.reason"
                        rows="3"
                        required
                        class="w-full rounded-clay-sm border-clay-200 text-sm clay-input"
                        placeholder="Enter reason for waiving late fee..."
                    ></textarea>
                    <InputError :message="waiveForm.errors.reason" />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="px-4 py-2 text-sm rounded-clay-sm border border-clay-200 clay-btn-danger"
                        @click="waiveOpen = false"
                    >
                        Cancel
                    </button>
                    <PrimaryButton
                        :disabled="waiveForm.processing"
                        type="submit"
                        class="bg-amber-600 hover:bg-amber-700"
                    >
                        <CheckCircle class="h-4 w-4 mr-1" /> Waive Late Fee
                    </PrimaryButton>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
