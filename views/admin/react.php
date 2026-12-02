<?php
declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: private, no-store, max-age=0');

$assetBase = 'assets/admin-react';
$assetDirectory = __DIR__ . '/../../' . $assetBase;
$manifestFile = $assetDirectory . '/.vite/manifest.json';
$manifest = is_readable($manifestFile) ? json_decode((string)file_get_contents($manifestFile), true) : null;
$entry = $manifest['index.html'] ?? [];
$script = $entry['file'] ?? null;
$loadApp = is_string($script) && is_readable($assetDirectory . '/' . $script);
if (!$loadApp) {
    http_response_code(503);
}

$admin = user();
$context = [
    'assetsBase' => $assetBase,
    'account' => [
        'name' => $admin['full_name'],
        'email' => $admin['email'],
    ],
    'storageScope' => dirname($_SERVER['SCRIPT_NAME'] ?? '/admin.php') . ':' . $admin['id'],
    'initialPath' => $initialPath,
    'demo' => $demo,
    'apiUrl' => 'api/admin.php',
    'liveUrl' => 'admin.php',
    'demoUrl' => 'admin.php?demo=1',
    'storefrontUrl' => url('home'),
    'logout' => ['url' => url('home'), 'csrf' => csrf_token()],
];
?>
<!doctype html>
<html lang="vi">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width,initial-scale=1">
 <meta name="theme-color" content="#f7f8fc">
 <title>Quản trị 3DPrintHub</title>
 <?php if ($loadApp): ?>
 <link rel="icon" href="<?=h($assetBase . '/favicon.ico')?>">
 <?php foreach ($entry['css'] ?? [] as $style): ?>
 <link rel="stylesheet" href="<?=h($assetBase . '/' . $style)?>">
 <?php endforeach; ?>
 <?php endif; ?>
</head>
<body>
 <?php if ($loadApp): ?>
 <div id="root">Đang tải bảng điều khiển…</div>
 <noscript><p>Hãy bật JavaScript để mở bảng điều khiển React. <a href="<?=h(url('home'))?>">Về trang bán hàng</a></p></noscript>
 <script type="application/json" id="3dprinthub-admin-host"><?=json_encode($context, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR)?></script>
 <script type="module" src="<?=h($assetBase . '/' . $script)?>"></script>
 <?php else: ?>
 <main>
  <h1>Chưa có bản dựng giao diện React</h1>
  <p>Xem hướng dẫn biên dịch trong README.md của dự án.</p>
  <a href="<?=h(url('home'))?>">Về trang bán hàng</a>
 </main>
 <?php endif; ?>
</body>
</html>
