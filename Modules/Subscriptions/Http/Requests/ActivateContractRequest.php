<?php

namespace Modules\Subscriptions\Http\Requests;

class ActivateContractRequest extends ContractRequest
{
    public function authorize(): bool
    {
        return $this->allowedOnContract('activate');
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => $this->idempotencyRules(),
            'expected_revision' => ['required', 'integer', 'min:1'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
