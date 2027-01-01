<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\KompendiumSnippetExtractor;

covers(KompendiumSnippetExtractor::class);

test('puts longer terms first and drops terms they already contain', function (): void {
    $terms = (new KompendiumSnippetExtractor)->highlightTerms(['matthew', 'aruula', 'matthew drax']);

    expect($terms)->toBe(['matthew drax', 'aruula']);
});

test('limits the number of highlighted terms', function (): void {
    $terms = array_map(fn (int $number): string => sprintf('begriff%02d', $number), range(1, 25));

    expect((new KompendiumSnippetExtractor)->highlightTerms($terms))->toBe(array_slice($terms, 0, 20));
});

test('marks every term regardless of case and escapes the novel text', function (): void {
    $snippets = (new KompendiumSnippetExtractor)->extract('<b>ARUULA</b> & Matt', ['aruula', 'matt'], 10);

    expect($snippets)->toBe(array_fill(0, 2, '&lt;b&gt;<mark>ARUULA</mark>&lt;/b&gt; &amp; <mark>Matt</mark>'));
});

test('shows two hundred characters around a match', function (): void {
    $text = str_repeat('ä', 300).'Komet'.str_repeat('ö', 300);

    expect((new KompendiumSnippetExtractor)->extract($text, ['komet'], 10))
        ->toBe([str_repeat('ä', 200).'<mark>Komet</mark>'.str_repeat('ö', 200)]);
});

test('stops at the snippet limit', function (): void {
    expect((new KompendiumSnippetExtractor)->extract('Komet Komet Komet', ['komet'], 2))->toHaveCount(2);
});

test('returns no snippets without a match', function (): void {
    expect((new KompendiumSnippetExtractor)->extract('Nichts davon.', ['komet'], 10))->toBe([]);
});
