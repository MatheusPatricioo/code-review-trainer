<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Contracts\LlmClient;
use App\Data\LlmRequest;
use App\Data\LlmResponse;
use RuntimeException;

/**
 * Returns pre-programmed answers in order and keeps every request it received.
 */
final class FakeLlmClient implements LlmClient
{
    /** @var list<string> */
    private array $queuedContents = [];

    /** @var list<LlmRequest> */
    private array $receivedRequests = [];

    public function queueResponse(string $content): self
    {
        $this->queuedContents[] = $content;

        return $this;
    }

    /**
     * @param  array<mixed>  $payload
     */
    public function queueJsonResponse(array $payload): self
    {
        return $this->queueResponse(json_encode($payload, JSON_THROW_ON_ERROR));
    }

    public function send(LlmRequest $request): LlmResponse
    {
        $this->receivedRequests[] = $request;

        if ($this->queuedContents === []) {
            throw new RuntimeException('FakeLlmClient has no queued response left.');
        }

        return new LlmResponse(array_shift($this->queuedContents), provider: 'fake', model: 'fake-model');
    }

    /**
     * @return list<LlmRequest>
     */
    public function receivedRequests(): array
    {
        return $this->receivedRequests;
    }
}
