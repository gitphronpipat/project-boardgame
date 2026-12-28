<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Shared Head Partial (application/views/player/components/game_head.php)
 * โหลด Meta, Google Fonts (Sarabun), Font Awesome, Bootstrap 5.3.3 และ jQuery 3.7.0
 */
?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<?php if (!empty($title)): ?>
    <title><?= htmlspecialchars($title) ?></title>
<?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body { min-height: 100dvh; padding-bottom: env(safe-area-inset-bottom); }
        button, a, .btn { touch-action: manipulation; -webkit-tap-highlight-color: transparent; }
        @media (max-width: 576px) { input, select, textarea { font-size: 16px !important; } }
    </style>
