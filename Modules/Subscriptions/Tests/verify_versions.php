<?php
// Chạy với APP_ENV=testing. Mọi dữ liệu thử được rollback ở cuối.
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Subscriptions\Models\Plan;
use Modules\Subscriptions\Models\PlanVersion;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment('testing')) {
    exit("Hay chay voi -e APP_ENV=testing\n");
}
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);

$call = function (string $method, string $url, array $body = []) use ($http) {
    $request = Request::create($url, $method, [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], json_encode($body));
    $response = $http->handle($request);

    return [$response->getStatusCode(), json_decode($response->getContent(), true)];
};

$failed = 0;
$check = function (string $name, bool $ok, $detail = null) use (&$failed) {
    echo ($ok ? 'PASS  ' : 'FAIL  ').$name."\n";
    if (! $ok) {
        $failed++;
        echo '      '.substr(json_encode($detail, JSON_UNESCAPED_UNICODE), 0, 300)."\n";
    }
};

$newUser = fn () => User::create([
    'name' => 'verify', 'email' => Str::uuid().'@example.invalid', 'password' => Str::random(32),
]);

DB::beginTransaction();
try {
    foreach (['access Subscriptions', 'subscriptions.plans.view', 'subscriptions.plans.manage'] as $name) {
        Spatie\Permission\Models\Permission::findOrCreate($name, 'web');
    }
    $staff = $newUser();
    $staff->givePermissionTo(['access Subscriptions', 'subscriptions.plans.view', 'subscriptions.plans.manage']);
    $viewer = $newUser();
    $viewer->givePermissionTo(['access Subscriptions', 'subscriptions.plans.view']);
    $plan = Plan::create(['name' => 'Verify']);
    $url = "/modules/subscriptions/api/plans/{$plan->id}/versions";
    Auth::guard('web')->setUser($staff);

    [$s, $j] = $call('POST', $url, ['idempotency_key' => 'k1']);
    $check('thieu gia van luu draft (201)', $s === 201 && $j['status'] === 'draft', [$s, $j]);
    $id = $j['id'] ?? 0;

    [$s, $j] = $call('POST', $url, ['idempotency_key' => 'k1']);
    $check('gui lap khong tao them (200)', $s === 200 && PlanVersion::where('plan_id', $plan->id)->count() === 1, [$s, $j]);

    [$s, $j] = $call('PATCH', "$url/$id", ['revision' => 1, 'price' => '100000.005', 'billing_cycle' => 'monthly',
        'entitlements' => [['code' => 'users', 'name' => 'Users', 'limit_value' => 5]]]);
    $check('sua nhap, lam tron HALF_UP, tang revision', $s === 200 && $j['price'] === '100000.01' && $j['revision'] === 2, [$s, $j]);

    [$s, $j] = $call('PATCH', "$url/$id", ['revision' => 1, 'price' => '1']);
    $check('revision cu bi tu choi (409)', $s === 409, [$s, $j]);

    [$s, $j] = $call('POST', $url, ['idempotency_key' => 'bad', 'billing_cycle' => 'day']);
    $check('chu ky sai bi tu choi (422)', $s === 422, [$s, $j]);

    $v = PlanVersion::findOrFail($id);
    foreach (['pending_approval', 'rejected', 'draft', 'pending_approval', 'approved', 'published'] as $next) {
        $v->update(['status' => $next]);
    }
    $check('di dung luong trang thai', $v->status->value === 'published');

    [$s, $j] = $call('PATCH', "$url/$id", ['revision' => 2, 'price' => '1']);
    $check('ban da cong bo khong sua duoc (409)', $s === 409, [$s, $j]);

    [$s, $j] = $call('POST', $url, ['idempotency_key' => 'k2', 'price' => '150000']);
    $check('doi gia tao version_no 2', $s === 201 && $j['version_no'] === 2, [$s, $j]);
    $check('ban cu giu nguyen gia', PlanVersion::findOrFail($id)->price === '100000.01');

    Auth::guard('web')->setUser($viewer);
    [$s, $j] = $call('GET', $url);
    $check('quyen view xem duoc lich su (200)', $s === 200 && count($j['data']) === 2, [$s, $j]);
    [$s, $j] = $call('POST', $url, ['idempotency_key' => 'k3']);
    $check('quyen view khong tao duoc (403)', $s === 403, [$s, $j]);

    Auth::guard('web')->setUser($newUser());
    [$s, $j] = $call('GET', $url);
    $check('khong co quyen (403)', $s === 403, [$s, $j]);
} finally {
    DB::rollBack();
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
}

echo $failed ? "CO $failed LOI\n" : "TAT CA DAT\n";
exit($failed ? 1 : 0);
