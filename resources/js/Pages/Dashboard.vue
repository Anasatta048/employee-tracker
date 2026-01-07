<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted } from 'vue';
import axios from 'axios';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { 
    ClockIcon,
    PlayIcon,
    PauseCircleIcon,
    DocumentTextIcon,
    ArrowRightOnRectangleIcon,
    BeakerIcon,
    CheckCircleIcon,
    XCircleIcon,
    LightBulbIcon,
    ChartBarIcon,
    FireIcon,
    ExclamationTriangleIcon,
    InformationCircleIcon
} from '@heroicons/vue/24/outline';
import { useTimeTracking } from '@/Composables/useTimeTracking';

const page = usePage();
const auth = page.props.auth;

// Time tracking
const {
    timeStatus,
    elapsedTime,
    isWorking,
    isOnBreak,
    isClockedOut,
    canClockIn,
    canClockOut,
    canStartBreak,
    canEndBreak,
    formattedWorkTime,
    formattedBreakTime,
    formattedCurrentTime,
    clockIn,
    clockOut,
    startBreak,
    endBreak,
} = useTimeTracking();

// UI state
const processing = ref(false);
const showToast = ref(false);
const toastMessage = ref('');
const toastType = ref('success');
const showHistoryModal = ref(false);

// Daily insights data
const dailyInsights = ref(null);
const insightsLoading = ref(true);
const insightsError = ref(null);

const quickActions = computed(() => [
    {
        name: 'Clock In',
        description: isWorking.value ? 'Start new work session' : 'Start your work day',
        icon: PlayIcon,
        color: 'green',
        href: '#',
        action: 'clockIn',
        show: canClockIn.value
    },
    {
        name: 'Take Break',
        description: 'Start a break',
        icon: BeakerIcon,
        color: 'yellow',
        href: '#',
        action: 'startBreak',
        show: canStartBreak.value
    },
    {
        name: 'End Break',
        description: 'Return to work',
        icon: PlayIcon,
        color: 'blue',
        href: '#',
        action: 'endBreak',
        show: canEndBreak.value
    },
    {
        name: 'Clock Out',
        description: 'End your work day',
        icon: ArrowRightOnRectangleIcon,
        color: 'red',
        href: '#',
        action: 'clockOut',
        show: canClockOut.value
    }
].filter(action => action.show));

const todaysHours = computed(() => {
    const totalSeconds = elapsedTime.value;
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    return { hours, minutes, hasData: totalSeconds > 0 };
});

// Fetch daily insights
const fetchDailyInsights = async () => {
    try {
        insightsLoading.value = true;
        insightsError.value = null;
        console.log('Fetching daily insights...');
        const response = await axios.get('/employee/daily-insights');
        console.log('Daily insights response:', response.data);
        dailyInsights.value = response.data;
    } catch (error) {
        console.error('Failed to fetch daily insights:', error);
        console.error('Error response:', error.response?.data);
        console.error('Error status:', error.response?.status);
        insightsError.value = error.response?.data?.message || 'Unable to load insights';
        dailyInsights.value = null;
    } finally {
        insightsLoading.value = false;
    }
};

// Load insights on component mount
onMounted(() => {
    fetchDailyInsights();
    
    // Debug: Check if data exists (can be removed later)
    axios.get('/debug-insights').then(response => {
        console.log('Debug data:', response.data);
    }).catch(error => {
        console.error('Debug error:', error);
    });
});

// Insight type helpers
const getInsightIcon = (type) => {
    const icons = {
        warning: ExclamationTriangleIcon,
        tip: LightBulbIcon,
        positive: CheckCircleIcon
    };
    return icons[type] || LightBulbIcon;
};

const getInsightColor = (type) => {
    const colors = {
        warning: 'text-yellow-600 bg-yellow-50 border-yellow-200',
        tip: 'text-blue-600 bg-blue-50 border-blue-200',
        positive: 'text-green-600 bg-green-50 border-green-200'
    };
    return colors[type] || colors.tip;
};

