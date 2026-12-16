<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import Modal from "@/Components/Modal.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import Badge from "@/Components/Badge.vue";
import { Head, useForm, router, Link } from "@inertiajs/vue3";
import { ref, reactive, onBeforeUnmount } from "vue";
import { Bike, Plus, Trash2, Pencil, Languages } from "lucide-vue-next";
import ResidentSelect from "@/Components/ResidentSelect.vue";

const props = defineProps({
    vehicles: Object,
    filters: Object,
    residents: Array,
});

const typeColor = {
    two_wheeler: "blue",
    four_wheeler: "purple",
    bicycle: "green",
    other: "gray",
};

const filters = reactive({
    search: props.filters?.search || "",
    vehicle_type: props.filters?.vehicle_type || "",
});
let t = null;
const applyFilters = (debounce = false) => {
    clearTimeout(t);
    const fn = () =>
        router.get(
            "/residents/vehicles",
            { ...filters },
            { preserveState: true },
        );
    debounce ? (t = setTimeout(fn, 400)) : fn();
};

// Hindi search toggle: when ON, typed English is transliterated to Hindi
// (Devanagari) via Google Input Tools — same approach as the residents
// search in Pages/Residents/Index.vue. Resident names are stored in
// Devanagari, so converting the search text lets the user find residents
// by typing in English. When OFF, no conversion runs.
const hindiSearch = ref(false);
let convertTimer = null;

const convertToHindi = () => {
    if (!hindiSearch.value) return;

    clearTimeout(convertTimer);

    // 300ms so the conversion settles before the 400ms applyFilters timer
    // fires — the server then receives the Hindi text directly.
    convertTimer = setTimeout(async () => {
        if (!hindiSearch.value) return;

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

            // Skip if the user toggled back to English, or kept typing,
            // while the request was in flight (the next keystroke will
            // trigger a fresh conversion)
            if (!hindiSearch.value || filters.search !== textToConvert)
                return;

            // Join all parts back with comma + space
            filters.search = convertedParts.join(", ");
        } catch (error) {
            console.error("Transliteration failed:", error);
        }

        // Re-trigger the search with the converted text — filters.search
        // changed programmatically, so @input will not re-fire. This also
        // resets the pending applyFilters timer if the conversion
        // finished after it had already fired with the English text.
        applyFilters(true);
    }, 300);
};

