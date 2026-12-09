<?php

declare(strict_types=1);

/**
 * Standalone PHP CLI Unit Tests for Phase 6 Business Modules (Leads CSV Injection Protection).
 * Run with: php tests/BusinessModulesTest.php
 */

require_once __DIR__ . '/../app/Models/Lead.php';

use App\Models\Lead;

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

assertTrue(
    Lead::safeCsvCell('=CMD|"/C calc"!A0') === '"\'=CMD|""/C calc""!A0"',
    'Neutralizes spreadsheet formula injection prefixes and escapes quotes in CSV export'
);

assertTrue(
    Lead::safeCsvCell('+15551234567') === "'+15551234567",
    'Neutralizes leading plus sign on phone numbers in CSV export'
);

$csv = Lead::formatCsv([
    [
        'id' => 1,
        'chatbot_name' => 'Storefront Support Assistant',
        'name' => 'Maya Patel',
        'email' => 'maya@example.com',
        'phone' => '',
        'status' => 'converted',
        'message' => 'Asked about shipping, fast reply!',
        'created_at' => '2026-12-08 16:45:00',
    ],
]);

assertTrue(
    str_starts_with($csv, "id,chatbot,name,email,phone,status,message,created_at\n"),
    'Generates standard Leads CSV header'
);

assertTrue(
    str_contains($csv, '"Asked about shipping, fast reply!"'),
    'Quotes CSV message cells containing commas'
);

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
