<?php

namespace Database\Seeders;

use App\Enums\MemberStatus;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clientUser = User::firstOrCreate(
            ['email' => 'elena.reyes@example.com'],
            [
                'name' => 'Elena Reyes',
                'role' => UserRole::Client,
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $members = [
            [
                'user_id' => $clientUser->id,
                'member_code' => 'LIB-1001',
                'name' => 'Elena Reyes',
                'email' => 'elena.reyes@example.com',
                'phone' => '0917-555-0101',
                'address' => '14 Rizal Avenue, Quezon City',
                'status' => MemberStatus::Active,
                'joined_at' => now()->subMonths(8)->toDateString(),
            ],
            [
                'user_id' => null,
                'member_code' => 'LIB-1002',
                'name' => 'Marco Santos',
                'email' => 'marco.santos@example.com',
                'phone' => '0917-555-0102',
                'address' => '88 Mabini Street, Makati',
                'status' => MemberStatus::Active,
                'joined_at' => now()->subMonths(5)->toDateString(),
            ],
            [
                'user_id' => null,
                'member_code' => 'LIB-1003',
                'name' => 'Clara Mendoza',
                'email' => 'clara.mendoza@example.com',
                'phone' => '0917-555-0103',
                'address' => '23 Bonifacio Drive, Pasig',
                'status' => MemberStatus::Active,
                'joined_at' => now()->subMonths(3)->toDateString(),
            ],
            [
                'user_id' => null,
                'member_code' => 'LIB-1004',
                'name' => 'Julian Cruz',
                'email' => 'julian.cruz@example.com',
                'phone' => '0917-555-0104',
                'address' => '5 Katipunan Road, Quezon City',
                'status' => MemberStatus::Suspended,
                'joined_at' => now()->subYear()->toDateString(),
            ],
        ];

        foreach ($members as $member) {
            Member::firstOrCreate(
                ['member_code' => $member['member_code']],
                $member,
            );
        }
    }
}
