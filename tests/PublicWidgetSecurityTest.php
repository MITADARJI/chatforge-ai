<?php

declare(strict_types=1);

/**
 * Standalone PHP CLI Unit Tests for Phase 5 Public Widget Security & Configuration.
 * Run with: php tests/PublicWidgetSecurityTest.php
 */

require_once __DIR__ . '/../app/Models/ChatbotDomain.php';
require_once __DIR__ . '/../app/Models/ChatbotSettings.php';
require_once __DIR__ . '/../app/Controllers/PublicWidgetApiController.php';
require_once __DIR__ . '/../app/Controllers/IntegrationController.php';

use App\Controllers\IntegrationController;
use App\Controllers\PublicWidgetApiController;
use App\Models\ChatbotDomain;
use App\Models\ChatbotSettings;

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
    ChatbotDomain::normalizeDomain('https://Shop.Example.com/products?x=1') === 'shop.example.com',
    'Normalizes URL with scheme, uppercase, and path into clean hostname'
);

assertTrue(
    ChatbotDomain::normalizeDomain('http://localhost:8080/test') === 'localhost:8080',
    'Preserves localhost with port for local macOS/MAMP testing'
);

assertTrue(
    ChatbotDomain::normalizeDomain('*.example.com') === null,
    'Blocks wildcard domain entries for security'
);

assertTrue(
    PublicWidgetApiController::domainMatchesAllowlist('shop.example.com', ['shop.example.com']),
    'Allows authorized origin domain'
);

assertTrue(
    !PublicWidgetApiController::domainMatchesAllowlist('evil.example.net', ['shop.example.com']),
    'Rejects unauthorized cross-origin domain'
);

assertTrue(
    ChatbotSettings::sanitizeHexColor('#1e40af', '#000000') === '#1E40AF',
    'Validates and uppercases valid 6-char hex colors'
);

assertTrue(
    ChatbotSettings::sanitizeHexColor('javascript:alert(1)', '#1E40AF') === '#1E40AF',
    'Rejects non-hex color injection and returns safe fallback'
);

assertTrue(
    str_contains(
        IntegrationController::buildEmbedSnippet('https://chat.example.com/', 'cb_8f3e92a14c7b01d5e29a6f4c'),
        '<script src="https://chat.example.com/widget.js" data-chatbot-id="cb_8f3e92a14c7b01d5e29a6f4c" async></script>'
    ),
    'Generates exact standalone widget.js embed snippet'
);

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
