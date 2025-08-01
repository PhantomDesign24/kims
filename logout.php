<?php
/*
 * 파일명: logout.php
 * 위치: /var/www/html/travel/logout.php
 * 기능: 사용자 로그아웃 처리
 * 작성일: 2025-05-19
 */

// 세션 시작 (세션 데이터에 접근하기 위해)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/includes/functions.php');

// 자동 로그인 쿠키 삭제
if (isset($_COOKIE['remember_token'])) {
    // 쿠키에서 사용자 ID와 토큰 가져오기
    list($userId, $token) = explode(':', $_COOKIE['remember_token'], 2);
    
    try {
        $pdo = getDB();
        
        // 데이터베이스에서 토큰 삭제
        $stmt = $pdo->prepare("DELETE FROM user_tokens WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
    } catch (PDOException $e) {
        // 오류 기록
        error_log('로그아웃 중 오류: ' . $e->getMessage());
    }
    
    // 쿠키 삭제
    setcookie('remember_token', '', time() - 3600, '/');
}

// 세션 변수 제거
$_SESSION = [];

// 세션 쿠키 삭제
if (isset($_COOKIE[session_name()])) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// 세션 종료
session_destroy();

// 로그인 페이지로 리디렉션 (로그아웃 성공 메시지 포함)
redirect(SITE_URL . '/login.php?logout=success');
?>