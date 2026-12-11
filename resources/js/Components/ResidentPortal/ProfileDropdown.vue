<script setup>
import { router, usePage } from "@inertiajs/vue3";
import { ChevronDown, LogOut, Settings, UserRound } from "lucide-vue-next";
import { computed, onBeforeUnmount, onMounted, ref } from "vue";

const page = usePage();

const resident = computed(() => page.props.auth?.resident ?? null);

const open = ref(false);
const wrapper = ref(null);

const closeWhenOutside = (event) => {
    if (wrapper.value && !wrapper.value.contains(event.target)) {
        open.value = false;
    }
};

const logout = () => {
    open.value = false;
    router.post(route("resident.logout"));
};

onMounted(() => { document.addEventListener("click", closeWhenOutside); });
onBeforeUnmount(() => { document.removeEventListener("click", closeWhenOutside); });
</script>

<template>
    <div ref="wrapper" class="relative">
        <button
            type="button"
            class="flex items-center gap-3 rounded-xl clay-avatar p-1.5 transition-colors"
            @click.stop="open = !open"
        >
            <div
                v-if="resident?.photo_url"
                class="h-9 w-9 rounded-lg bg-cover bg-center ring-2 ring-white shadow-clay-raised-sm"
                :style="{ backgroundImage: `url('/storage/${resident.photo_url}')` }"
            ></div>
            <div v-else class="clay-avatar-brand-blue h-9 w-9 font-bold text-brand-blue-700">
                {{ resident?.first_name?.charAt(0) || "R" }}
            </div>

            <div class="hidden min-w-0 sm:block">
                <p class="max-w-36 truncate text-sm font-semibold text-clay-900">{{ resident?.first_name + " " + resident?.last_name }}</p>
                <p class="truncate text-[10px] text-clay-400">{{ resident?.resident_code }}</p>
            </div>

            <ChevronDown class="h-4 w-4 text-clay-400 transition-transform" :class="open ? 'rotate-180' : ''" />
        </button>

        <Transition
            enter-active-class="transition ease-out duration-150"
            enter-from-class="opacity-0 scale-95 -translate-y-1"
            enter-to-class="opacity-100 scale-100 translate-y-0"
            leave-active-class="transition ease-in duration-100"
            leave-from-class="opacity-100 scale-100 translate-y-0"
            leave-to-class="opacity-0 scale-95 -translate-y-1"
        >
            <div
                v-if="open"
                class="absolute right-0 top-full z-50 mt-2 w-56 clay-dropdown border-clay-200 overflow-hidden"
            >
                <div class="border-b border-clay-100 px-4 py-3">
                    <p class="truncate text-sm font-semibold text-clay-900">{{ resident?.first_name + " " + resident?.last_name }}</p>
                    <p class="truncate text-xs text-clay-500">{{ resident?.email || resident?.phone }}</p>
                </div>

                <div class="p-1.5 divide-y divide-clay-100">
                    <button type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-clay-600 hover:bg-clay-50 hover:text-clay-900 transition-colors">
                        <UserRound class="h-4 w-4" /> My Profile
                    </button>
                    <button type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-clay-600 hover:bg-clay-50 hover:text-clay-900 transition-colors">
                        <Settings class="h-4 w-4" /> Account Settings
                    </button>
                </div>

                <div class="border-t border-clay-100 p-1.5">
                    <button type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 hover:text-red-700 transition-colors" @click="logout">
                        <LogOut class="h-4 w-4" /> Logout
                    </button>
                </div>
            </div>
        </Transition>
    </div>
</template>