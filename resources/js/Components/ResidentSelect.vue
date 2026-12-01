<script setup>
import { computed, ref } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import Badge from '@/Components/Badge.vue';
import { ChevronDown, Search, X } from 'lucide-vue-next';

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    residents: { type: Array, default: () => [] },
    label: { type: String, default: 'Resident' },
    placeholder: { type: String, default: 'Select resident' },
    disabled: { type: Boolean, default: false },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
    showRoomInfo: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue']);

const search = ref('');
const isOpen = ref(false);
let convertTimer = null;

const convertToHindi = () => {
    clearTimeout(convertTimer);

    convertTimer = setTimeout(async () => {
        const textToConvert = search.value;

        if (!textToConvert || !textToConvert.trim()) return;

        try {
            // Split address by comma
            const parts = textToConvert.split(',');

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
                            data[0] === 'SUCCESS' &&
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

            // Join all parts back with comma + space
            search.value = convertedParts.join(', ');
        } catch (error) {
            console.error('Transliteration failed:', error);
        }
    }, 500);
};

const filteredResidents = computed(() => {
    if (!search.value) return props.residents;

    const q = search.value.toLowerCase();

    return props.residents.filter((r) =>
        [
            r.name,
            r.first_name,
            r.last_name,
            r.resident_code,
            r.building_name,
            r.floor_name,
            r.room_name,
            r.bed_name,
            r.active_stay?.room?.floor?.building?.name,
            r.active_stay?.room?.floor?.name,
            r.active_stay?.room?.room_number,
            r.active_stay?.bed?.bed_number,
        ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase()
            .includes(q),
    );
});

const selectedResident = computed(() => {
    return props.residents.find((r) => String(r.id) === String(props.modelValue));
});

const selectedLabel = computed(() => {
    if (!selectedResident.value) return '';
    const r = selectedResident.value;
    
    // Try to get name from various possible fields
    const name = r.name || `${r.first_name || ''} ${r.last_name || ''}`.trim();
    const code = r.resident_code || '';
    
    let label = `${name} (${code}`;
    
    if (props.showRoomInfo) {
        // Try direct properties first (RoomChangeRequests format)
        const building = r.building_name || r.active_stay?.room?.floor?.building?.name;
        const floor = r.floor_name || r.active_stay?.room?.floor?.name;
        const room = r.room_name || r.active_stay?.room?.room_number;
        const bed = r.bed_name || r.active_stay?.bed?.bed_number;
        
        if (building) label += ` - ${building}`;
        if (floor) label += ` - ${floor}`;
        if (room) label += ` - Room ${room}`;
        if (bed) label += ` - Bed ${bed}`;
    }
    
    label += ')';
    return label;
});

const selectResident = (resident) => {
    emit('update:modelValue', resident.id);
    search.value = '';
    isOpen.value = false;
};

const clearSelection = () => {
    emit('update:modelValue', '');
    search.value = '';
    isOpen.value = false;
};

const toggleDropdown = () => {
    if (!props.disabled) {
        isOpen.value = !isOpen.value;
        if (isOpen.value) {
            search.value = '';
        }
    }
};

const closeDropdown = () => {
    isOpen.value = false;
    search.value = '';
};
</script>

<template>
    <div>
        <InputLabel :value="label" />
        
        <div class="relative">
            <!-- Trigger Button -->
            <button
                type="button"
                @click="toggleDropdown"
                :disabled="props.disabled"
                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-left flex items-center justify-between"
                aria-haspopup="listbox"
                :aria-expanded="isOpen"
            >
                <span class="truncate" :class="{ 'text-gray-900': selectedLabel, 'text-gray-400': !selectedLabel }">
                    {{ selectedLabel || placeholder }}
                </span>
                
                <div class="flex items-center gap-2 ml-2 flex-shrink-0">
                    <ChevronDown 
                        class="w-4 h-4 text-gray-500 transition-transform" 
                        :class="{ 'rotate-180': isOpen }" 
                    />
                    <button
                        v-if="props.modelValue && !props.disabled"
                        type="button"
                        @click.stop="clearSelection"
                        class="p-1 rounded hover:bg-gray-100 text-gray-500"
                        aria-label="Clear selection"
                    >
                        <X class="w-3.5 h-3.5" />
                    </button>
                </div>
            </button>

            <!-- Dropdown Panel -->
            <Transition
                enter-active-class="transition ease-out duration-150"
                enter-from-class="opacity-0 scale-y-95"
                enter-to-class="opacity-100 scale-y-100"
                leave-active-class="transition ease-in duration-100"
                leave-from-class="opacity-100 scale-y-100"
                leave-to-class="opacity-0 scale-y-95"
            >
                <div
                    v-show="isOpen"
                    class="absolute z-50 mt-1 w-full bg-white rounded-lg shadow-xl border border-gray-200 max-h-96 flex flex-col"
                    @click.stop
                >
                    <!-- Search Input -->
                    <div class="p-2 border-b border-gray-100 bg-white sticky top-0">
                        <div class="relative">
                            <Search class="absolute left-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Search resident..."
                                class="w-full pl-8 pr-3 py-1.5 rounded-md border-gray-300 text-xs"
                                @keydown.esc="closeDropdown"
                                autofocus
                                @click.stop
                                @input="convertToHindi"
                            />
                        </div>
                    </div>

                    <!-- Resident List -->
                    <div class="overflow-y-auto">
                        <div
                            v-if="filteredResidents.length === 0"
                            class="text-center py-4 text-gray-500 text-sm"
                        >
                            No residents found
                        </div>
                        
                        <div
                            v-else
                            class="divide-y divide-gray-50"
                        >
                            <div
                                v-for="resident in filteredResidents"
                                :key="resident.id"
                                @click="selectResident(resident)"
                                class="p-3 cursor-pointer hover:bg-blue-50 border-b border-gray-50 last:border-0 flex items-center justify-between"
                            >
                                <div>
                                    <p class="font-medium text-gray-900 text-sm">
                                        {{ resident.name || (resident.first_name + ' ' + resident.last_name) }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        Code: {{ resident.resident_code }}
                                        <span v-if="props.showRoomInfo && (resident.building_name || resident.active_stay?.room?.floor?.building?.name)">
                                            | 
                                            {{ resident.building_name || resident.active_stay?.room?.floor?.building?.name || '' }}
                                            - {{ resident.floor_name || resident.active_stay?.room?.floor?.name || '' }}
                                            - Room {{ resident.room_name || resident.active_stay?.room?.room_number || '' }}
                                            <span v-if="resident.bed_name || resident.active_stay?.bed?.bed_number">
                                                ({{ resident.bed_name || resident.active_stay?.bed?.bed_number }})
                                            </span>
                                        </span>
                                    </p>
                                </div>
                                <Badge 
                                    v-if="String(resident.id) === String(props.modelValue)" 
                                    color="blue"
                                    class="text-xs"
                                >
                                    Selected
                                </Badge>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </div>

        <InputError :message="error" class="mt-1" />
    </div>
</template>