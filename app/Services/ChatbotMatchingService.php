<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Chatbot;
use App\Models\TrainingData;
use App\Models\UnansweredQuestion;

/**
 * Rule-based Question & Answer Matching Engine (Zero External AI Providers).
 */
final class ChatbotMatchingService
{
    /** @var array<string, int> */
    private array $weights;

    /** @var array<string, bool> */
    private const STOP_WORDS = [
        'a' => true, 'an' => true, 'and' => true, 'are' => true, 'as' => true, 'at' => true,
        'be' => true, 'by' => true, 'can' => true, 'could' => true, 'do' => true, 'does' => true,
        'for' => true, 'from' => true, 'get' => true, 'have' => true, 'hi' => true, 'hello' => true,
        'how' => true, 'i' => true, 'if' => true, 'in' => true, 'is' => true, 'it' => true,
        'me' => true, 'my' => true, 'of' => true, 'on' => true, 'or' => true, 'our' => true,
        'please' => true, 'should' => true, 'tell' => true, 'that' => true, 'the' => true,
        'their' => true, 'there' => true, 'they' => true, 'this' => true, 'to' => true,
        'us' => true, 'we' => true, 'what' => true, 'when' => true, 'where' => true,
        'which' => true, 'who' => true, 'why' => true, 'will' => true, 'with' => true,
        'would' => true, 'you' => true, 'your' => true,
    ];

    private ?TrainingData $trainingModel;
    private ?Chatbot $chatbotModel;
    private ?UnansweredQuestion $unansweredModel;

    /**
     * @param array<string, int> $weights
     */
    public function __construct(
        ?TrainingData $trainingModel = null,
        ?Chatbot $chatbotModel = null,
        ?UnansweredQuestion $unansweredModel = null,
        array $weights = []
    ) {
        $this->trainingModel = $trainingModel;
        $this->chatbotModel = $chatbotModel;
        $this->unansweredModel = $unansweredModel;
        $this->weights = array_merge([
            'exact_question' => 100,
            'exact_keyword' => 92,
            'phrase_match' => 90,
            'weighted_keyword_base' => 75,
            'weighted_keyword_max' => 88,
            'token_overlap_max' => 84,
            'typo_tolerance_max' => 82,
        ], $weights);
    }

