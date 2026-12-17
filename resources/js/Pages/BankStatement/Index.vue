<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import Modal from "@/Components/Modal.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import Badge from "@/Components/Badge.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { ref } from "vue";
import { Upload, FileText, Clock, Plus, Trash2 } from "lucide-vue-next";

defineProps({
    statements: Object,
});

const uploadOpen = ref(false);
const fileInput = ref(null);
const uploading = ref(false);
const deletingStatementId = ref(null);

const uploadStatement = async () => {
    const file = fileInput.value?.files?.[0];
    if (!file) return;

    uploading.value = true;

    const formData = new FormData();
    formData.append("statement_file", file);

    try {
        await router.post(route("bank-statements.store"), formData, {
            preserveScroll: true,
            onSuccess: () => {
                uploadOpen.value = false;
                fileInput.value = null;
                uploading.value = false;
            },
            onError: () => {
                uploading.value = false;
            },
            onFinish: () => {
                uploading.value = false;
            },
        });
    } catch (e) {
        uploading.value = false;
    }
};

const deleteStatement = (statement) => {
    if (
        !window.confirm(
            `Delete "${statement.filename}" and all linked withdrawals and vouchers? This action cannot be reversed.`
        )
    ) {
        return;
    }

    deletingStatementId.value = statement.id;
    router.delete(
        route("bank-statements.destroy", { bankStatement: statement.id }),
        {
            preserveScroll: true,
            onFinish: () => {
                deletingStatementId.value = null;
            },
        }
    );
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

</script>

<template>
    <Head title="Bank Statements" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-clay-900">
                        Bank Statements
                    </h1>
                    <p class="text-sm text-clay-600">
                        Upload account statements and track withdrawal entries
                    </p>
                </div>
            </div>
        </template>
        
        <div class="space-y-6">
            <PrimaryButton type="button" @click="uploadOpen = true">
                <Plus class="h-4 w-4" /> Upload Statement
            </PrimaryButton>
            <!-- Upload Form -->
            <Modal :show="uploadOpen" maxWidth="2xl" @close="uploadOpen = false" title="Upload Bank Statement">
                <form @submit.prevent="uploadStatement" class="flex flex-col gap-4" enctype="multipart/form-data">
                    <div class="flex flex-col gap-2">
                        <label class="text-sm font-semibold text-clay-700">
                            Statement File (.xls, .xlsx, .csv)
                        </label>
                        <input
                            type="file"
                            ref="fileInput"
                            accept=".xls,.xlsx,.csv"
                            class="w-full rounded-xl border-2 border-dashed border-clay-300 bg-clay-50 p-6 text-clay-600 hover:border-brand-blue-500 hover:bg-clay-100 transition"
                            required
                        />
                    </div>
                    <div class="flex justify-end pt-2">
                        <button
                            type="button"
                            @click="uploadOpen = false"
                            class="clay-btn-secondary px-4 py-2 text-sm mr-2"
                        >
                            Cancel
                        </button>
                        <PrimaryButton type="submit">
                            <Upload class="h-4 w-4 mr-1" /> Upload & Parse
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>

            <!-- Statements List -->
            <div class="clay-card overflow-hidden">
                <div v-if="statements.data.length" class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-sm">
                        <thead class="bg-clay-50 text-clay-700 text-xs uppercase">
                            <tr>
                                <th class="text-left px-4 py-3">File</th>
                                <th class="text-left px-4 py-3">Account</th>
                                <th class="text-left px-4 py-3">Period</th>
                                <th class="text-right px-4 py-3">Opening Balance</th>
                                <th class="text-right px-4 py-3">Closing Balance</th>
                                <th class="text-right px-4 py-3">Withdrawals</th>
                                <th class="text-right px-4 py-3">Deposits</th>
                                <th class="text-left px-4 py-3">Uploaded</th>
                                <th class="text-left px-4 py-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr
                                v-for="stmt in statements.data"
                                :key="stmt.id"
                                class="hover:bg-clay-50 transition"
                            >
                                <td class="px-4 py-3">
                                    <p class="font-medium text-clay-900 truncate max-w-xs">
                                        {{ stmt.filename }}
                                    </p>
                                    <p class="text-xs text-clay-500 mt-0.5">
                                        {{ stmt.stored_path }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-clay-900">
                                        {{ stmt.account_number || "—" }}
                                    </p>
                                    <p class="text-xs text-clay-500">
                                        {{ stmt.account_holder_name || "—" }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-clay-900">
                                        {{ formatDate(stmt.statement_from) }}
                                    </p>
                                    <p class="text-xs text-clay-500">
                                        to {{ formatDate(stmt.statement_to) }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    {{ formatCurrency(stmt.opening_balance) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    {{ formatCurrency(stmt.closing_balance) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="text-red-600 font-medium">
                                        {{ formatCurrency(stmt.total_debits) }}
                                    </span>
                                    <br />
                                    <span class="text-xs text-clay-500">
                                        {{ stmt.dr_count }} entries
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="text-emerald-600 font-medium">
                                        {{ formatCurrency(stmt.total_credits) }}
                                    </span>
                                    <br />
                                    <span class="text-xs text-clay-500">
                                        {{ stmt.cr_count }} entries
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-clay-900 text-sm">
                                        {{ formatDate(stmt.created_at) }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <Link
                                            :href="route('bank-statements.show', { bankStatement: stmt.id })"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-brand-blue-50 px-3 py-1.5 text-xs font-medium text-brand-blue-700 hover:bg-brand-blue-100"
                                        >
                                            <FileText class="h-3.5 w-3.5" />
                                            View Withdrawals
                                        </Link>
                                        <button
                                            type="button"
                                            :disabled="deletingStatementId === stmt.id"
                                            @click="deleteStatement(stmt)"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                            {{ deletingStatementId === stmt.id ? "Deleting..." : "Delete" }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="px-6 py-16 text-center">
                    <FileText class="mx-auto h-12 w-12 text-clay-300" />
                    <h3 class="mt-3 text-base font-bold text-clay-700">
                        No bank statements uploaded
                    </h3>
                    <p class="mt-1 text-sm text-clay-500">
                        Upload an HDFC bank statement (.xls) to begin tracking withdrawals.
                    </p>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="statements.links?.length > 3" class="flex flex-wrap items-center justify-center gap-1">
                <template v-for="link in statements.links" :key="link.label">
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
    </AuthenticatedLayout>
</template>
