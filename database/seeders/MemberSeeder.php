<?php

namespace Database\Seeders;

use App\Models\Member;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    /**
     * Seed the application's members.
     */
    public function run(): void
    {
        Member::factory()->count(10)->create();
    }
}
