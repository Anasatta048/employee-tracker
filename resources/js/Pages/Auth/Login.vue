<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { 
    UserIcon, 
    LockClosedIcon, 
    BuildingOfficeIcon,
    ArrowRightOnRectangleIcon,
    SparklesIcon
} from '@heroicons/vue/24/outline';

const flashMessage = ref('');
const page = usePage();
const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

watch(() => page.props.flash, (flash) => {
    if (flash?.error) {
        flashMessage.value = flash.error;
    }
    if (flash?.success) {
        flashMessage.value = flash.success;
    }
}, { immediate: true });

const submit = () => {
    form.post('/login', {
        onSuccess: () => {
            // Redirect will be handled by Inertia based on response
        },
        onError: (errors) => {
            // Errors will be handled by the form.errors object
        },
    });
};
</script>

<template>
    <Head title="Login" />
    
    <div class="min-h-screen bg-gradient-to-br from-slate-900 via-blue-900 to-slate-900 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 overflow-hidden relative">
        <!-- Animated Background Elements -->
        <div class="absolute inset-0 overflow-hidden">
            <div class="absolute -top-40 -right-40 w-80 h-80 bg-blue-500 rounded-full mix-blend-multiply filter blur-xl opacity-20 animate-pulse"></div>
            <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-purple-500 rounded-full mix-blend-multiply filter blur-xl opacity-20 animate-pulse" style="animation-delay: 2s;"></div>
            <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-96 h-96 bg-indigo-500 rounded-full mix-blend-multiply filter blur-xl opacity-10 animate-pulse" style="animation-delay: 4s;"></div>
        </div>

        <!-- Floating Particles -->
        <div class="absolute inset-0">
            <div class="absolute top-20 left-20 w-2 h-2 bg-white rounded-full opacity-60" style="animation: float 6s ease-in-out infinite;"></div>
            <div class="absolute top-40 right-32 w-1 h-1 bg-white rounded-full opacity-40" style="animation: float 6s ease-in-out infinite; animation-delay: 1s;"></div>
            <div class="absolute bottom-32 left-40 w-2 h-2 bg-white rounded-full opacity-50" style="animation: float 6s ease-in-out infinite; animation-delay: 2s;"></div>
            <div class="absolute bottom-20 right-20 w-1 h-1 bg-white rounded-full opacity-60" style="animation: float 6s ease-in-out infinite; animation-delay: 3s;"></div>
            <div class="absolute top-1/3 left-1/4 w-1 h-1 bg-white rounded-full opacity-30" style="animation: float 6s ease-in-out infinite; animation-delay: 4s;"></div>
        </div>

        <div class="relative max-w-md w-full">
            <!-- Logo Section -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl shadow-2xl transform hover:scale-105 transition-all duration-300 mb-6">
                    <BuildingOfficeIcon class="h-10 w-10 text-white" />
                </div>
                <h1 class="text-4xl font-bold text-white mb-2 tracking-tight">
                    Employee Tracker
                </h1>
                <p class="text-blue-200 text-lg">
                    Welcome back to your workspace
                </p>
            </div>
            
            <!-- Login Card -->
            <div class="bg-white/10 backdrop-blur-lg rounded-2xl shadow-2xl border border-white/20 p-8 transform hover:scale-[1.02] transition-all duration-300">
                <div class="text-center mb-8">
                    <div class="inline-flex items-center justify-center w-12 h-12 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full mb-4">
                        <ArrowRightOnRectangleIcon class="h-6 w-6 text-white" />
                    </div>
                    <h2 class="text-2xl font-bold text-white mb-2">
                        Sign in to your account
                    </h2>
                    <p class="text-blue-200">
                        Access your personalized dashboard
                    </p>
                </div>
                
                <!-- Flash Message -->
                <div v-if="flashMessage" class="mb-6 rounded-lg p-4 backdrop-blur-sm transform transition-all duration-300" :class="flashMessage.includes('error') ? 'bg-red-500/20 border border-red-500/30 text-red-200' : 'bg-green-500/20 border border-green-500/30 text-green-200'">
                    <div class="flex items-center">
                        <SparklesIcon class="h-5 w-5 mr-2" />
                        <p class="text-sm font-medium">
                            {{ flashMessage }}
                        </p>
                    </div>
                </div>

                <form class="space-y-6" @submit.prevent="submit">
                    <div class="space-y-4">
                        <!-- Email Field -->
                        <div class="group">
                            <label for="email-address" class="block text-sm font-medium text-blue-200 mb-2">
                                Email Address
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <UserIcon class="h-5 w-5 text-blue-400 group-focus-within:text-white transition-colors duration-200" />
                                </div>
                                <input
                                    id="email-address"
                                    name="email"
                                    type="email"
                                    autocomplete="email"
                                    required
                                    class="block w-full pl-10 pr-3 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent backdrop-blur-sm transition-all duration-200 hover:bg-white/20"
                                    placeholder="you@company.com"
                                    v-model="form.email"
                                />
                            </div>
                            <p v-if="form.errors.email" class="mt-2 text-sm text-red-300 flex items-center">
                                <span class="w-1 h-1 bg-red-400 rounded-full mr-2"></span>
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <!-- Password Field -->
                        <div class="group">
                            <label for="password" class="block text-sm font-medium text-blue-200 mb-2">
                                Password
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <LockClosedIcon class="h-5 w-5 text-blue-400 group-focus-within:text-white transition-colors duration-200" />
                                </div>
                                <input
                                    id="password"
                                    name="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="current-password"
                                    required
                                    class="block w-full pl-10 pr-10 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent backdrop-blur-sm transition-all duration-200 hover:bg-white/20"
                                    placeholder="Enter your password"
                                    v-model="form.password"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center"
                                >
                                    <LockClosedIcon v-if="!showPassword" class="h-5 w-5 text-blue-400 hover:text-white transition-colors duration-200" />
                                    <div v-else class="h-5 w-5 text-blue-400 hover:text-white transition-colors duration-200 flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </div>
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="mt-2 text-sm text-red-300 flex items-center">
                                <span class="w-1 h-1 bg-red-400 rounded-full mr-2"></span>
                                {{ form.errors.password }}
                            </p>
                        </div>
                    </div>

                    <!-- Remember & Forgot Password -->
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <input
                                id="remember-me"
                                name="remember"
                                type="checkbox"
                                class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-blue-300 rounded bg-white/10 border-white/20"
                                v-model="form.remember"
                            />
                            <label for="remember-me" class="ml-2 block text-sm text-blue-200">
                                Remember me
                            </label>
                        </div>

                        <div class="text-sm">
                            <Link href="/forgot-password" class="font-medium text-blue-300 hover:text-white transition-colors duration-200 hover:underline">
                                Forgot your password?
                            </Link>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 transform hover:scale-[1.02] transition-all duration-200 shadow-lg hover:shadow-xl"
                        >
                            <span class="flex items-center">
                                <ArrowRightOnRectangleIcon class="h-5 w-5 mr-2" />
                                {{ form.processing ? 'Signing in...' : 'Sign in' }}
                            </span>
                        </button>
                    </div>
                </form>

                <!-- Register Link -->
                <div class="mt-6 text-center">
                    <p class="text-blue-200">
                        Don't have an account?
                        <Link href="/register" class="font-medium text-white hover:text-blue-200 transition-colors duration-200 hover:underline">
                            Create a new account
                        </Link>
                    </p>
                </div>
            </div>

            <!-- Footer -->
            <div class="mt-8 text-center">
                <p class="text-blue-300 text-sm">
                    © 2024 Employee Tracker. All rights reserved.
                </p>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes float {
    0%, 100% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-20px);
    }
}
</style>
