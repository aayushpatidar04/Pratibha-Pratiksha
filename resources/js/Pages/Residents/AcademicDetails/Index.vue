<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import Modal from "@/Components/Modal.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import { Head, useForm, router, Link } from "@inertiajs/vue3";
import { ref, reactive, onBeforeUnmount } from "vue";
import { GraduationCap, Search, Pencil } from "lucide-vue-next";

const props = defineProps({
    residents: Object,
    filters: Object,
    filterOptions: Object,
});

const filters = reactive({
    search: props.filters?.search || "",
    course: props.filters?.course || "",
    batch: props.filters?.batch || "",
});
let t = null;
const applyFilters = (debounce = false) => {
    clearTimeout(t);
    const fn = () =>
        router.get(
            "/residents/academic-details",
            { ...filters },
            { preserveState: true },
        );
    debounce ? (t = setTimeout(fn, 400)) : fn();
};

// Always transliterate typed English to Hindi (Devanagari) via Google Input
// Tools — same convertToHindi approach used in Pages/Residents/Past.vue and
// Pages/Residents/Index.vue. Resident names are stored in Devanagari, so
// converting the search text makes English typing match them.
let convertTimer = null;

const convertToHindi = () => {
    clearTimeout(convertTimer);

    // 300ms so the conversion settles before the 400ms applyFilters timer
    // fires — the server then receives Hindi text directly.
    convertTimer = setTimeout(async () => {
        const textToConvert = filters.search;

        if (!textToConvert || !textToConvert.trim()) return;

        try {
            // Split search by comma
            const parts = textToConvert.split(",");

            const convertedParts = await Promise.all(
                parts.map(async (part) => {
                    const trimmedPart = part.trim();

                    // Numeric, or already Hindi (no Latin letters):
                    // don't convert
                    if (
                        /^\d+$/.test(trimmedPart) ||
                        !/[a-zA-Z]/.test(trimmedPart)
                    ) {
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

            // Skip if the user kept typing while the request was in
            // flight (their next keystroke triggers a fresh conversion)
            if (filters.search !== textToConvert) return;

            // Join all parts back with comma + space
            filters.search = convertedParts.join(", ");
        } catch (error) {
            console.error("Transliteration failed:", error);
        }

        // filters.search changed programmatically, so @input will not
        // re-fire — re-trigger the (debounced) search with the converted
        // text. This also resets the pending applyFilters timer if the
        // conversion finished after it had already fired.
        applyFilters(true);
    }, 300);
};

// Single @input handler (duplicate @input attributes are not allowed):
// schedule the search and the Hindi conversion together.
const onSearchInput = () => {
    applyFilters(true);
    convertToHindi();
};

onBeforeUnmount(() => {
    clearTimeout(convertTimer);
    clearTimeout(t);
});

const editOpen = ref(false);
const editForm = useForm({
    course: "",
    institute: "",
    batch: "",
    year: "",
    roll_number: "",
});
const editingId = ref(null);

const openEdit = (r) => {
    editingId.value = r.id;
    editForm.course = r.course || "";
    editForm.institute = r.institute || "";
    editForm.batch = r.batch || "";
    editForm.year = r.year || "";
    editForm.roll_number = r.roll_number || "";
    editOpen.value = true;
};

const submitEdit = () =>
    editForm.put(`/residents/academic-details/${editingId.value}`, {
        onSuccess: () => (editOpen.value = false),
    });
</script>

<template>
    <Head title="Academic Details" />
    <AuthenticatedLayout>
        <template #header>Residents / Academic Details</template>

        <div class="space-y-5">
            <div>
                <h1
                    class="text-2xl font-bold text-clay-900 flex items-center gap-2"
                >
                    <GraduationCap class="h-6 w-6 text-brand-blue-600" /> Academic
                    Details
                </h1>
                <p class="text-sm text-clay-600 mt-0.5">
                    Course, institute, batch, year and roll number — kept
                    separate from the main resident profile
                </p>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1 min-w-[220px]">
                    <Search
                        class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-clay-600"
                    />
                    <input
                        v-model="filters.search"
                        @input="onSearchInput"
                        placeholder="Search by name..."
                        class="w-full pl-9 rounded-clay-sm border-clay-200 text-sm clay-input"
                    />
                </div>
                <select
                    v-model="filters.course"
                    @change="applyFilters()"
                    class="w-auto rounded-clay-sm border-clay-200 text-sm clay-input"
                >
                    <option value="">All Courses</option>
                    <option
                        v-for="c in filterOptions.courses"
                        :key="c"
                        :value="c"
                    >
                        {{ c }}
                    </option>
                </select>
                <select
                    v-model="filters.batch"
                    @change="applyFilters()"
                    class="w-auto rounded-clay-sm border-clay-200 text-sm clay-input pr-8"
                >
                    <option value="">All Batches</option>
                    <option
                        v-for="b in filterOptions.batches"
                        :key="b"
                        :value="b"
                    >
                        {{ b }}
                    </option>
                </select>
            </div>

            <div
                class="clay-card overflow-x-auto"
            >
                <table class="w-full min-w-[700px] text-sm">
                    <thead class="bg-clay-50 text-clay-700 text-xs uppercase">
                        <tr>
                            <th class="text-left px-4 py-3">Resident</th>
                            <th class="text-left px-4 py-3">Course</th>
                            <th class="text-left px-4 py-3">Institute</th>
                            <th class="text-left px-4 py-3">Batch</th>
                            <!-- <th class="text-left px-4 py-3">Year</th>
                            <th class="text-left px-4 py-3">Roll No</th> -->
                            <th class="text-right px-4 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="r in residents.data" :key="r.id">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <img
                                        v-if="r.photo_url"
                                        :src="`/storage/${r.photo_url}`"
                                        class="h-16 w-16 rounded-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="h-16 w-16 rounded-full bg-gray-100 flex items-center justify-center text-xs text-gray-600"
                                    >
                                        {{ r.first_name?.charAt(0) }}
                                    </div>
                                    <div>
                                        <p class="font-medium text-clay-900">
                                            {{ r.first_name }} {{ r.last_name }}
                                        </p>
                                        <p class="text-xs text-clay-600">
                                            {{ r.resident_code }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-clay-600">
                                {{ r.course || "—" }}
                            </td>
                            <td class="px-4 py-3 text-clay-600">
                                {{ r.institute || "—" }}
                            </td>
                            <td class="px-4 py-3 text-clay-600">
                                {{ r.batch || "—" }}
                            </td>
                            <!-- <td class="px-4 py-3 text-clay-600">
                                {{ r.year || "—" }}
                            </td>
                            <td class="px-4 py-3 text-clay-600">
                                {{ r.roll_number || "—" }}
                            </td> -->
                            <td class="px-4 py-3 text-right">
                                <button
                                    class="h-8 w-8 inline-flex items-center justify-center rounded-clay-lg hover:bg-clay-100"
                                    @click="openEdit(r)"
                                >
                                    <Pencil class="h-3.5 w-3.5 text-clay-600" />
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!residents.data.length">
                            <td
                                colspan="7"
                                class="px-4 py-10 text-center text-clay-600"
                            >
                                No residents found
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div
                    v-if="residents.links?.length > 3"
                    class="flex items-center justify-center gap-1 py-3 border-t border-clay-200"
                >
                    <template v-for="link in residents.links" :key="link.label">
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

        <Modal :show="editOpen" @close="editOpen = false" title="Edit Academic Details">
            <form @submit.prevent="submitEdit" class="p-2 space-y-3">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Course" /><TextInput
                            v-model="editForm.course"
                        />
                    </div>
                    <div>
                        <InputLabel value="Institute" /><TextInput
                            v-model="editForm.institute"
                        />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <InputLabel value="Batch" /><TextInput
                            v-model="editForm.batch"
                        />
                    </div>
                    <div>
                        <InputLabel value="Year" /><TextInput
                            type="number"
                            v-model="editForm.year"
                        />
                    </div>
                    <div>
                        <InputLabel value="Roll Number" /><TextInput
                            v-model="editForm.roll_number"
                        />
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="px-4 py-2 text-sm rounded-clay-sm border border-clay-200 clay-btn-danger"
                        @click="editOpen = false"
                    >
                        Cancel
                    </button>
                    <PrimaryButton :disabled="editForm.processing" type="submit"
                        >Save Changes</PrimaryButton
                    >
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
