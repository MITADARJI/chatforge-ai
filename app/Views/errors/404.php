<?php

declare(strict_types=1);

use App\Helpers\Security;
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>404 Not Found</title></head>
<body><h1>404 — Page Not Found</h1><p><a href="/dashboard">Return to <?= Security::escape((string) ($appName ?? 'ChatForge AI')) ?></a></p></body>
</html>
