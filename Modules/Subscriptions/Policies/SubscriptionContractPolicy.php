<?php

namespace Modules\Subscriptions\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

// Chỉ kiểm quyền và quyền sở hữu. Trạng thái và revision do Service kiểm (409).
class SubscriptionContractPolicy
{
    public function view(User $user, Model $contract): bool
    {
        return $user->can('subscriptions.contracts.view') && $this->ownsIfCustomer($user, $contract);
    }

    public function create(User $user): bool
    {
        return $user->can('subscriptions.contracts.create');
    }

    public function confirm(User $user, Model $contract): bool
    {
        return $user->can('subscriptions.contracts.confirm') && $this->ownsIfCustomer($user, $contract);
    }

    public function activate(User $user, Model $contract): bool
    {
        if (! $user->can('subscriptions.contracts.activate') || $user->hasRole('Customer')) {
            return false;
        }

        // BR-06: người tạo không tự kích hoạt khi chưa xác nhận thu đầu
        return (int) $contract->created_by !== (int) $user->id
            || $contract->first_payment_confirmed_at !== null;
    }

    private function ownsIfCustomer(User $user, Model $contract): bool
    {
        return ! $user->hasRole('Customer')
            || (int) $contract->customer_user_id === (int) $user->id;
    }
}
