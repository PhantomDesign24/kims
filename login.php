<?php
/*
 * 파일명: login.php
 * 위치: /var/www/html/travel/login.php
 * 기능: 사용자 로그인 페이지
 * 작성일: 2025-05-19
 * 수정일: 2025-05-19
 */

// 중요: config.php를 포함하면 session_start()가 이미 호출되므로 세션 설정은 필요 없음
require_once(__DIR__ . '/includes/functions.php');

// 이미 로그인된 경우
if (isLoggedIn()) {
    // 리디렉션 URL이 있으면 해당 URL로, 없으면 마이페이지로
    $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : (SITE_URL . '/mypage.php');
    redirect($redirect);
    exit;
}

// 로그인 처리
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) ? true : false;
    
    if (empty($username) || empty($password)) {
        $error = '아이디와 비밀번호를 모두 입력하세요.';
    } else {
        try {
            $pdo = getDB();
            
            // 이메일 또는 아이디로 로그인 지원
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username OR email = :email");
            $stmt->execute([
                'username' => $username,
                'email' => $username
            ]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // 관리자는 관리자 로그인 페이지로 리디렉션
                if ($user['role'] === 'admin') {
                    $error = '일반 사용자 계정으로 로그인해주세요. 관리자는 관리자 로그인을 이용하세요.';
                } else {
                    // 세션 고정 공격 방지
                    session_regenerate_id(true);
                    
                    // 세션에 사용자 정보 저장
                    $_SESSION['user_id'] = $user['id'];
                    
                    // 자동 로그인 (Remember Me) 처리
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $expires = time() + (30 * 24 * 60 * 60); // 30일
                        
                        // user_tokens 테이블이 없다면 오류가 발생할 수 있으므로 확인
                        try {
                            $stmt = $pdo->prepare("
                                INSERT INTO user_tokens (user_id, token, expires_at, created_at)
                                VALUES (:user_id, :token, FROM_UNIXTIME(:expires), NOW())
                            ");
                            $stmt->execute([
                                'user_id' => $user['id'],
                                'token' => password_hash($token, PASSWORD_DEFAULT),
                                'expires' => $expires
                            ]);
                            
                            // 쿠키 설정 (HTTPOnly, 보안 쿠키)
                            setcookie(
                                'remember_token',
                                $user['id'] . ':' . $token,
                                $expires,
                                '/',
                                '',
                                isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                                true
                            );
                        } catch (PDOException $e) {
                            // user_tokens 테이블이 없는 경우 자동 로그인 기능은 무시하고 계속 진행
                            error_log("자동 로그인 토큰 저장 실패: " . $e->getMessage());
                        }
                    }
                    
                    // 마지막 로그인 시간 업데이트
                    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
                    $stmt->execute(['id' => $user['id']]);
                    
                    // 리디렉션 URL 확인
                    $redirectUrl = isset($_POST['redirect']) && !empty($_POST['redirect']) 
                        ? $_POST['redirect'] 
                        : SITE_URL . '/mypage.php';
                    
                    // 세션 데이터를 디스크에 기록
                    if (session_status() == PHP_SESSION_ACTIVE) {
                        session_write_close();
                    }
                    
                    // 리디렉션
                    redirect($redirectUrl);
                    exit;
                }
            } else {
                $error = '아이디 또는 비밀번호가 잘못되었습니다.';
            }
        } catch (PDOException $e) {
            $error = '로그인 처리 중 오류가 발생했습니다.';
            error_log($e->getMessage());
        }
    }
}

// 리디렉션 URL (로그인 후 이동할 페이지)
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : '';

// 페이지 제목 설정
$pageTitle = "로그인 - " . SITE_NAME;

// 헤더 포함
include(__DIR__ . '/templates/header.php');
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center py-3">
                    <h1 class="h4 mb-0">로그인</h1>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo h($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="username" class="form-label">아이디 또는 이메일</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-person text-primary"></i>
                                </span>
                                <input type="text" class="form-control border-start-0" id="username" name="username" placeholder="아이디 또는 이메일을 입력하세요" required autofocus>
                            </div>
                            <div class="invalid-feedback">아이디 또는 이메일을 입력하세요.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">비밀번호</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-lock text-primary"></i>
                                </span>
                                <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="비밀번호를 입력하세요" required>
                            </div>
                            <div class="invalid-feedback">비밀번호를 입력하세요.</div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label" for="remember">로그인 상태 유지</label>
                        </div>
                        
                        <?php if (!empty($redirect)): ?>
                            <input type="hidden" name="redirect" value="<?php echo h($redirect); ?>">
                        <?php endif; ?>
                        
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary">로그인</button>
                        </div>
                        
                        <div class="text-center">
                            <a href="<?php echo SITE_URL; ?>/forgot-password.php" class="text-decoration-none">비밀번호를 잊으셨나요?</a>
                        </div>
                    </form>
                </div>
                <div class="card-footer bg-light text-center py-3">
                    <p class="mb-0">계정이 없으신가요? <a href="<?php echo SITE_URL; ?>/register.php<?php echo !empty($redirect) ? '?redirect=' . h(urlencode($redirect)) : ''; ?>" class="text-decoration-none">회원가입</a></p>
                </div>
            </div>
            
            <?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
                <div class="alert alert-success mt-3 text-center">
                    성공적으로 로그아웃되었습니다.
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php
// 푸터 포함
include(__DIR__ . '/templates/footer.php');
?>