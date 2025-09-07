<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
Schema::table('orders', function (Blueprint $t) {
    $t->string('shipping_carrier')->nullable()->after('payment');
    $t->string('shipping_tracking')->nullable()->after('shipping_carrier');
    $t->timestamp('shipping_pickup_at')->nullable();   // bỏ after
    $t->timestamp('shipping_eta_at')->nullable();      // bỏ after
});
    }

    public function down(): void {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropColumn(['shipping_carrier','shipping_tracking','shipping_pickup_at','shipping_eta_at']);
        });
    }
};
