<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sub_plan_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained('sub_plans');
            $t->unsignedInteger('version_no');
            $t->string('status', 20)->default('draft');
            $t->decimal('price', 15, 2)->nullable();
            $t->string('currency', 3)->nullable();
            $t->string('billing_cycle', 20)->nullable();
            $t->dateTime('effective_from')->nullable();
            $t->dateTime('effective_to')->nullable();
            $t->text('pause_policy')->nullable();
            $t->text('renewal_policy')->nullable();
            $t->unsignedInteger('revision')->default(1);
            $t->string('change_reason', 500)->nullable();
            $t->string('idempotency_key', 64);
            $t->string('request_hash', 64);
            $t->unsignedBigInteger('created_by');
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamps();
            $t->unique(['plan_id', 'version_no'], 'sub_pv_version_uq');
            $t->unique(['plan_id', 'idempotency_key'], 'sub_pv_idem_uq');
        });

        Schema::create('sub_plan_entitlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_version_id')->constrained('sub_plan_versions');
            $t->string('code', 64);
            $t->string('name');
            $t->unsignedInteger('limit_value')->nullable();
            $t->string('unit', 30)->nullable();
            $t->unique(['plan_version_id', 'code'], 'sub_pe_code_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_plan_entitlements');
        Schema::dropIfExists('sub_plan_versions');
    }
};
