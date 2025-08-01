<?php
/**
 * 파일명: tour_renderer.php
 * 위치: /var/www/html/travel/includes/tour_renderer.php
 * 기능: 투어 설명을 HTML로 렌더링하는 함수
 * 작성일: 2025-05-21
 */

/**
 * 마크다운 형식의 투어 설명을 HTML로 변환
 * 
 * @param string $description 마크다운 형식의 설명
 * @return string HTML로 변환된 설명
 */
function renderTourDescription($description) {
    // 이미지 링크를 HTML 이미지 태그로 변환
    $description = preg_replace('/!\[(.*?)\]\((.*?)\)/', '<img src="$2" alt="$1" class="img-fluid mb-3">', $description);
    
    // 헤더 처리
    $description = preg_replace('/^# (.*?)$/m', '<h2 class="mt-4 mb-3">$1</h2>', $description);
    $description = preg_replace('/^## (.*?)$/m', '<h3 class="mt-3 mb-2">$1</h3>', $description);
    
    // 리스트 항목 처리
    $description = preg_replace('/^- (.*?)$/m', '<li>$1</li>', $description);
    $description = preg_replace('/(<li>.*?<\/li>\n)+/s', '<ul class="mb-3">$0</ul>', $description);
    
    // <ul> 내부의 중복 <br> 제거 (수정된 부분)
    $pattern = '/<ul class="mb-3">(.*?)<\/ul>/s';
    preg_match_all($pattern, $description, $matches, PREG_SET_ORDER);
    
    foreach ($matches as $match) {
        $original = $match[0];
        $content = $match[1];
        $replaced = str_replace('<br />', '', $original);
        $description = str_replace($original, $replaced, $description);
    }
    
    // 줄바꿈 처리 (마지막에 수행)
    $description = $description;
    
    return $description;
}
?>