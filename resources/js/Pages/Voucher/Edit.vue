<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";
import { Head, useForm, router, Link } from "@inertiajs/vue3";
import { CreditCard, ArrowLeft, FileText } from "lucide-vue-next";

const props = defineProps({
    voucher: Object,
});

const form = useForm({
    voucher_number: props.voucher.voucher_number,
    voucher_type: props.voucher.voucher_type || "Payment",
    account: props.voucher.account || "",
    through: props.voucher.through || "",
    on_account_of: props.voucher.on_account_of || "",
    date: props.voucher.date,
    amount: props.voucher.amount,
    amount_in_words: props.voucher.amount_in_words || "",
    description: props.voucher.description || "",
    receiver_signature: props.voucher.receiver_signature || "",
    authorised_signatory: props.voucher.authorised_signatory || "",
    status: props.voucher.status,
});

const submitEdit = () => {
    form.put(route("vouchers.update", { voucher: props.voucher.id }), {
        onSuccess: () => {
            router.route("vouchers.index");
        },
    });
};

const formatCurrency = (amount) =>
    "₹" + Number(amount || 0).toLocaleString("en-IN", {
        minimumFractionDigits: 2,
    });

const formatDate = (value) => {
    if (!value) return "—";
    return new Intl.DateTimeFormat("en-IN", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    }).format(new Date(value));
};

const typeLabel = {
    Payment: "Payment Voucher",
    Receipt: "Receipt Voucher",
    Contra: "Contra Voucher",
    Journal: "Journal Voucher",
};

</script>

<template>
    <Head title="Edit Voucher" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <Link
                        :href="route('vouchers.index')"
                        class="clay-btn-ghost p-2 rounded-lg inline-flex items-center gap-1"
                    >
                        <ArrowLeft class="h-5 w-5" /> Back to Vouchers
                    </Link>
                </div>
            </div>
        </template>
        
        <div class="space-y-6 max-w-3xl">
            <div>
                <h1 class="text-xl font-semibold text-clay-900 mt-1">
                    Edit Voucher
                </h1>
                <p class="text-sm text-clay-600">{{ props.voucher.voucher_number }}</p>
            </div>
            <form @submit.prevent="submitEdit" class="clay-card p-6 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Voucher Number -->
                    <div>
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            Voucher Number *
                        </label>
                        <input
                            v-model="form.voucher_number"
                            type="text"
                            required
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                        />
                    </div>

                    <!-- Voucher Type -->
                    <div>
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            Voucher Type *
                        </label>
                        <select
                            v-model="form.voucher_type"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                        >
                            <option value="Payment">Payment Voucher</option>
                            <option value="Receipt">Receipt Voucher</option>
                            <option value="Contra">Contra Voucher</option>
                            <option value="Journal">Journal Voucher</option>
                        </select>
                    </div>

                    <!-- Date -->
                    <div>
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            Dated *
                        </label>
                        <input
                            v-model="form.date"
                            type="date"
                            required
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                        />
                    </div>

                    <!-- Account / Particulars -->
                    <div class="sm:col-span-2">
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            Account / Particulars *
                        </label>
                        <input
                            v-model="form.account"
                            type="text"
                            required
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                            placeholder="e.g. Housekeeping Exp."
                        />
                    </div>

                    <!-- Through -->
                    <div>
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            Through (Bank)
                        </label>
                        <input
                            v-model="form.through"
                            type="text"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                            placeholder="e.g. ICICI BANK"
                        />
                    </div>

                    <!-- Amount -->
                    <div>
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            Amount *
                        </label>
                        <div class="flex items-center gap-2">
                            <span class="text-clay-500">₹</span>
                            <input
                                v-model.number="form.amount"
                                type="number"
                                step="0.01"
                                min="0"
                                required
                                class="flex-1 mt-1 rounded-xl border-clay-300 bg-white text-sm clay-input pl-8"
                            />
                        </div>
                        <p class="text-xs text-clay-500 mt-1">
                            {{ formatCurrency(form.amount) }}
                        </p>
                    </div>

                    <!-- Amount in Words -->
                    <div class="sm:col-span-2">
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            Amount (in words)
                        </label>
                        <input
                            v-model="form.amount_in_words"
                            type="text"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                            placeholder="e.g. INR Four Thousand Five Hundred Only"
                        />
                    </div>

                    <!-- On Account Of -->
                    <div class="sm:col-span-2">
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            On Account Of
                        </label>
                        <textarea
                            v-model="form.on_account_of"
                            rows="3"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                            placeholder="e.g. jhadu ke liye bhugtan kiya ref.no .*** 9735"
                        ></textarea>
                    </div>

                    <!-- Description -->
                    <div class="sm:col-span-2">
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            Description
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                            placeholder="Voucher description (editable)"
                        ></textarea>
                        <p class="text-xs text-clay-500 mt-1">
                            Editable description for this voucher entry.
                        </p>
                    </div>

                    <!-- Receiver's Signature -->
                    <div>
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            Receiver's Signature
                        </label>
                        <input
                            v-model="form.receiver_signature"
                            type="text"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                            placeholder="Receiver name"
                        />
                    </div>

                    <!-- Authorised Signatory -->
                    <div>
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            Authorised Signatory
                        </label>
                        <input
                            v-model="form.authorised_signatory"
                            type="text"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                            placeholder="Authorised signatory name"
                        />
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="text-sm font-semibold text-clay-700 block mb-1">
                            Status *
                        </label>
                        <select
                            v-model="form.status"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                        >
                            <option value="draft">Draft</option>
                            <option value="posted">Posted</option>
                        </select>
                    </div>
                </div>

                <div v-if="props.voucher.withdrawal_entry" class="pt-4 border-t border-clay-200 bg-clay-50 p-4 rounded-xl">
                    <p class="text-xs font-bold text-clay-600 uppercase mb-2">Linked Withdrawal Entry</p>
                    <div class="space-y-1">
                        <p class="text-sm text-clay-900">
                            {{ props.voucher.withdrawal_entry.narration }}
                        </p>
                        <p class="text-xs text-clay-500">
                            Date: {{ formatDate(props.voucher.withdrawal_entry.transaction_date) }} ·
                            Amount: {{ formatCurrency(props.voucher.withdrawal_entry.withdrawal_amount) }}
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-4">
                    <SecondaryButton type="button" @click="router.route('vouchers.index')">
                        Cancel
                    </SecondaryButton>
                    <PrimaryButton type="submit">
                        <CreditCard class="h-4 w-4 mr-1" /> Save Changes
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
