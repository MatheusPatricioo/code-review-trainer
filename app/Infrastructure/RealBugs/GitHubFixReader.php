<?php

declare(strict_types=1);

namespace App\Infrastructure\RealBugs;

use App\Exceptions\RealBugSourceUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Reads a public fix from GitHub, through the documented REST endpoints only: security advisories
 * (GET /advisories/{ghsa_id}) and issues or pull requests (GET /repos/{owner}/{repo}/issues/{number}, with the
 * patch of a pull request from its "patch_url"). Other links (e.g. a single commit) need the fix pasted in a file.
 */
final class GitHubFixReader
{
    /**
     * @throws RealBugSourceUnavailableException
     */
    public function read(string $url): string
    {
        if (preg_match('#^https://github\.com/advisories/(GHSA(?:-[a-z0-9]{4}){3})/?$#i', $url, $advisory)) {
            return $this->advisory($advisory[1]);
        }

        if (preg_match('#^https://github\.com/([\w.-]+)/([\w.-]+)/(?:issues|pull)/(\d+)/?$#', $url, $issue)) {
            return $this->issue($issue[1], $issue[2], $issue[3]);
        }

        throw new RealBugSourceUnavailableException("Only GitHub advisories, issues and pull requests are read from the link; paste the fix of {$url} in a file (4th column).");
    }

    private function advisory(string $ghsaId): string
    {
        $advisory = $this->getJson("/advisories/{$ghsaId}");
        $references = implode("\n", array_filter((array) ($advisory['references'] ?? [])));

        return trim("# {$advisory['summary']}\n\n{$advisory['description']}\n\nReferences:\n{$references}");
    }

    private function issue(string $owner, string $repository, string $number): string
    {
        $issue = $this->getJson("/repos/{$owner}/{$repository}/issues/{$number}");
        $text = "# {$issue['title']}\n\n".($issue['body'] ?? '');
        $patchUrl = $issue['pull_request']['patch_url'] ?? null;

        if (is_string($patchUrl) && str_starts_with($patchUrl, 'https://github.com/')) {
            $text .= "\n\nPatch:\n".$this->get($this->client(), $patchUrl)->body();
        }

        return trim($text);
    }

    /**
     * @return array<string, mixed>
     */
    private function getJson(string $path): array
    {
        $client = $this->client()
            ->baseUrl((string) config('real_bugs.github_api_url'))
            ->accept('application/vnd.github+json')
            ->withHeaders(['X-GitHub-Api-Version' => (string) config('real_bugs.github_api_version')]);

        return (array) $this->get($client, $path)->json();
    }

    /**
     * The host is fixed: read() only accepts links of github.com.
     *
     * @psalm-suppress TaintedInput
     */
    private function get(PendingRequest $client, string $url): Response
    {
        try {
            $response = $client->get($url);
        } catch (ConnectionException $exception) {
            throw new RealBugSourceUnavailableException("GitHub did not answer for {$url}: {$exception->getMessage()}", previous: $exception);
        }

        if (! $response->successful()) {
            throw new RealBugSourceUnavailableException("GitHub answered {$response->status()} for {$url}.");
        }

        return $response;
    }

    private function client(): PendingRequest
    {
        return Http::timeout((int) config('real_bugs.timeout_seconds'));
    }
}
