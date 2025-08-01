<?php
/*
 * 파일명: debug.php
 * 위치: /var/www/html/travel/debug.php
 * 기능: 서버 및 데이터베이스 설정 디버깅을 위한 파일
 * 작성일: 2025-05-20
 */

// 오류 표시 설정
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>서버 디버깅 정보</h1>";

// PHP 버전 및 서버 정보 출력
echo "<h2>PHP 및 서버 정보</h2>";
echo "<p>PHP 버전: " . phpversion() . "</p>";
echo "<p>서버 소프트웨어: " . $_SERVER['SERVER_SOFTWARE'] . "</p>";
echo "<p>운영 체제: " . PHP_OS . "</p>";

// php.ini 설정 확인
echo "<h2>주요 PHP 설정</h2>";
$settings = [
    'display_errors',
    'error_reporting',
    'max_execution_time',
    'memory_limit',
    'post_max_size',
    'upload_max_filesize',
    'date.timezone'
];

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>설정</th><th>값</th></tr>";
foreach ($settings as $setting) {
    echo "<tr><td>{$setting}</td><td>" . ini_get($setting) . "</td></tr>";
}
echo "</table>";

// 설치된 모듈 확인
echo "<h2>설치된 PHP 모듈</h2>";
$modules = get_loaded_extensions();
sort($modules);
echo "<ul>";
foreach ($modules as $module) {
    echo "<li>{$module}</li>";
}
echo "</ul>";

// HTTP 헤더 시험
echo "<h2>HTTP 헤더 확인</h2>";
echo "<p>다음 주소로 접속하세요: <a href='debug_headers.php'>debug_headers.php</a></p>";

// 간단한 헤더 테스트 파일 생성
$headerTestFile = __DIR__ . '/debug_headers.php';

$headerTestContent = <<<'EOT'
<?php
// 간단한 HTTP 헤더 테스트
header('Content-Type: text/plain');
echo "HTTP 헤더 테스트 성공";
EOT;

file_put_contents($headerTestFile, $headerTestContent);

// 데이터베이스 설정 확인 시도
echo "<h2>데이터베이스 연결 테스트</h2>";

