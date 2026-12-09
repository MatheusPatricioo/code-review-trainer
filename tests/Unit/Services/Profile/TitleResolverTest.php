<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Profile;

use App\Enums\Level;
use App\Enums\Theme;
use App\Enums\TitlePosition;
use App\Services\Profile\TitleResolver;
use Tests\TestCase;

class TitleResolverTest extends TestCase
{
    private TitleResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new TitleResolver(config('themes.themes'), lateFromDifficulty: 4);
    }

    public function test_reading_is_iniciante_in_the_neutral_theme(): void
    {
        $this->assertSame('Iniciante', $this->resolver->resolve(Level::Reading, 1, Theme::Neutral)->name);
    }

    public function test_the_start_of_dev_1_is_estagiario_in_the_neutral_theme(): void
    {
        $this->assertSame('Estagiário', $this->resolver->resolve(Level::Dev1, 3, Theme::Neutral)->name);
    }

    public function test_the_end_of_dev_1_is_junior_in_the_neutral_theme(): void
    {
        $this->assertSame('Júnior', $this->resolver->resolve(Level::Dev1, 4, Theme::Neutral)->name);
    }

    public function test_the_start_of_dev_2_is_pleno_in_the_neutral_theme(): void
    {
        $this->assertSame('Pleno', $this->resolver->resolve(Level::Dev2, 1, Theme::Neutral)->name);
    }

    public function test_the_end_of_dev_2_is_senior_in_the_neutral_theme(): void
    {
        $this->assertSame('Sênior', $this->resolver->resolve(Level::Dev2, 5, Theme::Neutral)->name);
    }

    public function test_dev_3_is_especialista_in_the_neutral_theme(): void
    {
        $this->assertSame('Especialista', $this->resolver->resolve(Level::Dev3, 1, Theme::Neutral)->name);
    }

    public function test_reading_is_novato_in_the_rpg_theme(): void
    {
        $this->assertSame('Novato', $this->resolver->resolve(Level::Reading, 1, Theme::Rpg)->name);
    }

    public function test_the_start_of_dev_1_is_aprendiz_in_the_rpg_theme(): void
    {
        $this->assertSame('Aprendiz', $this->resolver->resolve(Level::Dev1, 3, Theme::Rpg)->name);
    }

    public function test_the_end_of_dev_1_is_escudeiro_in_the_rpg_theme(): void
    {
        $this->assertSame('Escudeiro', $this->resolver->resolve(Level::Dev1, 4, Theme::Rpg)->name);
    }

    public function test_the_start_of_dev_2_is_guerreiro_in_the_rpg_theme(): void
    {
        $this->assertSame('Guerreiro', $this->resolver->resolve(Level::Dev2, 1, Theme::Rpg)->name);
    }

    public function test_the_end_of_dev_2_is_mestre_in_the_rpg_theme(): void
    {
        $this->assertSame('Mestre', $this->resolver->resolve(Level::Dev2, 5, Theme::Rpg)->name);
    }

    public function test_dev_3_is_lendario_in_the_rpg_theme(): void
    {
        $this->assertSame('Lendário', $this->resolver->resolve(Level::Dev3, 1, Theme::Rpg)->name);
    }

    public function test_the_neutral_theme_has_no_icon(): void
    {
        $this->assertNull($this->resolver->resolve(Level::Dev2, 1, Theme::Neutral)->icon);
    }

    public function test_the_rpg_theme_has_an_icon(): void
    {
        $this->assertNotNull($this->resolver->resolve(Level::Dev2, 1, Theme::Rpg)->icon);
    }

    public function test_the_next_title_of_the_start_of_dev_1_is_the_end_of_dev_1(): void
    {
        $title = $this->resolver->resolve(Level::Dev1, 1, Theme::Rpg);

        $this->assertSame('Escudeiro', $this->resolver->next($title, Theme::Rpg)?->name);
    }

    public function test_the_last_title_has_no_next(): void
    {
        $this->assertNull($this->resolver->next($this->resolver->resolve(Level::Dev3, 5, Theme::Neutral), Theme::Neutral));
    }

    public function test_ai_fundamentals_is_dev_ia_iniciante_in_the_neutral_theme(): void
    {
        $this->assertSame('Dev IA Iniciante', $this->resolver->resolve(Level::AiFundamentals, 5, Theme::Neutral)->name);
    }

    public function test_ai_applied_is_dev_ia_aplicado_in_the_neutral_theme(): void
    {
        $this->assertSame('Dev IA Aplicado', $this->resolver->resolve(Level::AiApplied, 1, Theme::Neutral)->name);
    }

    public function test_ai_architecture_is_arquiteto_de_ia_in_the_neutral_theme(): void
    {
        $this->assertSame('Arquiteto de IA', $this->resolver->resolve(Level::AiArchitecture, 1, Theme::Neutral)->name);
    }

    public function test_the_next_ai_title_stays_in_the_ai_track(): void
    {
        $title = $this->resolver->resolve(Level::AiFundamentals, 1, Theme::Neutral);

        $this->assertSame('Dev IA Aplicado', $this->resolver->next($title, Theme::Neutral)?->name);
    }

    public function test_the_last_ai_title_has_no_next(): void
    {
        $this->assertNull($this->resolver->next($this->resolver->resolve(Level::AiArchitecture, 1, Theme::Neutral), Theme::Neutral));
    }

    public function test_the_neutral_theme_has_a_title_for_every_position(): void
    {
        $this->assertSame(array_column(TitlePosition::cases(), 'value'), array_keys(config('themes.themes.neutral.titles')));
    }

    public function test_the_rpg_theme_has_a_title_for_every_position(): void
    {
        $this->assertSame(array_column(TitlePosition::cases(), 'value'), array_keys(config('themes.themes.rpg.titles')));
    }
}
