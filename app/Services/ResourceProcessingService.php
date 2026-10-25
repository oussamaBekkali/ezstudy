<?php

namespace App\Services;

use App\Enums\ProcessingStatus;
use App\Models\Resource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

class ResourceProcessingService
{
    public function __construct(
        protected TextChunker $chunker = new TextChunker,
        protected ?PdfParser $pdfParser = null
    ) {
        $this->pdfParser ??= new PdfParser;
    }

    /**
     * Process a resource: extract text, normalize, chunk, and update database.
     */
    public function process(Resource $resource): bool
    {
        // Set initial processing status
        $resource->update([
            'processing_status' => ProcessingStatus::Processing,
            'processing_error' => null,
        ]);

        try {
            $extractedText = $this->extractText($resource);

            if ($extractedText === null || trim($extractedText) === '') {
                $error = match ($resource->type) {
                    'pdf' => 'No extractable text was found in this PDF. Scanned documents or image-only PDFs are not currently supported.',
                    'txt' => 'The uploaded text file does not contain readable text.',
                    default => 'This text note does not contain any content.',
                };

                $this->failProcessing($resource, $error);

                return false;
            }

            $normalizedText = $this->normalizeText($extractedText);

            if (trim($normalizedText) === '') {
                $this->failProcessing($resource, 'No usable text could be extracted from this resource.');

                return false;
            }

            // Generate chunks
            $chunkData = $this->chunker->chunk($normalizedText);

            if (empty($chunkData)) {
                $this->failProcessing($resource, 'Unable to generate content chunks from the extracted text.');

                return false;
            }

            // Save chunks and update resource atomically
            DB::transaction(function () use ($resource, $normalizedText, $chunkData) {
                // Delete existing chunks on reprocessing to avoid duplicates
                $resource->chunks()->delete();

                // Create new chunks
                $resource->chunks()->createMany($chunkData);

                // Update resource with processed text and status
                $resource->update([
                    'content' => $normalizedText,
                    'processing_status' => ProcessingStatus::Processed,
                    'processing_error' => null,
                    'processed_at' => now(),
                ]);
            });

            return true;
        } catch (Throwable $e) {
            Log::warning('Resource processing failed', [
                'resource_id' => $resource->id,
                'type' => $resource->type,
                'message' => $e->getMessage(),
            ]);

            $safeMessage = match ($resource->type) {
                'pdf' => 'The PDF document could not be parsed. The file may be corrupted, encrypted, or invalid.',
                'txt' => 'The text file could not be read from storage.',
                default => 'An error occurred while processing this text note.',
            };

            $this->failProcessing($resource, $safeMessage);

            return false;
        }
    }

    /**
     * Extract raw text based on resource type.
     */
    protected function extractText(Resource $resource): ?string
    {
        if ($resource->isText()) {
            return $resource->content;
        }

        if (! $resource->file_path || ! Storage::disk('local')->exists($resource->file_path)) {
            throw new \RuntimeException('Resource file not found on disk.');
        }

        if ($resource->isTxt()) {
            return Storage::disk('local')->get($resource->file_path);
        }

        if ($resource->isPdf()) {
            $fileContent = Storage::disk('local')->get($resource->file_path);

            $pdf = $this->pdfParser->parseContent($fileContent);

            return $pdf->getText();
        }

        return null;
    }

    /**
     * Conservatively normalize text: preserve paragraphs without arbitrary rewrites.
     */
    public function normalizeText(string $text): string
    {
        // Convert CRLF and CR to LF
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Strip non-printable ASCII control characters except \t and \n
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? $text;

        // Trim trailing whitespace on each line
        $lines = explode("\n", $text);
        $lines = array_map(fn ($line) => rtrim($line, " \t"), $lines);
        $text = implode("\n", $lines);

        // Collapse 3 or more consecutive newlines into 2 (standard paragraph break)
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Mark resource as failed with a safe, user-facing error message.
     */
    protected function failProcessing(Resource $resource, string $safeError): void
    {
        DB::transaction(function () use ($resource, $safeError) {
            $resource->chunks()->delete();

            $resource->update([
                'processing_status' => ProcessingStatus::Failed,
                'processing_error' => $safeError,
                'processed_at' => null,
            ]);
        });
    }
}
