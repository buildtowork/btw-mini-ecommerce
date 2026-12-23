<?php

/**
 * @var string $content
 * @var string $appName
 * @var string $title
 * @var array<string, list<string>> $flashes
 * @var string $csrfToken
 */
$pageTitle = isset($title) && $title !== '' ? $title . ' — ' . $appName : $appName;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="/assets/img/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="auth-body">
<main class="auth-wrap">
    <?php if ($flashes !== []): ?>
    <div class="flash-wrap" role="status" aria-live="polite">
        <?php foreach ($flashes as $type => $messages): ?>
            <?php foreach ($messages as $message): ?>
                <div class="flash flash-<?= e($type) ?>"><?= e($message) ?></div>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?= $content ?>
</main>
</body>
</html>
