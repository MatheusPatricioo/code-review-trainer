<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Contracts\TopicSelector;
use App\Enums\Level;
use App\Enums\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiTrackTopicsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_ai_domains_come_from_the_ai_track_file(): void
    {
        $this->assertSame(array_keys(config('tracks.ai.domains')), Track::Ai->domains());
    }

    public function test_the_ai_track_has_the_domains_of_the_specification(): void
    {
        $this->assertSame(
            ['llm_basics', 'prompting', 'tool_calling', 'agents', 'rag', 'instruction_files', 'coding_agents', 'mcp', 'evals', 'cost_performance', 'ai_security', 'ai_architecture'],
            Track::Ai->domains(),
        );
    }

    public function test_an_ai_pull_request_topic_comes_from_the_configured_topics(): void
    {
        config(['domains.ai' => ['rag' => ['permission filter on documents']]]);

        $topic = app(TopicSelector::class)->select(Track::Ai, Level::AiApplied);

        $this->assertSame(['rag', 'permission filter on documents'], [$topic->domain, $topic->topic]);
    }
}
