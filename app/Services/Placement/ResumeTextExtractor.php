<?php

declare(strict_types=1);

namespace App\Services\Placement;

use App\Exceptions\ResumeExtractionException;
use DOMDocument;
use DOMXPath;
use Smalot\PdfParser\Parser;
use Throwable;
use ZipArchive;

/**
 * Takes the plain text out of a resume, on this machine (spec, section 4.4): PDF with smalot/pdfparser, DOCX by reading
 * the document XML inside the zip. The text only goes to the local model.
 */
final class ResumeTextExtractor
{
    private const string WORD_NAMESPACE = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public function extract(string $path, string $extension): string
    {
        $text = match (strtolower($extension)) {
            'pdf' => $this->fromPdf($path),
            'docx' => $this->fromDocx($path),
            default => throw ResumeExtractionException::unsupported($extension),
        };

        $text = trim((string) preg_replace("/[ \t]+/", ' ', $text));

        if ($text === '') {
            throw ResumeExtractionException::withoutText();
        }

        return $text;
    }

    private function fromPdf(string $path): string
    {
        try {
            return (new Parser)->parseFile($path)->getText();
        } catch (Throwable $exception) {
            throw ResumeExtractionException::unreadable($exception->getMessage());
        }
    }

    /**
     * One line per paragraph (w:p), with the text runs (w:t) of each paragraph joined.
     */
    private function fromDocx(string $path): string
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw ResumeExtractionException::unreadable('not a valid DOCX file.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            throw ResumeExtractionException::unreadable('the DOCX file has no document.');
        }

        $document = new DOMDocument;

        if (! @$document->loadXML($xml, LIBXML_NONET)) {
            throw ResumeExtractionException::unreadable('the DOCX document is not valid XML.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', self::WORD_NAMESPACE);
        $lines = [];

        foreach ($xpath->query('//w:body//w:p') ?: [] as $paragraph) {
            $runs = $xpath->query('.//w:t', $paragraph) ?: [];
            $lines[] = implode('', array_map(fn ($run): string => $run->textContent, iterator_to_array($runs)));
        }

        return implode("\n", $lines);
    }
}
