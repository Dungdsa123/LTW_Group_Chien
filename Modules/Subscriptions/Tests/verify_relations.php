<?php
// Chỉ đọc: kiểm tra bảng, khóa ngoại và tính nhất quán của dữ liệu phiên bản.
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$failed = 0;
$check = function (string $name, bool $ok) use (&$failed) {
    echo ($ok ? 'PASS  ' : 'FAIL  ').$name."\n";
    $failed += $ok ? 0 : 1;
};

foreach (['sub_plans', 'sub_plan_versions', 'sub_plan_entitlements'] as $table) {
    $check("co bang $table", Schema::hasTable($table));
}
if ($failed) {
    exit("Thieu bang, dung lai.\n");
}

$hasFk = fn (string $table, string $column, string $target) => collect(Schema::getForeignKeys($table))
    ->contains(fn ($fk) => $fk['columns'] === [$column] && $fk['foreign_table'] === $target);

$check('khoa ngoai plan_id -> sub_plans', $hasFk('sub_plan_versions', 'plan_id', 'sub_plans'));
$check('khoa ngoai plan_version_id -> sub_plan_versions', $hasFk('sub_plan_entitlements', 'plan_version_id', 'sub_plan_versions'));

$check('khong co phien ban mo coi', DB::table('sub_plan_versions as v')
    ->leftJoin('sub_plans as p', 'p.id', '=', 'v.plan_id')->whereNull('p.id')->count() === 0);

$check('khong co quyen loi mo coi', DB::table('sub_plan_entitlements as e')
    ->leftJoin('sub_plan_versions as v', 'v.id', '=', 'e.plan_version_id')->whereNull('v.id')->count() === 0);

$check('khong trung version_no trong mot goi', DB::table('sub_plan_versions')
    ->select('plan_id', 'version_no')->groupBy('plan_id', 'version_no')
    ->havingRaw('COUNT(*) > 1')->get()->isEmpty());

$check('ban da trinh duyet co du dieu kien thu phi', DB::table('sub_plan_versions')
    ->whereIn('status', ['pending_approval', 'approved', 'published', 'retired'])
    ->where(fn ($q) => $q->whereNull('price')->orWhereNull('currency')
        ->orWhereNull('billing_cycle')->orWhereNull('effective_from'))
    ->count() === 0);

$check('effective_to sau effective_from', DB::table('sub_plan_versions')
    ->whereNotNull('effective_to')->whereColumn('effective_to', '<=', 'effective_from')->count() === 0);

echo $failed ? "CO $failed LOI\n" : "TAT CA DAT\n";
exit($failed ? 1 : 0);
