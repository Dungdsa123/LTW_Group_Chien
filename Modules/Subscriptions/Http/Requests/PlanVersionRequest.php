<?php
namespace Modules\Subscriptions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Subscriptions\Enums\BillingCycle;

class PlanVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // quyền đã kiểm ở route
    }

    public function rules(): array
    {
        $rules = [
            // gửi giá dạng chuỗi; quá 2 số lẻ sẽ được làm tròn HALF_UP
            'price' => ['nullable', 'string', 'regex:/^\d{1,12}(\.\d{1,6})?$/'],
            'currency' => ['nullable', 'in:VND'],
            'billing_cycle' => ['nullable', Rule::enum(BillingCycle::class)],
            'renewal_policy' => ['nullable', 'string', 'max:2000'],
            'pause_policy' => ['nullable', 'string', 'max:2000'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date'],
            'change_reason' => ['nullable', 'string', 'max:500'],
            'entitlements' => ['array', 'max:50'],
            'entitlements.*.code' => ['required', 'string', 'max:64', 'distinct'],
            'entitlements.*.name' => ['required', 'string', 'max:255'],
            'entitlements.*.limit_value' => ['nullable', 'integer', 'min:0'],
            'entitlements.*.unit' => ['nullable', 'string', 'max:30'],
        ];

        if ($this->isMethod('post')) {
            $rules['idempotency_key'] = ['required', 'string', 'max:64'];
            $rules['effective_to'][] = 'after:effective_from';
        } else {
            $rules['revision'] = ['required', 'integer', 'min:1'];
        }

        return $rules;
    }
}
