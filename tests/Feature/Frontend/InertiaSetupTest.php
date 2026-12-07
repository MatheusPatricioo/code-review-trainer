<?php

declare(strict_types=1);

namespace Tests\Feature\Frontend;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Http\Kernel;
use Tests\TestCase;

class InertiaSetupTest extends TestCase
{
    public function test_web_routes_go_through_the_inertia_middleware(): void
    {
        $webMiddleware = $this->app->make(Kernel::class)->getMiddlewareGroups()['web'];

        $this->assertContains(HandleInertiaRequests::class, $webMiddleware);
    }

    public function test_inertia_uses_the_app_root_view(): void
    {
        $this->assertSame('app', (new HandleInertiaRequests)->rootView(request()));
    }
}
