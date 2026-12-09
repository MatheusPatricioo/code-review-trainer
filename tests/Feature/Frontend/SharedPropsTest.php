<?php

declare(strict_types=1);

namespace Tests\Feature\Frontend;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SharedPropsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_gets_the_navigation(): void
    {
        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigation.3', ['label' => 'Review', 'url' => route('pull-requests.index')])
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
