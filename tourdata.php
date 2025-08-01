<?php
/*
 * 파일명: index.php
 * 위치: /var/www/html/travel/index.php
 * 기능: Messe Tour API 데이터 파싱 및 리뷰 수집 - 새로운 데이터만 가져오기
 * 작성일: 2025-05-22
 * 수정일: 2025-05-22 (리뷰 기능 추가)
 */

// ===================================
// 초기 설정
// ===================================

/* 오류 보고 및 시간대 설정 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Seoul');

/* 실행 시간 제한 늘리기 (0은 무제한) */
ini_set('max_execution_time', 0);
ini_set('memory_limit', '512M');

/* 설정 */
$tempDir = sys_get_temp_dir() . '/messetour'; // 임시 디렉토리 사용
$mainDataDir = '/var/www/html/travel/tourdata'; // 메인 데이터 디렉토리
$logFile = $tempDir . '/updater_log.txt'; // 로그 파일
$debugMode = true; // 디버그 모드
$apiUrl = 'https://messe-tour.com/api/tour'; // 새로운 API URL
$reviewApiUrl = 'https://messe-tour.com/api/tour'; // 리뷰 API URL

// ===================================
// 초기 실행 코드
// ===================================

// 디렉토리 생성
if (!file_exists($tempDir)) {
    @mkdir($tempDir, 0777, true);
}

if (!file_exists($mainDataDir)) {
    @mkdir($mainDataDir, 0777, true);
}

// 로그 초기화
@file_put_contents($logFile, "=== 업데이트 시작: " . date('Y-m-d H:i:s') . " ===\n", FILE_APPEND);

// 명령줄 또는 웹 인터페이스 모드 감지
$isCli = php_sapi_name() === 'cli';

if (!$isCli) {
    // 웹 요청 처리
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    
    if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // 업데이트 요청 처리
        $startPage = isset($_POST['startPage']) ? (int)$_POST['startPage'] : 1;
        $limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 50;
        $maxPages = isset($_POST['maxPages']) ? (int)$_POST['maxPages'] : 1;
        $includeReviews = isset($_POST['includeReviews']) ? (bool)$_POST['includeReviews'] : false;
        
        outputHeader();
        
        // 시간 제한 설정
        ini_set('max_execution_time', 600); // 10분
        
        $result = runIncrementalUpdate($startPage, $limit, $maxPages, $includeReviews);
        
        outputResult($result);
        outputLogContent();
        outputForm();
        outputFooter();
        exit;
    } elseif ($action === 'view') {
        // 데이터 보기
        outputHeader('Messe Tour 데이터 보기');
        outputDataStats();
        echo "<p><a href='?' class='btn'>돌아가기</a></p>";
        outputFooter();
        exit;
    } else {
        // 기본 인터페이스 표시
        outputHeader();
        outputForm();
        outputLogContent();
        outputFooter();
        exit;
    }
} else {
    // 명령줄 모드
    $startPage = isset($argv[1]) ? (int)$argv[1] : 1;
    $limit = isset($argv[2]) ? (int)$argv[2] : 50;
    $maxPages = isset($argv[3]) ? (int)$argv[3] : 0;
    $includeReviews = isset($argv[4]) ? (bool)$argv[4] : true;
    
    runIncrementalUpdate($startPage, $limit, $maxPages, $includeReviews);
}

// ===================================
// 핵심 업데이트 함수
// ===================================

/**
 * 증분 업데이트 실행 - 새 데이터와 리뷰 가져와서 기존 데이터와 병합
 */
