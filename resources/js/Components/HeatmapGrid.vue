
<script setup>
import { ref, computed, nextTick, onMounted, onBeforeUnmount } from "vue";

const props = defineProps({
    floors: { type: Array, required: true },
    loading: { type: Boolean, default: false },
    showRoomType: { type: Boolean, default: false },
});

const activeFilter = ref("all");

const statusMeta = {
    occupied: {
        label: "Occupied",
        tile: "bg-rose-700 text-white border-rose-800",
        dot: "bg-rose-700",
        legend: "bg-rose-700",
    },
    partially_filled: {
        label: "Partially Filled",
        tile: "bg-amber-200 text-amber-950 border-amber-400",
        dot: "bg-amber-500",
        legend: "bg-amber-400",
    },
    vacant: {
        label: "Vacant",
        tile: "bg-emerald-200 text-emerald-950 border-emerald-400",
        dot: "bg-emerald-600",
        legend: "bg-emerald-400",
    },
    no_capacity: {
        label: "No Capacity",
        tile: "bg-slate-200 text-slate-700 border-slate-400",
        dot: "bg-slate-500",
        legend: "bg-slate-400",
    },
};

const getStatus = (status) =>
    statusMeta[status] || statusMeta.no_capacity;

const filterOptions = [
    { key: "all", label: "All" },
    { key: "occupied", label: "Occupied" },
    { key: "partially_filled", label: "Partial" },
    { key: "vacant", label: "Vacant" },
    { key: "no_capacity", label: "No Capacity" },
];

const counts = computed(() => {
    const rooms = props.floors.flatMap(f => f.rooms || []);

    return {
        all: rooms.length,
        occupied: rooms.filter(r => r.status === "occupied").length,
        partially_filled: rooms.filter(r => r.status === "partially_filled").length,
        vacant: rooms.filter(r => r.status === "vacant").length,
        no_capacity: rooms.filter(r => r.status === "no_capacity").length,
    };
});

const visibleFloors = computed(() => {
    if (activeFilter.value === "all") return props.floors;

    return props.floors
        .map(floor => ({
            ...floor,
            rooms: (floor.rooms || []).filter(
                room => room.status === activeFilter.value
            ),
        }))
        .filter(floor => floor.rooms.length > 0);
});

// Fixed tooltip: rendered at body level so parent overflow cannot clip it.
const tooltipEl = ref(null);
const tooltip = ref({
    visible: false,
    room: null,
    x: 0,
    y: 0,
});

const showTooltip = async (event, room) => {
    const target = event.currentTarget;
    if (!target) return;

    const rect = target.getBoundingClientRect();

    tooltip.value = {
        visible: true,
        room,
        x: 0,
        y: 0,
    };

    await nextTick();

    if (!tooltipEl.value) return;

    const tipRect = tooltipEl.value.getBoundingClientRect();
    const padding = 8;
    const gap = 7;

    const maxX = window.innerWidth - tipRect.width - padding;

    const x = Math.max(
        padding,
        Math.min(
            rect.left + rect.width / 2 - tipRect.width / 2,
            maxX
        )
    );

    const above = rect.top - tipRect.height - gap;
    const below = rect.bottom + gap;

    let y = above >= padding ? above : below;

    y = Math.max(
        padding,
        Math.min(y, window.innerHeight - tipRect.height - padding)
    );

    tooltip.value.x = x;
    tooltip.value.y = y;
};

const hideTooltip = () => {
    tooltip.value.visible = false;
};

const closeTooltip = () => hideTooltip();

onMounted(() => {
    window.addEventListener("scroll", closeTooltip, true);
    window.addEventListener("resize", closeTooltip);
});

onBeforeUnmount(() => {
    window.removeEventListener("scroll", closeTooltip, true);
    window.removeEventListener("resize", closeTooltip);
});

defineExpose({ statusMeta });
</script>

