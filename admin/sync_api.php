<?php
/*
 * 파일명: sync_api.php
 * 위치: /var/www/html/travel/admin/sync_api.php
 * 기능: API 데이터 수신 및 동기화 처리
 * 작성일: 2025-05-23
 */

require_once(__DIR__ . '/../includes/config.php');
require_once(__DIR__ . '/../includes/functions.php');

// 관리자 권한 확인
requireAdmin();

// 결과 배열 초기화
$response = [
    'success' => false,
    'message' => '',
    'stats' => []
];

try {
    // POST 요청 확인
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('잘못된 요청 방식입니다. POST 요청이 필요합니다.');
    }
    
    // JSON 데이터 확인
    $jsonData = file_get_contents('php://input');
    if (empty($jsonData)) {
        throw new Exception('데이터가 수신되지 않았습니다.');
    }
    
    // JSON 유효성 검사
    $data = json_decode($jsonData, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('JSON 파싱 오류: ' . json_last_error_msg());
    }
    
    // 데이터 파일 저장
    if (!saveAPIDataToFile($jsonData)) {
        throw new Exception('데이터 파일 저장에 실패했습니다.');
    }
    
    // 동기화 처리
    $syncResult = syncAllToursFromAPI();
    
    if (!$syncResult['success']) {
        throw new Exception('동기화 처리 중 오류가 발생했습니다: ' . $syncResult['error']);
    }
    
    $response['success'] = true;
    $response['message'] = '데이터 동기화가 성공적으로 완료되었습니다.';
    $response['stats'] = [
        'processed' => $syncResult['processed'],
        'added' => $syncResult['added'],
        'updated' => $syncResult['updated'],
        'failed' => $syncResult['failed']
    ];
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
    
    // 로그에 오류 기록
    error_log("API Sync Error: " . $e->getMessage());
}

// JSON 응답 반환
header('Content-Type: application/json');
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;