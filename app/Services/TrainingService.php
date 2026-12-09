<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Chatbot;
use App\Models\TrainingCategory;
use App\Models\TrainingData;

final class TrainingService
{
    private TrainingData $trainingModel;
    private TrainingCategory $categoryModel;
    private Chatbot $chatbotModel;

    public function __construct(
        ?TrainingData $trainingModel = null,
        ?TrainingCategory $categoryModel = null,
        ?Chatbot $chatbotModel = null
    ) {
        $this->trainingModel = $trainingModel ?? new TrainingData();
        $this->categoryModel = $categoryModel ?? new TrainingCategory();
        $this->chatbotModel = $chatbotModel ?? new Chatbot();
    }

    public static function normalizeText(string $text): string
    {
        return ChatbotMatchingService::normalizeText($text);
    }

    public static function normalizeKeywords(string $rawKeywords): string
    {
        $parts = array_filter(
            array_map(static fn (string $k): string => trim($k), explode(',', $rawKeywords)),
            static fn (string $k): bool => $k !== ''
        );
        $unique = [];
        foreach ($parts as $keyword) {
            $key = mb_strtolower($keyword, 'UTF-8');
            if (!isset($unique[$key])) {
                $unique[$key] = $keyword;
            }
        }
        return implode(', ', array_values($unique));
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, error: ?string, id: ?int}
     */
    public function saveRecord(int $chatbotId, int $userId, array $input, ?int $editingId = null): array
    {
        $chatbot = $this->chatbotModel->findOwnedById($chatbotId, $userId);
        if ($chatbot === null) {
            return ['ok' => false, 'error' => 'Selected chatbot was not found or access is denied.', 'id' => null];
        }

        $question = trim((string) ($input['question'] ?? ''));
        $answer = trim((string) ($input['answer'] ?? ''));
        $keywords = self::normalizeKeywords((string) ($input['keywords'] ?? ''));
        $status = in_array((string) ($input['status'] ?? 'active'), ['active', 'inactive'], true)
            ? (string) $input['status']
            : 'active';

        if (mb_strlen($question) < 3) {
            return ['ok' => false, 'error' => 'Question must be at least 3 characters long.', 'id' => null];
        }
        if (mb_strlen($answer) < 2) {
            return ['ok' => false, 'error' => 'Answer is required.', 'id' => null];
        }

        $normalized = self::normalizeText($question);
        if ($normalized === '') {
            return ['ok' => false, 'error' => 'Question must contain readable letters or numbers.', 'id' => null];
        }
        if ($this->trainingModel->existsNormalizedQuestion($chatbotId, $normalized, $editingId)) {
            return ['ok' => false, 'error' => 'Duplicate question detected for this chatbot. Edit the existing record instead.', 'id' => null];
        }

        $categoryId = null;
        if (!empty($input['category_id'])) {
            $candidateCatId = (int) $input['category_id'];
            if ($this->categoryModel->findOwned($candidateCatId, $chatbotId, $userId) === null) {
                return ['ok' => false, 'error' => 'Selected category does not belong to this chatbot.', 'id' => null];
            }
            $categoryId = $candidateCatId;
        }

        $payload = [
            'category_id' => $categoryId,
            'question' => $question,
            'normalized_question' => $normalized,
            'answer' => $answer,
            'keywords' => $keywords !== '' ? $keywords : null,
            'status' => $status,
        ];

        if ($editingId !== null) {
            $updated = $this->trainingModel->update($editingId, $chatbotId, $userId, $payload);
            return $updated
                ? ['ok' => true, 'error' => null, 'id' => $editingId]
                : ['ok' => false, 'error' => 'Training record not found for this chatbot.', 'id' => null];
        }

        return ['ok' => true, 'error' => null, 'id' => $this->trainingModel->create($chatbotId, $payload)];
    }

