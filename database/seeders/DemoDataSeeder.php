<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Engineer;
use App\Models\Holiday;
use App\Models\Lookup;
use App\Models\Salesperson;
use App\Models\User;
use App\Models\WorkingSchedule;
use App\Services\TicketService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Realistic sample data for testing / pilot training. NOT for production.
 * Demo user passwords are randomly generated and printed once to the console.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
        $password = Str::password(12, symbols: false);

        $mk = fn ($name, $email, $role, $mobile) => User::firstOrCreate(['email' => $email], [
            'name' => $name, 'role' => $role, 'mobile' => $mobile, 'is_active' => true, 'password' => $password,
        ]);
        $director = $mk('Rajesh Mehta', 'director@demo.mspl.local', 'service_director', '9820000001');
        $head = $mk('Sunil Shah', 'head@demo.mspl.local', 'service_head', '9820000002');

        $branchDefs = [
            ['MUM', 'Mumbai', 'Andheri East, Mumbai 400069'], ['PUN', 'Pune', 'Shivajinagar, Pune 411005'],
            ['AHM', 'Ahmedabad', 'Navrangpura, Ahmedabad 380009'], ['SUR', 'Surat', 'Athwa Lines, Surat 395007'],
        ];
        $engNames = ['Amit Patil', 'Vikas Jadhav', 'Rohit Desai', 'Imran Shaikh', 'Kiran More', 'Nilesh Pawar', 'Prakash Rathod', 'Deepak Solanki'];
        $spNames = ['Priya Kulkarni', 'Anil Joshi', 'Sneha Iyer', 'Manoj Agarwal'];
        $e = 0;
        foreach ($branchDefs as $i => [$code, $name, $addr]) {
            $lc = strtolower($code);
            $coord = $mk("$name Coordinator", "coord.$lc@demo.mspl.local", 'service_coordinator', '98200001'.($i + 1).'0');
            $mgr = $mk("$name Service Manager", "manager.$lc@demo.mspl.local", 'service_manager', '98200002'.($i + 1).'0');
            $branch = Branch::firstOrCreate(['code' => $code], [
                'name' => $name, 'address' => $addr, 'phone' => '022-4000000'.$i, 'email' => "service.$lc@demo.mspl.local",
                'coordinator_id' => $coord->id, 'manager_id' => $mgr->id, 'head_id' => $head->id, 'director_id' => $director->id, 'is_active' => true,
            ]);
            $branch->users()->syncWithoutDetaching([$coord->id, $mgr->id]);
            foreach (range(0, 6) as $d) {
                WorkingSchedule::firstOrCreate(['branch_id' => $branch->id, 'weekday' => $d], [
                    'is_working' => $d !== 0, 'start_time' => '09:30:00', 'end_time' => $d === 6 ? '14:00:00' : '18:00:00',
                ]);
            }
            foreach ([0, 1] as $k) {
                $n = $engNames[$e++];
                Engineer::firstOrCreate(['code' => 'ENG'.str_pad((string) $e, 3, '0', STR_PAD_LEFT)], [
                    'name' => $n, 'mobile' => '97000000'.str_pad((string) $e, 2, '0', STR_PAD_LEFT), 'branch_id' => $branch->id,
                    'reporting_manager_id' => $mgr->id, 'skills' => $k ? 'UPS, Batteries' : 'UPS, Inverter, Solar', 'availability' => 'available', 'is_active' => true,
                ]);
            }
            Salesperson::firstOrCreate(['code' => 'SP'.($i + 1)], [
                'name' => $spNames[$i], 'email' => 'sales'.($i + 1).'@demo.mspl.local', 'mobile' => '96000000'.($i + 1).'0',
                'branch_id' => $branch->id, 'reporting_manager_name' => 'Sales Head', 'reporting_manager_email' => 'saleshead@demo.mspl.local',
            ]);
        }
        Holiday::firstOrCreate(['date' => now()->year.'-08-15', 'branch_id' => null], ['name' => 'Independence Day', 'type' => 'holiday']);
        Holiday::firstOrCreate(['date' => now()->year.'-10-02', 'branch_id' => null], ['name' => 'Gandhi Jayanti', 'type' => 'holiday']);

        // Sample tickets (notifications will be queued; they fail harmlessly until SMTP/WhatsApp are configured)
        $svc = app(TicketService::class);
        $coord = User::where('email', 'coord.mum@demo.mspl.local')->first();
        $samples = [
            ['Shree Hospital', 'Dr. Kale', '9876500001', 'UPS showing battery fault alarm, backup only 2 minutes', 'Emerson', 'Liebert GXT', '10 kVA', 'GXT10K2301'],
            ['Apex Textiles Pvt Ltd', 'Mr. Patel', '9876500002', 'Inverter not switching to battery mode during power cut', 'Microtek', 'MT-5000', '5 kVA', 'MT5K88123'],
            ['City Bank – Fort Branch', 'Ms. Rao', '9876500003', 'Preventive maintenance visit due as per AMC', 'APC', 'Smart-UPS SRT', '6 kVA', 'APC6K44120'],
            ['Greenfield School', 'Principal', '9876500004', 'Battery bank replacement required – batteries swollen', 'Exide', 'EP 100', '100 Ah x 16', null],
        ];
        foreach ($samples as $k => [$cust, $person, $phone, $problem, $make, $model, $cap, $serial]) {
            $svc->register([
                'branch_id' => Branch::where('code', 'MUM')->value('id'), 'customer_name' => $cust, 'contact_person' => $person,
                'contact_number' => $phone, 'contact_email' => 'customer'.($k + 1).'@example.com', 'site_address' => 'Plot '.(10 + $k).', MIDC',
                'city' => 'Mumbai', 'pin_code' => '400093', 'product_make' => $make, 'product_model' => $model, 'product_capacity' => $cap,
                'serial_number' => $serial, 'problem_description' => $problem, 'source_id' => Lookup::idFor('source', 'phone'),
                'priority_id' => Lookup::idFor('priority', $k === 0 ? 'critical' : 'normal'),
                'salesperson_id' => Salesperson::where('code', 'SP1')->value('id'), 'received_at' => now()->subHours(3 - $k),
            ], $coord, false);
        }

        $this->command?->warn('Demo users created (all share this password – change after first login): '.$password);
        $this->command?->line('  director@demo.mspl.local, head@demo.mspl.local, coord.mum@demo.mspl.local, manager.mum@demo.mspl.local, …');
    }
}
