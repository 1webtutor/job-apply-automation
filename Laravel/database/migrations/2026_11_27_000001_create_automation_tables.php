<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('default_mode', 20)->default('assisted');
            $table->unsignedTinyInteger('min_match_score')->default(70);
            $table->unsignedSmallInteger('max_daily_applies')->default(25);
            $table->json('allowed_portals')->default('["linkedin","indeed","naukri","workday","lever","greenhouse"]');
            $table->boolean('pause_on_unknown_questions')->default(true);
            $table->boolean('pause_before_submit')->default(true);
            $table->boolean('auto_use_ai_answers')->default(false);
            $table->string('preferred_ai_provider', 40)->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'user_id']);
        });

        Schema::create('automation_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->nullable()->constrained('job_listings')->nullOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('applications')->nullOnDelete();
            $table->foreignId('resume_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->string('portal', 50);
            $table->string('job_url', 2048);
            $table->string('job_title')->nullable();
            $table->string('company_name')->nullable();
            $table->string('mode', 20)->default('assisted');
            $table->string('status', 30)->default('queued');
            $table->string('pause_reason', 60)->nullable();
            $table->unsignedTinyInteger('match_score')->nullable();
            $table->json('filled_fields')->nullable();
            $table->json('unresolved_questions')->nullable();
            $table->json('logs')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'user_id', 'status']);
            $table->index(['organization_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_runs');
        Schema::dropIfExists('automation_rules');
    }
};
