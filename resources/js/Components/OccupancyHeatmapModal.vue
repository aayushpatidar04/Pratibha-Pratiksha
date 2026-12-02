<script setup>
import Modal from "@/Components/Modal.vue";
import HeatmapGrid from "@/Components/HeatmapGrid.vue";
import { ref, watch } from "vue";
import { X } from "lucide-vue-next";

const props = defineProps({
    show: Boolean,
    buildingId: [Number, String],
    buildingName: String,
    roomType: String,
});
const emit = defineEmits(["close"]);

const loading = ref(false);
const floors = ref([]);

const load = async () => {
    if (!props.buildingId || !props.roomType) return;
    loading.value = true;
    try {
        const { data } = await window.axios.get(
            "/analytics/occupancy/heatmap",
            {
                params: {
                    building_id: props.buildingId,
                    room_type: props.roomType,
                },
            },
        );
        floors.value = data.floors;
    } finally {
        loading.value = false;
    }
};

watch(
    () => [props.show, props.buildingId, props.roomType],
    ([show]) => {
        if (show) load();
    },
);
</script>

<template>
    <Modal :show="show" @close="emit('close')" maxWidth="lg" :title="`Occupancy Details Of Unit: ${roomType} — ${buildingName}`">
        <div class="overflow-y-auto">
            <HeatmapGrid :floors="floors" :loading="loading" />
        </div>
    </Modal>
</template>