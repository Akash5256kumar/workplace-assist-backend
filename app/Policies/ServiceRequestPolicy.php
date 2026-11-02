<?php

namespace App\Policies;

use App\Models\ServiceRequest;
use App\Models\User;

/**
 * Employees only see their own requests; the assistant only those assigned to them.
 */
class ServiceRequestPolicy
{
    public function view(User $user, ServiceRequest $request): bool
    {
        return $this->ownsAsEmployee($user, $request) || $this->assignedAssistant($user, $request);
    }

    public function handle(User $user, ServiceRequest $request): bool
    {
        return $this->assignedAssistant($user, $request);
    }

    public function cancel(User $user, ServiceRequest $request): bool
    {
        return $this->ownsAsEmployee($user, $request);
    }

    private function ownsAsEmployee(User $user, ServiceRequest $request): bool
    {
        return $user->isEmployee() && $request->employee_id === $user->id;
    }

    private function assignedAssistant(User $user, ServiceRequest $request): bool
    {
        return $user->isOfficeAssistant() && $request->assistant_id === $user->id;
    }
}
