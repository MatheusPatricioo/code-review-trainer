<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Placement;

use App\Exceptions\ResumeExtractionException;
use App\Services\Placement\ResumeTextExtractor;
use Tests\Support\ResumeFiles;
use Tests\TestCase;

class ResumeTextExtractorTest extends TestCase
{
    private ResumeTextExtractor $extractor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extractor = new ResumeTextExtractor;
    }

    public function test_it_reads_the_text_of_a_pdf(): void
    {
        $path = ResumeFiles::pdf('PHP developer with Laravel');

        $this->assertStringContainsString('PHP developer with Laravel', $this->extractor->extract($path, 'pdf'));
    }

    public function test_it_reads_each_paragraph_of_a_docx_on_its_own_line(): void
    {
        $path = ResumeFiles::docx(['Back-end developer', 'PHP for 5 years']);

        $this->assertSame("Back-end developer\nPHP for 5 years", $this->extractor->extract($path, 'docx'));
    }

    public function test_it_refuses_other_formats(): void
    {
        $this->expectException(ResumeExtractionException::class);

        $this->extractor->extract(ResumeFiles::docx(['PHP']), 'txt');
    }

    public function test_it_fails_clearly_on_a_broken_docx(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'resume');
        file_put_contents($path, 'not a zip');

        $this->expectException(ResumeExtractionException::class);

        $this->extractor->extract($path, 'docx');
    }

    public function test_it_fails_clearly_on_a_broken_pdf(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'resume');
        file_put_contents($path, 'not a pdf');

        $this->expectException(ResumeExtractionException::class);

        $this->extractor->extract($path, 'pdf');
    }

    public function test_a_resume_without_text_fails_clearly(): void
    {
        $this->expectExceptionObject(ResumeExtractionException::withoutText());

        $this->extractor->extract(ResumeFiles::docx(['', '  ']), 'docx');
    }
}
