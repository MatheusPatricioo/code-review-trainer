<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Services\PullRequests\DomainInterleaver;
use PHPUnit\Framework\TestCase;

class DomainInterleaverTest extends TestCase
{
    private const array TRACK_DOMAINS = ['database', 'security', 'design'];

    private DomainInterleaver $interleaver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->interleaver = new DomainInterleaver(maxInARow: 2);
    }

    public function test_after_two_reviews_of_the_same_domain_the_next_one_leaves_that_domain_out(): void
    {
        $allowed = $this->interleaver->allowedDomains([], self::TRACK_DOMAINS, ['database', 'database', 'security']);

        $this->assertSame(['security', 'design'], $allowed);
    }

    public function test_after_two_different_domains_any_domain_is_allowed(): void
    {
        $this->assertSame([], $this->interleaver->allowedDomains([], self::TRACK_DOMAINS, ['database', 'security']));
    }

    public function test_after_a_single_review_any_domain_is_allowed(): void
    {
        $this->assertSame([], $this->interleaver->allowedDomains([], self::TRACK_DOMAINS, ['database']));
    }

    public function test_the_focus_domains_lose_the_repeated_domain(): void
    {
        $allowed = $this->interleaver->allowedDomains(['database', 'security'], self::TRACK_DOMAINS, ['database', 'database']);

        $this->assertSame(['security'], $allowed);
    }

    public function test_the_focus_domains_stay_when_nothing_repeats(): void
    {
        $allowed = $this->interleaver->allowedDomains(['database', 'security'], self::TRACK_DOMAINS, ['database', 'security']);

        $this->assertSame(['database', 'security'], $allowed);
    }

    public function test_a_single_focus_domain_is_kept_because_there_is_nothing_to_mix_with(): void
    {
        $allowed = $this->interleaver->allowedDomains(['database'], self::TRACK_DOMAINS, ['database', 'database']);

        $this->assertSame(['database'], $allowed);
    }
}
