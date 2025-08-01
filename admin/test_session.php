<?php
/*
 * 파일명: session_fix.php
 * 위치: /var/www/html/travel/admin/session_fix.php
 * 기능: 세션 관련 문제 해결
 * 작성일: 2025-05-19
 */

// 오류 표시 설정
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 세션 시작 전 세션 설정 확인
$sessionPath = session_save_path();
$isWritable = is_writable($sessionPath);

// 현재 세션 설정
$sessionSettings = [
    'session.save_path' => ini_get('session.save_path'),
    'session.name' => ini_get('session.name'),
    'session.cookie_lifetime' => ini_get('session.cookie_lifetime'),
    'session.cookie_path' => ini_get('session.cookie_path'),
    'session.cookie_domain' => ini_get('session.cookie_domain'),
    'session.cookie_secure' => ini_get('session.cookie_secure'),
    'session.cookie_httponly' => ini_get('session.cookie_httponly'),
    'session.cookie_samesite' => ini_get('session.cookie_samesite'),
    'session.use_cookies' => ini_get('session.use_cookies'),
    'session.use_only_cookies' => ini_get('session.use_only_cookies'),
    'session.use_strict_mode' => ini_get('session.use_strict_mode'),
    'session.use_trans_sid' => ini_get('session.use_trans_sid'),
    'session.gc_maxlifetime' => ini_get('session.gc_maxlifetime'),
    'session.gc_probability' => ini_get('session.gc_probability'),
    'session.gc_divisor' => ini_get('session.gc_divisor'),
    'session.sid_length' => ini_get('session.sid_length'),
    'session.sid_bits_per_character' => ini_get('session.sid_bits_per_character')
];

// 서버 정보
$serverInfo = [
    'SERVER_NAME' => $_SERVER['SERVER_NAME'] ?? 'unknown',
    'SERVER_ADDR' => $_SERVER['SERVER_ADDR'] ?? 'unknown',
    'SERVER_PORT' => $_SERVER['SERVER_PORT'] ?? 'unknown',
    'DOCUMENT_ROOT' => $_SERVER['DOCUMENT_ROOT'] ?? 'unknown',
    'SCRIPT_FILENAME' => $_SERVER['SCRIPT_FILENAME'] ?? 'unknown',
    'PHP_SELF' => $_SERVER['PHP_SELF'] ?? 'unknown',
    'REQUEST_URI' => $_SERVER['REQUEST_URI'] ?? 'unknown',
    'QUERY_STRING' => $_SERVER['QUERY_STRING'] ?? 'unknown',
    'HTTP_HOST' => $_SERVER['HTTP_HOST'] ?? 'unknown',
    'HTTP_USER_AGENT' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
    'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
    'HTTPS' => isset($_SERVER['HTTPS']) ? 'on' : 'off'
];

// 쿠키 도메인 설정
function setCookieDomain() {
    $domain = $_SERVER['HTTP_HOST'];
    
    // IP 주소인 경우 도메인 설정 제외
    if (filter_var($domain, FILTER_VALIDATE_IP)) {
        return '';
    }
    
    // "localhost"인 경우 도메인 설정 제외
    if ($domain === 'localhost') {
        return '';
    }
    
    // 서브도메인 제거 (www 등)
    $domainParts = explode('.', $domain);
    if (count($domainParts) > 2) {
        // 마지막 두 부분만 유지 (예: phantomdesign.kr)
        $domain = implode('.', array_slice($domainParts, -2));
    }
    
    // 도메인 앞에 점 추가하여 모든 서브도메인 포함 (예: .phantomdesign.kr)
    return '.' . $domain;
}

// 세션 문제 수정 시도
$fixResult = [];

