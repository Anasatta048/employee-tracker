<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import {
    ClockIcon,
    UserGroupIcon,
    DocumentTextIcon,
    CalendarIcon,
    PlayIcon,
    PauseCircleIcon,
    DocumentArrowDownIcon,
    TableCellsIcon
} from '@heroicons/vue/24/outline';

const page = usePage();
const auth = page.props.auth;
const employees = page.props.employees;

// Form data
const selectedDate = ref(new Date().toISOString().split('T')[0]);

// Report data
const attendance = ref(null);
const loading = ref(false);
const showDetailsModal = ref(false);
const selectedEmployee = ref(null);

// Methods
const generateReport = async () => {
    if (!selectedDate.value) return;

    loading.value = true;
    try {
        const response = await fetch('/admin/daily-attendance', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            },
            body: JSON.stringify({
                date: selectedDate.value,
            }),
        });

        if (!response.ok) {
            throw new Error('Failed to generate report');
        }

        attendance.value = await response.json();
    } catch (error) {
        console.error('Error generating report:', error);
        alert('Failed to generate report');
    } finally {
        loading.value = false;
    }
};

const exportExcel = async () => {
    if (!selectedDate.value) return;

    try {
        // Trigger CSV download directly from the backend
        const link = document.createElement('a');
        link.href = `/admin/daily-attendance/export/${selectedDate.value}`;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    } catch (error) {
        console.error('Error exporting:', error);
        alert('Failed to export data');
    }
};

