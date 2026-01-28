<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Mockery;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Register dummy JSON_AGG function for SQLite tests (returns null)
        if (DB::getDriverName() === 'sqlite') {
            DB::getPdo()->sqliteCreateAggregate(
                'JSON_AGG',
                function ($step, $value) {
                    // Step function - just accumulate (does nothing)
                    return null;
                },
                function ($final) {
                    // Final function - return null
                    return null;
                },
                1 // Number of arguments
            );
        }
    }
    
    protected function tearDown(): void
    {
        // Clean up Mockery mocks, especially alias/overload mocks that persist globally
        // Alias mocks replace class definitions and can leak into other tests
        // Force complete cleanup by closing and resetting the container
        $container = Mockery::getContainer();
        if ($container !== null) {
            // Close all mocks first
            $container->mockery_close();

            // Use reflection to clear internal mock storage completely
            $reflection = new \ReflectionClass($container);

            // Clear _mocks array if it exists
            if ($reflection->hasProperty('_mocks')) {
                $mocksProperty = $reflection->getProperty('_mocks');
                $mocksProperty->setAccessible(true);
                $mocksProperty->setValue($container, []);
            }

            // Clear _namedMocks if it exists (used for alias mocks)
            // This is critical - alias mocks store their replacements here
            if ($reflection->hasProperty('_namedMocks')) {
                $namedMocksProperty = $reflection->getProperty('_namedMocks');
                $namedMocksProperty->setAccessible(true);
                $namedMocksProperty->setValue($container, []);
            }

            // Also try to clear _instances if it exists
            if ($reflection->hasProperty('_instances')) {
                $instancesProperty = $reflection->getProperty('_instances');
                $instancesProperty->setAccessible(true);
                $instancesProperty->setValue($container, []);
            }
        } else {
            Mockery::close();
        }

        parent::tearDown();
    }
}
