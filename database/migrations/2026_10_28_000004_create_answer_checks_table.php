<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('answer_checks', function (Blueprint $table): void {
            $table->id();
            $table->string('title')->nullable();
            $table->text('answer_text');
            $table->json('sources');
            $table->boolean('supported');
            $table->json('unsupported_spans');
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answer_checks');
    }
};
