<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->text('synopsis')->nullable()->after('genre');
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('correct_media_id')->constrained('media')->cascadeOnDelete();
            $table->json('choice_ids');
            $table->foreignId('selected_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('is_correct')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_questions');

        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn('synopsis');
        });
    }
};
