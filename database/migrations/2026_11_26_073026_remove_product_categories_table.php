<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('products', 'product_category_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropConstrainedForeignId('product_category_id');
            });
        }

        Schema::dropIfExists('product_categories');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('product_categories')) {
            Schema::create('product_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
                $table->string('name')->nullable();
                $table->string('seo_title')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();

                $table->unique(['brand_id', 'name']);
            });
        }

        if (! Schema::hasColumn('products', 'product_category_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('product_category_id')->nullable()->after('brand_id')->constrained()->nullOnDelete();
            });
        }
    }
};
