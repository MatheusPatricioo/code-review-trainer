<?php

declare(strict_types=1);

namespace Tests\Feature\Frontend;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SharedPropsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_main_navigation_starts_with_the_training_screens(): void
    {
        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigation.main.0', ['label' => 'Dashboard', 'url' => route('dashboard')])
            ->where('navigation.main.1', ['label' => 'Review', 'url' => route('pull-requests.index')])
            ->etc());
    }

    public function test_the_less_used_screens_go_to_the_more_menu(): void
    {
        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigation.more.0', ['label' => 'Perfil', 'url' => route('profile.show')])
            ->has('navigation.more', 5)
            ->etc());
    }

    public function test_every_page_gets_the_flash_error(): void
    {
        $this->withSession(['error' => 'Nenhum PR passou na validação a tempo.'])
            ->get(route('pull-requests.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('flash', ['status' => null, 'error' => 'Nenhum PR passou na validação a tempo.'])
                ->etc());
    }
}
