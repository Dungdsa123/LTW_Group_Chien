<?php
// Kiểm FormRequest và Policy. Dữ liệu thử được rollback.
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Subscriptions\Http\Requests\ActivateContractRequest;
use Modules\Subscriptions\Http\Requests\ConfirmContractRequest;
use Modules\Subscriptions\Http\Requests\StoreContractRequest;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$run = function (string $class, User $user, array $body, ?string $key, ?Model $contract = null) use ($app) {
    $server = ['HTTP_ACCEPT' => 'application/json'];
    if ($key !== null) {
        $server['HTTP_IDEMPOTENCY_KEY'] = $key;
    }
    $request = $class::create('/verify', 'POST', $body, [], [], $server);
    $request->setContainer($app)->setRedirector($app['redirect']);
    $request->setUserResolver(fn () => $user);
    $request->setRouteResolver(fn () => new class($contract) {
        public function __construct(private ?Model $contract) {}
        public function parameter($name, $default = null)
        {
            return $name === 'contract' ? $this->contract : $default;
        }
    });

    try {
        $request->validateResolved();
        return [200, []];
    } catch (AuthorizationException $e) {
        return [403, []];
    } catch (ValidationException $e) {
        return [422, array_keys($e->errors())];
    }
};

$failed = 0;
$check = function (string $name, bool $ok) use (&$failed) {
    echo ($ok ? 'PASS  ' : 'FAIL  ').$name."\n";
    $failed += $ok ? 0 : 1;
};

$user = fn () => User::create([
    'name' => 'verify', 'email' => Str::uuid().'@example.invalid', 'password' => Str::random(32),
]);
$contract = fn (array $attributes) => tap(new class extends Model {}, fn ($m) => $m->forceFill($attributes));

DB::beginTransaction();
try {
    $all = [];
    foreach (['view', 'create', 'confirm', 'activate'] as $action) {
        $all[] = Permission::findOrCreate("subscriptions.contracts.$action", 'web')->name;
    }
    $staff = $user();
    $staff->givePermissionTo($all);
    $nobody = $user();
    $customer = $user();
    $customer->givePermissionTo($all);
    $customer->assignRole(Role::findOrCreate('Customer', 'web'));

    $body = ['customer_id' => 1, 'plan_id' => 999999999, 'plan_version_id' => 999999999, 'start_date' => '2027-01-10'];
    [$s, $e] = $run(StoreContractRequest::class, $nobody, $body, 'k');
    $check('khong co quyen tao (403)', $s === 403);
    [$s, $e] = $run(StoreContractRequest::class, $staff, $body, null);
    $check('thieu Idempotency-Key (422)', $s === 422 && in_array('idempotency_key', $e, true));
    [$s, $e] = $run(StoreContractRequest::class, $staff, $body + ['price' => '1', 'end_date' => '2027-01-01'], 'k');
    $check('cam gui gia, end_date sai (422)', in_array('price', $e, true) && in_array('end_date', $e, true));
    [$s, $e] = $run(StoreContractRequest::class, $staff, $body, 'k');
    $check('goi khong ton tai (422)', in_array('plan_id', $e, true));

    $other = $contract(['customer_user_id' => $nobody->id, 'created_by' => $nobody->id]);
    $own = $contract(['customer_user_id' => $customer->id, 'created_by' => $staff->id]);
    $confirm = ['expected_revision' => 1, 'confirmation_reference' => 'BB-1'];
    $check('xac nhan hop le', $run(ConfirmContractRequest::class, $staff, $confirm, 'k', $other)[0] === 200);
    $check('khach xac nhan hop dong cua minh', $run(ConfirmContractRequest::class, $customer, $confirm, 'k', $own)[0] === 200);
    $check('khach khong xac nhan cua nguoi khac (403)', $run(ConfirmContractRequest::class, $customer, $confirm, 'k', $other)[0] === 403);

    $activate = ['expected_revision' => 2];
    $check('khach khong duoc kich hoat (403)', $run(ActivateContractRequest::class, $customer, $activate, 'k', $own)[0] === 403);
    $check('nguoi tao chua thu dau (403)', $run(ActivateContractRequest::class, $staff, $activate, 'k', $own)[0] === 403);
    $check('nguoi khac kich hoat duoc', $run(ActivateContractRequest::class, $staff, $activate, 'k', $other)[0] === 200);
} finally {
    DB::rollBack();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

echo $failed ? "CO $failed LOI\n" : "TAT CA DAT\n";
exit($failed ? 1 : 0);
