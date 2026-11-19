<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Subject;
use App\Models\Session;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SampleDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a test teacher user
        $user = User::firstOrCreate(
            ['email' => 'teacher@example.com'],
            [
                'name' => 'Test Teacher',
                'password' => Hash::make('password'),
                'role' => 'teacher'
            ]
        );

        // Create sample subjects
        $math = $user->subjects()->firstOrCreate(
            ['name' => 'Mathematics'],
            ['description' => 'Advanced Mathematics course covering algebra, geometry, and calculus']
        );

        $physics = $user->subjects()->firstOrCreate(
            ['name' => 'Physics'],
            ['description' => 'Physics fundamentals including mechanics, thermodynamics, and electromagnetism']
        );

        $chemistry = $user->subjects()->firstOrCreate(
            ['name' => 'Chemistry'],
            ['description' => 'Chemistry course covering organic and inorganic chemistry']
        );

        // Create sample sessions
        $user->sessions()->firstOrCreate(
            [
                'title' => 'Introduction to Algebra',
                'subject_id' => $math->id,
                'date' => '2026-04-15',
                'time' => '10:00'
            ],
            [
                'description' => 'Basic algebra concepts and equations',
                'location' => 'Room 101',
                'duration' => 2.0
            ]
        );

        $user->sessions()->firstOrCreate(
            [
                'title' => 'Physics Laboratory',
                'subject_id' => $physics->id,
                'date' => '2026-04-16',
                'time' => '14:00'
            ],
            [
                'description' => 'Hands-on physics experiments and measurements',
                'location' => 'Physics Lab 1',
                'duration' => 1.5
            ]
        );

        $user->sessions()->firstOrCreate(
            [
                'title' => 'Chemical Reactions',
                'subject_id' => $chemistry->id,
                'date' => '2026-04-17',
                'time' => '09:00'
            ],
            [
                'description' => 'Study of different types of chemical reactions',
                'location' => 'Chemistry Lab',
                'duration' => 2.5
            ]
        );

        $this->command->info('Sample data created successfully!');
        $this->command->info('Login with: teacher@example.com / password');
    }
}
