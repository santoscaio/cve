<?php

namespace Tests\Unit;

use Tests\TestCase;

class SqliteConnectionConfigTest extends TestCase
{
    public function test_sqlite_waits_for_the_shared_file_and_mysql_stays_available(): void
    {
        $sqlite = config('database.connections.sqlite');

        $this->assertSame('sqlite', $sqlite['driver']);
        $this->assertSame('WAL', $sqlite['journal_mode']);
        $this->assertSame(5000, $sqlite['busy_timeout']);
        $this->assertSame('NORMAL', $sqlite['synchronous']);
        $this->assertSame('mysql', config('database.connections.mysql.driver'));
    }
}
