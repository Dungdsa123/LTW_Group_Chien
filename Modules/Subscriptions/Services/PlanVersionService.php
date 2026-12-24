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
            // Khóa gói trước, để hai người không lấy trùng số version
            $this->repo->lockPlan($plan->id);

            $hash = hash('sha256', json_encode($data));
            $old = $this->repo->findByRequestKey($plan->id, $data['request_key']);
            if ($old) {
                abort_if($old->request_hash !== $hash, 409, 'request_key đã dùng cho nội dung khác.');
                return $old->load('entitlements');
            }

            $version = PlanVersion::create(array_merge(Arr::except($data, ['entitlements']), [
                'plan_id' => $plan->id,
                'version' => $this->repo->nextVersion($plan->id),
                'status' => PlanVersionStatus::Draft,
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

            $v->fill(Arr::except($data, ['entitlements']));
            $v->updated_by = $userId;
            abort_if(
                $v->valid_from && $v->valid_to && $v->valid_to <= $v->valid_from,
                422,
                'valid_to phải sau valid_from.'
            );
            $v->save();

            if (array_key_exists('entitlements', $data)) {
                $v->entitlements->each->delete();
                $v->entitlements()->createMany($data['entitlements']);
            }

            return $v->load('entitlements');
        });
    }

    /** Phần duyệt gọi hàm này trước khi gửi duyệt. Mảng rỗng là đủ điều kiện. */
    public function missingBillingFields(PlanVersion $v): array
    {
        $required = ['price', 'currency', 'billing_unit', 'billing_interval', 'valid_from'];

        return array_values(array_filter($required, fn ($field) => $v->{$field} === null));
    }
}
