<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class EmployeePolicy
{
    /**
     * Determine if the user can view the employee management page.
     */
    public function viewAny(User $user): Response
    {
        return $user->role === 'admin'
            ? Response::allow()
            : Response::deny('You are not authorized to access employee management.');
    }

    /**
     * Determine if the user can approve employees.
     */
    public function approve(User $user, User $employee): Response
    {
        return $user->role === 'admin' && $employee->role === 'employee'
            ? Response::allow()
            : Response::deny('You are not authorized to approve employees.');
    }
}
