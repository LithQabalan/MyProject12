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
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->onDelete('cascade');

            $table->string('title');

            $table->string('upload_id')->nullable();
            $table->string('asset_id')->nullable();
            $table->string('playback_id')->nullable();
            $table->string('active_session_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('uploading');
            $table->integer('duration')->default(0); // مدة الفيديو بالثواني
            $table->text('description')->nullable();
            $table->boolean('free')->default(false); // هل الفيديو مجاني أم لا
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
