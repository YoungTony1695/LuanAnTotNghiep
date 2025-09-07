<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('product_reviews')) {
            Schema::create('product_reviews', function (Blueprint $t) {
                $t->engine = 'InnoDB';
                $t->bigIncrements('id');

                // Không FK: chỉ tạo cột + index
                $t->bigInteger('product_id');                 // khớp kiểu bigint(20) ở products
                $t->unsignedBigInteger('user_id')->nullable(); // users(id) thường là BIGINT UNSIGNED

                $t->string('author_name')->nullable();
                $t->string('author_email')->nullable();
                $t->unsignedTinyInteger('rating');  // 0..5
                $t->text('comment')->nullable();
                $t->enum('status',['pending','approved','rejected'])->default('approved');

                // Auto-reply admin
                $t->text('admin_reply')->nullable();
                $t->unsignedBigInteger('replied_by')->nullable();
                $t->timestamp('replied_at')->nullable();

                $t->timestamps();

                // Index thay cho FK
                $t->index(['product_id','status']);
                $t->index(['user_id']);
                $t->index(['replied_by']);
            });
        }

        // Cache rating trên products (an toàn vì đã check)
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $t) {
                if (!Schema::hasColumn('products','rating_avg'))   $t->decimal('rating_avg',3,2)->default(0);
                if (!Schema::hasColumn('products','rating_count')) $t->unsignedInteger('rating_count')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $t) {
                if (Schema::hasColumn('products','rating_avg'))   $t->dropColumn('rating_avg');
                if (Schema::hasColumn('products','rating_count')) $t->dropColumn('rating_count');
            });
        }
        Schema::dropIfExists('product_reviews');
    }
};
