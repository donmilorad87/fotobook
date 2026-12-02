<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * The Docker container exports DB_CONNECTION=mariadb and APP_ENV=production, which win over phpunit.xml.
     * Tests must never touch that database (RefreshDatabase would wipe it), so the test values are set here.
     */
    private const TEST_ENV = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:'];

    public function createApplication()
    {
        foreach (self::TEST_ENV as $name => $value) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }

        $app = parent::createApplication();

        if ($app['config']->get('database.default') !== 'sqlite') {
            throw new RuntimeException('Tests must run on in-memory SQLite, not on '.$app['config']->get('database.default'));
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Pages render without a Vite build (public/build is not in git).
        $this->withoutVite();
    }
}
