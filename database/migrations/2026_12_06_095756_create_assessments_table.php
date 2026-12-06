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
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_area_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('quarter');
            $table->string('type', 20);
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('scheduled_on')->nullable();
            $table->unsignedSmallInteger('total_items');
            $table->boolean('records_item_responses')->default(false);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();

            $table->index(['section_id', 'learning_area_id', 'quarter']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