function runIncrementalUpdate($startPage = 1, $limit = 50, $maxPages = 0, $includeReviews = false) {
    global $tempDir, $mainDataDir;
    
    logMessage("증분 업데이트 시작 (페이지: {$startPage}, 한도: {$limit}, 리뷰 포함: " . ($includeReviews ? 'Yes' : 'No') . ")", 'INFO');
    
    $result = [
        'success' => false,
        'newItems' => 0,
        'updatedItems' => 0,
        'totalProcessed' => 0,
        'totalPages' => 0,
        'processedPages' => 0,
        'reviewsCollected' => 0,
        'message' => ''
    ];
    
    // 기존 투어 ID 목록 가져오기
    $existingIds = getExistingTourIds();
    $newTours = [];
    
    try {
        // 첫 페이지로 전체 항목 수 확인
        $firstPage = fetchTourData(1, 1);
        
        if ($firstPage === false || !isset($firstPage['total'])) {
            throw new Exception("전체 항목 수를 확인할 수 없습니다.");
        }
        
        $totalItems = $firstPage['total'];
        $totalPages = ceil($totalItems / $limit);
        $result['totalPages'] = $totalPages;
        
        logMessage("전체 상품 수: {$totalItems} (총 {$totalPages} 페이지)", 'INFO');
        
        // 최대 페이지 수 제한
        if ($maxPages > 0) {
            $processPages = $maxPages;
            logMessage("최대 {$maxPages}페이지만 처리합니다.", 'INFO');
        } else {
            $processPages = $totalPages;
        }
        
        // 페이지별로 데이터 가져오기
        for ($page = $startPage; $page <= min($startPage + $processPages - 1, $totalPages); $page++) {
            logMessage("페이지 {$page}/{$totalPages} 처리 중...", 'INFO');
            
            $data = fetchTourData($page, $limit);
            
            if ($data === false || !isset($data['tourData']) || !is_array($data['tourData'])) {
                logMessage("페이지 {$page} 데이터 가져오기 실패, 계속 진행합니다.", 'ERROR');
                continue;
            }
            
            // 새로운 투어 추가 및 리뷰 수집
            $pageItems = $data['tourData'];
            foreach ($pageItems as $tour) {
                if (isset($tour['_id'])) {
                    if (!isset($existingIds[$tour['_id']])) {
                        // 리뷰 수집 (옵션)
                        if ($includeReviews) {
                            $reviews = fetchTourReviews($tour['_id']);
                            if ($reviews !== false && !empty($reviews)) {
                                $tour['reviews'] = $reviews;
                                $result['reviewsCollected'] += count($reviews);
                                logMessage("투어 {$tour['title']} - " . count($reviews) . "개 리뷰 수집", 'INFO');
                            }
                        }
                        
                        // 새 데이터 저장
                        $newTours[] = $tour;
                        logMessage("새 투어 발견: " . $tour['title'], 'INFO');
                    }
                }
            }
            
            $result['totalProcessed'] += count($pageItems);
            $result['processedPages']++;
            
            // 진행 상황 저장
            saveState([
                'lastPage' => $page,
                'totalPages' => $totalPages,
                'processedItems' => $result['totalProcessed'],
                'timestamp' => time()
            ]);
            
            // 과도한 요청 방지를 위한 지연
            usleep(500000); // 0.5초 지연
        }
        
        logMessage("총 {$result['totalProcessed']}개 상품 데이터 처리 완료, " . count($newTours) . "개 새 항목 발견", 'INFO');
        
        // 새 데이터 저장
        foreach ($newTours as $tour) {
            $tourId = $tour['_id'];
            $filename = "tour_{$tourId}.json";
            $filePath = $mainDataDir . '/' . $filename;
            
            $jsonData = json_encode($tour, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            if (@file_put_contents($filePath, $jsonData) !== false) {
                $result['newItems']++;
            }
        }
        
        logMessage("데이터 저장 완료: {$result['newItems']}개 새 항목 저장됨", 'INFO');
        
        // 전체 데이터 파일 업데이트 (선택적)
        if ($result['newItems'] > 0) {
            updateFullDataFile();
        }
        
        $result['success'] = true;
        $result['message'] = "증분 업데이트 완료 (리뷰 " . $result['reviewsCollected'] . "개 수집)";
        
    } catch (Exception $e) {
        $result['success'] = false;
        $result['message'] = $e->getMessage();
        logMessage("오류: " . $e->getMessage(), 'ERROR');
    }
    
    return $result;
}

// ===================================
// API 요청 함수
// ===================================

/**
 * API에 요청하여 여행 데이터를 가져오는 함수
 */
function fetchTourData($page = 1, $limit = 10) {
    global $apiUrl;
    
    // API URL 생성
    $url = $apiUrl . '?page=' . $page . '&limit=' . $limit;
    
    logMessage("API 요청: {$url}", 'INFO');
    
    // cURL 초기화
    $ch = curl_init();
    
    // cURL 옵션 설정
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    
    // 요청 실행 및 결과 저장
    $response = curl_exec($ch);
    
    // 오류 확인
    if (curl_errno($ch)) {
        logMessage('API 요청 오류: ' . curl_error($ch), 'ERROR');
        curl_close($ch);
        return false;
    }
    
    // HTTP 상태 코드 확인
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($httpCode >= 400) {
        logMessage("HTTP 오류: {$httpCode}", 'ERROR');
        curl_close($ch);
        return false;
    }
    
    // cURL 세션 종료
    curl_close($ch);
    
    // JSON 응답 파싱
    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        logMessage('JSON 파싱 오류: ' . json_last_error_msg(), 'ERROR');
        return false;
    }
    
    if (isset($data['tourData']) && is_array($data['tourData'])) {
        return $data;
    } else {
        logMessage("API 응답에 상품 데이터가 없습니다.", 'ERROR');
        return false;
    }
}

