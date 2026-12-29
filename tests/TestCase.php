<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        $database = $app['config']->get(
            'database.connections.mysql.database'
        );

        if (
            ! $app->environment('testing')
            || $app['config']->get('database.default') !== 'mysql'
            || $database !== 'mini_crm_testing'
            || $app['db']->connection()->getDatabaseName()
                !== 'mini_crm_testing'
        ) {
            throw new RuntimeException(
                'Tests must use the isolated mini_crm_testing database.'
            );
        }

        return $app;
    }
}
