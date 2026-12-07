<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('head_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('director_id')->nullable()->constrained('users')->nullOnDelete();
            // Alternate escalation authorities (notified together with primary)
            $table->foreignId('alt_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('alt_head_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('alt_director_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Which branches a coordinator / manager may access
        Schema::create('branch_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['branch_id', 'user_id']);
        });

        Schema::create('working_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday ... 6 = Saturday
            $table->boolean('is_working')->default(true);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable(); // shorter end time = half-day
            $table->unique(['branch_id', 'weekday']);
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete(); // null = company-wide
            $table->date('date');
            $table->string('name');
            // holiday | special_working | half_day
            $table->string('type', 20)->default('holiday');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->timestamps();
            $table->index(['date', 'branch_id']);
        });

        Schema::create('engineers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('mobile', 20);
            $table->string('whatsapp', 20)->nullable();
            $table->string('email')->nullable();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('reporting_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('skills')->nullable();
            // available | on_leave | busy | unavailable
            $table->string('availability', 20)->default('available');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('salespersons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('email');
            $table->string('mobile', 20)->nullable();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reporting_manager_name')->nullable();
            $table->string('reporting_manager_email')->nullable();
            $table->boolean('notify_ticket_updates')->default(true);
            $table->boolean('receive_summary')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Configurable masters: source, category, priority, coverage, pending_reason
        Schema::create('lookups', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index();
            $table->string('code', 40);
            $table->string('name');
            $table->string('color', 20)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('requires_site_visit')->default(true); // categories only
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['type', 'code']);
        });

        Schema::create('escalation_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete(); // null = default
            $table->unsignedTinyInteger('level'); // 2, 3, 4
            $table->decimal('working_hours', 6, 2);
            $table->unique(['branch_id', 'level']);
        });

        Schema::create('sla_configs', function (Blueprint $table) {
            $table->id();
            // acknowledgement | assignment | acceptance | attendance | resolution | fsr_submission | closure
            $table->string('metric', 30);
            $table->foreignId('priority_id')->nullable()->constrained('lookups')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('lookups')->nullOnDelete();
            $table->foreignId('coverage_id')->nullable()->constrained('lookups')->nullOnDelete();
            $table->decimal('working_hours', 7, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('event', 60);
            $table->string('channel', 20); // email | whatsapp
            $table->string('subject')->nullable();
            $table->text('body');
            $table->string('wa_template_name')->nullable(); // approved WhatsApp template
            $table->string('wa_template_lang', 10)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['event', 'channel']);
        });

        Schema::create('sales_report_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('frequency', 10)->default('daily'); // daily | weekly | monthly
            $table->time('send_time')->default('09:00:00');
            $table->unsignedTinyInteger('weekday')->nullable(); // weekly
            $table->unsignedTinyInteger('month_day')->nullable(); // monthly
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('send_to_salespersons')->default(true);
            $table->boolean('send_to_managers')->default(false); // reporting manager copy
            $table->text('extra_recipients')->nullable();
            $table->boolean('attach_excel')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['sales_report_schedules', 'notification_templates', 'sla_configs', 'escalation_configs', 'lookups',
            'salespersons', 'engineers', 'holidays', 'working_schedules', 'branch_user', 'branches', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
