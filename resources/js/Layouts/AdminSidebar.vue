<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { 
    HomeIcon, 
    UserGroupIcon, 
    ChartBarIcon, 
    CogIcon,
    ClockIcon,
    CalendarIcon
} from '@heroicons/vue/24/outline';

const page = usePage();
const user = page.props.auth?.user;

// Navigation based on user role
const navigation = computed(() => {
    const baseNavigation = [
        { name: 'Dashboard', href: '/dashboard', icon: HomeIcon },
    ];

    if (user?.role === 'admin') {
        baseNavigation.push(
            { name: 'Employees', href: '/admin/employees', icon: UserGroupIcon },
            { name: 'Reports', href: '/admin/reports', icon: ChartBarIcon },
            { name: 'Daily Sheet', href: '/admin/daily-sheet', icon: ClockIcon }
        );
    } else {
        baseNavigation.push(
            { name: 'My Time', href: '/my-time', icon: ClockIcon },
            { name: 'Profile', href: '/profile', icon: CogIcon }
        );
    }

    return baseNavigation;
});

const currentRoute = computed(() => page.props.ziggy?.location || window.location.pathname);
</script>

<template>
    <div class="flex-1 flex flex-col min-h-0 bg-indigo-800">
        <!-- Logo -->
        <div class="flex-1">
            <div class="flex items-center h-16 flex-shrink-0 px-4 bg-indigo-900">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="h-8 w-8 bg-indigo-600 rounded-lg flex items-center justify-center">
                            <span class="text-white font-bold text-lg">ET</span>
                        </div>
                    </div>
                    <div class="ml-3">
                        <h1 class="text-white text-lg font-semibold">Employee Tracker</h1>
                        <p class="text-indigo-300 text-xs">
                            {{ user?.role === 'admin' ? 'Admin Panel' : 'Employee Portal' }}
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Navigation -->
            <nav class="mt-5 px-2 space-y-1">
                <Link
                    v-for="item in navigation"
                    :key="item.name"
                    :href="item.href"
                    class="group flex items-center px-2 py-2 text-sm font-medium rounded-md transition-colors"
                    :class="[
                        currentRoute === item.href
                            ? 'bg-indigo-900 text-white'
                            : 'text-indigo-100 hover:bg-indigo-700 hover:text-white'
                    ]"
                >
                    <component
                        :is="item.icon"
                        class="mr-3 h-5 w-5 flex-shrink-0"
                        :class="[
                            currentRoute === item.href
                                ? 'text-indigo-300'
                                : 'text-indigo-400 group-hover:text-indigo-300'
                        ]"
                    />
                    {{ item.name }}
                </Link>
            </nav>
        </div>

        <!-- User info at bottom -->
        <div class="flex-shrink-0 flex border-t border-indigo-700 p-4">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="h-8 w-8 bg-indigo-600 rounded-full flex items-center justify-center">
                        <span class="text-white font-medium text-sm">
                            {{ page.props.auth?.user?.name?.charAt(0)?.toUpperCase() }}
                        </span>
                    </div>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium text-white">{{ page.props.auth?.user?.name }}</p>
                    <p class="text-xs text-indigo-300">
                        {{ page.props.auth?.user?.role === 'admin' ? 'Administrator' : 'Employee' }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
