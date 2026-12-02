<script setup>
import { ref, computed } from "vue";
import { router } from "@inertiajs/vue3";
import {
    BedDouble,
    Building2,
    CalendarClock,
    ChevronDown,
    ChevronRight,
    Clock,
    DoorOpen,
    Layers,
    LogOut,
    TrendingDown,
    UserRound,
} from "lucide-vue-next";

const props = defineProps({
    availabilityForecast: Object,
    buildings: Array,
});

const forecastDays = ref(props.availabilityForecast?.forecast_days ?? 7);
const expandedBuilding = ref(null);
const expandedFloor = ref(null);

const applyForecast = () => {
    router.get(
        "/analytics",
        { forecast_days: forecastDays.value },
        { preserveState: true, preserveScroll: true, only: ["availabilityForecast"] },
    );
};

const setPreset = (days) => {
    forecastDays.value = days;
    applyForecast();
};

const toggleBuilding = (id) => {
    expandedBuilding.value = expandedBuilding.value === id ? null : id;
    expandedFloor.value = null;
};

const toggleFloor = (id) => {
    expandedFloor.value = expandedFloor.value === id ? null : id;
};

const summary = computed(() => props.availabilityForecast?.summary ?? {});
const forecastDate = computed(() => props.availabilityForecast?.forecast_date ?? "");
const today = computed(() => props.availabilityForecast?.today ?? "");

const formatDate = (date) => {
    if (!date) return "-";
    return new Date(date).toLocaleDateString("en-IN", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    });
};

const statusColors = {
    vacant: "bg-brand-green-500 text-white",
    partially_occupied: "bg-amber-500 text-white",
    occupied: "bg-red-500 text-white",
};

const projectedStatusColors = {
    vacant: "bg-brand-green-100 text-brand-green-700 border-brand-green-200",
    partially_occupied: "bg-amber-100 text-amber-700 border-amber-200",
    occupied: "bg-red-100 text-red-700 border-red-200",
};

const checkoutStatusColors = {
    pending: "clay-badge-amber",
    under_admin_review: "clay-badge-blue",
    assigned_to_warden: "clay-badge-purple",
    warden_review_in_progress: "clay-badge-purple",
    warden_approved: "clay-badge-green",
    admin_approved: "clay-badge-green",
    ready_for_exit: "clay-badge-teal",
    on_hold: "clay-badge-gray",
};
</script>

