<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Application\Ask;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Apps\Api\Career\Domain\SubjectSectionNote;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;
use Gaby\Apps\Api\Ai\Domain\AiResponderInterface;

/**
 * Builds a bounded context with every note and every generated Markdown of the
 * subject, and asks the configured AI responder. When a section is selected it
 * is named first and its files are flagged, but the rest of the notes stay in
 * context. Presentation and transport stay in Infrastructure; Application
 * only talks to Domain interfaces.
 */
final class AskHandler
{
    private const MAX_CONTEXT_CHARS = 200000;
    private const MAX_NOTE_CHARS = 20000;
    private const MAX_MARKDOWN_CHARS = 50000;
    private const MAX_OCR_CHARS = 6000;
    private const MAX_HISTORY_MESSAGES = 8;
    private const MAX_HISTORY_MESSAGE_CHARS = 3000;
    private const MAX_HISTORY_CHARS = 12000;

    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectSectionRepositoryInterface */
    private $sections;

    /** @var SubjectFileRepositoryInterface */
    private $files;

    /** @var AiResponderInterface */
    private $responder;

    public function __construct(
        SubjectRepositoryInterface $subjects,
        SubjectSectionRepositoryInterface $sections,
        SubjectFileRepositoryInterface $files,
        AiResponderInterface $responder
    ) {
        $this->subjects = $subjects;
        $this->sections = $sections;
        $this->files = $files;
        $this->responder = $responder;
    }

    public function handle(AskCommand $command): string
    {
        $subject = null;
        $selectedSection = null;

        if ($command->subjectId !== null) {
            $subject = $this->subjects->findById($command->subjectId);

            if ($subject === null) {
                throw SubjectNotFoundException::withId($command->subjectId);
            }

            if ($command->sectionId !== null) {
                $selectedSection = $this->sections->findById($command->sectionId);

                if ($selectedSection === null || !$selectedSection->belongsToSubject($subject->id())) {
                    throw SubjectSectionNotFoundException::withIdForSubject(
                        $command->sectionId,
                        $subject->id()
                    );
                }
            }
        }

        $context = $subject === null ? '' : $this->buildContext($subject, $selectedSection);

        $systemPrompt = 'Sos un asistente de estudio de una aplicación de apuntes. '
            . 'Respondé siempre en español, de forma clara y concisa. '
            . 'Si recibís contexto de una materia, usalo como fuente principal y citá las secciones o archivos cuando sea útil. '
            . 'Si se indica una sección seleccionada, priorizala sin ignorar el resto de los apuntes. '
            . 'Si el estudiante menciona una nota por su título, buscá ese título en el índice de notas del contexto y usá únicamente el contenido de esa nota, citando textualmente la frase o oración que te pida. '
            . 'No confundas una nota con el contenido de los archivos. '
            . 'Si hay una conversación previa, usala para interpretar las preguntas de seguimiento; la pregunta actual manda. '
            . 'Si el contexto contiene preguntas de estudio, resumí los temas que cubren en vez de decir que no está. '
            . 'Si la respuesta no surge de ese contexto, decí explícitamente que no está en los apuntes. '
            . 'No inventes datos, fechas ni contenidos.';

        $history = $this->buildHistoryBlock($command->history);
        $parts = [];

        if ($context !== '') {
            $parts[] = "Contexto de la materia:\n" . $context;
        }

        if ($history !== '') {
            $parts[] = "Conversación previa:\n" . $history;
        }

        $questionLabel = $history === '' ? 'Pregunta del estudiante: ' : 'Pregunta actual del estudiante: ';
        $parts[] = $questionLabel . $command->question;

        return $this->responder->respond($systemPrompt, implode("\n\n", $parts));
    }

