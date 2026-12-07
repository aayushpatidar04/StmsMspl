<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escalation_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_ticket_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->string('type', 30)->default('acknowledgement');
            $table->dateTime('escalated_at');
            $table->unsignedInteger('working_minutes')->default(0);
            $table->unsignedInteger('elapsed_minutes')->default(0);
            $table->text('recipients')->nullable();
            $table->timestamps();
            // Prevents duplicate escalation notifications per level
            $table->unique(['service_ticket_id', 'type', 'level']);
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 60)->index();
            $table->string('channel', 20); // email | whatsapp | dashboard
            $table->string('recipient');
            $table->string('recipient_name')->nullable();
            $table->string('subject')->nullable();
            $table->longText('body')->nullable();
            $table->json('payload')->nullable(); // WA template params, attachment path, etc.
            $table->string('dedupe_key')->nullable()->unique();
            // queued | sent | failed | skipped
            $table->string('status', 20)->default('queued')->index();
            $table->string('provider_message_id')->nullable();
            $table->string('delivery_status', 30)->nullable(); // from WhatsApp webhook
            $table->text('error')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_ticket_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('level', 20)->default('info');
            $table->dateTime('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });

        Schema::create('access_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token_hash', 64)->unique();
            $table->foreignId('service_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('engineer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_assignment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('purpose', 20)->default('engineer');
            $table->dateTime('expires_at');
            $table->dateTime('revoked_at')->nullable();
            $table->string('otp_hash')->nullable();
            $table->dateTime('otp_expires_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->dateTime('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('integration_logs', function (Blueprint $table) {
            $table->id();
            $table->string('service', 30); // smtp | whatsapp | google_sheets
            $table->string('action', 60);
            $table->boolean('success');
            $table->text('message')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_label')->nullable();
            $table->string('action', 80);
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'integration_logs', 'access_tokens', 'alerts', 'notification_logs', 'escalation_histories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
