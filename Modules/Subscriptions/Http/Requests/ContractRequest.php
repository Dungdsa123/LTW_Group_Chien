<?php

namespace Modules\Subscriptions\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Subscriptions\Policies\SubscriptionContractPolicy;

abstract class ContractRequest extends FormRequest
{
    // Chỉ nhận khóa từ header, ghi đè giá trị client gửi trong body
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
    }

    protected function idempotencyRules(): array
    {
        return ['required', 'string', 'max:100'];
    }

    protected function allowedOnContract(string $ability): bool
    {
        $contract = $this->route('contract');

        return $contract instanceof Model
            && app(SubscriptionContractPolicy::class)->{$ability}($this->user(), $contract);
    }
}
