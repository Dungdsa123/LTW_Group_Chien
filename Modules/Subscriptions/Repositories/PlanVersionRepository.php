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
        return PlanVersion::where('plan_id', $planId)->where('request_key', $key)->first();
    }

    public function nextVersion(int $planId): int
    {
        return (int) PlanVersion::where('plan_id', $planId)->max('version') + 1;
    }

    public function history(int $planId)
    {
        return PlanVersion::with('entitlements')
            ->where('plan_id', $planId)
            ->orderByDesc('version')
            ->paginate(20);
    }
}
