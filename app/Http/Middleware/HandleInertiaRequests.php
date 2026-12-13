<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Presenters\NavigationPresenter;
use App\Http\Presenters\Profile\PlayerPresenter;
use App\Http\Presenters\Teaching\PendingLessonPresenter;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'csrfToken' => csrf_token(),
            'flash' => fn (): array => [
                'status' => $request->session()->get('status'),
                'error' => $request->session()->get('error'),
            ],
            'navigation' => fn (): array => app(NavigationPresenter::class)->present(),
            'player' => fn (): array => app(PlayerPresenter::class)->present(),
            'pendingLesson' => fn (): ?array => app(PendingLessonPresenter::class)->present(),
            'domainLabels' => fn (): array => config('domain_labels'),
        ];
    }
}
