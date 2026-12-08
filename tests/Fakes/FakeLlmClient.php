<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Contracts\LlmClient;
use App\Data\LlmRequest;
use App\Data\LlmResponse;
use RuntimeException;
use Throwable;

/**
 * Returns pre-programmed answers (or failures) in order and keeps every request it received.
 */
final class FakeLlmClient implements LlmClient
{
    /** @var list<string|Throwable> */
    private array $queuedContents = [];

    /** @var list<LlmRequest> */
    private array $receivedRequests = [];

    public function queueResponse(string $content): self
    {
        $this->queuedContents[] = $content;

        return $this;
    }

    public function queueFailure(Throwable $failure): self
    {
        $this->queuedContents[] = $failure;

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

        $next = array_shift($this->queuedContents);

        if ($next instanceof Throwable) {
            throw $next;
        }

        return new LlmResponse($next, provider: 'fake', model: 'fake-model');
    }

    /**
     * @return list<LlmRequest>
     */
    public function receivedRequests(): array
    {
        return $this->receivedRequests;
    }
}
