<?php
/*
 * 파일명: reset_admin.php
 * 위치: /var/www/html/travel/admin/reset_admin.php
 * 기능: 관리자 계정 비밀번호 재설정
 * 작성일: 2025-05-19
 */

// 오류 표시 설정
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 데이터베이스 설정
define('DB_HOST', 'localhost');
define('DB_NAME', 'travel_site');
define('DB_USER', 'travel_site'); 
define('DB_PASS', 'w7zFAehw0D2wuErp');

// 비밀번호 해싱 상수
define('PASSWORD_COST', 10);

// 메시지 저장 배열
$messages = [];

// 데이터베이스 연결 함수
function getDB() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        
        // 한국 시간대로 MySQL 세션 설정
        $pdo->exec("SET time_zone = '+09:00'");
        return $pdo;
    } catch (PDOException $e) {
        die("<p style='color:red'>데이터베이스 연결 오류: " . $e->getMessage() . "</p>");
    }
}

// 관리자 계정 재설정
function resetAdminAccount($username, $password, $email, $name) {
    global $messages;
    
    try {
        $pdo = getDB();
        
        // 비밀번호 해시 생성 (명시적 cost 옵션 사용)
        $options = ['cost' => PASSWORD_COST];
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT, $options);
        
        // 해시 검증 테스트
        $verifyResult = password_verify($password, $hashedPassword);
        $messages[] = [
            'type' => 'info', 
            'text' => "새 비밀번호 해시: {$hashedPassword}"
        ];
        $messages[] = [
            'type' => 'info', 
            'text' => "해시 검증 테스트: " . ($verifyResult ? "성공" : "실패")
        ];
        
        // 사용자 존재 여부 확인
        $stmt = $pdo->prepare("SELECT id, role FROM users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        
        if ($user) {
            // 기존 사용자 업데이트
            $stmt = $pdo->prepare("
                UPDATE users SET
                    password = :password,
                    email = :email,
                    name = :name,
                    role = 'admin',
                    updated_at = NOW()
                WHERE username = :username
            ");
            
            $stmt->execute([
                'password' => $hashedPassword,
                'email' => $email,
                'name' => $name,
                'username' => $username
            ]);
            
            $messages[] = [
                'type' => 'success', 
                'text' => "기존 계정 '{$username}'의 비밀번호가 재설정되었습니다."
            ];
            
            return true;
        } else {
            // 새 사용자 추가
            $stmt = $pdo->prepare("
                INSERT INTO users (
                    username, password, email, name, role, created_at, updated_at
                ) VALUES (
                    :username, :password, :email, :name, 'admin', NOW(), NOW()
                )
            ");
            
            $stmt->execute([
                'username' => $username,
                'password' => $hashedPassword,
                'email' => $email,
                'name' => $name
            ]);
            
            $messages[] = [
                'type' => 'success', 
                'text' => "새 관리자 계정 '{$username}'이 생성되었습니다."
            ];
            
            return true;
        }
    } catch (PDOException $e) {
        $messages[] = [
            'type' => 'error', 
            'text' => "데이터베이스 오류: " . $e->getMessage()
        ];
        return false;
    }
}

// 세션을 초기화하여 기존 세션 데이터 제거
if (isset($_GET['clear_session']) && $_GET['clear_session'] == 1) {
    session_start();
    session_unset();
    session_destroy();
    $messages[] = [
        'type' => 'info', 
        'text' => "세션이 초기화되었습니다."
    ];
}

// 폼 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? 'admin';
    $password = $_POST['password'] ?? 'admin123';
    $email = $_POST['email'] ?? 'admin@example.com';
    $name = $_POST['name'] ?? '관리자';
    
    // 비밀번호 복잡도 검사
    if (strlen($password) < 8) {
        $messages[] = [
            'type' => 'error', 
            'text' => "비밀번호는 최소 8자 이상이어야 합니다."
        ];
    } else {
        // 관리자 계정 재설정
        resetAdminAccount($username, $password, $email, $name);
        
        // 관리자 계정 정보 표시
        $messages[] = [
            'type' => 'info', 
            'text' => "사용자명: {$username}"
        ];
        $messages[] = [
            'type' => 'info', 
            'text' => "비밀번호: {$password}"
        ];
        $messages[] = [
            'type' => 'info', 
            'text' => "이메일: {$email}"
        ];
    }
}

// 현재 관리자 목록 가져오기
try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT id, username, email, name, role, password FROM users WHERE role = 'admin'");
    $admins = $stmt->fetchAll();
} catch (PDOException $e) {
    $messages[] = [
        'type' => 'error', 
        'text' => "데이터베이스 오류: " . $e->getMessage()
    ];
    $admins = [];
}

// 비밀번호 해시 테스트
function testPassword($password, $hash) {
    return [
        'password' => $password,
        'hash' => $hash,
        'result' => password_verify($password, $hash)
    ];
}

