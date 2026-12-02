<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // PHPUnit force=true hanya menulis $_ENV/putenv; Laravel membaca $_SERVER lebih dulu.
        $_SERVER = array_merge($_SERVER, $_ENV);

        if (env('DB_CONNECTION', 'sqlite') !== 'sqlite') {
            throw new \RuntimeException('Test dibatalkan: DB_CONNECTION bukan sqlite ('.env('DB_CONNECTION').'). Ini akan menghapus DB asli.');
        }

        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }
}
