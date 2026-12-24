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
    $staff = $newUser();
    $staff->givePermissionTo('access Subscriptions');
    $plan = Plan::create(['name' => 'Verify']);
    $url = "/modules/subscriptions/api/plans/{$plan->id}/versions";
    Auth::guard('web')->setUser($staff);

    [$s, $j] = $call('POST', $url, ['request_key' => 'k1']);
    $check('thieu gia van luu draft (201)', $s === 201 && $j['status'] === 'draft', [$s, $j]);
    $id = $j['id'] ?? 0;

    [$s, $j] = $call('POST', $url, ['request_key' => 'k1']);
    $check('gui lap khong tao them (200)', $s === 200 && PlanVersion::where('plan_id', $plan->id)->count() === 1, [$s, $j]);

    [$s, $j] = $call('PATCH', "$url/$id", ['price' => '100000', 'entitlements' => [['code' => 'users', 'name' => 'Users', 'limit_value' => 5]]]);
    $check('sua ban nhap (200)', $s === 200 && $j['price'] === '100000.00', [$s, $j]);

    [$s, $j] = $call('POST', $url, ['request_key' => 'bad', 'price' => '9.999']);
    $check('gia 3 so le bi tu choi (422)', $s === 422, [$s, $j]);

    PlanVersion::findOrFail($id)->update(['status' => 'published']);
    [$s, $j] = $call('PATCH', "$url/$id", ['price' => '1']);
    $check('ban da cong bo khong sua duoc (409)', $s === 409, [$s, $j]);

    [$s, $j] = $call('POST', $url, ['request_key' => 'k2', 'price' => '150000']);
    $check('doi gia tao version 2', $s === 201 && $j['version'] === 2, [$s, $j]);
    $check('ban cu giu nguyen gia', PlanVersion::findOrFail($id)->price === '100000.00');

    [$s, $j] = $call('GET', $url);
    $check('lich su co 2 ban (200)', $s === 200 && count($j['data']) === 2, [$s, $j]);

    Auth::guard('web')->setUser($newUser());
    [$s, $j] = $call('GET', $url);
    $check('khong co quyen (403)', $s === 403, [$s, $j]);
} finally {
    DB::rollBack();
}

echo $failed ? "CO $failed LOI\n" : "TAT CA DAT\n";
exit($failed ? 1 : 0);
