<?php
/*
 * 파일명: config.php
 * 위치: /var/www/html/travel/includes/config.php
 * 기능: 사이트 설정 및 상수 정의
 * 작성일: 2025-05-19
 * 수정일: 2025-05-20
 */
// ===================================
// 기본 설정
// ===================================
/* 오류 보고 설정 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

/* 기본 시간대 설정 */
date_default_timezone_set('Asia/Seoul');

/* 사이트 기본 정보 */
define('SITE_NAME', '킴스투어');
define('SITE_URL', 'https://' . $_SERVER['HTTP_HOST'] . '');
define('SITE_EMAIL', 'admin@example.com');

/* 경로 설정 */
define('ROOT_PATH', realpath(dirname(__FILE__) . '/..'));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('TEMPLATES_PATH', ROOT_PATH . '/templates');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('TOURDATA_PATH', ROOT_PATH . '/tourdata');

/* 데이터베이스 설정 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'travel_site2');
define('DB_USER', 'travel_site2'); // 실제 환경에서는 보안을 위해 변경하세요
define('DB_PASS', 'NRytTGJWDO4HXRnm'); // 실제 환경에서는 보안을 위해 변경하세요

/* 세션 설정 */
// 세션이 시작되지 않은 경우에만 세션 설정 및 시작
if (session_status() == PHP_SESSION_NONE) {
    // 세션 설정
    ini_set('session.cookie_lifetime', 86400);
    ini_set('session.gc_maxlifetime', 86400);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_cookies', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_path', '/');
    
    // HTTPS 사용 시 secure 쿠키 설정 
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    
    // 세션 시작
    session_start();
}

/* 포인트 정책 설정 */
define('POINT_REVIEW', 500); // 리뷰 작성 시 포인트
define('POINT_SIGNUP', 1000); // 회원가입 시 포인트

/* 페이지네이션 설정 */
define('ITEMS_PER_PAGE', 10); // 페이지당 항목 수

/* 파일 업로드 설정 */
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);

/* 회사 정보 설정 - 오류 해결을 위한 임시 상수 */
define('COMPANY_NAME', SITE_NAME);
define('COMPANY_BANK_NAME', '우리은행');
define('COMPANY_ACCOUNT_NUMBER', '1234-567-890123');
define('COMPANY_ACCOUNT_HOLDER', '(주)' . SITE_NAME);
define('CUSTOMER_SERVICE_PHONE', '1544-1234');



// 로그 함수
function logError($message) {
    $logFile = ROOT_PATH . '/logs/error.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message" . PHP_EOL;
    
    // 로그 디렉토리가 없으면 생성
    if (!is_dir(dirname($logFile))) {
        mkdir(dirname($logFile), 0755, true);
    }
    
    // 로그 파일에 기록
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

// 기본 함수 포함
require_once(INCLUDES_PATH . '/functions.php');

// 나중에 설정 시스템 활성화할 때 주석 해제
require_once(INCLUDES_PATH . '/setting_functions.php');
loadSettings();