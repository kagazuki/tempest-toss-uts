<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 150);
            $table->string('email', 254)->unique();
            $table->string('password');
            $table->enum('role', ['student', 'coordinator', 'admin'])->default('student');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('study_programs', function (Blueprint $table) {
            $table->id();
            $table->string('program_code', 30)->unique();
            $table->string('program_name', 150);
            $table->string('faculty_name', 150);
            $table->string('campus_name', 100);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('study_program_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('student_number', 30)->unique();
            $table->enum('academic_status', ['active', 'inactive', 'alumni', 'leave'])->default('active');
            $table->year('enrollment_year')->nullable();
            $table->timestamps();
        });

        Schema::create('letter_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('letter_applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_number', 40)->unique();
            $table->foreignId('student_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('letter_type_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('document_language', ['id', 'en'])->default('id');
            $table->enum('status', ['waiting', 'approved', 'rejected', 'cancelled'])->default('waiting');
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();
            $table->index(['student_id', 'status']);
        });

        Schema::create('course_letter_details', function (Blueprint $table) {
            $table->foreignId('application_id')->primary()->constrained('letter_applications')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('course_code', 30);
            $table->string('course_name', 150);
            $table->string('class_name', 50)->nullable();
            $table->string('semester', 30)->nullable();
            $table->text('purpose_description')->nullable();
        });

        Schema::create('research_letter_details', function (Blueprint $table) {
            $table->foreignId('application_id')->primary()->constrained('letter_applications')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('research_type', 100);
            $table->string('research_title', 255);
            $table->string('institution_name', 200)->nullable();
            $table->text('purpose_description')->nullable();
        });

        Schema::create('internship_letter_details', function (Blueprint $table) {
            $table->foreignId('application_id')->primary()->constrained('letter_applications')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('company_name', 200);
            $table->string('position_name', 150)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('purpose_description')->nullable();
        });

        Schema::create('dispensation_letter_details', function (Blueprint $table) {
            $table->foreignId('application_id')->primary()->constrained('letter_applications')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('purpose', 200);
            $table->string('event_name', 200)->nullable();
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->text('purpose_description')->nullable();
        });

        Schema::create('scholarship_letter_details', function (Blueprint $table) {
            $table->foreignId('application_id')->primary()->constrained('letter_applications')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('scholarship_name', 200);
            $table->string('provider_name', 200)->nullable();
            $table->string('scholarship_period', 100)->nullable();
            $table->text('purpose_description')->nullable();
        });

        Schema::create('good_conduct_letter_details', function (Blueprint $table) {
            $table->foreignId('application_id')->primary()->constrained('letter_applications')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('purpose', 200);
            $table->text('purpose_description')->nullable();
        });

        Schema::create('competition_letter_details', function (Blueprint $table) {
            $table->foreignId('application_id')->primary()->constrained('letter_applications')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('competition_name', 200);
            $table->string('organizer_name', 200)->nullable();
            $table->string('competition_level', 100)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('purpose_description')->nullable();
        });

        Schema::create('active_letter_details', function (Blueprint $table) {
            $table->foreignId('application_id')->primary()->constrained('letter_applications')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('purpose', 200);
            $table->text('purpose_description')->nullable();
        });

        Schema::create('application_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('letter_applications')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->enum('old_status', ['waiting', 'approved', 'rejected', 'cancelled'])->nullable();
            $table->enum('new_status', ['waiting', 'approved', 'rejected', 'cancelled']);
            $table->text('note')->nullable();
            $table->timestamp('changed_at')->useCurrent();
            $table->index(['application_id', 'changed_at']);
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('letter_applications')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('approver_user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('decision', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['approver_user_id', 'decision']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        Schema::create('letter_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('letter_applications')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->enum('document_kind', ['attachment', 'issued_letter'])->default('attachment');
            $table->string('original_filename');
            $table->string('storage_path', 500);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size_bytes');
            $table->timestamp('uploaded_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_documents');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('application_status_history');
        Schema::dropIfExists('active_letter_details');
        Schema::dropIfExists('competition_letter_details');
        Schema::dropIfExists('good_conduct_letter_details');
        Schema::dropIfExists('scholarship_letter_details');
        Schema::dropIfExists('dispensation_letter_details');
        Schema::dropIfExists('internship_letter_details');
        Schema::dropIfExists('research_letter_details');
        Schema::dropIfExists('course_letter_details');
        Schema::dropIfExists('letter_applications');
        Schema::dropIfExists('letter_types');
        Schema::dropIfExists('students');
        Schema::dropIfExists('study_programs');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
