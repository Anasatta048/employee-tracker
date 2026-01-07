<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { 
    UserIcon, 
    CheckCircleIcon, 
    XCircleIcon,
    ClockIcon,
    MagnifyingGlassIcon,
    FunnelIcon,
    ChevronDownIcon
} from '@heroicons/vue/24/outline';
import { ChevronLeftIcon, ChevronRightIcon } from '@heroicons/vue/24/solid';

const page = usePage();
const employees = page.props.employees;
const stats = page.props.stats;

const activeTab = ref('pending');
const searchQuery = ref('');
const processing = ref({});
const flashMessage = ref('');

// Pagination
const currentPage = ref(1);
const itemsPerPage = 10;

// Filter employees based on active tab and search
const filteredEmployees = computed(() => {
    let filtered = Array.isArray(employees[activeTab.value]) ? employees[activeTab.value] : [];
    
    if (searchQuery.value && Array.isArray(filtered)) {
        filtered = filtered.filter(employee => 
            employee.name && employee.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
            employee.email && employee.email.toLowerCase().includes(searchQuery.value.toLowerCase())
        );
    }
    
    return filtered;
});

// Paginated employees
const paginatedEmployees = computed(() => {
    const filtered = filteredEmployees.value;
    if (!Array.isArray(filtered)) return [];
    
    const start = (currentPage.value - 1) * itemsPerPage;
    const end = start + itemsPerPage;
    return filtered.slice(start, end);
});

// Pagination controls
const totalPages = computed(() => {
    const filtered = filteredEmployees.value;
    return Array.isArray(filtered) ? Math.ceil(filtered.length / itemsPerPage) : 0;
});

const changeTab = (tab) => {
    activeTab.value = tab;
    currentPage.value = 1;
};

const handleApprove = (employee) => {
    if (window.confirm(`Are you sure you want to approve ${employee.name}?`)) {
        processing.value[employee.id] = true;
        
        router.post(
            `/admin/employees/${employee.id}/approve`,
            {},
            {
                onSuccess: () => {
                    flashMessage.value = 'Employee approved successfully!';
                    processing.value[employee.id] = false;
                },
                onError: () => {
                    flashMessage.value = 'Error approving employee. Please try again.';
                    processing.value[employee.id] = false;
                },
                preserveState: false,
            }
        );
    }
};

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};

const getStatusBadge = (employee) => {
    if (employee.is_approved) {
        return {
            class: 'bg-green-100 text-green-800',
            icon: CheckCircleIcon,
            text: 'Approved'
        };
    } else {
        return {
            class: 'bg-yellow-100 text-yellow-800',
            icon: ClockIcon,
            text: 'Pending'
        };
    }
};
</script>

