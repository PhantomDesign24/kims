<?php
/*
 * 파일명: convert_unicode.php
 * 위치: /var/www/html/travel/admin/convert_unicode.php
 * 기능: tours 테이블의 유니코드 이스케이프 시퀀스를 한글로 변환
 * 작성일: 2025-01-09
 */

// ===================================
// 초기 설정
// ===================================
require_once(__DIR__ . '/../includes/config.php');
require_once(__DIR__ . '/../includes/functions.php');

// 관리자 권한 확인
requireAdmin();

// ===================================
// 유니코드 변환 처리
// ===================================
try {
    $pdo = getDB();
    
    // 변환 대상 조회
    $stmt = $pdo->query("SELECT id, category FROM tours WHERE category LIKE '%\\\\u%'");
    $tours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $successCount = 0;
    $errorCount = 0;
    $errors = [];
    
    foreach ($tours as $tour) {
        try {
            // JSON 문자열을 PHP 배열로 변환 (유니코드 자동 디코딩)
            $decoded = json_decode($tour['category'], true);
            
            if ($decoded !== null && is_array($decoded)) {
                // 다시 JSON으로 인코딩 (유니코드 이스케이프 없이)
                $encoded = json_encode($decoded, JSON_UNESCAPED_UNICODE);
                
                // 업데이트
                $updateStmt = $pdo->prepare("UPDATE tours SET category = :category WHERE id = :id");
                $updateStmt->execute([
                    ':category' => $encoded,
                    ':id' => $tour['id']
                ]);
                
                $successCount++;
            } else {
                $errorCount++;
                $errors[] = "ID {$tour['id']}: JSON 디코딩 실패";
            }
        } catch (Exception $e) {
            $errorCount++;
            $errors[] = "ID {$tour['id']}: " . $e->getMessage();
        }
    }
    
    // 결과 출력
    echo "<h3>유니코드 변환 결과</h3>";
    echo "<p>총 " . count($tours) . "개 레코드 중:</p>";
    echo "<ul>";
    echo "<li>성공: {$successCount}개</li>";
    echo "<li>실패: {$errorCount}개</li>";
    echo "</ul>";
    
    if (!empty($errors)) {
        echo "<h4>오류 내역:</h4>";
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li>{$error}</li>";
        }
        echo "</ul>";
    }
    
    // 변환 결과 확인
    echo "<h4>변환 결과 샘플 (최대 10개):</h4>";
    $checkStmt = $pdo->query("SELECT id, category FROM tours WHERE id IN (SELECT id FROM tours ORDER BY id DESC LIMIT 10)");
    $results = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>카테고리</th></tr>";
    foreach ($results as $result) {
        echo "<tr>";
        echo "<td>{$result['id']}</td>";
        echo "<td>{$result['category']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "데이터베이스 오류: " . $e->getMessage();
}
?>