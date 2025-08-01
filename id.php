<?php
/*
 * 파일명: download_images.php
 * 위치: /download_images.php
 * 기능: 여행 사이트 이미지를 다운로드하여 로컬 폴더에 저장
 * 작성일: 2025-05-20
 */

// ===================================
// 초기 설정
// ===================================

/* 경로 및 기본 설정 */
define('IMG_DIR', __DIR__ . '/img/'); // 루트의 img 폴더
define('HOME_DIR', IMG_DIR . 'home/'); // img/home/ 폴더

// 디버깅을 위해 모든 오류 표시
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 실행 시간 제한 늘리기 (초 단위)
set_time_limit(300);

// ===================================
// 유틸리티 함수
// ===================================

/* 폴더 생성 함수 */
function createDirectories() {
    // img 폴더가 없으면 생성
    if (!file_exists(IMG_DIR)) {
        if (mkdir(IMG_DIR, 0755)) {
            echo "img 폴더를 생성했습니다.<br>";
        } else {
            die("img 폴더 생성에 실패했습니다. 권한을 확인해주세요.<br>");
        }
    }
    
    // home 폴더가 없으면 생성
    if (!file_exists(HOME_DIR)) {
        if (mkdir(HOME_DIR, 0755)) {
            echo "home 폴더를 생성했습니다.<br>";
        } else {
            die("home 폴더 생성에 실패했습니다. 권한을 확인해주세요.<br>");
        }
    }
}

/* 이미지 다운로드 함수 */
function downloadImage($url, $destPath, $destination) {
    // 파일이 이미 존재하는지 확인
    if (file_exists($destPath)) {
        echo "파일이 이미 존재합니다: " . basename($destPath) . " (" . $destination . ")<br>";
        return false;
    }
    
    // cURL 세션 초기화
    $ch = curl_init($url);
    
    // cURL 옵션 설정
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/113.0.0.0 Safari/537.36');
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    
    // 이미지 데이터 가져오기
    $data = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    // 오류 확인
    if (curl_errno($ch)) {
        echo "cURL 오류: " . curl_error($ch) . " - " . $url . "<br>";
        curl_close($ch);
        return false;
    }
    
    // HTTP 응답 코드 확인
    if ($httpCode !== 200) {
        echo "HTTP 오류 " . $httpCode . ": " . $url . "<br>";
        curl_close($ch);
        return false;
    }
    
    // cURL 세션 종료
    curl_close($ch);
    
    // 이미지 데이터 저장
    if (file_put_contents($destPath, $data)) {
        echo "이미지를 성공적으로 저장했습니다: " . basename($destPath) . " (" . $destination . ")<br>";
        return true;
    } else {
        echo "이미지 저장에 실패했습니다: " . basename($destPath) . " (" . $destination . ")<br>";
        return false;
    }
}

// ===================================
// 메인 실행 코드
// ===================================

/* 메인 함수 */
function main() {
    // 필요한 디렉토리 생성
    createDirectories();
    
    // 다운로드할 이미지 목록
    $images = [
        [
            'url' => 'https://orangestour.com/_next/image?url=%2Fimg%2Fhome%2F1.jpg&w=640&q=75',
            'filename' => '1.jpg',
            'destination' => '대만'
        ],
        [
            'url' => 'https://orangestour.com/_next/image?url=%2Fimg%2Fhome%2F2.jpg&w=640&q=75',
            'filename' => '2.jpg',
            'destination' => '세부'
        ],
        [
            'url' => 'https://orangestour.com/_next/image?url=%2Fimg%2Fhome%2F3.jpg&w=640&q=75',
            'filename' => '3.jpg',
            'destination' => '방콕/파타야'
        ],
        [
            'url' => 'https://orangestour.com/_next/image?url=%2Fimg%2Fhome%2F4.jpg&w=640&q=75',
            'filename' => '4.jpg',
            'destination' => '코타키나발루'
        ],
        [
            'url' => 'https://orangestour.com/_next/image?url=%2Fimg%2Fhome%2F5.jpg&w=640&q=75',
            'filename' => '5.jpg',
            'destination' => '다낭'
        ],
        [
            'url' => 'https://orangestour.com/_next/image?url=%2Fimg%2Fhome%2F6.jpg&w=640&q=75',
            'filename' => '6.jpg',
            'destination' => '푸꾸옥'
        ],
        [
            'url' => 'https://orangestour.com/_next/image?url=%2Fimg%2Fhome%2F7.jpg&w=640&q=75',
            'filename' => '7.jpg',
            'destination' => '발리'
        ]
    ];
    
    // 각 이미지 다운로드
    $downloadCount = 0;
    $totalImages = count($images);
    
    foreach ($images as $image) {
        $destPath = HOME_DIR . $image['filename'];
        
        echo "<div style='margin-bottom: 10px; padding: 5px; border-bottom: 1px solid #eee;'>";
        echo "다운로드 시도 중: " . $image['filename'] . " (" . $image['destination'] . ")<br>";
        
        if (downloadImage($image['url'], $destPath, $image['destination'])) {
            $downloadCount++;
        }
        
        echo "</div>";
    }
    
    // 결과 요약
    echo "<div style='margin-top: 20px; padding: 10px; background-color: #f5f5f5; border-radius: 5px;'>";
    echo "<strong>다운로드 완료:</strong> " . $downloadCount . "/" . $totalImages . " 이미지<br>";
    echo "<strong>저장 위치:</strong> " . HOME_DIR . "<br>";
    echo "</div>";
    
    // 이미지 목록 표시
    if ($downloadCount > 0) {
        displayImageList();
    }
}

/* 다운로드된 이미지 목록 표시 */
function displayImageList() {
    $files = glob(HOME_DIR . "*.jpg");
    
    if (count($files) > 0) {
        echo "<div style='margin-top: 20px;'>";
        echo "<h3>다운로드된 이미지 목록:</h3>";
        echo "<ul style='list-style-type: none; padding: 0;'>";
        
        foreach ($files as $file) {
            $basename = basename($file);
            echo "<li style='margin-bottom: 10px;'>";
            echo "<strong>" . $basename . "</strong> - 파일 크기: " . round(filesize($file) / 1024, 2) . " KB";
            echo "</li>";
        }
        
        echo "</ul></div>";
    }
}

// HTML 헤더 출력
echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>이미지 다운로더</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
        h1 { color: #333; }
        .container { max-width: 800px; margin: 0 auto; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>여행 이미지 다운로더</h1>";

// 메인 함수 실행
main();

// HTML 푸터 출력
echo "    </div>
</body>
</html>";
?>