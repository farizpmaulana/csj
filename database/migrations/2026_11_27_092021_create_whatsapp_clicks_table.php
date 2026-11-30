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
        Schema::create('whatsapp_clicks', function (Blueprint $table) {
            $table->id();
            $table->date('click_date')->index();
            $table->string('visitor_hash', 64);
            $table->string('page_path', 191);
            $table->string('brand_slug', 120)->nullable()->index();
            $table->string('product_slug', 120)->nullable();
            $table->string('source_label', 64)->default('general');
            $table->unsignedInteger('clicks')->default(1);
            $table->timestamps();

            $table->unique(
                ['click_date', 'visitor_hash', 'page_path', 'source_label'],
                'whatsapp_clicks_daily_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_clicks');
    }
};
