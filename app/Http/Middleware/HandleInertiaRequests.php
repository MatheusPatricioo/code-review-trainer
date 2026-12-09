<?php

declare(strict_types=1);

namespace App\Http\Middleware;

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
        ];
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    private function navigation(): array
    {
        $links = [
            'Dashboard' => 'dashboard',
            'Perfil' => 'profile.show',
            'Leitura' => 'reading.index',
            'Review' => 'pull-requests.index',
            'Meus erros' => 'mistakes.index',
            'Relatórios' => 'reports.index',
            'Auditoria' => 'audits.index',
            'Prova de nível' => 'level-exams.index',
            'Nivelamento' => 'placement.index',
            'Configurações' => 'settings.edit',
        ];

        return array_map(
            fn (string $label, string $routeName): array => ['label' => $label, 'url' => route($routeName)],
            array_keys($links),
            $links,
        );
    }
}
