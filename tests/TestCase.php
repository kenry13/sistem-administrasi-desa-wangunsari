<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $testingDatabaseConnection = (string) getenv('DB_CONNECTION');
        $testingDatabaseName = (string) getenv('DB_DATABASE');

        if ($testingDatabaseConnection !== 'mysql' || ! str_ends_with($testingDatabaseName, '_test')) {
            throw new \RuntimeException(sprintf(
                'Tes dihentikan demi keamanan: DB_CONNECTION harus "mysql" dan DB_DATABASE harus berakhiran "_test" (nilai saat ini: connection="%s", database="%s").',
                $testingDatabaseConnection,
                $testingDatabaseName,
            ));
        }

        parent::setUp();
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
