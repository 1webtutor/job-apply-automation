<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->unsignedInteger('monthly_price_cents')->default(0);
            $table->unsignedInteger('annual_price_cents')->default(0);
            $table->json('limits');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('organizations', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['owner_id', 'status']);
        });

        Schema::create('organization_user', function (Blueprint $table): void {
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('member');
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            $table->primary(['organization_id', 'user_id']);
            $table->index(['user_id', 'role']);
        });

        Schema::create('teams', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['organization_id', 'name']);
        });

        Schema::create('team_user', function (Blueprint $table): void {
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('joined_at')->nullable();
            $table->primary(['team_id', 'user_id']);
        });

        Schema::create('candidate_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('full_name');
            $table->text('email');
            $table->text('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('designation')->nullable();
            $table->string('current_company')->nullable();
            $table->decimal('total_experience_years', 5, 2)->nullable();
            $table->decimal('relevant_experience_years', 5, 2)->nullable();
            $table->text('current_salary')->nullable();
            $table->text('expected_salary')->nullable();
            $table->string('notice_period')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('github_url')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->json('technical_skills')->default('[]');
            $table->json('databases')->default('[]');
            $table->json('frameworks')->default('[]');
            $table->json('cloud_technologies')->default('[]');
            $table->json('devops_skills')->default('[]');
            $table->json('soft_skills')->default('[]');
            $table->json('education')->default('[]');
            $table->json('certifications')->default('[]');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['organization_id', 'user_id']);
            $table->index(['organization_id', 'updated_at']);
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_version_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->string('kind', 30);
            $table->string('category')->nullable();
            $table->string('name');
            $table->string('original_name');
            $table->string('disk')->default('private');
            $table->string('path');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('version')->default(1);
            $table->json('tags')->default('[]');
            $table->json('metadata')->default('{}');
            $table->unsignedBigInteger('preview_count')->default(0);
            $table->unsignedBigInteger('download_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'kind', 'created_at']);
            $table->index(['organization_id', 'category']);
        });

        Schema::create('job_listings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->string('company');
            $table->text('url');
            $table->string('platform')->nullable();
            $table->string('location')->nullable();
            $table->string('package')->nullable();
            $table->string('recruiter_name')->nullable();
            $table->string('recruiter_email')->nullable();
            $table->text('description')->nullable();
            $table->json('tags')->default('[]');
            $table->timestamp('saved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'created_at']);
            $table->index(['organization_id', 'platform', 'created_at']);
            $table->index(['organization_id', 'company', 'title']);
        });

        Schema::create('applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->nullable()->constrained('job_listings')->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('cover_letter_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->string('title');
            $table->string('company');
            $table->text('job_url');
            $table->string('platform')->nullable();
            $table->string('location')->nullable();
            $table->string('package')->nullable();
            $table->string('recruiter_name')->nullable();
            $table->string('recruiter_email')->nullable();
            $table->string('status', 30)->default('saved');
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('follow_up_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'status', 'updated_at']);
            $table->index(['organization_id', 'follow_up_at']);
            $table->index(['organization_id', 'applied_at']);
            $table->index(['organization_id', 'platform', 'status']);
        });

        Schema::create('application_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['organization_id', 'application_id', 'created_at']);
        });

        Schema::create('interviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('starts_at');
            $table->string('type', 50)->nullable();
            $table->string('round', 100)->nullable();
            $table->string('interviewer')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'starts_at']);
        });

        Schema::create('answer_library_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->text('normalized_question');
            $table->text('answer');
            $table->string('category', 100)->default('general');
            $table->decimal('confidence', 5, 4)->default(1);
            $table->string('approval_status', 20)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedInteger('usage_count')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'approval_status', 'category']);
            $table->index(['organization_id', 'updated_at']);
        });

        Schema::create('cover_letter_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->nullable();
            $table->json('tags')->default('[]');
            $table->longText('content');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('previous_version_id')->nullable()->constrained('cover_letter_templates')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'category']);
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'read_at', 'created_at']);
        });

        Schema::create('usage_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('metric', 50);
            $table->unsignedInteger('quantity')->default(1);
            $table->json('context')->default('{}');
            $table->timestamp('recorded_at');
            $table->index(['organization_id', 'metric', 'recorded_at']);
        });

        Schema::create('ai_provider_connections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('provider', 30);
            $table->text('credentials')->nullable();
            $table->json('configuration')->default('{}');
            $table->boolean('is_enabled')->default(false);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'provider']);
        });

        Schema::create('automation_connections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('adapter', 50);
            $table->string('status', 30)->default('disabled');
            $table->json('configuration')->default('{}');
            $table->timestamps();
            $table->unique(['organization_id', 'adapter']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_connections');
        Schema::dropIfExists('ai_provider_connections');
        Schema::dropIfExists('usage_events');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('cover_letter_templates');
        Schema::dropIfExists('answer_library_entries');
        Schema::dropIfExists('interviews');
        Schema::dropIfExists('application_status_histories');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('job_listings');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('candidate_profiles');
        Schema::dropIfExists('team_user');
        Schema::dropIfExists('teams');
        Schema::dropIfExists('organization_user');
        Schema::dropIfExists('organizations');
        Schema::dropIfExists('plans');
    }
};
