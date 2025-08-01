<?php
/* AJAX 처리를 위한 파일 생성 - /var/www/html/travel/admin/ajax.php */
/*
 * 파일명: ajax.php
 * 위치: /var/www/html/travel/admin/ajax.php
 * 기능: 관리자 페이지 AJAX 요청 처리
 * 작성일: 2025-05-19
 */

require_once(__DIR__ . '/../includes/config.php');
require_once(__DIR__ . '/../includes/functions.php');

// 관리자 권한 확인
requireAdmin();

// 액션 확인
$action = isset($_GET['action']) ? $_GET['action'] : '';

// 헤더 설정
header('Content-Type: application/json');

// AJAX 요청 처리
switch ($action) {
    case 'search_users':
        // 검색어 확인
        $keyword = isset($_GET['keyword']) ? $_GET['keyword'] : '';
        
        if (empty($keyword) || strlen($keyword) < 2) {
            echo json_encode(['error' => '검색어는 2글자 이상 입력해주세요.']);
            exit;
        }
        
        // 회원 검색
        $users = searchUsers($keyword, 10);
        
        // 결과 반환
        echo json_encode($users);
        break;
        
    default:
        echo json_encode(['error' => '잘못된 요청입니다.']);
        break;
}
?>