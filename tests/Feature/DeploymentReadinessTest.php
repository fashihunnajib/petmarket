<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_is_idempotent_without_faker(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('email', 'test@example.com')->count());
        $this->assertSame(1, User::where('email', 'admin@petmarket.test')->count());
        $this->assertSame(1, User::where('email', 'tenant@petmarket.test')->count());
        $this->assertSame(1, User::where('email', 'petonar@petmarket.test')->count());
        $this->assertGreaterThanOrEqual(3, Tenant::count());
    }
}
