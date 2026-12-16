<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import Modal from "@/Components/Modal.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import InputError from "@/Components/InputError.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import Badge from "@/Components/Badge.vue";
import { Head, useForm, router, Link, usePage } from "@inertiajs/vue3";
import {
    ref,
    reactive,
    computed,
    watch,
    onMounted,
    onBeforeUnmount,
} from "vue";
import AccordionItem from "@/Components/AccordionItem.vue";

import {
    Users,
    User,
    Plus,
    Search,
    Footprints,
    UploadCloud,
    Upload,
    Settings,
    History,
    DoorOpen,
    Download,
    PlaneTakeoff,
    MoreVertical,
    Eye,
    Pencil,
    GraduationCap,
    Bike,
    ArrowRightLeft,
    LogOut as LogOutIcon,
    Trash2,
    Filter,
    ReceiptText,
    Phone,
    ScanLine,
    Building2,
    AlertTriangle,
    Calendar,
    Clock3,
    Printer,
    ContactRound,
    Copy,
    CheckCheck,
    Mail,
    MessageCircle,
    ChevronDown,
    RefreshCw,
    Languages,
} from "lucide-vue-next";

const props = defineProps({
    view: String,
    tab: String,
    sub: String,
    filters: Object,
    studentWise: Object,
    hostelWise: Object,
    tabCounts: Object,
    academicFilterOptions: Object,
    buildings: Array,
    floors: Array,
    rooms: Array,
});

const page = usePage();

const bulkResultOpen = ref(false);

const bulkSummary = computed(() => page.props.flash?.bulk_upload_summary ?? {});

const bulkFailures = computed(
    () => page.props.flash?.bulk_upload_failures ?? [],
);

const printResidentProfile = (resident) => {
    openActionsFor.value = null;

    window.open(
        route("residents.profile.print", {
            resident: resident.id,
        }),
        "_blank",
    );
};

watch(
    () => page.props.flash?.bulk_upload_summary,
    (summary) => {
        if (summary) {
            bulkResultOpen.value = true;
        }
    },
    { immediate: true },
);
// ------------------------------------------------------------------
// Tabs / view / filters — every change round-trips to the server since
// the dataset (and even which prop is populated) differs per view.
// ------------------------------------------------------------------
const filters = reactive({
    search: props.filters?.search || "",
    gender: props.filters?.gender || "",
    course: props.filters?.course || "",
    institute: props.filters?.institute || "",
    bookings_filter: props.filters?.bookings_filter || "",
    country: props.filters?.country || "",
    state: props.filters?.state || "",
    city: props.filters?.city || "",
    living_up_to: props.filters?.living_up_to || "",
});
const showFilters = ref(false);

const go = (extra = {}) => {
    router.get(
        "/residents",
        {
            tab: props.tab,
            sub: props.sub,
            view: props.view,
            ...filters,
            ...extra,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const switchTab = (tab) => go({ tab, sub: "active" });
const switchSub = (sub) => go({ sub });
const switchView = (view) => go({ view });
const applyFilters = () => go();
const clearFilters = () => {
    Object.keys(filters).forEach((k) => (filters[k] = ""));
    go({
        search: undefined,
        gender: undefined,
        course: undefined,
        institute: undefined,
        bookings_filter: undefined,
        country: undefined,
        state: undefined,
        city: undefined,
        living_up_to: undefined,
    });
};
const toggleBookingFilter = (key) =>
    go({ bookings_filter: filters.bookings_filter === key ? "" : key });

let searchTimeout = null;
watch(
    () => filters.search,
    () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            if (filters.search.length >= 3 || filters.search.length === 0) go();
        }, 400);
    },
);

// Hindi search toggle: when ON, typed English is transliterated to Hindi
// (Devanagari) via Google Input Tools — same approach as convertToHindi in
// Components/ResidentSelect.vue and Pages/Registration/Form.vue. Resident
// names are stored in Devanagari, so converting the search text lets the
// user find residents by typing in English. When OFF, no conversion runs.
const hindiSearch = ref(false);
let convertTimer = null;

const convertToHindi = () => {
    if (!hindiSearch.value) return;

    clearTimeout(convertTimer);

    // 300ms (instead of 500ms elsewhere) so the conversion settles before
    // the 400ms search watcher above fires — the server then receives the
    // Hindi text directly instead of first searching unconverted English.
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

            // Skip if the user toggled back to English, or kept typing,
            // while the request was in flight (the next keystroke will
            // trigger a fresh conversion).
            if (!hindiSearch.value || filters.search !== textToConvert)
                return;

            // Join all parts back with comma + space. Mutating
            // filters.search re-triggers the search watcher above, so
            // results refresh with the converted Hindi text.
            filters.search = convertedParts.join(", ");
        } catch (error) {
            console.error("Transliteration failed:", error);
        }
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

onBeforeUnmount(() => {
    clearTimeout(convertTimer);
});

const statusColor = {
    active: "green",
    inactive: "gray",
    suspended: "red",
    left: "blue",
    upcoming: "amber",
};
const genderColor = { male: "blue", female: "pink", other: "purple" };

// ------------------------------------------------------------------
// Rejoin state
// ------------------------------------------------------------------
const rejoinOpen = ref(false);
const rejoinLoading = ref(false);
const rejoinTarget = ref(null);
const rejoinForm = reactive({
    registration_fee_amount: 300,
    rejoin_notes: "",
});

const openRejoinModal = (resident) => {
    openActionsFor.value = null;
    rejoinTarget.value = resident;
    rejoinForm.registration_fee_amount = 300;
    rejoinForm.rejoin_notes = "";
    rejoinOpen.value = true;
};

const submitRejoin = async () => {
    if (!rejoinTarget.value?.id) return;
    rejoinLoading.value = true;
    try {
        const csrf =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const response = await fetch(
            `/residents/${rejoinTarget.value.id}/rejoin`,
            {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": csrf,
                    "Content-Type": "application/json",
                    Accept: "application/json",
                },
                body: JSON.stringify(rejoinForm),
            },
        );
        if (!response.ok) {
            const data = await response.json().catch(() => ({}));
            throw new Error(
                data.message ||
                    (data.errors
                        ? Object.values(data.errors).flat().join(" ")
                        : "Rejoin failed"),
            );
        }
        rejoinOpen.value = false;
        // Refresh the page data
        router.reload();
    } catch (err) {
        alert(err.message);
    } finally {
        rejoinLoading.value = false;
    }
};

// ------------------------------------------------------------------
// Row actions dropdown
// ------------------------------------------------------------------
const openActionsFor = ref(null);

const dropdownPosition = ref({
    top: "0px",
    bottom: "auto",
    left: "0px",
    maxHeight: "none",
});

const toggleActions = (id, event) => {
    const rect = event.currentTarget.getBoundingClientRect();

    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const gap = 8; // spacing between button and menu
    const margin = 12; // keep menu away from screen edges

    // Menu width mirrors the CSS: (100vw - 2rem) on mobile, 18rem (288px) on sm+
    const menuWidth = Math.min(vw - 32, vw < 640 ? vw - 32 : 288);

    // Clamp horizontal position so the menu never leaves the viewport
    let left = rect.right - menuWidth;
    left = Math.max(margin, Math.min(left, vw - menuWidth - margin));

    const spaceBelow = vh - rect.bottom - gap;
    const spaceAbove = rect.top - gap;

    let position;

    if (spaceBelow < 240 && spaceAbove > spaceBelow) {
        // Not enough room below -> anchor to the button's top and grow upward
        position = {
            top: "auto",
            bottom: `${vh - rect.top + gap}px`,
            left: `${left}px`,
            maxHeight: `${Math.max(160, spaceAbove)}px`,
        };
    } else {
        // Open downward, capped to the available space (scrolls internally)
        position = {
            top: `${rect.bottom + gap}px`,
            bottom: "auto",
            left: `${left}px`,
            maxHeight: `${Math.max(160, spaceBelow)}px`,
        };
    }

    dropdownPosition.value = position;
    openActionsFor.value = id;
};

const closeActions = () => {
    openActionsFor.value = null;
};

const handleClickOutside = (event) => {
    const clickedInsideDropdown = event.target.closest(
        "[data-resident-actions]",
    );

    if (!clickedInsideDropdown) {
        closeActions();
    }
};

const handleEscape = (event) => {
    if (event.key === "Escape") {
        closeActions();
    }
};

onMounted(() => {
    document.addEventListener("click", handleClickOutside);
    document.addEventListener("keydown", handleEscape);
});

onBeforeUnmount(() => {
    document.removeEventListener("click", handleClickOutside);
    document.removeEventListener("keydown", handleEscape);
});

const destroy = (r) => {
    openActionsFor.value = null;
    if (confirm(`Remove ${r.first_name} ${r.last_name}?`))
        router.delete(`/residents/${r.id}`);
};

// ------------------------------------------------------------------
// View Details modal
// ------------------------------------------------------------------

const residentSections = ref({
    basic: true,
    contact: false,
    academic: false,
    guardian: false,
    hostel: false,
});

const viewOpen = ref(false);
const viewing = ref(null);
const openView = (r) => {
    viewing.value = r;

    residentSections.value = {
        basic: true,
        contact: false,
        academic: false,
        guardian: false,
        hostel: false,
    };

    viewOpen.value = true;
    openActionsFor.value = null;
};

const editForm = useForm({
    first_name: "",
    last_name: "",
    phone: "",
    whatsapp_number: "",
    email: "",
    gender: "",
    aadhar_number: "",
    date_of_birth: "",
    blood_group: "",
    address: "",
    city: "",
    state: "",
    country: "",
    pincode: "",
    institute: "",
    course: "",
    year: "",
    batch: "",
    roll_number: "",
    father_name: "",
    father_phone: "",
    father_email: "",
    mother_name: "",
    mother_phone: "",
    status: "",
    photo: null,
    rent_amount: "",
});

const editOpen = ref(false);
const photoPreview2 = ref(null);

const activeTab = ref("basic");

const tabs = [
    {
        key: "basic",
        title: "Basic",
        icon: User,
    },
    {
        key: "contact",
        title: "Contact",
        icon: Phone,
    },
    {
        key: "academic",
        title: "Academic",
        icon: GraduationCap,
    },
    {
        key: "guardian",
        title: "Guardian",
        icon: Users,
    },
    {
        key: "hostel",
        title: "Hostel",
        icon: Building2,
    },
];

const openEdit = (resident) => {
    viewing.value = resident;

    editForm.reset();
    editForm.clearErrors();

    photoPreview2.value = resident.photo_url
        ? `/storage/${resident.photo_url}`
        : null;

    activeTab.value = "basic";

    Object.assign(editForm, {
        id: resident.id,
        first_name: resident.first_name,
        last_name: resident.last_name,
        phone: resident.phone,
        whatsapp_number: resident.whatsapp_number,
        email: resident.email,
        gender: resident.gender,
        aadhar_number: resident.aadhar_number,
        date_of_birth: resident.date_of_birth,
        blood_group: resident.blood_group,
        address: resident.address,
        city: resident.city,
        state: resident.state,
        country: resident.country,
        pincode: resident.pincode,
        institute: resident.institute,
        course: resident.course,
        year: resident.year,
        batch: resident.batch,
        roll_number: resident.roll_number,
        father_name: resident.father_name,
        father_phone: resident.father_phone,
        father_email: resident.father_email,
        mother_name: resident.mother_name,
        mother_phone: resident.mother_phone,
        status: resident.status,
        photo: null,
        rent_amount: resident.current_stay?.rent_amount ?? "",
    });

    editOpen.value = true;
};

const selectPhoto = (event) => {
    const file = event.target.files[0];

    if (!file) return;

    editForm.photo = file;

    photoPreview2.value = URL.createObjectURL(file);
};

const updateResident = () => {
    editForm
        .transform((data) => ({
            ...data,
            _method: "put",
        }))
        .post(route("residents.update", editForm.id), {
            forceFormData: true,
            preserveScroll: true,

            onSuccess: () => {
                editOpen.value = false;
                photoPreview2.value = null;
                editForm.reset();
            },
        });
};

const currentTab = computed(() => tabs.find((t) => t.key === activeTab.value));

// ------------------------------------------------------------------
// Add Resident modal (unchanged from before — photo required, optional allotment)
// ------------------------------------------------------------------
const createOpen = ref(false);
const photoPreview = ref(null);
const photoName = ref("");
const createForm = useForm({
    first_name: "",
    last_name: "",
    email: "",
    phone: "",
    whatsapp_number: "",
    date_of_birth: "",
    gender: "female",
    aadhar_number: "",
    blood_group: "",
    address: "",
    city: "",
    state: "",
    country: "Bharat",
    pincode: "",
    course: "",
    year: "",
    batch: "",
    roll_number: "",
    institute: "",
    father_name: "",
    father_phone: "",
    father_email: "",
    mother_name: "",
    mother_phone: "",
    status: "upcoming",
    photo: null,
    building_id: "",
    floor_id: "",
    room_id: "",
    bed_id: "",
    check_in_date: new Date().toISOString().slice(0, 10),
    expected_check_out_date: "",
    billing_basis: "monthly",
    rent_amount: "",
    daily_rate: 350,
    deposit_amount: "",
});
const onPhotoChange = (e) => {
    const file = e.target.files[0];
    createForm.photo = file || null;
    photoPreview.value = file ? URL.createObjectURL(file) : null;
    photoName.value = file ? file.name : "";
};

// Hindi transliteration for Add/Edit Resident modal fields (first/last
// name, father/mother name, permanent address) — same Google Input Tools
// approach as convertToHindi in Pages/Registration/Form.vue, generalized
// to a target form + field. Timers are kept per form + field, so moving
// to the next field does not cancel a pending conversion (the
// Registration form uses one shared timer).
const createConvertTimers = {};
const editConvertTimers = {};

const convertFormFieldToHindi = (timers, targetForm, field) => {
    clearTimeout(timers[field]);

    timers[field] = setTimeout(async () => {
        const textToConvert = targetForm[field];

        if (!textToConvert || !String(textToConvert).trim()) return;

        try {
            // Split by comma
            const parts = String(textToConvert).split(",");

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
            if (targetForm[field] !== textToConvert) return;

            // Join all parts back with comma + space
            targetForm[field] = convertedParts.join(", ");
        } catch (error) {
            console.error("Transliteration failed:", error);
        }
    }, 500);
};

const convertCreateToHindi = (field) =>
    convertFormFieldToHindi(createConvertTimers, createForm, field);

const convertEditToHindi = (field) =>
    convertFormFieldToHindi(editConvertTimers, editForm, field);

onBeforeUnmount(() => {
    Object.values(createConvertTimers).forEach(clearTimeout);
    Object.values(editConvertTimers).forEach(clearTimeout);
});
const floorsForBuilding = computed(() =>
    props.floors.filter(
        (f) => f.building_id === Number(createForm.building_id),
    ),
);
const roomsForFloor = computed(() =>
    props.rooms.filter((r) => r.floor_id === Number(createForm.floor_id)),
);
const selectedRoom = computed(() =>
    props.rooms.find((r) => r.id === Number(createForm.room_id)),
);
const vacantBeds = computed(
    () => selectedRoom.value?.beds?.filter((b) => b.status === "vacant") || [],
);
const onRoomChange = () => {
    createForm.bed_id = "";
    if (selectedRoom.value)
        createForm.rent_amount = selectedRoom.value.monthly_rent_per_bed;
};
const submitCreate = () => {
    createForm.post(route("residents.store"), {
        forceFormData: true,
        preserveScroll: true,

        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
            createForm.clearErrors();

            photoPreview.value = null;
            photoName.value = "";
        },
    });
};

// ------------------------------------------------------------------
// Bulk upload modal
// ------------------------------------------------------------------
const bulkOpen = ref(false);

const bulkFileInput = ref(null);

const bulkForm = useForm({
    file: null,
});

const onBulkFileChange = (event) => {
    bulkForm.clearErrors("file");
    bulkForm.file = event.target.files?.[0] || null;
};

const closeBulkModal = () => {
    if (bulkForm.processing) {
        return;
    }

    bulkOpen.value = false;
    bulkForm.reset();
    bulkForm.clearErrors();

    if (bulkFileInput.value) {
        bulkFileInput.value.value = "";
    }
};

const submitBulk = () => {
    if (!bulkForm.file) {
        bulkForm.setError("file", "Please select a CSV file.");

        return;
    }

    bulkForm.post("/residents/bulk-upload", {
        forceFormData: true,
        preserveScroll: true,

        onSuccess: () => {
            closeBulkModal();
        },
    });
};

const activeCount = computed(() => props.tabCounts?.active ?? 0);

const estimatedStayDays = computed(() => {
    if (
        createForm.billing_basis !== "daily" ||
        !createForm.check_in_date ||
        !createForm.expected_check_out_date
    ) {
        return 0;
    }

    const checkIn = new Date(`${createForm.check_in_date}T00:00:00`);

    const checkOut = new Date(`${createForm.expected_check_out_date}T00:00:00`);

    if (
        Number.isNaN(checkIn.getTime()) ||
        Number.isNaN(checkOut.getTime()) ||
        checkOut < checkIn
    ) {
        return 0;
    }

    const millisecondsPerDay = 1000 * 60 * 60 * 24;

    return (
        Math.floor(
            (checkOut.getTime() - checkIn.getTime()) / millisecondsPerDay,
        ) + 1
    );
});