<template>
    <div class="w-full space-y-3 text-slate-800">

        <!-- Compact heading and filters -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-bold text-slate-900">
                    Room Heat Map
                </h3>

                <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">
                    {{ counts.all }} Rooms
                </span>
            </div>

            <div class="flex flex-wrap gap-1">
                <button
                    v-for="filter in filterOptions"
                    :key="filter.key"
                    type="button"
                    @click="activeFilter = filter.key"
                    class="rounded-md border px-2.5 py-1.5 text-xs font-semibold transition-colors"
                    :class="activeFilter === filter.key
                        ? 'border-blue-700 bg-blue-700 text-white'
                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                >
                    {{ filter.label }}
                    <span class="ml-1 opacity-75">
                        {{ counts[filter.key] }}
                    </span>
                </button>
            </div>
        </div>

        <!-- Heat map legend -->
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-slate-200 pb-2">
            <span class="text-[11px] font-semibold text-slate-500">
                STATUS
            </span>

            <span
                v-for="item in [
                    { key: 'occupied', label: 'Occupied' },
                    { key: 'partially_filled', label: 'Partially Filled' },
                    { key: 'vacant', label: 'Vacant' },
                    { key: 'no_capacity', label: 'No Capacity' }
                ]"
                :key="item.key"
                class="inline-flex items-center gap-1.5 text-xs text-slate-700"
            >
                <span
                    class="h-2.5 w-2.5 rounded-sm"
                    :class="getStatus(item.key).legend"
                ></span>
                {{ item.label }}
            </span>
        </div>

        <!-- Loading -->
        <div
            v-if="loading"
            class="flex items-center justify-center gap-2 py-10 text-sm font-medium text-slate-500"
        >
            <span class="h-4 w-4 animate-spin rounded-full border-2 border-slate-300 border-t-blue-600"></span>
            Loading rooms...
        </div>

        <template v-else>
            <!-- Continuous floor rows: no separate floor cards -->
            <div
                v-for="(floor, index) in visibleFloors"
                :key="floor.floor_number"
                class="grid grid-cols-[68px_minmax(0,1fr)] gap-2 py-2.5"
                :class="index !== visibleFloors.length - 1 ? 'border-b border-slate-200' : ''"
            >
                <!-- Floor label -->
                <div class="flex flex-col justify-center border-r border-slate-200 pr-2">
                    <span class="text-xs font-bold leading-tight text-slate-800">
                        Floor {{ floor.floor_number }}
                    </span>
                    <span class="mt-1 text-[10px] text-slate-500">
                        {{ floor.rooms.length }} rooms
                    </span>
                </div>

                <!-- Compact heat-map cells -->
                <div class="grid grid-cols-[repeat(auto-fill,minmax(66px,1fr))] gap-1.5">

                    <div
                        v-for="room in floor.rooms"
                        :key="room.id"
                        tabindex="0"
                        @mouseenter="showTooltip($event, room)"
                        @mouseleave="hideTooltip"
                        @focus="showTooltip($event, room)"
                        @blur="hideTooltip"
                        class="flex h-[50px] min-w-0 cursor-default flex-col items-center justify-center rounded border px-1 py-1 text-center transition-all hover:z-10 hover:brightness-95 hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                        :class="getStatus(room.status).tile"
                    >
                        <!-- Room number -->
                        <span class="max-w-full truncate text-xs font-extrabold leading-tight">
                            {{ room.room_number }}
                        </span>

                        <!-- Occupancy -->
                        <span class="mt-1 text-[10px] font-semibold leading-none opacity-90">
                            {{ room.occupied_beds }}/{{ room.capacity }}
                        </span>

                    </div>
                </div>
            </div>

            <!-- Empty state -->
            <div
                v-if="!visibleFloors.length"
                class="py-10 text-center"
            >
                <p class="text-sm font-semibold text-slate-700">
                    No rooms found
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    No rooms match the selected filter.
                </p>

                <button
                    type="button"
                    @click="activeFilter = 'all'"
                    class="mt-2 text-xs font-semibold text-blue-700 hover:underline"
                >
                    Show all rooms
                </button>
            </div>
        </template>

        <!-- Tooltip outside floor rows -->
        <Teleport to="body">
            <div
                v-if="tooltip.visible && tooltip.room"
                ref="tooltipEl"
                class="pointer-events-none fixed z-[99999] max-w-[calc(100vw-16px)] rounded-md border border-slate-700 bg-slate-900 px-3 py-2 text-white shadow-xl"
                :style="{
                    left: tooltip.x + 'px',
                    top: tooltip.y + 'px'
                }"
            >
                <div class="flex items-center gap-2">
                    <span
                        class="h-2.5 w-2.5 rounded-full"
                        :class="getStatus(tooltip.room.status).dot"
                    ></span>
                    <span class="text-xs font-bold">
                        {{ getStatus(tooltip.room.status).label }}
                    </span>
                </div>

                <p class="mt-1 text-xs text-slate-200">
                    Room {{ tooltip.room.room_number }}
                </p>

                <p class="mt-1 text-xs text-slate-300">
                    {{ tooltip.room.occupied_beds }} of
                    {{ tooltip.room.capacity }} beds occupied
                </p>

                <p
                    v-if="showRoomType && tooltip.room.room_type"
                    class="mt-1 text-xs text-slate-300"
                >
                    {{ tooltip.room.room_type }}
                </p>
            </div>
        </Teleport>
    </div>
</template>