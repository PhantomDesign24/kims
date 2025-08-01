<?php
/*
 * 파일명: login.php
 * 위치: /var/www/html/travel/admin/login.php
 * 기능: 관리자 로그인 페이지 (디버깅 코드 추가)
 * 작성일: 2025-05-19
 */

// 오류 표시 설정
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once(__DIR__ . '/../includes/functions.php');

// 디버깅 로그 파일
$logFile = __DIR__ . '/login_debug.log';
function writeLog($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

writeLog("로그인 페이지 접근");

// 이미 로그인된 경우
if (isLoggedIn() && isAdmin()) {
    writeLog("이미 로그인됨: " . getCurrentUser()['username']);
    redirect(SITE_URL . '/admin/index.php');
}

// 로그인 처리
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    writeLog("로그인 시도");
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    writeLog("입력 ID: $username");
    
    if (empty($username) || empty($password)) {
        $error = '아이디와 비밀번호를 모두 입력하세요.';
        writeLog("유효성 검사 실패: 빈 필드");
    } else {
        try {
            $pdo = getDB();
            writeLog("DB 연결 성공");
            
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();
            
            if ($user) {
                writeLog("사용자 찾음: " . $user['username'] . ", 역할: " . $user['role']);
                
                // 비밀번호 디버깅 (실제 환경에서는 보안을 위해 제거)
                $passCheck = password_verify($password, $user['password']);
                writeLog("비밀번호 검증 결과: " . ($passCheck ? "성공" : "실패"));
                
                if ($passCheck) {
                    // 관리자 권한 확인
                    if ($user['role'] === 'admin') {
                        writeLog("관리자 권한 확인 성공");
                        
                        // 세션에 사용자 정보 저장
                        $_SESSION['user_id'] = $user['id'];
                        writeLog("세션 정보 저장: user_id = " . $user['id']);
                        
                        // 마지막 로그인 시간 업데이트
                        try {
                            $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
                            $stmt->execute(['id' => $user['id']]);
                            writeLog("마지막 로그인 시간 업데이트 성공");
                        } catch (Exception $e) {
                            writeLog("마지막 로그인 시간 업데이트 실패: " . $e->getMessage());
                        }
                        
                        // 리디렉션 URL 확인
                        $redirectUrl = isset($_POST['redirect']) && !empty($_POST['redirect']) 
                            ? $_POST['redirect'] 
                            : SITE_URL . '/admin/index.php';
                        
                        // URL이 admin/admin과 같은 중복을 포함하는지 확인하고 수정
                        $redirectUrl = preg_replace('|/admin/admin/|', '/admin/', $redirectUrl);
                        writeLog("리디렉션 URL: $redirectUrl");
                        
                        // 관리자 대시보드로 리디렉션
                        writeLog("리디렉션 시작");
                        redirect($redirectUrl);
                        exit; // 리디렉션 후 스크립트 종료
                    } else {
                        $error = '관리자 권한이 없습니다.';
                        writeLog("권한 오류: 관리자가 아님 (역할: " . $user['role'] . ")");
                    }
                } else {
                    $error = '아이디 또는 비밀번호가 잘못되었습니다.';
                    writeLog("비밀번호 불일치");
                }
            } else {
                $error = '아이디 또는 비밀번호가 잘못되었습니다.';
                writeLog("사용자를 찾을 수 없음: $username");
            }
        } catch (PDOException $e) {
            $error = '데이터베이스 오류가 발생했습니다.';
            writeLog("DB 오류: " . $e->getMessage());
        }
    }
}

// 리디렉션 URL (로그인 후 이동할 페이지)
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : (SITE_URL . '/admin/index.php');

// URL이 admin/admin과 같은 중복을 포함하는지 확인하고 수정
$redirect = preg_replace('|/admin/admin/|', '/admin/', $redirect);
writeLog("리디렉션 URL (GET): $redirect");
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>관리자 로그인 - <?php echo SITE_NAME; ?></title>
    
    <!-- 부트스트랩 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Noto Sans KR', sans-serif;
            height: 100vh;
            display: flex;
            align-items: center;
            background-color: #f8f9fa;
        }
        
        .login-container {
            max-width: 400px;
            width: 100%;
            padding: 20px;
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            background-color: #f60;
            color: white;
            text-align: center;
            border-top-left-radius: 10px !important;
            border-top-right-radius: 10px !important;
            padding: 20px;
        }
        
        .btn-primary {
            background-color: #f60;
            border-color: #f60;
        }
        
        .btn-primary:hover,
        .btn-primary:focus {
            background-color: #e55c00;
            border-color: #e55c00;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container login-container">
        <div class="card">
            <div class="card-header">
                <div class="logo"><?php echo SITE_NAME; ?></div>
                <h5 class="card-title mb-0">관리자 로그인</h5>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo h($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="username" class="form-label">아이디</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-person text-primary"></i>
                            </span>
                            <input type="text" class="form-control border-start-0" id="username" name="username" placeholder="아이디를 입력하세요" required autofocus>
                        </div>
                        <div class="invalid-feedback">아이디를 입력하세요.</div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">비밀번호</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-lock text-primary"></i>
                            </span>
                            <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="비밀번호를 입력하세요" required>
                        </div>
                        <div class="invalid-feedback">비밀번호를 입력하세요.</div>
                    </div>
                    
                    <input type="hidden" name="redirect" value="<?php echo h($redirect); ?>">
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">로그인</button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center py-3 bg-light">
                <a href="<?php echo SITE_URL; ?>" class="text-decoration-none">
                    <i class="bi bi-arrow-left"></i> 사이트로 돌아가기
                </a>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 폼 유효성 검사
        (function() {
            'use strict';
            
            // 폼 유효성 검사 스타일 적용
            var forms = document.querySelectorAll('.needs-validation');
            
            // 제출 시 유효성 검사 이벤트
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    
                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>
</body>
</html>