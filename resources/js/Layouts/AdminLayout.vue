<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { 
    HomeIcon, 
    UserGroupIcon, 
    ChartBarIcon, 
    CogIcon,
    BellIcon,
    UserCircleIcon,
    Bars3Icon,
    XMarkIcon
} from '@heroicons/vue/24/outline';
import Toast from '@/Components/Toast.vue';

const page = usePage();
const auth = page.props.auth;
const sidebarOpen = ref(false);

const user = computed(() => auth?.user);
const isAdmin = computed(() => user.value?.role === 'admin');

const navigation = computed(() => {
    const baseNavigation = [
        { name: 'Dashboard', href: '/dashboard', icon: HomeIcon, current: false },
    ];

    if (isAdmin.value) {
        baseNavigation.push(
            { name: 'Employees', href: '/admin/employees', icon: UserGroupIcon, current: true },
            { name: 'Reports', href: '#', icon: ChartBarIcon, current: false },
            { name: 'Settings', href: '#', icon: CogIcon, current: false }
        );
    }

    return baseNavigation;
});

const currentRoute = computed(() => page.props.ziggy?.location || window.location.pathname);
</script>

<template>
    <Head title="Admin Dashboard" />
    
    <div class="min-h-screen bg-gray-100">
        <!-- Mobile sidebar -->
        <div v-show="sidebarOpen" class="fixed inset-0 flex z-40 md:hidden">
            <div class="fixed inset-0 bg-gray-600 bg-opacity-75" @click="sidebarOpen = false"></div>
            <div class="relative flex-1 flex flex-col max-w-xs w-full bg-white">
                <div class="absolute top-0 right-0 -mr-12 pt-2">
                    <button
                        type="button"
                        class="ml-1 flex items-center justify-center h-10 w-10 rounded-full focus:outline-none focus:ring-2 focus:ring-inset focus:ring-white"
                        @click="sidebarOpen = false"
                    >
                        <XMarkIcon class="h-6 w-6 text-white" />
                    </button>
                </div>
                <Sidebar />
            </div>
        </div>

        <!-- Static sidebar for desktop -->
        <div class="hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0">
            <Sidebar />
        </div>

        <!-- Main content -->
        <div class="md:pl-64 flex flex-col flex-1">
            <!-- Top navbar -->
            <div class="sticky top-0 z-10 flex-shrink-0 flex h-16 bg-white border-b border-gray-200">
                <button
                    type="button"
                    class="px-4 border-r border-gray-200 text-gray-500 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-indigo-500 md:hidden"
                    @click="sidebarOpen = true"
                >
                    <Bars3Icon class="h-6 w-6" />
                </button>
                <div class="flex-1 px-4 flex justify-between">
                    <div class="flex-1 flex">
                        <div class="w-full flex md:ml-0">
                            <!-- Search bar only for admins -->
                            <div v-if="isAdmin" class="relative w-full text-gray-400 focus-within:text-gray-600">
                                <div class="absolute inset-y-0 left-0 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </div>
                                <input
                                    class="block w-full h-full pl-10 pr-3 py-2 border-transparent text-gray-900 placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-0 focus:border-transparent sm:text-sm"
                                    placeholder="Search employees..."
                                    type="search"
                                />
                            </div>
                            <!-- Placeholder for non-admins -->
                            <div v-else class="flex items-center">
                                <span class="text-gray-500 text-sm">Employee Dashboard</span>
                            </div>
                        </div>
                    </div>
                    <div class="ml-4 flex items-center md:ml-6">
                        <!-- Notifications dropdown -->
                        <button class="bg-white p-1 rounded-full text-gray-400 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            <BellIcon class="h-6 w-6" />
                        </button>

                        <!-- Profile dropdown -->
                        <div class="ml-3 relative">
                            <div>
                                <button class="max-w-xs bg-white flex items-center text-sm rounded-full focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    <UserCircleIcon class="h-8 w-8 text-gray-400" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main content area -->
            <main class="flex-1">
                <slot />
            </main>
        </div>
        
        <!-- Toast Notifications -->
        <Toast />
    </div>
</template>

<script>
import Sidebar from './AdminSidebar.vue';

export default {
    components: {
        Sidebar,
        Toast
    }
}
</script>
