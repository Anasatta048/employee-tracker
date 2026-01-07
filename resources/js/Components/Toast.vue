<script setup>
import { ref, watch, onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { XCircleIcon, CheckCircleIcon, ExclamationTriangleIcon } from '@heroicons/vue/24/outline';

const page = usePage();
const show = ref(false);
const message = ref('');
const type = ref('success');

const icons = {
    success: CheckCircleIcon,
    error: XCircleIcon,
    warning: ExclamationTriangleIcon,
};

const colors = {
    success: 'bg-green-50 border-green-200 text-green-800',
    error: 'bg-red-50 border-red-200 text-red-800',
    warning: 'bg-yellow-50 border-yellow-200 text-yellow-800',
};

const iconColors = {
    success: 'text-green-400',
    error: 'text-red-400',
    warning: 'text-yellow-400',
};

onMounted(() => {
    checkForMessages();
});

watch(() => page.props.flash, (flash) => {
    if (flash?.success || flash?.error) {
        message.value = flash.success || flash.error;
        type.value = flash.success ? 'success' : 'error';
        show.value = true;
        
        // Auto hide after 5 seconds
        setTimeout(() => {
            show.value = false;
        }, 5000);
    }
}, { immediate: true });

const checkForMessages = () => {
    const flash = page.props.flash;
    if (flash?.success || flash?.error) {
        message.value = flash.success || flash.error;
        type.value = flash.success ? 'success' : 'error';
        show.value = true;
        
        setTimeout(() => {
            show.value = false;
        }, 5000);
    }
};

const hide = () => {
    show.value = false;
};
</script>

<template>
    <Transition
        enter-active-class="transform ease-out duration-300 transition"
        enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
        enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
        leave-active-class="transition ease-in duration-100"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="show"
            class="fixed z-50 top-4 right-4 max-w-sm w-full bg-white shadow-lg rounded-lg pointer-events-auto ring-1 ring-black ring-opacity-5 overflow-hidden"
        >
            <div class="p-4" :class="colors[type]">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <component :is="icons[type]" class="h-6 w-6" :class="iconColors[type]" />
                    </div>
                    <div class="ml-3 w-0 flex-1 pt-0.5">
                        <p class="text-sm font-medium">
                            {{ message }}
                        </p>
                    </div>
                    <div class="ml-4 flex-shrink-0 flex">
                        <button
                            @click="hide"
                            class="bg-white rounded-md inline-flex text-gray-400 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                        >
                            <span class="sr-only">Close</span>
                            <XCircleIcon class="h-5 w-5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>
