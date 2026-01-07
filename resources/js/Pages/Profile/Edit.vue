<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';
import { UserCircleIcon, KeyIcon, TrashIcon } from '@heroicons/vue/24/outline';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <Head title="Profile" />
    
    <AdminLayout>
        <div class="py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Page Header -->
                <div class="mb-8">
                    <div class="flex items-center">
                        <UserCircleIcon class="h-8 w-8 text-indigo-600 mr-3" />
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">Profile Settings</h1>
                            <p class="mt-1 text-sm text-gray-600">
                                Manage your account information and security settings
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <!-- Profile Information Section -->
                    <div class="bg-white shadow rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center">
                                <UserCircleIcon class="h-5 w-5 text-indigo-600 mr-2" />
                                <h2 class="text-lg font-medium text-gray-900">Profile Information</h2>
                            </div>
                            <p class="mt-1 text-sm text-gray-600">
                                Update your account details and contact information
                            </p>
                        </div>
                        <div class="p-6">
                            <UpdateProfileInformationForm
                                :must-verify-email="mustVerifyEmail"
                                :status="status"
                            />
                        </div>
                    </div>

                    <!-- Password Section -->
                    <div class="bg-white shadow rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center">
                                <KeyIcon class="h-5 w-5 text-indigo-600 mr-2" />
                                <h2 class="text-lg font-medium text-gray-900">Password</h2>
                            </div>
                            <p class="mt-1 text-sm text-gray-600">
                                Change your password to keep your account secure
                            </p>
                        </div>
                        <div class="p-6">
                            <UpdatePasswordForm />
                        </div>
                    </div>

                    <!-- Delete Account Section -->
                    <div class="bg-white shadow rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center">
                                <TrashIcon class="h-5 w-5 text-red-600 mr-2" />
                                <h2 class="text-lg font-medium text-gray-900">Delete Account</h2>
                            </div>
                            <p class="mt-1 text-sm text-gray-600">
                                Permanently delete your account and all associated data
                            </p>
                        </div>
                        <div class="p-6">
                            <div class="bg-red-50 border border-red-200 rounded-md p-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <TrashIcon class="h-5 w-5 text-red-400" />
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-red-800">
                                            Warning: This action cannot be undone
                                        </h3>
                                        <div class="mt-2 text-sm text-red-700">
                                            <p>
                                                Once you delete your account, there is no going back. Please be certain.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-4">
                                <DeleteUserForm />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
