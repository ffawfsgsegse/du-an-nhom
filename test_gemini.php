<?php
declare(strict_types=1);
// Chỉ cho phép kiểm tra kết nối Google Gemini API qua Terminal.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('APP_BOOTSTRAPPED', true);
require __DIR__ . '/app/chatbot/engine.php';

$settings = chat_ai_settings();
if ($settings === null) {
    exit("Chua cau hinh GEMINI_API_KEY (hoac app/chatbot/config.local.php) hoac thieu cURL.\n");
}

echo "Dang kiem tra Google Gemini ({$settings['model']})...\n";
$reply = chat_ai_answer('Tại sao in PLA bị kéo tơ? Trả lời ngắn trong 2 câu.', []);
if ($reply === null) {
    exit('Ket noi that bai (trang thai: ' . chat_ai_state() . ").\n");
}
echo "Ket noi Gemini thanh cong!\n\n{$reply}\n";
