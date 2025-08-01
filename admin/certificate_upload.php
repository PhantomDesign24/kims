<?php
/*
 * 파일명: certificate_upload.php
 * 위치: /var/www/html/travel/admin/certificate_upload.php
 * 기능: 인증서류 업로드 처리 (AJAX)
 * 작성일: 2025-01-27
 */

// 오류 표시 끄기 (JSON 응답 보장)
error_reporting(0);
ini_set('display_errors', 0);

// 출력 버퍼링 시작
ob_start();

try {
    session_start();
    require_once(__DIR__ . '/../includes/config.php');

    // 관리자 권한 확인
    require_once(__DIR__ . '/../includes/functions.php');
    if (!isAdmin()) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => '권한이 없습니다.']);
        exit;
    }
    
    // CSRF 토큰 검증
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'CSRF 토큰이 유효하지 않습니다.']);
        exit;
    }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['certificate_file'])) {
    $certificateType = $_POST['certificate_type'] ?? '';
    $allowedTypes = ['business', 'tourism', 'insurance'];
    
    if (!in_array($certificateType, $allowedTypes)) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => '유효하지 않은 인증서류 유형입니다.']);
        exit;
    }
    
    $uploadDir = __DIR__ . '/../assets/images/certificates/';
    
    // 디렉토리가 없으면 생성
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $file = $_FILES['certificate_file'];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => '파일 업로드 중 오류가 발생했습니다.']);
        exit;
    }
    
    if (!in_array($fileExtension, $allowedExtensions)) {
        echo json_encode(['success' => false, 'message' => '이미지 파일만 업로드 가능합니다. (JPG, PNG, GIF)']);
        exit;
    }
    
    if ($file['size'] > 5 * 1024 * 1024) { // 5MB 제한
        echo json_encode(['success' => false, 'message' => '파일 크기는 5MB를 초과할 수 없습니다.']);
        exit;
    }
    
    // 파일명 설정
    $fileNames = [
        'business' => 'business-license',
        'tourism' => 'tourism-license',
        'insurance' => 'insurance-policy'
    ];
    
    $newFileName = $fileNames[$certificateType] . '.jpg'; // 확장자 통일
    $targetPath = $uploadDir . $newFileName;
    
    // 이미지 처리 및 변환
    $imageResource = null;
    switch ($fileExtension) {
        case 'jpg':
        case 'jpeg':
            $imageResource = imagecreatefromjpeg($file['tmp_name']);
            break;
        case 'png':
            $imageResource = imagecreatefrompng($file['tmp_name']);
            break;
        case 'gif':
            $imageResource = imagecreatefromgif($file['tmp_name']);
            break;
    }
    
    if ($imageResource) {
        // 이미지 크기 조정 (최대 1200px)
        list($width, $height) = getimagesize($file['tmp_name']);
        $maxSize = 1200;
        
        if ($width > $maxSize || $height > $maxSize) {
            $ratio = min($maxSize / $width, $maxSize / $height);
            $newWidth = round($width * $ratio);
            $newHeight = round($height * $ratio);
            
            $newImage = imagecreatetruecolor($newWidth, $newHeight);
            imagecopyresampled($newImage, $imageResource, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($imageResource);
            $imageResource = $newImage;
        }
        
        // JPG로 저장 (품질 85)
        if (imagejpeg($imageResource, $targetPath, 85)) {
            imagedestroy($imageResource);
            
            // 캐시 방지를 위한 타임스탬프 추가
            $timestamp = time();
            ob_clean();
            echo json_encode([
                'success' => true, 
                'message' => '인증서류가 성공적으로 업로드되었습니다.',
                'url' => SITE_URL . '/assets/images/certificates/' . $newFileName . '?v=' . $timestamp,
                'filename' => $newFileName
            ]);
        } else {
            ob_clean();
            echo json_encode(['success' => false, 'message' => '파일 저장 중 오류가 발생했습니다.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => '이미지 처리 중 오류가 발생했습니다.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => '잘못된 요청입니다.']);
}

} catch (Exception $e) {
    // 버퍼 정리
    ob_clean();
    
    // 오류 로그
    error_log('Certificate upload error: ' . $e->getMessage());
    
    // JSON 오류 응답
    echo json_encode([
        'success' => false, 
        'message' => '서버 오류가 발생했습니다: ' . $e->getMessage()
    ]);
}

// 출력 버퍼 전송
ob_end_flush();
?>