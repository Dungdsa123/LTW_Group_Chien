<?php
namespace Modules\Subscriptions\Http\Controllers;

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
