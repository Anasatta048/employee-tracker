<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PakistaniEmployeeSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pakistani employee names (mix of male and female names)
        $pakistaniNames = [
            ['name' => 'Ahmed Khan', 'email' => 'ahmed.khan@example.com'],
            ['name' => 'Fatima Bibi', 'email' => 'fatima.bibi@example.com'],
            ['name' => 'Muhammad Ali', 'email' => 'muhammad.ali@example.com'],
            ['name' => 'Ayesha Siddiqui', 'email' => 'ayesha.siddiqui@example.com'],
            ['name' => 'Hassan Raza', 'email' => 'hassan.raza@example.com'],
            ['name' => 'Zara Ahmed', 'email' => 'zara.ahmed@example.com'],
            ['name' => 'Omar Farooq', 'email' => 'omar.farooq@example.com'],
            ['name' => 'Maryam Khan', 'email' => 'maryam.khan@example.com'],
            ['name' => 'Bilal Hussain', 'email' => 'bilal.hussain@example.com'],
            ['name' => 'Sadia Malik', 'email' => 'sadia.malik@example.com'],
            ['name' => 'Usman Qureshi', 'email' => 'usman.qureshi@example.com'],
            ['name' => 'Nadia Javed', 'email' => 'nadia.javed@example.com'],
            ['name' => 'Tariq Mahmood', 'email' => 'tariq.mahmood@example.com'],
            ['name' => 'Amina Shah', 'email' => 'amina.shah@example.com'],
            ['name' => 'Saad Butt', 'email' => 'saad.butt@example.com'],
            ['name' => 'Hina Aslam', 'email' => 'hina.aslam@example.com'],
            ['name' => 'Fahad Iqbal', 'email' => 'fahad.iqbal@example.com'],
            ['name' => 'Sana Ullah', 'email' => 'sana.ullah@example.com'],
            ['name' => 'Rashid Khan', 'email' => 'rashid.khan@example.com'],
            ['name' => 'Khadija Akhtar', 'email' => 'khadija.akhtar@example.com'],
        ];

        foreach ($pakistaniNames as $employee) {
            User::create([
                'name' => $employee['name'],
                'email' => $employee['email'],
                'password' => Hash::make('password'),
                'role' => 'employee',
                'is_approved' => true,
                'email_verified_at' => now(),
            ]);
        }

        // Create a few more test users with different scenarios
        User::create([
            'name' => 'Test Employee',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'employee',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Pending Employee',
            'email' => 'pending@example.com',
            'password' => Hash::make('password'),
            'role' => 'employee',
            'is_approved' => false,
            'email_verified_at' => now(),
        ]);
    }
}