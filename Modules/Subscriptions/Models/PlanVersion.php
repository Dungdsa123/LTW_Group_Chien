<?php
namespace Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Subscriptions\Enums\BillingCycle;
use Modules\Subscriptions\Enums\PlanVersionStatus;

class PlanVersion extends Model
{
    protected $table = 'sub_plan_versions';

    protected $fillable = [
        'plan_id', 'version_no', 'status', 'price', 'currency', 'billing_cycle',
        'effective_from', 'effective_to', 'pause_policy', 'renewal_policy',
        'revision', 'change_reason', 'idempotency_key', 'request_hash',
        'created_by', 'updated_by',
    ];

    protected $hidden = ['idempotency_key', 'request_hash'];

    protected $casts = [
        'status' => PlanVersionStatus::class,
        'billing_cycle' => BillingCycle::class,
        'price' => 'decimal:2',
        'effective_from' => 'datetime',
        'effective_to' => 'datetime',
        'revision' => 'integer',
    ];

    // Làm tròn ROUND_HALF_UP bằng số thập phân chính xác, không dùng float
    public function setPriceAttribute($value): void
    {
        $this->attributes['price'] = $value === null ? null : $this->asDecimal($value, 2);
    }

    protected static function booted(): void
    {
        static::updating(function (PlanVersion $v) {
            $old = PlanVersionStatus::from($v->getRawOriginal('status'));

            if ($v->isDirty('status')) {
                abort_unless($old->canMoveTo($v->status), 409, 'Chuyển trạng thái không hợp lệ.');
            }
            // Ngoài bản nháp thì chỉ được đổi trạng thái
            $content = array_diff(array_keys($v->getDirty()), ['status', 'revision', 'updated_by', 'updated_at']);
            abort_if($old !== PlanVersionStatus::Draft && $content !== [], 409, 'Phiên bản đã khóa.');
        });

        static::deleting(function (PlanVersion $v) {
            abort_unless($v->getRawOriginal('status') === 'draft', 409, 'Chỉ xóa được bản nháp.');
        });
    }

    public function entitlements()
    {
        return $this->hasMany(PlanEntitlement::class, 'plan_version_id');
    }
}
