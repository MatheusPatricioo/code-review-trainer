<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class DomainsConfigTest extends TestCase
{
    public function test_the_main_track_has_every_domain_of_the_spec(): void
    {
        $this->assertSame(
            ['fundamentals', 'design', 'architecture', 'database', 'security', 'api_http', 'async_concurrency', 'infra_docker', 'ci_cd', 'performance', 'testing', 'observability'],
            array_keys(config('domains.main')),
        );
    }

    public function test_every_domain_has_topics(): void
    {
        foreach (config('domains.main') as $domain => $topics) {
            $this->assertNotEmpty($topics, "The domain {$domain} has no topics.");
        }
    }
}
