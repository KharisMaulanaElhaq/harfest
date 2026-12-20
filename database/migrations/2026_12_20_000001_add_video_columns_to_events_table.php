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
        Schema::table('events', function (Blueprint $table) {
            $table->string('hero_video')->nullable()->after('banner');
            $table->string('hero_video_url', 500)->nullable()->after('hero_video');
            $table->json('memory_video_urls')->nullable()->after('hero_video_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['hero_video', 'hero_video_url', 'memory_video_urls']);
        });
    }
};
