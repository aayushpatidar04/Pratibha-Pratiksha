<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, router } from "@inertiajs/vue3";
import { FileText } from "lucide-vue-next";

const props = defineProps({ type: String, rows: Array });

const types = [
    { id: "occupancy", label: "Occupancy" },
    { id: "admissions", label: "Recent Admissions" },
    { id: "payments", label: "Payments" },
    { id: "outstanding", label: "Outstanding Fees" },
    { id: "checkins", label: "Active Check-Ins" },
];

const switchType = (t) => router.get("/reports", { type: t });

const columns = () => {
    switch (props.type) {
        case "admissions":
            return [
                "resident_code",
                "first_name",
                "last_name",
                "course",
                "status",
                "created_at",
            ];
        case "payments":
            return [
                "id",
                "amount",
                "payment_mode",
                "payment_date",
                "receipt_number",
            ];
        case "outstanding":
            return [
                "invoice_number",
                "amount",
                "paid_amount",
                "due_date",
                "status",
            ];
        case "checkins":
            return ["id", "check_in_date", "rent_amount", "status"];
        default:
            return ["id", "first_name", "last_name", "status"];
    }
};

const cell = (row, col) => {
    if (col === "resident_code" || col === "first_name" || col === "last_name")
        return row[col] ?? row.resident?.[col] ?? "—";
    return row[col] ?? "—";
};
</script>

<template>
    <Head title="Reports" />
    <AuthenticatedLayout>
        <template #header>Reports</template>

        <div class="space-y-5">
            <div>
                <h1 class="text-2xl font-bold text-clay-900 flex items-center gap-2">
                    <FileText class="h-6 w-6 text-brand-blue-600" /> Reports
                </h1>
                <p class="text-sm text-clay-700 mt-0.5">
                    Generate quick operational reports
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button
                    v-for="t in types"
                    :key="t.id"
                    @click="switchType(t.id)"
                    class="px-3 py-1.5 text-sm rounded-clay-lg border"
                    :class="
                        type === t.id
                            ? 'bg-brand-blue-600 text-white border-brand-blue-600 clay-btn-primary'
                            : 'border-clay-300 text-clay-600 clay-btn-secondary'
                    "
                >
                    {{ t.label }}
                </button>
            </div>

            <div class="clay-card overflow-x-auto">
                <table class="w-full min-w-[700px] text-sm">
                    <thead class="bg-clay-100 text-clay-700 text-xs uppercase">
                        <tr>
                            <th
                                v-for="c in columns()"
                                :key="c"
                                class="text-left px-4 py-3 capitalize"
                            >
                                {{ c.replace("_", " ") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-clay-200">
                        <tr v-for="(row, i) in rows" :key="i">
                            <td
                                v-for="c in columns()"
                                :key="c"
                                class="px-4 py-2.5 text-clay-700"
                            >
                                {{ cell(row, c) }}
                            </td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td
                                :colspan="columns().length"
                                class="px-4 py-10 text-center text-clay-600"
                            >
                                No data for this report
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
