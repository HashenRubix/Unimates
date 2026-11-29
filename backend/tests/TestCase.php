<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    
    public function createApplication()
    {
        $app = parent::createApplication();

        $config = $app['config'];
        $database = $config->get('database.connections.' . $config->get('database.default') . '.database');

        if ($database !== 'unimates_test') {
            throw new RuntimeException("Refusing to run tests on database '{$database}'. Use unimates_test (see .env.testing).");
        }

        return $app;
    }
}