    private function buildContext(Subject $subject, ?SubjectSection $selectedSection): string
    {
        $lines = [
            'Materia: ' . $subject->name(),
        ];

        if ($selectedSection !== null) {
            $lines[] = 'Sección seleccionada: ' . $this->truncate($selectedSection->title(), 190);
        }

        if ($subject->description() !== null && trim((string) $subject->description()) !== '') {
            $lines[] = 'Descripción: ' . $this->truncate((string) $subject->description());
        }

        if ($subject->teacherName() !== null && trim((string) $subject->teacherName()) !== '') {
            $lines[] = 'Docente: ' . $this->truncate((string) $subject->teacherName());
        }

        $sections = $this->sections->findAllBySubject($subject->id());

        $lines[] = "\nApuntes (todas las secciones y notas):";

        if (count($sections) === 0) {
            $lines[] = '(sin secciones)';
        }

        $noteIndex = [];

        foreach ($sections as $section) {
            foreach ($section->notes() as $note) {
                $noteIndex[] = '- "' . $this->noteLabel($note) . '" (sección: '
                    . $this->truncate($section->title(), 190) . ')';
            }
        }

        if (count($noteIndex) > 0) {
            $lines[] = 'Índice de notas por título:';

            foreach ($noteIndex as $entry) {
                $lines[] = $entry;
            }

            $lines[] = '';
        }

        foreach ($sections as $section) {
            $label = '- Sección: ' . $this->truncate($section->title(), 190);

            if ($selectedSection !== null && $selectedSection->id() === $section->id()) {
                $label .= ' (seleccionada)';
            }

            $lines[] = $label;

            foreach ($section->notes() as $note) {
                $lines[] = '  * Nota "' . $this->noteLabel($note) . '":';
                $lines[] = '    ' . $this->truncate($note->content(), self::MAX_NOTE_CHARS);
            }
        }

        $selectedFileIds = $selectedSection === null ? [] : array_flip($selectedSection->fileIds());
        $filesWithMarkdown = [];
        $filesWithOcr = [];

        foreach ($this->files->findAllBySubject($subject->id()) as $file) {
            $markdown = $file->aiMarkdown();

            // Markdown replaces OCR for the same file so the context is not duplicated.
            if ($markdown !== null && trim($markdown) !== '') {
                $filesWithMarkdown[] = $file;
                continue;
            }

            $ocrText = $file->ocrText();

            if ($ocrText !== null && trim($ocrText) !== '') {
                $filesWithOcr[] = $file;
            }
        }

        $lines[] = "\nContenido Markdown generado de archivos (todos los archivos con Markdown):";

        if (count($filesWithMarkdown) === 0) {
            $lines[] = '(sin Markdown generado)';
        }

        foreach ($filesWithMarkdown as $file) {
            $label = '- Archivo: ' . $this->truncate($file->originalName(), 190);

            if (isset($selectedFileIds[$file->id()])) {
                $label .= ' (en la sección seleccionada)';
            }

            $lines[] = $label;
            $lines[] = $this->limit((string) $file->aiMarkdown(), self::MAX_MARKDOWN_CHARS);
        }

        $lines[] = "\nTexto extraído de archivos (OCR):";

        if (count($filesWithOcr) === 0) {
            $lines[] = '(sin texto extraído)';
        }

        foreach ($filesWithOcr as $file) {
            $label = '- ' . $this->truncate($file->originalName(), 190);

            if (isset($selectedFileIds[$file->id()])) {
                $label .= ' (en la sección seleccionada)';
            }

            $lines[] = $label . ': ' . $this->limit((string) $file->ocrText(), self::MAX_OCR_CHARS);
        }

        return $this->limit(implode("\n", $lines), self::MAX_CONTEXT_CHARS);
    }

    /**
     * @param array<int, array<string, string>> $history
     */
    private function buildHistoryBlock(array $history): string
    {
        $lines = [];
        $used = 0;

        foreach (array_slice(array_values($history), -self::MAX_HISTORY_MESSAGES) as $message) {
            $role = isset($message['role']) ? (string) $message['role'] : '';

            if ($role !== 'user' && $role !== 'assistant') {
                continue;
            }

            $content = $this->truncate(
                isset($message['content']) ? (string) $message['content'] : '',
                self::MAX_HISTORY_MESSAGE_CHARS
            );

            if ($content === '') {
                continue;
            }

            $line = ($role === 'assistant' ? 'Asistente' : 'Vos') . ': ' . $content;

            if ($used + strlen($line) > self::MAX_HISTORY_CHARS) {
                break;
            }

            $lines[] = $line;
            $used += strlen($line);
        }

        return implode("\n", $lines);
    }

    private function noteLabel(SubjectSectionNote $note): string
    {
        $title = $note->title();

        return $title !== null && trim($title) !== ''
            ? $this->truncate($title, 190)
            : 'Nota sin título';
    }

    private function limit(string $text, int $max): string
    {
        $text = trim($text);

        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, $max);
        }

        return substr($text, 0, $max);
    }

    private function truncate(string $text, ?int $max = null): string
    {
        $max = $max === null ? self::MAX_NOTE_CHARS : $max;
        $normalized = preg_replace('/\s+/u', ' ', $text);
        $text = trim($normalized === null ? $text : $normalized);

        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, $max);
        }

        return substr($text, 0, $max);
    }
}