const estimatedDailyAmount = computed(() => {
    return estimatedStayDays.value * Number(createForm.daily_rate || 0);
});

watch(
    () => createForm.billing_basis,
    (basis) => {
        if (basis === "monthly") {
            createForm.expected_check_out_date = "";
            createForm.daily_rate = 350;
        } else {
            createForm.rent_amount = "";
            createForm.daily_rate = Number(createForm.daily_rate) || 350;
        }

        createForm.clearErrors(
            "rent_amount",
            "daily_rate",
            "expected_check_out_date",
        );
    },
);

const stayDatesOpen = ref(false);
const stayDatesResident = ref(null);

const stayDatesForm = useForm({
    check_in_date: "",
    expected_check_out_date: "",
    reason: "",
});

const openStayDates = (resident) => {
    const stay = resident.current_stay;

    if (!stay) {
        alert("No active or upcoming stay was found for this resident.");
        return;
    }

    stayDatesResident.value = resident;

    stayDatesForm.reset();
    stayDatesForm.clearErrors();

    stayDatesForm.check_in_date = stay.check_in_date || "";

    stayDatesForm.expected_check_out_date = stay.expected_check_out_date || "";

    stayDatesForm.reason = "";

    openActionsFor.value = null;
    stayDatesOpen.value = true;
};

const closeStayDates = () => {
    if (stayDatesForm.processing) {
        return;
    }

    stayDatesOpen.value = false;
    stayDatesResident.value = null;
    stayDatesForm.reset();
};

const submitStayDates = () => {
    if (!stayDatesResident.value) {
        return;
    }

    stayDatesForm.put(
        route("residents.stay-dates.update", {
            resident: stayDatesResident.value.id,
        }),
        {
            preserveScroll: true,

            onSuccess: () => {
                stayDatesOpen.value = false;
                stayDatesResident.value = null;
                stayDatesForm.reset();
            },
        },
    );
};

const quickContactOpen = ref(false);
const quickContactResident = ref(null);
const copiedField = ref("");

let copiedTimeout = null;

const openQuickContact = (resident, event = null) => {
    event?.stopPropagation();

    quickContactResident.value = resident;
    copiedField.value = "";
    quickContactOpen.value = true;
    openActionsFor.value = null;
};

const closeQuickContact = () => {
    quickContactOpen.value = false;
    quickContactResident.value = null;
    copiedField.value = "";

    if (copiedTimeout) {
        clearTimeout(copiedTimeout);
        copiedTimeout = null;
    }
};

const copyContactValue = async (field, value) => {
    if (!value) return;

    try {
        await navigator.clipboard.writeText(String(value));

        copiedField.value = field;

        if (copiedTimeout) {
            clearTimeout(copiedTimeout);
        }

        copiedTimeout = setTimeout(() => {
            copiedField.value = "";
        }, 1800);
    } catch (error) {
        console.error("Unable to copy contact information.", error);
    }
};

onBeforeUnmount(() => {
    document.removeEventListener("click", handleClickOutside);
    document.removeEventListener("keydown", handleEscape);

    if (copiedTimeout) {
        clearTimeout(copiedTimeout);
    }
});

const activeBuildingId = ref(null);
const openFloorIds = ref([]);

const activeHostelBuilding = computed(() => {
    if (!props.hostelWise?.buildings?.length) {
        return null;
    }

    return (
        props.hostelWise.buildings.find(
            (building) => building.id === activeBuildingId.value,
        ) ?? props.hostelWise.buildings[0]
    );
});

const setActiveBuilding = (building) => {
    activeBuildingId.value = building.id;

    openFloorIds.value = building.floors?.length ? [building.floors[0].id] : [];
};

const toggleFloor = (floorId) => {
    if (openFloorIds.value.includes(floorId)) {
        openFloorIds.value = openFloorIds.value.filter((id) => id !== floorId);

        return;
    }

    openFloorIds.value.push(floorId);
};

const isFloorOpen = (floorId) => {
    return openFloorIds.value.includes(floorId);
};

const floorOccupancy = (floor) => {
    return (floor.rooms ?? []).reduce(
        (totals, room) => {
            totals.capacity += Number(room.capacity ?? 0);
            totals.occupied += Number(room.occupied_beds ?? 0);

            return totals;
        },
        {
            capacity: 0,
            occupied: 0,
        },
    );
};

watch(
    () => props.hostelWise?.buildings,
    (buildings) => {
        if (!buildings?.length) {
            activeBuildingId.value = null;
            openFloorIds.value = [];
            return;
        }

        const selectedBuilding = buildings.find(
            (building) => building.id === activeBuildingId.value,
        );

        if (!selectedBuilding) {
            setActiveBuilding(buildings[0]);
            return;
        }

        const validFloorIds = new Set(
            (selectedBuilding.floors ?? []).map((floor) => floor.id),
        );

        openFloorIds.value = openFloorIds.value.filter((floorId) =>
            validFloorIds.has(floorId),
        );

        if (!openFloorIds.value.length && selectedBuilding.floors?.length) {
            openFloorIds.value = [selectedBuilding.floors[0].id];
        }
    },
    {
        immediate: true,
        deep: true,
    },
);

const exportOpen = ref(false);

const exportColumns = [
    {
        key: "resident_code",
        label: "Resident Code",
        group: "Basic",
    },
    {
        key: "first_name",
        label: "First Name",
        group: "Basic",
    },
    {
        key: "last_name",
        label: "Last Name",
        group: "Basic",
    },
    {
        key: "gender",
        label: "Gender",
        group: "Basic",
    },
    {
        key: "date_of_birth",
        label: "Date of Birth",
        group: "Basic",
    },
    {
        key: "blood_group",
        label: "Blood Group",
        group: "Basic",
    },
    {
        key: "aadhar_number",
        label: "Aadhar Number",
        group: "Basic",
    },
    {
        key: "email",
        label: "Email",
        group: "Contact",
    },
    {
        key: "phone",
        label: "Phone",
        group: "Contact",
    },
    {
        key: "whatsapp_number",
        label: "WhatsApp Number",
        group: "Contact",
    },
    {
        key: "address",
        label: "Address",
        group: "Contact",
    },
    {
        key: "city",
        label: "City",
        group: "Contact",
    },
    {
        key: "state",
        label: "State",
        group: "Contact",
    },
    {
        key: "country",
        label: "Country",
        group: "Contact",
    },
    {
        key: "pincode",
        label: "Pincode",
        group: "Contact",
    },

    {
        key: "course",
        label: "Course",
        group: "Academic",
    },
    {
        key: "year",
        label: "Year",
        group: "Academic",
    },
    {
        key: "batch",
        label: "Batch",
        group: "Academic",
    },
    {
        key: "roll_number",
        label: "Roll Number",
        group: "Academic",
    },
    {
        key: "institute",
        label: "Institute",
        group: "Academic",
    },

    {
        key: "father_name",
        label: "Father Name",
        group: "Guardian",
    },
    {
        key: "father_phone",
        label: "Father Phone",
        group: "Guardian",
    },
    {
        key: "father_email",
        label: "Father Email",
        group: "Guardian",
    },
    {
        key: "mother_name",
        label: "Mother Name",
        group: "Guardian",
    },
    {
        key: "mother_phone",
        label: "Mother Phone",
        group: "Guardian",
    },

    {
        key: "status",
        label: "Status",
        group: "System",
    },
    {
        key: "portal_enabled",
        label: "Portal Enabled",
        group: "System",
    },
    {
        key: "must_change_password",
        label: "Must Change Password",
        group: "System",
    },
    {
        key: "last_login_at",
        label: "Last Login",
        group: "System",
    },
    {
        key: "password_changed_at",
        label: "Password Changed At",
        group: "System",
    },
    {
        key: "created_at",
        label: "Created At",
        group: "System",
    },
    {
        key: "building",
        label: "Building",
        group: "Hostel",
    },
    {
        key: "floor",
        label: "Floor",
        group: "Hostel",
    },
    {
        key: "room",
        label: "Room",
        group: "Hostel",
    },
    {
        key: "bed",
        label: "Bed",
        group: "Hostel",
    },
    {
        key: "check_in_date",
        label: "Check In Date",
        group: "Hostel",
    },
    {
        key: "expected_check_out_date",
        label: "Expected Check Out Date",
        group: "Hostel",
    },
    {
        key: "billing_basis",
        label: "Billing Basis",
        group: "Hostel",
    },
    {
        key: "rent_amount",
        label: "Rent Amount",
        group: "Hostel",
    },
    {
        key: "deposit_amount",
        label: "Security Deposit",
        group: "Hostel",
    },
];

const selectedExportColumns = ref([
    "resident_code",
    "first_name",
    "last_name",
    "gender",
    "aadhar_number",
    "phone",
    "whatsapp_number",
    "email",
    "date_of_birth",
    "course",
    "year",
    "batch",
    "roll_number",
    "institute",
    "father_name",
    "father_phone",
    "mother_name",
    "mother_phone",
    "status",
]);

const exportColumnGroups = computed(() => {
    return exportColumns.reduce((groups, column) => {
        if (!groups[column.group]) {
            groups[column.group] = [];
        }

        groups[column.group].push(column);

        return groups;
    }, {});
});

const allExportColumnKeys = computed(() =>
    exportColumns.map((column) => column.key),
);

const allExportColumnsSelected = computed(() =>
    allExportColumnKeys.value.every((key) =>
        selectedExportColumns.value.includes(key),
    ),
);

const toggleExportColumn = (key) => {
    if (selectedExportColumns.value.includes(key)) {
        selectedExportColumns.value = selectedExportColumns.value.filter(
            (item) => item !== key,
        );
    } else {
        selectedExportColumns.value.push(key);
    }
};

const selectAllExportColumns = () => {
    selectedExportColumns.value = [...allExportColumnKeys.value];
};

const clearAllExportColumns = () => {
    selectedExportColumns.value = [];
};

const exportResidents = () => {
    if (!selectedExportColumns.value.length) {
        return;
    }

    const params = new URLSearchParams();

    params.set("tab", props.tab || "residents");
    params.set("sub", props.sub || "active");
    params.set("view", props.view || "student");

    Object.entries(filters).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== "") {
            params.set(key, value);
        }
    });

    selectedExportColumns.value.forEach((column) => {
        params.append("columns[]", column);
    });

    window.location.href = `${route("residents.export")}?${params.toString()}`;

    exportOpen.value = false;
};

</script>

