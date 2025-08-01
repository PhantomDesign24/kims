<?php
/*
 * 파일명: register.php
 * 위치: /var/www/html/travel/register.php
 * 기능: 사용자 회원가입 페이지
 * 작성일: 2025-05-19
 * 수정일: 2025-05-19
 */

// config.php를 통해 세션이 이미 시작됨
require_once(__DIR__ . '/includes/functions.php');

// 이미 로그인된 경우
if (isLoggedIn()) {
    redirect(SITE_URL);
    exit;
}

// 회원가입 처리
$error = '';
$success = false;
$formData = [
    'username' => '',
    'email' => '',
    'name' => '',
    'phone' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	// 폼 데이터 가져오기 부분 수정
	$formData = [
		'username' => trim($_POST['username'] ?? ''),
		'email' => trim($_POST['email'] ?? ''),
		'name' => trim($_POST['name'] ?? ''),
		'phone' => trim($_POST['phone'] ?? ''),
		'security_question' => trim($_POST['security_question'] ?? ''),
		'security_answer' => trim($_POST['security_answer'] ?? ''),
		'password' => $_POST['password'] ?? '',
		'password_confirm' => $_POST['password_confirm'] ?? ''
	];

    
    // 유효성 검사
    if (empty($formData['username'])) {
        $error = '아이디를 입력하세요.';
    } elseif (strlen($formData['username']) < 4 || strlen($formData['username']) > 20) {
        $error = '아이디는 4~20자 사이로 입력하세요.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $formData['username'])) {
        $error = '아이디는 영문자, 숫자, 밑줄(_)만 사용할 수 있습니다.';
    } elseif (empty($formData['email'])) {
        $error = '이메일을 입력하세요.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = '유효한 이메일 주소를 입력하세요.';
    } elseif (empty($formData['name'])) {
        $error = '이름을 입력하세요.';
    } elseif (empty($formData['password'])) {
        $error = '비밀번호를 입력하세요.';
    } elseif (strlen($formData['password']) < 8) {
        $error = '비밀번호는 8자 이상이어야 합니다.';
    } elseif ($formData['password'] !== $formData['password_confirm']) {
        $error = '비밀번호와 비밀번호 확인이 일치하지 않습니다.';
	} elseif (empty($formData['security_question'])) {
		$error = '보안 질문을 선택하세요.';
	} elseif (empty($formData['security_answer'])) {
		$error = '보안 답변을 입력하세요.';
	} else {
        try {
            $pdo = getDB();
            
            // 아이디 중복 확인
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
            $stmt->execute(['username' => $formData['username']]);
            if ($stmt->fetch()) {
                $error = '이미 사용 중인 아이디입니다.';
            } else {
                // 이메일 중복 확인
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
                $stmt->execute(['email' => $formData['email']]);
                if ($stmt->fetch()) {
                    $error = '이미 사용 중인 이메일입니다.';
                } else {
                    // 비밀번호 해시
                    $passwordHash = password_hash($formData['password'], PASSWORD_DEFAULT);
                    
                    // 회원 등록
                   $stmt = $pdo->prepare("
						INSERT INTO users (username, password, email, name, phone, security_question, security_answer, role, created_at, updated_at)
						VALUES (:username, :password, :email, :name, :phone, :security_question, :security_answer, 'user', NOW(), NOW())
					");
                    
                    $result = $stmt->execute([
    'username' => $formData['username'],
    'password' => $passwordHash,
    'email' => $formData['email'],
    'name' => $formData['name'],
    'phone' => $formData['phone'],
    'security_question' => $formData['security_question'],
    'security_answer' => password_hash($formData['security_answer'], PASSWORD_DEFAULT)  // 보안 답변도 해시화
]);
                    
                    if ($result) {
                        $userId = $pdo->lastInsertId();
                        
                        // 회원가입 축하 포인트 지급
                        if (defined('POINT_SIGNUP') && POINT_SIGNUP > 0) {
                            addUserPoints(
                                $userId,
                                POINT_SIGNUP,
                                'signup',
                                null,
                                '회원가입 축하 포인트'
                            );
                        }
                        
                        // 회원가입 성공
                        $success = true;
                        
                        // 리디렉션 URL
                        $redirectUrl = isset($_POST['redirect']) && !empty($_POST['redirect']) 
                            ? $_POST['redirect'] 
                            : SITE_URL . '/login.php?registered=success';
                        
                        // 3초 후 로그인 페이지로 리디렉션
                        header("Refresh: 3; URL={$redirectUrl}");
                    } else {
                        $error = '회원가입 처리 중 오류가 발생했습니다.';
                    }
                }
            }
        } catch (PDOException $e) {
            $error = '회원가입 처리 중 오류가 발생했습니다.';
            error_log($e->getMessage());
        }
    }
}

// 리디렉션 URL (로그인 후 이동할 페이지)
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : '';

// 페이지 제목 설정
$pageTitle = "회원가입 - " . SITE_NAME;

// 헤더 포함
include(__DIR__ . '/templates/header.php');
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center py-3">
                    <h1 class="h4 mb-0">회원가입</h1>
                </div>
                <div class="card-body p-4">
                    <?php if ($success): ?>
                        <div class="alert alert-success" role="alert">
                            <h4 class="alert-heading">회원가입 완료!</h4>
                            <p>회원가입이 성공적으로 완료되었습니다. 잠시 후 로그인 페이지로 이동합니다.</p>
                            <?php if (defined('POINT_SIGNUP') && POINT_SIGNUP > 0): ?>
                                <hr>
                                <p class="mb-0">회원가입 축하 포인트 <?php echo formatPrice(POINT_SIGNUP); ?>가 지급되었습니다.</p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger" role="alert">
                                <?php echo h($error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" class="needs-validation" novalidate>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="username" class="form-label">아이디 <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-person text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="username" name="username" placeholder="4~20자 영문, 숫자, 밑줄(_)" value="<?php echo h($formData['username']); ?>" required>
                                    </div>
                                    <div class="form-text">4~20자의 영문자, 숫자, 밑줄(_) 조합</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">이메일 <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-envelope text-primary"></i>
                                        </span>
                                        <input type="email" class="form-control border-start-0" id="email" name="email" placeholder="example@domain.com" value="<?php echo h($formData['email']); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">이름 <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-person-badge text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="name" name="name" placeholder="이름을 입력하세요" value="<?php echo h($formData['name']); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">연락처</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-telephone text-primary"></i>
                                        </span>
                                        <input type="tel" class="form-control border-start-0" id="phone" name="phone" placeholder="연락처를 입력하세요" value="<?php echo h($formData['phone']); ?>">
                                    </div>
                                </div>
								<div class="col-12 mb-3">
									<label for="security_question" class="form-label">보안 질문 <span class="text-danger">*</span></label>
									<div class="input-group">
										<span class="input-group-text bg-white border-end-0">
											<i class="bi bi-question-circle text-primary"></i>
										</span>
										<select class="form-select border-start-0" id="security_question" name="security_question" required>
											<option value="">보안 질문을 선택하세요</option>
											<option value="출신 초등학교 이름은?">출신 초등학교 이름은?</option>
											<option value="어머니의 성함은?">어머니의 성함은?</option>
											<option value="아버지의 성함은?">아버지의 성함은?</option>
											<option value="가장 좋아하는 색깔은?">가장 좋아하는 색깔은?</option>
											<option value="태어난 도시 이름은?">태어난 도시 이름은?</option>
											<option value="첫 반려동물의 이름은?">첫 반려동물의 이름은?</option>
											<option value="가장 좋아하는 음식은?">가장 좋아하는 음식은?</option>
										</select>
									</div>
									<div class="form-text">비밀번호를 잊으셨을 때 본인 확인용으로 사용됩니다.</div>
								</div>

								<div class="col-12 mb-3">
									<label for="security_answer" class="form-label">보안 답변 <span class="text-danger">*</span></label>
									<div class="input-group">
										<span class="input-group-text bg-white border-end-0">
											<i class="bi bi-shield-lock text-primary"></i>
										</span>
										<input type="text" class="form-control border-start-0" id="security_answer" name="security_answer" 
											   placeholder="보안 질문에 대한 답변을 입력하세요" required>
									</div>
									<div class="form-text">답변은 정확히 기억할 수 있는 것으로 입력하세요.</div>
								</div>
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">비밀번호 <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-lock text-primary"></i>
                                        </span>
                                        <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="비밀번호를 입력하세요" required>
                                    </div>
                                    <div class="form-text">8자 이상의 영문, 숫자, 특수문자 조합</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="password_confirm" class="form-label">비밀번호 확인 <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-lock-fill text-primary"></i>
                                        </span>
                                        <input type="password" class="form-control border-start-0" id="password_confirm" name="password_confirm" placeholder="비밀번호를 다시 입력하세요" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                                <label class="form-check-label" for="terms">
                                    <a href="<?php echo SITE_URL; ?>/terms.php" target="_blank">이용약관</a>과 
                                    <a href="<?php echo SITE_URL; ?>/privacy.php" target="_blank">개인정보 처리방침</a>에 동의합니다.
                                </label>
                                <div class="invalid-feedback">이용약관과 개인정보 처리방침에 동의해야 합니다.</div>
                            </div>
                            
                            <?php if (!empty($redirect)): ?>
                                <input type="hidden" name="redirect" value="<?php echo h($redirect); ?>">
                            <?php endif; ?>
                            
                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary">회원가입</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-light text-center py-3">
                    <p class="mb-0">이미 계정이 있으신가요? <a href="<?php echo SITE_URL; ?>/login.php<?php echo !empty($redirect) ? '?redirect=' . h(urlencode($redirect)) : ''; ?>" class="text-decoration-none">로그인</a></p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
// 푸터 포함
include(__DIR__ . '/templates/footer.php');
?>