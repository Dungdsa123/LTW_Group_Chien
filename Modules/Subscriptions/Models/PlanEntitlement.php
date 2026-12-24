<?php
namespace Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Subscriptions\Enums\PlanVersionStatus;

class PlanEntitlement extends Model
{
    protected $table = 'sub_plan_entitlements';
    public $timestamps = false;
    protected $fillable = ['plan_version_id', 'code', 'name', 'limit_value', 'unit'];

    protected static function booted(): void
    {
        $guard = function (PlanEntitlement $e) {
            $version = PlanVersion::findOrFail($e->plan_version_id);
            abort_if($version->status !== PlanVersionStatus::Draft, 409, 'Phiên bản đã khóa.');
        };
        static::saving($guard);
        static::deleting($guard);
    }
}
