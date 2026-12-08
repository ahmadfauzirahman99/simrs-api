<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simulation_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('external_id', 100);
            $table->string('request_id', 100)->nullable();
            $table->char('request_hash', 64);
            $table->string('allocation_scope', 150)->nullable();
            $table->json('payload');
            $table->timestamps();
            $table->unique(['user_id', 'kind', 'external_id']);
            $table->unique(['user_id', 'kind', 'request_id']);
            $table->index(['user_id', 'kind', 'allocation_scope'], 'simulation_allocation_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulation_records');
    }
};
