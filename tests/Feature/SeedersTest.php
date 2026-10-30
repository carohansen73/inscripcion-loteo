<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Los datos base que necesita el sitio para funcionar. Los seeders son idempotentes.
 */
class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_seeders_cargan_roles_y_becas(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertEqualsCanonicalizing(['member', 'admin', 'superadmin'], Role::pluck('name')->all());
        $this->assertSame(['study', 'transport'], Scholarship::orderBy('sort')->pluck('code')->all());
    }

    public function test_correr_los_seeders_dos_veces_no_duplica_nada(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Role::count());
        $this->assertSame(2, Scholarship::count());
    }
}
