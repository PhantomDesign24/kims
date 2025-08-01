<?php
/*
 * 파일명: forgot-password.php
 * 위치: /var/www/html/travel/forgot-password.php
 * 기능: 비밀번호 찾기/재설정 페이지 (보안 질문 방식)
 * 작성일: 2025-05-19
 * 수정일: 2025-05-27
 */

// 세션 설정 및 시작
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/includes/functions.php');

// 이미 로그인된 경우
if (isLoggedIn()) {
    redirect(SITE_URL);
    exit;
}

// 단계 설정 (step1: 사용자 확인, step2: 보안 질문, step3: 비밀번호 재설정)
$step = isset($_GET['step']) ? $_GET['step'] : 'step1';

// 오류 및 성공 메시지
$error = '';
$success = '';

// 세션에서 진행 상태 확인
$verifiedUserId = isset($_SESSION['password_reset_user_id']) ? $_SESSION['password_reset_user_id'] : null;
$verifiedStep = isset($_SESSION['password_reset_step']) ? $_SESSION['password_reset_step'] : 'step1';

// 단계 1: 사용자 확인
if ($step === 'step1' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (empty($username) || empty($email)) {
        $error = '아이디와 이메일을 모두 입력하세요.';
    } else {
        try {
            $pdo = getDB();
            
            // 사용자 확인
            $stmt = $pdo->prepare("
                SELECT id, name, security_question 
                FROM users 
                WHERE username = :username AND email = :email
            ");
            $stmt->execute([
                'username' => $username,
                'email' => $email
            ]);
            $user = $stmt->fetch();
            
            if ($user) {
                if (empty($user['security_question'])) {
                    $error = '보안 질문이 설정되지 않은 계정입니다. 고객센터로 문의해주세요.';
                } else {
                    // 세션에 사용자 정보 저장
                    $_SESSION['password_reset_user_id'] = $user['id'];
                    $_SESSION['password_reset_step'] = 'step2';
                    $_SESSION['password_reset_question'] = $user['security_question'];
                    $_SESSION['password_reset_name'] = $user['name'];
                    
                    // 단계 2로 이동
                    redirect('forgot-password.php?step=step2');
                    exit;
                }
            } else {
                $error = '입력하신 정보와 일치하는 계정을 찾을 수 없습니다.';
            }
        } catch (PDOException $e) {
            $error = '처리 중 오류가 발생했습니다.';
            error_log($e->getMessage());
        }
    }
}

// 단계 2: 보안 질문 확인
if ($step === 'step2') {
    // 단계 1을 거치지 않고 접근한 경우
    if (!$verifiedUserId || $verifiedStep !== 'step2') {
        redirect('forgot-password.php');
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $answer = trim($_POST['security_answer'] ?? '');
        
        if (empty($answer)) {
            $error = '보안 답변을 입력하세요.';
        } else {
            try {
                $pdo = getDB();
                
                // 저장된 답변 가져오기
                $stmt = $pdo->prepare("SELECT security_answer FROM users WHERE id = :id");
                $stmt->execute(['id' => $verifiedUserId]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($answer, $user['security_answer'])) {
                    // 답변이 맞으면 단계 3으로
                    $_SESSION['password_reset_step'] = 'step3';
                    redirect('forgot-password.php?step=step3');
                    exit;
                } else {
                    $error = '보안 답변이 일치하지 않습니다.';
                }
            } catch (PDOException $e) {
                $error = '처리 중 오류가 발생했습니다.';
                error_log($e->getMessage());
            }
        }
    }
}

// 단계 3: 비밀번호 재설정
if ($step === 'step3') {
    // 단계 2를 거치지 않고 접근한 경우
    if (!$verifiedUserId || $verifiedStep !== 'step3') {
        redirect('forgot-password.php');
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';
        
        if (empty($password)) {
            $error = '새 비밀번호를 입력하세요.';
        } elseif (strlen($password) < 8) {
            $error = '비밀번호는 8자 이상이어야 합니다.';
        } elseif ($password !== $passwordConfirm) {
            $error = '비밀번호와 비밀번호 확인이 일치하지 않습니다.';
        } else {
            try {
                $pdo = getDB();
                
                // 비밀번호 업데이트
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET password = :password, updated_at = NOW() 
                    WHERE id = :id
                ");
                $stmt->execute([
                    'password' => $passwordHash,
                    'id' => $verifiedUserId
                ]);
                
                // 세션 정리
                unset($_SESSION['password_reset_user_id']);
                unset($_SESSION['password_reset_step']);
                unset($_SESSION['password_reset_question']);
                unset($_SESSION['password_reset_name']);
                
                $success = '비밀번호가 성공적으로 변경되었습니다. 새 비밀번호로 로그인해주세요.';
                
                // 3초 후 로그인 페이지로 리디렉션
                header("Refresh: 3; URL=" . SITE_URL . "/login.php");
            } catch (PDOException $e) {
                $error = '처리 중 오류가 발생했습니다.';
                error_log($e->getMessage());
            }
        }
    }
}

// 페이지 제목 설정
$pageTitle = "비밀번호 찾기 - " . SITE_NAME;

// 헤더 포함
include(__DIR__ . '/templates/header.php');
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center py-3">
                    <h1 class="h4 mb-0">비밀번호 찾기</h1>
                </div>
                <div class="card-body p-4">
                    <!-- 진행 상태 표시 -->
                    <div class="progress mb-4" style="height: 25px;">
                        <div class="progress-bar <?php echo $step === 'step1' ? 'bg-primary' : 'bg-success'; ?>" 
                             role="progressbar" style="width: 33.33%">
                            <span class="fw-bold">1. 계정 확인</span>
                        </div>
                        <div class="progress-bar <?php 
                            echo $step === 'step1' ? 'bg-secondary' : ($step === 'step2' ? 'bg-primary' : 'bg-success'); 
                        ?>" role="progressbar" style="width: 33.33%">
                            <span class="fw-bold">2. 보안 질문</span>
                        </div>
                        <div class="progress-bar <?php 
                            echo ($step === 'step1' || $step === 'step2') ? 'bg-secondary' : 'bg-primary'; 
                        ?>" role="progressbar" style="width: 33.34%">
                            <span class="fw-bold">3. 비밀번호 재설정</span>
                        </div>
                    </div>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo h($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success" role="alert">
                            <?php echo h($success); ?>
                        </div>
                    <?php else: ?>
                        <?php if ($step === 'step1'): ?>
                            <p class="text-muted mb-4">계정 정보를 입력하여 본인 확인을 진행합니다.</p>
                            <form method="POST" action="forgot-password.php?step=step1" class="needs-validation" novalidate>
                                <div class="mb-3">
                                    <label for="username" class="form-label">아이디</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-person text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="username" name="username" 
                                               placeholder="가입 시 사용한 아이디" required autofocus>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">이메일</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-envelope text-primary"></i>
                                        </span>
                                        <input type="email" class="form-control border-start-0" id="email" name="email" 
                                               placeholder="가입 시 등록한 이메일" required>
                                    </div>
                                </div>
                                
                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-primary">다음 단계</button>
                                </div>
                            </form>
                            
                        <?php elseif ($step === 'step2'): ?>
                            <p class="text-muted mb-3">
                                <strong><?php echo h($_SESSION['password_reset_name'] ?? ''); ?></strong>님, 
                                보안 질문에 답변해주세요.
                            </p>
                            <form method="POST" action="forgot-password.php?step=step2" class="needs-validation" novalidate>
                                <div class="mb-3">
                                    <label class="form-label fw-bold text-primary">보안 질문</label>
                                    <div class="alert alert-info">
                                        <i class="bi bi-question-circle me-2"></i>
                                        <?php echo h($_SESSION['password_reset_question'] ?? ''); ?>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="security_answer" class="form-label">답변</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-shield-lock text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="security_answer" 
                                               name="security_answer" placeholder="보안 질문에 대한 답변" required autofocus>
                                    </div>
                                    <div class="form-text">가입 시 입력한 답변과 정확히 일치해야 합니다.</div>
                                </div>
                                
                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-primary">확인</button>
                                </div>
                            </form>
                            
                        <?php elseif ($step === 'step3'): ?>
                            <p class="text-muted mb-4">새로운 비밀번호를 입력해주세요.</p>
                            <form method="POST" action="forgot-password.php?step=step3" class="needs-validation" novalidate>
                                <div class="mb-3">
                                    <label for="password" class="form-label">새 비밀번호</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-lock text-primary"></i>
                                        </span>
                                        <input type="password" class="form-control border-start-0" id="password" 
                                               name="password" placeholder="새 비밀번호를 입력하세요" required>
                                    </div>
                                    <div class="form-text">8자 이상의 영문, 숫자, 특수문자 조합</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password_confirm" class="form-label">새 비밀번호 확인</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-lock-fill text-primary"></i>
                                        </span>
                                        <input type="password" class="form-control border-start-0" id="password_confirm" 
                                               name="password_confirm" placeholder="새 비밀번호를 다시 입력하세요" required>
                                    </div>
                                </div>
                                
                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-primary">비밀번호 변경</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-light text-center py-3">
                    <p class="mb-0">
                        <a href="<?php echo SITE_URL; ?>/login.php" class="text-decoration-none">
                            <i class="bi bi-arrow-left"></i> 로그인으로 돌아가기
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
// 푸터 포함
include(__DIR__ . '/templates/footer.php');
?>