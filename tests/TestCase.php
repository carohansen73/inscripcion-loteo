<?php

namespace Tests;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        // RefreshDatabase borra todas las tablas: nunca correr contra la base real.
        // Va acá (y no en setUp) para que corra antes de migrar.
        $connection = $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if (! str_ends_with($database, '_test')) {
            throw new \RuntimeException("Los tests solo pueden correr contra una base que termine en _test (actual: {$database}).");
        }

        return $app;
    }
}
