<?php

namespace App\Services;

class TextChunker
{
    /**
     * @param  int  $chunkSize  Target maximum character count per chunk.
     * @param  int  $overlap  Target character overlap between consecutive chunks.
     * @param  int  $minChunkSize  Minimum character count to qualify as an independent chunk.
     */
    public function __construct(
        protected int $chunkSize = 800,
        protected int $overlap = 150,
        protected int $minChunkSize = 40
    ) {
        if ($this->overlap >= $this->chunkSize) {
            $this->overlap = (int) ($this->chunkSize * 0.2);
        }
    }

    /**
     * Split text into ordered, overlapping chunks preserving sentence and paragraph boundaries.
     *
     * @return array<int, array{sequence: int, content: string, character_count: int, word_count: int}>
     */
    public function chunk(string $text): array
    {
        $text = trim($text);

        if ($text === '') {
            return [];
        }

        $totalLength = mb_strlen($text);

        if ($totalLength <= $this->chunkSize) {
            return [
                $this->formatChunk(0, $text),
            ];
        }

        // Split text into atomic units (paragraphs, then sentences)
        $units = $this->splitIntoUnits($text);

        $chunks = [];
        $currentChunk = '';

        foreach ($units as $unit) {
            $unit = trim($unit);
            if ($unit === '') {
                continue;
            }

            $unitLen = mb_strlen($unit);

            // If a single unit exceeds chunk size, split it by words or characters
            if ($unitLen > $this->chunkSize) {
                if ($currentChunk !== '') {
                    $chunks[] = trim($currentChunk);
                    $currentChunk = $this->extractOverlap($currentChunk);
                }

                $subUnits = $this->splitLongUnit($unit);
                foreach ($subUnits as $subUnit) {
                    if ($currentChunk !== '' && (mb_strlen($currentChunk) + mb_strlen($subUnit) + 1) > $this->chunkSize) {
                        $chunks[] = trim($currentChunk);
                        $currentChunk = '';
                    }
                    $currentChunk = $currentChunk === '' ? $subUnit : $currentChunk.' '.$subUnit;
                }

                continue;
            }

            $candidate = $currentChunk === '' ? $unit : $currentChunk."\n\n".$unit;

            if (mb_strlen($candidate) <= $this->chunkSize) {
                $currentChunk = $candidate;
            } else {
                if ($currentChunk !== '') {
                    $chunks[] = trim($currentChunk);
                    $overlapPrefix = $this->extractOverlap($currentChunk);
                    $currentChunk = $overlapPrefix === '' ? $unit : $overlapPrefix."\n\n".$unit;
                } else {
                    $currentChunk = $unit;
                }
            }
        }

        if ($currentChunk !== '') {
            $trimmed = trim($currentChunk);
            // Avoid adding a tiny trailing chunk if it duplicates overlap
            if (empty($chunks) || mb_strlen($trimmed) >= $this->minChunkSize) {
                $chunks[] = $trimmed;
            } elseif (! empty($chunks)) {
                // Append remaining small text to the last chunk if it fits reasonably
                $lastIndex = count($chunks) - 1;
                $merged = $chunks[$lastIndex]."\n\n".$trimmed;
                if (mb_strlen($merged) <= ($this->chunkSize * 1.3)) {
                    $chunks[$lastIndex] = $merged;
                } else {
                    $chunks[] = $trimmed;
                }
            }
        }

        // Format and index chunks
        $formatted = [];
        $sequence = 0;

        foreach ($chunks as $chunkText) {
            $chunkText = trim($chunkText);
            if ($chunkText === '') {
                continue;
            }

            $formatted[] = $this->formatChunk($sequence++, $chunkText);
        }

        return $formatted;
    }

    /**
     * Split text into semantic paragraph and sentence units.
     *
     * @return array<int, string>
     */
    protected function splitIntoUnits(string $text): array
    {
        $paragraphs = preg_split('/\n{2,}/u', $text) ?: [$text];
        $units = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            if (mb_strlen($paragraph) <= $this->chunkSize) {
                $units[] = $paragraph;
            } else {
                // Split large paragraph into sentences
                $sentences = preg_split('/(?<=[.!?])\s+/u', $paragraph) ?: [$paragraph];
                foreach ($sentences as $sentence) {
                    $sentence = trim($sentence);
                    if ($sentence !== '') {
                        $units[] = $sentence;
                    }
                }
            }
        }

        return $units;
    }

    /**
     * Split a single unit that exceeds the maximum chunk size into word-bounded pieces.
     *
     * @return array<int, string>
     */
    protected function splitLongUnit(string $unit): array
    {
        $words = preg_split('/\s+/u', $unit) ?: [$unit];
        $pieces = [];
        $currentPiece = '';

        foreach ($words as $word) {
            $wordLen = mb_strlen($word);

            // If a single word exceeds chunk size, split by character slices
            if ($wordLen > $this->chunkSize) {
                if ($currentPiece !== '') {
                    $pieces[] = $currentPiece;
                    $currentPiece = '';
                }

                $offset = 0;
                while ($offset < $wordLen) {
                    $pieces[] = mb_substr($word, $offset, $this->chunkSize);
                    $offset += $this->chunkSize;
                }

                continue;
            }

            $candidate = $currentPiece === '' ? $word : $currentPiece.' '.$word;

            if (mb_strlen($candidate) <= $this->chunkSize) {
                $currentPiece = $candidate;
            } else {
                if ($currentPiece !== '') {
                    $pieces[] = $currentPiece;
                }
                $currentPiece = $word;
            }
        }

        if ($currentPiece !== '') {
            $pieces[] = $currentPiece;
        }

        return $pieces;
    }

    /**
     * Extract a semantic overlap string from the end of a chunk.
     */
    protected function extractOverlap(string $chunk): string
    {
        if ($this->overlap <= 0) {
            return '';
        }

        $chunkLen = mb_strlen($chunk);

        if ($chunkLen <= $this->overlap) {
            return $chunk;
        }

        // Take the tail of the chunk up to overlap length
        $tail = mb_substr($chunk, -$this->overlap);

        // Try to break at a sentence boundary within the tail
        $sentencePos = mb_strpos($tail, '. ');
        if ($sentencePos !== false && $sentencePos < mb_strlen($tail) - 5) {
            return trim(mb_substr($tail, $sentencePos + 2));
        }

        // Otherwise break at a word boundary
        $firstSpace = mb_strpos($tail, ' ');
        if ($firstSpace !== false && $firstSpace < mb_strlen($tail) - 5) {
            return trim(mb_substr($tail, $firstSpace + 1));
        }

        return trim($tail);
    }

    /**
     * Format a chunk with sequence, character count, and UTF-8 safe word count.
     *
     * @return array{sequence: int, content: string, character_count: int, word_count: int}
     */
    protected function formatChunk(int $sequence, string $content): array
    {
        $charCount = mb_strlen($content);
        $wordCount = preg_match_all('/\S+/u', $content, $matches);

        return [
            'sequence' => $sequence,
            'content' => $content,
            'character_count' => $charCount,
            'word_count' => $wordCount ?: 0,
        ];
    }
}