// "세션 고치기" 버튼 클릭 시
if (isset($_POST['fix_session'])) {
    // 세션 설정 조정
    $cookieDomain = setCookieDomain();
    $cookiePath = '/';
    
    // 세션 설정 업데이트
    ini_set('session.cookie_lifetime', 0); // 브라우저 닫을 때까지 유지
    ini_set('session.gc_maxlifetime', 86400); // 24시간
    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_cookies', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_httponly', 1);
    
    // 사이트가 HTTPS를 사용하는지 확인
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    
    // 도메인 및 경로 설정
    if (!empty($cookieDomain)) {
        ini_set('session.cookie_domain', $cookieDomain);
    }
    ini_set('session.cookie_path', $cookiePath);
    
    // PHP 7.3 이상에서 SameSite 설정
    if (version_compare(PHP_VERSION, '7.3.0', '>=')) {
        ini_set('session.cookie_samesite', 'Lax');
    }
    
    $fixResult[] = "세션 설정이 업데이트되었습니다.";
    
    // 기존 세션 쿠키 제거 및 재시작
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, $cookiePath);
    }
    
    $fixResult[] = "기존 세션 쿠키가 제거되었습니다.";
}

// 설정 후 세션 시작
session_start();

// 데이터베이스 설정
define('DB_HOST', 'localhost');
define('DB_NAME', 'travel_site');
define('DB_USER', 'root'); 
define('DB_PASS', 'root');
define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '');

// 데이터베이스 연결 함수
function getDB() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        
        return $pdo;
    } catch (PDOException $e) {
        die("<p style='color:red'>데이터베이스 연결 오류: " . $e->getMessage() . "</p>");
    }
}

// 테스트 세션 데이터 설정
if (isset($_POST['set_test_data'])) {
    $_SESSION['test_data'] = $_POST['test_value'];
    $fixResult[] = "세션에 테스트 데이터가 설정되었습니다: " . $_POST['test_value'];
}

// 세션 데이터 가져오기
if (isset($_POST['get_test_data'])) {
    if (isset($_SESSION['test_data'])) {
        $fixResult[] = "세션 데이터 검색 성공: " . $_SESSION['test_data'];
    } else {
        $fixResult[] = "세션에 테스트 데이터가 없습니다.";
    }
}

// 테스트 사용자 로그인
if (isset($_POST['test_login'])) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username AND role = 'admin'");
        $stmt->execute(['username' => 'admin']);
        $user = $stmt->fetch();
        
        if ($user) {
            // 세션에 사용자 ID 저장
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['test_admin_login'] = true;
            
            $fixResult[] = "테스트 사용자 로그인 성공. 세션 ID: " . session_id();
            $fixResult[] = "사용자 ID {$user['id']}를 세션에 저장했습니다.";
        } else {
            $fixResult[] = "관리자 사용자가 없습니다.";
        }
    } catch (PDOException $e) {
        $fixResult[] = "데이터베이스 오류: " . $e->getMessage();
    }
}

// 세션 삭제
if (isset($_GET['clear'])) {
    session_unset();
    session_destroy();
    
    // 쿠키 삭제
    if (isset($_COOKIE[session_name()])) {
        $cookiePath = '/';
        setcookie(session_name(), '', time() - 3600, $cookiePath);
    }
    
    $fixResult[] = "세션이 초기화되었습니다.";
    
    // 새로고침
    header("Location: session_fix.php");
    exit;
}

