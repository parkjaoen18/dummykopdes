<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wa_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->text('body');
            $table->string('provider_template_id')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('wa_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id')->constrained('residents');
            $table->date('due_date');
            $table->string('schedule_type', 10); // H-3 | H+1
            $table->timestamp('scheduled_at');
            // SCHEDULED|QUEUED|SENT_TO_PROVIDER|DELIVERED|FAILED|CANCELLED|OPTED_OUT
            $table->string('status', 30)->default('SCHEDULED');
            $table->string('provider_message_id')->nullable();
            $table->string('error_code', 60)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamps();
            $table->unique(['resident_id', 'due_date', 'schedule_type']);
            $table->index(['scheduled_at', 'status']);
        });

        // Append-only. Tidak ada FK ke users agar histori tetap utuh.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('role', 20)->nullable();
            $table->string('action', 80)->index();
            $table->string('object_type', 60)->nullable();
            $table->string('object_id', 60)->nullable();
            $table->json('before_masked')->nullable();
            $table->json('after_masked')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['object_type', 'object_id']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable(); // JSON
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('kind', 20)->default('MANUAL'); // MANUAL|SCHEDULED|PRE_RESTORE
            $table->string('location')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('status', 20)->default('BACKUP_RUNNING'); // BACKUP_RUNNING|BACKUP_SUCCESS|BACKUP_FAILED
            $table->string('checksum', 64)->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('idempotency_records', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 60);
            $table->string('request_hash', 64);
            $table->longText('response_payload')->nullable();
            $table->string('status', 20)->default('PROCESSING'); // PROCESSING|COMPLETED
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_records');
        Schema::dropIfExists('backups');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('wa_reminders');
        Schema::dropIfExists('wa_templates');
    }
};
