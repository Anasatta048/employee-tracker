<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { 
    ClockIcon,
    UserGroupIcon,
    ChartBarIcon,
    CalendarIcon,
    PlayIcon,
    PauseCircleIcon,
    DocumentTextIcon,
    ArrowRightOnRectangleIcon,
    BeakerIcon,
    CheckCircleIcon,
    XCircleIcon,
    EyeIcon,
    CheckIcon,
    XMarkIcon
} from '@heroicons/vue/24/outline';

const page = usePage();
const auth = page.props.auth;
const employees = page.props.employees;

// Form data
const selectedEmployee = ref('');
const dateFrom = ref('');
const dateTo = ref('');

// Report data
const report = ref(null);
const loading = ref(false);
const showHistoryModal = ref(false);
const employeeHistory = ref(null);
const historyLoading = ref(false);

// Methods
const generateReport = async () => {
    if (!selectedEmployee.value || !dateFrom.value || !dateTo.value) return;
    
    loading.value = true;
    try {
        const response = await fetch('/admin/employee-report', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            },
            body: JSON.stringify({
                user_id: selectedEmployee.value,
                date_from: dateFrom.value,
                date_to: dateTo.value,
            }),
        });
        
        if (!response.ok) {
            throw new Error('Failed to generate report');
        }
        
        report.value = await response.json();
    } catch (error) {
        console.error('Error generating report:', error);
        alert('Failed to generate report');
    } finally {
        loading.value = false;
    }
};

const viewEmployeeHistory = async (userId) => {
    historyLoading.value = true;
    showHistoryModal.value = true;
    
    try {
        const response = await fetch(`/admin/employee-history/${userId}`);
        
        if (!response.ok) {
            throw new Error('Failed to fetch employee history');
        }
        
        employeeHistory.value = await response.json();
    } catch (error) {
        console.error('Error fetching employee history:', error);
        alert('Failed to fetch employee history');
    } finally {
        historyLoading.value = false;
    }
};

const closeHistoryModal = () => {
    showHistoryModal.value = false;
    employeeHistory.value = null;
};

const getStatusIcon = (status) => {
    return status === 'ahead' ? CheckIcon : XMarkIcon;
};

const getStatusColor = (status) => {
    return status === 'ahead' ? 'text-green-600' : 'text-red-600';
};

const getStatusBg = (status) => {
    return status === 'ahead' ? 'bg-green-100' : 'bg-red-100';
};
</script>

