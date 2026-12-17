<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSafetyCheckTest extends TestCase
{
    public function test_phpunit_uses_only_the_test_database(): void
    {
        $this->assertSame('mysql', config('database.default'));

        $this->assertSame(
            'educational_platform_test',
            config('database.connections.mysql.database')
        );

        $database = DB::selectOne('SELECT DATABASE() AS db_name');

        $this->assertSame(
            'educational_platform_test',
            $database->db_name
        );
    }
}
