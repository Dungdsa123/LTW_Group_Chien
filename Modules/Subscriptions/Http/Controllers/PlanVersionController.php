<?php
namespace Modules\Subscriptions\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Subscriptions\Http\Requests\PlanVersionRequest;
use Modules\Subscriptions\Models\Plan;
use Modules\Subscriptions\Models\PlanVersion;
use Modules\Subscriptions\Repositories\PlanVersionRepository;
use Modules\Subscriptions\Services\PlanVersionService;

class PlanVersionController
{
    public function __construct(
        private PlanVersionService $service,
        private PlanVersionRepository $repo,
    ) {}

    public function index(Plan $plan)
    {
        return response()->json($this->repo->history($plan->id));
    }

    public function show(Plan $plan, PlanVersion $version)
    {
        abort_unless((int) $version->plan_id === (int) $plan->id, 404);

        return response()->json($version->load('entitlements'));
    }

    public function effective(Request $request, Plan $plan)
    {
        $data = $request->validate(['at' => ['nullable', 'date']]);
        $at = Carbon::parse($data['at'] ?? now())->setTimezone(config('app.timezone'));
        $version = $this->repo->effectiveAt($plan->id, $at);
        abort_if($version === null, 404, 'Không có phiên bản hiệu lực tại thời điểm này.');

        return response()->json($version);
    }

    public function store(PlanVersionRequest $request, Plan $plan)
    {
        $v = $this->service->create($plan, $request->validated(), $request->user()->id);

        return response()->json($v, $v->wasRecentlyCreated ? 201 : 200);
    }

    public function update(PlanVersionRequest $request, Plan $plan, PlanVersion $version)
    {
        abort_unless((int) $version->plan_id === (int) $plan->id, 404);

        return response()->json(
            $this->service->updateDraft($version, $request->validated(), $request->user()->id)
        );
    }
}
