<?php

declare(strict_types=1);

namespace App\Data;

/**
 * A validated JSON answer and the model that actually wrote it (the local one, after a fallback).
 */
final readonly class JsonLlmResponse
{
    /**
     * @param  array<mixed>  $payload
     */
    public function __construct(
        public array $payload,
        public LlmResponse $response,
    ) {}

    public function answeredBy(): string
    {
        return "{$this->response->provider}/{$this->response->model}";
    }
}