<template>
    <Head title="Employee Management" />
    
    <AdminLayout>
        <!-- Header -->
        <div class="px-4 sm:px-6 lg:px-8 py-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Employee Management</h1>
                <p class="mt-2 text-gray-600">Manage employee accounts and approval requests</p>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-blue-500 rounded-md p-3">
                                <UserIcon class="h-6 w-6 text-white" />
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Total Employees</dt>
                                    <dd class="text-lg font-medium text-gray-900">{{ stats.total_employees }}</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-yellow-500 rounded-md p-3">
                                <ClockIcon class="h-6 w-6 text-white" />
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Pending Approval</dt>
                                    <dd class="text-lg font-medium text-gray-900">{{ stats.pending_approval }}</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-5 py-3">
                        <div class="text-sm">
                            <span v-if="stats.pending_approval > 0" class="text-yellow-600 font-medium">
                                {{ stats.pending_approval }} awaiting approval
                            </span>
                            <span v-else class="text-green-600 font-medium">All approved</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-green-500 rounded-md p-3">
                                <CheckCircleIcon class="h-6 w-6 text-white" />
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Approved</dt>
                                    <dd class="text-lg font-medium text-gray-900">{{ stats.approved }}</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Flash Message -->
            <div v-if="flashMessage" class="mb-6">
                <div class="bg-green-50 border border-green-200 rounded-md p-4">
                    <div class="flex">
                        <div class="ml-3">
                            <p class="text-sm text-green-700">{{ flashMessage }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search and Filters -->
            <div class="bg-white shadow rounded-lg mb-6">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                        <!-- Search -->
                        <div class="flex-1 min-w-0">
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <MagnifyingGlassIcon class="h-5 w-5 text-gray-400" />
                                </div>
                                <input
                                    type="text"
                                    class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                    placeholder="Search employees..."
                                    v-model="searchQuery"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="bg-white shadow rounded-lg mb-6">
                <div class="border-b border-gray-200">
                    <nav class="flex -mb-px">
                        <button
                            @click="changeTab('pending')"
                            class="py-4 px-6 border-b-2 font-medium text-sm transition-colors"
                            :class="[
                                activeTab === 'pending'
                                    ? 'border-indigo-500 text-indigo-600'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                            ]"
                        >
                            <span class="flex items-center">
                                Pending Approval
                                <span v-if="stats.pending_approval > 0" class="ml-2 bg-yellow-100 text-yellow-800 px-2 py-0.5 rounded-full text-xs font-medium">
                                    {{ stats.pending_approval }}
                                </span>
                            </span>
                        </button>
                        <button
                            @click="changeTab('approved')"
                            class="py-4 px-6 border-b-2 font-medium text-sm transition-colors ml-8"
                            :class="[
                                activeTab === 'approved'
                                    ? 'border-indigo-500 text-indigo-600'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                            ]"
                        >
                            <span class="flex items-center">
                                Approved
                                <span class="ml-2 bg-green-100 text-green-800 px-2 py-0.5 rounded-full text-xs font-medium">
                                    {{ stats.approved }}
                                </span>
                            </span>
                        </button>
                    </nav>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Employee
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Email
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Registration Date
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Status
                                </th>
                                <th scope="col" class="relative px-6 py-3">
                                    <span class="sr-only">Actions</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-if="paginatedEmployees.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <div class="text-gray-400">
                                        <UserIcon class="mx-auto h-12 w-12 mb-4" />
                                        <h3 class="text-lg font-medium text-gray-900 mb-2">No employees found</h3>
                                        <p class="text-gray-500">
                                            {{ activeTab === 'pending' ? 'No employees awaiting approval.' : 'No approved employees found.' }}
                                        </p>
                                    </div>
                                </td>
                            </tr>
                            <tr v-for="employee in paginatedEmployees" :key="employee.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10">
                                            <div class="h-10 w-10 rounded-full bg-indigo-100 flex items-center justify-center">
                                                <span class="text-indigo-600 font-medium">
                                                    {{ employee.name.charAt(0).toUpperCase() }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">
                                                {{ employee.name }}
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                {{ employee.role }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">{{ employee.email }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-500">{{ formatDate(employee.created_at) }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" :class="getStatusBadge(employee).class">
                                        <component :is="getStatusBadge(employee).icon" class="w-3 h-3 mr-1" />
                                        {{ getStatusBadge(employee).text }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button
                                        v-if="!employee.is_approved"
                                        @click="handleApprove(employee)"
                                        :disabled="processing[employee.id]"
                                        class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-full shadow-sm text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        <span v-if="processing[employee.id]">
                                            <svg class="animate-spin -ml-1 mr-2 h-3 w-3 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                            Approving...
                                        </span>
                                        <span v-else>
                                            <CheckCircleIcon class="w-3 h-3 mr-1" />
                                            Approve
                                        </span>
                                    </button>
                                    <span v-else class="text-gray-400">
                                        <CheckCircleIcon class="w-4 h-4" />
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="totalPages > 1" class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
                    <div class="flex-1 flex justify-between sm:hidden">
                        <button
                            @click="currentPage--"
                            :disabled="currentPage === 1"
                            class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50"
                        >
                            Previous
                        </button>
                        <button
                            @click="currentPage++"
                            :disabled="currentPage === totalPages"
                            class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50"
                        >
                            Next
                        </button>
                    </div>
                    <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm text-gray-700">
                                Showing
                                <span class="font-medium">{{ (currentPage - 1) * itemsPerPage + 1 }}</span>
                                to
                                <span class="font-medium">{{ Math.min(currentPage * itemsPerPage, filteredEmployees.length) }}</span>
                                of
                                <span class="font-medium">{{ filteredEmployees.length }}</span>
                                results
                            </p>
                        </div>
                        <div>
                            <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                                <button
                                    @click="currentPage--"
                                    :disabled="currentPage === 1"
                                    class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50"
                                >
                                    <ChevronLeftIcon class="h-5 w-5" />
                                </button>
                                <button
                                    v-for="page in totalPages"
                                    :key="page"
                                    @click="currentPage = page"
                                    class="relative inline-flex items-center px-4 py-2 border text-sm font-medium"
                                    :class="[
                                        currentPage === page
                                            ? 'z-10 bg-indigo-50 border-indigo-500 text-indigo-600'
                                            : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50'
                                    ]"
                                >
                                    {{ page }}
                                </button>
                                <button
                                    @click="currentPage++"
                                    :disabled="currentPage === totalPages"
                                    class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50"
                                >
                                    <ChevronRightIcon class="h-5 w-5" />
                                </button>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