<template>
    <div class="space-y-6">
        <!-- Forecast Controls -->
        <section class="clay-card p-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-sm font-semibold text-clay-900 flex items-center gap-2">
                        <CalendarClock class="w-4 h-4 text-brand-blue-500" />
                        Availability Forecast
                    </h2>
                    <p class="mt-1 text-xs text-clay-500">
                        Forecast room & bed availability based on upcoming checkout requests.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="flex gap-1.5">
                        <button
                            v-for="d in [3, 7, 14, 30]"
                            :key="d"
                            type="button"
                            class="px-3 py-1.5 text-xs font-semibold rounded-clay-sm border transition-all duration-200"
                            :class="forecastDays === d
                                ? 'bg-brand-blue-600 text-white border-brand-blue-600 shadow-clay-raised-sm'
                                : 'bg-white text-clay-600 border-clay-200 hover:bg-clay-50'"
                            @click="setPreset(d)"
                        >
                            {{ d }}d
                        </button>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <input
                            v-model.number="forecastDays"
                            type="number"
                            min="1"
                            max="365"
                            class="w-20 rounded-clay-sm border-clay-200 text-sm clay-input text-center"
                            @keyup.enter="applyForecast"
                        />
                        <button
                            type="button"
                            class="clay-btn-primary px-3 py-1.5 text-xs"
                            @click="applyForecast"
                        >
                            Apply
                        </button>
                    </div>
                </div>
            </div>
            <div v-if="forecastDate" class="mt-3 flex items-center gap-4 text-xs text-clay-500">
                <span class="flex items-center gap-1">
                    <Clock class="w-3 h-3" />
                    Today: <strong class="text-clay-700">{{ formatDate(today) }}</strong>
                </span>
                <ChevronRight class="w-3 h-3" />
                <span class="flex items-center gap-1">
                    <CalendarClock class="w-3 h-3" />
                    Forecast: <strong class="text-brand-blue-600">{{ formatDate(forecastDate) }}</strong>
                    <span class="clay-badge-blue ml-1">+{{ forecastDays }} days</span>
                </span>
            </div>
        </section>

        <!-- Summary Cards -->
        <section class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3">
            <div class="clay-card p-4 text-center">
                <div class="clay-avatar h-9 w-9 mx-auto clay-badge-blue">
                    <BedDouble class="h-4 w-4" />
                </div>
                <p class="mt-2 text-xl font-bold text-clay-900">{{ summary.total_beds ?? 0 }}</p>
                <p class="text-[10px] text-clay-500">Total Beds</p>
            </div>
            <div class="clay-card p-4 text-center">
                <div class="clay-avatar h-9 w-9 mx-auto clay-badge-red">
                    <UserRound class="h-4 w-4" />
                </div>
                <p class="mt-2 text-xl font-bold text-red-600">{{ summary.currently_occupied_beds ?? 0 }}</p>
                <p class="text-[10px] text-clay-500">Currently Occupied</p>
            </div>
            <div class="clay-card p-4 text-center">
                <div class="clay-avatar h-9 w-9 mx-auto clay-badge-green">
                    <DoorOpen class="h-4 w-4" />
                </div>
                <p class="mt-2 text-xl font-bold text-brand-green-600">{{ summary.currently_vacant_beds ?? 0 }}</p>
                <p class="text-[10px] text-clay-500">Currently Vacant</p>
            </div>
            <div class="clay-card p-4 text-center">
                <div class="clay-avatar h-9 w-9 mx-auto clay-badge-amber">
                    <LogOut class="h-4 w-4" />
                </div>
                <p class="mt-2 text-xl font-bold text-amber-600">{{ summary.beds_becoming_available ?? 0 }}</p>
                <p class="text-[10px] text-clay-500">Beds Freeing Up</p>
            </div>
            <div class="clay-card p-4 text-center">
                <div class="clay-avatar h-9 w-9 mx-auto clay-badge-teal">
                    <TrendingDown class="h-4 w-4" />
                </div>
                <p class="mt-2 text-xl font-bold text-teal-600">{{ summary.projected_occupancy_rate ?? 0 }}%</p>
                <p class="text-[10px] text-clay-500">Projected Occupancy</p>
            </div>
            <div class="clay-card p-4 text-center">
                <div class="clay-avatar h-9 w-9 mx-auto clay-badge-indigo">
                    <Building2 class="h-4 w-4" />
                </div>
                <p class="mt-2 text-xl font-bold text-indigo-600">{{ summary.rooms_becoming_fully_available ?? 0 }}</p>
                <p class="text-[10px] text-clay-500">Rooms Fully Free</p>
            </div>
        </section>

        <!-- Occupancy Comparison Bar -->
        <section v-if="summary.total_beds" class="clay-card p-5">
            <h3 class="text-sm font-semibold text-clay-900 mb-3">Occupancy Comparison</h3>
            <div class="space-y-3">
                <!-- Current -->
                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-clay-600 font-medium">Current</span>
                        <span class="text-clay-900 font-semibold">{{ summary.currently_occupied_beds }}/{{ summary.total_beds }} beds ({{ summary.current_occupancy_rate }}%)</span>
                    </div>
                    <div class="h-3 rounded-full bg-clay-100 overflow-hidden">
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-brand-blue-600 to-brand-blue-500 transition-all duration-500"
                            :style="{ width: (summary.current_occupancy_rate ?? 0) + '%' }"
                        />
                    </div>
                </div>
                <!-- Projected -->
                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-clay-600 font-medium">Projected (after {{ forecastDays }} days)</span>
                        <span class="text-clay-900 font-semibold">{{ summary.projected_occupied_beds }}/{{ summary.total_beds }} beds ({{ summary.projected_occupancy_rate }}%)</span>
                    </div>
                    <div class="h-3 rounded-full bg-clay-100 overflow-hidden">
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-brand-green-600 to-brand-green-500 transition-all duration-500"
                            :style="{ width: (summary.projected_occupancy_rate ?? 0) + '%' }"
                        />
                    </div>
                </div>
            </div>
        </section>

        <!-- Upcoming Checkouts Timeline -->
        <section v-if="availabilityForecast?.upcoming_checkouts?.length" class="clay-card p-5">
            <h2 class="text-sm font-semibold text-clay-900 flex items-center gap-2 mb-4">
                <LogOut class="w-4 h-4 text-amber-500" />
                Upcoming Checkouts ({{ availabilityForecast.upcoming_checkouts.length }})
            </h2>
            <div class="space-y-2">
                <div
                    v-for="checkout in availabilityForecast.upcoming_checkouts"
                    :key="checkout.checkout_request_id"
                    class="flex items-center gap-3 p-3 rounded-clay-sm bg-clay-50 border border-clay-100 hover:shadow-clay-raised-sm transition-all duration-200"
                >
                    <div class="clay-avatar h-8 w-8 clay-badge-amber shrink-0">
                        <LogOut class="h-4 w-4" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-clay-900 truncate">{{ checkout.resident_name }}</p>
                        <p class="text-xs text-clay-500 truncate">
                            {{ checkout.building_name }} · {{ checkout.floor_name }} · Room {{ checkout.room_number }} · Bed {{ checkout.bed_number }}
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-xs font-semibold text-clay-700">{{ formatDate(checkout.requested_checkout_date) }}</p>
                        <span class="text-[10px] px-1.5 py-0.5 rounded-full font-medium" :class="checkoutStatusColors[checkout.status] || 'clay-badge-gray'">
                            {{ checkout.status?.replace(/_/g, ' ') }}
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Building-wise Forecast -->
        <section class="space-y-3">
            <h2 class="text-sm font-semibold text-clay-900 flex items-center gap-2">
                <Building2 class="w-4 h-4 text-brand-blue-500" />
                Building-wise Forecast
            </h2>

            <div
                v-for="building in availabilityForecast?.buildings"
                :key="building.id"
                class="clay-card overflow-hidden"
            >
                <!-- Building Header -->
                <button
                    type="button"
                    class="w-full flex items-center justify-between gap-4 p-4 text-left hover:bg-clay-50 transition-colors"
                    @click="toggleBuilding(building.id)"
                >
                    <div class="flex items-center gap-3">
                        <div class="clay-avatar h-10 w-10 clay-badge-blue">
                            <Building2 class="h-5 w-5" />
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-clay-900">{{ building.name }}</p>
                            <div class="flex items-center gap-3 mt-0.5 text-xs text-clay-500">
                                <span>{{ building.occupied_beds }}/{{ building.capacity }} occupied</span>
                                <span class="text-brand-green-600 font-medium">{{ building.vacant_beds }} vacant</span>
                                <span class="text-amber-600 font-medium">→ {{ building.projected_vacant_beds }} projected vacant</span>
                            </div>
                        </div>
                    </div>
                    <component
                        :is="expandedBuilding === building.id ? ChevronDown : ChevronRight"
                        class="w-4 h-4 text-clay-500 shrink-0"
                    />
                </button>

                <!-- Floors -->
                <div v-if="expandedBuilding === building.id" class="border-t border-clay-100">
                    <div
                        v-for="floor in building.floors"
                        :key="floor.id"
                        class="border-b border-clay-100 last:border-b-0"
                    >
                        <!-- Floor Header -->
                        <button
                            type="button"
                            class="w-full flex items-center justify-between gap-3 px-4 py-3 text-left hover:bg-clay-50 transition-colors"
                            @click="toggleFloor(floor.id)"
                        >
                            <div class="flex items-center gap-2">
                                <Layers class="w-4 h-4 text-clay-400" />
                                <span class="text-sm font-medium text-clay-700">{{ floor.name }}</span>
                                <span class="text-xs text-clay-400">({{ floor.rooms.length }} rooms)</span>
                            </div>
                            <component
                                :is="expandedFloor === floor.id ? ChevronDown : ChevronRight"
                                class="w-3.5 h-3.5 text-clay-400"
                            />
                        </button>

                        <!-- Rooms -->
                        <div v-if="expandedFloor === floor.id" class="px-4 pb-3 space-y-2">
                            <div
                                v-for="room in floor.rooms"
                                :key="room.id"
                                class="rounded-clay-sm border p-3 transition-all duration-200"
                                :class="room.beds_becoming_available > 0
                                    ? 'border-amber-200 bg-amber-50/30'
                                    : 'border-clay-100 bg-white'"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="px-2 py-1 rounded-clay-sm text-xs font-bold"
                                            :class="statusColors[room.status]"
                                        >
                                            {{ room.room_number }}
                                        </span>
                                        <div>
                                            <p class="text-xs font-medium text-clay-700">{{ room.room_type?.replace(/_/g, ' ') }}</p>
                                            <p class="text-[10px] text-clay-500">
                                                {{ room.occupied_beds }}/{{ room.capacity }} occupied
                                                <span v-if="room.beds_becoming_available > 0" class="text-amber-600 font-semibold ml-1">
                                                    → {{ room.projected_vacant_beds }} vacant after checkout
                                                </span>
                                            </p>
                                        </div>
                                    </div>
                                    <span
                                        v-if="room.beds_becoming_available > 0"
                                        class="text-[10px] px-2 py-0.5 rounded-full font-medium"
                                        :class="projectedStatusColors[room.projected_status]"
                                    >
                                        {{ room.projected_status?.replace(/_/g, ' ') }}
                                    </span>
                                </div>

                                <!-- Checkout Details -->
                                <div v-if="room.checkouts?.length" class="mt-2.5 space-y-1.5 border-t border-clay-100 pt-2.5">
                                    <div
                                        v-for="checkout in room.checkouts"
                                        :key="checkout.checkout_request_id"
                                        class="flex items-center gap-2 text-xs"
                                    >
                                        <LogOut class="w-3 h-3 text-amber-500 shrink-0" />
                                        <span class="font-medium text-clay-700 truncate">{{ checkout.resident_name }}</span>
                                        <span v-if="checkout.resident_code" class="text-clay-400 text-[10px]">{{ checkout.resident_code }}</span>
                                        <span class="ml-auto flex items-center gap-1.5 shrink-0">
                                            <span class="text-clay-500">{{ formatDate(checkout.requested_checkout_date) }}</span>
                                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-medium" :class="checkoutStatusColors[checkout.status] || 'clay-badge-gray'">
                                                {{ checkout.status?.replace(/_/g, ' ') }}
                                            </span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <p v-if="!availabilityForecast?.buildings?.length" class="py-8 text-center text-sm text-clay-500 clay-card">
                No building data available.
            </p>
        </section>
    </div>
</template>