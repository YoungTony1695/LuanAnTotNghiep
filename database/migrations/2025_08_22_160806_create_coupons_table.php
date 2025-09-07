<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique(); // Mã giảm giá
            $t->enum('type', ['percent','fixed'])->default('percent'); // Kiểu: %
            $t->decimal('value', 12, 2); // Giá trị: % hoặc số tiền
            $t->decimal('min_order', 12, 2)->default(0); // Đơn tối thiểu
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('coupons');
    }
};
