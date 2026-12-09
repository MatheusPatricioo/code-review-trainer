<?php

declare(strict_types=1);

namespace App\Http\Presenters;

/**
 * The links of the header: the main screens, and the less used ones under "Mais". Shared by the React and the Blade layouts.
 */
final class NavigationPresenter
{
    /**
     * @return array{main: list<array{label: string, url: string}>, more: list<array{label: string, url: string}>}
     */
    public function present(): array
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
