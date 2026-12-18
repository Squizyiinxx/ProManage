<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Projects;
use App\Models\Tasks;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class projectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $client = Client::first();
        $manager = User::whereHas('roles', fn ($q) => $q->where('name', 'manager'))->first()
            ?? User::first();
        $assignee = User::whereHas('roles', fn ($q) => $q->where('name', 'tim'))->first()
            ?? $manager;

        if (! $client || ! $manager) {
            return;
        }

        $projectsData = [
            [
                'name' => 'Project Alpha',
                'description' => 'Core platform revamp and cloud migration roadmap.',
                'status' => 'in_progress',
                'started_at' => Carbon::now()->subDays(14),
                'deadline' => Carbon::now()->addDays(21),
            ],
            [
                'name' => 'Client Portal Redesign',
                'description' => 'Modernize self-service reporting portal for enterprise clients.',
                'status' => 'planned',
                'started_at' => Carbon::now()->addDays(3),
                'deadline' => Carbon::now()->addDays(45),
            ],
            [
                'name' => 'Q4 Security Audit',
                'description' => 'Annual RBAC review, penetration testing, and compliance sign-off.',
                'status' => 'completed',
                'started_at' => Carbon::now()->subDays(40),
                'deadline' => Carbon::now()->subDays(5),
            ],
        ];

        $createdProjects = [];
        foreach ($projectsData as $data) {
            $createdProjects[] = Projects::firstOrCreate(
                ['name' => $data['name']],
                [
                    'description' => $data['description'],
                    'client_id' => $client->id,
                    'manager_id' => $manager->id,
                    'status' => $data['status'],
                    'started_at' => $data['started_at'],
                    'deadline' => $data['deadline'],
                    'is_active' => true,
                ]
            );
        }

        if (empty($createdProjects)) {
            return;
        }

        $tasksData = [
            [
                'title' => 'Finalize API contract',
                'description' => 'Review OpenAPI specification and confirm pagination schemas.',
                'project_id' => $createdProjects[0]->id,
                'status' => 'in_progress',
                'priority' => 'high',
                'due_date' => Carbon::now()->addDays(4),
            ],
            [
                'title' => 'Prepare UI wireframes',
                'description' => 'Deliver interactive Figma prototypes for client sign-off.',
                'project_id' => $createdProjects[1]->id,
                'status' => 'pending',
                'priority' => 'medium',
                'due_date' => Carbon::now()->addDays(10),
            ],
            [
                'title' => 'Archive audit evidence',
                'description' => 'Export signed compliance checklist and store PDF attachments.',
                'project_id' => $createdProjects[2]->id,
                'status' => 'completed',
                'priority' => 'low',
                'due_date' => Carbon::now()->subDays(6),
            ],
        ];

        foreach ($tasksData as $task) {
            Tasks::firstOrCreate(
                ['title' => $task['title']],
                [
                    'description' => $task['description'],
                    'created_by' => $manager->id,
                    'project_id' => $task['project_id'],
                    'assigned_to' => $assignee?->id,
                    'status' => $task['status'],
                    'priority' => $task['priority'],
                    'due_date' => $task['due_date'],
                ]
            );
        }
    }
}
