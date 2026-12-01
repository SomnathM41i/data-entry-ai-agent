<?php

namespace App\Services;

use App\Exceptions\ExtractionFailed;
use App\Models\DataEntryJob;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Turns an uploaded file into a content block for the Claude API.
 * PDFs and images are sent as they are; Word files are sent as text.
 */
class BiodataReader
{
    private const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function contentBlock(DataEntryJob $job): array
    {
        $disk = Storage::disk(config('agent.upload.disk'));

        if (! $disk->exists($job->file_path)) {
            throw new ExtractionFailed('The uploaded file could not be found. Please upload it again.');
        }

        return match (true) {
            $job->mime_type === 'application/pdf' => $this->pdfBlock($disk->get($job->file_path)),
            in_array($job->mime_type, self::IMAGE_TYPES, true) => $this->imageBlock($disk->get($job->file_path), $job->mime_type),
            $job->mime_type === 'text/plain' => [
                'type' => 'text',
                'text' => "Biodata (from a text file):\n\n" . $this->plainText($disk->get($job->file_path)),
            ],
            default => [
                'type' => 'text',
                'text' => "Biodata (from a Word file):\n\n" . $this->docxText($disk->path($job->file_path)),
            ],
        };
    }

    /**
     * Every PDF page costs tokens, and a real biodata is 1-3 pages, so
     * long documents are stopped before they reach the AI.
     */
    private function pdfBlock(string $bytes): array
    {
        $pages = preg_match_all('/\/Type\s*\/Page(?!s)/', $bytes);
        $max = config('agent.limits.max_pdf_pages');

        if ($pages > $max) {
            throw new ExtractionFailed("This PDF has $pages pages. A biodata should be at most $max pages. Upload only the biodata pages.");
        }

        return [
            'type' => 'document',
            'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => base64_encode($bytes)],
        ];
    }

    /**
     * Phone photos are often 4000px+ wide. The AI scales them down anyway,
     * so shrinking first sends a smaller request and never costs more tokens.
     */
    private function imageBlock(string $bytes, string $mime): array
    {
        $max = config('agent.limits.image_max_px');
        $image = @imagecreatefromstring($bytes);

        if ($image !== false && max(imagesx($image), imagesy($image)) > $max) {
            $scale = $max / max(imagesx($image), imagesy($image));
            $resized = imagescale($image, (int) round(imagesx($image) * $scale), (int) round(imagesy($image) * $scale));

            ob_start();
            imagejpeg($resized, null, 85);
            [$bytes, $mime] = [ob_get_clean(), 'image/jpeg'];
        }

        return [
            'type' => 'image',
            'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => base64_encode($bytes)],
        ];
    }

    private function plainText(string $bytes): string
    {
        // Text copied from WhatsApp or old editors may not be UTF-8
        if (! mb_check_encoding($bytes, 'UTF-8')) {
            $bytes = mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');
        }

        $text = trim($bytes);
        if (mb_strlen($text) < 20) {
            throw new ExtractionFailed('This text file is almost empty.');
        }

        return $text;
    }

    /**
     * A .docx is a zip; the text lives in word/document.xml.
     */
    private function docxText(string $path): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true || ($xml = $zip->getFromName('word/document.xml')) === false) {
            throw new ExtractionFailed('This Word file could not be opened. Try saving it as PDF and upload again.');
        }
        $zip->close();

        // Keep paragraph, line and table-cell breaks so labels stay next to their values
        $xml = preg_replace(['/<\/w:p>/', '/<w:br[^>]*>/', '/<\/w:tc>/'], ["\n", "\n", ' | '], $xml);
        $text = trim(html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8'));

        if (mb_strlen($text) < 20) {
            throw new ExtractionFailed('This Word file has almost no text. If it contains a picture of the biodata, upload the picture instead.');
        }

        return $text;
    }
}
