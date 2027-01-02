<?php

namespace Modules\Subscriptions\Http\Requests;

use Modules\Subscriptions\Policies\SubscriptionContractPolicy;

class StoreContractRequest extends ContractRequest
{
    public function authorize(): bool
    {
        return app(SubscriptionContractPolicy::class)->create($this->user());
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => $this->idempotencyRules(),
            'customer_id' => ['required', 'integer', 'min:1'],
            'plan_id' => ['required', 'integer', 'exists:sub_plans,id'],
            'plan_version_id' => ['required', 'integer', 'exists:sub_plan_versions,id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after:start_date'],
            // Server tự chụp từ phiên bản gói (BR-02)
            'price' => ['prohibited'],
            'currency' => ['prohibited'],
            'billing_cycle' => ['prohibited'],
            'status' => ['prohibited'],
        ];
    }
}
