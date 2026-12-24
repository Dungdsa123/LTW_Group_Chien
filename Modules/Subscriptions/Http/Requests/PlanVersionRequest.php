<?php
namespace Modules\Subscriptions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PlanVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // quyền đã kiểm ở route
    }

    public function rules(): array
    {
        $rules = [
            'price' => ['nullable', 'decimal:0,2', 'min:0', 'max:999999999999'],
            'currency' => ['nullable', 'in:VND'],
            'billing_unit' => ['nullable', 'in:day,month,year'],
            'billing_interval' => ['nullable', 'integer', 'min:1', 'max:120'],
            'renewal_terms' => ['nullable', 'string', 'max:2000'],
            'pause_policy' => ['nullable', 'string', 'max:2000'],
            'valid_from' => ['nullable', 'date'],
            'valid_to' => ['nullable', 'date'],
            'change_reason' => ['nullable', 'string', 'max:500'],
            'entitlements' => ['array', 'max:50'],
            'entitlements.*.code' => ['required', 'string', 'max:64', 'distinct'],
            'entitlements.*.name' => ['required', 'string', 'max:255'],
            'entitlements.*.limit_value' => ['nullable', 'integer', 'min:0'],
            'entitlements.*.unit' => ['nullable', 'string', 'max:30'],
        ];

        if ($this->isMethod('post')) {
            $rules['request_key'] = ['required', 'string', 'max:64'];
            $rules['valid_to'][] = 'after:valid_from';
        }

        return $rules;
    }
}
