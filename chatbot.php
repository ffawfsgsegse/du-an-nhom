<?php
declare(strict_types=1);
// Không để PHP warning/fatal HTML làm hỏng JSON của giao diện chatbot.
ini_set('display_errors','0');
error_reporting(E_ALL);
ob_start();
define('APP_BOOTSTRAPPED',true);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function chatbot_json(int $code, array $payload): never {
    if (ob_get_level()>0) ob_clean();
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    require __DIR__.'/config.php';
    require __DIR__.'/app/helpers.php';
    require __DIR__.'/app/chatbot/engine.php';
} catch (Throwable $e) {
    error_log('3DPrintHub chatbot bootstrap: '.$e->getMessage());
    chatbot_json(500,['error'=>'Máy chủ chatbot chưa sẵn sàng. Vui lòng kiểm tra cấu hình PHP/MySQL.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') chatbot_json(405,['error'=>'Chỉ hỗ trợ POST.']);
if (!str_contains(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) {
    chatbot_json(415,['error'=>'Dữ liệu phải là JSON.']);
}
$raw=file_get_contents('php://input',false,null,0,8192);
$data=json_decode($raw ?: '', true);
if (!is_array($data)) chatbot_json(400,['error'=>'JSON không hợp lệ.']);
if (!hash_equals(csrf_token(),(string)($data['csrf'] ?? ''))) chatbot_json(403,['error'=>'Phiên chat không hợp lệ. Tải lại trang rồi thử lại.']);
$message=trim((string)($data['message'] ?? ''));
$length=function_exists('mb_strlen') ? mb_strlen($message,'UTF-8') : strlen($message);
if ($length < 2 || $length > 400) chatbot_json(422,['error'=>'Câu hỏi phải dài từ 2 đến 400 ký tự.']);
$now=time();
$window=array_values(array_filter($_SESSION['chatbot_calls'] ?? [], static fn($t)=>$t>$now-60));
if (count($window)>=12) chatbot_json(429,['error'=>'Bạn gửi quá nhanh. Vui lòng thử lại sau một phút.']);
$window[]=$now;
$_SESSION['chatbot_calls']=$window;
$pageProductId=filter_var($data['product_id'] ?? null,FILTER_VALIDATE_INT);
$pageProductId=$pageProductId && $pageProductId>0 ? min($pageProductId,2147483647) : null;
try {
    $history=$_SESSION['chatbot_history'] ?? [];
    $answer=chat_reply($message,$pageProductId,$history);
    $history[]=['role'=>'user','content'=>$message];
    $history[]=['role'=>'assistant','content'=>$answer['reply']];
    $_SESSION['chatbot_history']=array_slice($history,-24);
    chatbot_json(200,$answer);
} catch (Throwable $e) {
    error_log('3DPrintHub chatbot: '.$e->getMessage());
    chatbot_json(500,['error'=>'Chatbot đang gặp sự cố. Vui lòng thử lại sau.']);
}
