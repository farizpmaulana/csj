<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('brands', 'featured_on_main_page')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->boolean('featured_on_main_page')->default(true)->after('is_visible');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('brands', 'featured_on_main_page')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->dropColumn('featured_on_main_page');
            });
        }
    }
};