if (file_exists(__DIR__ . '/includes/config.php')) {
    echo "<p>config.php 파일이 존재합니다.</p>";
    
    try {
        // 설정 파일 포함 시도
        require_once(__DIR__ . '/includes/config.php');
        
        // 상수 확인
        $constants = [
            'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'SITE_URL', 'SITE_NAME', 'SITE_EMAIL'
        ];
        
        echo "<h3>설정 상수</h3>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>상수</th><th>정의됨</th><th>값</th></tr>";
        
        foreach ($constants as $constant) {
            echo "<tr><td>{$constant}</td>";
            if (defined($constant)) {
                echo "<td>예</td>";
                // 비밀번호는 별표로 마스킹
                if ($constant === 'DB_PASS') {
                    echo "<td>********</td>";
                } else {
                    echo "<td>" . constant($constant) . "</td>";
                }
            } else {
                echo "<td>아니오</td><td>-</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
        
        // 데이터베이스 연결 테스트
        if (defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER') && defined('DB_PASS')) {
            echo "<h3>데이터베이스 연결 테스트</h3>";
            
            try {
                $pdo = new PDO(
                    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                    DB_USER,
                    DB_PASS,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                
                echo "<p style='color:green;'>데이터베이스 연결 성공!</p>";
                
                // 테이블 목록 확인
                $stmt = $pdo->query("SHOW TABLES");
                $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                echo "<h4>데이터베이스 테이블 목록</h4>";
                if (count($tables) > 0) {
                    echo "<ul>";
                    foreach ($tables as $table) {
                        echo "<li>{$table}</li>";
                    }
                    echo "</ul>";
                    
                    // tours 테이블이 있으면 구조 확인
                    if (in_array('tours', $tables)) {
                        echo "<h4>tours 테이블 구조</h4>";
                        $stmt = $pdo->query("DESCRIBE tours");
                        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        echo "<table border='1' cellpadding='5'>";
                        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
                        foreach ($columns as $column) {
                            echo "<tr>";
                            foreach ($column as $key => $value) {
                                echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
                            }
                            echo "</tr>";
                        }
                        echo "</table>";
                        
                        // 데이터 확인
                        $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
                        $count = $stmt->fetchColumn();
                        echo "<p>tours 테이블에 {$count}개의 레코드가 있습니다.</p>";
                        
                        if ($count > 0) {
                            $stmt = $pdo->query("SELECT id, title, price FROM tours LIMIT 5");
                            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            echo "<h4>tours 테이블 샘플 데이터</h4>";
                            echo "<table border='1' cellpadding='5'>";
                            echo "<tr><th>ID</th><th>Title</th><th>Price</th></tr>";
                            foreach ($rows as $row) {
                                echo "<tr>";
                                echo "<td>" . $row['id'] . "</td>";
                                echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                                echo "<td>" . number_format($row['price']) . "원</td>";
                                echo "</tr>";
                            }
                            echo "</table>";
                        }
                    }
                } else {
                    echo "<p>데이터베이스에 테이블이 없습니다.</p>";
                }
                
            } catch (PDOException $e) {
                echo "<p style='color:red;'>데이터베이스 연결 실패: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color:red;'>데이터베이스 설정 상수가 정의되어 있지 않습니다.</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color:red;'>설정 파일 로드 오류: " . $e->getMessage() . "</p>";
    }
    
} else {
    echo "<p style='color:red;'>config.php 파일이 존재하지 않습니다.</p>";
}

// getDB 함수 존재 여부 확인
echo "<h2>getDB 함수 확인</h2>";
if (file_exists(__DIR__ . '/includes/functions.php')) {
    echo "<p>functions.php 파일이 존재합니다.</p>";
    
    try {
        require_once(__DIR__ . '/includes/functions.php');
        
        if (function_exists('getDB')) {
            echo "<p style='color:green;'>getDB 함수가 정의되어 있습니다.</p>";
            
            try {
                $pdo = getDB();
                echo "<p style='color:green;'>getDB 함수 호출 성공!</p>";
            } catch (Exception $e) {
                echo "<p style='color:red;'>getDB 함수 호출 오류: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color:red;'>getDB 함수가 정의되어 있지 않습니다.</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color:red;'>functions.php 로드 오류: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color:red;'>functions.php 파일이 존재하지 않습니다.</p>";
}

// 파일 경로 확인
echo "<h2>중요 파일 경로 확인</h2>";
$files = [
    'config.php' => __DIR__ . '/includes/config.php',
    'functions.php' => __DIR__ . '/includes/functions.php',
    'header.php' => __DIR__ . '/templates/header.php',
    'footer.php' => __DIR__ . '/templates/footer.php',
    'search.php' => __DIR__ . '/search.php',
    'index.php' => __DIR__ . '/index.php',
];

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>파일</th><th>전체 경로</th><th>존재 여부</th><th>읽기 권한</th></tr>";
foreach ($files as $name => $path) {
    echo "<tr>";
    echo "<td>{$name}</td>";
    echo "<td>{$path}</td>";
    echo "<td>" . (file_exists($path) ? "예" : "아니오") . "</td>";
    echo "<td>" . (is_readable($path) ? "예" : "아니오") . "</td>";
    echo "</tr>";
}
echo "</table>";

// 디렉토리 권한 확인
echo "<h2>디렉토리 권한 확인</h2>";
$dirs = [
    'root' => __DIR__,
    'includes' => __DIR__ . '/includes',
    'templates' => __DIR__ . '/templates',
    'assets' => __DIR__ . '/assets',
    'uploads' => __DIR__ . '/uploads',
];

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>디렉토리</th><th>전체 경로</th><th>존재 여부</th><th>읽기 권한</th><th>쓰기 권한</th></tr>";
foreach ($dirs as $name => $path) {
    echo "<tr>";
    echo "<td>{$name}</td>";
    echo "<td>{$path}</td>";
    echo "<td>" . (is_dir($path) ? "예" : "아니오") . "</td>";
    echo "<td>" . (is_readable($path) ? "예" : "아니오") . "</td>";
    echo "<td>" . (is_writable($path) ? "예" : "아니오") . "</td>";
    echo "</tr>";
}
echo "</table>";

// 메모리 사용량
echo "<h2>PHP 메모리 사용량</h2>";
echo "<p>현재 메모리 사용량: " . number_format(memory_get_usage() / 1024 / 1024, 2) . " MB</p>";
echo "<p>최대 메모리 사용량: " . number_format(memory_get_peak_usage() / 1024 / 1024, 2) . " MB</p>";