const toggleHindiSearch = () => {
    hindiSearch.value = !hindiSearch.value;

    if (!hindiSearch.value) {
        // Cancel any pending conversion when switching back to English
        clearTimeout(convertTimer);
    } else {
        // Convert any text already typed in the search box
        convertToHindi();
    }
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

const createOpen = ref(false);
const createForm = useForm({
    resident_id: "",
    vehicle_type: "two_wheeler",
    vehicle_number: "",
    color: "",
    model: "",
});
const submitCreate = () =>
    createForm.post("/residents/vehicles", {
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });

const editOpen = ref(false);
const editForm = useForm({
    vehicle_type: "",
    vehicle_number: "",
    color: "",
    model: "",
});
const editingId = ref(null);
const openEdit = (v) => {
    editingId.value = v.id;
    editForm.vehicle_type = v.vehicle_type;
    editForm.vehicle_number = v.vehicle_number;
    editForm.color = v.color || "";
    editForm.model = v.model || "";
    editOpen.value = true;
};
const submitEdit = () =>
    editForm.put(`/residents/vehicles/${editingId.value}`, {
        onSuccess: () => (editOpen.value = false),
    });

const destroy = (v) => {
    if (confirm("Remove this vehicle record?"))
        router.delete(`/residents/vehicles/${v.id}`);
};
</script>

<template>
    <Head title="Student Vehicles" />
    <AuthenticatedLayout>
        <template #header>Residents / Student Vehicles</template>

        <div class="space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <h1
                        class="text-2xl font-bold text-clay-900 flex items-center gap-2"
                    >
                        <Bike class="h-6 w-6 text-brand-blue-600" /> Student Vehicles
                    </h1>
                    <p class="text-sm text-clay-600 mt-0.5">
                        Registered vehicles per resident
                    </p>
                </div>
                <PrimaryButton type="button" @click="createOpen = true"
                    ><Plus class="h-4 w-4" /> Add Vehicle</PrimaryButton
                >
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex flex-1 min-w-[220px] items-center gap-2">
                    <input
                        v-model="filters.search"
                        @input="onSearchInput"
                        placeholder="Search by number or resident..."
                        class="rounded-clay-sm border-clay-200 text-sm flex-1 min-w-0 clay-input"
                    />
                    <button
                        type="button"
                        class="shrink-0 px-3 py-2.5 text-md flex items-center gap-1.5"
                        :class="
                            hindiSearch
                                ? 'clay-btn-primary'
                                : 'clay-btn-secondary'
                        "
                        :aria-pressed="hindiSearch"
                        :title="
                            hindiSearch
                                ? 'Hindi search ON — typed text is converted to Hindi. Click to switch to English search.'
                                : 'English search — click to convert typed text to Hindi (हिंदी)'
                        "
                        @click="toggleHindiSearch"
                    >
                        <Languages class="h-4 w-4" />
                        {{ hindiSearch ? "हिंदी" : "EN" }}
                    </button>
                </div>
                <select
                    v-model="filters.vehicle_type"
                    @change="applyFilters()"
                    class="w-auto rounded-clay-sm border-clay-200 text-sm clay-input"
                >
                    <option value="">All Types</option>
                    <option value="two_wheeler">Two Wheeler</option>
                    <option value="four_wheeler">Four Wheeler</option>
                    <option value="bicycle">Bicycle</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div
                class="clay-card overflow-x-auto"
            >
                <table class="w-full min-w-[700px] text-sm">
                    <thead class="bg-clay-50 text-clay-700 text-xs uppercase">
                        <tr>
                            <th class="text-left px-4 py-3">Resident</th>
                            <th class="text-left px-4 py-3">Vehicle No.</th>
                            <th class="text-left px-4 py-3">Type</th>
                            <th class="text-left px-4 py-3">Model / Color</th>
                            <th class="text-right px-4 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="v in vehicles.data" :key="v.id">
                            <td class="px-4 py-3 font-medium text-clay-900">
                                {{ v.resident?.first_name }}
                                {{ v.resident?.last_name }}
                            </td>
                            <td class="px-4 py-3 text-clay-600">
                                {{ v.vehicle_number }}
                            </td>
                            <td class="px-4 py-3">
                                <Badge :color="typeColor[v.vehicle_type]">{{
                                    v.vehicle_type.replace("_", " ")
                                }}</Badge>
                            </td>
                            <td class="px-4 py-3 text-clay-600 text-xs">
                                {{ v.model || "—" }}
                                <span v-if="v.color">· {{ v.color }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
<button
                                class="h-8 w-8 inline-flex items-center justify-center rounded-clay-lg hover:bg-clay-100"
                                @click="openEdit(v)"
                            >
                                <Pencil class="h-3.5 w-3.5 text-clay-600" />
                            </button>
                            <button
                                class="h-8 w-8 inline-flex items-center justify-center rounded-clay-lg hover:bg-red-50"
                                @click="destroy(v)"
                            >
                                <Trash2 class="h-3.5 w-3.5 text-red-500" />
                            </button>
                            </td>
                        </tr>
                        <tr v-if="!vehicles.data.length">
                            <td
                                colspan="5"
                                class="px-4 py-10 text-center text-clay-600"
                            >
                                No vehicles registered yet
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div
                    v-if="vehicles.links?.length > 3"
                    class="flex items-center justify-center gap-1 py-3 border-t border-clay-200"
                >
                    <template v-for="link in vehicles.links" :key="link.label">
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

        <Modal :show="createOpen" @close="createOpen = false" title="Add Vehicle">
            <form @submit.prevent="submitCreate" class="p-2 space-y-3">
                <div>
                    <ResidentSelect
                        v-model="createForm.resident_id"
                        :residents="residents"
                        :required="true"
                        label="Resident *"
                        placeholder="Select resident"
                    />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Type *" />
                        <select
                            v-model="createForm.vehicle_type"
                            class="w-full rounded-clay-sm border-clay-200 text-sm clay-input"
                        >
                            <option value="two_wheeler">Two Wheeler</option>
                            <option value="four_wheeler">Four Wheeler</option>
                            <option value="bicycle">Bicycle</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <InputLabel value="Vehicle Number *" /><TextInput
                            v-model="createForm.vehicle_number"
                            required
                        />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Model" /><TextInput
                            v-model="createForm.model"
                        />
                    </div>
                    <div>
                        <InputLabel value="Color" /><TextInput
                            v-model="createForm.color"
                        />
                    </div>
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
                        >Add Vehicle</PrimaryButton
                    >
                </div>
            </form>
        </Modal>

        <Modal :show="editOpen" @close="editOpen = false" title="Edit Vehicle">
            <form @submit.prevent="submitEdit" class="p-2 space-y-3">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Type" />
                        <select
                            v-model="editForm.vehicle_type"
                            class="w-full rounded-clay-sm border-clay-200 text-sm clay-input"
                        >
                            <option value="two_wheeler">Two Wheeler</option>
                            <option value="four_wheeler">Four Wheeler</option>
                            <option value="bicycle">Bicycle</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <InputLabel value="Vehicle Number" /><TextInput
                            v-model="editForm.vehicle_number"
                        />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Model" /><TextInput
                            v-model="editForm.model"
                        />
                    </div>
                    <div>
                        <InputLabel value="Color" /><TextInput
                            v-model="editForm.color"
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