// htaccess 파일 생성
if (isset($_POST['create_htaccess'])) {
    $htaccessContent = <<<EOT
# PHP 세션 설정
php_value session.cookie_lifetime 0
php_value session.gc_maxlifetime 86400
php_value session.use_strict_mode 1
php_value session.use_cookies 1
php_value session.use_only_cookies 1
php_value session.cookie_httponly 1
php_value session.cookie_path "/"

EOT;

    // HTTPS 사용 시 secure 쿠키 설정
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        $htaccessContent .= "php_value session.cookie_secure 1\n";
    }
    
    // 쿠키 도메인 설정
    $cookieDomain = setCookieDomain();
    if (!empty($cookieDomain)) {
        $htaccessContent .= "php_value session.cookie_domain \"{$cookieDomain}\"\n";
    }
    
    // PHP 7.3 이상에서 SameSite 설정
    if (version_compare(PHP_VERSION, '7.3.0', '>=')) {
        $htaccessContent .= "php_value session.cookie_samesite \"Lax\"\n";
    }
    
    $htaccessPath = __DIR__ . '/.htaccess';
    
    if (file_put_contents($htaccessPath, $htaccessContent, FILE_APPEND) !== false) {
        $fixResult[] = ".htaccess 파일에 세션 설정이 추가되었습니다.";
    } else {
        $fixResult[] = ".htaccess 파일 작성 실패. 권한을 확인하세요.";
    }
}

// config.php에 세션 설정 추가
if (isset($_POST['update_config'])) {
    $configPath = __DIR__ . '/../includes/config.php';
    
    if (file_exists($configPath)) {
        $configContent = file_get_contents($configPath);
        
        // 세션 설정이 이미 있는지 확인
        if (strpos($configContent, '/* 세션 설정 */') === false) {
            // 세션 설정 추가
            $sessionConfig = <<<EOT

/* 세션 설정 */
// 세션 수명 설정
ini_set('session.cookie_lifetime', 0); // 브라우저 닫을 때까지 유지
ini_set('session.gc_maxlifetime', 86400); // 24시간
ini_set('session.use_strict_mode', 1);
ini_set('session.use_cookies', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);

// 쿠키 경로 설정
ini_set('session.cookie_path', '/');

EOT;

            // HTTPS 사용 시 secure 쿠키 설정
            if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
                $sessionConfig .= "ini_set('session.cookie_secure', 1);\n";
            }
            
            // 쿠키 도메인 설정
            $cookieDomain = setCookieDomain();
            if (!empty($cookieDomain)) {
                $sessionConfig .= "ini_set('session.cookie_domain', '{$cookieDomain}');\n";
            }
            
            // PHP 7.3 이상에서 SameSite 설정
            if (version_compare(PHP_VERSION, '7.3.0', '>=')) {
                $sessionConfig .= "ini_set('session.cookie_samesite', 'Lax');\n";
            }
            
            $sessionConfig .= "\nsession_start();\n";
            
            // 세션 설정 추가
            $pos = strpos($configContent, '/* 세션 설정 */');
            if ($pos !== false) {
                // 기존 세션 설정 부분을 대체
                $startPos = $pos;
                $endPos = strpos($configContent, 'session_start();', $pos);
                if ($endPos !== false) {
                    $endPos = strpos($configContent, "\n", $endPos) + 1;
                    $configContent = substr_replace($configContent, $sessionConfig, $startPos, $endPos - $startPos);
                } else {
                    // session_start()를 찾을 수 없으면, 세션 설정 부분만 대체
                    $endPos = strpos($configContent, "\n\n", $pos);
                    if ($endPos !== false) {
                        $configContent = substr_replace($configContent, $sessionConfig, $startPos, $endPos - $startPos);
                    } else {
                        // 대체할 부분을 찾을 수 없으면 그냥 추가
                        $configContent .= $sessionConfig;
                    }
                }
            } else {
                // 기존 session_start() 찾기
                $pos = strpos($configContent, 'session_start();');
                if ($pos !== false) {
                    // session_start() 앞에 세션 설정 추가
                    $configContent = substr_replace($configContent, $sessionConfig, $pos, strlen('session_start();') + 1);
                } else {
                    // session_start()가 없으면 파일 끝에 추가
                    $configContent .= $sessionConfig;
                }
            }
            
            if (file_put_contents($configPath, $configContent) !== false) {
                $fixResult[] = "config.php 파일에 세션 설정이 추가되었습니다.";
            } else {
                $fixResult[] = "config.php 파일 업데이트 실패. 권한을 확인하세요.";
            }
        } else {
            $fixResult[] = "config.php 파일에 이미 세션 설정이 있습니다.";
        }
    } else {
        $fixResult[] = "config.php 파일을 찾을 수 없습니다.";
    }
}

