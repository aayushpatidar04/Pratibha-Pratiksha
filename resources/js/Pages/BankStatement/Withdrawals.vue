<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import Badge from "@/Components/Badge.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import { FileText, Plus, ScrollText, CreditCard, RefreshCw } from "lucide-vue-next";

const props = defineProps({
    statement: Object,
    withdrawals: {
        type: Array,
        default: () => [],
    },
});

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

const totalWithdrawals = computed(() =>
    (props.withdrawals || []).reduce((sum, w) => sum + Number(w?.withdrawal_amount || 0), 0)
);

const voucherStatusColor = {
    draft: "amber",
    posted: "emerald",
};

const createVoucher = (withdrawal) => {
    router.post(route("vouchers.from-withdrawal", { withdrawalEntry: withdrawal.id }), {}, {
        onSuccess: () => {
            router.reload();
        },
    });
};

</script>

<template>
    <Head title="Withdrawal Entries" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <Link
                        :href="route('bank-statements.index')"
                        class="clay-btn-ghost p-2 rounded-lg inline-flex items-center gap-1"
                    >
                        <ScrollText class="h-5 w-5" /> Back to Statements
                    </Link>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-clay-900 mt-1">
                        Withdrawal Entries
                    </h1>
                    <p class="text-sm text-clay-600">
                        {{ props.statement.filename }} · {{ formatDate(props.statement.statement_from) }} to {{ formatDate(props.statement.statement_to) }}
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <p class="text-sm font-bold text-clay-900 hidden sm:block">
                        Total Withdrawals: {{ formatCurrency(totalWithdrawals) }}
                    </p>
                    <div class="bg-clay-100 px-3 py-1.5 rounded-lg text-xs font-bold text-clay-700 hidden sm:flex items-center gap-1">
                        {{ formatCurrency(totalWithdrawals) }}
                    </div>
                </div>
            </div>
            <!-- Withdrawals Table -->
            <div class="clay-card overflow-hidden">
                <div v-if="withdrawals.length" class="overflow-x-auto">
                    <table class="w-full min-w-[800px] text-sm">
                        <thead class="bg-clay-50 text-clay-700 text-xs uppercase sticky top-0 z-10">
                            <tr>
                                <th class="text-left px-4 py-3">Date</th>
                                <th class="text-left px-4 py-3">Narration</th>
                                <th class="text-left px-4 py-3">Ref. No.</th>
                                <th class="text-left px-4 py-3">Value Date</th>
                                <th class="text-right px-4 py-3">Withdrawal Amt.</th>
                                <th class="text-right px-4 py-3">Closing Balance</th>
                                <th class="text-left px-4 py-3">Voucher</th>
                                <th class="text-left px-4 py-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr
                                v-for="w in props.withdrawals"
                                :key="w.id"
                                class="hover:bg-clay-50 transition"
                            >
                                <td class="px-4 py-3">
                                    <span class="text-clay-900 font-medium">
                                        {{ formatDate(w.transaction_date) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-clay-900 truncate max-w-xs" title="{{ w.narration }}">
                                        {{ w.narration }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-clay-600 text-sm">
                                        {{ w.ref_no || "—" }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-clay-500 text-sm">
                                        {{ formatDate(w.value_date) || "—" }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="text-red-600 font-medium">
                                        {{ formatCurrency(w.withdrawal_amount) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="text-clay-600 text-sm">
                                        {{ formatCurrency(w.closing_balance) || "—" }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        v-if="w.voucher_id"
                                        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold"
                                        :class="
                                            w.voucher.status === 'draft'
                                                ? 'bg-amber-50 text-amber-700 border border-amber-200'
                                                : 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                        "
                                    >
                                        {{ w.voucher.voucher_number }}
                                        <span class="text-[8px] uppercase">
                                            {{ w.voucher.status }}
                                        </span>
                                    </span>
                                    <span v-else class="text-xs text-clay-400">—</span>
                                </td>
                                <td class="px-4 py-3">
                                    <button
                                        v-if="!w.voucher_id"
                                        type="button"
                                        @click="createVoucher(w)"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-brand-blue-50 px-3 py-1.5 text-xs font-medium text-brand-blue-700 hover:bg-brand-blue-100"
                                    >
                                        <CreditCard class="h-3.5 w-3.5" />
                                        Create Voucher
                                    </button>
                                    <Link
                                        v-else
                                        :href="route('vouchers.update', { voucher: w.voucher.id })"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-clay-100 px-3 py-1.5 text-xs font-medium text-clay-700 hover:bg-clay-200"
                                    >
                                        <FileText class="h-3.5 w-3.5" />
                                        Edit Voucher
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-clay-50">
                            <tr>
                                <th colspan="4" class="px-4 py-3 text-right font-bold text-clay-900">
                                    Total Withdrawals:
                                </th>
                                <th class="px-4 py-3 text-right font-bold text-red-700">
                                    {{ formatCurrency(totalWithdrawals) }}
                                </th>
                                <th colspan="3" class="px-4 py-3"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div v-else class="px-6 py-16 text-center">
                    <CreditCard class="mx-auto h-12 w-12 text-clay-300" />
                    <h3 class="mt-3 text-base font-bold text-clay-700">No withdrawal entries</h3>
                    <p class="mt-1 text-sm text-clay-500">
                        This statement has no debit transactions.
                    </p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
