<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->unique(['branch_id', 'year']);
        });

        Schema::create('service_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 40)->unique();
            $table->foreignId('branch_id')->constrained();

            // Customer details (manual entry, stored against ticket - no customer master)
            $table->string('customer_name');
            $table->string('contact_person');
            $table->string('contact_number', 20)->index();
            $table->string('contact_email');
            $table->text('site_address');
            $table->string('city', 100);
            $table->string('pin_code', 10)->nullable();

            // Product details (manual entry - no product master)
            $table->string('product_make')->nullable();
            $table->string('product_model')->nullable();
            $table->string('product_capacity')->nullable();
            $table->string('serial_number')->nullable()->index();

            $table->text('problem_description');
            $table->foreignId('source_id')->nullable()->constrained('lookups')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('lookups')->nullOnDelete();
            $table->foreignId('priority_id')->nullable()->constrained('lookups')->nullOnDelete();
            $table->foreignId('coverage_id')->nullable()->constrained('lookups')->nullOnDelete();
            $table->foreignId('salesperson_id')->nullable()->constrained('salespersons')->nullOnDelete();
            $table->text('extra_recipients')->nullable();
            $table->string('requester_name')->nullable();
            $table->string('requester_email')->nullable();
            $table->string('principal_ref')->nullable();
            $table->json('extra_fields')->nullable(); // category-specific details
            $table->boolean('registered_publicly')->default(false);

            $table->string('status', 40)->index();
            $table->dateTime('received_at')->index();   // original request receipt
            $table->dateTime('registered_at');          // ticket registration
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();

            $table->dateTime('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('expected_next_update_at')->nullable();
            $table->unsignedTinyInteger('escalation_level')->default(1);

            $table->boolean('remote_resolution')->default(false);
            $table->text('remote_resolution_details')->nullable();
            $table->dateTime('resolved_at')->nullable();

            $table->string('confirmation_method', 20)->nullable(); // phone | email | whatsapp | signed_fsr
            $table->text('confirmation_details')->nullable();
            $table->string('confirmation_attachment')->nullable();
            $table->dateTime('customer_confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();

            // Closure info
            $table->text('spares_consumed')->nullable();
            $table->text('material_return')->nullable();
            $table->string('dra_reference')->nullable();
            $table->boolean('billing_handover')->default(false);
            $table->boolean('principal_claim_handover')->default(false);
            $table->text('new_business_opportunity')->nullable();
            $table->string('crm_reference')->nullable();
            $table->text('closure_remarks')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->text('cancel_reason')->nullable();
            $table->unsignedSmallInteger('reopen_count')->default(0);
            $table->date('pm_due_date')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'status']);
            $table->index('customer_name');
        });

        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_ticket_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->string('uploaded_by_label')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_communications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 30); // phone | email | whatsapp | in_person | internal
            $table->text('note');
            $table->timestamps();
        });

        Schema::create('ticket_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_ticket_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_label')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('ticket_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('engineer_id')->constrained();
            $table->foreignId('support_engineer_id')->nullable()->constrained('engineers')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('assigned_at');
            $table->date('planned_date');
            $table->time('planned_time')->nullable();
            $table->dateTime('expected_completion_at')->nullable();
            $table->text('instructions')->nullable();
            $table->text('tools_spares')->nullable();
            // initial | reassignment | reschedule | next_visit
            $table->string('kind', 20)->default('initial');
            $table->text('change_reason')->nullable();
            // active | accepted | declined | superseded | completed
            $table->string('status', 20)->default('active')->index();
            $table->dateTime('accepted_at')->nullable();
            $table->dateTime('declined_at')->nullable();
            $table->text('decline_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('service_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('engineer_id')->constrained();
            $table->unsignedSmallInteger('visit_no');
            $table->dateTime('travel_started_at')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            // resolved | pending | further_visit | not_resolved
            $table->string('outcome', 30)->nullable();
            $table->foreignId('pending_reason_id')->nullable()->constrained('lookups')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->decimal('start_lat', 10, 7)->nullable();
            $table->decimal('start_lng', 10, 7)->nullable();
            $table->decimal('end_lat', 10, 7)->nullable();
            $table->decimal('end_lng', 10, 7)->nullable();
            // none | submitted | verified | rejected
            $table->string('fsr_status', 20)->default('none');
            $table->dateTime('fsr_first_uploaded_at')->nullable();
            $table->timestamps();
            $table->unique(['service_ticket_id', 'visit_no']);
        });

        Schema::create('visit_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('engineer_id')->constrained();
            $table->string('role', 20)->default('primary'); // primary | support
            $table->unique(['service_visit_id', 'engineer_id']);
        });

        Schema::create('visit_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_visit_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30); // status_update | tech_support
            $table->text('note');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('fsr_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_ticket_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->string('source', 10)->default('upload'); // upload | camera
            $table->foreignId('engineer_id')->nullable()->constrained()->nullOnDelete();
            // submitted | verified | rejected | superseded
            $table->string('status', 20)->default('submitted');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('review_remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('pending_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reason_id')->nullable()->constrained('lookups')->nullOnDelete();
            $table->text('next_action');
            $table->string('responsible_person');
            $table->string('responsible_email')->nullable();
            $table->string('responsible_whatsapp', 20)->nullable();
            $table->date('expected_resolution_date')->nullable();
            $table->date('next_customer_update_date')->nullable();
            $table->text('remarks')->nullable();
            $table->boolean('is_open')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('last_reminded_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('timestamp_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_ticket_id')->constrained()->cascadeOnDelete();
            $table->string('field', 40);
            $table->dateTime('old_value')->nullable();
            $table->dateTime('new_value');
            $table->text('reason');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['timestamp_corrections', 'pending_actions', 'fsr_attachments', 'visit_updates', 'visit_participants',
            'service_visits', 'ticket_assignments', 'ticket_status_histories', 'ticket_communications',
            'ticket_attachments', 'service_tickets', 'ticket_sequences'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
