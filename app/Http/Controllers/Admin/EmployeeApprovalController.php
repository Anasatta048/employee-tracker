<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Inertia\Inertia;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class EmployeeApprovalController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {
        $user = auth()->user();
        
        // Debug logging
        Log::info('User attempting to access employees:', [
            'user_id' => $user->id,
            'user_role' => $user->role,
            'is_admin' => $user->role === 'admin'
        ]);
        
        // Simple role check instead of policy
        if (Gate::denies('manage-employees')) {
            Log::info('Access denied for user:', ['user_role' => $user->role]);
            return redirect()->back()->with('error', 'You are not authorized to access employee management.');
        }
        
        Log::info('Access granted for admin user');
        
        $allEmployees = User::where('role', 'employee')->get();
        
        $employees = [
            'pending' => $allEmployees->where('is_approved', false)->values()->toArray(),
            'approved' => $allEmployees->where('is_approved', true)->values()->toArray(),
        ];

        $stats = [
            'total_employees' => $allEmployees->count(),
            'pending_approval' => count($employees['pending']),
            'approved' => count($employees['approved']),
        ];

        return Inertia::render('Admin/EmployeeManagement', [
            'employees' => $employees,
            'stats' => $stats,
        ]);
    }

    public function approve(User $user)
    {
        // Simple role check instead of policy
        if (Gate::denies('manage-employees')) {
            return redirect()->back()->with('error', 'You are not authorized to approve employees.');
        }
        
        if ($user->role === 'employee') {
            $user->is_approved = true;
            $user->save();
        }

        return redirect()->back()->with('success', 'Employee approved successfully!');
    }
}