$testResults = [];
if (!empty($admins)) {
    foreach ($admins as $admin) {
        // 일반적인 테스트
        $testResults[] = testPassword('admin123', $admin['password']);
        $testResults[] = testPassword('admin', $admin['password']);
        $testResults[] = testPassword('password', $admin['password']);
        
        // 새 해시 생성 및 테스트
        $newHash = password_hash('admin123', PASSWORD_DEFAULT);
        $testResults[] = [
            'password' => 'admin123',
            'hash' => $newHash,
            'result' => password_verify('admin123', $newHash),
            'new' => true
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>관리자 계정 비밀번호 재설정</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .container {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        h1, h2, h3 {
            color: #333;
        }
        
        .message {
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 4px;
        }
        
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .message.info {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        input[type="text"],
        input[type="password"],
        input[type="email"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        
        button {
            background-color: #f60;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        button:hover {
            background-color: #e55c00;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        th, td {
            padding: 8px;
            text-align: left;
            border: 1px solid #ddd;
        }
        
        th {
            background-color: #f8f9fa;
        }
        
        .actions {
            margin-top: 20px;
        }
        
        .actions a {
            display: inline-block;
            margin-right: 10px;
            color: #f60;
            text-decoration: none;
        }
        
        .actions a:hover {
            text-decoration: underline;
        }
        
        .result-true {
            color: green;
            font-weight: bold;
        }
        
        .result-false {
            color: red;
            font-weight: bold;
        }
        
        .hash-new {
            background-color: #fffde7;
        }
    </style>
</head>
<body>
    <h1>관리자 계정 비밀번호 재설정</h1>
    
    <!-- 메시지 출력 -->
    <?php if (!empty($messages)): ?>
        <div class="messages">
            <?php foreach ($messages as $message): ?>
                <div class="message <?php echo $message['type']; ?>">
                    <?php echo htmlspecialchars($message['text']); ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <!-- 관리자 계정 목록 -->
    <div class="container">
        <h2>현재 관리자 계정</h2>
        <?php if (!empty($admins)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>사용자명</th>
                        <th>이메일</th>
                        <th>이름</th>
                        <th>역할</th>
                        <th>비밀번호 해시</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $admin): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($admin['id']); ?></td>
                            <td><?php echo htmlspecialchars($admin['username']); ?></td>
                            <td><?php echo htmlspecialchars($admin['email']); ?></td>
                            <td><?php echo htmlspecialchars($admin['name']); ?></td>
                            <td><?php echo htmlspecialchars($admin['role']); ?></td>
                            <td><?php echo htmlspecialchars($admin['password']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>관리자 계정이 없습니다.</p>
        <?php endif; ?>
    </div>
    
    <!-- 비밀번호 해시 테스트 결과 -->
    <?php if (!empty($testResults)): ?>
        <div class="container">
            <h2>비밀번호 해시 테스트</h2>
            <table>
                <thead>
                    <tr>
                        <th>비밀번호</th>
                        <th>해시</th>
                        <th>검증 결과</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($testResults as $test): ?>
                        <tr<?php echo isset($test['new']) && $test['new'] ? ' class="hash-new"' : ''; ?>>
                            <td><?php echo htmlspecialchars($test['password']); ?></td>
                            <td><?php echo htmlspecialchars($test['hash']); ?></td>
                            <td class="result-<?php echo $test['result'] ? 'true' : 'false'; ?>">
                                <?php echo $test['result'] ? '✓ 일치' : '✗ 불일치'; ?>
                                <?php if (isset($test['new']) && $test['new']): ?>
                                    (새 해시)
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    
    <!-- 계정 재설정 폼 -->
    <div class="container">
        <h2>관리자 계정 재설정</h2>
        <form method="post" action="">
            <div class="form-group">
                <label for="username">사용자명:</label>
                <input type="text" id="username" name="username" value="admin" required>
            </div>
            <div class="form-group">
                <label for="password">비밀번호:</label>
                <input type="text" id="password" name="password" value="admin123" required>
                <small>* 주의: 비밀번호는 일반 텍스트로 표시됩니다. 변경 후 반드시 안전한 비밀번호로 변경하세요.</small>
            </div>
            <div class="form-group">
                <label for="email">이메일:</label>
                <input type="email" id="email" name="email" value="admin@example.com" required>
            </div>
            <div class="form-group">
                <label for="name">이름:</label>
                <input type="text" id="name" name="name" value="관리자" required>
            </div>
            <button type="submit">계정 재설정</button>
        </form>
    </div>
    
    <div class="actions">
        <a href="?clear_session=1">세션 초기화</a> |
        <a href="test_db.php">데이터베이스 테스트</a> |
        <a href="test_session.php">세션 테스트</a> |
        <a href="direct_login.php">직접 로그인</a> |
        <a href="login.php">일반 로그인</a> |
        <a href="index.php">관리자 대시보드</a>
    </div>
</body>
</html>