const getInsightEmoji = (type) => {
    const emojis = {
        warning: '🟡',
        tip: '🔵',
        positive: '🟢'
    };
    return emojis[type] || '🔵';
};

// Work balance indicator
const getWorkBalanceIndicator = computed(() => {
    if (!dailyInsights.value?.behavior_flags) return null;
    
    const flags = dailyInsights.value.behavior_flags;
    
    if (flags.balanced_day) {
        return {
            icon: CheckCircleIcon,
            text: 'Well balanced day',
            color: 'text-green-600 bg-green-50 border-green-200',
            emoji: '✅'
        };
    }
    
    if (flags.burnout_risk) {
        return {
            icon: FireIcon,
            text: 'High intensity detected',
            color: 'text-orange-600 bg-orange-50 border-orange-200',
            emoji: '⚠️'
        };
    }
    
    if (flags.too_many_short_sessions) {
        return {
            icon: InformationCircleIcon,
            text: 'Frequent context switching',
            color: 'text-blue-600 bg-blue-50 border-blue-200',
            emoji: 'ℹ️'
        };
    }
    
    return {
        icon: ChartBarIcon,
        text: 'Analyzing work patterns',
        color: 'text-gray-600 bg-gray-50 border-gray-200',
        emoji: '📊'
    };
});

// Format time for display
const formatTime = (timeString) => {
    if (!timeString) return '';
    const [hours, minutes] = timeString.split(':');
    const hour = parseInt(hours);
    const minute = parseInt(minutes);
    const period = hour >= 12 ? 'PM' : 'AM';
    const displayHour = hour > 12 ? hour - 12 : (hour === 0 ? 12 : hour);
    return `${displayHour}:${minute.toString().padStart(2, '0')} ${period}`;
};

const getColorClasses = (color) => {
    const colors = {
        green: 'bg-green-100 text-green-600 hover:bg-green-200',
        yellow: 'bg-yellow-100 text-yellow-600 hover:bg-yellow-200',
        blue: 'bg-blue-100 text-blue-600 hover:bg-blue-200',
        red: 'bg-red-100 text-red-600 hover:bg-red-200'
    };
    return colors[color] || colors.blue;
};

const handleAction = async (action) => {
    processing.value = true;
    
    try {
        let result;
        
        switch (action) {
            case 'clockIn':
                result = await clockIn();
                break;
            case 'clockOut':
                result = await clockOut();
                break;
            case 'startBreak':
                result = await startBreak();
                break;
            case 'endBreak':
                result = await endBreak();
                break;
        }
        
        if (result.success) {
            toastMessage.value = result.message;
            toastType.value = 'success';
        } else {
            toastMessage.value = result.message;
            toastType.value = 'error';
        }
        
        showToast.value = true;
        
        // Hide toast after 3 seconds
        setTimeout(() => {
            showToast.value = false;
        }, 3000);
        
    } catch (error) {
        toastMessage.value = 'An unexpected error occurred';
        toastType.value = 'error';
        showToast.value = true;
        
        setTimeout(() => {
            showToast.value = false;
        }, 3000);
    } finally {
        processing.value = false;
    }
};

const getStatusBadge = () => {
    if (isWorking.value) {
        return {
            text: 'Working',
            class: 'bg-green-100 text-green-800',
            icon: PlayIcon,
            iconBg: 'bg-green-100',
            iconColor: 'text-green-600'
        };
    } else if (isOnBreak.value) {
        return {
            text: 'On Break',
            class: 'bg-yellow-100 text-yellow-800',
            icon: BeakerIcon,
            iconBg: 'bg-yellow-100',
            iconColor: 'text-yellow-600'
        };
    } else {
        return {
            text: 'Not Clocked In',
            class: 'bg-gray-100 text-gray-800',
            icon: ClockIcon,
            iconBg: 'bg-gray-100',
            iconColor: 'text-gray-600'
        };
    }
};
</script>

