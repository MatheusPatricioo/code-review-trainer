<?php

declare(strict_types=1);

namespace Tests;

use App\Modules\Payments\Contracts\PaymentGateway;
use App\Shared\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Fakes\FakePaymentGateway;
use Tests\Fakes\FrozenClock;

abstract class TestCase extends BaseTestCase
{
    protected FakePaymentGateway $gateway;

    protected FrozenClock $clock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gateway = new FakePaymentGateway;
        $this->clock = new FrozenClock(CarbonImmutable::parse('2026-03-02 12:00:00', 'UTC'));
        $this->app->instance(PaymentGateway::class, $this->gateway);
        $this->app->instance(Clock::class, $this->clock);
    }
}
