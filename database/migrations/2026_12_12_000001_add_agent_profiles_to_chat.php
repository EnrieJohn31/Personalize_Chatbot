<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedInteger('version')->default(1);
            $table->text('persona');
            $table->text('guardrails')->nullable();
            $table->json('blocked_phrases');
            $table->boolean('tools_enabled')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });

        Schema::table('conversations', function (Blueprint $table): void {
            // A chat keeps its rules even when its owner edits or removes the original agent.
            $table->json('agent_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropColumn('agent_snapshot');
        });
        Schema::dropIfExists('agent_profiles');
    }
};
