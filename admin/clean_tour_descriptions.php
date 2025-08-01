<?php
/*
 * 파일명: clean_tour_descriptions.php
 * 위치: /var/www/html/travel/admin/clean_tour_descriptions.php
 * 기능: 기존 투어 설명 데이터에서 HTML 태그 및 주석을 정리
 * 작성일: 2025-05-21
 */

// DB 연결 정보와 함수 포함
require_once '../includes/config.php';
require_once '../includes/functions.php';

// 관리자 권한 확인
requireAdmin();

// 변환 시작 메시지
echo "<h1>투어 상세 설명 정리 시작</h1>";
echo "<p>HTML 태그와 주석을 정리하고 마크다운 형식으로 변환합니다.</p>";

// 데이터베이스 연결
$pdo = getDB();

try {
    // 모든 투어 데이터 조회
    $stmt = $pdo->query("SELECT id, tour_id, description FROM tours");
    $tours = $stmt->fetchAll();
    
    $totalTours = count($tours);
    $updatedTours = 0;
    
    echo "<p>총 {$totalTours}개의 투어 데이터를 처리합니다.</p>";
    
    foreach ($tours as $tour) {
        $description = $tour['description'];
        $originalDescription = $description;
        $updated = false;
        
        // 1. <p>상세 이미지가 제공되지 않는 상품입니다.</p> 제거
        $description = str_replace("<p>상세 이미지가 제공되지 않는 상품입니다.</p>", "", $description);
        
        // 2. HTML 주석 제거 (<!-- ... --> 형식)
        $description = preg_replace('/<!--.*?-->/s', '', $description);
        
        // 3. HTML 태그를 마크다운으로 변환 (<img> -> ![])
        $description = preg_replace('/<img\s+src="([^"]+)"\s+alt="([^"]*)"\s+class="[^"]*"[^>]*>/', '![$2]($1)', $description);
        
        // 4. 빈 섹션 제거 (예: "# 포함 사항\n\n" 만 있는 경우)
        $description = preg_replace('/^# [^\n]+\n\n(?=# |$)/m', '', $description);
        
        // 5. 연속된 빈 줄 정리
        $description = preg_replace('/\n{3,}/', "\n\n", $description);
        
        // 6. 끝에 있는 빈 줄 정리
        $description = rtrim($description) . "\n";
        
        // 설명이 변경되었는지 확인
        if ($description !== $originalDescription) {
            // 업데이트 쿼리 실행
            $updateStmt = $pdo->prepare("UPDATE tours SET description = :description WHERE id = :id");
            $result = $updateStmt->execute([
                'description' => $description,
                'id' => $tour['id']
            ]);
            
            if ($result) {
                $updatedTours++;
                $updated = true;
            }
        }
        
        echo "<p>투어 ID: {$tour['id']} (Tour ID: {$tour['tour_id']}) - " . 
             ($updated ? "<span style='color:green'>정리 완료</span>" : "<span style='color:gray'>변경 없음</span>") . "</p>";
    }
    
    echo "<h2>처리 완료</h2>";
    echo "<p>총 {$totalTours}개 중 {$updatedTours}개의 투어 설명이 업데이트되었습니다.</p>";
    echo "<p><a href='index.php?tab=tours'>투어 관리로 돌아가기</a></p>";
    
} catch (Exception $e) {
    echo "<div style='color:red'><h2>오류 발생</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p></div>";
}
?>