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
            $job->mime_type === 'application/pdf' => [
                'type' => 'document',
                'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => base64_encode($disk->get($job->file_path))],
            ],
            in_array($job->mime_type, self::IMAGE_TYPES, true) => [
                'type' => 'image',
                'source' => ['type' => 'base64', 'media_type' => $job->mime_type, 'data' => base64_encode($disk->get($job->file_path))],
            ],
            default => [
                'type' => 'text',
                'text' => "Biodata (from a Word file):\n\n" . $this->docxText($disk->path($job->file_path)),
            ],
        };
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
