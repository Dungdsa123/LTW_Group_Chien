<?php
namespace Modules\Subscriptions\Repositories;

use Modules\Subscriptions\Models\Plan;
use Modules\Subscriptions\Models\PlanVersion;

class PlanVersionRepository
{
    public function lockPlan(int $planId): Plan
    {
        return Plan::whereKey($planId)->lockForUpdate()->firstOrFail();
    }

    public function lockVersion(int $id): PlanVersion
    {
        return PlanVersion::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function findByRequestKey(int $planId, string $key): ?PlanVersion
    {
        return PlanVersion::where('plan_id', $planId)->where('idempotency_key', $key)->first();
    }

    public function nextVersion(int $planId): int
    {
        return (int) PlanVersion::where('plan_id', $planId)->max('version_no') + 1;
    }

    // Khoảng hiệu lực [effective_from, effective_to)
    public function effectiveAt(int $planId, \DateTimeInterface $at): ?PlanVersion
    {
        return PlanVersion::with('entitlements')
            ->where('plan_id', $planId)
            ->where('status', 'published')
            ->where('effective_from', '<=', $at)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>', $at))
            ->orderByDesc('effective_from')
            ->orderByDesc('version_no')
            ->first();
    }

    public function history(int $planId)
    {
        return PlanVersion::with('entitlements')
            ->where('plan_id', $planId)
            ->orderByDesc('version_no')
            ->paginate(20);
    }
}
