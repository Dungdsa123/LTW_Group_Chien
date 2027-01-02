<?php

namespace Modules\Subscriptions\Http\Requests;

class ConfirmContractRequest extends ContractRequest
{
    public function authorize(): bool
    {
        return $this->allowedOnContract('confirm');
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => $this->idempotencyRules(),
            'expected_revision' => ['required', 'integer', 'min:1'],
            'confirmation_reference' => ['required', 'string', 'max:100'],
            'confirmation_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