<template>
    <Head title="Residents" />
    <AuthenticatedLayout>
        <template #header>Residents</template>

        <div class="space-y-3 p-2">
            <!-- Top action bar -->
            <div
                class="flex flex-col lg:flex-row lg:items-center justify-between gap-3"
            >
                <div class="flex w-full lg:w-96 items-center gap-2">
                    <div class="relative flex-1 min-w-0">
                        <Search
                            class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-600"
                        />
                        <input
                            v-model="filters.search"
                            placeholder="Start typing (min 3 characters)"
                            class="clay-input w-full pl-9"
                            @input="convertToHindi"
                        />
                    </div>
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
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        class="clay-btn-secondary px-3 py-2.5 text-md flex items-center gap-1.5"
                        @click="bulkOpen = true"
                    >
                        <UploadCloud class="h-3.5 w-3.5" /> Bulk upload
                    </button>
                    <PrimaryButton type="button" @click="createOpen = true" class="clay-btn-primary"
                        ><Plus class="h-4 w-4" /> Add new</PrimaryButton
                    >
                    <Link
                        href="/residents/kyc/settings"
                        class="clay-btn-secondary px-3 py-2.5 text-md flex items-center gap-1.5"
                    >
                        <Settings class="h-3.5 w-3.5" /> Settings
                    </Link>
                    <Link
                        href="/residents/past"
                        class="clay-btn-secondary px-3 py-2.5 text-md flex items-center gap-1.5"
                    >
                        <History class="h-3.5 w-3.5" /> Past Residents
                    </Link>
                    <Link
                        href="/residents/room-change-requests"
                        class="clay-btn-secondary px-3 py-2.5 text-md flex items-center gap-1.5"
                        style="background: linear-gradient(135deg, #f59e0b, #d97706);"
                    >
                        <ArrowRightLeft class="h-3.5 w-3.5" /> Room Change
                        Requests
                    </Link>
                    <button
                        type="button"
                        class="clay-btn-secondary px-3 py-2.5 text-md text-white flex items-center gap-1.5"
                        style="background: linear-gradient(135deg, #80eba1, #1b780b);"
                        @click="exportOpen = true"
                    >
                        <Download class="h-3.5 w-3.5" />
                        Export
                    </button>
                </div>
            </div>

            <!-- Top-level tabs -->
            <div
                v-if="studentWise"
                class="flex gap-1 clay-card p-1 w-fit"
            >
                <button
                    v-for="t in [
                        { key: 'residents', label: 'Residents' },
                        {
                            key: 'upcoming_bookings',
                            label: 'Upcoming Bookings',
                        },
                        {
                            key: 'left_suspended',
                            label: 'Left-Out / Suspended',
                        },
                    ]"
                    :key="t.key"
                    @click="switchTab(t.key)"
                    class="px-4 py-2 rounded-lg text-sm font-medium transition-clay"
                    :class="
                        tab === t.key
                            ? 'clay-btn-primary text-white'
                            : 'text-gray-600 hover:bg-clay-100'
                    "
                >
                    {{ t.label }}
                </button>
            </div>

            <!-- Sub-tabs (Residents tab only) -->
            <div
                v-if="tab === 'residents' && studentWise"
                class="flex gap-5 border-b border-clay-200 text-sm"
            >
                <button
                    v-for="s in [
                        {
                            key: 'active',
                            label: `Active Resident (${activeCount})`,
                        },
                        { key: 'student_list', label: 'Student List' },
                        { key: 'new_joiners', label: 'New Joiners' },
                    ]"
                    :key="s.key"
                    @click="switchSub(s.key)"
                    class="pb-2 -mb-px border-b-2 transition-clay"
                    :class="
                        sub === s.key
                            ? 'border-clay-gradient text-brand-blue-600 font-medium'
                            : 'border-transparent text-gray-700 hover:text-brand-blue-600'
                    "
                >
                    {{ s.label }}
                </button>
            </div>

            <!-- Filters toggle + view switch -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <button
                    class="clay-btn-ghost px-3 py-1.5 text-xs flex items-center gap-1.5"
                    @click="showFilters = !showFilters"
                >
                    <Filter class="h-3.5 w-3.5" /> Filters
                </button>
                <div class="flex items-center gap-3">
                    <label
                        class="flex items-center gap-1.5 text-xs text-gray-600"
                    >
                        <input
                            type="radio"
                            :checked="view === 'student'"
                            @change="switchView('student')"
                            class="clay-input w-auto rounded-full px-3"
                        />
                        Student Wise
                    </label>
                    <label
                        class="flex items-center gap-1.5 text-xs text-gray-600"
                    >
                        <input
                            type="radio"
                            :checked="view === 'hostel'"
                            @change="switchView('hostel')"
                            class="clay-input w-auto rounded-full px-3"
                        />
                        Hostel Wise
                    </label>
                </div>
            </div>

            <!-- Filters panel -->
            <div
                v-if="showFilters"
                class="clay-card p-4 space-y-3"
            >
                <div
                    v-if="studentWise"
                    class="flex flex-wrap items-center gap-2"
                >
                    <span class="text-xs text-gray-700">Bookings:</span>
                    <button
                        class="px-3 py-1 text-xs rounded-full border transition-clay"
                        :class="
                            filters.bookings_filter === 'no_living_end_date'
                                ? 'bg-clay-gradient text-white border-transparent'
                                : 'border-clay-200 text-gray-600 hover:bg-clay-100'
                        "
                        @click="toggleBookingFilter('no_living_end_date')"
                    >
                        No Living End Date ({{
                            studentWise.bookingCounts.no_living_end_date
                        }})
                    </button>
                    <button
                        class="px-3 py-1 text-xs rounded-full border transition-clay"
                        :class="
                            filters.bookings_filter === 'leaving_7'
                                ? 'bg-clay-gradient text-white border-transparent'
                                : 'border-clay-200 text-gray-600 hover:bg-clay-100'
                        "
                        @click="toggleBookingFilter('leaving_7')"
                    >
                        Leaving After 7 Days ({{
                            studentWise.bookingCounts.leaving_7
                        }})
                    </button>
                    <button
                        class="px-3 py-1 text-xs rounded-full border transition-clay"
                        :class="
                            filters.bookings_filter === 'leaving_30'
                                ? 'bg-clay-gradient text-white border-transparent'
                                : 'border-clay-200 text-gray-600 hover:bg-clay-100'
                        "
                        @click="toggleBookingFilter('leaving_30')"
                    >
                        Leaving After 30 Days ({{
                            studentWise.bookingCounts.leaving_30
                        }})
                    </button>
                </div>

                <div
                    class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div>
                        <label class="block text-xs text-gray-700 mb-1"
                            >Gender</label
                        >
                        <select
                            v-model="filters.gender"
                            class="clay-input w-full"
                        >
                            <option value="">All</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div v-if="studentWise">
                        <label class="mb-1 block text-xs text-gray-700">
                            Course
                        </label>

                        <select
                            v-model="filters.course"
                            class="clay-input w-full"
                        >
                            <option value="">All Courses</option>

                            <option
                                v-for="course in academicFilterOptions?.courses ||
                                []"
                                :key="course"
                                :value="course"
                            >
                                {{ course }}
                            </option>
                        </select>
                    </div>

                    <div v-if="studentWise">
                        <label class="mb-1 block text-xs text-gray-700">
                            Institute
                        </label>

                        <select
                            v-model="filters.institute"
                            class="clay-input w-full"
                        >
                            <option value="">All Institutes</option>

                            <option
                                v-for="institute in academicFilterOptions?.institutes ||
                                []"
                                :key="institute"
                                :value="institute"
                            >
                                {{ institute }}
                            </option>
                        </select>
                    </div>
                    <div v-if="studentWise">
                        <label class="block text-xs text-gray-700 mb-1"
                            >Country</label
                        >
                        <select
                            v-model="filters.country"
                            class="clay-input w-full"
                        >
                            <option value="">All Countries</option>
                            <option
                                v-for="c in studentWise.locationOptions
                                    .countries"
                                :key="c"
                                :value="c"
                            >
                                {{ c }}
                            </option>
                        </select>
                    </div>
                    <div v-if="studentWise">
                        <label class="block text-xs text-gray-700 mb-1"
                            >State</label
                        >
                        <select
                            v-model="filters.state"
                            class="clay-input w-full"
                        >
                            <option value="">All States</option>
                            <option
                                v-for="s in studentWise.locationOptions.states"
                                :key="s"
                                :value="s"
                            >
                                {{ s }}
                            </option>
                        </select>
                    </div>
                    <div v-if="studentWise">
                        <label class="block text-xs text-gray-700 mb-1"
                            >City</label
                        >
                        <select
                            v-model="filters.city"
                            class="clay-input w-full"
                        >
                            <option value="">All Cities</option>
                            <option
                                v-for="c in studentWise.locationOptions.cities"
                                :key="c"
                                :value="c"
                            >
                                {{ c }}
                            </option>
                        </select>
                    </div>
                    <div v-if="studentWise">
                        <label class="block text-xs text-gray-700 mb-1"
                            >Tentative Living Up To</label
                        >
                        <input
                            type="date"
                            v-model="filters.living_up_to"
                            class="clay-input w-full"
                        />
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button
                        class="clay-btn-ghost px-4 py-1.5 text-sm"
                        @click="clearFilters"
                    >
                        Clear
                    </button>
                    <button
                        class="clay-btn-primary px-4 py-1.5 text-sm"
                        @click="applyFilters"
                    >
                        Apply
                    </button>
                </div>
            </div>

            <!-- ================= STUDENT-WISE TABLE ================= -->
            <div
                v-if="view === 'student' && studentWise"
                class="clay-card overflow-x-auto"
            >
                <table class="w-full min-w-[700px] text-sm">
                    <thead class="bg-clay-100 text-gray-700 text-xs uppercase">
                        <tr>
                            <th class="text-left px-4 py-3">Id</th>
                            <th class="text-left px-4 py-3">Name</th>
                            <th class="text-left px-4 py-3">Room</th>
                            <th class="text-left px-4 py-3">
                                Academic Details
                            </th>
                            <th class="text-left px-4 py-3">Parent Details</th>
                            <th class="text-left px-4 py-3">Booked Stay</th>
                            <th class="text-left px-4 py-3">Status</th>
                            <th class="text-right px-4 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-clay-200">
                        <tr
                            v-for="(r, index) in studentWise.residents.data"
                            :key="r.id"
                            class="group transition-colors duration-200 hover:bg-clay-100/50"
                        >
                            <td class="px-4 py-3 text-gray-600">
                                {{
                                    (studentWise.residents.current_page - 1) *
                                        studentWise.residents.per_page +
                                    index +
                                    1
                                }}
                            </td>
                            <td class="px-4 py-3">
                                <div
                                    class="flex items-center gap-3 transition-transform duration-200 ease-out group-hover:translate-x-1 group-hover:scale-[1.025]"
                                >
                                    <div class="relative shrink-0 clay-avatar">
                                        <img
                                            v-if="r.photo_url"
                                            :src="`/storage/${r.photo_url}`"
                                            class="h-16 w-16 rounded-lg border border-clay-200 object-cover shadow-clay-raised transition-all duration-200 group-hover:shadow-clay-pressed"
                                            :alt="`${r.first_name} ${r.last_name || ''}`"
                                        />

                                        <div
                                            v-else
                                            class="flex h-16 w-16 items-center justify-center rounded-lg border border-clay-200 bg-clay-100 text-lg font-semibold text-gray-600 shadow-clay-raised transition-all duration-200 group-hover:bg-clay-200 group-hover:text-brand-blue-600 group-hover:shadow-clay-pressed"
                                        >
                                            {{ r.first_name?.charAt(0) }}
                                        </div>

                                        <button
                                            type="button"
                                            class="absolute -bottom-1 -right-1 flex h-7 w-7 items-center justify-center rounded-full border-2 border-clay-50 bg-brand-blue-600 text-white shadow-clay-raised transition-all duration-200 hover:scale-110 hover:bg-brand-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300"
                                            title="Quick contact"
                                            @click="openQuickContact(r, $event)"
                                        >
                                            <ContactRound class="h-3.5 w-3.5" />
                                        </button>
                                    </div>

                                    <div class="min-w-0">
                                        <p
                                            class="truncate font-medium text-gray-900 transition-colors duration-200 group-hover:text-brand-blue-700"
                                        >
                                            {{ r.first_name }} {{ r.last_name }}
                                        </p>

                                        <div
                                            class="mt-1 flex flex-wrap items-center gap-1.5"
                                        >
                                            <span
                                                class="text-[10px] text-gray-600"
                                            >
                                                {{ r.resident_code }}
                                            </span>

                                            <!-- <Badge
                                                :color="genderColor[r.gender]"
                                            >
                                                {{ r.gender }}
                                            </Badge> -->
                                        </div>

                                        <p
                                            v-if="r.phone"
                                            class="mt-1 text-[11px] text-gray-600 opacity-0 transition-opacity duration-200 group-hover:opacity-100"
                                        >
                                            {{ r.phone }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                <div
                                    v-if="r.current_stay"
                                    class="flex items-center gap-1.5 text-xs"
                                >
                                    <DoorOpen
                                        class="h-3.5 w-3.5 text-brand-blue-500"
                                    />
                                    {{ r.current_stay.building?.name }} -
                                    {{ r.current_stay.room?.room_number }} ({{
                                        r.current_stay.bed?.bed_number
                                    }})
                                </div>
                                <span v-else class="text-xs text-amber-600"
                                    >Not assigned</span
                                >
                            </td>
                            <td class="px-4 py-3 text-gray-600 text-xs">
                                <p v-if="r.course">
                                    {{ r.course }} · Year {{ r.year || "—" }}
                                </p>
                                <p class="text-gray-600">
                                    {{ r.institute || "—" }}
                                </p>
                                <p class="text-gray-600">
                                    Batch: {{ r.batch || "—" }}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-gray-600 text-xs">
                                <p v-if="r.father_name">{{ r.father_name }}</p>
                                <p
                                    v-if="r.father_phone"
                                    class="flex items-center gap-1 text-gray-600"
                                >
                                    <Phone class="h-3 w-3" />{{
                                        r.father_phone
                                    }}
                                </p>
                                <p
                                    v-if="!r.father_name && !r.father_phone"
                                    class="text-gray-300"
                                >
                                    —
                                </p>
                            </td>
                            <td class="px-4 py-3 text-gray-600 text-xs">
                                <p v-if="r.current_stay">
                                    From {{ r.current_stay.check_in_date }}
                                </p>
                                <p
                                    v-if="
                                        r.current_stay?.expected_check_out_date
                                    "
                                >
                                    To
                                    {{ r.current_stay.expected_check_out_date }}
                                </p>
                                <p
                                    v-else-if="r.current_stay"
                                    class="text-gray-600"
                                >
                                    No end date
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <Badge :color="statusColor[r.status]">{{
                                    r.status
                                }}</Badge>
                            </td>
                            <td
                                data-resident-actions
                                class="px-4 py-3 text-right relative"
                            >
                                <button
                                    type="button"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg hover:bg-clay-100 transition-clay"
                                    @click="toggleActions(r.id, $event)"
                                >
                                    <MoreVertical
                                        class="h-4 w-4 text-gray-700"
                                    />
                                </button>
<Teleport to="body">
                                     <div
                                         v-if="openActionsFor === r.id"
                                         :style="{
                                             top: dropdownPosition.top,
                                             bottom: dropdownPosition.bottom,
                                             left: dropdownPosition.left,
                                             maxHeight: dropdownPosition.maxHeight,
                                         }"
                                         class="fixed z-[9999] w-[calc(100vw-2rem)] sm:w-72 overflow-y-auto rounded-xl border border-clay-200 bg-clay-50 clay-dropdown shadow-clay-pressed"
                                     >
                                         <div
                                             class="border-t border-clay-200 my-1"
                                         ></div>
                                         <div
                                             class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wide bg-clay-100 text-gray-600"
                                         >
                                             Profile
                                         </div>
                                         <div
                                             class="border-t border-clay-200 my-1"
                                         ></div>
                                         <button
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-clay-100 transition-clay"
                                             @click="openView(r)"
                                         >
                                             <Eye class="h-3.5 w-3.5" /> View
                                             Details
                                         </button>
                                         <button
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-clay-100 transition-clay"
                                             @click="openEdit(r)"
                                         >
                                             <Pencil class="h-3.5 w-3.5" /> Edit
                                             Details
                                         </button>
                                         <Link
                                             :href="`/residents/academic-details?search=${encodeURIComponent(r.first_name)}`"
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-clay-100 transition-clay"
                                             ><GraduationCap
                                                 class="h-3.5 w-3.5"
                                             />
                                             Edit Academic Details</Link
                                         >
                                         <Link
                                             href="/residents/vehicles"
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-clay-100 transition-clay"
                                             ><Bike class="h-3.5 w-3.5" />
                                             Vehicle Info</Link
                                         >
                                         <button
                                             type="button"
                                             class="flex w-full items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-clay-100 transition-clay"
                                             @click="printResidentProfile(r)"
                                         >
                                             <Printer class="h-3.5 w-3.5" />
                                             Print Resident Details
                                         </button>
                                         <div
                                             class="border-t border-clay-200 my-1"
                                         ></div>
                                         <div
                                             class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wide bg-clay-100 text-gray-600"
                                         >
                                             Accommodation
                                         </div>
                                         <div
                                             class="border-t border-clay-200 my-1"
                                         ></div>
                                         <button
                                             type="button"
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-clay-100 transition-clay"
                                             @click="openStayDates(r)"
                                         >
                                             <Calendar class="h-3.5 w-3.5" />
                                             Edit Stay Dates
                                         </button>
                                         <Link
                                             href="/residents/room-change-requests"
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-clay-100 transition-clay"
                                             ><ArrowRightLeft
                                                 class="h-3.5 w-3.5"
                                             />
                                             Room Change Request</Link
                                         >
                                         <Link
                                             href="/checkinout"
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-clay-100 transition-clay"
                                             ><LogOutIcon class="h-3.5 w-3.5" />
                                             Check-Out</Link
                                         >
                                         <button
                                             v-if="r.status === 'left' || r.status === 'left_out'"
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-emerald-600 hover:bg-emerald-50/50 transition-clay"
                                             @click.stop="openRejoinModal(r)"
                                         >
                                             <RefreshCw class="h-3.5 w-3.5" />
                                             Rejoin
                                         </button>
                                         <div
                                             class="border-t border-clay-200 my-1"
                                         ></div>
                                         <div
                                             class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wide bg-clay-100 text-gray-600"
                                         >
                                             Movement
                                         </div>
                                         <div
                                             class="border-t border-clay-200 my-1"
                                         ></div>
                                         <Link
                                             href="#"
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-clay-100 transition-clay"
                                         >
                                             <ScanLine
                                                 class="h-3.5 w-3.5"
                                             />Entry/Exit
                                         </Link>
                                         <Link
                                             href="#"
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-clay-100 transition-clay"
                                         >
                                             <PlaneTakeoff
                                                 class="h-3.5 w-3.5"
                                             />Leave History
                                         </Link>
                                         <Link
                                             href="#"
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-clay-100 transition-clay"
                                         >
                                             <Footprints
                                                 class="h-3.5 w-3.5"
                                             />Day Out
                                         </Link>
                                         <div
                                             class="border-t border-clay-200 my-1"
                                         ></div>
                                         <div
                                             class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wide bg-clay-100 text-gray-600"
                                         >
                                             Records
                                         </div>
                                         <div
                                             class="border-t border-clay-200 my-1"
                                         ></div>
                                         <Link
                                             :href="
                                                 route(
                                                     'billing.resident.history',
                                                     {
                                                         resident: r.id,
                                                     },
                                                 )
                                             "
                                             class="px-3 py-2 text-xs rounded-lg flex items-center gap-1.5 text-gray-600 hover:bg-clay-100 transition-clay"
                                         >
                                             <ReceiptText class="h-4 w-4" /> Bill
                                             History
                                         </Link>
                                         <Link
                                             :href="
                                                 route(
                                                     'residents.amenity-override.edit',
                                                     { resident: r.id },
                                                 )
                                             "
                                             class="px-3 py-2 text-xs rounded-lg flex items-center gap-1.5 text-gray-600 hover:bg-clay-100 transition-clay"
                                         >
                                             <Users class="h-4 w-4" /> Resident
                                             Overrides
                                         </Link>
                                         <div
                                             class="border-t border-clay-200 my-1"
                                         ></div>
                                         <div
                                             class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wide bg-clay-100 text-gray-600"
                                         >
                                             Documents
                                         </div>
                                         <div
                                             class="border-t border-clay-200 my-1"
                                         ></div>
                                         <button
                                             class="w-full flex items-center gap-2 px-3 py-2 text-xs text-red-600 hover:bg-red-50/50 transition-clay"
                                             @click="destroy(r)"
                                         >
                                             <Trash2 class="h-3.5 w-3.5" />
                                             Delete
                                         </button>
                                     </div>
                                 </Teleport>
                            </td>
                        </tr>
                        <tr v-if="!studentWise.residents.data.length">
                            <td
                                colspan="8"
                                class="px-4 py-10 text-center text-gray-600"
                            >
                                No residents found
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div
                    v-if="studentWise.residents.links?.length > 3"
                    class="flex items-center justify-center gap-1 py-3 border-t border-clay-200"
                >
                    <template
                        v-for="link in studentWise.residents.links"
                        :key="link.label"
                    >
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            v-html="link.label"
                            class="px-3 py-1 text-xs rounded-lg transition-clay"
                            :class="
                                link.active
                                    ? 'bg-clay-gradient text-white shadow-clay-pressed'
                                    : 'text-gray-600 hover:bg-clay-100'
                            "
                        />
                        <span
                            v-else
                            v-html="link.label"
                            class="px-3 py-1 text-xs text-gray-300"
                        />
                    </template>
                </div>
            </div>

            <!-- ================= HOSTEL-WISE CARD GRID ================= -->
            <div v-else-if="view === 'hostel' && hostelWise" class="space-y-4">
                <template v-if="hostelWise.buildings?.length">
                    <!-- Building tabs -->
                    <div
                        class="overflow-hidden rounded-xl border border-clay-200 clay-card"
                    >
                        <div
                            class="flex overflow-x-auto border-b border-clay-200 bg-clay-100 px-3 pt-3"
                        >
                            <button
                                v-for="building in hostelWise.buildings"
                                :key="building.id"
                                type="button"
                                class="relative flex shrink-0 items-center gap-2 rounded-t-xl px-5 py-3 text-sm font-medium transition-clay"
                                :class="
                                    activeBuildingId === building.id
                                        ? 'bg-clay-50 text-brand-blue-700 shadow-clay-raised'
                                        : 'text-gray-700 hover:bg-clay-100 hover:text-gray-800'
                                "
                                @click="setActiveBuilding(building)"
                            >
                                <Building2 class="h-4 w-4" />

                                <span>{{ building.name }}</span>

                                <span
                                    class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                    :class="
                                        activeBuildingId === building.id
                                            ? 'bg-clay-gradient text-white'
                                            : 'bg-clay-200 text-gray-700'
                                    "
                                >
                                    {{ building.floors?.length ?? 0 }}
                                    floor{{
                                        (building.floors?.length ?? 0) === 1
                                            ? ""
                                            : "s"
                                    }}
                                </span>

                                <span
                                    v-if="activeBuildingId === building.id"
                                    class="absolute bottom-0 left-4 right-4 h-0.5 rounded-full bg-clay-gradient"
                                ></span>
                            </button>
                        </div>

                        <!-- Active building header -->
                        <div
                            v-if="activeHostelBuilding"
                            class="flex flex-col gap-3 border-b border-clay-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <h2
                                    class="text-base font-semibold text-gray-900"
                                >
                                    {{ activeHostelBuilding.name }}
                                </h2>

                                <p class="mt-0.5 text-xs text-gray-700">
                                    Select a floor to view its rooms, beds, and
                                    residents.
                                </p>
                            </div>

                            <div class="flex items-center gap-2 text-xs">
                                <span
                                    class="rounded-full bg-blue-50 px-3 py-1.5 font-medium text-brand-blue-700"
                                >
                                    {{
                                        activeHostelBuilding.floors?.length ?? 0
                                    }}
                                    Floors
                                </span>

                                <span
                                    class="rounded-full bg-clay-100 px-3 py-1.5 font-medium text-gray-600"
                                >
                                    {{
                                        (
                                            activeHostelBuilding.floors ?? []
                                        ).reduce(
                                            (total, floor) =>
                                                total +
                                                (floor.rooms?.length ?? 0),
                                            0,
                                        )
                                    }}
                                    Rooms
                                </span>
                            </div>
                        </div>

                        <!-- Floor accordions -->
                        <div
                            v-if="activeHostelBuilding"
                            class="space-y-3 p-4 sm:p-5"
                        >
                            <div
                                v-for="floor in activeHostelBuilding.floors"
                                :key="floor.id"
                                class="overflow-hidden rounded-xl border border-clay-200 clay-card"
                            >
                                <!-- Floor accordion header -->
                                <button
                                    type="button"
                                    class="flex w-full items-center justify-between gap-4 px-4 py-4 text-left transition-clay hover:bg-clay-100"
                                    @click="toggleFloor(floor.id)"
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-3"
                                    >
                                        <div
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                                            :class="
                                                isFloorOpen(floor.id)
                                                    ? 'bg-blue-100 text-brand-blue-700'
                                                    : 'bg-clay-100 text-gray-700'
                                            "
                                        >
                                            <Building2 class="h-5 w-5" />
                                        </div>

                                        <div class="min-w-0">
                                            <h3
                                                class="truncate text-sm font-semibold text-gray-900"
                                            >
                                                {{
                                                    floor.name ||
                                                    `Floor ${floor.floor_number}`
                                                }}
                                            </h3>

                                            <p
                                                class="mt-0.5 text-xs text-gray-700"
                                            >
                                                {{ floor.rooms?.length ?? 0 }}
                                                room{{
                                                    (floor.rooms?.length ??
                                                        0) === 1
                                                        ? ""
                                                        : "s"
                                                }}
                                            </p>
                                        </div>
                                    </div>

                                    <div
                                        class="flex shrink-0 items-center gap-3"
                                    >
                                        <div
                                            class="hidden items-center gap-2 text-xs sm:flex"
                                        >
                                            <span
                                                class="rounded-full bg-green-50 px-2.5 py-1 font-medium text-green-700"
                                            >
                                                {{
                                                    floorOccupancy(floor)
                                                        .occupied
                                                }}
                                                occupied
                                            </span>

                                            <span
                                                class="rounded-full bg-clay-100 px-2.5 py-1 font-medium text-gray-600"
                                            >
                                                {{
                                                    floorOccupancy(floor)
                                                        .capacity
                                                }}
                                                beds
                                            </span>
                                        </div>

                                        <ChevronDown
                                            class="h-5 w-5 text-gray-600 transition-transform duration-200"
                                            :class="
                                                isFloorOpen(floor.id)
                                                    ? 'rotate-180'
                                                    : ''
                                            "
                                        />
                                    </div>
                                </button>

                                <!-- Floor accordion content -->
                                <div
                                    v-show="isFloorOpen(floor.id)"
                                    class="border-t border-clay-200 bg-clay-100/60 p-4"
                                >
                                    <div
                                        v-if="floor.rooms?.length"
                                        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
                                    >
                                        <div
                                            v-for="room in floor.rooms"
                                            :key="room.id"
                                            class="overflow-hidden rounded-xl border border-clay-200 clay-card shadow-clay-raised transition-all duration-200 hover:-translate-y-0.5 hover:border-clay-gradient hover:shadow-clay-pressed"
                                        >
                                            <!-- Room header -->
                                            <div
                                                class="flex items-center justify-between border-b border-clay-200 px-4 py-3"
                                            >
                                                <div
                                                    class="flex items-center gap-2"
                                                >
                                                    <DoorOpen
                                                        class="h-4 w-4 text-brand-blue-600"
                                                    />

                                                    <p
                                                        class="text-sm font-semibold text-gray-900"
                                                    >
                                                        Room
                                                        {{ room.room_number }}
                                                    </p>
                                                </div>

                                                <span
                                                    class="rounded-full px-2 py-1 text-[10px] font-semibold"
                                                    :class="
                                                        Number(
                                                            room.occupied_beds,
                                                        ) >=
                                                        Number(room.capacity)
                                                            ? 'bg-red-50 text-red-700'
                                                            : 'bg-green-50 text-green-700'
                                                    "
                                                >
                                                    {{ room.occupied_beds }}/{{
                                                        room.capacity
                                                    }}
                                                </span>
                                            </div>

                                            <!-- Bed list -->
                                            <div class="space-y-2 p-3">
                                                <div
                                                    v-for="bed in room.beds"
                                                    :key="bed.id"
                                                    class="flex min-h-10 items-center gap-2 rounded-lg border border-clay-200 px-2.5 py-2 text-xs transition-clay"
                                                    :class="
                                                        bed.resident
                                                            ? 'bg-blue-50/40'
                                                            : 'bg-clay-100'
                                                    "
                                                >
                                                    <span
                                                        class="w-12 shrink-0 font-medium text-gray-600"
                                                    >
                                                        Bed {{ bed.bed_number }}
                                                    </span>

                                                    <template
                                                        v-if="bed.resident"
                                                    >
                                                        <img
                                                            v-if="
                                                                bed.resident
                                                                    .photo_url
                                                            "
                                                            :src="`/storage/${bed.resident.photo_url}`"
                                                            class="h-7 w-7 shrink-0 rounded-full border border-clay-50 object-cover shadow-clay-raised"
                                                            :alt="
                                                                bed.resident
                                                                    .name
                                                            "
                                                        />

                                                        <div
                                                            v-else
                                                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-100 text-[10px] font-semibold text-brand-blue-700"
                                                        >
                                                            {{
                                                                bed.resident.name
                                                                    ?.charAt(0)
                                                                    ?.toUpperCase() ||
                                                                "R"
                                                            }}
                                                        </div>

                                                        <span
                                                            class="min-w-0 flex-1 truncate font-medium text-gray-700"
                                                            :title="
                                                                bed.resident
                                                                    .name
                                                            "
                                                        >
                                                            {{
                                                                bed.resident
                                                                    .name
                                                            }}
                                                        </span>
                                                    </template>

                                                    <span
                                                        v-else
                                                        class="min-w-0 flex-1 text-gray-600"
                                                    >
                                                        Vacant
                                                    </span>
                                                </div>

                                                <div
                                                    v-if="!room.beds?.length"
                                                    class="rounded-lg border border-dashed border-clay-200 px-3 py-5 text-center text-xs text-gray-600"
                                                >
                                                    No beds configured
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div
                                        v-else
                                        class="rounded-xl border border-dashed border-clay-200 clay-card px-4 py-10 text-center"
                                    >
                                        <DoorOpen
                                            class="mx-auto h-8 w-8 text-gray-300"
                                        />

                                        <p
                                            class="mt-2 text-sm font-medium text-gray-700"
                                        >
                                            No rooms configured
                                        </p>

                                        <p class="mt-1 text-xs text-gray-600">
                                            This floor does not currently
                                            contain any rooms.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="!activeHostelBuilding.floors?.length"
                                class="rounded-xl border border-dashed border-clay-200 clay-card px-4 py-12 text-center"
                            >
                                <Building2
                                    class="mx-auto h-9 w-9 text-gray-300"
                                />

                                <p
                                    class="mt-3 text-sm font-medium text-gray-700"
                                >
                                    No floors configured
                                </p>

                                <p class="mt-1 text-xs text-gray-600">
                                    This building does not currently contain any
                                    floors.
                                </p>
                            </div>
                        </div>
                    </div>
                </template>

                <div
                    v-else
                    class="rounded-xl border border-clay-200 clay-card px-4 py-14 text-center"
                >
                    <Building2 class="mx-auto h-10 w-10 text-gray-300" />

                    <p class="mt-3 text-sm font-medium text-gray-700">
                        No buildings yet
                    </p>

                    <p class="mt-1 text-xs text-gray-600">
                        Add a building, floor, room, and beds to see the hostel
                        layout.
                    </p>
                </div>
            </div>
        </div>

        <!-- View / basic modal -->
        <Modal :show="viewOpen" @close="viewOpen = false" title="Resident Details">
            <div
                v-if="viewing"
                class="flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden"
            >
                <!-- Header -->
                <div
                    class="flex shrink-0 items-center gap-4 border-b border-clay-200 px-2 py-3"
                >
                    <img
                        v-if="viewing.photo_url"
                        :src="`/storage/${viewing.photo_url}`"
                        class="h-20 w-20 rounded-xl border border-clay-200 object-cover clay-avatar"
                    />

                    <div
                        v-else
                        class="flex h-20 w-20 items-center justify-center rounded-xl bg-clay-100 text-3xl font-semibold text-gray-700 clay-avatar"
                    >
                        {{ viewing.first_name?.charAt(0) }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-xl font-bold text-gray-900">
                            {{ viewing.first_name }}
                            {{ viewing.last_name }}
                        </h2>

                        <p class="mt-0.5 text-sm text-gray-700">
                            {{ viewing.resident_code }}
                        </p>

                        <span
                            class="mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize"
                            :class="{
                                'bg-green-100 text-green-700':
                                    viewing.status === 'active',
                                'bg-amber-100 text-amber-700':
                                    viewing.status === 'upcoming',
                                'bg-gray-100 text-gray-700':
                                    viewing.status === 'inactive',
                                'bg-red-100 text-red-700':
                                    viewing.status === 'suspended' ||
                                    viewing.status === 'left',
                            }"
                        >
                            {{ viewing.status }}
                        </span>
                    </div>
                </div>

                <!-- Scrollable content -->
                <div class="flex-1 space-y-3 overflow-y-auto p-2">
                    <!-- Basic information -->
                    <AccordionItem
                        v-model:open="residentSections.basic"
                        title="Basic Information"
                    >
                        <template #icon>
                            <User class="h-4 w-4 text-brand-blue-600" />
                        </template>

                        <div
                            class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <div>
                                <p class="text-xs text-gray-600">First Name</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.first_name || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">Last Name</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.last_name || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">
                                    Resident Code
                                </p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.resident_code || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">Gender</p>
                                <p class="font-medium capitalize text-gray-900">
                                    {{ viewing.gender || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">
                                    Aadhar Number
                                </p>
                                <p class="font-medium capitalize text-gray-900">
                                    {{ viewing.aadhar_number || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">
                                    Date of Birth
                                </p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.date_of_birth || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">Blood Group</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.blood_group || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">Status</p>
                                <p class="font-medium capitalize text-gray-900">
                                    {{ viewing.status || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">Created At</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.created_at || "—" }}
                                </p>
                            </div>
                        </div>
                    </AccordionItem>

                    <!-- Contact information -->
                    <AccordionItem
                        v-model:open="residentSections.contact"
                        title="Contact Information"
                    >
                        <template #icon>
                            <Phone class="h-4 w-4 text-green-600" />
                        </template>

                        <div
                            class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2"
                        >
                            <div>
                                <p class="text-xs text-gray-600">Phone</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.phone || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">
                                    WhatsApp Number
                                </p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.whatsapp_number || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">Email</p>
                                <p class="break-all font-medium text-gray-900">
                                    {{ viewing.email || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">City</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.city || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">State</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.state || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">Country</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.country || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">Pincode</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.pincode || "—" }}
                                </p>
                            </div>

                            <div class="sm:col-span-2">
                                <p class="text-xs text-gray-600">Address</p>
                                <p
                                    class="whitespace-pre-line font-medium text-gray-900"
                                >
                                    {{ viewing.address || "—" }}
                                </p>
                            </div>
                        </div>
                    </AccordionItem>

                    <!-- Academic information -->
                    <AccordionItem
                        v-model:open="residentSections.academic"
                        title="Academic Information"
                    >
                        <template #icon>
                            <GraduationCap class="h-4 w-4 text-purple-600" />
                        </template>

                        <div
                            class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <div>
                                <p class="text-xs text-gray-600">Institute</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.institute || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">Course</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.course || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">
                                    Academic Year
                                </p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.year || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">Batch</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.batch || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-600">Roll Number</p>
                                <p class="font-medium text-gray-900">
                                    {{ viewing.roll_number || "—" }}
                                </p>
                            </div>
                        </div>
                    </AccordionItem>

                    <!-- Guardian information -->
                    <AccordionItem
                        v-model:open="residentSections.guardian"
                        title="Guardian Information"
                    >
                        <template #icon>
                            <Users class="h-4 w-4 text-amber-600" />
                        </template>

                        <div class="space-y-5">
                            <div>
                                <h4
                                    class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-700"
                                >
                                    Father Details
                                </h4>

                                <div
                                    class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3"
                                >
                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Name
                                        </p>
                                        <p class="font-medium text-gray-900">
                                            {{ viewing.father_name || "—" }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Phone
                                        </p>
                                        <p class="font-medium text-gray-900">
                                            {{ viewing.father_phone || "—" }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Email
                                        </p>
                                        <p
                                            class="break-all font-medium text-gray-900"
                                        >
                                            {{ viewing.father_email || "—" }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="border-t border-gray-100 pt-4">
                                <h4
                                    class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-700"
                                >
                                    Mother Details
                                </h4>

                                <div
                                    class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2"
                                >
                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Name
                                        </p>
                                        <p class="font-medium text-gray-900">
                                            {{ viewing.mother_name || "—" }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Phone
                                        </p>
                                        <p class="font-medium text-gray-900">
                                            {{ viewing.mother_phone || "—" }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </AccordionItem>

                    <!-- Hostel information -->
                    <AccordionItem
                        v-model:open="residentSections.hostel"
                        title="Hostel Information"
                    >
                        <template #icon>
                            <Building2 class="h-4 w-4 text-cyan-600" />
                        </template>

                        <div v-if="viewing.current_stay">
                            <div
                                class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3"
                            >
                                <div>
                                    <p class="text-xs text-gray-600">
                                        Building
                                    </p>
                                    <p class="font-medium text-gray-900">
                                        {{
                                            viewing.current_stay.building
                                                ?.name || "—"
                                        }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-600">Floor</p>
                                    <p class="font-medium text-gray-900">
                                        {{
                                            viewing.current_stay.floor?.name ||
                                            viewing.current_stay.floor
                                                ?.floor_number ||
                                            "—"
                                        }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-600">Room</p>
                                    <p class="font-medium text-gray-900">
                                        {{
                                            viewing.current_stay.room
                                                ?.room_number || "—"
                                        }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-600">Bed</p>
                                    <p class="font-medium text-gray-900">
                                        {{
                                            viewing.current_stay.bed
                                                ?.bed_number || "—"
                                        }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-600">
                                        Check-in Date
                                    </p>
                                    <p class="font-medium text-gray-900">
                                        {{
                                            viewing.current_stay
                                                .check_in_date || "—"
                                        }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-600">
                                        Expected Check-out
                                    </p>
                                    <p class="font-medium text-gray-900">
                                        {{
                                            viewing.current_stay
                                                .expected_check_out_date || "—"
                                        }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-600">
                                        Actual Check-out
                                    </p>
                                    <p class="font-medium text-gray-900">
                                        {{
                                            viewing.current_stay
                                                .actual_check_out_date || "—"
                                        }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-600">
                                        Rent Amount
                                    </p>
                                    <p class="font-medium text-gray-900">
                                        ₹{{
                                            Number(
                                                viewing.current_stay
                                                    .rent_amount || 0,
                                            ).toLocaleString("en-IN")
                                        }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-600">
                                        Deposit Amount
                                    </p>
                                    <p class="font-medium text-gray-900">
                                        ₹{{
                                            Number(
                                                viewing.current_stay
                                                    .deposit_amount || 0,
                                            ).toLocaleString("en-IN")
                                        }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-600">
                                        Bill Type
                                    </p>
                                    <p
                                        class="font-medium capitalize text-gray-900"
                                    >
                                        {{
                                            viewing.current_stay.bill_type?.replace(
                                                "_",
                                                " ",
                                            ) || "—"
                                        }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-600">
                                        Stay Status
                                    </p>
                                    <p
                                        class="font-medium capitalize text-gray-900"
                                    >
                                        {{ viewing.current_stay.status || "—" }}
                                    </p>
                                </div>

                                <div class="sm:col-span-2 lg:col-span-3">
                                    <p class="text-xs text-gray-600">Notes</p>
                                    <p
                                        class="whitespace-pre-line font-medium text-gray-900"
                                    >
                                        {{ viewing.current_stay.notes || "—" }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div
                            v-else
                            class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-700"
                        >
                            Resident has not been allotted a room. Use the
                            Check-In / Check-Out action to assign a room and
                            bed.
                        </div>
                    </AccordionItem>
                </div>

                <!-- Footer -->
                <div
                    class="flex shrink-0 justify-end border-t border-clay-200 bg-clay-50 px-6 py-4"
                >
                    <button
                        type="button"
                        class="clay-btn-ghost px-5 py-2 text-sm font-medium"
                        @click="viewOpen = false"
                    >
                        Close
                    </button>
                </div>
            </div>
        </Modal>

        <Modal :show="editOpen" @close="editOpen = false" title="Edit Resident">
            <form
                v-if="editForm.id"
                @submit.prevent="updateResident"
                class="flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden"
            >
                <!-- Header -->
                <div
                    class="flex shrink-0 items-center gap-4 border-b border-clay-200 px-2 py-3"
                >
                    <div class="relative shrink-0 clay-avatar">
                        <img
                            v-if="photoPreview2"
                            :src="photoPreview2"
                            class="h-20 w-20 rounded-xl border border-clay-200 object-cover"
                            alt="Resident photo"
                        />

                        <div
                            v-else
                            class="flex h-20 w-20 items-center justify-center rounded-xl bg-clay-100 text-3xl font-semibold text-gray-700"
                        >
                            {{ editForm.first_name?.charAt(0) || "R" }}
                        </div>

                        <label
                            for="resident-edit-photo"
                            class="absolute -bottom-1 -right-1 flex h-8 w-8 cursor-pointer items-center justify-center rounded-full border-2 border-clay-50 bg-brand-blue-600 text-white shadow-clay-raised transition hover:bg-brand-blue-700"
                            title="Change photo"
                        >
                            <Upload class="h-4 w-4" />
                        </label>

                        <input
                            id="resident-edit-photo"
                            type="file"
                            accept="image/*"
                            class="hidden"
                            @change="selectPhoto"
                        />
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="mt-0.5 truncate text-sm text-gray-700">
                            {{ editForm.first_name }}
                            {{ editForm.last_name }}
                        </p>

                        <p class="mt-1 text-xs text-gray-600">
                            Update personal, contact, academic, guardian, and
                            hostel details.
                        </p>
                    </div>
                </div>

                <!-- Global validation errors -->
                <div
                    v-if="Object.keys(editForm.errors).length"
                    class="mx-2 mt-4 rounded-lg border border-red-200 bg-red-50 p-2"
                >
                    <p class="text-sm font-semibold text-red-700">
                        Please correct the highlighted fields.
                    </p>

                    <ul class="mt-1 list-inside list-disc text-xs text-red-600">
                        <li
                            v-for="(error, field) in editForm.errors"
                            :key="field"
                        >
                            {{ error }}
                        </li>
                    </ul>
                </div>

                <!-- Tabs -->
                <div
                    class="shrink-0 overflow-x-auto border-b border-clay-200 px-6 pt-4"
                >
                    <div class="flex min-w-max gap-1">
                        <button
                            v-for="tab in tabs"
                            :key="tab.key"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-t-lg border-b-2 px-4 py-3 text-sm font-medium transition-clay"
                            :class="
                                activeTab === tab.key
                                    ? 'border-clay-gradient bg-clay-100 text-brand-blue-700'
                                    : 'border-transparent text-gray-700 hover:bg-clay-100 hover:text-gray-800'
                            "
                            @click="activeTab = tab.key"
                        >
                            <component :is="tab.icon" class="h-4 w-4" />
                            {{ tab.title }}
                        </button>
                    </div>
                </div>

                <!-- Scrollable body -->
                <div class="flex-1 overflow-y-auto p-6">
                    <!-- Basic tab -->
                    <div v-show="activeTab === 'basic'" class="space-y-5">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">
                                Basic Information
                            </h3>
                            <p class="text-xs text-gray-700">
                                Main identity and status details of the
                                resident.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <InputLabel
                                    for="edit_first_name"
                                    value="First Name *"
                                />
                                <TextInput
                                    id="edit_first_name"
                                    v-model="editForm.first_name"
                                    @input="convertEditToHindi('first_name')"
                                    type="text"
                                    required
                                    class="w-full"
                                    autocomplete="given-name"
                                />
                                <InputError
                                    :message="editForm.errors.first_name"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="edit_last_name"
                                    value="Last Name"
                                />
                                <TextInput
                                    id="edit_last_name"
                                    v-model="editForm.last_name"
                                    @input="convertEditToHindi('last_name')"
                                    type="text"
                                    class="w-full"
                                    autocomplete="family-name"
                                />
                                <InputError
                                    :message="editForm.errors.last_name"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="edit_gender"
                                    value="Gender *"
                                />
                                <select
                                    id="edit_gender"
                                    v-model="editForm.gender"
                                    required
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="" disabled>
                                        Select gender
                                    </option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                                <InputError :message="editForm.errors.gender" />
                            </div>

                            <div>
                                <InputLabel value="Aadhaar Number" />

                                <TextInput
                                    v-model="editForm.aadhar_number"
                                    maxlength="12"
                                    class="w-full"
                                />

                                <InputError
                                    :message="editForm.errors.aadhar_number"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="edit_date_of_birth"
                                    value="Date of Birth"
                                />
                                <TextInput
                                    id="edit_date_of_birth"
                                    v-model="editForm.date_of_birth"
                                    type="date"
                                    class="w-full"
                                />
                                <InputError
                                    :message="editForm.errors.date_of_birth"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="edit_blood_group"
                                    value="Blood Group"
                                />
                                <select
                                    id="edit_blood_group"
                                    v-model="editForm.blood_group"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Select blood group</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                </select>
                                <InputError
                                    :message="editForm.errors.blood_group"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="edit_status"
                                    value="Resident Status *"
                                />
                                <select
                                    id="edit_status"
                                    v-model="editForm.status"
                                    required
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="" disabled>
                                        Select status
                                    </option>
                                    <option value="upcoming">Upcoming</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="suspended">Suspended</option>
                                    <option value="left">Left</option>
                                </select>
                                <InputError :message="editForm.errors.status" />
                            </div>
                        </div>

                        <div
                            class="rounded-lg border border-blue-100 bg-blue-50 p-4"
                        >
                            <p class="text-sm font-medium text-brand-blue-800">
                                Resident photo
                            </p>
                            <p class="mt-1 text-xs text-brand-blue-600">
                                Click the upload icon near the photo to replace
                                it. Maximum recommended size: 5 MB.
                            </p>
                            <InputError :message="editForm.errors.photo" />
                        </div>
                    </div>

                    <!-- Contact tab -->
                    <div v-show="activeTab === 'contact'" class="space-y-5">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">
                                Contact Information
                            </h3>
                            <p class="text-xs text-gray-700">
                                Phone, email, WhatsApp, and permanent address.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <InputLabel for="edit_phone" value="Phone *" />
                                <TextInput
                                    id="edit_phone"
                                    v-model="editForm.phone"
                                    type="text"
                                    required
                                    class="w-full"
                                    autocomplete="tel"
                                />
                                <InputError :message="editForm.errors.phone" />
                            </div>

                            <div>
                                <InputLabel
                                    for="edit_whatsapp_number"
                                    value="WhatsApp Number"
                                />
                                <TextInput
                                    id="edit_whatsapp_number"
                                    v-model="editForm.whatsapp_number"
                                    type="text"
                                    class="w-full"
                                />
                                <InputError
                                    :message="editForm.errors.whatsapp_number"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <InputLabel for="edit_email" value="Email" />
                                <TextInput
                                    id="edit_email"
                                    v-model="editForm.email"
                                    type="email"
                                    class="w-full"
                                    autocomplete="email"
                                />
                                <InputError :message="editForm.errors.email" />
                            </div>

                            <div class="md:col-span-2">
                                <InputLabel
                                    for="edit_address"
                                    value="Address"
                                />
                                <textarea
                                    id="edit_address"
                                    v-model="editForm.address"
                                    @input="convertEditToHindi('address')"
                                    rows="3"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    placeholder="Permanent address"
                                ></textarea>
                                <InputError
                                    :message="editForm.errors.address"
                                />
                            </div>

                            <div>
                                <InputLabel for="edit_city" value="City" />
                                <TextInput
                                    id="edit_city"
                                    v-model="editForm.city"
                                    type="text"
                                    class="w-full"
                                />
                                <InputError :message="editForm.errors.city" />
                            </div>

                            <div>
                                <InputLabel for="edit_state" value="State" />
                                <TextInput
                                    id="edit_state"
                                    v-model="editForm.state"
                                    type="text"
                                    class="w-full"
                                />
                                <InputError :message="editForm.errors.state" />
                            </div>

                            <div>
                                <InputLabel
                                    for="edit_country"
                                    value="Country"
                                />
                                <TextInput
                                    id="edit_country"
                                    v-model="editForm.country"
                                    type="text"
                                    class="w-full"
                                />
                                <InputError
                                    :message="editForm.errors.country"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="edit_pincode"
                                    value="Pincode"
                                />
                                <TextInput
                                    id="edit_pincode"
                                    v-model="editForm.pincode"
                                    type="text"
                                    class="w-full"
                                />
                                <InputError
                                    :message="editForm.errors.pincode"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Academic tab -->
                    <div v-show="activeTab === 'academic'" class="space-y-5">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">
                                Academic Information
                            </h3>
                            <p class="text-xs text-gray-700">
                                Institute, course, year, batch, and roll number.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="md:col-span-2">
                                <InputLabel
                                    for="edit_institute"
                                    value="Institute"
                                />
                                <TextInput
                                    id="edit_institute"
                                    v-model="editForm.institute"
                                    type="text"
                                    class="w-full"
                                />
                                <InputError
                                    :message="editForm.errors.institute"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <InputLabel for="edit_course" value="Course" />
                                <TextInput
                                    id="edit_course"
                                    v-model="editForm.course"
                                    type="text"
                                    class="w-full"
                                />
                                <InputError :message="editForm.errors.course" />
                            </div>

                            <div>
                                <InputLabel
                                    for="edit_year"
                                    value="Academic Year"
                                />
                                <TextInput
                                    id="edit_year"
                                    v-model="editForm.year"
                                    type="number"
                                    min="1"
                                    max="20"
                                    class="w-full"
                                    placeholder="e.g. 1, 2, 3"
                                />
                                <InputError :message="editForm.errors.year" />
                            </div>

                            <div>
                                <InputLabel for="edit_batch" value="Batch" />
                                <TextInput
                                    id="edit_batch"
                                    v-model="editForm.batch"
                                    type="text"
                                    class="w-full"
                                    placeholder="e.g. 2026-2029"
                                />
                                <InputError :message="editForm.errors.batch" />
                            </div>

                            <div class="md:col-span-2">
                                <InputLabel
                                    for="edit_roll_number"
                                    value="Roll Number"
                                />
                                <TextInput
                                    id="edit_roll_number"
                                    v-model="editForm.roll_number"
                                    type="text"
                                    class="w-full"
                                />
                                <InputError
                                    :message="editForm.errors.roll_number"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Guardian tab -->
                    <div v-show="activeTab === 'guardian'" class="space-y-6">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">
                                Guardian Information
                            </h3>
                            <p class="text-xs text-gray-700">
                                Parent and guardian contact details.
                            </p>
                        </div>

                        <!-- Father Details -->
                        <div class="rounded-xl border border-gray-200 p-4">
                            <div class="mb-4 flex items-center gap-2">
                                <Users class="h-4 w-4 text-brand-blue-600" />

                                <div>
                                    <h4
                                        class="text-sm font-semibold text-gray-900"
                                    >
                                        Father Details
                                    </h4>
                                    <p class="text-xs text-gray-600">
                                        Primary guardian information
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <InputLabel
                                        for="edit_father_name"
                                        value="Father Name"
                                    />

                                    <TextInput
                                        id="edit_father_name"
                                        v-model="editForm.father_name"
                                        @input="
                                            convertEditToHindi('father_name')
                                        "
                                        type="text"
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="editForm.errors.father_name"
                                    />
                                </div>

                                <div>
                                    <InputLabel
                                        for="edit_father_phone"
                                        value="Father Phone"
                                    />

                                    <TextInput
                                        id="edit_father_phone"
                                        v-model="editForm.father_phone"
                                        type="text"
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="editForm.errors.father_phone"
                                    />
                                </div>

                                <div class="md:col-span-2">
                                    <InputLabel
                                        for="edit_father_email"
                                        value="Father Email"
                                    />

                                    <TextInput
                                        id="edit_father_email"
                                        v-model="editForm.father_email"
                                        type="email"
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="editForm.errors.father_email"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Mother Details -->
                        <div class="rounded-xl border border-gray-200 p-4">
                            <div class="mb-4 flex items-center gap-2">
                                <Users class="h-4 w-4 text-pink-600" />

                                <div>
                                    <h4
                                        class="text-sm font-semibold text-gray-900"
                                    >
                                        Mother Details
                                    </h4>
                                    <p class="text-xs text-gray-600">
                                        Secondary guardian information
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <InputLabel
                                        for="edit_mother_name"
                                        value="Mother Name"
                                    />

                                    <TextInput
                                        id="edit_mother_name"
                                        v-model="editForm.mother_name"
                                        @input="
                                            convertEditToHindi('mother_name')
                                        "
                                        type="text"
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="editForm.errors.mother_name"
                                    />
                                </div>

                                <div>
                                    <InputLabel
                                        for="edit_mother_phone"
                                        value="Mother Phone"
                                    />

                                    <TextInput
                                        id="edit_mother_phone"
                                        v-model="editForm.mother_phone"
                                        type="text"
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="editForm.errors.mother_phone"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Hostel tab -->
                    <div v-show="activeTab === 'hostel'" class="space-y-5">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">
                                Hostel Information
                            </h3>

                            <p class="text-xs text-gray-700">
                                Current room allotment and stay information.
                            </p>
                        </div>

                        <div v-if="viewing?.current_stay" class="space-y-5">
                            <div
                                class="rounded-xl border border-blue-100 bg-blue-50 p-4"
                            >
                                <div class="flex items-start gap-3">
                                    <Building2
                                        class="mt-0.5 h-5 w-5 shrink-0 text-brand-blue-600"
                                    />

                                    <div>
                                        <p
                                            class="text-sm font-semibold text-brand-blue-900"
                                        >
                                            Room allotment is read-only here
                                        </p>

                                        <p class="mt-1 text-xs text-brand-blue-700">
                                            Use the dedicated Check-In /
                                            Check-Out or Room Allotment action
                                            to change building, floor, room, or
                                            bed. This prevents stay and billing
                                            history from becoming inconsistent.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Current allotment -->
                            <div class="rounded-xl border border-gray-200 p-4">
                                <h4
                                    class="mb-4 text-sm font-semibold text-gray-900"
                                >
                                    Current Allotment
                                </h4>

                                <div
                                    class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2 lg:grid-cols-4"
                                >
                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Building
                                        </p>

                                        <p class="font-medium text-gray-900">
                                            {{
                                                viewing.current_stay.building
                                                    ?.name || "—"
                                            }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Floor
                                        </p>

                                        <p class="font-medium text-gray-900">
                                            {{
                                                viewing.current_stay.floor
                                                    ?.name ||
                                                viewing.current_stay.floor
                                                    ?.floor_number ||
                                                "—"
                                            }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Room
                                        </p>

                                        <p class="font-medium text-gray-900">
                                            {{
                                                viewing.current_stay.room
                                                    ?.room_number || "—"
                                            }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-600">Bed</p>

                                        <p class="font-medium text-gray-900">
                                            {{
                                                viewing.current_stay.bed
                                                    ?.bed_number || "—"
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Stay details -->
                            <div class="rounded-xl border border-gray-200 p-4">
                                <h4
                                    class="mb-4 text-sm font-semibold text-gray-900"
                                >
                                    Stay Details
                                </h4>

                                <div
                                    class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2 lg:grid-cols-3"
                                >
                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Check-in Date
                                        </p>

                                        <p class="font-medium text-gray-900">
                                            {{
                                                viewing.current_stay
                                                    .check_in_date || "—"
                                            }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Expected Check-out
                                        </p>

                                        <p class="font-medium text-gray-900">
                                            {{
                                                viewing.current_stay
                                                    .expected_check_out_date ||
                                                "—"
                                            }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Actual Check-out
                                        </p>

                                        <p class="font-medium text-gray-900">
                                            {{
                                                viewing.current_stay
                                                    .actual_check_out_date ||
                                                "—"
                                            }}
                                        </p>
                                    </div>

                                     <div>
                                         <InputLabel for="edit_rent_amount" value="Monthly Rent (₹)" />
                                         <TextInput
                                             id="edit_rent_amount"
                                             v-model="editForm.rent_amount"
                                             type="number"
                                             min="0"
                                             step="0.01"
                                             class="w-full"
                                             placeholder="Enter monthly rent"
                                         />
                                         <InputError :message="editForm.errors.rent_amount" />
                                     </div>

                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Deposit Amount
                                        </p>

                                        <p class="font-medium text-gray-900">
                                            ₹{{
                                                Number(
                                                    viewing.current_stay
                                                        .deposit_amount || 0,
                                                ).toLocaleString("en-IN", {
                                                    minimumFractionDigits: 2,
                                                })
                                            }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Bill Type
                                        </p>

                                        <p
                                            class="font-medium capitalize text-gray-900"
                                        >
                                            {{
                                                viewing.current_stay.bill_type?.replaceAll(
                                                    "_",
                                                    " ",
                                                ) || "—"
                                            }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-600">
                                            Stay Status
                                        </p>

                                        <p
                                            class="font-medium capitalize text-gray-900"
                                        >
                                            {{
                                                viewing.current_stay.status ||
                                                "—"
                                            }}
                                        </p>
                                    </div>

                                    <div class="md:col-span-2 lg:col-span-3">
                                        <p class="text-xs text-gray-600">
                                            Stay Notes
                                        </p>

                                        <p
                                            class="whitespace-pre-line font-medium text-gray-900"
                                        >
                                            {{
                                                viewing.current_stay.notes ||
                                                "—"
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            v-else
                            class="rounded-xl border border-amber-200 bg-amber-50 p-5"
                        >
                            <div class="flex items-start gap-3">
                                <AlertTriangle
                                    class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"
                                />

                                <div>
                                    <p
                                        class="text-sm font-semibold text-amber-900"
                                    >
                                        No active stay found
                                    </p>

                                    <p class="mt-1 text-xs text-amber-700">
                                        This resident has not been assigned a
                                        room and bed. Use the Check-In /
                                        Check-Out action to create a stay.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal footer -->
                <div
                    class="flex shrink-0 items-center justify-between gap-3 border-t border-clay-200 bg-clay-50 px-6 py-4"
                >
                    <p class="text-xs text-gray-600">
                        Fields marked with * are required.
                    </p>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            class="clay-btn-ghost px-4 py-2 text-sm font-medium"
                            :disabled="editForm.processing"
                            @click="editOpen = false"
                        >
                            Cancel
                        </button>

                        <PrimaryButton
                            type="submit"
                            :disabled="editForm.processing"
                        >
                            {{
                                editForm.processing
                                    ? "Saving..."
                                    : "Update Resident"
                            }}
                        </PrimaryButton>
                    </div>
                </div>
            </form>
        </Modal>

        <!-- Add Resident modal -->
        <Modal :show="createOpen" @close="createOpen = false" maxWidth="2xl" title="Add New Resident">
            <form
                @submit.prevent="submitCreate"
                class="flex w-full flex-col overflow-hidden"
            >
                <p class="mt-1 text-sm text-gray-700">
                    Enter resident details and optionally assign a room.
                </p>

                <!-- Scrollable content -->
                <div class="min-h-0 flex-1 overflow-y-auto px-2 py-3">
                    <div class="space-y-5">
                        <div class="flex items-center gap-4">
                            <div>
                                <InputLabel value="Photograph *" />

                                <div
                                    class="relative group"
                                    @dragover.prevent
                                    @drop.prevent="handleDrop"
                                >
                                    <!-- Hidden native input -->
                                    <input
                                        ref="photoInput"
                                        type="file"
                                        accept="image/*"
                                        @change="onPhotoChange"
                                        required
                                        class="sr-only"
                                        id="photo-upload"
                                    />

                                    <!-- Styled upload area / preview -->
                                    <label
                                        for="photo-upload"
                                        :class="[
                                            'flex flex-col items-center justify-center w-48 h-48 border-2 border-dashed rounded-xl cursor-pointer transition-all duration-200',
                                            createForm.errors.photo
                                                ? 'border-red-300 bg-red-50 hover:bg-red-100'
                                                : 'border-gray-300 bg-gray-50 hover:bg-gray-100 hover:border-gray-400',
                                            photoPreview
                                                ? 'border-solid border-indigo-200 bg-indigo-50'
                                                : '',
                                        ]"
                                    >
                                        <div
                                            v-if="!photoPreview"
                                            class="flex flex-col items-center justify-center pt-5 pb-6 px-4 text-center"
                                        >
                                            <svg
                                                class="w-16 h-16 mb-3 text-gray-600 group-hover:text-gray-700 transition-colors"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
                                                />
                                            </svg>
                                            <p class="text-sm text-gray-600">
                                                <span
                                                    class="font-semibold text-indigo-600 hover:text-indigo-700"
                                                    >Click to upload</span
                                                >
                                                or drag and drop
                                            </p>
                                            <p
                                                class="text-xs text-gray-600 mt-1"
                                            >
                                                PNG, JPG, GIF up to 2MB
                                            </p>
                                        </div>

                                        <!-- Image Preview -->
                                        <div
                                            v-else
                                            class="relative w-full h-full p-2"
                                        >
                                            <img
                                                :src="photoPreview"
                                                alt="Photo preview"
                                                class="w-full h-full object-cover rounded-lg"
                                            />
                                            <button
                                                type="button"
                                                @click.prevent="clearPhoto"
                                                class="absolute top-3 right-3 p-1.5 bg-white/90 backdrop-blur-sm rounded-full shadow-sm hover:bg-red-50 text-gray-700 hover:text-red-600 transition-colors"
                                                title="Remove photo"
                                            >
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
                                                        d="M6 18L18 6M6 6l12 12"
                                                    />
                                                </svg>
                                            </button>
                                            <div
                                                class="absolute bottom-3 left-3 right-3"
                                            >
                                                <p
                                                    class="text-xs text-gray-600 bg-white/90 backdrop-blur-sm px-2 py-1 rounded-md truncate"
                                                >
                                                    {{ photoName }}
                                                </p>
                                            </div>
                                        </div>
                                    </label>
                                </div>

                                <InputError
                                    :message="createForm.errors.photo"
                                    class="mt-2"
                                />

                                <p
                                    class="text-xs text-gray-600 mt-2 flex items-start gap-1.5"
                                >
                                    <svg
                                        class="w-3.5 h-3.5 mt-0.5 flex-shrink-0"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                        />
                                    </svg>
                                    A clear passport-size photo is required for
                                    ID and gate records.
                                </p>
                            </div>
                        </div>

                        <p
                            class="pt-1 text-xs font-semibold uppercase text-gray-600"
                        >
                            Personal Details
                        </p>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel
                                    for="create_first_name"
                                    value="First Name *"
                                />

                                <TextInput
                                    id="create_first_name"
                                    v-model="createForm.first_name"
                                    @input="convertCreateToHindi('first_name')"
                                    type="text"
                                    required
                                    class="w-full"
                                />

                                <InputError
                                    :message="createForm.errors.first_name"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="create_last_name"
                                    value="Last Name"
                                />

                                <TextInput
                                    id="create_last_name"
                                    v-model="createForm.last_name"
                                    @input="convertCreateToHindi('last_name')"
                                    type="text"
                                    class="w-full"
                                />

                                <InputError
                                    :message="createForm.errors.last_name"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="create_gender"
                                    value="Gender *"
                                />

                                <select
                                    id="create_gender"
                                    v-model="createForm.gender"
                                    required
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                >
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>

                                <InputError
                                    :message="createForm.errors.gender"
                                />
                            </div>

                            <div>
                                <InputLabel value="Aadhaar Number" />

                                <TextInput
                                    v-model="createForm.aadhar_number"
                                    maxlength="12"
                                    class="w-full"
                                    placeholder="123412341234"
                                />

                                <InputError
                                    :message="createForm.errors.aadhar_number"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="create_date_of_birth"
                                    value="Date of Birth"
                                />

                                <TextInput
                                    id="create_date_of_birth"
                                    v-model="createForm.date_of_birth"
                                    type="date"
                                    class="w-full"
                                />

                                <InputError
                                    :message="createForm.errors.date_of_birth"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="create_blood_group"
                                    value="Blood Group"
                                />

                                <select
                                    id="create_blood_group"
                                    v-model="createForm.blood_group"
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                >
                                    <option value="">Select blood group</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                </select>

                                <InputError
                                    :message="createForm.errors.blood_group"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="create_status"
                                    value="Resident Status *"
                                />

                                <select
                                    id="create_status"
                                    v-model="createForm.status"
                                    required
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                >
                                    <option value="upcoming">Upcoming</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="suspended">Suspended</option>
                                    <option value="left">Left</option>
                                </select>

                                <InputError
                                    :message="createForm.errors.status"
                                />
                            </div>
                        </div>

                        <p
                            class="pt-1 text-xs font-semibold uppercase text-gray-600"
                        >
                            Contact Details
                        </p>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel
                                    for="create_phone"
                                    value="Phone *"
                                />

                                <TextInput
                                    id="create_phone"
                                    v-model="createForm.phone"
                                    type="text"
                                    required
                                    class="w-full"
                                />

                                <InputError
                                    :message="createForm.errors.phone"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="create_whatsapp_number"
                                    value="WhatsApp Number"
                                />

                                <TextInput
                                    id="create_whatsapp_number"
                                    v-model="createForm.whatsapp_number"
                                    type="text"
                                    class="w-full"
                                    placeholder="Defaults to phone number"
                                />

                                <InputError
                                    :message="createForm.errors.whatsapp_number"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <InputLabel for="create_email" value="Email" />

                                <TextInput
                                    id="create_email"
                                    v-model="createForm.email"
                                    type="email"
                                    class="w-full"
                                />

                                <InputError
                                    :message="createForm.errors.email"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <InputLabel
                                    for="create_address"
                                    value="Permanent Address"
                                />

                                <textarea
                                    id="create_address"
                                    v-model="createForm.address"
                                    @input="convertCreateToHindi('address')"
                                    rows="3"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    placeholder="Enter complete permanent address"
                                ></textarea>

                                <InputError
                                    :message="createForm.errors.address"
                                />
                            </div>

                            <div>
                                <InputLabel for="create_city" value="City" />

                                <TextInput
                                    id="create_city"
                                    v-model="createForm.city"
                                    type="text"
                                    class="w-full"
                                />

                                <InputError :message="createForm.errors.city" />
                            </div>

                            <div>
                                <InputLabel for="create_state" value="State" />

                                <TextInput
                                    id="create_state"
                                    v-model="createForm.state"
                                    type="text"
                                    class="w-full"
                                />

                                <InputError
                                    :message="createForm.errors.state"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="create_country"
                                    value="Country"
                                />

                                <TextInput
                                    id="create_country"
                                    v-model="createForm.country"
                                    type="text"
                                    class="w-full"
                                />

                                <InputError
                                    :message="createForm.errors.country"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="create_pincode"
                                    value="Pincode"
                                />

                                <TextInput
                                    id="create_pincode"
                                    v-model="createForm.pincode"
                                    type="text"
                                    class="w-full"
                                />

                                <InputError
                                    :message="createForm.errors.pincode"
                                />
                            </div>
                        </div>

                        <p
                            class="pt-1 text-xs font-semibold uppercase text-gray-600"
                        >
                            Academic Details
                        </p>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <InputLabel
                                    for="create_institute"
                                    value="Institute"
                                />

                                <TextInput
                                    id="create_institute"
                                    v-model="createForm.institute"
                                    type="text"
                                    class="w-full"
                                />

                                <InputError
                                    :message="createForm.errors.institute"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <InputLabel
                                    for="create_course"
                                    value="Course"
                                />

                                <TextInput
                                    id="create_course"
                                    v-model="createForm.course"
                                    type="text"
                                    class="w-full"
                                />

                                <InputError
                                    :message="createForm.errors.course"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    for="create_year"
                                    value="Academic Year"
                                />

                                <TextInput
                                    id="create_year"
                                    v-model="createForm.year"
                                    type="number"
                                    min="1"
                                    max="20"
                                    class="w-full"
                                    placeholder="Example: 1, 2, 3"
                                />

                                <InputError :message="createForm.errors.year" />
                            </div>

                            <div>
                                <InputLabel for="create_batch" value="Batch" />

                                <TextInput
                                    id="create_batch"
                                    v-model="createForm.batch"
                                    type="text"
                                    class="w-full"
                                    placeholder="Example: 2026-2029"
                                />

                                <InputError
                                    :message="createForm.errors.batch"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <InputLabel
                                    for="create_roll_number"
                                    value="Roll Number"
                                />

                                <TextInput
                                    id="create_roll_number"
                                    v-model="createForm.roll_number"
                                    type="text"
                                    class="w-full"
                                />

                                <InputError
                                    :message="createForm.errors.roll_number"
                                />
                            </div>
                        </div>

                        <p
                            class="pt-1 text-xs font-semibold uppercase text-gray-600"
                        >
                            Parent / Guardian Details
                        </p>

                        <div class="rounded-xl border border-gray-200 p-4">
                            <h3
                                class="mb-4 text-sm font-semibold text-gray-900"
                            >
                                Father Details
                            </h3>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        for="create_father_name"
                                        value="Father's Name"
                                    />

                                    <TextInput
                                        id="create_father_name"
                                        v-model="createForm.father_name"
                                        @input="
                                            convertCreateToHindi('father_name')
                                        "
                                        type="text"
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="createForm.errors.father_name"
                                    />
                                </div>

                                <div>
                                    <InputLabel
                                        for="create_father_phone"
                                        value="Father's Phone"
                                    />

                                    <TextInput
                                        id="create_father_phone"
                                        v-model="createForm.father_phone"
                                        type="text"
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="
                                            createForm.errors.father_phone
                                        "
                                    />
                                </div>

                                <div class="sm:col-span-2">
                                    <InputLabel
                                        for="create_father_email"
                                        value="Father's Email"
                                    />

                                    <TextInput
                                        id="create_father_email"
                                        v-model="createForm.father_email"
                                        type="email"
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="
                                            createForm.errors.father_email
                                        "
                                    />
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-gray-200 p-4">
                            <h3
                                class="mb-4 text-sm font-semibold text-gray-900"
                            >
                                Mother Details
                            </h3>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        for="create_mother_name"
                                        value="Mother's Name"
                                    />

                                    <TextInput
                                        id="create_mother_name"
                                        v-model="createForm.mother_name"
                                        @input="
                                            convertCreateToHindi('mother_name')
                                        "
                                        type="text"
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="createForm.errors.mother_name"
                                    />
                                </div>

                                <div>
                                    <InputLabel
                                        for="create_mother_phone"
                                        value="Mother's Phone"
                                    />

                                    <TextInput
                                        id="create_mother_phone"
                                        v-model="createForm.mother_phone"
                                        type="text"
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="
                                            createForm.errors.mother_phone
                                        "
                                    />
                                </div>
                            </div>
                        </div>

                        <p
                            class="text-xs font-semibold text-gray-600 uppercase pt-1"
                        >
                            Room Allotment (optional now, can be done later via
                            Check-In)
                        </p>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <InputLabel value="Building" />
                                <select
                                    v-model="createForm.building_id"
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                >
                                    <option value="">Not assigned yet</option>
                                    <option
                                        v-for="b in buildings"
                                        :key="b.id"
                                        :value="b.id"
                                    >
                                        {{ b.name }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <InputLabel value="Floor" />
                                <select
                                    v-model="createForm.floor_id"
                                    :disabled="!createForm.building_id"
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                >
                                    <option value="">Select floor</option>
                                    <option
                                        v-for="f in floorsForBuilding"
                                        :key="f.id"
                                        :value="f.id"
                                    >
                                        {{ f.name }}
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div
                            class="grid grid-cols-2 gap-4"
                            v-if="createForm.floor_id"
                        >
                            <div>
                                <InputLabel value="Room" />
                                <select
                                    v-model="createForm.room_id"
                                    @change="onRoomChange"
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                >
                                    <option value="">Select room</option>
                                    <option
                                        v-for="r in roomsForFloor"
                                        :key="r.id"
                                        :value="r.id"
                                        :disabled="
                                            r.occupied_beds >= r.capacity
                                        "
                                    >
                                        {{ r.room_number }} ({{
                                            r.occupied_beds
                                        }}/{{ r.capacity }}
                                        occupied)
                                    </option>
                                </select>
                            </div>
                            <div v-if="createForm.room_id">
                                <InputLabel value="Bed" />
                                <select
                                    v-model="createForm.bed_id"
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                >
                                    <option value="">Select bed</option>
                                    <option
                                        v-for="bed in vacantBeds"
                                        :key="bed.id"
                                        :value="bed.id"
                                    >
                                        {{ bed.bed_number }}
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div
                            v-if="createForm.bed_id"
                            class="space-y-4 rounded-xl border border-gray-200 bg-gray-50 p-4"
                        >
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900">
                                    Stay & Billing Details
                                </h3>

                                <p class="mt-0.5 text-xs text-gray-700">
                                    Choose monthly billing for regular residents
                                    or daily billing for short-term residents.
                                </p>
                            </div>

                            <div>
                                <InputLabel value="Billing Basis *" />

                                <div
                                    class="mt-2 grid grid-cols-1 gap-3 lg:grid-cols-2"
                                >
                                    <label
                                        class="flex min-h-[92px] cursor-pointer flex-col justify-center rounded-xl border p-4 transition"
                                        :class="
                                            createForm.billing_basis ===
                                            'monthly'
                                                ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-500'
                                                : 'border-gray-200 bg-white hover:border-gray-300'
                                        "
                                    >
                                        <input
                                            v-model="createForm.billing_basis"
                                            type="radio"
                                            value="monthly"
                                            class="sr-only"
                                        />

                                        <p
                                            class="text-sm font-semibold text-gray-900"
                                        >
                                            Monthly Billing
                                        </p>

                                        <p class="mt-1 text-xs text-gray-700">
                                            Regular resident charged every
                                            month.
                                        </p>
                                    </label>

                                    <label
                                        class="flex min-h-[92px] cursor-pointer flex-col justify-center rounded-xl border p-4 transition"
                                        :class="
                                            createForm.billing_basis === 'daily'
                                                ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500'
                                                : 'border-gray-200 bg-white hover:border-gray-300'
                                        "
                                    >
                                        <input
                                            v-model="createForm.billing_basis"
                                            type="radio"
                                            value="daily"
                                            class="sr-only"
                                        />

                                        <p
                                            class="text-sm font-semibold text-gray-900"
                                        >
                                            Daily Short Stay
                                        </p>

                                        <p class="mt-1 text-xs text-gray-700">
                                            Resident charged according to
                                            occupied days.
                                        </p>
                                    </label>
                                </div>

                                <InputError
                                    :message="createForm.errors.billing_basis"
                                />
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        for="create_check_in_date"
                                        value="Check-in Date *"
                                    />

                                    <TextInput
                                        id="create_check_in_date"
                                        v-model="createForm.check_in_date"
                                        type="date"
                                        required
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="
                                            createForm.errors.check_in_date
                                        "
                                    />
                                </div>

                                <div
                                    v-if="
                                        createForm.billing_basis === 'monthly'
                                    "
                                >
                                    <InputLabel
                                        for="create_rent_amount"
                                        value="Monthly Rent (₹) *"
                                    />

                                    <TextInput
                                        id="create_rent_amount"
                                        v-model="createForm.rent_amount"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        required
                                        class="w-full"
                                        placeholder="Enter monthly rent"
                                    />

                                    <InputError
                                        :message="createForm.errors.rent_amount"
                                    />
                                </div>

                                <div v-else>
                                    <InputLabel
                                        for="create_daily_rate"
                                        value="Daily Rate (₹) *"
                                    />

                                    <TextInput
                                        id="create_daily_rate"
                                        v-model="createForm.daily_rate"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        required
                                        class="w-full"
                                        placeholder="350"
                                    />

                                    <InputError
                                        :message="createForm.errors.daily_rate"
                                    />
                                </div>
                            </div>

                            <div
                                v-if="
                                    createForm.bed_id &&
                                    createForm.billing_basis === 'daily'
                                "
                                class="grid grid-cols-1 items-stretch gap-4 lg:grid-cols-2"
                            >
                                <div class="min-w-0">
                                    <InputLabel
                                        for="create_expected_checkout"
                                        value="Expected Check-out Date *"
                                    />

                                    <TextInput
                                        id="create_expected_checkout"
                                        v-model="
                                            createForm.expected_check_out_date
                                        "
                                        type="date"
                                        :min="createForm.check_in_date"
                                        required
                                        class="w-full"
                                    />

                                    <InputError
                                        :message="
                                            createForm.errors
                                                .expected_check_out_date
                                        "
                                    />
                                </div>

                                <div
                                    class="flex min-h-[82px] min-w-0 flex-col justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3"
                                >
                                    <p
                                        class="text-xs font-medium text-emerald-700"
                                    >
                                        Estimated stay amount
                                    </p>

                                    <p
                                        class="mt-1 break-words text-xl font-bold text-emerald-900"
                                    >
                                        ₹{{
                                            Number(
                                                estimatedDailyAmount || 0,
                                            ).toLocaleString("en-IN", {
                                                minimumFractionDigits: 2,
                                                maximumFractionDigits: 2,
                                            })
                                        }}
                                    </p>

                                    <p
                                        class="mt-1 break-words text-xs text-emerald-700"
                                    >
                                        {{ estimatedStayDays }} day(s) × ₹{{
                                            Number(
                                                createForm.daily_rate || 0,
                                            ).toLocaleString("en-IN", {
                                                minimumFractionDigits: 2,
                                                maximumFractionDigits: 2,
                                            })
                                        }}
                                    </p>
                                </div>
                            </div>

                            <div>
                                <InputLabel
                                    for="create_deposit_amount"
                                    value="Refundable Security Deposit (₹)"
                                />

                                <TextInput
                                    id="create_deposit_amount"
                                    v-model="createForm.deposit_amount"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-full"
                                />

                                <p class="mt-1 text-xs text-gray-600">
                                    One-time refundable deposit for this stay.
                                    It will not be included in monthly billing.
                                </p>

                                <InputError
                                    :message="createForm.errors.deposit_amount"
                                />
                            </div>
                        </div>

                        <div>
                            <InputLabel value="Status" />
                            <select
                                v-model="createForm.status"
                                class="w-full rounded-lg border-gray-300 text-sm"
                            >
                                <option value="upcoming">Upcoming</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                                <option value="left">Left</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Fixed footer -->
                <div
                    class="flex shrink-0 items-center justify-between gap-3 border-t border-clay-200 bg-clay-50 px-6 py-4"
                >
                    <p class="hidden text-xs text-gray-600 sm:block">
                        Fields marked with * are required.
                    </p>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            class="clay-btn-ghost px-4 py-2 text-sm font-medium"
                            :disabled="createForm.processing"
                            @click="createOpen = false"
                        >
                            Cancel
                        </button>

                        <PrimaryButton
                            type="submit"
                            :disabled="createForm.processing"
                        >
                            {{
                                createForm.processing
                                    ? "Saving..."
                                    : "Add Resident"
                            }}
                        </PrimaryButton>
                    </div>
                </div>
            </form>
        </Modal>

        <!-- Bulk Upload modal -->
        <Modal :show="bulkOpen" @close="closeBulkModal" maxWidth="2xl" title="Bulk Upload Residents">
            <form
                @submit.prevent="submitBulk"
                class="flex max-h-[92vh] flex-col overflow-hidden"
            >
                <p class="mt-1 text-sm text-gray-700">
                    Import resident profiles, current stays, historical
                    stays and security-deposit records.
                </p>

                <!-- Body -->
                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-2 py-3">
                    <div
                        class="rounded-xl border border-blue-200 bg-blue-50 p-4"
                    >
                        <h3 class="text-sm font-semibold text-brand-blue-900">
                            How the importer works
                        </h3>

                        <div
                            class="mt-2 space-y-1 text-xs leading-5 text-brand-blue-800"
                        >
                            <p>• Resident fields are always imported.</p>

                            <p>
                                • Stay creation is optional. To create a stay,
                                provide building, room, bed and check-in date.
                            </p>

                            <p>
                                • Active residents are marked physically checked
                                in and occupy the selected bed.
                            </p>

                            <p>
                                • Left residents create a historical completed
                                stay without changing current bed occupancy.
                            </p>

                            <p>
                                • When deposit amount is entered, deposit
                                payment date is mandatory.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="rounded-xl border border-gray-200 p-4">
                            <h3 class="text-sm font-semibold text-gray-900">
                                Required resident columns
                            </h3>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <span
                                    v-for="column in [
                                        'first_name',
                                        'phone',
                                        'gender',
                                    ]"
                                    :key="column"
                                    class="rounded-md bg-red-50 px-2 py-1 font-mono text-xs text-red-700"
                                >
                                    {{ column }}
                                </span>
                            </div>

                            <p class="mt-3 text-xs text-gray-700">
                                Gender must be male, female or other.
                            </p>
                        </div>

                        <div class="rounded-xl border border-gray-200 p-4">
                            <h3 class="text-sm font-semibold text-gray-900">
                                Required when creating a stay
                            </h3>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <span
                                    v-for="column in [
                                        'building',
                                        'room_number',
                                        'bed_number',
                                        'stay_status',
                                        'check_in_date',
                                    ]"
                                    :key="column"
                                    class="rounded-md bg-amber-50 px-2 py-1 font-mono text-xs text-amber-700"
                                >
                                    {{ column }}
                                </span>
                            </div>

                            <p class="mt-3 text-xs text-gray-700">
                                Left residents must also contain
                                actual_check_out_date.
                            </p>
                        </div>
                    </div>

                    <details class="rounded-xl border border-gray-200">
                        <summary
                            class="cursor-pointer select-none px-4 py-3 text-sm font-semibold text-gray-800"
                        >
                            View all supported CSV columns
                        </summary>

                        <div class="border-t border-gray-100 px-4 py-4">
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="column in [
                                        'first_name',
                                        'last_name',
                                        'email',
                                        'phone',
                                        'whatsapp_number',
                                        'date_of_birth',
                                        'gender',
                                        'aadhar_number',
                                        'blood_group',
                                        'address',
                                        'city',
                                        'state',
                                        'country',
                                        'pincode',
                                        'course',
                                        'year',
                                        'batch',
                                        'roll_number',
                                        'institute',
                                        'father_name',
                                        'father_phone',
                                        'father_email',
                                        'mother_name',
                                        'mother_phone',
                                        'status',
                                        'building',
                                        'room_number',
                                        'bed_number',
                                        'stay_status',
                                        'check_in_date',
                                        'expected_check_out_date',
                                        'actual_check_out_date',
                                        'check_in_status',
                                        'checked_in_at',
                                        'billing_basis',
                                        'rent_amount',
                                        'daily_rate',
                                        'deposit_amount',
                                        'deposit_payment_date',
                                        'deposit_payment_mode',
                                        'deposit_reference',
                                        'deposit_notes',
                                        'stay_notes',
                                    ]"
                                    :key="column"
                                    class="rounded-md bg-gray-100 px-2 py-1 font-mono text-xs text-gray-700"
                                >
                                    {{ column }}
                                </span>
                            </div>
                        </div>
                    </details>

                    <div
                        class="rounded-xl border border-amber-200 bg-amber-50 p-4"
                    >
                        <p class="text-sm font-semibold text-amber-900">
                            Date format
                        </p>

                        <p class="mt-1 text-xs text-amber-800">
                            Use
                            <code
                                class="rounded bg-white px-1.5 py-0.5 font-mono"
                            >
                                YYYY-MM-DD
                            </code>
                            for dates. Example:
                            <code
                                class="rounded bg-white px-1.5 py-0.5 font-mono"
                            >
                                2026-07-21
                            </code>
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a
                            :href="route('residents.bulk.template.csv')"
                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            <Download class="mr-2 h-4 w-4" />
                            Download Sample CSV
                        </a>

                        <a
                            :href="route('residents.bulk.template.xlsx')"
                            class="inline-flex items-center rounded-lg border border-green-300 bg-green-50 px-4 py-2 text-sm font-medium text-green-700 hover:bg-green-100"
                        >
                            <FileSpreadsheet class="mr-2 h-4 w-4" />
                            Download Excel Template
                        </a>
                    </div>

                    <div>
                        <label
                            for="resident_bulk_csv"
                            class="mb-2 block text-sm font-medium text-gray-700"
                        >
                            Select CSV file
                        </label>

                        <input
                            id="resident_bulk_csv"
                            ref="bulkFileInput"
                            type="file"
                            accept=".csv,.txt,text/csv"
                            required
                            class="block w-full rounded-xl border border-gray-300 bg-white px-3 py-3 text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100"
                            @change="onBulkFileChange"
                        />

                        <InputError
                            class="mt-2"
                            :message="bulkForm.errors.file"
                        />

                        <p
                            v-if="bulkForm.file"
                            class="mt-2 text-xs text-gray-700"
                        >
                            Selected:
                            <span class="font-medium text-gray-700">
                                {{ bulkForm.file.name }}
                            </span>
                            ·
                            {{ (bulkForm.file.size / 1024).toFixed(1) }}
                            KB
                        </p>
                    </div>
                </div>

                <!-- Footer -->
                <div
                    class="flex shrink-0 justify-end gap-2 border-t border-clay-200 bg-clay-50 px-6 py-4"
                >
                    <button
                        type="button"
                        class="clay-btn-ghost px-4 py-2 text-sm font-medium"
                        :disabled="bulkForm.processing"
                        @click="closeBulkModal"
                    >
                        Cancel
                    </button>

                    <PrimaryButton
                        type="submit"
                        :disabled="bulkForm.processing || !bulkForm.file"
                    >
                        {{
                            bulkForm.processing
                                ? "Importing..."
                                : "Upload & Import"
                        }}
                    </PrimaryButton>
                </div>
            </form>
        </Modal>

        <Modal :show="stayDatesOpen" @close="closeStayDates" maxWidth="lg" title="Edit Stay Dates">
            <form
                v-if="stayDatesResident && stayDatesResident.current_stay"
                @submit.prevent="submitStayDates"
                class="flex max-h-[90vh] flex-col overflow-hidden"
            >
                <div>

                    <p class="mt-0.5 text-sm text-gray-700">
                        {{ stayDatesResident.first_name }}
                        {{ stayDatesResident.last_name }}
                        ·
                        {{
                            stayDatesResident.current_stay.room
                                ?.room_number
                                ? `Room ${stayDatesResident.current_stay.room.room_number}`
                                : "Room not available"
                        }}
                    </p>
                </div>

                <!-- Body -->
                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-2 py-3">
                    <div
                        class="rounded-xl border border-blue-100 bg-blue-50 p-4"
                    >
                        <div class="flex items-start gap-3">
                            <Clock3
                                class="mt-0.5 h-5 w-5 shrink-0 text-brand-blue-600"
                            />

                            <div>
                                <p class="text-sm font-semibold text-brand-blue-900">
                                    {{
                                        stayDatesResident.current_stay
                                            .check_in_status
                                            ? "Resident is already checked in"
                                            : "Physical check-in is pending"
                                    }}
                                </p>

                                <p class="mt-1 text-xs text-brand-blue-700">
                                    <template
                                        v-if="
                                            stayDatesResident.current_stay
                                                .billing_basis === 'daily'
                                        "
                                    >
                                        Changing these dates will update the
                                        short-stay amount
                                        <span
                                            v-if="
                                                stayDatesResident.current_stay
                                                    .check_in_status
                                            "
                                        >
                                            and recalculate the existing
                                            invoice.
                                        </span>

                                        <span v-else>
                                            when actual check-in is completed.
                                        </span>
                                    </template>

                                    <template v-else>
                                        Future monthly charges continue using
                                        the current room and rent settings.
                                    </template>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Current details -->
                    <div
                        class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:grid-cols-2"
                    >
                        <div>
                            <p
                                class="text-xs font-medium uppercase tracking-wide text-gray-600"
                            >
                                Current check-in
                            </p>

                            <p class="mt-1 text-sm font-semibold text-gray-900">
                                {{
                                    stayDatesResident.current_stay
                                        .check_in_date || "—"
                                }}
                            </p>
                        </div>

                        <div>
                            <p
                                class="text-xs font-medium uppercase tracking-wide text-gray-600"
                            >
                                Current expected checkout
                            </p>

                            <p class="mt-1 text-sm font-semibold text-gray-900">
                                {{
                                    stayDatesResident.current_stay
                                        .expected_check_out_date || "Not set"
                                }}
                            </p>
                        </div>

                        <div>
                            <p
                                class="text-xs font-medium uppercase tracking-wide text-gray-600"
                            >
                                Billing basis
                            </p>

                            <p
                                class="mt-1 text-sm font-semibold capitalize text-gray-900"
                            >
                                {{
                                    stayDatesResident.current_stay
                                        .billing_basis || "monthly"
                                }}
                            </p>
                        </div>

                        <div>
                            <p
                                class="text-xs font-medium uppercase tracking-wide text-gray-600"
                            >
                                Stay status
                            </p>

                            <p
                                class="mt-1 text-sm font-semibold capitalize text-gray-900"
                            >
                                {{
                                    stayDatesResident.current_stay
                                        .check_in_status
                                        ? "Checked in"
                                        : "Check-in pending"
                                }}
                            </p>
                        </div>
                    </div>

                    <!-- Editable fields -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel
                                for="edit_stay_check_in_date"
                                :value="
                                    stayDatesResident.current_stay
                                        .check_in_status
                                        ? 'Actual Check-in Date *'
                                        : 'Planned Check-in Date *'
                                "
                            />

                            <TextInput
                                id="edit_stay_check_in_date"
                                v-model="stayDatesForm.check_in_date"
                                type="date"
                                required
                                class="w-full"
                            />

                            <InputError
                                :message="stayDatesForm.errors.check_in_date"
                            />
                        </div>

                        <div>
                            <InputLabel
                                for="edit_stay_checkout_date"
                                :value="
                                    stayDatesResident.current_stay
                                        .billing_basis === 'daily'
                                        ? 'Expected Check-out Date *'
                                        : 'Expected Check-out Date'
                                "
                            />

                            <TextInput
                                id="edit_stay_checkout_date"
                                v-model="stayDatesForm.expected_check_out_date"
                                type="date"
                                :min="stayDatesForm.check_in_date"
                                :required="
                                    stayDatesResident.current_stay
                                        .billing_basis === 'daily'
                                "
                                class="w-full"
                            />

                            <InputError
                                :message="
                                    stayDatesForm.errors.expected_check_out_date
                                "
                            />
                        </div>
                    </div>

                    <div>
                        <InputLabel
                            for="stay_date_change_reason"
                            value="Reason for Date Change"
                        />

                        <textarea
                            id="stay_date_change_reason"
                            v-model="stayDatesForm.reason"
                            rows="3"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="For example: arrival delayed, course extended, early departure requested"
                        ></textarea>

                        <InputError :message="stayDatesForm.errors.reason" />
                    </div>

                    <div
                        v-if="
                            stayDatesResident.current_stay.billing_basis ===
                            'daily'
                        "
                        class="rounded-xl border border-amber-200 bg-amber-50 p-4"
                    >
                        <p class="text-sm font-semibold text-amber-900">
                            Daily billing impact
                        </p>

                        <p class="mt-1 text-xs text-amber-700">
                            Extending the checkout date increases the
                            accommodation charge. Making it earlier reduces the
                            amount. If the recalculated amount becomes lower
                            than money already received, the update will be
                            stopped until the excess payment is adjusted or
                            refunded.
                        </p>
                    </div>
                </div>

                <!-- Footer -->
                <div
                    class="flex shrink-0 justify-end gap-2 border-t border-clay-200 bg-clay-50 px-6 py-4"
                >
                    <button
                        type="button"
                        class="clay-btn-ghost px-4 py-2 text-sm font-medium"
                        :disabled="stayDatesForm.processing"
                        @click="closeStayDates"
                    >
                        Cancel
                    </button>

                    <PrimaryButton
                        type="submit"
                        :disabled="stayDatesForm.processing"
                    >
                        {{
                            stayDatesForm.processing
                                ? "Updating..."
                                : "Update Stay Dates"
                        }}
                    </PrimaryButton>
                </div>
            </form>
        </Modal>

        <Modal
            :show="bulkResultOpen"
            @close="bulkResultOpen = false"
            maxWidth="3xl" title="Bulk Import Completed"
        >
            <div class="flex max-h-[90vh] flex-col overflow-hidden clay-modal">
                <!-- Header -->
                <div class="border-b border-clay-200 px-2 py-3">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-full bg-green-100"
                        >
                            <UploadCloud class="h-6 w-6 text-green-600" />
                        </div>

                        <div>
                            <p class="text-sm text-gray-700">
                                Resident import finished successfully.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Body -->
                <div class="flex-1 overflow-y-auto p-2 space-y-3">
                    <!-- Summary -->
                    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                        <div class="rounded-xl border p-4">
                            <p class="text-xs text-gray-700">Processed</p>
                            <p class="mt-1 text-2xl font-bold">
                                {{ bulkSummary.processed ?? 0 }}
                            </p>
                        </div>

                        <div class="rounded-xl border p-4">
                            <p class="text-xs text-gray-700">Created</p>
                            <p class="mt-1 text-2xl font-bold text-green-600">
                                {{ bulkSummary.residents_created ?? 0 }}
                            </p>
                        </div>

                        <div class="rounded-xl border p-4">
                            <p class="text-xs text-gray-700">Updated</p>
                            <p class="mt-1 text-2xl font-bold text-brand-blue-600">
                                {{ bulkSummary.residents_updated ?? 0 }}
                            </p>
                        </div>

                        <div class="rounded-xl border p-4">
                            <p class="text-xs text-gray-700">Failed</p>
                            <p class="mt-1 text-2xl font-bold text-red-600">
                                {{ bulkSummary.failed ?? 0 }}
                            </p>
                        </div>

                        <div class="rounded-xl border p-4">
                            <p class="text-xs text-gray-700">Stays Created</p>

                            <p class="mt-1 text-xl font-semibold">
                                {{ bulkSummary.stays_created ?? 0 }}
                            </p>
                        </div>

                        <div class="rounded-xl border p-4">
                            <p class="text-xs text-gray-700">Check-ins</p>

                            <p class="mt-1 text-xl font-semibold">
                                {{ bulkSummary.checkins_completed ?? 0 }}
                            </p>
                        </div>

                        <div class="rounded-xl border p-4">
                            <p class="text-xs text-gray-700">
                                Deposit Invoices
                            </p>

                            <p class="mt-1 text-xl font-semibold">
                                {{ bulkSummary.deposit_invoices_created ?? 0 }}
                            </p>
                        </div>

                        <div class="rounded-xl border p-4">
                            <p class="text-xs text-gray-700">
                                Deposit Payments
                            </p>

                            <p class="mt-1 text-xl font-semibold">
                                {{ bulkSummary.deposit_payments_created ?? 0 }}
                            </p>
                        </div>
                    </div>

                    <!-- Failures -->

                    <div v-if="bulkFailures.length">
                        <div class="mb-3 flex items-center justify-between">
                            <div>
                                <h3
                                    class="text-base font-semibold text-red-700"
                                >
                                    Failed Rows
                                </h3>

                                <p class="text-xs text-gray-700">
                                    These rows could not be imported.
                                </p>
                            </div>

                            <a
                                v-if="
                                    $page.props.flash.bulk_upload_failure_file
                                "
                                :href="
                                    $page.props.flash.bulk_upload_failure_file
                                "
                                class="rounded-lg border border-gray-300 px-3 py-2 text-sm hover:bg-gray-50"
                            >
                                Download Failure Report
                            </a>
                        </div>

                        <div class="overflow-hidden rounded-xl border">
                            <div class="max-h-[350px] overflow-y-auto overflow-x-auto">
                                <table class="w-full min-w-[700px] text-sm">
                                    <thead
                                        class="sticky top-0 bg-gray-50 text-xs uppercase text-gray-600"
                                    >
                                        <tr>
                                            <th class="px-4 py-3 text-left">
                                                Row
                                            </th>

                                            <th class="px-4 py-3 text-left">
                                                Resident
                                            </th>

                                            <th class="px-4 py-3 text-left">
                                                Phone
                                            </th>

                                            <th class="px-4 py-3 text-left">
                                                Reason
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y">
                                        <tr
                                            v-for="failure in bulkFailures"
                                            :key="failure.row"
                                        >
                                            <td class="px-4 py-3">
                                                {{ failure.row }}
                                            </td>

                                            <td class="px-4 py-3">
                                                {{ failure.name || "-" }}
                                            </td>

                                            <td class="px-4 py-3">
                                                {{ failure.phone || "-" }}
                                            </td>

                                            <td class="px-4 py-3 text-red-600">
                                                {{ failure.reason }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div
                        v-else
                        class="rounded-xl border border-green-200 bg-green-50 p-5 text-center"
                    >
                        <p class="font-semibold text-green-700">
                            🎉 No failed rows.
                        </p>

                        <p class="mt-1 text-sm text-green-600">
                            Every resident was imported successfully.
                        </p>
                    </div>
                </div>

                <!-- Footer -->

                <div
                    class="flex justify-end gap-2 border-t border-clay-200 px-6 py-4"
                >
                    <PrimaryButton
                        type="button"
                        @click="bulkResultOpen = false"
                    >
                        Close
                    </PrimaryButton>
                </div>
            </div>
        </Modal>

        <Modal
            :show="quickContactOpen"
            maxWidth="md"
            @close="closeQuickContact"
        >
            <div
                v-if="quickContactResident"
                class="overflow-hidden rounded-xl"
            >
                <div
                    class="flex items-center gap-4 border-b border-clay-200 bg-gradient-to-r from-blue-50 to-white px-2 py-3"
                >
                    <img
                        v-if="quickContactResident.photo_url"
                        :src="`/storage/${quickContactResident.photo_url}`"
                        class="h-16 w-16 rounded-xl border border-white object-cover shadow-clay-raised clay-avatar"
                        alt="Resident photo"
                    />

                    <div
                        v-else
                        class="flex h-16 w-16 items-center justify-center rounded-xl bg-blue-100 text-xl font-bold text-brand-blue-700 clay-avatar"
                    >
                        {{ quickContactResident.first_name?.charAt(0) || "R" }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-lg font-bold text-gray-900">
                            {{ quickContactResident.first_name }}
                            {{ quickContactResident.last_name }}
                        </h2>

                        <p class="mt-0.5 text-xs text-gray-700">
                            {{ quickContactResident.resident_code }}
                        </p>

                        <span
                            class="mt-2 inline-flex rounded-full bg-blue-100 px-2.5 py-1 text-[11px] font-semibold capitalize text-brand-blue-700"
                        >
                            {{ quickContactResident.status }}
                        </span>
                    </div>
                </div>

                <div class="space-y-3 p-6">
                    <div
                        class="flex items-center gap-3 rounded-xl border border-gray-200 p-4"
                    >
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-green-50 text-green-600"
                        >
                            <Phone class="h-5 w-5" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-xs text-gray-600">Phone Number</p>

                            <p
                                class="truncate text-sm font-semibold text-gray-900"
                            >
                                {{
                                    quickContactResident.phone ||
                                    "Not available"
                                }}
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="!quickContactResident.phone"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-brand-blue-600 disabled:cursor-not-allowed disabled:opacity-40"
                            title="Copy phone number"
                            @click="
                                copyContactValue(
                                    'phone',
                                    quickContactResident.phone,
                                )
                            "
                        >
                            <CheckCheck
                                v-if="copiedField === 'phone'"
                                class="h-4 w-4 text-green-600"
                            />

                            <Copy v-else class="h-4 w-4" />
                        </button>
                    </div>

                    <div
                        class="flex items-center gap-3 rounded-xl border border-gray-200 p-4"
                    >
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"
                        >
                            <MessageCircle class="h-5 w-5" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-xs text-gray-600">WhatsApp Number</p>

                            <p
                                class="truncate text-sm font-semibold text-gray-900"
                            >
                                {{
                                    quickContactResident.whatsapp_number ||
                                    quickContactResident.phone ||
                                    "Not available"
                                }}
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="
                                !quickContactResident.whatsapp_number &&
                                !quickContactResident.phone
                            "
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-brand-blue-600 disabled:cursor-not-allowed disabled:opacity-40"
                            title="Copy WhatsApp number"
                            @click="
                                copyContactValue(
                                    'whatsapp',
                                    quickContactResident.whatsapp_number ||
                                        quickContactResident.phone,
                                )
                            "
                        >
                            <CheckCheck
                                v-if="copiedField === 'whatsapp'"
                                class="h-4 w-4 text-green-600"
                            />

                            <Copy v-else class="h-4 w-4" />
                        </button>
                    </div>

                    <div
                        class="flex items-center gap-3 rounded-xl border border-gray-200 p-4"
                    >
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-purple-50 text-purple-600"
                        >
                            <Mail class="h-5 w-5" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-xs text-gray-600">Email Address</p>

                            <p
                                class="break-all text-sm font-semibold text-gray-900"
                            >
                                {{
                                    quickContactResident.email ||
                                    "Not available"
                                }}
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="!quickContactResident.email"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-brand-blue-600 disabled:cursor-not-allowed disabled:opacity-40"
                            title="Copy email address"
                            @click="
                                copyContactValue(
                                    'email',
                                    quickContactResident.email,
                                )
                            "
                        >
                            <CheckCheck
                                v-if="copiedField === 'email'"
                                class="h-4 w-4 text-green-600"
                            />

                            <Copy v-else class="h-4 w-4" />
                        </button>
                    </div>

<div
                    v-if="copiedField"
                    class="rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-center text-xs font-medium text-green-700"
                >
                    {{
                        copiedField === "email"
                            ? "Email copied"
                            : copiedField === "whatsapp"
                              ? "WhatsApp number copied"
                              : "Phone number copied"
                    }}
                </div>
            </div>

            <div
                class="flex justify-end border-t border-clay-200 bg-clay-50 px-6 py-4"
            >
                <button
                    type="button"
                    class="clay-btn-ghost px-4 py-2 text-sm font-medium"
                    @click="closeQuickContact"
                >
                    Close
                </button>
            </div>
        </div>
        </Modal>

        <Modal :show="exportOpen" @close="exportOpen = false" title="Export Residents">
        <div class="p-2 space-y-2">
            <p class="text-xs text-gray-600 mt-1">
                Select the columns you want to include in the CSV
                export. Current search and filters will also be applied.
            </p>

            <!-- Selection controls -->
            <div
                class="flex items-center justify-between border-b border-clay-200 pb-3"
            >
                <p class="text-xs text-gray-600">
                    {{ selectedExportColumns.length }}
                    / {{ exportColumns.length }} columns selected
                </p>

                <div class="flex gap-2">
                    <button
                        type="button"
                        class="text-xs text-brand-blue-600 hover:underline"
                        @click="selectAllExportColumns"
                    >
                        Select All
                    </button>

                    <button
                        type="button"
                        class="text-xs text-gray-600 hover:underline"
                        @click="clearAllExportColumns"
                    >
                        Clear
                    </button>
                </div>
            </div>

                <!-- Column groups -->
                <div class="space-y-4 max-h-[60vh] overflow-y-auto">
                    <div
                        v-for="(columns, group) in exportColumnGroups"
                        :key="group"
                    >
                        <div class="flex items-center justify-between mb-2">
                            <h3
                                class="text-xs font-semibold uppercase tracking-wide text-gray-700"
                            >
                                {{ group }}
                            </h3>

                            <button
                                type="button"
                                class="text-[11px] text-brand-blue-600 hover:underline"
                                @click="
                                    columns.forEach((column) => {
                                        if (
                                            !selectedExportColumns.includes(
                                                column.key,
                                            )
                                        ) {
                                            selectedExportColumns.push(
                                                column.key,
                                            );
                                        }
                                    })
                                "
                            >
                                Select group
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <label
                                v-for="column in columns"
                                :key="column.key"
                                class="flex items-center gap-2 p-2 rounded-lg border border-gray-200 hover:bg-gray-50 cursor-pointer"
                            >
                                <input
                                    type="checkbox"
                                    :checked="
                                        selectedExportColumns.includes(
                                            column.key,
                                        )
                                    "
                                    @change="toggleExportColumn(column.key)"
                                    class="rounded border-gray-300 text-brand-blue-600"
                                />

                                <span class="text-xs text-gray-700">
                                    {{ column.label }}
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Current filters -->
                <div class="rounded-lg bg-blue-50 border border-blue-100 p-3">
                    <p class="text-xs font-medium text-brand-blue-800">
                        Export scope
                    </p>

                    <p class="text-[11px] text-brand-blue-700 mt-1">
                        Current tab, search and filters will be used.
                    </p>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="clay-btn-ghost px-4 py-2 text-sm rounded-lg"
                        @click="exportOpen = false"
                    >
                        Cancel
                    </button>

                    <button
                        type="button"
                        :disabled="selectedExportColumns.length === 0"
                        class="clay-btn-secondary px-4 py-2 text-sm text-white rounded-lg flex items-center gap-2"
                        style="background: linear-gradient(135deg, #4f46e5, #4338ca);"
                        @click="exportResidents"
                    >
                        <Download class="h-4 w-4" />
                        Export CSV
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Rejoin Modal -->
        <Modal :show="rejoinOpen" @close="rejoinOpen = false" max-width="lg" title="Rejoin Resident">
            <div v-if="rejoinTarget" class="p-2">
                <div class="flex items-center gap-3 mb-4">
                    <div
                        class="h-10 w-10 rounded-lg bg-emerald-100 flex items-center justify-center"
                    >
                        <RefreshCw class="h-5 w-5 text-emerald-600" />
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">
                            {{
                                rejoinTarget.first_name +
                                " " +
                                (rejoinTarget.last_name || "")
                            }}
                            ({{ rejoinTarget.resident_code }})
                        </p>
                    </div>
                </div>

                <div
                    class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-700 mb-4"
                >
                    This will set the resident back to
                    <span class="font-semibold">Upcoming</span> status (room allotment pending)
                    and generate a registration fee slip.
                </div>

                <div class="space-y-4">
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Registration Fee Amount (₹)
                            <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model.number="rejoinForm.registration_fee_amount"
                            type="number"
                            min="0"
                            step="0.01"
                            class="clay-input w-full"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Rejoin Notes (optional)
                        </label>
                        <textarea
                            v-model="rejoinForm.rejoin_notes"
                            rows="3"
                            maxlength="500"
                            placeholder="Reason for rejoining..."
                            class="clay-input w-full"
                        ></textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        class="clay-btn-ghost px-4 py-2 text-sm font-medium"
                        @click="rejoinOpen = false"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        :disabled="rejoinLoading"
                        class="clay-btn-secondary px-4 py-2 text-sm text-white font-medium flex items-center gap-2"
                        style="background: linear-gradient(135deg, #10b981, #059669);"
                        @click="submitRejoin"
                    >
                        <RefreshCw
                            v-if="rejoinLoading"
                            class="h-4 w-4 animate-spin"
                        />
                        {{
                            rejoinLoading
                                ? "Processing..."
                                : "Confirm Rejoin"
                        }}
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
