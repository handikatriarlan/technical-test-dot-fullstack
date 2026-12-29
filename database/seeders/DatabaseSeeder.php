<?php

namespace Database\Seeders;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Services\DashboardStatsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Model::withoutEvents(function (): void {
            $admin = User::factory()->admin()->create([
                'name' => 'Admin DOT-Track',
                'email' => 'admin@dot-track.test',
                'password' => 'password',
                'role' => UserRole::Admin,
            ]);

            $staff = User::factory()->staff()->create([
                'name' => 'Staff DOT-Track',
                'email' => 'staff@dot-track.test',
                'password' => 'password',
                'role' => UserRole::Staff,
            ]);

            $clientDefinitions = [
                [
                    'name' => 'PT Nusantara Digital Solusi',
                    'email' => 'ops@nusantaradigital.co.id',
                    'phone' => '+6281122334455',
                    'company_address' => 'Jl. Jend. Sudirman Kav. 52, Jakarta Selatan, DKI Jakarta',
                ],
                [
                    'name' => 'PT Karya Cipta Teknologi',
                    'email' => 'hello@karyaciptatech.id',
                    'phone' => '+6281234567890',
                    'company_address' => 'Jl. Dago No. 118, Coblong, Bandung, Jawa Barat',
                ],
                [
                    'name' => 'PT Sinar Fintech Indonesia',
                    'email' => 'tech@sinarfintech.co.id',
                    'phone' => '+6281398765432',
                    'company_address' => 'Jl. H. R. Rasuna Said Blok X-5, Jakarta Selatan, DKI Jakarta',
                ],
                [
                    'name' => 'CV Studio Visual Malang',
                    'email' => 'studio@visualmalang.id',
                    'phone' => '+6281567891234',
                    'company_address' => 'Jl. Ijen No. 44, Klojen, Malang, Jawa Timur',
                ],
                [
                    'name' => 'PT Logistik Cepat Bersama',
                    'email' => 'it@logistikcepat.co.id',
                    'phone' => '+6281643218765',
                    'company_address' => 'Jl. Basuki Rahmat No. 89, Surabaya, Jawa Timur',
                ],
                [
                    'name' => 'PT Medika Sehat Nusantara',
                    'email' => 'digital@medikasehat.id',
                    'phone' => '+6281755667788',
                    'company_address' => 'Jl. Diponegoro No. 27, Semarang, Jawa Tengah',
                ],
                [
                    'name' => 'PT Agro Data Pratama',
                    'email' => 'project@agrodata.co.id',
                    'phone' => '+6281899001122',
                    'company_address' => 'Jl. Kaliurang Km. 6, Sleman, DI Yogyakarta',
                ],
                [
                    'name' => 'PT Edukasi Cerdas Mandiri',
                    'email' => 'platform@edukasicerdas.id',
                    'phone' => '+6281911223344',
                    'company_address' => 'Jl. Gatot Subroto No. 65, Denpasar, Bali',
                ],
            ];

            $clients = collect($clientDefinitions)->map(
                static fn (array $attributes): Client => Client::query()->create($attributes)
            );

            $projectDefinitions = [
                [
                    'client_index' => 0,
                    'name' => 'Corporate Web Portal Redesign',
                    'description' => 'Full redesign and CMS migration for the main public portal.',
                    'status' => ProjectStatus::InProgress,
                    'progress' => 65,
                    'deadline' => now()->addDays(14)->toDateString(),
                    'budget' => 185000000.00,
                ],
                [
                    'client_index' => 0,
                    'name' => 'Internal Knowledge Base API',
                    'description' => 'REST API service for document indexing and staff search.',
                    'status' => ProjectStatus::Completed,
                    'progress' => 100,
                    'deadline' => now()->subDays(12)->toDateString(),
                    'budget' => 92000000.00,
                ],
                [
                    'client_index' => 0,
                    'name' => 'SSO Integration Phase 2',
                    'description' => 'Add SAML 2.0 single sign-on support for enterprise subsidiaries.',
                    'status' => ProjectStatus::Pending,
                    'progress' => 5,
                    'deadline' => now()->addDays(38)->toDateString(),
                    'budget' => 74000000.00,
                ],
                [
                    'client_index' => 1,
                    'name' => 'Inventory Tracking Mobile App',
                    'description' => 'Barcode scanning app for warehouse stock verification.',
                    'status' => ProjectStatus::InProgress,
                    'progress' => 78,
                    'deadline' => now()->subDays(4)->toDateString(),
                    'budget' => 210000000.00,
                ],
                [
                    'client_index' => 1,
                    'name' => 'Vendor Procurement Dashboard',
                    'description' => 'Web dashboard to track purchase requests and vendor approvals.',
                    'status' => ProjectStatus::Completed,
                    'progress' => 100,
                    'deadline' => now()->subDays(28)->toDateString(),
                    'budget' => 135000000.00,
                ],
                [
                    'client_index' => 2,
                    'name' => 'Merchant Onboarding Flow',
                    'description' => 'KYC document upload and automated review workflow for merchants.',
                    'status' => ProjectStatus::InProgress,
                    'progress' => 52,
                    'deadline' => now()->addDays(21)->toDateString(),
                    'budget' => 320000000.00,
                ],
                [
                    'client_index' => 2,
                    'name' => 'Settlement Reconciliation Report',
                    'description' => 'Automated daily payout matching and exception export.',
                    'status' => ProjectStatus::InProgress,
                    'progress' => 40,
                    'deadline' => now()->subDays(11)->toDateString(),
                    'budget' => 165000000.00,
                ],
                [
                    'client_index' => 2,
                    'name' => 'Fraud Alert Notification Service',
                    'description' => 'Queue-based alert pipeline for suspicious transaction spikes.',
                    'status' => ProjectStatus::Pending,
                    'progress' => 0,
                    'deadline' => now()->addDays(42)->toDateString(),
                    'budget' => 148000000.00,
                ],
                [
                    'client_index' => 3,
                    'name' => 'Portfolio Showcase Website',
                    'description' => 'Minimalist editorial site with case study filtering.',
                    'status' => ProjectStatus::Completed,
                    'progress' => 100,
                    'deadline' => now()->subDays(7)->toDateString(),
                    'budget' => 42000000.00,
                ],
                [
                    'client_index' => 3,
                    'name' => 'Client Asset Review Gallery',
                    'description' => 'Private proofing gallery with approval status per deliverable.',
                    'status' => ProjectStatus::InProgress,
                    'progress' => 35,
                    'deadline' => now()->addDays(19)->toDateString(),
                    'budget' => 58000000.00,
                ],
                [
                    'client_index' => 4,
                    'name' => 'Fleet Route Monitoring Map',
                    'description' => 'Live shipment checkpoint map and ETA calculation service.',
                    'status' => ProjectStatus::InProgress,
                    'progress' => 70,
                    'deadline' => now()->addDays(8)->toDateString(),
                    'budget' => 275000000.00,
                ],
                [
                    'client_index' => 4,
                    'name' => 'Courier Proof of Delivery App',
                    'description' => 'Signature and photo capture module synced with dispatch.',
                    'status' => ProjectStatus::Completed,
                    'progress' => 100,
                    'deadline' => now()->subDays(35)->toDateString(),
                    'budget' => 118000000.00,
                ],
                [
                    'client_index' => 4,
                    'name' => 'Warehouse Billing Export Module',
                    'description' => 'Monthly PDF and CSV invoice generation per storage zone.',
                    'status' => ProjectStatus::Pending,
                    'progress' => 10,
                    'deadline' => now()->subDays(18)->toDateString(),
                    'budget' => 64000000.00,
                ],
                [
                    'client_index' => 5,
                    'name' => 'Teleconsultation Booking Portal',
                    'description' => 'Doctor scheduling interface with reminder notifications.',
                    'status' => ProjectStatus::InProgress,
                    'progress' => 82,
                    'deadline' => now()->addDays(5)->toDateString(),
                    'budget' => 195000000.00,
                ],
                [
                    'client_index' => 5,
                    'name' => 'Lab Result Download Service',
                    'description' => 'Secure tokenized PDF download endpoint for clinic patients.',
                    'status' => ProjectStatus::Completed,
                    'progress' => 100,
                    'deadline' => now()->subDays(19)->toDateString(),
                    'budget' => 88000000.00,
                ],
                [
                    'client_index' => 6,
                    'name' => 'Soil Sensor Telemetry Collector',
                    'description' => 'Ingest field moisture and pH readings into daily summaries.',
                    'status' => ProjectStatus::InProgress,
                    'progress' => 45,
                    'deadline' => now()->addDays(27)->toDateString(),
                    'budget' => 154000000.00,
                ],
                [
                    'client_index' => 6,
                    'name' => 'Harvest Yield Analytics Sheet',
                    'description' => 'Regional crop output comparison dashboard for agronomists.',
                    'status' => ProjectStatus::Pending,
                    'progress' => 0,
                    'deadline' => now()->addDays(45)->toDateString(),
                    'budget' => 112000000.00,
                ],
                [
                    'client_index' => 7,
                    'name' => 'Student Exam Proctoring Portal',
                    'description' => 'Timed online assessment runner with automatic autosave.',
                    'status' => ProjectStatus::InProgress,
                    'progress' => 58,
                    'deadline' => now()->addDays(12)->toDateString(),
                    'budget' => 176000000.00,
                ],
                [
                    'client_index' => 7,
                    'name' => 'Certificate Generator Service',
                    'description' => 'Batch PDF certificate issuing with verification QR codes.',
                    'status' => ProjectStatus::Completed,
                    'progress' => 100,
                    'deadline' => now()->subDays(22)->toDateString(),
                    'budget' => 51000000.00,
                ],
                [
                    'client_index' => 7,
                    'name' => 'Parent Progress Digest Mailer',
                    'description' => 'Weekly queued email report covering attendance and scores.',
                    'status' => ProjectStatus::InProgress,
                    'progress' => 25,
                    'deadline' => now()->addDays(31)->toDateString(),
                    'budget' => 69000000.00,
                ],
            ];

            $projects = collect($projectDefinitions)->map(
                static function (array $definition) use ($clients): Project {
                    $client = $clients->get($definition['client_index']);

                    return Project::query()->create([
                        'client_id' => $client->id,
                        'name' => $definition['name'],
                        'description' => $definition['description'],
                        'status' => $definition['status'],
                        'progress' => $definition['progress'],
                        'deadline' => $definition['deadline'],
                        'budget' => $definition['budget'],
                    ]);
                }
            );

            $initialLogs = [
                [
                    'user_id' => $admin->id,
                    'action' => 'created',
                    'subject_type' => 'Client',
                    'subject_name' => $clients[0]->name,
                    'description' => "Added client {$clients[0]->name}.",
                    'created_at' => now()->subDays(6),
                ],
                [
                    'user_id' => $admin->id,
                    'action' => 'created',
                    'subject_type' => 'Project',
                    'subject_name' => $projects[0]->name,
                    'description' => "Created project {$projects[0]->name}.",
                    'created_at' => now()->subDays(5),
                ],
                [
                    'user_id' => $staff->id,
                    'action' => 'status_changed',
                    'subject_type' => 'Project',
                    'subject_name' => $projects[1]->name,
                    'description' => "Changed status for {$projects[1]->name} to Completed.",
                    'created_at' => now()->subDays(3),
                ],
                [
                    'user_id' => $staff->id,
                    'action' => 'updated',
                    'subject_type' => 'Project',
                    'subject_name' => $projects[10]->name,
                    'description' => "Updated project {$projects[10]->name}.",
                    'created_at' => now()->subDays(2),
                ],
                [
                    'user_id' => $admin->id,
                    'action' => 'created',
                    'subject_type' => 'Project',
                    'subject_name' => $projects[13]->name,
                    'description' => "Created project {$projects[13]->name}.",
                    'created_at' => now()->subDay(),
                ],
            ];

            foreach ($initialLogs as $log) {
                ActivityLog::query()->create($log);
            }
        });

        Cache::forget(DashboardStatsService::CACHE_KEY);
    }
}