const exportPDF = async () => {
    if (!attendance.value) return;

    try {
        // For now, we'll create a simple HTML table and print it
        // In a real application, you'd use a PDF library like jsPDF or server-side PDF generation
        const printWindow = window.open('', '_blank');
                const htmlContent = `
            <html>
            <head>
                <title>Daily Attendance Report - ${selectedDate.value}</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    h1 { color: #333; text-align: center; }
                    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }
                    th { background-color: #f2f2f2; font-weight: bold; }
                    tr:nth-child(even) { background-color: #f9f9f9; }
                    .working { color: green; font-weight: bold; }
                    .not-working { color: red; }
                    .ahead { color: green; font-weight: bold; }
                    .behind { color: red; font-weight: bold; }
                </style>
            </head>
            <body>
                <h1>Daily Attendance Report</h1>
                <p><strong>Date:</strong> ${selectedDate.value}</p>
                <table>
                    <thead>
                        <tr>
                            <th>Employee Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Day Type</th>
                            <th>Clock In</th>
                            <th>Clock Out</th>
                            <th>Work Time</th>
                            <th>Break Time</th>
                            <th>Total Hours</th>
                            <th>Target</th>
                            <th>Difference</th>
                            <th>Status</th>
                            <th>Current State</th>
                            <th>Working</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${attendance.value.attendance.map(emp => `
                            <tr>
                                <td>${emp.employee_name}</td>
                                <td>${emp.employee_email}</td>
                                <td>${emp.employee_role || 'N/A'}</td>
                                <td>${emp.is_weekday ? 'Weekday' : 'Weekend'}</td>
                                <td>${emp.clock_in_time || 'N/A'}</td>
                                <td>${emp.clock_out_time || 'N/A'}</td>
                                <td>${emp.work_time_formatted}</td>
                                <td>${emp.break_time_formatted}</td>
                                <td>${emp.total_hours}h</td>
                                <td>${emp.target_hours}h</td>
                                <td class="${emp.difference < 0 ? 'behind' : 'ahead'}">${emp.difference > 0 ? '+' : ''}${emp.difference}h</td>
                                <td class="${emp.status === 'ahead' ? 'ahead' : 'behind'}">${emp.status === 'ahead' ? 'Ahead' : 'Behind'}</td>
                                <td>${emp.current_state}</td>
                                <td class="${emp.is_working ? 'working' : 'not-working'}">${emp.is_working ? 'Working' : 'Not Working'}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </body>
            </html>
        `;

        printWindow.document.write(htmlContent);
        printWindow.document.close();
        printWindow.print();
    } catch (error) {
        console.error('Error generating PDF:', error);
        alert('Failed to generate PDF');
    }
};

const getStateColor = (state) => {
    switch (state) {
        case 'WORKING': return 'text-green-600';
        case 'ON_BREAK': return 'text-yellow-600';
        case 'CLOCKED_OUT': return 'text-gray-600';
        default: return 'text-red-600';
    }
};

const getStateBg = (state) => {
    switch (state) {
        case 'WORKING': return 'bg-green-100';
        case 'ON_BREAK': return 'bg-yellow-100';
        case 'CLOCKED_OUT': return 'bg-gray-100';
        default: return 'bg-red-100';
    }
};

const closeDetailsModal = () => {
    showDetailsModal.value = false;
    selectedEmployee.value = null;
};

const openDetailsModal = (employee) => {
    selectedEmployee.value = employee;
    showDetailsModal.value = true;
};
</script>

<template>
    <Head title="Daily Attendance Sheet" />

    <AdminLayout>
        <!-- Header -->
        <div class="px-4 sm:px-6 lg:px-8 py-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Daily Attendance Sheet</h1>
                <p class="mt-2 text-gray-600">View and export daily attendance for all employees.</p>
            </div>

            <!-- Date Selection -->
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Select Date</h3>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div>
                            <label for="date" class="block text-sm font-medium text-gray-700">Date</label>
                            <input
                                v-model="selectedDate"
                                type="date"
                                id="date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                            />
                        </div>

                        <div class="flex items-end">
                            <button
                                @click="generateReport"
                                :disabled="loading || !selectedDate"
                                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
                            >
                                <TableCellsIcon class="h-4 w-4 mr-2" />
                                {{ loading ? 'Generating...' : 'Generate Report' }}
                            </button>
                        </div>

                        <div v-if="attendance" class="flex items-end space-x-2">
                            <button
                                @click="exportExcel"
                                class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                            >
                                <DocumentArrowDownIcon class="h-4 w-4 mr-2" />
                                Export Excel
                            </button>

                            <button
                                @click="exportPDF"
                                class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                            >
                                <DocumentTextIcon class="h-4 w-4 mr-2" />
                                Export PDF
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attendance Table -->
            <div v-if="attendance" class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">
                        Daily Attendance - {{ attendance.date }}
                    </h3>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Day Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Clock In</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Clock Out</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Hours</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Target</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Difference</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="employee in attendance.attendance" :key="employee.employee_id">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center space-x-2">
                                            <div>
                                                <div class="text-sm font-medium text-gray-900">{{ employee.employee_name }}</div>
                                                <div class="text-sm text-gray-500">{{ employee.employee_email }}</div>
                                            </div>
                                            <span v-if="employee.employee_role === 'admin'" 
                                                  class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                                Admin
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ employee.is_weekday ? 'Weekday' : 'Weekend' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ employee.clock_in_time || 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ employee.clock_out_time || 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ employee.total_hours }}h
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ employee.target_hours }}h
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm" :class="employee.difference < 0 ? 'text-red-600' : 'text-green-600'">
                                        {{ employee.difference > 0 ? '+' : '' }}{{ employee.difference }}h
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="[
                                            'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                            employee.status === 'ahead' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                        ]">
                                            {{ employee.status === 'ahead' ? 'Ahead' : 'Behind' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button
                                            @click="openDetailsModal(employee)"
                                            class="text-indigo-600 hover:text-indigo-900 inline-flex items-center"
                                        >
                                            <EyeIcon class="h-4 w-4 mr-1" />
                                            View
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Details Modal -->
        <div v-if="showDetailsModal" class="fixed z-10 inset-0 overflow-y-auto">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                    <div class="absolute inset-0 bg-gray-500 opacity-75" @click="closeDetailsModal"></div>
                </div>

                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mt-3 text-center sm:mt-0 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4" id="modal-title">
                                    Employee Details - {{ selectedEmployee?.employee_name }}
                                </h3>

                                <div v-if="selectedEmployee" class="space-y-4">
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Email</label>
                                            <p class="mt-1 text-sm text-gray-900">{{ selectedEmployee.employee_email }}</p>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Day Type</label>
                                            <p class="mt-1 text-sm text-gray-900">{{ selectedEmployee.is_weekday ? 'Weekday' : 'Weekend' }}</p>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Work Time</label>
                                            <p class="mt-1 text-sm text-gray-900">{{ selectedEmployee.work_time_formatted }}</p>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Break Time</label>
                                            <p class="mt-1 text-sm text-gray-900">{{ selectedEmployee.break_time_formatted }}</p>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Current State</label>
                                            <p class="mt-1">
                                                <span :class="[
                                                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                                    getStateBg(selectedEmployee.current_state)
                                                ]">
                                                    {{ selectedEmployee.current_state }}
                                                </span>
                                            </p>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Working Status</label>
                                            <p class="mt-1">
                                                <span :class="[
                                                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                                    selectedEmployee.is_working ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                                ]">
                                                    {{ selectedEmployee.is_working ? 'Working' : 'Not Working' }}
                                                </span>
                                            </p>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Sessions</label>
                                            <p class="mt-1 text-sm text-gray-900">{{ selectedEmployee.sessions_count }}</p>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Date</label>
                                            <p class="mt-1 text-sm text-gray-900">{{ selectedEmployee.date }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button
                            type="button"
                            class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm"
                            @click="closeDetailsModal"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>