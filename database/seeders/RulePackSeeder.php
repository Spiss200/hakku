<?php

namespace Database\Seeders;

use App\Services\RulePackService;
use Illuminate\Database\Seeder;

class RulePackSeeder extends Seeder
{
    public function run(): void
    {
        app(RulePackService::class)->syncToDatabase();
    }
}
