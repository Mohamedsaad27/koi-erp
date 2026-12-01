<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TestDatabaseConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tests_run_on_a_dedicated_mysql_testing_database(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertStringEndsWith('_testing', DB::connection()->getDatabaseName());
    }

    public function test_migrations_run_on_the_testing_database(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
    }
}
