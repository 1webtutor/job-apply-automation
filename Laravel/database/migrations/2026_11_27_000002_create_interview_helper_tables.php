<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interview_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('applications')->nullOnDelete();
            $table->foreignId('job_id')->nullable()->constrained('job_listings')->nullOnDelete();
            $table->string('title');
            $table->string('mode', 30)->default('behavioral');
            $table->string('status', 20)->default('active');
            $table->string('ai_provider', 40)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'user_id', 'status']);
        });

        Schema::create('interview_turns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('interview_session_id')->constrained('interview_sessions')->cascadeOnDelete();
            $table->string('source', 20)->default('audio');
            $table->text('question');
            $table->text('screen_context')->nullable();
            $table->text('answer');
            $table->json('bullet_points')->nullable();
            $table->text('code_snippet')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'interview_session_id', 'created_at'], 'interview_turns_org_session_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interview_turns');
        Schema::dropIfExists('interview_sessions');
    }
};
