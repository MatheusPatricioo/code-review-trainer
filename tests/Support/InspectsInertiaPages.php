<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Looks for a text anywhere in the props of an Inertia page: the safest way to prove the answer key is not there.
 */
trait InspectsInertiaPages
{
    /**
     * @param  TestResponse<Response>  $response
     */
    protected function assertPageContains(TestResponse $response, string $text): void
    {
        $this->assertStringContainsString($text, $this->pageJson($response));
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    protected function assertPageDoesNotContain(TestResponse $response, string $text): void
    {
        $this->assertStringNotContainsString($text, $this->pageJson($response));
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    private function pageJson(TestResponse $response): string
    {
        return json_encode($response->inertiaPage(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
