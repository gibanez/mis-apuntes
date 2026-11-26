<?php

declare(strict_types=1);

use Gaby\Apps\Api\Ai\Infrastructure\Conversion\PlainTextMarkdownConverter;

function markdownWordsForComparison(string $markdown): array
{
    $plain = preg_replace('/^(?:#{1,6}\s+|-\s+)/mu', '', $markdown) ?? $markdown;
    $plain = str_replace('\\#', '#', $plain);
    $plain = str_replace('\\>', '>', $plain);

    return preg_split('/\s+/u', trim($plain)) ?: [];
}

it('adds a title, question headings and list items without changing the text', function (): void {
    $converter = new PlainTextMarkdownConverter();
    $source = "Psicología Educacional 2026\n"
        . "¿Cuál es el objeto de estudio?\n"
        . "Es la educación como práctica social.\n"
        . "Esta frase sigue\n"
        . "en la línea siguiente.\n"
        . "- Primer tema\n"
        . "- Segundo tema";

    $markdown = $converter->convert($source, 'apunte.pdf');

    expect(str_starts_with($markdown, '# Psicología Educacional 2026'))->toBeTrue();
    expect($markdown)->toContain('### ¿Cuál es el objeto de estudio?');
    expect($markdown)->toContain('Es la educación como práctica social.');
    expect($markdown)->toContain('Esta frase sigue en la línea siguiente.');
    expect($markdown)->toContain('- Primer tema');
    expect($markdown)->toContain('- Segundo tema');
});

it('keeps every word of the source in the same order', function (): void {
    $converter = new PlainTextMarkdownConverter();
    $source = "Título del apunte\n"
        . "¿Primera pregunta?\n"
        . "Respuesta con varias palabras y números 123.\n"
        . "Otra línea que continúa\n"
        . "y termina aquí.\n"
        . "1. Primer punto\n"
        . "2. Segundo punto\n"
        . "Último párrafo final.";

    $markdown = $converter->convert($source, 'apunte.txt');

    expect(markdownWordsForComparison($markdown))->toBe(markdownWordsForComparison($source));
});

it('does not cut long documents', function (): void {
    $converter = new PlainTextMarkdownConverter();
    $source = "Apunte largo\n" . str_repeat("Palabra repetida con contenido. ", 2000) . "ULTIMA PALABRA.";

    $markdown = $converter->convert($source, 'largo.txt');

    expect(strlen($markdown))->toBeGreaterThan(strlen($source) - 20);
    expect($markdown)->toContain('ULTIMA PALABRA.');
});
