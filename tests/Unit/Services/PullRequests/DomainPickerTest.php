<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Services\PullRequests\DomainPicker;
use PHPUnit\Framework\TestCase;

class DomainPickerTest extends TestCase
{
    private DomainPicker $domainPicker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->domainPicker = new DomainPicker;
    }

    public function test_it_does_not_pick_the_domain_of_the_previous_pull_request(): void
    {
        $this->assertSame('security', $this->domainPicker->pick(['database', 'security'], previousDomain: 'database'));
    }

    public function test_it_picks_one_of_the_domains_when_there_is_no_previous_pull_request(): void
    {
        $this->assertContains($this->domainPicker->pick(['database', 'security'], previousDomain: null), ['database', 'security']);
    }

    public function test_it_repeats_the_domain_when_it_is_the_only_one(): void
    {
        $this->assertSame('database', $this->domainPicker->pick(['database'], previousDomain: 'database'));
    }
}
