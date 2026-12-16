<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import Modal from "@/Components/Modal.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import InputError from "@/Components/InputError.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import Badge from "@/Components/Badge.vue";
import { Head, useForm, router, Link } from "@inertiajs/vue3";
import { ref } from "vue";
import { CreditCard, Plus, FileText, Trash2 } from "lucide-vue-next";

defineProps({
    vouchers: Object,
});

const createOpen = ref(false);

const createForm = useForm({
    withdrawal_entry_id: "",
    voucher_number: "",
    voucher_type: "Payment",
    account: "",
    through: "",
    on_account_of: "",
    date: "",
    amount: "",
    amount_in_words: "",
    description: "",
    receiver_signature: "",
    authorised_signatory: "",
    status: "draft",
});

const submitCreate = () => {
    createForm.post("/vouchers", {
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
            router.reload();
        },
    });
};

const destroy = (id) => {
    if (!confirm("Delete this voucher? This action cannot be reversed.")) return;
    router.delete(route("vouchers.destroy", { voucher: id }), {
        onSuccess: () => router.reload(),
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

const statusColor = {
    draft: "amber",
    posted: "emerald",
};

const typeLabel = {
    Payment: "Payment Voucher",
    Receipt: "Receipt Voucher",
    Contra: "Contra Voucher",
    Journal: "Journal Voucher",
};

</script>

<template>
    <Head title="Vouchers" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-clay-900">
                        Vouchers
                    </h1>
                    <p class="text-sm text-clay-600">
                        Create and manage payment vouchers from withdrawal entries
                    </p>
                </div>
            </div>
        </template>
        
        <div class="space-y-6">
            <PrimaryButton type="button" @click="createOpen = true">
                <Plus class="h-4 w-4" /> Create Voucher
            </PrimaryButton>
            <!-- Vouchers List -->
            <div class="clay-card overflow-hidden">
                <div v-if="vouchers.data.length" class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-sm">
                        <thead class="bg-clay-50 text-clay-700 text-xs uppercase">
                            <tr>
                                <th class="text-left px-4 py-3">Voucher No.</th>
                                <th class="text-left px-4 py-3">Type</th>
                                <th class="text-left px-4 py-3">Date</th>
                                <th class="text-left px-4 py-3">Account</th>
                                <th class="text-left px-4 py-3">On Account Of</th>
                                <th class="text-right px-4 py-3">Amount</th>
                                <th class="text-left px-4 py-3">Status</th>
                                <th class="text-left px-4 py-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr
                                v-for="v in vouchers.data"
                                :key="v.id"
                                class="hover:bg-clay-50 transition"
                            >
                                <td class="px-4 py-3">
                                    <span class="font-medium text-clay-900 truncate max-w-xs">
                                        {{ v.voucher_number }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-clay-600 text-sm">
                                        {{ typeLabel[v.voucher_type] || v.voucher_type }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-clay-900 text-sm">
                                        {{ formatDate(v.date) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-clay-900 truncate max-w-xs" title="{{ v.account }}">
                                        {{ v.account || "—" }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-clay-900 truncate max-w-sm" title="{{ v.on_account_of }}">
                                        {{ v.on_account_of || "—" }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="font-medium text-clay-900">
                                        {{ formatCurrency(v.amount) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                        :class="
                                            v.status === 'draft'
                                                ? 'bg-amber-50 text-amber-700 border border-amber-200'
                                                : 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                        "
                                    >
                                        {{ v.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <Link
                                        :href="route('vouchers.edit', { voucher: v.id })"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-brand-blue-50 px-3 py-1.5 text-xs font-medium text-brand-blue-700 hover:bg-brand-blue-100"
                                    >
                                        <FileText class="h-3.5 w-3.5" />
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        @click="destroy(v.id)"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="px-6 py-16 text-center">
                    <CreditCard class="mx-auto h-12 w-12 text-clay-300" />
                    <h3 class="mt-3 text-base font-bold text-clay-700">No vouchers</h3>
                    <p class="mt-1 text-sm text-clay-500">
                        Create your first voucher from a withdrawal entry.
                    </p>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="vouchers.links?.length > 3" class="flex flex-wrap items-center justify-center gap-1">
                <template v-for="link in vouchers.links" :key="link.label">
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

        <!-- Create Modal -->
        <Modal :show="createOpen" maxWidth="2xl" @close="createOpen = false" title="Create Payment Voucher">
            <form @submit.prevent="submitCreate" class="flex flex-col gap-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Withdrawal Entry -->
                    <div>
                        <InputLabel value="Withdrawal Entry ID *" />
                        <TextInput
                            v-model="createForm.withdrawal_entry_id"
                            type="number"
                            required
                            placeholder="Link to a withdrawal entry"
                            class="mt-1 w-full"
                        />
                        <InputError class="mt-1" :message="createForm.errors.withdrawal_entry_id" />
                    </div>

                    <!-- Voucher Number -->
                    <div>
                        <InputLabel value="Voucher Number *" />
                        <TextInput
                            v-model="createForm.voucher_number"
                            type="text"
                            required
                            placeholder="e.g. 107"
                            class="mt-1 w-full"
                        />
                        <InputError class="mt-1" :message="createForm.errors.voucher_number" />
                    </div>

                    <!-- Voucher Type -->
                    <div>
                        <InputLabel value="Voucher Type *" />
                        <select
                            v-model="createForm.voucher_type"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                        >
                            <option value="Payment">Payment Voucher</option>
                            <option value="Receipt">Receipt Voucher</option>
                            <option value="Contra">Contra Voucher</option>
                            <option value="Journal">Journal Voucher</option>
                        </select>
                        <InputError class="mt-1" :message="createForm.errors.voucher_type" />
                    </div>

                    <!-- Date -->
                    <div>
                        <InputLabel value="Dated *" />
                        <input
                            v-model="createForm.date"
                            type="date"
                            required
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                        />
                        <InputError class="mt-1" :message="createForm.errors.date" />
                    </div>

                    <!-- Account (Particulars) -->
                    <div class="sm:col-span-2">
                        <InputLabel value="Account / Particulars *" />
                        <TextInput
                            v-model="createForm.account"
                            type="text"
                            required
                            placeholder="e.g. Housekeeping Exp."
                            class="mt-1 w-full"
                        />
                        <InputError class="mt-1" :message="createForm.errors.account" />
                    </div>

                    <!-- Through (Bank) -->
                    <div>
                        <InputLabel value="Through (Bank)" />
                        <TextInput
                            v-model="createForm.through"
                            type="text"
                            placeholder="e.g. ICICI BANK"
                            class="mt-1 w-full"
                        />
                        <InputError class="mt-1" :message="createForm.errors.through" />
                    </div>

                    <!-- On Account Of -->
                    <div class="sm:col-span-2">
                        <InputLabel value="On Account Of" />
                        <textarea
                            v-model="createForm.on_account_of"
                            rows="2"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                            placeholder="e.g. jhadu ke liye bhugtan kiya ref.no .*** 9735"
                        ></textarea>
                        <InputError class="mt-1" :message="createForm.errors.on_account_of" />
                    </div>

                    <!-- Amount -->
                    <div>
                        <InputLabel value="Amount *" />
                        <div class="flex items-center gap-2">
                            <span class="text-clay-500">₹</span>
                            <input
                                v-model.number="createForm.amount"
                                type="number"
                                step="0.01"
                                min="0"
                                required
                                class="flex-1 mt-1 rounded-xl border-clay-300 bg-white text-sm clay-input pl-8"
                            />
                        </div>
                        <InputError class="mt-1" :message="createForm.errors.amount" />
                    </div>

                    <!-- Amount in Words -->
                    <div class="sm:col-span-2">
                        <InputLabel value="Amount (in words)" />
                        <TextInput
                            v-model="createForm.amount_in_words"
                            type="text"
                            placeholder="e.g. INR Four Thousand Five Hundred Only"
                            class="mt-1 w-full"
                        />
                        <InputError class="mt-1" :message="createForm.errors.amount_in_words" />
                    </div>

                    <!-- Description -->
                    <div class="sm:col-span-2">
                        <InputLabel value="Description" />
                        <TextInput
                            v-model="createForm.description"
                            type="text"
                            placeholder="Voucher description (editable)"
                            class="mt-1 w-full"
                        />
                        <InputError class="mt-1" :message="createForm.errors.description" />
                    </div>

                    <!-- Receiver's Signature -->
                    <div>
                        <InputLabel value="Receiver's Signature" />
                        <TextInput
                            v-model="createForm.receiver_signature"
                            type="text"
                            placeholder="Receiver name"
                            class="mt-1 w-full"
                        />
                        <InputError class="mt-1" :message="createForm.errors.receiver_signature" />
                    </div>

                    <!-- Authorised Signatory -->
                    <div>
                        <InputLabel value="Authorised Signatory" />
                        <TextInput
                            v-model="createForm.authorised_signatory"
                            type="text"
                            placeholder="Authorised signatory name"
                            class="mt-1 w-full"
                        />
                        <InputError class="mt-1" :message="createForm.errors.authorised_signatory" />
                    </div>

                    <!-- Status -->
                    <div>
                        <InputLabel value="Status *" />
                        <select
                            v-model="createForm.status"
                            class="mt-1 w-full rounded-xl border-clay-300 bg-white text-sm clay-input"
                        >
                            <option value="draft">Draft</option>
                            <option value="posted">Posted</option>
                        </select>
                        <InputError class="mt-1" :message="createForm.errors.status" />
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="button"
                        @click="createOpen = false"
                        class="clay-btn-secondary px-4 py-2 text-sm mr-2"
                    >
                        Cancel
                    </button>
                    <PrimaryButton type="submit">
                        <CreditCard class="h-4 w-4 mr-1" /> Create Voucher
                    </PrimaryButton>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
