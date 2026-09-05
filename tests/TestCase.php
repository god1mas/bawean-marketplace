<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        if ($app['config']->get('database.default') !== 'mysql'
            || $app['config']->get('database.connections.mysql.database') !== 'bawean_marketplace_test') {
            throw new \RuntimeException('Foundation tests require the dedicated MySQL bawean_marketplace_test database.');
        }

        return $app;
    }
}
