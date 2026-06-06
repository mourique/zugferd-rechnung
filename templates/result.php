<?php

declare(strict_types=1);

/**
 * @var string $token
 * @var string $invoiceNumber
 * @var bool $hasPdf
 * @var string $outputMode
 */

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rechnung bereit</title>
    <style>
        body {
            margin: 0;
            background: #f6f7f9;
            color: #18202a;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 16px;
            line-height: 1.45;
        }

        main {
            max-width: 720px;
            margin: 0 auto;
            padding: 48px 20px;
        }

        .panel {
            background: #fff;
            border: 1px solid #d9dee7;
            border-radius: 8px;
            padding: 24px;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 28px;
        }

        p {
            margin: 0 0 20px;
            color: #667085;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        a {
            display: inline-flex;
            align-items: center;
            min-height: 42px;
            border: 1px solid #0f6b5f;
            border-radius: 6px;
            padding: 9px 14px;
            color: #0f6b5f;
            font-weight: 700;
            text-decoration: none;
        }

        a.primary {
            background: #0f6b5f;
            color: #fff;
        }
    </style>
</head>
<body>
<main>
    <div class="panel">
        <h1>Rechnung erstellt</h1>
        <p>Die <?= e($outputMode === 'xrechnung' ? 'XRechnung' : 'ZUGFeRD') ?>-Dateien fuer Rechnung <?= e($invoiceNumber) ?> sind temporaer bereitgestellt.</p>
        <div class="actions">
            <?php if ($hasPdf) : ?>
                <a class="primary" href="?download=<?= e($token) ?>&amp;type=pdf">PDF herunterladen</a>
                <a href="?download=<?= e($token) ?>&amp;type=xml">XML herunterladen</a>
            <?php else : ?>
                <a class="primary" href="?download=<?= e($token) ?>&amp;type=xml">XRechnung-XML herunterladen</a>
            <?php endif; ?>
            <a href="/">Neue Rechnung</a>
        </div>
    </div>
</main>
</body>
</html>