    public static function normalizeText(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $lower) ?? $lower;
        $collapsed = preg_replace('/\s+/u', ' ', $clean) ?? $clean;
        return substr(trim($collapsed), 0, 500);
    }

    /**
     * @return array<int, string>
     */
    public static function tokenize(string $normalizedText): array
    {
        if ($normalizedText === '') {
            return [];
        }
        return array_values(array_filter(explode(' ', $normalizedText), static fn (string $t): bool => $t !== ''));
    }

    /**
     * @param array<int, string> $tokens
     * @return array<int, string>
     */
    public static function filterMeaningfulTokens(array $tokens): array
    {
        $meaningful = array_values(array_filter(
            $tokens,
            static fn (string $t): bool => strlen($t) >= 2 && !isset(self::STOP_WORDS[$t])
        ));
        return $meaningful !== [] ? $meaningful : $tokens;
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function matchForChatbot(int $chatbotId, string $visitorQuestion, array $options = []): array
    {
        $chatbotModel = $this->chatbotModel ?? new Chatbot();
        $trainingModel = $this->trainingModel ?? new TrainingData();
        $unansweredModel = $this->unansweredModel ?? new UnansweredQuestion();

        $chatbot = $chatbotModel->findById($chatbotId);
        if ($chatbot === null) {
            return [
                'matched' => false,
                'score' => 0,
                'threshold' => 70,
                'match_type' => 'fallback',
                'matched_training_id' => null,
                'matched_question' => null,
                'matched_keywords' => [],
                'normalized_query' => self::normalizeText($visitorQuestion),
                'answer' => 'Chatbot not found.',
                'candidate_scores' => [],
                'unanswered_logged' => false,
                'evaluation_ms' => 0.0,
            ];
        }

        $threshold = isset($options['threshold_override']) && is_int($options['threshold_override'])
            ? max(30, min(100, $options['threshold_override']))
            : (int) ($chatbot['matching_threshold'] ?? 70);

        $fallbackMessage = trim((string) ($chatbot['no_match_message'] ?? ''));
        if ($fallbackMessage === '') {
            $fallbackMessage = (string) ($chatbot['fallback_message'] ?? 'I could not find an answer for that.');
        }

        $activeRecords = $trainingModel->activeByChatbotId($chatbotId);
        $result = $this->evaluateCandidates(
            $visitorQuestion,
            $activeRecords,
            $threshold,
            $fallbackMessage,
            (bool) ($options['enable_typo_tolerance'] ?? true)
        );

        $unansweredLogged = false;
        if ($result['matched'] && !empty($result['matched_training_id'])) {
            if ((bool) ($options['increment_hit_count'] ?? false)) {
                $trainingModel->incrementHitCount((int) $result['matched_training_id'], $chatbotId);
            }
        } elseif ((bool) ($options['log_unanswered'] ?? true) && $result['normalized_query'] !== '') {
            $unansweredModel->logOccurrence(
                $chatbotId,
                $visitorQuestion,
                (string) $result['normalized_query'],
                isset($options['conversation_id']) ? (int) $options['conversation_id'] : null
            );
            $unansweredLogged = true;
        }

        $result['unanswered_logged'] = $unansweredLogged;
        return $result;
    }

    /**
     * @param array<int, array<string, mixed>> $records
     * @return array<string, mixed>
     */
    public function evaluateCandidates(
        string $visitorQuestion,
        array $records,
        int $threshold = 70,
        string $fallbackMessage = 'I do not have an exact answer for that yet.',
        bool $enableTypoTolerance = true
    ): array {
        $startedAt = microtime(true);
        $safeThreshold = max(30, min(100, $threshold));
        $normalizedQuery = self::normalizeText($visitorQuestion);

        if ($normalizedQuery === '' || $records === []) {
            return [
                'matched' => false,
                'score' => 0,
                'threshold' => $safeThreshold,
                'match_type' => 'fallback',
                'matched_training_id' => null,
                'matched_question' => null,
                'matched_keywords' => [],
                'normalized_query' => $normalizedQuery,
                'answer' => $fallbackMessage,
                'candidate_scores' => [],
                'unanswered_logged' => false,
                'evaluation_ms' => round((microtime(true) - $startedAt) * 1000, 2),
            ];
        }

        $queryTokens = self::tokenize($normalizedQuery);
        $meaningfulQueryTokens = self::filterMeaningfulTokens($queryTokens);
        $candidates = [];

        foreach ($records as $record) {
            if (isset($record['status']) && (string) $record['status'] !== 'active') {
                continue;
            }
            $candidates[] = $this->scoreRecord($normalizedQuery, $queryTokens, $meaningfulQueryTokens, $record, $enableTypoTolerance);
        }

        usort($candidates, static function (array $a, array $b): int {
            if ($b['score'] !== $a['score']) {
                return $b['score'] <=> $a['score'];
            }
            return ($b['keyword_hits'] ?? 0) <=> ($a['keyword_hits'] ?? 0);
        });

        $top = $candidates[0] ?? null;
        $topCandidates = array_map(
            static fn (array $c): array => [
                'id' => $c['id'],
                'question' => $c['question'],
                'score' => $c['score'],
                'match_type' => $c['match_type'],
                'matched_keywords' => $c['matched_keywords'],
                'is_draft' => $c['is_draft'],
            ],
            array_slice($candidates, 0, 5)
        );

        $elapsedMs = round((microtime(true) - $startedAt) * 1000, 2);

        if ($top !== null && $top['score'] >= $safeThreshold) {
            return [
                'matched' => true,
                'score' => $top['score'],
                'threshold' => $safeThreshold,
                'match_type' => $top['match_type'],
                'matched_training_id' => $top['id'],
                'matched_question' => $top['question'],
                'matched_keywords' => $top['matched_keywords'],
                'normalized_query' => $normalizedQuery,
                'answer' => $top['answer'],
                'is_draft' => $top['is_draft'],
                'candidate_scores' => $topCandidates,
                'unanswered_logged' => false,
                'evaluation_ms' => $elapsedMs,
            ];
        }

        return [
            'matched' => false,
            'score' => $top['score'] ?? 0,
            'threshold' => $safeThreshold,
            'match_type' => 'fallback',
            'matched_training_id' => null,
            'matched_question' => $top['question'] ?? null,
            'matched_keywords' => $top['matched_keywords'] ?? [],
            'normalized_query' => $normalizedQuery,
            'answer' => $fallbackMessage,
            'is_draft' => false,
            'candidate_scores' => $topCandidates,
            'unanswered_logged' => false,
            'evaluation_ms' => $elapsedMs,
        ];
    }

    /**
     * @param array<int, string> $queryTokens
     * @param array<int, string> $meaningfulQueryTokens
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    private function scoreRecord(
        string $normalizedQuery,
        array $queryTokens,
        array $meaningfulQueryTokens,
        array $record,
        bool $enableTypoTolerance
    ): array {
        $question = (string) ($record['question'] ?? '');
        $normalizedStored = isset($record['normalized_question']) && trim((string) $record['normalized_question']) !== ''
            ? self::normalizeText((string) $record['normalized_question'])
            : self::normalizeText($question);

        $rawKeywords = (string) ($record['keywords'] ?? '');
        $keywords = array_values(array_filter(
            array_map(static fn (string $k): string => self::normalizeText($k), explode(',', $rawKeywords)),
            static fn (string $k): bool => $k !== ''
        ));

        $bestScore = 0;
        $bestType = 'none';
        $matchedKeywords = [];

        if ($normalizedStored !== '' && $normalizedQuery === $normalizedStored) {
            $bestScore = $this->weights['exact_question'];
            $bestType = 'exact_question';
        }

        $keywordHits = 0;
        $multiWordKeywordHit = false;
        foreach ($keywords as $kw) {
            if ($normalizedQuery === $kw) {
                $matchedKeywords[] = $kw;
                $keywordHits++;
                if ($this->weights['exact_keyword'] > $bestScore) {
                    $bestScore = $this->weights['exact_keyword'];
                    $bestType = 'exact_keyword';
                }
                continue;
            }
            if ($this->containsWholePhrase($normalizedQuery, $kw)) {
                $matchedKeywords[] = $kw;
                $keywordHits++;
                if (str_contains($kw, ' ')) {
                    $multiWordKeywordHit = true;
                }
            }
        }

        if ($keywordHits > 0 && $bestScore < $this->weights['exact_keyword']) {
            $kwScore = min(
                $this->weights['weighted_keyword_max'],
                $this->weights['weighted_keyword_base'] + min(8, ($keywordHits - 1) * 5) + ($multiWordKeywordHit ? 5 : 0)
            );
            if ($kwScore > $bestScore) {
                $bestScore = $kwScore;
                $bestType = 'weighted_keyword';
            }
        }

        if ($normalizedStored !== '' && strlen($normalizedQuery) >= 6 && $bestScore < $this->weights['phrase_match']) {
            if ($this->containsWholePhrase($normalizedQuery, $normalizedStored) || $this->containsWholePhrase($normalizedStored, $normalizedQuery)) {
                $minLen = min(strlen($normalizedQuery), strlen($normalizedStored));
                $maxLen = max(strlen($normalizedQuery), strlen($normalizedStored));
                if ($maxLen > 0 && ($minLen / $maxLen) >= 0.55) {
                    $bestScore = $this->weights['phrase_match'];
                    $bestType = 'phrase_match';
                }
            }
        }

        $storedTokens = self::tokenize($normalizedStored);
        $meaningfulStoredTokens = self::filterMeaningfulTokens($storedTokens);

        if ($meaningfulQueryTokens !== [] && $meaningfulStoredTokens !== []) {
            $qSet = array_values(array_unique($meaningfulQueryTokens));
            $sSet = array_values(array_unique($meaningfulStoredTokens));
            $intersection = array_values(array_intersect($qSet, $sSet));
            $unionCount = count(array_unique(array_merge($qSet, $sSet)));

            if ($intersection !== [] && $unionCount > 0) {
                $jaccard = count($intersection) / $unionCount;
                $recall = count($intersection) / count($sSet);
                $precision = count($intersection) / count($qSet);
                $tokenScore = (int) round((($jaccard * 0.45) + ($recall * 0.35) + ($precision * 0.20)) * $this->weights['token_overlap_max']);
                if ($tokenScore > $bestScore) {
                    $bestScore = $tokenScore;
                    $bestType = 'token_overlap';
                    $matchedKeywords = array_values(array_unique(array_merge($matchedKeywords, $intersection)));
                }
            }
        }

        if ($enableTypoTolerance && $bestScore < $this->weights['typo_tolerance_max']) {
            $typoResult = $this->scoreTypoTolerance($normalizedQuery, $meaningfulQueryTokens, $normalizedStored, $meaningfulStoredTokens, $keywords);
            if ($typoResult['score'] > $bestScore) {
                $bestScore = $typoResult['score'];
                $bestType = 'typo_tolerance';
                $matchedKeywords = array_values(array_unique(array_merge($matchedKeywords, $typoResult['matched'])));
            }
        }

        return [
            'id' => isset($record['id']) ? (int) $record['id'] : null,
            'question' => $question,
            'answer' => (string) ($record['answer'] ?? ''),
            'score' => $bestScore,
            'match_type' => $bestType,
            'matched_keywords' => array_values(array_unique($matchedKeywords)),
            'keyword_hits' => $keywordHits,
            'is_draft' => (($record['source'] ?? '') === 'unsaved_draft'),
        ];
    }

    /**
     * @param array<int, string> $meaningfulQueryTokens
     * @param array<int, string> $meaningfulStoredTokens
     * @param array<int, string> $keywords
     * @return array{score: int, matched: array<int, string>}
     */
    private function scoreTypoTolerance(
        string $normalizedQuery,
        array $meaningfulQueryTokens,
        string $normalizedStored,
        array $meaningfulStoredTokens,
        array $keywords
    ): array {
        $bestScore = 0;
        $matched = [];

        if (strlen($normalizedQuery) >= 4 && strlen($normalizedQuery) <= 48 && strlen($normalizedStored) <= 48 && $normalizedStored !== '') {
            $dist = levenshtein($normalizedQuery, $normalizedStored);
            $maxLen = max(strlen($normalizedQuery), strlen($normalizedStored));
            $sim = $maxLen > 0 ? (1.0 - ($dist / $maxLen)) : 0.0;
            if ($dist <= 3 && $sim >= 0.78) {
                $score = (int) round($sim * $this->weights['typo_tolerance_max']);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $matched[] = $normalizedStored;
                }
            }
        }

        foreach ($keywords as $kw) {
            if (strlen($kw) < 4 || strlen($kw) > 32) {
                continue;
            }
            if (strlen($normalizedQuery) <= 32) {
                $dist = levenshtein($normalizedQuery, $kw);
                $maxLen = max(strlen($normalizedQuery), strlen($kw));
                $sim = $maxLen > 0 ? (1.0 - ($dist / $maxLen)) : 0.0;
                $allowedDist = strlen($kw) <= 6 ? 1 : 2;
                if ($dist > 0 && $dist <= $allowedDist && $sim >= 0.75) {
                    $score = (int) round($sim * $this->weights['typo_tolerance_max']);
                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $matched[] = $kw;
                    }
                }
            }
            foreach ($meaningfulQueryTokens as $qToken) {
                if (strlen($qToken) < 4 || str_contains($kw, ' ')) {
                    continue;
                }
                $dist = levenshtein($qToken, $kw);
                $allowedDist = strlen($kw) <= 6 ? 1 : 2;
                $maxLen = max(strlen($qToken), strlen($kw));
                $sim = $maxLen > 0 ? (1.0 - ($dist / $maxLen)) : 0.0;
                if ($dist > 0 && $dist <= $allowedDist && $sim >= 0.75) {
                    $score = (int) round($sim * ($this->weights['typo_tolerance_max'] - 4));
                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $matched[] = $kw;
                    }
                }
            }
        }

        if ($meaningfulQueryTokens !== [] && $meaningfulStoredTokens !== []) {
            $fuzzyHits = 0;
            $fuzzyMatched = [];
            foreach ($meaningfulQueryTokens as $qt) {
                foreach ($meaningfulStoredTokens as $st) {
                    if ($qt === $st) {
                        $fuzzyHits++;
                        $fuzzyMatched[] = $st;
                        break;
                    }
                    if (strlen($qt) >= 4 && strlen($st) >= 4) {
                        $allowed = max(strlen($qt), strlen($st)) <= 6 ? 1 : 2;
                        if (levenshtein($qt, $st) <= $allowed) {
                            $fuzzyHits++;
                            $fuzzyMatched[] = $st;
                            break;
                        }
                    }
                }
            }
            $denom = max(count($meaningfulQueryTokens), count($meaningfulStoredTokens));
            if ($fuzzyHits > 0 && $denom > 0 && ($fuzzyHits / $denom) >= 0.65) {
                $score = (int) round(($fuzzyHits / $denom) * ($this->weights['typo_tolerance_max'] - 2));
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $matched = $fuzzyMatched;
                }
            }
        }

        return ['score' => $bestScore, 'matched' => array_values(array_unique($matched))];
    }

    private function containsWholePhrase(string $haystack, string $needle): bool
    {
        if ($needle === '' || $haystack === '') {
            return false;
        }
        return preg_match('/(?:^|\s)' . preg_quote($needle, '/') . '(?:$|\s)/u', $haystack) === 1;
    }
}