/**
 * 특정 투어의 리뷰 데이터를 가져오는 함수
 */
function fetchTourReviews($tourId) {
    global $reviewApiUrl;
    
    // 리뷰 API URL 생성
    $url = $reviewApiUrl . '/' . $tourId . '/reviews';
    
    logMessage("리뷰 API 요청: {$url}", 'INFO');
    
    // cURL 초기화
    $ch = curl_init();
    
    // cURL 옵션 설정
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    // 요청 실행 및 결과 저장
    $response = curl_exec($ch);
    
    // 오류 확인
    if (curl_errno($ch)) {
        logMessage('리뷰 API 요청 오류: ' . curl_error($ch), 'ERROR');
        curl_close($ch);
        return false;
    }
    
    // HTTP 상태 코드 확인
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($httpCode >= 400) {
        logMessage("리뷰 HTTP 오류: {$httpCode}", 'ERROR');
        curl_close($ch);
        return false;
    }
    
    // cURL 세션 종료
    curl_close($ch);
    
    // JSON 응답 파싱
    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        logMessage('리뷰 JSON 파싱 오류: ' . json_last_error_msg(), 'ERROR');
        return false;
    }
    
    // 리뷰 데이터 반환
    if (isset($data['reviews']) && is_array($data['reviews'])) {
        return $data['reviews'];
    }
    
    return [];
}

// ===================================
// 유틸리티 함수
// ===================================

/**
 * 로그 메시지를 파일에 기록하는 함수
 */
function logMessage($message, $level = 'INFO') {
    global $logFile, $debugMode;
    
    $dateTime = date('Y-m-d H:i:s');
    $logEntry = "[{$dateTime}] [{$level}] {$message}" . PHP_EOL;
    
    // 로그 파일에 기록 시도
    @file_put_contents($logFile, $logEntry, FILE_APPEND);
    
    // 디버그 모드일 경우 화면에 출력
    if ($debugMode) {
        if (php_sapi_name() !== 'cli') {
            echo "<div class='log-entry'>{$logEntry}</div>\n";
        } else {
            echo $logEntry;
        }
    }
}

/**
 * 기존 데이터 목록 가져오기
 */
function getExistingTourIds() {
    global $mainDataDir;
    
    $existingIds = [];
    $fullDataFile = $mainDataDir . '/tour_data_full.json';
    
    if (file_exists($fullDataFile)) {
        $jsonData = @file_get_contents($fullDataFile);
        if ($jsonData !== false) {
            $data = json_decode($jsonData, true);
            if (json_last_error() === JSON_ERROR_NONE && isset($data['tourData']) && is_array($data['tourData'])) {
                foreach ($data['tourData'] as $tour) {
                    if (isset($tour['_id'])) {
                        $existingIds[$tour['_id']] = true;
                    }
                }
            }
        }
    }
    
    // 개별 파일에서도 ID 추출
    $files = glob($mainDataDir . '/tour_*.json');
    foreach ($files as $file) {
        if (preg_match('/tour_([a-f0-9]+)\.json$/', $file, $matches)) {
            $existingIds[$matches[1]] = true;
        }
    }
    
    logMessage("기존 투어 ID " . count($existingIds) . "개 찾음", 'INFO');
    return $existingIds;
}

