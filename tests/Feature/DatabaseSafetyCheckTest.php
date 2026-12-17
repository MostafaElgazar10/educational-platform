<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSafetyCheckTest extends TestCase
{
    public function test_phpunit_uses_only_the_test_database(): void
    {
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('mysql', DB::connection()->getName());

        $this->assertSame(
            '127.0.0.1',
            config('database.connections.mysql.host')
        );

        $this->assertSame(
            '3306',
            (string) config('database.connections.mysql.port')
        );

        $this->assertSame(
            'educational_platform_test',
            config('database.connections.mysql.database')
        );

        $this->assertSame(
            '',
            (string) config('database.connections.mysql.url')
        );

        $this->assertSame(
            '',
            (string) config('database.connections.mysql.unix_socket')
        );

        $database = DB::selectOne('SELECT DATABASE() AS db_name');

        $this->assertSame(
            'educational_platform_test',
            $database->db_name
        );
    }
}
