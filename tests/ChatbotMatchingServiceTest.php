<?php

declare(strict_types=1);

/**
 * Standalone CLI Unit Tests for ChatbotMatchingService (Zero External Frameworks).
 * Run with: php tests/ChatbotMatchingServiceTest.php
 */

require_once __DIR__ . '/../app/Services/ChatbotMatchingService.php';

use App\Services\ChatbotMatchingService;

$engine = new ChatbotMatchingService();
$passed = 0;
$failed = 0;

function assertEqual(mixed $actual, mixed $expected, string $label): void
{
    global $passed, $failed;
    if ($actual === $expected) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label} — expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n";
    }
}

$storefrontRecords = [
    [
        'id' => 1,
        'question' => 'What are your shipping times?',
        'normalized_question' => 'what are your shipping times',
        'answer' => 'Standard orders ship in 1 business day and arrive in 3-5 business days.',
        'keywords' => 'shipping, delivery, transit time, how long, dispatch',
        'status' => 'active',
    ],
    [
        'id' => 2,
        'question' => 'How do I return an item?',
        'normalized_question' => 'how do i return an item',
        'answer' => 'Unworn items can be returned within 30 days using our returns portal.',
        'keywords' => 'return, refund, exchange, send back',
        'status' => 'active',
    ],
    [
        'id' => 3,
        'question' => 'Do you have a wholesale program?',
        'normalized_question' => 'do you have a wholesale program',
        'answer' => 'Inactive draft record.',
        'keywords' => 'wholesale, bulk',
        'status' => 'inactive',
    ],
];

$fallback = 'I could not find an exact answer. Please leave your email for support.';

$exact = $engine->evaluateCandidates('  WHAT are your shipping times?! ', $storefrontRecords, 70, $fallback);
assertEqual($exact['matched'], true, 'Exact question matches');
assertEqual($exact['score'], 100, 'Exact question scores 100');
assertEqual($exact['match_type'], 'exact_question', 'Exact question type');

$kw = $engine->evaluateCandidates('refund', $storefrontRecords, 70, $fallback);
assertEqual($kw['matched'], true, 'Exact keyword matches');
assertEqual($kw['match_type'], 'exact_keyword', 'Exact keyword type');

$typo = $engine->evaluateCandidates('shiping times', $storefrontRecords, 70, $fallback, true);
assertEqual($typo['matched'], true, 'Typo query matches with Levenshtein');
assertEqual($typo['matched_training_id'], 1, 'Typo query resolves to shipping record');

$unrelated = $engine->evaluateCandidates('What are your store hours?', $storefrontRecords, 70, $fallback);
assertEqual($unrelated['matched'], false, 'Unrelated question with shared stop words does NOT falsely match');
assertEqual($unrelated['match_type'], 'fallback', 'Unrelated question returns fallback');

$inactive = $engine->evaluateCandidates('Do you have a wholesale program?', $storefrontRecords, 70, $fallback);
assertEqual($inactive['matched'], false, 'Inactive training records are ignored');

$strict = $engine->evaluateCandidates('delivery info', $storefrontRecords, 95, $fallback);
assertEqual($strict['matched'], false, 'Score below 95 threshold falls back cleanly');

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
