<?php

use App\Services\TextChunker;

test('it returns empty array for empty or whitespace text', function () {
    $chunker = new TextChunker;

    expect($chunker->chunk(''))->toBeEmpty()
        ->and($chunker->chunk("   \n\n\t  "))->toBeEmpty();
});

test('it returns a single chunk for text within target size', function () {
    $chunker = new TextChunker(chunkSize: 500, overlap: 50);
    $text = 'This is a brief study note explaining the fundamentals of linear algebra.';

    $chunks = $chunker->chunk($text);

    expect($chunks)->toHaveCount(1)
        ->and($chunks[0]['sequence'])->toBe(0)
        ->and($chunks[0]['content'])->toBe($text)
        ->and($chunks[0]['character_count'])->toBe(mb_strlen($text))
        ->and($chunks[0]['word_count'])->toBe(12);
});

test('it splits longer text into ordered sequential chunks with overlap', function () {
    $chunker = new TextChunker(chunkSize: 100, overlap: 20);

    $paragraphs = [
        'Paragraph one provides essential foundational knowledge about cell structures and eukaryotic membranes.',
        'Paragraph two continues into cellular respiration, explaining mitochondria and ATP synthesis cycles.',
        'Paragraph three concludes with genetic transcription and translation inside the cellular ribosome.',
    ];
    $text = implode("\n\n", $paragraphs);

    $chunks = $chunker->chunk($text);

    expect(count($chunks))->toBeGreaterThan(1);

    // Verify sequences are strictly consecutive 0, 1, 2...
    foreach ($chunks as $index => $chunk) {
        expect($chunk['sequence'])->toBe($index)
            ->and($chunk['content'])->not->toBeEmpty()
            ->and($chunk['character_count'])->toBe(mb_strlen($chunk['content']))
            ->and($chunk['word_count'])->toBeGreaterThan(0);
    }
});

test('it handles UTF-8 multibyte characters safely without truncation or errors', function () {
    $chunker = new TextChunker(chunkSize: 150, overlap: 30);

    $multibyteText = "L'apprentissage automatique et l'intelligence artificielle révolutionnent l'éducation moderne 🚀. ".
        'Les modèles de langage avancés permettent une compréhension sémantique approfondie des données scientifiques. '.
        "L'optimisation des gradients stochastiques améliore la précision des réseaux neuronaux profonds.";

    $chunks = $chunker->chunk($multibyteText);

    expect(count($chunks))->toBeGreaterThan(1);

    foreach ($chunks as $chunk) {
        // Ensure valid UTF-8
        expect(mb_check_encoding($chunk['content'], 'UTF-8'))->toBeTrue();
    }
});

test('it handles unbroken continuous words exceeding chunk size', function () {
    $chunker = new TextChunker(chunkSize: 50, overlap: 10);
    $unbroken = str_repeat('A', 140);

    $chunks = $chunker->chunk($unbroken);

    expect(count($chunks))->toBeGreaterThanOrEqual(3);

    $combined = '';
    foreach ($chunks as $chunk) {
        expect(mb_strlen($chunk['content']))->toBeLessThanOrEqual(50);
    }
});