// PHP 정보
$phpInfo = [
    'PHP Version' => phpversion(),
    'Operating System' => php_uname(),
    'Server API' => php_sapi_name(),
    'PHP Loaded Extensions' => implode(', ', get_loaded_extensions())
];
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>세션 문제 해결</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        h1, h2, h3 {
            color: #333;
        }
        
        .container {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .button {
            display: inline-block;
            padding: 8px 15px;
            background-color: #f60;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            margin-right: 10px;
            margin-bottom: 10px;
        }
        
        .button:hover {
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
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
        }
        
        input[type="text"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        
        .status-ok {
            color: green;
            font-weight: bold;
        }
        
        .status-error {
            color: red;
            font-weight: bold;
        }
        
        .code {
            font-family: monospace;
            background-color: #f8f9fa;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            overflow-x: auto;
        }
        
        .tabs {
            overflow: hidden;
            border: 1px solid #ccc;
            background-color: #f1f1f1;
            margin-bottom: 20px;
        }
        
        .tabs button {
            background-color: inherit;
            float: left;
            border: none;
            outline: none;
            cursor: pointer;
            padding: 14px 16px;
            transition: 0.3s;
        }
        
        .tabs button:hover {
            background-color: #ddd;
        }
        
        .tabs button.active {
            background-color: #f60;
            color: white;
        }
        
        .tab-content {
            display: none;
            padding: 20px;
            border: 1px solid #ccc;
            border-top: none;
        }
    </style>
</head>
<body>
    <h1>세션 문제 해결</h1>
    
    <?php if (!empty($fixResult)): ?>
        <div class="alert alert-success">
            <h3>실행 결과:</h3>
            <ul>
                <?php foreach ($fixResult as $result): ?>
                    <li><?php echo htmlspecialchars($result); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <div class="tabs">
        <button class="tab-button active" onclick="openTab(event, 'status')">상태 확인</button>
        <button class="tab-button" onclick="openTab(event, 'fix')">세션 수정</button>
        <button class="tab-button" onclick="openTab(event, 'test')">세션 테스트</button>
        <button class="tab-button" onclick="openTab(event, 'login')">로그인 테스트</button>
        <button class="tab-button" onclick="openTab(event, 'files')">파일 수정</button>
    </div>
    
    <div id="status" class="tab-content" style="display: block;">
        <h2>시스템 상태</h2>
        
        <div class="container">
            <h3>세션 저장 경로</h3>
            <p>
                경로: <code><?php echo htmlspecialchars($sessionPath); ?></code><br>
                쓰기 가능: <span class="<?php echo $isWritable ? 'status-ok' : 'status-error'; ?>">
                    <?php echo $isWritable ? '✓ 가능' : '✗ 불가능'; ?>
                </span>
            </p>
            
            <?php if (!$isWritable): ?>
                <div class="alert alert-danger">
                    <p>세션 저장 경로에 쓰기 권한이 없습니다. 이 문제를 해결하려면:</p>
                    <ol>
                        <li>서버 관리자에게 문의하세요.</li>
                        <li>또는 임시 세션 저장 경로를 지정하세요.</li>
                    </ol>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="container">
            <h3>현재 세션 상태</h3>
            <p>
                세션 ID: <code><?php echo session_id(); ?></code><br>
                세션 이름: <code><?php echo session_name(); ?></code><br>
                세션 상태: <?php echo session_status() === PHP_SESSION_ACTIVE ? '활성' : '비활성'; ?>
            </p>
            
            <h4>세션 데이터</h4>
            <?php if (!empty($_SESSION)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>키</th>
                            <th>값</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($_SESSION as $key => $value): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($key); ?></td>
                                <td>
                                    <?php
                                    if (is_array($value)) {
                                        echo '<pre>' . htmlspecialchars(print_r($value, true)) . '</pre>';
                                    } else {
                                        echo htmlspecialchars($value);
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>세션 데이터가 없습니다.</p>
            <?php endif; ?>
            
            <h4>현재 쿠키</h4>
            <?php if (!empty($_COOKIE)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>이름</th>
                            <th>값</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($_COOKIE as $name => $value): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($name); ?></td>
                                <td><?php echo htmlspecialchars($value); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>쿠키가 없습니다.</p>
            <?php endif; ?>
        </div>
        
        <div class="container">
            <h3>세션 설정</h3>
            <table>
                <thead>
                    <tr>
                        <th>설정</th>
                        <th>값</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessionSettings as $setting => $value): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($setting); ?></td>
                            <td><?php echo htmlspecialchars($value); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="container">
            <h3>서버 정보</h3>
            <table>
                <thead>
                    <tr>
                        <th>설정</th>
                        <th>값</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($serverInfo as $key => $value): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($key); ?></td>
                            <td><?php echo htmlspecialchars($value); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="container">
            <h3>PHP 정보</h3>
            <table>
                <thead>
                    <tr>
                        <th>설정</th>
                        <th>값</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($phpInfo as $key => $value): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($key); ?></td>
                            <td><?php echo htmlspecialchars($value); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div id="fix" class="tab-content">
        <h2>세션 수정</h2>
        
        <div class="container">
            <h3>세션 설정 고치기</h3>
            <p>이 작업은 세션 설정을 수정하여 세션 문제를 해결합니다.</p>
            
            <form method="post" action="">
                <input type="hidden" name="fix_session" value="1">
                <button type="submit" class="button">세션 고치기</button>
            </form>
            
            <div class="alert alert-warning">
                <p>참고: 이 작업은 현재 PHP 스크립트에서만 세션 설정을 변경합니다. 모든 스크립트에 적용하려면 아래의 "파일 수정" 탭에서 설정 파일을 업데이트하세요.</p>
            </div>
        </div>
        
        <div class="container">
            <h3>쿠키 도메인 테스트</h3>
            <?php
            $domain = $_SERVER['HTTP_HOST'];
            $cookieDomain = setCookieDomain();
            ?>
            <p>
                현재 호스트: <code><?php echo htmlspecialchars($domain); ?></code><br>
                쿠키 도메인: <code><?php echo htmlspecialchars($cookieDomain); ?></code>
            </p>
            
            <div class="alert alert-info">
                <p>
                    쿠키 도메인은 도메인 전체(예: .phantomdesign.kr)에 적용됩니다.<br>
                    www.example.com, example.com 등 모든 서브도메인에서 세션이 공유됩니다.
                </p>
            </div>
        </div>
        
        <div class="container">
            <h3>세션 초기화</h3>
            <p>현재 세션을 완전히 삭제하고 새로 시작합니다.</p>
            
            <a href="?clear=1" class="button">세션 초기화</a>
        </div>
    </div>
    
    <div id="test" class="tab-content">
        <h2>세션 테스트</h2>
        
        <div class="container">
            <h3>세션 데이터 설정</h3>
            <p>테스트 데이터를 세션에 저장합니다.</p>
            
            <form method="post" action="">
                <div class="form-group">
                    <label for="test_value">테스트 값:</label>
                    <input type="text" id="test_value" name="test_value" value="세션 테스트 데이터" required>
                </div>
                <input type="hidden" name="set_test_data" value="1">
                <button type="submit" class="button">데이터 저장</button>
            </form>
        </div>
        
        <div class="container">
            <h3>세션 데이터 검색</h3>
            <p>세션에서 테스트 데이터를 가져옵니다.</p>
            
            <form method="post" action="">
                <input type="hidden" name="get_test_data" value="1">
                <button type="submit" class="button">데이터 가져오기</button>
            </form>
        </div>
    </div>
    
    <div id="login" class="tab-content">
        <h2>로그인 테스트</h2>
        
        <div class="container">
            <h3>테스트 로그인</h3>
            <p>관리자 사용자로 로그인하여 세션에 user_id를 저장합니다.</p>
            
            <form method="post" action="">
                <input type="hidden" name="test_login" value="1">
                <button type="submit" class="button">테스트 로그인</button>
            </form>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="alert alert-success">
                    <p>현재 사용자 ID: <?php echo $_SESSION['user_id']; ?></p>
                    <p>로그인 상태: 로그인됨</p>
                </div>
                
                <p>이제 다음 링크를 사용하여 관리자 페이지에 접속해 보세요:</p>
                <a href="index.php" class="button">관리자 대시보드</a>
            <?php else: ?>
                <div class="alert alert-warning">
                    <p>로그인 상태: 로그인되지 않음</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div id="files" class="tab-content">
        <h2>파일 수정</h2>
        
        <div class="container">
            <h3>.htaccess 파일</h3>
            <p>세션 설정을 .htaccess 파일에 추가합니다.</p>
            
            <div class="code">
<pre><?php
$htaccessContent = <<<EOT
# PHP 세션 설정
php_value session.cookie_lifetime 0
php_value session.gc_maxlifetime 86400
php_value session.use_strict_mode 1
php_value session.use_cookies 1
php_value session.use_only_cookies 1
php_value session.cookie_httponly 1
php_value session.cookie_path "/"

EOT;

// HTTPS 사용 시 secure 쿠키 설정
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    $htaccessContent .= "php_value session.cookie_secure 1\n";
}

// 쿠키 도메인 설정
$cookieDomain = setCookieDomain();
if (!empty($cookieDomain)) {
    $htaccessContent .= "php_value session.cookie_domain \"{$cookieDomain}\"\n";
}

// PHP 7.3 이상에서 SameSite 설정
if (version_compare(PHP_VERSION, '7.3.0', '>=')) {
    $htaccessContent .= "php_value session.cookie_samesite \"Lax\"\n";
}

echo htmlspecialchars($htaccessContent);
?></pre>
            </div>
            
            <form method="post" action="">
                <input type="hidden" name="create_htaccess" value="1">
                <button type="submit" class="button">htaccess 생성/업데이트</button>
            </form>
        </div>
        
        <div class="container">
            <h3>config.php 파일</h3>
            <p>세션 설정을 config.php 파일에 추가합니다.</p>
            
            <form method="post" action="">
                <input type="hidden" name="update_config" value="1">
                <button type="submit" class="button">config.php 업데이트</button>
            </form>
        </div>
    </div>
    
    <div style="margin-top: 20px; border-top: 1px solid #ddd; padding-top: 20px;">
        <a href="login.php" class="button">로그인 페이지</a>
        <a href="index.php" class="button">관리자 대시보드</a>
        <a href="direct_login.php" class="button">직접 로그인</a>
        <a href="test_db.php" class="button">DB 테스트</a>
    </div>
    
    <script>
        function openTab(evt, tabName) {
            var i, tabContent, tabButtons;
            
            // 모든 탭 내용 숨기기
            tabContent = document.getElementsByClassName("tab-content");
            for (i = 0; i < tabContent.length; i++) {
                tabContent[i].style.display = "none";
            }
            
            // 모든 탭 버튼에서 active 클래스 제거
            tabButtons = document.getElementsByClassName("tab-button");
            for (i = 0; i < tabButtons.length; i++) {
                tabButtons[i].className = tabButtons[i].className.replace(" active", "");
            }
            
            // 선택한 탭 표시하고 버튼에 active 클래스 추가
            document.getElementById(tabName).style.display = "block";
            evt.currentTarget.className += " active";
        }
    </script>
</body>
</html>