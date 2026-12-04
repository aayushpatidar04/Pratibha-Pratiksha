<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import Occupancy from "@/Pages/Analytics/Tabs/Occupancy.vue";
import Leaves from "@/Pages/Analytics/Tabs/Leaves.vue";
import Complaints from "@/Pages/Analytics/Tabs/Complaints.vue";
import AvailabilityForecast from "@/Pages/Analytics/Tabs/AvailabilityForecast.vue";
import { Head } from "@inertiajs/vue3";
import { ref } from "vue";
import { Users, CalendarClock, MessageCircleWarning, BedDouble } from "lucide-vue-next";

defineProps({
    occupancy: Object,
    leaves: Object,
    complaints: Object,
    availabilityForecast: Object,
    buildings: Array,
    filterOptions: Object,
});

const tab = ref("occupancy");
const tabs = [
    { key: "occupancy", label: "Occupancy", icon: Users },
    { key: "leaves", label: "Leaves", icon: CalendarClock },
    { key: "complaints", label: "Complains", icon: MessageCircleWarning },
    { key: "availabilityForecast", label: "Availability Forecast", icon: BedDouble },
];
</script>

<template>
    <Head title="Analytics" />
    <AuthenticatedLayout>
        <template #header>Analytics</template>

        <div class="space-y-5">
            <div
                class="flex gap-2 clay-card p-1.5 rounded-clay-lg w-full overflow-x-auto hide-scrollbar"
            >
                <button
                    v-for="t in tabs"
                    :key="t.key"
                    @click="tab = t.key"
                    class="flex items-center gap-2 px-4 py-2 rounded-clay-lg text-sm font-medium transition whitespace-nowrap flex-shrink-0"
                    :class="
                        tab === t.key
                            ? 'bg-brand-blue-600 text-white'
                            : 'text-clay-600 hover:bg-clay-100'
                    "
                >
                    <component :is="t.icon" class="h-4 w-4" /> {{ t.label }}
                </button>
            </div>

            <Occupancy
                v-if="tab === 'occupancy'"
                :occupancy="occupancy"
                :buildings="buildings"
                :filter-options="filterOptions"
            />
            <Leaves
                v-else-if="tab === 'leaves'"
                :leaves="leaves"
                :buildings="buildings"
            />
            <Complaints
                v-else-if="tab === 'complaints'"
                :complaints="complaints"
                :buildings="buildings"
            />
            <AvailabilityForecast
                v-else
                :availability-forecast="availabilityForecast"
                :buildings="buildings"
            />
        </div>
    </AuthenticatedLayout>
</template>
