<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class SentryConfigurationTest extends TestCase
{
    public function test_sentry_is_disabled_in_testing_environment(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertNull(config('sentry.dsn'));
        $this->assertSame(0.0, config('sentry.traces_sample_rate'));
    }
}
