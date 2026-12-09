<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Presenters\Profile\PlayerPresenter;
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
            'navigation' => fn (): array => $this->navigation(),
            'player' => fn (): array => app(PlayerPresenter::class)->present(),
        ];
    }

    /**
     * The training screens stay in the bar; the ones I open less often go to the "more" menu.
     *
     * @return array{main: list<array{label: string, url: string}>, more: list<array{label: string, url: string}>}
     */
    private function navigation(): array
    {
        return [
            'main' => $this->links([
                'Dashboard' => 'dashboard',
                'Review' => 'pull-requests.index',
                'Leitura' => 'reading.index',
                'Meus erros' => 'mistakes.index',
                'Prova de nível' => 'level-exams.index',
            ]),
            'more' => $this->links([
                'Perfil' => 'profile.show',
                'Relatórios' => 'reports.index',
                'Auditoria' => 'audits.index',
                'Nivelamento' => 'placement.index',
                'Configurações' => 'settings.edit',
            ]),
        ];
    }

    /**
     * @param  array<string, string>  $routeNamesByLabel
     * @return list<array{label: string, url: string}>
     */
    private function links(array $routeNamesByLabel): array
    {
        return array_map(
            fn (string $label, string $routeName): array => ['label' => $label, 'url' => route($routeName)],
            array_keys($routeNamesByLabel),
            $routeNamesByLabel,
        );
    }
}
