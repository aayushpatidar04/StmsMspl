<?php

namespace Database\Seeders;

use App\Models\Lookup;
use App\Models\NotificationTemplate;
use App\Models\SalesReportSchedule;
use App\Models\SlaConfig;
use App\Support\NotificationEvents;
use Illuminate\Database\Seeder;

/**
 * Seeds configuration lists and defaults. Safe to run more than once.
 * Demo data: php artisan db:seed --class=DemoDataSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $lists = [
            'source' => [
                'phone' => 'Customer phone call', 'email' => 'Customer email', 'whatsapp' => 'Customer WhatsApp message',
                'sales_team' => 'Sales Team', 'engineer' => 'Service Engineer', 'internal' => 'Internal team member',
                'crm' => 'CRM', 'principal' => 'Principal company', 'web_form' => 'Website service request form',
            ],
            'category' => [
                'site_visit_new_requirement' => 'Site Visit for New Requirement', 'installation' => 'Installation',
                'commissioning' => 'Commissioning', 'warranty_service' => 'Warranty Service',
                'out_of_warranty_service' => 'Out of Warranty Service', 'preventive_maintenance' => 'Preventive Maintenance',
                'breakdown_service' => 'Breakdown Service', 'battery_replacement' => 'Battery Replacement',
                'shifting_reinstallation' => 'Shifting and Reinstallation', 'load_test' => 'Load Test',
                'principal_service_request' => 'Principal Company Service Request', 'remote_support' => 'Remote Technical Support',
            ],
            'coverage' => [
                'warranty' => 'Warranty', 'camc' => 'Comprehensive AMC', 'ncamc' => 'Non-Comprehensive AMC',
                'out_of_warranty' => 'Out of Warranty', 'chargeable' => 'Chargeable Service', 'principal' => 'Principal Company Service',
            ],
            'priority' => ['critical' => 'Critical', 'high' => 'High', 'normal' => 'Normal', 'scheduled' => 'Scheduled'],
            'pending_reason' => [
                'further_visit' => 'Further Visit Required', 'wip' => 'Work in Progress', 'spares' => 'Awaiting Spare Parts',
                'customer_approval' => 'Awaiting Customer Approval', 'site_readiness' => 'Awaiting Site Readiness',
                'principal_support' => 'Awaiting Principal Support', 'tech_support' => 'Awaiting Technical Support',
                'srf_crm' => 'SRF Raised in CRM', 'awaiting_fsr' => 'Awaiting FSR', 'other' => 'Other',
            ],
        ];
        $colors = ['critical' => 'danger', 'high' => 'warning', 'normal' => 'primary', 'scheduled' => 'info'];
        foreach ($lists as $type => $items) {
            $i = 0;
            foreach ($items as $code => $name) {
                Lookup::firstOrCreate(['type' => $type, 'code' => $code], [
                    'name' => $name, 'sort_order' => ++$i * 10, 'color' => $colors[$code] ?? null,
                    'requires_site_visit' => ! in_array($code, ['remote_support'], true), 'is_active' => true,
                ]);
            }
        }

        // Default notification templates (editable in Admin > Notification Templates)
        foreach (NotificationEvents::DEFAULTS as $key => [$subject, $body]) {
            [$event, $channel] = explode('.', $key);
            NotificationTemplate::firstOrCreate(['event' => $event, 'channel' => $channel], ['subject' => $subject, 'body' => $body, 'is_active' => true]);
        }

        // Example SLA targets (working hours) – adjust to customer commitments
        if (! SlaConfig::exists()) {
            foreach ([['acknowledgement', null, 2], ['assignment', null, 4], ['acceptance', null, 5], ['attendance', 'critical', 4],
                ['attendance', 'high', 8], ['attendance', null, 16], ['resolution', null, 48], ['fsr_submission', null, 52], ['closure', null, 72]] as [$m, $p, $h]) {
                SlaConfig::create(['metric' => $m, 'priority_id' => $p ? Lookup::idFor('priority', $p) : null, 'working_hours' => $h, 'is_active' => true]);
            }
        }

        SalesReportSchedule::firstOrCreate(['name' => 'Daily Sales Team summary'], [
            'frequency' => 'daily', 'send_time' => '09:15:00', 'send_to_salespersons' => true, 'attach_excel' => true, 'is_active' => true,
        ]);
    }
}
