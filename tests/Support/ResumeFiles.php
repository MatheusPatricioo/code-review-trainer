<?php

declare(strict_types=1);

namespace Tests\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use ZipArchive;

/**
 * Small resume files written on the fly for the placement tests.
 */
final class ResumeFiles
{
    public static function pdf(string $text): string
    {
        $path = tempnam(sys_get_temp_dir(), 'resume').'.pdf';
        file_put_contents($path, Pdf::loadHTML('<p>'.e($text).'</p>')->output());

        return $path;
    }

    /**
     * @param  list<string>  $paragraphs
     */
    public static function docx(array $paragraphs): string
    {
        $path = tempnam(sys_get_temp_dir(), 'resume').'.docx';
        $body = implode('', array_map(
            fn (string $paragraph): string => '<w:p><w:r><w:t xml:space="preserve">'.htmlspecialchars($paragraph, ENT_XML1).'</w:t></w:r></w:p>',
            $paragraphs,
        ));

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$body.'</w:body></w:document>');
        $zip->close();

        return $path;
    }
}
