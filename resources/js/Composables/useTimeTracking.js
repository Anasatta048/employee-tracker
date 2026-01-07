import { ref, computed, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';

export function useTimeTracking() {
    const timeStatus = ref({
        state: 'NOT_STARTED',
        clock_in_time: null,
        total_work_seconds: 0,
        total_break_seconds: 0,
        current_break_start: null,
        time_log_id: null,
    });

    const currentTime = ref(new Date());
    const elapsedTime = ref(0);
    const breakTime = ref(0);
    let intervalId = null;

    // Computed properties
    const isWorking = computed(() => timeStatus.value.state === 'WORKING');
    const isOnBreak = computed(() => timeStatus.value.state === 'ON_BREAK');
    const isClockedOut = computed(() => timeStatus.value.state === 'CLOCKED_OUT' || timeStatus.value.state === 'NOT_STARTED');
    const canClockIn = computed(() => timeStatus.value.state !== 'ON_BREAK');
    const canClockOut = computed(() => isWorking.value);
    const canStartBreak = computed(() => isWorking.value);
    const canEndBreak = computed(() => isOnBreak.value);

    // Formatted time displays
    const formattedWorkTime = computed(() => {
        return formatTime(elapsedTime.value);
    });

    const formattedBreakTime = computed(() => {
        return formatTime(breakTime.value);
    });

    const formattedCurrentTime = computed(() => {
        return currentTime.value.toLocaleTimeString();
    });

    // Methods
    const formatTime = (seconds) => {
        const totalSeconds = Math.floor(seconds);
        const hours = Math.floor(totalSeconds / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const secs = totalSeconds % 60;
        return `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
    };

    const fetchCurrentStatus = async () => {
        try {
            const response = await fetch('/time-status');
            
            if (!response.ok) {
                console.error('HTTP Error:', response.status, response.statusText);
                return { success: false, message: `HTTP ${response.status}: ${response.statusText}` };
            }
            
            const contentType = response.headers.get('content-type');
            const text = await response.text();
            
            // Try to parse as JSON
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('JSON Parse Error:', e);
                console.error('Response text:', text);
                return { success: false, message: 'Invalid JSON response from server' };
            }
            
            timeStatus.value = data;
            
            // Use backend-calculated elapsed times
            if (data.elapsed_work_seconds !== undefined) {
                elapsedTime.value = data.elapsed_work_seconds;
                breakTime.value = data.elapsed_break_seconds;
            }
            
            console.log('Time status fetched:', data);
        } catch (error) {
            console.error('Error fetching time status:', error);
            return { success: false, message: 'Failed to fetch time status' };
        }
    };

    const clockIn = async () => {
        try {
            // Get CSRF token
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            
            const response = await fetch('/clock-in', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    ...(token && { 'X-CSRF-TOKEN': token }),
                },
                credentials: 'same-origin',
            });
            
            if (!response.ok) {
                console.error('HTTP Error:', response.status, response.statusText);
                return { success: false, message: `HTTP ${response.status}: ${response.statusText}` };
            }
            
            const contentType = response.headers.get('content-type');
            const text = await response.text();
            
            // Try to parse as JSON
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('JSON Parse Error:', e);
                console.error('Response text:', text);
                return { success: false, message: 'Invalid JSON response from server' };
            }
            
            if (data.success) {
                await fetchCurrentStatus();
                startTimer();
                return { success: true, message: data.message };
            } else {
                return { success: false, message: data.message };
            }
        } catch (error) {
            console.error('Error clocking in:', error);
            return { success: false, message: 'An error occurred while clocking in' };
        }
    };

    const clockOut = async () => {
        try {
            // Get CSRF token
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            
            const response = await fetch('/clock-out', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    ...(token && { 'X-CSRF-TOKEN': token }),
                },
                credentials: 'same-origin',
            });
            
            if (!response.ok) {
                console.error('HTTP Error:', response.status, response.statusText);
                return { success: false, message: `HTTP ${response.status}: ${response.statusText}` };
            }
            
            const contentType = response.headers.get('content-type');
            const text = await response.text();
            
            // Try to parse as JSON
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('JSON Parse Error:', e);
                console.error('Response text:', text);
                return { success: false, message: 'Invalid JSON response from server' };
            }
            
            if (data.success) {
                await fetchCurrentStatus();
                stopTimer();
                return { success: true, message: data.message };
            } else {
                return { success: false, message: data.message };
            }
        } catch (error) {
            console.error('Error clocking out:', error);
            return { success: false, message: 'An error occurred while clocking out' };
        }
    };

    const startBreak = async (breakType = 'OTHER', notes = null) => {
        try {
            // Get CSRF token
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            
            const response = await fetch('/start-break', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    ...(token && { 'X-CSRF-TOKEN': token }),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    break_type: breakType,
                    notes: notes
                })
            });
            
            if (!response.ok) {
                console.error('HTTP Error:', response.status, response.statusText);
                return { success: false, message: `HTTP ${response.status}: ${response.statusText}` };
            }
            
            const contentType = response.headers.get('content-type');
            const text = await response.text();
            
            // Try to parse as JSON
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('JSON Parse Error:', e);
                console.error('Response text:', text);
                return { success: false, message: 'Invalid JSON response from server' };
            }
            
            if (data.success) {
                await fetchCurrentStatus();
                return { success: true, message: data.message, breakLog: data.break_log };
            } else {
                return { success: false, message: data.message };
            }
        } catch (error) {
            console.error('Error starting break:', error);
            return { success: false, message: 'An error occurred while starting break' };
        }
    };

    const endBreak = async () => {
        try {
            // Get CSRF token
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            
            const response = await fetch('/end-break', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    ...(token && { 'X-CSRF-TOKEN': token }),
                },
                credentials: 'same-origin',
            });
            
            if (!response.ok) {
                console.error('HTTP Error:', response.status, response.statusText);
                return { success: false, message: `HTTP ${response.status}: ${response.statusText}` };
            }
            
            const contentType = response.headers.get('content-type');
            const text = await response.text();
            
            // Try to parse as JSON
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('JSON Parse Error:', e);
                console.error('response text:', text);
                return { success: false, message: 'Invalid JSON response from server' };
            }
            
            if (data.success) {
                await fetchCurrentStatus();
                return { success: true, message: data.message };
            } else {
                return { success: false, message: data.message };
            }
        } catch (error) {
            console.error('Error ending break:', error);
            return { success: false, message: 'An error occurred while ending break' };
        }
    };

    // Timer functions
    const startTimer = () => {
        if (intervalId) return;
        
        intervalId = setInterval(() => {
            currentTime.value = new Date();
            
            if (isWorking.value) {
                elapsedTime.value++;
            } else if (isOnBreak.value) {
                breakTime.value++;
            }
        }, 1000);
    };

    const stopTimer = () => {
        if (intervalId) {
            clearInterval(intervalId);
            intervalId = null;
        }
    };

    // Lifecycle hooks
    onMounted(async () => {
        await fetchCurrentStatus();
        
        if (isWorking.value || isOnBreak.value) {
            startTimer();
        }
    });

    onUnmounted(() => {
        stopTimer();
    });

    const fetchUserHistory = async () => {
        try {
            const response = await fetch('/time-history');
            
            if (!response.ok) {
                console.error('HTTP Error:', response.status, response.statusText);
                return { success: false, message: `HTTP ${response.status}: ${response.statusText}` };
            }
            
            const contentType = response.headers.get('content-type');
            const text = await response.text();
            
            // Try to parse as JSON
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('JSON Parse Error:', e);
                console.error('Response text:', text);
                return { success: false, message: 'Invalid JSON response from server' };
            }
            
            return { success: true, data: data };
        } catch (error) {
            console.error('Error fetching user history:', error);
            return { success: false, message: 'Failed to fetch user history' };
        }
    };

    return {
        // State
        timeStatus,
        currentTime,
        elapsedTime,
        breakTime,
        
        // Computed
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
        
        // Methods
        clockIn,
        clockOut,
        startBreak,
        endBreak,
        fetchCurrentStatus,
        fetchUserHistory,
        formatTime,
    };
}