    /**
     * @param array{question?: string, answer?: string, keywords?: string}|null $draft
     * @return array<string, mixed>
     */
    public function previewMatchBeforeSave(int $chatbotId, int $userId, string $visitorQuery, ?array $draft = null): array
    {
        $chatbot = $this->chatbotModel->findOwnedById($chatbotId, $userId);
        if ($chatbot === null) {
            return ['matched' => false, 'score' => 0, 'match_type' => 'none', 'answer' => 'Chatbot not found.'];
        }

        $threshold = (int) ($chatbot['matching_threshold'] ?? 70);
        $records = $this->trainingModel->allByChatbot($chatbotId, $userId, '', null, 'active');

        if ($draft !== null && trim((string) ($draft['question'] ?? '')) !== '' && trim((string) ($draft['answer'] ?? '')) !== '') {
            array_unshift($records, [
                'id' => 0,
                'question' => trim((string) $draft['question']),
                'normalized_question' => self::normalizeText((string) $draft['question']),
                'answer' => trim((string) $draft['answer']),
                'keywords' => self::normalizeKeywords((string) ($draft['keywords'] ?? '')),
                'status' => 'active',
                'source' => 'unsaved_draft',
            ]);
        }

        $matcher = new ChatbotMatchingService();
        $fallback = trim((string) ($chatbot['no_match_message'] ?? '')) !== ''
            ? (string) $chatbot['no_match_message']
            : (string) $chatbot['fallback_message'];

        return $matcher->evaluateCandidates($visitorQuery, $records, $threshold, $fallback, true);
    }

    /**
     * @return array{ok: bool, imported: int, skipped_duplicates: int, errors: array<int, string>}
     */
    public function importCsvContent(int $chatbotId, int $userId, string $csvContent): array
    {
        if ($this->chatbotModel->findOwnedById($chatbotId, $userId) === null) {
            return ['ok' => false, 'imported' => 0, 'skipped_duplicates' => 0, 'errors' => ['Selected chatbot was not found or access is denied.']];
        }

        $cleanCsv = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent) ?? $csvContent;
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return ['ok' => false, 'imported' => 0, 'skipped_duplicates' => 0, 'errors' => ['Unable to parse CSV stream.']];
        }
        fwrite($stream, $cleanCsv);
        rewind($stream);

        $header = fgetcsv($stream);
        if (!is_array($header)) {
            fclose($stream);
            return ['ok' => false, 'imported' => 0, 'skipped_duplicates' => 0, 'errors' => ['CSV file is empty.']];
        }

        $normalizedHeader = array_map(static fn ($col): string => strtolower(trim((string) $col)), $header);
        if (array_slice($normalizedHeader, 0, 4) !== ['question', 'answer', 'keywords', 'category']) {
            fclose($stream);
            return ['ok' => false, 'imported' => 0, 'skipped_duplicates' => 0, 'errors' => ['Invalid CSV header. Expected columns: question,answer,keywords,category']];
        }

        $imported = 0;
        $skippedDuplicates = 0;
        $errors = [];
        $seenInBatch = [];
        $rowNum = 1;

        while (($row = fgetcsv($stream)) !== false) {
            $rowNum++;
            if (count($row) === 1 && trim((string) $row[0]) === '') {
                continue;
            }
            $question = trim((string) ($row[0] ?? ''));
            $answer = trim((string) ($row[1] ?? ''));
            $keywords = self::normalizeKeywords((string) ($row[2] ?? ''));
            $categoryName = trim((string) ($row[3] ?? ''));

            if (mb_strlen($question) < 3) {
                $errors[] = "Row {$rowNum}: Question is required (min 3 characters).";
                continue;
            }
            if (mb_strlen($answer) < 2) {
                $errors[] = "Row {$rowNum}: Answer is required.";
                continue;
            }
            $normalized = self::normalizeText($question);
            if (isset($seenInBatch[$normalized]) || $this->trainingModel->existsNormalizedQuestion($chatbotId, $normalized)) {
                $skippedDuplicates++;
                continue;
            }
            $categoryId = $categoryName !== '' ? $this->categoryModel->findOrCreateByName($chatbotId, $categoryName) : null;
            $this->trainingModel->create($chatbotId, [
                'category_id' => $categoryId,
                'question' => $question,
                'normalized_question' => $normalized,
                'answer' => $answer,
                'keywords' => $keywords !== '' ? $keywords : null,
                'status' => 'active',
            ]);
            $seenInBatch[$normalized] = true;
            $imported++;
        }

        fclose($stream);
        return ['ok' => true, 'imported' => $imported, 'skipped_duplicates' => $skippedDuplicates, 'errors' => $errors];
    }

    public function exportCsv(int $chatbotId, int $userId): string
    {
        $records = $this->trainingModel->allByChatbot($chatbotId, $userId);
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return "question,answer,keywords,category\n";
        }
        fputcsv($stream, ['question', 'answer', 'keywords', 'category']);
        foreach ($records as $row) {
            fputcsv($stream, [
                self::safeCsvCell((string) ($row['question'] ?? '')),
                self::safeCsvCell((string) ($row['answer'] ?? '')),
                self::safeCsvCell((string) ($row['keywords'] ?? '')),
                self::safeCsvCell((string) ($row['category_name'] ?? '')),
            ]);
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);
        return $csv;
    }

    private static function safeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }
}
