<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('eyebrow')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('cta_text', 100)->nullable();
            $table->string('cta_url')->default('#about');
            $table->string('image_path');
            $table->string('image_alt')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->json('variants')->nullable();
            $table->decimal('shade', 3, 2)->default(0.60);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_visible', 'position']);
        });

        $homeMediaPath = database_path('seed-data/home-media.php');
        $homeMedia = is_file($homeMediaPath) ? require $homeMediaPath : [];
        $slides = $homeMedia['hero_slides'] ?? [];

        if ($slides !== [] && DB::table('hero_slides')->count() === 0) {
            $now = now();
            foreach ($slides as $position => $slide) {
                DB::table('hero_slides')->insert([
                    'eyebrow' => $slide['eyebrow'] ?? null,
                    'title' => $slide['title'],
                    'description' => $slide['description'] ?? null,
                    'cta_text' => $slide['cta_text'] ?? null,
                    'cta_url' => $slide['cta_url'] ?? '#about',
                    'image_path' => $slide['image_path'],
                    'image_alt' => $slide['image_alt'] ?? null,
                    'width' => $slide['width'] ?? null,
                    'height' => $slide['height'] ?? null,
                    'variants' => isset($slide['variants']) ? json_encode($slide['variants']) : null,
                    'shade' => $slide['shade'] ?? 0.60,
                    'position' => $position + 1,
                    'is_visible' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};
