<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must never reach the live matrimonial website database
        if (filled(config('database.connections.matrimonial.host'))
            && config('database.connections.matrimonial.driver') !== 'sqlite') {
            $this->fail('Tests are pointed at a real matrimonial database. Check phpunit.xml.');
        }
    }
}
