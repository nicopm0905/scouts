<?php

namespace App\Policies;

use App\Models\Budget;
use App\Models\User;

class BudgetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('invoices.view') || $user->can('finance.reports');
    }

    public function view(User $user, Budget $budget): bool
    {
        return $user->can('invoices.view') || $user->can('finance.reports');
    }

    public function create(User $user): bool
    {
        return $user->can('invoices.manage');
    }

    public function update(User $user, Budget $budget): bool
    {
        return $user->can('invoices.manage');
    }

    public function delete(User $user, Budget $budget): bool
    {
        return $user->can('invoices.manage');
    }
}
