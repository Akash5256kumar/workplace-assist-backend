<?php

namespace App\Policies;

use App\Models\ServiceRequest;
use App\Models\User;

/**
 * Employees only see their own requests; the assistant only those assigned
 * to them; admins can only view (web panel).
 */
class ServiceRequestPolicy
{
    /**
     * Admins may look at every request in the web panel (FR-30) but never
     * change one: status changes go through the app's lifecycle rules.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return in_array($ability, ['viewAny', 'view'], true);
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, ServiceRequest $request): bool
    {
        return $this->ownsAsEmployee($user, $request) || $this->assignedAssistant($user, $request);
    }

    public function handle(User $user, ServiceRequest $request): bool
    {
        return $this->assignedAssistant($user, $request);
    }

    /**
     * Contract v3 §2: either side may complete; the lifecycle checks the status.
     */
    public function complete(User $user, ServiceRequest $request): bool
    {
        return $this->ownsAsEmployee($user, $request) || $this->assignedAssistant($user, $request);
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
