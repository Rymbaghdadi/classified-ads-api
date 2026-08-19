<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();

            $table->bigInteger('external_id');
            $table->string('attribute');
            $table->string('name');
            $table->string('value_type')->nullable();
            $table->string('filter_type')->nullable(); 
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('group_index')->nullable();
            $table->unsignedInteger('display_priority')->nullable();
            $table->decimal('min_value', 15, 2)->nullable();
            $table->decimal('max_value', 15, 2)->nullable();
            $table->unsignedInteger('min_length')->nullable();
            $table->unsignedInteger('max_length')->nullable();
            $table->string('state')->default('active');
            $table->timestamps();

            $table->unique(['category_id', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_fields');
    }
};