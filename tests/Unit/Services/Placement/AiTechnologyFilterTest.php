<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Placement;

use App\Data\TechnicalProfile;
use App\Data\TechnologyExperience;
use App\Enums\DeclaredLevel;
use App\Services\Placement\AiTechnologyFilter;
use PHPUnit\Framework\TestCase;

class AiTechnologyFilterTest extends TestCase
{
    private AiTechnologyFilter $filter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->filter = new AiTechnologyFilter(['llm', 'openai', 'rag', 'ai', 'prism']);
    }

    public function test_it_keeps_only_the_ai_technologies(): void
    {
        $profile = $this->profile(['PHP', 'OpenAI API', 'Laravel', 'Prism']);

        $this->assertSame(['OpenAI API', 'Prism'], $this->names($this->filter->keepAiTechnologies($profile)));
    }

    public function test_a_keyword_must_be_a_whole_word(): void
    {
        $this->assertSame([], $this->names($this->filter->keepAiTechnologies($this->profile(['Maintenance', 'Storage']))));
    }

    public function test_the_match_ignores_the_case(): void
    {
        $this->assertSame(['LLM agents'], $this->names($this->filter->keepAiTechnologies($this->profile(['LLM agents']))));
    }

    public function test_it_keeps_the_declared_level_and_the_roles(): void
    {
        $filtered = $this->filter->keepAiTechnologies($this->profile(['PHP']));

        $this->assertSame([DeclaredLevel::Senior, ['back-end']], [$filtered->declaredLevel, $filtered->roles]);
    }

    public function test_a_list_with_an_ai_technology_has_ai_experience(): void
    {
        $this->assertTrue($this->filter->hasAiExperience($this->profile(['PHP', 'RAG'])));
    }

    public function test_a_list_without_ai_technologies_has_no_ai_experience(): void
    {
        $this->assertFalse($this->filter->hasAiExperience($this->profile(['PHP', 'Laravel'])));
    }

    /**
     * @param  list<string>  $names
     */
    private function profile(array $names): TechnicalProfile
    {
        return new TechnicalProfile(array_map(fn (string $name): TechnologyExperience => new TechnologyExperience($name, 2.0), $names), DeclaredLevel::Senior, ['back-end']);
    }

    /**
     * @return list<string>
     */
    private function names(TechnicalProfile $profile): array
    {
        return array_map(fn (TechnologyExperience $technology): string => $technology->name, $profile->technologies);
    }
}
