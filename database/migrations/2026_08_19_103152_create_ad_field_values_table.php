<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_field_id')->constrained();
            $table->text('value');
            $table->timestamps();

            $table->index(['ad_id', 'category_field_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_field_values');
    }
};