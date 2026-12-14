<?php

namespace App\Policies;

use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Products\Product;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProductPolicy
{
    use HandlesAuthorization;

    private function isOwnerOrManager(User $user, Product $product): bool
    {
        $profile = $user->employeeProfile;

        return $profile && in_array($profile->id, [$product->owner_id], true);
    }

    public function viewAny(User $user): bool
    {
        return $user->can('products.view');
    }

    public function view(User $user, Product $product): bool
    {
        if (! $user->can('products.view')) {
            return $this->isOwnerOrManager($user, $product);
        }

        // Scoped roles only see products tied to their projects' scope.
        if ($user->hasAnyRole(['Project Manager', 'Team Lead'])
            && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head'])) {
            return $product->projects()
                ->whereHas('members', fn ($q) => $q->where('employee_id', $user->employeeProfile?->id))
                ->orWhereHas('projects', fn ($q) => $q->where('manager_id', $user->employeeProfile?->id))
                ->exists();
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('products.create');
    }

    public function update(User $user, Product $product): bool
    {
        if (! $user->can('products.update')) {
            return false;
        }

        if ($user->hasRole('Project Manager') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head'])) {
            return $this->isOwnerOrManager($user, $product)
                || $product->projects()->where('manager_id', $user->employeeProfile?->id)->exists();
        }

        return true;
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->can('products.delete');
    }
}