<template>
    <Head title="Employee Reports" />
    
    <AdminLayout>
        <!-- Header -->
        <div class="px-4 sm:px-6 lg:px-8 py-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Employee Reports</h1>
                <p class="mt-2 text-gray-600">Monitor employee time tracking and weekly hour targets.</p>
            </div>

            <!-- Filters -->
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Generate Employee Report</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div>
                            <label for="employee" class="block text-sm font-medium text-gray-700">Employee</label>
                            <select
                                v-model="selectedEmployee"
                                id="employee"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                            >
                                <option value="">Select Employee</option>
                                <option v-for="employee in employees" :key="employee.id" :value="employee.id">
                                    {{ employee.name }} ({{ employee.email }}){{ employee.role === 'admin' ? ' - Admin' : '' }}
                                </option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="date_from" class="block text-sm font-medium text-gray-700">From Date</label>
                            <input
                                v-model="dateFrom"
                                type="date"
                                id="date_from"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                            />
                        </div>
                        
                        <div>
                            <label for="date_to" class="block text-sm font-medium text-gray-700">To Date</label>
                            <input
                                v-model="dateTo"
                                type="date"
                                id="date_to"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                            />
                        </div>
                        
                        <div class="flex items-end">
                            <button
                                @click="generateReport"
                                :disabled="loading || !selectedEmployee || !dateFrom || !dateTo"
                                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
                            >
                                <ChartBarIcon class="h-4 w-4 mr-2" />
                                {{ loading ? 'Generating...' : 'Generate Report' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Report Results -->
            <div v-if="report" class="space-y-8">
                <!-- Summary -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-6">Report Summary</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="bg-blue-50 rounded-lg p-6">
                                <div class="flex items-center">
                                    <ClockIcon class="h-8 w-8 text-blue-600" />
                                    <div class="ml-4">
                                        <h4 class="text-sm font-medium text-blue-900">Total Work Time</h4>
                                        <p class="text-2xl font-bold text-blue-600">{{ report.formatted_total_work_time }}</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-yellow-50 rounded-lg p-6">
                                <div class="flex items-center">
                                    <BeakerIcon class="h-8 w-8 text-yellow-600" />
                                    <div class="ml-4">
                                        <h4 class="text-sm font-medium text-yellow-900">Total Break Time</h4>
                                        <p class="text-2xl font-bold text-yellow-600">{{ report.formatted_total_break_time }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Breakdown -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-6">
                            {{ report.is_short_range ? 'Daily Performance (Target: 8 hours on weekdays)' : 'Weekly Performance (Target: 8 hours/day, Mon-Fri)' }}
                        </h3>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            {{ report.is_short_range ? 'Date' : 'Week' }}
                                        </th>
                                        <th v-if="!report.is_short_range" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Working Days</th>
                                        <th v-if="report.is_short_range" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Day Type</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hours Worked</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Target</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Difference</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sessions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <!-- Daily Report (for short ranges) -->
                                    <tr v-if="report.is_short_range" v-for="day in report.days" :key="day.date">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            {{ day.date }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ day.is_weekday ? 'Weekday' : 'Weekend' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ day.day_hours }}h</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ day.target_hours }}h</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span :class="[
                                                'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                                getStatusBg(day.status)
                                            ]">
                                                <component :is="getStatusIcon(day.status)" class="h-4 w-4 mr-1" />
                                                {{ day.status === 'ahead' ? 'Ahead' : 'Behind' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm" :class="getStatusColor(day.status)">
                                            {{ day.difference }}h {{ day.status === 'ahead' ? 'over' : 'short' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ day.sessions }}</td>
                                    </tr>
                                    
                                    <!-- Weekly Report -->
                                    <tr v-else v-for="week in report.weeks" :key="week.week_start">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            {{ week.week_start }} - {{ week.week_end }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ week.working_days }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ week.week_hours }}h</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ week.target_hours }}h</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span :class="[
                                                'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                                getStatusBg(week.status)
                                            ]">
                                                <component :is="getStatusIcon(week.status)" class="h-4 w-4 mr-1" />
                                                {{ week.status === 'ahead' ? 'Ahead' : 'Behind' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm" :class="getStatusColor(week.status)">
                                            {{ week.difference }}h {{ week.status === 'ahead' ? 'over' : 'short' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ week.sessions }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- View History Button -->
                <div class="flex justify-center">
                    <button
                        @click="viewEmployeeHistory(selectedEmployee)"
                        class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                    >
                        <EyeIcon class="h-4 w-4 mr-2" />
                        View Full History
                    </button>
                </div>
            </div>
        </div>

        <!-- History Modal -->
        <div v-if="showHistoryModal" class="fixed z-10 inset-0 overflow-y-auto">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                    <div class="absolute inset-0 bg-gray-500 opacity-75" @click="closeHistoryModal"></div>
                </div>

                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-6xl sm:w-full">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mt-3 text-center sm:mt-0 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4" id="modal-title">
                                    Time Tracking History - {{ employeeHistory?.employee?.name }}
                                    <span v-if="employeeHistory?.employee?.role === 'admin'" 
                                          class="ml-2 inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                        Admin
                                    </span>
                                </h3>
                                
                                <div v-if="historyLoading" class="text-center py-8">
                                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600 mx-auto"></div>
                                    <p class="mt-2 text-sm text-gray-500">Loading history...</p>
                                </div>
                                
                                <div v-else-if="employeeHistory?.time_logs?.length" class="max-h-96 overflow-y-auto space-y-4">
                                    <div v-for="log in employeeHistory.time_logs.slice(0, 20)" :key="log.id" class="border border-gray-200 rounded-lg p-4">
                                        <div class="flex justify-between items-start mb-2">
                                            <div>
                                                <h4 class="text-sm font-medium text-gray-900">
                                                    {{ log.date }} - Session {{ log.id }}
                                                </h4>
                                                <p class="text-sm text-gray-500">
                                                    {{ log.clock_in_time }} - {{ log.clock_out_time || 'Active' }}
                                                </p>
                                            </div>
                                            <span :class="{
                                                'bg-green-100 text-green-800': log.state === 'CLOCKED_OUT',
                                                'bg-blue-100 text-blue-800': log.state === 'WORKING',
                                                'bg-yellow-100 text-yellow-800': log.state === 'ON_BREAK'
                                            }" class="px-2 py-1 text-xs rounded-full">
                                                {{ log.state }}
                                            </span>
                                        </div>
                                        
                                        <div class="grid grid-cols-2 gap-4 mb-4">
                                            <div>
                                                <p class="text-sm text-gray-500">Work Time</p>
                                                <p class="text-lg font-semibold">{{ log.formatted_work_time }}</p>
                                            </div>
                                            <div>
                                                <p class="text-sm text-gray-500">Break Time</p>
                                                <p class="text-lg font-semibold">{{ log.formatted_break_time }}</p>
                                            </div>
                                        </div>
                                        
                                        <div v-if="log.breaks.length" class="border-t pt-4">
                                            <h5 class="text-sm font-medium text-gray-900 mb-2">Breaks</h5>
                                            <div class="space-y-2">
                                                <div v-for="breakItem in log.breaks" :key="breakItem.id" class="flex justify-between items-center text-sm">
                                                    <span>{{ breakItem.break_type_label }}</span>
                                                    <span>{{ breakItem.formatted_duration }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div v-if="log.notes" class="border-t pt-4 mt-4">
                                            <p class="text-sm text-gray-500">Notes: {{ log.notes }}</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div v-else class="text-center py-8">
                                    <p class="text-sm text-gray-500">No time logs found for this employee.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button
                            @click="closeHistoryModal"
                            type="button"
                            class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>