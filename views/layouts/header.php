<<<<<<< HEAD
<?php defined('APP_BOOTSTRAPPED')||exit; ?>
=======
<?php 
defined('APP_BOOTSTRAPPED')||exit; 

// Truy vấn lấy số dư ví của user đang đăng nhập
$walletBalance = 0;
$authUser = function_exists('user') ? user() : null;
if ($authUser) {
    global $pdo;
    try {
        $stmtWallet = $pdo->prepare('SELECT balance FROM wallet_accounts WHERE user_id = ?');
        $stmtWallet->execute([$authUser['id']]);
        $walletBalance = (int)($stmtWallet->fetchColumn() ?? 0);
    } catch (Throwable $e) {
        $walletBalance = 0;
    }
}
$curPage = is_string($page ?? null) ? $page : 'home';
$navLink = static fn(string ...$keys): string => in_array($curPage, $keys, true) ? 'nav-link is-active' : 'nav-link';
$cartItemsCount = cart_count();
$unreadNotifCount = ($authUser && function_exists('unread_notification_count')) ? unread_notification_count((int)$authUser['id']) : 0;
$myVendorRow = ($authUser && function_exists('vendor_of_user')) ? vendor_of_user((int)$authUser['id']) : null;
$myApprovedVendorId = ($myVendorRow && ($myVendorRow['status'] ?? '') === 'approved') ? (int)$myVendorRow['id'] : null;
$unreadMsgCount = ($authUser && function_exists('unread_message_count')) ? unread_message_count((int)$authUser['id'], $myApprovedVendorId) : 0;
$userInitials = '';
if ($authUser) {
    $parts = preg_split('/\s+/u', trim((string)$authUser['full_name'])) ?: [];
    $first = $parts[0] ?? '';
    $last = count($parts) > 1 ? $parts[count($parts) - 1] : '';
    $char = static fn(string $s): string => function_exists('mb_substr') ? mb_strtoupper(mb_substr($s, 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($s, 0, 1));
    $userInitials = $char($first) . $char($last);
}
?>
>>>>>>> origin/Chi-Bao
<!doctype html><html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>3DPrintHub · Sàn sản phẩm in 3D</title>
<meta name="description" content="3DPrintHub - marketplace sản phẩm in 3D, gian hàng và quản trị">
<<<<<<< HEAD
<link rel="stylesheet" href="assets/style.css?v=<?=filemtime(__DIR__.'/../../assets/style.css')?>">
</head><body>
<div class="ambient ambient-one"></div><div class="ambient ambient-two"></div>
<header class="topbar">
 <a class="logo" href="<?=h(url('home'))?>"><span class="logo-icon">⬡</span>3D<span>PRINT</span>HUB</a>
 <nav aria-label="Điều hướng"><a href="<?=h(url('home'))?>">Trang chủ</a><a href="<?=h(url('catalog'))?>">Khám phá</a><a href="<?=h(url('apply'))?>">Bán hàng trên 3DPrintHub</a></nav>
 <div class="nav-actions">
  <a class="cart-link" href="<?=h(url('cart'))?>" title="Giỏ hàng">🛒 <span><?=cart_count()?></span></a>
  <?php if(user()):?>
  <?php if(user()['role']==='admin'):?><a class="btn btn-outline btn-sm" href="<?=h(url('admin_dashboard'))?>">Admin</a><?php endif;?>
  <?php if(user()['role']==='vendor'):?><a class="btn btn-outline btn-sm" href="<?=h(url('vendor_dashboard'))?>">Kênh bán</a><?php endif;?>
  <a class="user-pill" href="<?=h(url('my_orders'))?>"><?=h(user()['full_name'])?></a>
  <form class="inline-form" method="post" action="<?=h(url('home'))?>"><?php csrf_field();?><input type="hidden" name="action" value="logout"><button class="btn btn-ghost btn-sm">Đăng xuất</button></form>
  <?php else:?><a class="btn btn-ghost btn-sm" href="<?=h(url('login'))?>">Đăng nhập</a><a class="btn btn-primary btn-sm" href="<?=h(url('register'))?>">Đăng ký</a><?php endif;?>
=======
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/css/chatbot.css?v=3">
<?php if($curPage==='home'):?><script>document.documentElement.classList.add('js-3d');try{if(sessionStorage.getItem('3dph_intro_seen')==='1'||window.matchMedia('(prefers-reduced-motion:reduce)').matches){document.documentElement.classList.add('intro-skip');}}catch(_){}</script><?php endif;?>
</head><body class="<?=$curPage==='home'?'is-home':''?>">
<?php if($curPage==='home'):?>
<div class="intro-3d" id="intro3d" role="dialog" aria-label="Hiệu ứng chào mừng 3DPrintHub">
 <div class="intro-grid" aria-hidden="true"></div>
 <div class="intro-stage" aria-hidden="true">
  <div class="intro-ring intro-ring-a"></div>
  <div class="intro-ring intro-ring-b"></div>
  <div class="intro-cube">
   <span class="cube-face face-front">3D</span>
   <span class="cube-face face-back">⬡</span>
   <span class="cube-face face-right">PRINT</span>
   <span class="cube-face face-left">HUB</span>
   <span class="cube-face face-top">◈</span>
   <span class="cube-face face-bottom">✦</span>
  </div>
  <div class="intro-scan"></div>
 </div>
 <div class="intro-brand">
  <span class="intro-tag">3D PRINTING MARKETPLACE</span>
  <strong>3D<em>PRINT</em>HUB</strong>
  <div class="intro-bar"><span></span></div>
  <button type="button" class="intro-skip-btn" id="introSkip">Bỏ qua →</button>
 </div>
</div>
<?php endif;?>
<div class="ambient ambient-one"></div><div class="ambient ambient-two"></div>
<header class="topbar" id="siteHeader">
 <a class="logo" href="<?=h(url('home'))?>"><span class="logo-icon" aria-hidden="true">⬡</span><span class="logo-word">3D<em>PRINT</em>HUB</span></a>
 <nav id="mainNav" class="main-nav" aria-label="Điều hướng chính">
  <a class="<?=$navLink('home')?>" href="<?=h(url('home'))?>" <?=$curPage==='home'?'aria-current="page"':''?>>Trang chủ</a>
  <a class="<?=$navLink('catalog','product','shop')?>" href="<?=h(url('catalog'))?>" <?=in_array($curPage,['catalog','product','shop'],true)?'aria-current="page"':''?>>Khám phá</a>
  <a class="<?=$navLink('custom_quote')?>" href="<?=h(url('custom_quote'))?>" <?=$curPage==='custom_quote'?'aria-current="page"':''?>>Đặt in 3D</a>
  <?php if($authUser):?>
  <a class="<?=$navLink('topup')?>" href="<?=h(url('topup'))?>" <?=$curPage==='topup'?'aria-current="page"':''?>>Nạp ví</a>
  <?php if(in_array($authUser['role'],['client','vendor'],true)):?><a class="<?=$navLink('wallet_withdrawals')?>" href="<?=h(url('wallet_withdrawals'))?>" <?=$curPage==='wallet_withdrawals'?'aria-current="page"':''?>>Rút ví</a><?php endif;?>
  <?php endif;?>
  <a class="<?=$navLink('apply')?>" href="<?=h(url('apply'))?>" <?=$curPage==='apply'?'aria-current="page"':''?>>Bán hàng</a>
 </nav>
 <div class="nav-actions">
  <?php if($authUser):?>
  <a class="wallet-chip" href="<?=h(url('account',['tab'=>'wallet']))?>" title="Số dư ví & lịch sử giao dịch">
   <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
   <strong><?= h(money($walletBalance)) ?></strong>
  </a>
  <a class="cart-chip <?=$curPage==='account'&&($_GET['tab']??'')==='notifications'?'is-active':''?>" href="<?=h(url('account',['tab'=>'notifications']))?>" title="Thông báo" aria-label="Thông báo (<?=$unreadNotifCount?> chưa đọc)">
   <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
   <?php if($unreadNotifCount>0):?><span class="cart-badge has-items"><?=$unreadNotifCount?></span><?php endif;?>
  </a>
  <a class="cart-chip <?=$curPage==='messages'?'is-active':''?>" href="<?=h(url('messages'))?>" title="Tin nhắn với xưởng in" aria-label="Tin nhắn (<?=$unreadMsgCount?> chưa đọc)">
   <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
   <?php if($unreadMsgCount>0):?><span class="cart-badge has-items"><?=$unreadMsgCount?></span><?php endif;?>
  </a>
  <a class="cart-chip <?=$curPage==='account'&&($_GET['tab']??'')==='wishlist'?'is-active':''?>" href="<?=h(url('account',['tab'=>'wishlist']))?>" title="Sản phẩm yêu thích" aria-label="Sản phẩm yêu thích">
   <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
  </a>
  <?php endif;?>
  <a class="cart-chip <?=$curPage==='cart'?'is-active':''?>" href="<?=h(url('cart'))?>" title="Giỏ hàng" aria-label="Giỏ hàng (<?=$cartItemsCount?> sản phẩm)">
   <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
   <span class="cart-badge <?=$cartItemsCount>0?'has-items':''?>"><?=$cartItemsCount?></span>
  </a>
  <?php if($authUser):?>
  <?php if($authUser['role']==='admin'):?><a class="role-btn" href="<?=h(url('admin_dashboard'))?>">Quản trị</a><?php endif;?>
  <?php if($authUser['role']==='vendor'):?><a class="role-btn <?=$curPage==='vendor_dashboard'?'is-active':''?>" href="<?=h(url('vendor_dashboard'))?>">Kênh bán</a><?php endif;?>
  <a class="user-pill <?=in_array($curPage,['account','my_orders','order_detail'],true)?'is-active':''?>" href="<?=h(url('account'))?>" title="Tài khoản, đơn hàng & lịch sử ví"><span class="user-avatar" aria-hidden="true"><?=h($userInitials?:'U')?></span><span class="user-name"><?=h($authUser['full_name'])?></span></a>
  <form class="inline-form" method="post" action="<?=h(url('home'))?>"><?php csrf_field();?><input type="hidden" name="action" value="logout"><button class="logout-btn" title="Đăng xuất" aria-label="Đăng xuất"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg></button></form>
  <?php else:?><a class="btn btn-ghost btn-sm" href="<?=h(url('login'))?>">Đăng nhập</a><a class="btn btn-primary btn-sm" href="<?=h(url('register'))?>">Đăng ký</a><?php endif;?>
  <button type="button" class="nav-toggle" id="navToggle" aria-label="Mở menu điều hướng" aria-expanded="false" aria-controls="mainNav">
   <svg class="icon-menu" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="4" x2="20" y1="7" y2="7"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="17" y2="17"/></svg>
   <svg class="icon-close" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
  </button>
>>>>>>> origin/Chi-Bao
 </div>
</header>
<?php if($flash):?><div class="toast <?=($flash['type']??'')==='error'?'toast-error':''?>" id="toast"><?=h($flash['message'])?></div><?php endif;?>
<?php if($errors):?><div class="notice notice-error site-error" role="alert"><?=h(implode(' · ',$errors))?></div><?php endif;?>
<main>