/**
 * 마지막 업데이트 상태 저장
 */
function saveState($state) {
    global $tempDir;
    
    if (!file_exists($tempDir)) {
        @mkdir($tempDir, 0777, true);
    }
    
    if (!file_exists($tempDir . '/cache')) {
        @mkdir($tempDir . '/cache', 0777, true);
    }
    
    $stateFile = $tempDir . '/cache/last_update_state.json';
    $jsonData = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
    return @file_put_contents($stateFile, $jsonData) !== false;
}

/**
 * 마지막 업데이트 상태 불러오기
 */
function loadState() {
    global $tempDir;
    
    $stateFile = $tempDir . '/cache/last_update_state.json';
    
    if (!file_exists($stateFile)) {
        return null;
    }
    
    $jsonData = @file_get_contents($stateFile);
    if ($jsonData === false) {
        return null;
    }
    
    $state = json_decode($jsonData, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return null;
    }
    
    return $state;
}

/**
 * 전체 데이터 파일 업데이트
 */
function updateFullDataFile() {
    global $mainDataDir;
    
    // 개별 파일에서 모든 투어 데이터 수집
    $allTours = [];
    $files = glob($mainDataDir . '/tour_*.json');
    
    foreach ($files as $file) {
        if (preg_match('/tour_([a-f0-9]+)\.json$/', $file)) {
            $jsonData = @file_get_contents($file);
            if ($jsonData !== false) {
                $tour = json_decode($jsonData, true);
                if (json_last_error() === JSON_ERROR_NONE && isset($tour['_id'])) {
                    $allTours[] = $tour;
                }
            }
        }
    }
    
    // 전체 데이터 파일 저장
    $fullData = [
        'total' => count($allTours),
        'updated' => date('Y-m-d H:i:s'),
        'tourData' => $allTours
    ];
    
    $filePath = $mainDataDir . '/tour_data_full.json';
    $jsonData = json_encode($fullData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
    if (@file_put_contents($filePath, $jsonData) !== false) {
        logMessage("전체 데이터 파일 업데이트 완료: {$fullData['total']}개 투어", 'INFO');
        return true;
    } else {
        logMessage("전체 데이터 파일 업데이트 실패", 'ERROR');
        return false;
    }
}

// ===================================
// 웹 인터페이스 함수
// ===================================

/**
 * HTML 헤더 출력
 */
function outputHeader($title = 'Messe Tour 데이터 증분 업데이트') {
    echo "<!DOCTYPE html>\n";
    echo "<html lang='ko'>\n";
    echo "<head>\n";
    echo "  <meta charset='UTF-8'>\n";
    echo "  <meta name='viewport' content='width=device-width, initial-scale=1.0'>\n";
    echo "  <title>{$title}</title>\n";
    echo "  <style>\n";
    echo "    body { font-family: Arial, sans-serif; line-height: 1.6; margin: 0; padding: 20px; }\n";
    echo "    h1 { color: #007bff; }\n";
    echo "    .container { max-width: 1200px; margin: 0 auto; }\n";
    echo "    .card { border: 1px solid #ddd; border-radius: 4px; padding: 15px; margin-bottom: 20px; }\n";
    echo "    .btn { display: inline-block; padding: 8px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; margin-right: 10px; }\n";
    echo "    .btn:hover { background: #0056b3; }\n";
    echo "    .log-entry { font-family: monospace; }\n";
    echo "    .log { background: #f5f5f5; border: 1px solid #ddd; padding: 10px; max-height: 400px; overflow-y: auto; font-family: monospace; }\n";
    echo "    table { width: 100%; border-collapse: collapse; }\n";
    echo "    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }\n";
    echo "    th { background-color: #f2f2f2; }\n";
    echo "    .form-group { margin-bottom: 15px; }\n";
    echo "    label { display: block; margin-bottom: 5px; font-weight: bold; }\n";
    echo "    input, select { width: 200px; padding: 5px; border: 1px solid #ddd; border-radius: 4px; }\n";
    echo "    input[type='checkbox'] { width: auto; }\n";
    echo "    button { padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; }\n";
    echo "    button:hover { background: #218838; }\n";
    echo "  </style>\n";
    echo "</head>\n";
    echo "<body>\n";
    echo "<div class='container'>\n";
    echo "  <h1>{$title}</h1>\n";
}

/**
 * HTML 푸터 출력
 */
function outputFooter() {
    echo "</div>\n";
    echo "</body>\n";
    echo "</html>\n";
}

/**
 * 인터페이스 폼 출력
 */
function outputForm() {
    // 상태 정보 로드
    $state = loadState();
    $lastPage = ($state && isset($state['lastPage'])) ? $state['lastPage'] + 1 : 1;
    
    echo "<div class='card'>\n";
    echo "  <h2>데이터 업데이트</h2>\n";
    echo "  <form method='post' action='?action=update'>\n";
    
    echo "    <div class='form-group'>\n";
    echo "      <label for='startPage'>시작 페이지:</label>\n";
    echo "      <input type='number' name='startPage' id='startPage' value='{$lastPage}' min='1'>\n";
    echo "    </div>\n";
    
    echo "    <div class='form-group'>\n";
    echo "      <label for='limit'>페이지당 항목 수:</label>\n";
    echo "      <select name='limit' id='limit'>\n";
    echo "        <option value='10'>10</option>\n";
    echo "        <option value='25'>25</option>\n";
    echo "        <option value='50' selected>50</option>\n";
    echo "        <option value='100'>100</option>\n";
    echo "      </select>\n";
    echo "    </div>\n";
    
    echo "    <div class='form-group'>\n";
    echo "      <label for='maxPages'>최대 페이지 수:</label>\n";
    echo "      <input type='number' name='maxPages' id='maxPages' value='1' min='1'>\n";
    echo "    </div>\n";
    
    echo "    <div class='form-group'>\n";
    echo "      <label>\n";
    echo "        <input type='checkbox' name='includeReviews' value='1' checked> 리뷰 데이터 포함\n";
    echo "      </label>\n";
    echo "    </div>\n";
    
    echo "    <div>\n";
    echo "      <button type='submit'>업데이트 실행</button>\n";
    echo "      <a href='?action=view' class='btn'>데이터 보기</a>\n";
    echo "    </div>\n";
    echo "  </form>\n";
    echo "</div>\n";
}

/**
 * 결과 출력
 */
function outputResult($result) {
    echo "<div class='card'>\n";
    echo "  <h2>업데이트 결과</h2>\n";
    
    if (isset($result['success']) && $result['success']) {
        echo "  <p style='color: green;'>✓ 성공: {$result['message']}</p>\n";
    } else {
        echo "  <p style='color: red;'>✗ 실패: {$result['message']}</p>\n";
    }
    
    echo "  <ul>\n";
    echo "    <li>처리된 항목: " . (isset($result['totalProcessed']) ? $result['totalProcessed'] : 'N/A') . "</li>\n";
    echo "    <li>새로운 항목: " . (isset($result['newItems']) ? $result['newItems'] : 'N/A') . "</li>\n";
    echo "    <li>처리된 페이지: " . (isset($result['processedPages']) ? $result['processedPages'] : 'N/A') . "</li>\n";
    echo "    <li>전체 페이지: " . (isset($result['totalPages']) ? $result['totalPages'] : 'N/A') . "</li>\n";
    echo "    <li>수집된 리뷰: " . (isset($result['reviewsCollected']) ? $result['reviewsCollected'] : 'N/A') . "</li>\n";
    echo "  </ul>\n";
    
    echo "  <p><a href='?' class='btn'>돌아가기</a></p>\n";
    echo "</div>\n";
}

/**
 * 로그 내용 출력
 *
 * @param int $lines 출력할 라인 수
 * @return void
 */
function outputLogContent($lines = 50) {
    global $logFile;
    
    echo "<div class='card'>\n";
    echo "  <h2>로그</h2>\n";
    echo "  <div class='log'>\n";
    
    if (file_exists($logFile)) {
        $log = file($logFile);
        if (count($log) > $lines) {
            $log = array_slice($log, -$lines);
        }
        
        foreach ($log as $line) {
            $line = htmlspecialchars($line);
            
            // 로그 레벨에 따른 색상 지정
            if (strpos($line, '[ERROR]') !== false) {
                echo "<div style='color: red;'>{$line}</div>";
            } elseif (strpos($line, '[WARNING]') !== false) {
                echo "<div style='color: orange;'>{$line}</div>";
            } elseif (strpos($line, '[INFO]') !== false) {
                echo "<div style='color: blue;'>{$line}</div>";
            } elseif (strpos($line, '[DEBUG]') !== false) {
                echo "<div style='color: gray;'>{$line}</div>";
            } else {
                echo "<div>{$line}</div>";
            }
        }
    } else {
        echo "로그 파일이 없습니다.";
    }
    
    echo "  </div>\n";
    echo "</div>\n";
}

/**
 * 데이터 통계 출력
 */
function outputDataStats() {
    global $mainDataDir;
    
    echo "<div class='card'>\n";
    echo "  <h2>데이터 통계</h2>\n";
    
    $totalFiles = 0;
    $totalSize = 0;
    $totalReviews = 0;
    
    // 파일 개수 및 크기 확인
    $files = glob($mainDataDir . '/*.json');
    $totalFiles = count($files);
    
    foreach ($files as $file) {
        $totalSize += filesize($file);
        
        // 리뷰 수 계산
        if (strpos($file, 'tour_') !== false) {
            $jsonData = @file_get_contents($file);
            if ($jsonData !== false) {
                $tour = json_decode($jsonData, true);
                if (json_last_error() === JSON_ERROR_NONE && isset($tour['reviews']) && is_array($tour['reviews'])) {
                    $totalReviews += count($tour['reviews']);
                }
            }
        }
    }
    
    echo "  <p>데이터 파일 수: {$totalFiles}</p>\n";
    echo "  <p>총 크기: " . formatBytes($totalSize) . "</p>\n";
    echo "  <p>총 리뷰 수: {$totalReviews}</p>\n";
    
    // 최근 업데이트 확인
    $state = loadState();
    if ($state) {
        $lastUpdate = date('Y-m-d H:i:s', $state['timestamp']);
        echo "  <p>마지막 업데이트: {$lastUpdate}</p>\n";
    }
    
    // 카테고리별 투어 수 확인
    $fullDataFile = $mainDataDir . '/tour_data_full.json';
    if (file_exists($fullDataFile)) {
        $jsonData = @file_get_contents($fullDataFile);
        if ($jsonData !== false) {
            $data = json_decode($jsonData, true);
            if (json_last_error() === JSON_ERROR_NONE && isset($data['tourData']) && is_array($data['tourData'])) {
                $categories = [];
                
                foreach ($data['tourData'] as $tour) {
                    if (isset($tour['category']) && is_array($tour['category'])) {
                        foreach ($tour['category'] as $category) {
                            if (!isset($categories[$category])) {
                                $categories[$category] = 0;
                            }
                            $categories[$category]++;
                        }
                    }
                }
                
                // 카테고리별 투어 수 표시
                if (!empty($categories)) {
                    echo "  <h3>카테고리별 투어 수</h3>\n";
                    echo "  <table>\n";
                    echo "    <tr><th>카테고리</th><th>투어 수</th></tr>\n";
                    
                    arsort($categories);
                    foreach ($categories as $category => $count) {
                        echo "    <tr><td>{$category}</td><td>{$count}</td></tr>\n";
                    }
                    
                    echo "  </table>\n";
                }
            }
        }
    }
    
    echo "</div>\n";
}

/**
 * 바이트 크기를 사람이 읽기 쉬운 형식으로 변환
 */
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    
    return round($bytes, $precision) . ' ' . $units[$pow];
}
?>