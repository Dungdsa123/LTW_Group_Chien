<?php
namespace Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Subscriptions\Enums\PlanVersionStatus;

class PlanVersion extends Model
{
    protected $table = 'sub_plan_versions';

    protected $fillable = [
        'plan_id', 'version', 'status', 'price', 'currency', 'billing_unit',
        'billing_interval', 'renewal_terms', 'pause_policy', 'valid_from',
        'valid_to', 'change_reason', 'request_key', 'request_hash',
        'created_by', 'updated_by',
    ];

    protected $hidden = ['request_key', 'request_hash'];

    protected $casts = [
        'status' => PlanVersionStatus::class,
        'price' => 'decimal:2',
        'valid_from' => 'datetime',
        'valid_to' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (PlanVersion $v) {
            $old = $v->getRawOriginal('status');
            if ($old === 'draft') {
                return;
            }
            // Đang chờ duyệt hoặc đã duyệt: chỉ được đổi trạng thái
            $changed = array_keys($v->getDirty());
            $onlyStatus = array_diff($changed, ['status', 'updated_by', 'updated_at']) === [];
            abort_unless(
                in_array($old, ['pending_approval', 'approved'], true) && $onlyStatus,
                409,
                'Phiên bản đã khóa, hãy tạo phiên bản mới.'
            );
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
