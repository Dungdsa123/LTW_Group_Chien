<?php
namespace Modules\Subscriptions\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Subscriptions\Enums\PlanVersionStatus;
use Modules\Subscriptions\Models\Plan;
use Modules\Subscriptions\Models\PlanVersion;
use Modules\Subscriptions\Repositories\PlanVersionRepository;

class PlanVersionService
{
    public function __construct(private PlanVersionRepository $repo) {}

    public function create(Plan $plan, array $data, int $userId): PlanVersion
    {
        return DB::transaction(function () use ($plan, $data, $userId) {
            $this->repo->lockPlan($plan->id);

            $hash = hash('sha256', json_encode($data));
            $old = $this->repo->findByRequestKey($plan->id, $data['idempotency_key']);
            if ($old) {
                abort_if($old->request_hash !== $hash, 422, 'idempotency_key đã dùng cho nội dung khác.');
                return $old->load('entitlements');
            }

            $version = PlanVersion::create(array_merge(Arr::except($data, ['entitlements']), [
                'plan_id' => $plan->id,
                'version_no' => $this->repo->nextVersion($plan->id),
                'status' => PlanVersionStatus::Draft,
                'revision' => 1,
                'request_hash' => $hash,
                'created_by' => $userId,
            ]));
            $version->entitlements()->createMany($data['entitlements'] ?? []);

            return $version->load('entitlements');
        });
    }

    public function updateDraft(PlanVersion $version, array $data, int $userId): PlanVersion
    {
        return DB::transaction(function () use ($version, $data, $userId) {
            $v = $this->repo->lockVersion($version->id);
            abort_if($v->status !== PlanVersionStatus::Draft, 409, 'Chỉ sửa được bản nháp.');
            abort_if($v->revision !== (int) $data['revision'], 409, 'Bản nháp đã được người khác sửa, hãy tải lại.');

            $v->fill(Arr::except($data, ['entitlements', 'revision']));
            $v->revision++;
            $v->updated_by = $userId;
            abort_if(
                $v->effective_from && $v->effective_to && $v->effective_to <= $v->effective_from,
                422,
                'effective_to phải sau effective_from.'
            );
            $v->save();

            if (array_key_exists('entitlements', $data)) {
                $v->entitlements->each->delete();
                $v->entitlements()->createMany($data['entitlements']);
            }

            return $v->load('entitlements');
        });
    }

    /** Phần duyệt gọi hàm này trước khi trình duyệt. Mảng rỗng là đủ điều kiện. */
    public function missingBillingFields(PlanVersion $v): array
    {
        $required = ['price', 'currency', 'billing_cycle', 'effective_from'];

        return array_values(array_filter($required, fn ($field) => $v->{$field} === null));
    }
}
