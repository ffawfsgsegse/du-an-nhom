<?php
<<<<<<< HEAD

declare(strict_types=1);
defined('APP_BOOTSTRAPPED') || exit;
function auth_action(string $action): void
{
    global $pdo;
    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Đã đăng xuất.');
        go('home');
    }
    if ($action === 'register') {
        if (user()) go('home');
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pw = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if (strlen($name) < 2 || strlen($name) > 100) throw new RuntimeException('Họ tên cần 2–100 ký tự.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) throw new RuntimeException('Email không hợp lệ.');
        if (strlen($pw) < 8 || $pw !== $confirm) throw new RuntimeException('Mật khẩu từ 8 ký tự và xác nhận phải trùng nhau.');
        if (empty($_POST['agree_terms'])) throw new RuntimeException('Bạn cần đồng ý với Điều khoản & Chính sách.');
        if (dbone('SELECT id FROM users WHERE email=?', [$email])) throw new RuntimeException('Email đã tồn tại.');
        execsql('INSERT INTO users(full_name,email,password,role,status) VALUES(?,?,?,"client",1)', [$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        flash('Đăng ký thành công. Hãy đăng nhập.');
        go('login');
    }
    if ($action === 'login') {
        if (user()) go('home');
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pw = (string)($_POST['password'] ?? '');
        $attempts = array_values(array_filter($_SESSION['login_attempts'] ?? [], static fn($t) => $t > time() - 300));
        if (count($attempts) >= 10) throw new RuntimeException('Quá nhiều lần đăng nhập sai. Hãy thử lại sau 5 phút.');
        $u = dbone('SELECT * FROM users WHERE email=?', [$email]);
        if (!$u || !(int)$u['status'] || !password_verify($pw, $u['password'])) {
            $attempts[] = time();
            $_SESSION['login_attempts'] = $attempts;
            throw new RuntimeException('Email hoặc mật khẩu không chính xác.');
        }
        session_regenerate_id(true);
        unset($_SESSION['login_attempts']);
        $_SESSION['uid'] = (int)$u['id'];
        flash('Đăng nhập thành công, chào ' . $u['full_name'] . '!');
        $redir = (string)($_POST['redirect'] ?? '');
        $redirId = (int)($_POST['redirect_id'] ?? 0);
        if ($redir === 'product' && $redirId > 0) {
            go('product', ['id' => $redirId]);
        }
        go($u['role'] === 'admin' ? 'admin_dashboard' : ($u['role'] === 'vendor' ? 'vendor_dashboard' : 'home'));
    }
    if ($action === 'apply_vendor') {
        $u = need_role('client');
        if (vendor_of_user()) throw new RuntimeException('Bạn đã có hồ sơ đăng ký gian hàng.');
        $name = trim((string)($_POST['shop_name'] ?? ''));
        $phone = trim((string)($_POST['contact_phone'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $tech = implode(', ', array_intersect((array)($_POST['printer_tech'] ?? []), ['FDM', 'SLA/DLP Resin', 'SLS', 'MJF']));
        $capacity = trim((string)($_POST['capacity'] ?? ''));
        $volume = trim((string)($_POST['max_build_volume'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $tax = trim((string)($_POST['tax_or_cccd'] ?? ''));
        $bankName = trim((string)($_POST['bank_name'] ?? ''));
        $bankAcc = trim((string)($_POST['bank_account'] ?? ''));
        $bankHolder = strtoupper(trim((string)($_POST['bank_account_holder'] ?? '')));

        if (strlen($name) < 3 || strlen($name) > 150) throw new RuntimeException('Tên gian hàng từ 3–150 ký tự.');
        if (!preg_match('/^[+0-9 .-]{8,20}$/', $phone)) throw new RuntimeException('Số điện thoại xưởng không hợp lệ.');
        if (strlen($address) < 5 || strlen($address) > 255) throw new RuntimeException('Địa chỉ xưởng không hợp lệ.');
        if ($tech === '') throw new RuntimeException('Hãy chọn ít nhất một công nghệ in 3D.');
        if (strlen($tax) < 9 || strlen($tax) > 30) throw new RuntimeException('Số CCCD hoặc Mã số thuế không hợp lệ.');
        if ($bankName === '' || strlen($bankAcc) < 6 || strlen($bankHolder) < 3) throw new RuntimeException('Vui lòng nhập đầy đủ thông tin tài khoản ngân hàng nhận đối soát.');
        if (empty($_POST['agree_terms'])) throw new RuntimeException('Bạn cần đồng ý với điều khoản hoạt động của 3DPrintHub.');

        execsql(
            'INSERT INTO vendors(user_id,shop_name,address,contact_phone,printer_capacity,printer_tech,max_build_volume,description,tax_or_cccd,bank_name,bank_account,bank_account_holder,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,"pending")',
            [$u['id'], $name, $address, $phone, $capacity, $tech, $volume, $desc, $tax, $bankName, $bankAcc, $bankHolder]
        );
        flash('Đã gửi hồ sơ mở gian hàng chi tiết. Admin sẽ thẩm định và phản hồi sớm.');
        go('apply');
    }
=======
declare(strict_types=1);
defined('APP_BOOTSTRAPPED')||exit;
function auth_action(string $action): void {
 global $pdo;
 if($action==='logout'){
  $_SESSION=[]; session_regenerate_id(true); flash('Đã đăng xuất.');go('home');
 }
 if($action==='register'){
  if(user())go('home');
  $name=trim((string)($_POST['name']??''));$email=strtolower(trim((string)($_POST['email']??'')));$pw=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm_password']??'');
  if(utf8_len($name)<2||utf8_len($name)>100)throw new RuntimeException('Họ tên cần 2–100 ký tự.');
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>120)throw new RuntimeException('Email không hợp lệ.');
  if(strlen($pw)<8||$pw!==$confirm)throw new RuntimeException('Mật khẩu từ 8 ký tự và xác nhận phải trùng nhau.');
  if(dbone('SELECT id FROM users WHERE email=?',[$email]))throw new RuntimeException('Email đã tồn tại.');
  execsql('INSERT INTO users(full_name,email,password,role,status) VALUES(?,?,?,"client",1)',[$name,$email,password_hash($pw,PASSWORD_DEFAULT)]);
  flash('Đăng ký thành công. Hãy đăng nhập.');go('login');
 }
 if($action==='login'){
  if(user())go('home');
  $email=strtolower(trim((string)($_POST['email']??'')));$pw=(string)($_POST['password']??'');
  $attempts=array_values(array_filter($_SESSION['login_attempts']??[],static fn($t)=>$t>time()-300));
  if(count($attempts)>=10)throw new RuntimeException('Quá nhiều lần đăng nhập sai. Hãy thử lại sau 5 phút.');
  $u=dbone('SELECT * FROM users WHERE email=?',[$email]);
  if(!$u||!(int)$u['status']||!password_verify($pw,$u['password'])){ $attempts[]=time();$_SESSION['login_attempts']=$attempts;throw new RuntimeException('Email hoặc mật khẩu không chính xác.'); }
  session_regenerate_id(true);unset($_SESSION['login_attempts']);$_SESSION['uid']=(int)$u['id'];
  flash('Đăng nhập thành công, chào '.$u['full_name'].'!');
  go($u['role']==='admin'?'admin_dashboard':($u['role']==='vendor'?'vendor_dashboard':'home'));
 }
 if($action==='apply_vendor'){
  $u=need_role('client');
  if(vendor_of_user())throw new RuntimeException('Bạn đã có hồ sơ đăng ký gian hàng.');
  $name=trim((string)($_POST['shop_name']??''));$address=trim((string)($_POST['address']??''));$capacity=trim((string)($_POST['capacity']??''));
  if(utf8_len($name)<3||utf8_len($name)>150||utf8_len($address)<5||utf8_len($address)>255||utf8_len($capacity)>255)throw new RuntimeException('Tên gian hàng, địa chỉ hoặc năng lực máy in không hợp lệ.');
  execsql('INSERT INTO vendors(user_id,shop_name,address,printer_capacity,status) VALUES(?,?,?, ?, "pending")',[$u['id'],$name,$address,$capacity]);
  flash('Đã gửi hồ sơ. Admin sẽ duyệt trước khi bạn đăng hàng.');go('apply');
 }
>>>>>>> origin/Chi-Bao
}