<template>
    <Head title="Dashboard" />
    
    <AdminLayout>
        <!-- Header -->
        <div class="px-4 sm:px-6 lg:px-8 py-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Your Work Dashboard</h1>
                <p class="mt-2 text-gray-600">Here's how you work best — protect that.</p>
            </div>

            <!-- Today's Insights Card -->
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-medium text-gray-900 flex items-center">
                        <LightBulbIcon class="h-5 w-5 mr-2 text-indigo-600" />
                        Today's Insights
                    </h2>
                </div>
                <div class="p-6">
                    <!-- Loading State -->
                    <div v-if="insightsLoading" class="text-center py-8">
                        <div class="inline-flex items-center text-gray-500">
                            <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Loading insights...
                        </div>
                    </div>
                    
                    <!-- Error State -->
                    <div v-else-if="insightsError" class="text-center py-8">
                        <ExclamationTriangleIcon class="h-12 w-12 text-gray-400 mx-auto mb-4" />
                        <p class="text-gray-500">{{ insightsError }}</p>
                    </div>
                    
                    <!-- Insights Display -->
                    <div v-else-if="dailyInsights?.insights?.length > 0" class="space-y-3">
                        <div 
                            v-for="insight in dailyInsights.insights" 
                            :key="insight.message"
                            class="flex items-start p-4 rounded-lg border"
                            :class="getInsightColor(insight.type)"
                        >
                            <span class="text-lg mr-3">{{ getInsightEmoji(insight.type) }}</span>
                            <component :is="getInsightIcon(insight.type)" class="h-5 w-5 mr-3 flex-shrink-0 mt-0.5" />
                            <p class="text-sm font-medium">{{ insight.message }}</p>
                        </div>
                    </div>
                    
                    <!-- No Insights -->
                    <div v-else class="text-center py-8">
                        <LightBulbIcon class="h-12 w-12 text-gray-400 mx-auto mb-4" />
                        <p class="text-gray-500">No insights available yet. Start tracking your work to see personalized recommendations!</p>
                    </div>
                </div>
            </div>

            <!-- Best Focus Window -->
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-medium text-gray-900 flex items-center">
                        <ChartBarIcon class="h-5 w-5 mr-2 text-indigo-600" />
                        Your Best Focus Time
                    </h2>
                </div>
                <div class="p-6">
                    <div v-if="dailyInsights?.best_focus_window" class="text-center">
                        <div class="text-3xl font-bold text-indigo-600 mb-2">
                            {{ formatTime(dailyInsights.best_focus_window.start) }} – {{ formatTime(dailyInsights.best_focus_window.end) }}
                        </div>
                        <p class="text-gray-600">Protect this window for deep work</p>
                    </div>
                    <div v-else class="text-center text-gray-500">
                        <ChartBarIcon class="h-12 w-12 text-gray-400 mx-auto mb-4" />
                        <p>Not enough data yet</p>
                    </div>
                </div>
            </div>

            <!-- Work Summary & Balance -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <!-- Work Summary -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg font-medium text-gray-900 flex items-center">
                            <ClockIcon class="h-5 w-5 mr-2 text-indigo-600" />
                            Work Summary
                        </h2>
                    </div>
                    <div class="p-6">
                        <div v-if="dailyInsights?.summary" class="space-y-4">
                            <div class="text-center p-4 bg-blue-50 rounded-lg">
                                <div class="text-2xl font-bold text-blue-600">{{ dailyInsights.summary.total_focus_sessions }}</div>
                                <p class="text-sm text-blue-700 mt-1">Focus Sessions</p>
                            </div>
                            <div class="text-center p-4 bg-green-50 rounded-lg">
                                <div class="text-2xl font-bold text-green-600">{{ dailyInsights.summary.average_session_minutes }} min</div>
                                <p class="text-sm text-green-700 mt-1">Average Session</p>
                            </div>
                            <div class="text-center p-4 bg-purple-50 rounded-lg">
                                <div class="text-2xl font-bold text-purple-600">{{ dailyInsights.summary.longest_session_minutes }} min</div>
                                <p class="text-sm text-purple-700 mt-1">Longest Session</p>
                            </div>
                        </div>
                        <div v-else class="text-center text-gray-500 py-8">
                            <ClockIcon class="h-12 w-12 text-gray-400 mx-auto mb-4" />
                            <p>No work data available</p>
                        </div>
                    </div>
                </div>

                <!-- Work Balance Indicator -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg font-medium text-gray-900 flex items-center">
                            <FireIcon class="h-5 w-5 mr-2 text-indigo-600" />
                            Work Balance
                        </h2>
                    </div>
                    <div class="p-6">
                        <div v-if="getWorkBalanceIndicator" class="text-center">
                            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full mb-4" :class="getWorkBalanceIndicator.color.split(' ')[1]">
                                <span class="text-2xl">{{ getWorkBalanceIndicator.emoji }}</span>
                            </div>
                            <div class="text-lg font-medium text-gray-900 mb-2">{{ getWorkBalanceIndicator.text }}</div>
                            <p class="text-sm text-gray-600">
                                {{ getWorkBalanceIndicator.emoji === '✅' ? 'Great work maintaining healthy work patterns!' : 
                                   getWorkBalanceIndicator.emoji === '⚠️' ? 'Consider taking more regular breaks.' :
                                   getWorkBalanceIndicator.emoji === 'ℹ️' ? 'Try longer focus sessions for better productivity.' :
                                   'Keep tracking to see your patterns.' }}
                            </p>
                        </div>
                        <div v-else class="text-center text-gray-500 py-8">
                            <FireIcon class="h-12 w-12 text-gray-400 mx-auto mb-4" />
                            <p>Analyzing work patterns...</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions (Compact) -->
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-medium text-gray-900 flex items-center">
                        <PlayIcon class="h-5 w-5 mr-2 text-indigo-600" />
                        Quick Actions
                    </h2>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div
                            v-for="action in quickActions"
                            :key="action.name"
                            @click="handleAction(action.action)"
                            class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-all duration-200 cursor-pointer group"
                            :class="{ 'opacity-50 cursor-not-allowed': processing }"
                        >
                            <div class="flex items-center">
                                <div class="flex-shrink-0 rounded-md p-3 transition-colors duration-200" :class="getColorClasses(action.color)">
                                    <component :is="action.icon" class="h-6 w-6" />
                                </div>
                                <div class="ml-4">
                                    <h4 class="text-sm font-medium text-gray-900 group-hover:text-gray-700">
                                        {{ action.name }}
                                    </h4>
                                    <p class="text-sm text-gray-500">
                                        {{ action.description }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Current Status (Compact) -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-medium text-gray-900 flex items-center">
                        <ClockIcon class="h-5 w-5 mr-2 text-indigo-600" />
                        Current Status
                    </h2>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Work Time -->
                        <div class="text-center">
                            <div class="text-2xl font-bold text-blue-600 font-mono">{{ formattedWorkTime }}</div>
                            <p class="text-sm text-blue-700 mt-1">Work Time</p>
                        </div>

                        <!-- Break Time -->
                        <div class="text-center">
                            <div class="text-2xl font-bold text-yellow-600 font-mono">{{ formattedBreakTime }}</div>
                            <p class="text-sm text-yellow-700 mt-1">Break Time</p>
                        </div>

                        <!-- Status -->
                        <div class="text-center">
                            <div class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium" :class="getStatusBadge().class">
                                <component :is="getStatusBadge().icon" class="h-4 w-4 mr-1.5" />
                                {{ getStatusBadge().text }}
                            </div>
                            <p class="text-sm text-gray-500 mt-2">Current state</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
