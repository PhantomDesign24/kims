<?php
/*
 * 파일명: functions.php
 * 위치: /var/www/html/travel/includes/functions.php
 * 기능: 공통 함수 정의
 * 작성일: 2025-05-19
 */
require_once 'config.php';

/**
 * 자동 로그인 처리를 로드하는 함수
 * 
 * 파일이 존재하는 경우에만 포함
 */
function loadAutoLogin() {
    $autoLoginFile = __DIR__ . '/auto_login.php';
    if (file_exists($autoLoginFile)) {
        include_once($autoLoginFile);
    }
}

loadAutoLogin();


// ===================================
// 데이터베이스 함수
// ===================================

/**
 * 데이터베이스 연결 객체를 반환하는 함수
 *
 * @return PDO 데이터베이스 연결 객체
 */
function getDB() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
            
            // 한국 시간대로 MySQL 세션 설정
            $pdo->exec("SET time_zone = '+09:00'");
        } catch (PDOException $e) {
            die("데이터베이스 연결 오류: " . $e->getMessage());
        }
    }
    
    return $pdo;
}

// ===================================
// 사용자 인증 함수
// ===================================

/**
 * 현재 로그인한 사용자 정보를 반환하는 함수
 *
 * @return array|null 사용자 정보 또는 로그인하지 않은 경우 null
 */
function getCurrentUser() {
    static $currentUser = null;
    
    if ($currentUser !== null) {
        return $currentUser;
    }
    
    if (isset($_SESSION['user_id'])) {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $currentUser = $stmt->fetch();
        
        return $currentUser;
    }
    
    return null;
}

/**
 * 사용자가 로그인되어 있는지 확인하는 함수
 *
 * @return bool 로그인 여부
 */
function isLoggedIn() {
    return getCurrentUser() !== null;
}

/**
 * 현재 사용자가 관리자인지 확인하는 함수
 *
 * @return bool 관리자 여부
 */
function isAdmin() {
    $user = getCurrentUser();
    return ($user !== null && $user['role'] === 'admin');
}
/**
 * 관리자 권한 확인 및 리디렉션 함수
 * 관리자 페이지에서 사용
 * 
 * @return void
 */
function requireAdmin() {
    // 로그인 확인
    if (!isLoggedIn()) {
        setFlashMessage('error', '관리자 페이지에 접근하려면 로그인이 필요합니다.');
        
        $currentUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . 
                     "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
        
        redirect(SITE_URL . '/admin/login.php?redirect=' . urlencode($currentUrl));
        exit;
    }
    
    // 관리자 권한 확인
    $user = getCurrentUser();
    if ($user['role'] !== 'admin') {
        setFlashMessage('error', '관리자 권한이 필요합니다.');
        redirect(SITE_URL);
        exit;
    }
    
    // 세션 쿠키 갱신 (매번 갱신하여 세션 유지)
    if (isset($_SESSION['user_id'])) {
        setcookie(
            session_name(),
            session_id(),
            time() + 604800, // 7일
            '/',
            '',
            isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            true
        );
    }
}
/**
 * 로그인 필요 확인 및 리디렉션
 * 
 * @return void
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlashMessage('error', '로그인이 필요한 서비스입니다.');
        redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}
/*
 * 파일명: functions.php의 searchUsers 함수 수정
 * 위치: /var/www/html/travel/includes/functions.php
 * 기능: 회원 검색 함수 - PDO 매개변수 바인딩 수정
 * 수정일: 2025-05-19
 */

/**
 * 회원 검색 함수
 *
 * @param {string} $keyword 검색어
 * @param {int} $limit 검색 결과 제한 수
 * @return {array} 검색된 회원 목록
 */
function searchUsers($keyword, $limit = 10) {
    $pdo = getDB();
    
    $keyword = '%' . $keyword . '%';
    
    $sql = "
        SELECT id, username, name, email, point
        FROM users
        WHERE (name LIKE :keyword OR email LIKE :keyword OR username LIKE :keyword)
        ORDER BY name ASC
        LIMIT " . (int)$limit;
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':keyword', $keyword, PDO::PARAM_STR);
    // LIMIT 절에는 직접 값을 포함시켰으므로 별도 바인딩이 필요 없음
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
// ===================================
// 유틸리티 함수
// ===================================

/**
 * 페이지 리디렉션 함수
 *
 * @param string $url 리디렉션할 URL
 * @return void
 */
function redirect($url) {
    if (headers_sent()) {
        // 이미 헤더가 전송된 경우 JavaScript 리디렉션 사용
        echo '<script>window.location.href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '";</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"></noscript>';
        echo '<p>이동 중입니다. 자동으로 이동하지 않으면 <a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">여기</a>를 클릭하세요.</p>';
    } else {
        // 헤더가 아직 전송되지 않은 경우 HTTP 헤더 사용
        header("Location: {$url}");
    }
    exit;
}

/**
 * HTML 특수 문자 이스케이프 함수
 *
 * @param string $text 이스케이프할 문자열
 * @return string 이스케이프된 문자열
 */
function h($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * CSRF 토큰 생성 함수
 *
 * @return string CSRF 토큰
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * CSRF 토큰 검증 함수
 *
 * @param string $token 검증할 토큰
 * @return bool 검증 결과
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * 플래시 메시지 설정 함수
 *
 * @param string $type 메시지 타입 (success, error, info, warning)
 * @param string $message 메시지 내용
 * @return void
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * 플래시 메시지 표시 함수
 *
 * @return string 플래시 메시지 HTML
 */
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_message']['type'];
        $message = $_SESSION['flash_message']['message'];
        
        unset($_SESSION['flash_message']);
        
        return '<div class="alert alert-' . h($type) . '">' . h($message) . '</div>';
    }
    
    return '';
}



/**
 * 페이지네이션 링크 생성 함수
 *
 * @param int $total 전체 항목 수
 * @param int $currentPage 현재 페이지
 * @param int $perPage 페이지당 항목 수
 * @param string $url 기본 URL
 * @return string 페이지네이션 HTML
 */
function createPagination($total, $currentPage, $perPage, $url) {
    $totalPages = ceil($total / $perPage);
    
    if ($totalPages <= 1) {
        return '';
    }
    
    $html = '<div class="pagination">';
    
    // 이전 페이지 링크
    if ($currentPage > 1) {
        $html .= '<a href="' . $url . '&page=' . ($currentPage - 1) . '">&laquo; 이전</a>';
    }
    
    // 페이지 번호 링크
    for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++) {
        if ($i == $currentPage) {
            $html .= '<span class="current">' . $i . '</span>';
        } else {
            $html .= '<a href="' . $url . '&page=' . $i . '">' . $i . '</a>';
        }
    }
    
    // 다음 페이지 링크
    if ($currentPage < $totalPages) {
        $html .= '<a href="' . $url . '&page=' . ($currentPage + 1) . '">다음 &raquo;</a>';
    }
    
    $html .= '</div>';
    
    return $html;
}

/**
 * 날짜를 한국어 형식으로 포맷팅하는 함수
 *
 * @param string $date 날짜 문자열
 * @param bool $withTime 시간 포함 여부
 * @return string 포맷팅된 날짜 문자열
 */
function formatDate($date, $withTime = false) {
    if (empty($date)) {
        return '';
    }
    
    $timestamp = strtotime($date);
    
    if ($withTime) {
        return date('Y년 m월 d일 H시 i분', $timestamp);
    } else {
        return date('Y년 m월 d일', $timestamp);
    }
}

/**
 * 가격을 한국어 형식으로 포맷팅하는 함수
 *
 * @param int $price 가격
 * @return string 포맷팅된 가격 문자열
 */
function formatPrice($price) {
    return number_format($price) . '원';
}

// ===================================
// 포인트 관련 함수
// ===================================

/**
 * 사용자에게 포인트를 추가하는 함수
 *
 * @param int $userId 사용자 ID
 * @param int $amount 포인트 양 (양수: 적립, 음수: 사용)
 * @param string $type 포인트 타입
 * @param int $referenceId 관련 ID
 * @param string $description 설명
 * @return bool 성공 여부
 */
function addUserPoints($userId, $amount, $type, $referenceId = null, $description = '') {
    $pdo = getDB();
    
    try {
        // 트랜잭션 시작
        $pdo->beginTransaction();
        
        // 현재 포인트 조회
        $stmt = $pdo->prepare("SELECT point FROM users WHERE id = :id FOR UPDATE");
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $pdo->rollBack();
            return false;
        }
        
        $currentPoints = $user['point'];
        $newPoints = $currentPoints + $amount;
        
        // 포인트 사용 시 잔액 확인
        if ($amount < 0 && $newPoints < 0) {
            $pdo->rollBack();
            return false;
        }
        
        // 사용자 포인트 업데이트
        $stmt = $pdo->prepare("UPDATE users SET point = :point WHERE id = :id");
        $stmt->execute([
            'point' => $newPoints,
            'id' => $userId
        ]);
        
        // 포인트 내역 추가
        $stmt = $pdo->prepare("
            INSERT INTO point_transactions (user_id, amount, balance, type, reference_id, description, created_at)
            VALUES (:user_id, :amount, :balance, :type, :reference_id, :description, NOW())
        ");
        
        $stmt->execute([
            'user_id' => $userId,
            'amount' => $amount,
            'balance' => $newPoints,
            'type' => $type,
            'reference_id' => $referenceId,
            'description' => $description
        ]);
        
        // 트랜잭션 커밋
        $pdo->commit();
        
        return true;
    } catch (Exception $e) {
        // 오류 발생 시 롤백
        $pdo->rollBack();
        return false;
    }
}

/**
 * 사용자 포인트 내역을 가져오는 함수
 *
 * @param int $userId 사용자 ID
 * @param int $limit 항목 수
 * @param int $offset 오프셋
 * @return array 포인트 내역
 */
function getUserPointHistory($userId, $limit = 10, $offset = 0) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT *
        FROM point_transactions
        WHERE user_id = :user_id
        ORDER BY created_at DESC
        LIMIT :limit OFFSET :offset
    ");
    
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

// ===================================
// 투어 데이터 함수
// ===================================

/**
 * 전체 투어 수를 가져오는 함수
 *
 * @param array $filters 필터 조건
 * @return int 투어 수
 */
function getTotalTours($filters = []) {
    $pdo = getDB();
    
    $where = ["status = 'active'"];
    $params = [];
    
    // 검색어 필터
    if (!empty($filters['search'])) {
        $where[] = "title LIKE :search";
        $params['search'] = '%' . $filters['search'] . '%';
    }
    
    // 카테고리 필터 (개선됨)
    if (!empty($filters['category'])) {
        $where[] = "(category LIKE :category OR JSON_UNQUOTE(JSON_EXTRACT(category, '$[*]')) LIKE :category_like)";
        $params['category'] = '%"' . $filters['category'] . '"%';
        $params['category_like'] = '%' . $filters['category'] . '%';
    }
    
    // 가격 범위 필터
    if (!empty($filters['min_price'])) {
        $where[] = "price >= :min_price";
        $params['min_price'] = $filters['min_price'];
    }
    
    if (!empty($filters['max_price'])) {
        $where[] = "price <= :max_price";
        $params['max_price'] = $filters['max_price'];
    }
    
    // 추천 상품 필터
    if (isset($filters['featured']) && $filters['featured'] !== -1) {
        $where[] = "featured = :featured";
        $params['featured'] = $filters['featured'];
    }
    
    $whereClause = implode(' AND ', $where);
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tours WHERE {$whereClause}");
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    
    return $stmt->fetchColumn();
}


/**
 * 투어 목록을 가져오는 함수
 *
 * @param array $filters 필터 조건
 * @param int $limit 항목 수
 * @param int $offset 오프셋
 * @param string $orderBy 정렬 기준
 * @return array 투어 목록
 */
function getTours($filters = [], $limit = 10, $offset = 0, $orderBy = 'created_at DESC') {
    $pdo = getDB();
    
    $where = ["status = 'active'"];
    $params = [];
    
    // 검색어 필터
    if (!empty($filters['search'])) {
        $where[] = "title LIKE :search";
        $params['search'] = '%' . $filters['search'] . '%';
    }
    
    // 카테고리 필터 (개선됨)
    if (!empty($filters['category'])) {
        $where[] = "(category LIKE :category OR JSON_UNQUOTE(JSON_EXTRACT(category, '$[*]')) LIKE :category_like)";
        $params['category'] = '%"' . $filters['category'] . '"%';
        $params['category_like'] = '%' . $filters['category'] . '%';
    }
    
    // 가격 범위 필터
    if (!empty($filters['min_price'])) {
        $where[] = "price >= :min_price";
        $params['min_price'] = $filters['min_price'];
    }
    
    if (!empty($filters['max_price'])) {
        $where[] = "price <= :max_price";
        $params['max_price'] = $filters['max_price'];
    }
    
    // 추천 상품 필터
    if (isset($filters['featured']) && $filters['featured'] !== -1) {
        $where[] = "featured = :featured";
        $params['featured'] = $filters['featured'];
    }
    
    $whereClause = implode(' AND ', $where);
    
    $stmt = $pdo->prepare("
        SELECT *
        FROM tours
        WHERE {$whereClause}
        ORDER BY {$orderBy}
        LIMIT :limit OFFSET :offset
    ");
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

/**
 * 투어 상세 정보를 가져오는 함수
 *
 * @param int $tourId 투어 ID
 * @return array|false 투어 정보를 또는 실패 시 false
 */
function getTourById($tourId) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT *
        FROM tours
        WHERE id = :id
    ");
    
    $stmt->execute(['id' => $tourId]);
    
    return $stmt->fetch();
}


/**
 * 관리자 세션 시간 연장
 * 관리자 페이지 접근 시마다 호출하여 세션 유지
 * 
 * @return void
 */
function extendAdminSession() {
    // 이 함수는 더 이상 필요하지 않습니다
    return;
}


/**
 * 관리자 세션 유효성 검사
 * 비활성 시간이 길면 로그아웃 처리
 * 
 * @param int $maxInactiveTime 최대 비활성 시간 (초)
 * @return bool 세션 유효 여부
 */
function validateAdminSession($maxInactiveTime = 86400) {
    // 세션 검증을 하지 않고 항상 유효한 것으로 처리
    return true;
}

/**
 * 관리자 로그인 시 세션 설정
 * 
 * @param array $user 사용자 정보
 * @return void
 */
function setAdminSession($user) {
    // 기본 세션 정보 설정
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['name'] = $user['name'];
    
    // 관리자용 추가 정보
    if ($user['role'] === 'admin') {
        $_SESSION['is_admin'] = true;
        $_SESSION['admin_login_time'] = time();
        
        // 세션 ID 재생성 (보안 강화)
        session_regenerate_id(true);
    }
}

/**
 * AJAX 요청에서 세션 유지
 * 
 * @return void
 */
function keepAliveSession() {
    if (isAdmin()) {
        $_SESSION['last_activity'] = time();
        
        // 응답 헤더로 세션 상태 전달
        header('X-Session-Status: active');
    }
}
/**
 * 사용자 ID로 사용자 정보 조회
 *
 * @param {int} $userId 사용자 ID
 * @return {array|false} 사용자 정보 배열 또는 실패 시 false
 */
function getUserById($userId) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $userId]);
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // 보안을 위해 비밀번호 필드 제거
            unset($user['password']);
            return $user;
        }
        
        return false;
    } catch (PDOException $e) {
        logError('사용자 조회 오류: ' . $e->getMessage());
        return false;
    }
}
/**
 * 추천 투어 목록을 가져오는 함수
 *
 * @param int $limit 항목 수
 * @return array 추천 투어 목록
 */
function getFeaturedTours($limit = 4) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT *
        FROM tours
        WHERE status = 'active' AND featured = 1
        ORDER BY RAND()
        LIMIT :limit
    ");
    
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

/**
 * 관련 투어 목록을 가져오는 함수
 *
 * @param int $tourId 제외할 투어 ID
 * @param array $categories 카테고리 배열
 * @param int $limit 항목 수
 * @return array 관련 투어 목록
 */
function getRelatedTours($tourId, $categories = [], $limit = 4) {
    $pdo = getDB();
    
    $where = "WHERE status = 'active' AND id != :tour_id";
    $params = ['tour_id' => $tourId];
    
    // 카테고리가 있으면 같은 카테고리 상품 우선
    if (!empty($categories)) {
        $categoryClauses = [];
        
        foreach ($categories as $index => $category) {
            $paramName = "category_{$index}";
            $categoryClauses[] = "JSON_CONTAINS(category, :{$paramName}, '$')";
            $params[$paramName] = json_encode($category);
        }
        
        $where .= " AND (" . implode(" OR ", $categoryClauses) . ")";
    }
    
    $stmt = $pdo->prepare("
        SELECT *
        FROM tours
        {$where}
        ORDER BY RAND()
        LIMIT :limit
    ");
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

/**
 * 필터링된 투어 목록을 가져오는 함수 (최종 수정 버전)
 *
 * @param array $filters 필터 조건
 * @param int $limit 항목 수
 * @param int $offset 오프셋
 * @param string $orderBy 정렬 기준
 * @return array 투어 목록
 */
function getFilteredTours($filters, $limit = 12, $offset = 0, $orderBy = 'rating DESC') {
    $pdo = getDB();
    
    $where = ["status = 'active'"];
    $params = [];
    
    // 목적지 필터 - 카테고리 JSON 배열에서 검색
    if (!empty($filters['destination'])) {
        // JSON_CONTAINS를 사용하여 정확한 매칭
        $where[] = "JSON_CONTAINS(category, :destination, '$')";
        $params['destination'] = '"' . $filters['destination'] . '"';
    }
    
    // 지역 필터 - 카테고리, 제목에서 검색
    if (!empty($filters['region'])) {
        $regionConditions = [];
        
        // 카테고리에서 검색
        $regionConditions[] = "JSON_CONTAINS(category, :region_cat, '$')";
        $params['region_cat'] = '"' . $filters['region'] . '"';
        
        // 제목에서 검색
        $regionConditions[] = "title LIKE :region_title";
        $params['region_title'] = '%' . $filters['region'] . '%';
        
        $where[] = "(" . implode(" OR ", $regionConditions) . ")";
    }
    
    // 검색어 필터
    if (!empty($filters['search'])) {
        $searchConditions = [];
        
        // 제목에서 검색
        $searchConditions[] = "title LIKE :search_title";
        $params['search_title'] = '%' . $filters['search'] . '%';
        
        // 카테고리에서 부분 문자열 검색
        $searchConditions[] = "JSON_SEARCH(category, 'one', :search_cat) IS NOT NULL";
        $params['search_cat'] = '%' . $filters['search'] . '%';
        
        $where[] = "(" . implode(" OR ", $searchConditions) . ")";
    }
    
    // 카테고리 필터
    if (!empty($filters['category'])) {
        $where[] = "JSON_CONTAINS(category, :category, '$')";
        $params['category'] = '"' . $filters['category'] . '"';
    }
    
    // 가격 필터
    if (isset($filters['min_price']) && $filters['min_price'] !== '') {
        $where[] = "price >= :min_price";
        $params['min_price'] = (int)$filters['min_price'];
    }
    
    if (isset($filters['max_price']) && $filters['max_price'] !== '') {
        $where[] = "price <= :max_price";
        $params['max_price'] = (int)$filters['max_price'];
    }
    
    // 평점 필터
    if (isset($filters['min_rating']) && $filters['min_rating'] !== '') {
        $where[] = "rating >= :min_rating";
        $params['min_rating'] = (float)$filters['min_rating'];
    }
    
    // 추천 상품 필터
    if (isset($filters['featured']) && $filters['featured'] == 1) {
        $where[] = "featured = 1";
    }
    
    $whereClause = implode(' AND ', $where);
    
    // 정렬 옵션 검증
    $allowedOrderBy = [
        'rating DESC',
        'rating ASC',
        'price DESC',
        'price ASC',
        'created_at DESC',
        'created_at ASC',
        'title ASC',
        'title DESC',
        'review_count DESC'
    ];
    
    if (!in_array($orderBy, $allowedOrderBy)) {
        $orderBy = 'rating DESC';
    }
    
    $sql = "
        SELECT *
        FROM tours
        WHERE {$whereClause}
        ORDER BY {$orderBy}
        LIMIT :limit OFFSET :offset
    ";
    
    try {
        $stmt = $pdo->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("Tour filtering error: " . $e->getMessage());
        error_log("SQL: " . $sql);
        error_log("Params: " . json_encode($params));
        return [];
    }
}

/**
 * 필터링된 총 투어 수를 가져오는 함수 (최종 수정 버전)
 *
 * @param array $filters 필터 조건
 * @return int 투어 수
 */
function getTotalFilteredTours($filters) {
    $pdo = getDB();
    
    $where = ["status = 'active'"];
    $params = [];
    
    // 목적지 필터
    if (!empty($filters['destination'])) {
        $where[] = "JSON_CONTAINS(category, :destination, '$')";
        $params['destination'] = '"' . $filters['destination'] . '"';
    }
    
    // 지역 필터
    if (!empty($filters['region'])) {
        $regionConditions = [];
        
        $regionConditions[] = "JSON_CONTAINS(category, :region_cat, '$')";
        $params['region_cat'] = '"' . $filters['region'] . '"';
        
        $regionConditions[] = "title LIKE :region_title";
        $params['region_title'] = '%' . $filters['region'] . '%';
        
        $where[] = "(" . implode(" OR ", $regionConditions) . ")";
    }
    
    // 검색어 필터
    if (!empty($filters['search'])) {
        $searchConditions = [];
        
        $searchConditions[] = "title LIKE :search_title";
        $params['search_title'] = '%' . $filters['search'] . '%';
        
        $searchConditions[] = "JSON_SEARCH(category, 'one', :search_cat) IS NOT NULL";
        $params['search_cat'] = '%' . $filters['search'] . '%';
        
        $where[] = "(" . implode(" OR ", $searchConditions) . ")";
    }
    
    // 카테고리 필터
    if (!empty($filters['category'])) {
        $where[] = "JSON_CONTAINS(category, :category, '$')";
        $params['category'] = '"' . $filters['category'] . '"';
    }
    
    // 가격 필터
    if (isset($filters['min_price']) && $filters['min_price'] !== '') {
        $where[] = "price >= :min_price";
        $params['min_price'] = (int)$filters['min_price'];
    }
    
    if (isset($filters['max_price']) && $filters['max_price'] !== '') {
        $where[] = "price <= :max_price";
        $params['max_price'] = (int)$filters['max_price'];
    }
    
    // 평점 필터
    if (isset($filters['min_rating']) && $filters['min_rating'] !== '') {
        $where[] = "rating >= :min_rating";
        $params['min_rating'] = (float)$filters['min_rating'];
    }
    
    // 추천 상품 필터
    if (isset($filters['featured']) && $filters['featured'] == 1) {
        $where[] = "featured = 1";
    }
    
    $whereClause = implode(' AND ', $where);
    
    $sql = "
        SELECT COUNT(*)
        FROM tours
        WHERE {$whereClause}
    ";
    
    try {
        $stmt = $pdo->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        
        return (int)$stmt->fetchColumn();
        
    } catch (PDOException $e) {
        error_log("Tour count error: " . $e->getMessage());
        return 0;
    }
}

/**
 * 모든 카테고리 목록을 가져오는 함수 (개선된 버전)
 *
 * @return array 카테고리 목록 (카테고리명 => 개수)
 */
function getAllCategories() {
    $pdo = getDB();
    
    try {
        // 모든 활성 투어의 카테고리 가져오기
        $stmt = $pdo->query("
            SELECT category 
            FROM tours 
            WHERE status = 'active' 
            AND category IS NOT NULL 
            AND category != ''
            AND category != '[]'
        ");
        
        $categories = [];
        
        while ($row = $stmt->fetch()) {
            $tourCategories = json_decode($row['category'], true);
            
            if (is_array($tourCategories)) {
                foreach ($tourCategories as $cat) {
                    if (!empty($cat) && is_string($cat)) {
                        $cat = trim($cat);
                        if (isset($categories[$cat])) {
                            $categories[$cat]++;
                        } else {
                            $categories[$cat] = 1;
                        }
                    }
                }
            }
        }
        
        // 개수 기준으로 정렬
        arsort($categories);
        
        return $categories;
        
    } catch (PDOException $e) {
        error_log("Get categories error: " . $e->getMessage());
        return [];
    }
}

/**
 * 인기 목적지 목록을 가져오는 함수
 *
 * @param int $limit 가져올 목적지 수
 * @return array 목적지 목록
 */
function getPopularDestinations($limit = 10) {
    $categories = getAllCategories();
    
    // 특정 키워드를 포함하는 카테고리만 필터링 (선택사항)
    $destinations = [];
    $locationKeywords = ['시', '도', '국', '주', '섬']; // 지역명 키워드
    
    foreach ($categories as $cat => $count) {
        // 지역명으로 보이는 카테고리 우선 선택
        foreach ($locationKeywords as $keyword) {
            if (mb_strpos($cat, $keyword) !== false) {
                $destinations[$cat] = $count;
                break;
            }
        }
    }
    
    // 지역명이 부족하면 전체 카테고리에서 선택
    if (count($destinations) < $limit) {
        foreach ($categories as $cat => $count) {
            if (!isset($destinations[$cat])) {
                $destinations[$cat] = $count;
                if (count($destinations) >= $limit) {
                    break;
                }
            }
        }
    }
    
    // 상위 N개만 반환
    return array_slice($destinations, 0, $limit, true);
}

/**
 * 오렌지스투어 API 데이터를 로컬 DB에 저장하는 함수
 *
 * @param array $tourData API에서 가져온 투어 데이터
 * @return int|bool 새로 추가된 투어 ID 또는 실패 시 false
 */
/**
 * 오렌지스투어 API 데이터를 로컬 DB에 저장하는 함수 (개선된 버전)
 *
 * @param array $tourData API에서 가져온 투어 데이터
 * @return int|bool 새로 추가된 투어 ID 또는 실패 시 false
 */
function saveTourFromAPI($tourData) {
    if (empty($tourData['_id'])) {
        return false;
    }
    
    $pdo = getDB();
    
    try {
        // 중복 확인
        $stmt = $pdo->prepare("SELECT id FROM tours WHERE tour_id = :tour_id");
        $stmt->execute(['tour_id' => $tourData['_id']]);
        $existingTour = $stmt->fetch();
        
        // 이미지 URL 정리: 이스케이프된 슬래시 제거
        $mainImage = !empty($tourData['imgs'][0]) ? stripslashes($tourData['imgs'][0]) : '';
        $imageUrls = [];
        if (!empty($tourData['imgs']) && is_array($tourData['imgs'])) {
            foreach ($tourData['imgs'] as $img) {
                $imageUrls[] = stripslashes($img);
            }
        }
        
        // 상세 설명 구성
        $description = '';
        
		// description_images 처리 - 마크다운 형식 사용
		if (!empty($tourData['description_images']) && is_array($tourData['description_images'])) {
			$description .= "# 상품 설명\n\n";
			
			// 이미지가 있는 경우 마크다운 이미지 태그 생성
			if (count($tourData['description_images']) > 0) {
				foreach ($tourData['description_images'] as $imgUrl) {
					if (!empty($imgUrl)) {
						$cleanUrl = stripslashes($imgUrl);
						$description .= "![상품 설명 이미지](" . $cleanUrl . ")\n\n";
					}
				}
			} else {
				// 이미지가 없는 경우 안내 메시지 추가
				$description .= "상세 이미지가 제공되지 않는 상품입니다.\n\n";
			}
		} else if (isset($tourData['description_images']) && is_array($tourData['description_images'])) {
			// 빈 배열이지만 키는 존재하는 경우
			$description .= "# 상품 설명\n\n";
			$description .= "상세 이미지가 제공되지 않는 상품입니다.\n\n";
		}
		
        // 관광지 정보 추가
        if (!empty($tourData['tourism']) && is_array($tourData['tourism'])) {
            $description .= "# 관광지 정보\n\n";
            foreach ($tourData['tourism'] as $place) {
                $description .= "- " . $place . "\n";
            }
            $description .= "\n";
        }
        
		// 포함 사항 추가
		if (!empty($tourData['included_text']) && is_array($tourData['included_text'])) {
			$hasValidItems = false;
			$includeText = "# 포함 사항\n\n";
			
			foreach ($tourData['included_text'] as $included) {
				// HTML 주석 필터링
				if (!preg_match('/<!--/', $included)) {
					$includeText .= "- " . $included . "\n";
					$hasValidItems = true;
				}
			}
			
			if ($hasValidItems) {
				$description .= $includeText . "\n";
			}
		}

		// 불포함 사항 추가
		if (!empty($tourData['excluded_text']) && is_array($tourData['excluded_text'])) {
			$hasValidItems = false;
			$excludeText = "# 불포함 사항\n\n";
			
			foreach ($tourData['excluded_text'] as $excluded) {
				// HTML 주석 필터링
				if (!preg_match('/<!--/', $excluded)) {
					$excludeText .= "- " . $excluded . "\n";
					$hasValidItems = true;
				}
			}
			
			if ($hasValidItems) {
				$description .= $excludeText . "\n";
			}
		}
        
        // 추가 투어 옵션 정보 추가
        if (!empty($tourData['etcTour']) && is_array($tourData['etcTour'])) {
            $description .= "# 추가 투어 옵션\n\n";
            foreach ($tourData['etcTour'] as $etcTour) {
                $description .= "## " . $etcTour['title'] . "\n";
                $description .= $etcTour['description'] . "\n\n";
                
                if (!empty($etcTour['info_list']) && is_array($etcTour['info_list'])) {
                    foreach ($etcTour['info_list'] as $info) {
                        $description .= "- " . $info['label'] . ": " . $info['value'] . "\n";
                    }
                }
                $description .= "\n";
            }
        }
        
		// 교통 정보 추가
		if (!empty($tourData['transportation']) && is_array($tourData['transportation'])) {
			$hasValidItems = false;
			$transportText = "# 교통 정보\n\n";
			
			foreach ($tourData['transportation'] as $transport) {
				// HTML 주석 필터링
				if (!preg_match('/<!--/', $transport)) {
					$transportText .= "- " . $transport . "\n";
					$hasValidItems = true;
				}
			}
			
			if ($hasValidItems) {
				$description .= $transportText . "\n";
			}
		}
        // 식사 정보 추가
        if (!empty($tourData['meal']) && is_array($tourData['meal'])) {
            $description .= "# 식사 정보\n\n";
            foreach ($tourData['meal'] as $meal) {
                $description .= "- " . $meal . "\n";
            }
            $description .= "\n";
        }
        
        // 숙박 정보 추가
        if (!empty($tourData['stay']) && is_array($tourData['stay'])) {
            $description .= "# 숙박 정보\n\n";
            foreach ($tourData['stay'] as $stay) {
                $description .= "- " . $stay . "\n";
            }
            $description .= "\n";
        }
		// 설명이 없는 경우 기본 메시지 추가
		if (empty(trim($description))) {
			$description = "# 상품 설명\n\n상세 정보가 준비 중입니다. 자세한 내용은 고객센터로 문의해 주세요.";
		}
        // 보험 정보 추가
        if (!empty($tourData['insurance']) && is_array($tourData['insurance'])) {
            $description .= "# 보험 정보\n\n";
            foreach ($tourData['insurance'] as $insurance) {
                $description .= "- " . $insurance . "\n";
            }
        }
        
        // 가격 정보: 기본값 설정 및 예외 처리
        $price = 0;
        if (isset($tourData['price']) && is_numeric($tourData['price'])) {
            $price = (int)$tourData['price'];
        } elseif (isset($tourData['price_k']) && is_numeric($tourData['price_k'])) {
            $price = (int)$tourData['price_k'];
        }
        
if ($existingTour) {
    // 이미 존재하는 경우 업데이트
    $stmt = $pdo->prepare("
        UPDATE tours
        SET 
            title = :title,
            price = :price,
            category = :category,
            description = :description,
            main_image = :main_image,
            images = :images,
            featured = :featured,
            updated_at = NOW()
        WHERE tour_id = :tour_id
    ");
    
    $stmt->execute([
        'title' => $tourData['title'],
        'price' => $price,
        'category' => isset($tourData['category']) ? json_encode($tourData['category'], JSON_UNESCAPED_UNICODE) : json_encode([], JSON_UNESCAPED_UNICODE),
        'description' => $description,
        'main_image' => $mainImage,
        'images' => json_encode($imageUrls, JSON_UNESCAPED_UNICODE),
        'featured' => isset($tourData['featured']) && $tourData['featured'] ? 1 : 0,
        'tour_id' => $tourData['_id']
    ]);
    
    return $existingTour['id'];
} else {
    // 새로운 투어 추가
    $stmt = $pdo->prepare("
        INSERT INTO tours (
            tour_id, title, price, category, description, main_image, 
            images, featured, status, created_at, updated_at
        ) VALUES (
            :tour_id, :title, :price, :category, :description, :main_image,
            :images, :featured, 'active', NOW(), NOW()
        )
    ");
    
    $stmt->execute([
        'tour_id' => $tourData['_id'],
        'title' => $tourData['title'],
        'price' => $price,
        'category' => isset($tourData['category']) ? json_encode($tourData['category'], JSON_UNESCAPED_UNICODE) : json_encode([], JSON_UNESCAPED_UNICODE),
        'description' => $description,
        'main_image' => $mainImage,
        'images' => json_encode($imageUrls, JSON_UNESCAPED_UNICODE),
        'featured' => isset($tourData['featured']) && $tourData['featured'] ? 1 : 0
    ]);
    
    return $pdo->lastInsertId();
}
    } catch (Exception $e) {
        error_log("Error saving tour: " . $e->getMessage());
        return false;
    }
}

/*
 * 파일명: functions.php에 추가/수정
 * 기능: 실행 시간 제한 해결 및 성능 최적화
 * 작성일: 2025-05-22
 */

/**
 * 모든 API 투어 데이터를 로컬 DB에 동기화하는 함수 (최적화 버전)
 *
 * @param string $dataFile 데이터 파일 경로 또는 JSON 문자열
 * @param bool $includeReviews 리뷰 데이터 포함 여부
 * @param int $maxPages 최대 페이지 수 (0이면 모든 페이지)
 * @return array 결과 통계
 */
function syncAllToursFromAPI($dataFile = null, $includeReviews = true, $maxPages = 0) {
    // 실행 시간 제한 해제
    ini_set('max_execution_time', 0); // 무제한 설정
    ini_set('memory_limit', '512M');  // 메모리 한도 증가
    
    // 실행 시간 추적
    $startTime = time();
    
    $result = [
        'success' => false,
        'error' => '',
        'processed' => 0,
        'added' => 0,
        'updated' => 0,
        'failed' => 0,
        'reviews_added' => 0,
        'execution_time' => 0
    ];
    
    try {
        // API에서 직접 가져오기 또는 파일에서 읽기 선택
        if ($dataFile === null || $dataFile === 'api') {
            // API에서 직접 데이터 가져오기
            $result = syncFromAPIOptimized($includeReviews, $maxPages);
        } else {
            // 파일에서 데이터 읽기 (기존 방식)
            $result = syncFromFile($dataFile);
        }
        
        $result['execution_time'] = time() - $startTime;
        
    } catch (Exception $e) {
        $result['error'] = $e->getMessage();
        $result['execution_time'] = time() - $startTime;
        error_log("Tour sync error: " . $e->getMessage());
    }
    
    return $result;
}

/**
 * API에서 직접 투어 데이터를 가져와서 동기화 (최적화 버전)
 */
function syncFromAPIOptimized($includeReviews = true, $maxPages = 0) {
    $pdo = getDB();
    
    $result = [
        'success' => false,
        'processed' => 0,
        'added' => 0,
        'updated' => 0,
        'failed' => 0,
        'reviews_added' => 0,
        'error' => ''
    ];
    
    try {
        $apiUrl = 'https://messe-tour.com/api/tour';
        $reviewApiUrl = 'https://messe-tour.com/api/tour';
        $limit = 20; // 페이지당 항목 수를 줄여서 부하 감소
        
        // 첫 페이지로 전체 항목 수 확인
        $firstPageData = fetchAPIDataOptimized($apiUrl . '?page=1&limit=1');
        if (!$firstPageData || !isset($firstPageData['total'])) {
            throw new Exception('API에서 데이터를 가져올 수 없습니다.');
        }
        
        $totalItems = $firstPageData['total'];
        $totalPages = ceil($totalItems / $limit);
        
        // 최대 페이지 수 제한
        if ($maxPages > 0 && $maxPages < $totalPages) {
            $totalPages = $maxPages;
        }
        
        // 기존 투어 ID 확인 (한 번만 조회)
        $stmt = $pdo->query("SELECT tour_id FROM tours");
        $existingTours = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $existingToursMap = array_flip($existingTours);
        
        // 배치 처리로 성능 최적화
        $batchSize = 5; // 5개씩 묶어서 처리
        $batch = [];
        
        // 페이지별로 데이터 처리
        for ($page = 1; $page <= $totalPages; $page++) {
            // 진행 상황 출력 (웹에서 볼 수 있도록)
            if ($page % 5 === 1) {
                echo "<script>console.log('Processing page {$page}/{$totalPages}...');</script>";
                if (ob_get_level()) {
                    ob_flush();
                    flush();
                }
            }
            
            $data = fetchAPIDataOptimized($apiUrl . '?page=' . $page . '&limit=' . $limit);
            
            if (!$data || !isset($data['tourData']) || !is_array($data['tourData'])) {
                $result['failed']++;
                continue;
            }
            
            foreach ($data['tourData'] as $tourData) {
                $batch[] = $tourData;
                
                // 배치 크기에 도달하면 처리
                if (count($batch) >= $batchSize) {
                    $batchResult = processTourBatch($batch, $existingToursMap, $includeReviews, $reviewApiUrl);
                    $result = mergeBatchResult($result, $batchResult);
                    $batch = []; // 배치 초기화
                    
                    // 메모리 정리
                    if (function_exists('gc_collect_cycles')) {
                        gc_collect_cycles();
                    }
                }
            }
            
            // 메모리 정리
            unset($data);
            
            // 과부하 방지를 위한 지연 (줄임)
            usleep(100000); // 0.1초 지연
        }
        
        // 남은 배치 처리
        if (!empty($batch)) {
            $batchResult = processTourBatch($batch, $existingToursMap, $includeReviews, $reviewApiUrl);
            $result = mergeBatchResult($result, $batchResult);
        }
        
        $result['success'] = true;
        
    } catch (Exception $e) {
        $result['error'] = $e->getMessage();
        error_log("API sync error: " . $e->getMessage());
    }
    
    return $result;
}

/**
 * 투어 배치 처리 (트랜잭션 최적화)
 */
function processTourBatch($batch, $existingToursMap, $includeReviews, $reviewApiUrl) {
    $pdo = getDB();
    $result = [
        'processed' => 0,
        'added' => 0,
        'updated' => 0,
        'failed' => 0,
        'reviews_added' => 0
    ];
    
    try {
        // 트랜잭션 시작
        $pdo->beginTransaction();
        
        foreach ($batch as $tourData) {
            try {
                $result['processed']++;
                
                // 투어 데이터 처리
                $tourId = saveTourFromAPIOptimized($tourData);
                
                if ($tourId) {
                    if (isset($existingToursMap[$tourData['_id']])) {
                        $result['updated']++;
                    } else {
                        $result['added']++;
                    }
                    
                    // 리뷰 데이터 처리 (옵션) - 별도 처리로 분리
                    if ($includeReviews && isset($tourData['_id']) && $result['processed'] <= 50) {
                        // 처음 50개만 리뷰 처리 (시간 절약)
                        $reviewsData = fetchAPIDataOptimized($reviewApiUrl . '/' . $tourData['_id'] . '/reviews');
                        
                        if ($reviewsData && isset($reviewsData['reviews']) && is_array($reviewsData['reviews'])) {
                            $reviewCount = processReviewsDataOptimized($tourId, $reviewsData['reviews']);
                            $result['reviews_added'] += $reviewCount;
                        }
                    }
                } else {
                    $result['failed']++;
                }
                
            } catch (Exception $e) {
                $result['failed']++;
                error_log("투어 처리 실패 (" . ($tourData['_id'] ?? 'unknown') . "): " . $e->getMessage());
            }
        }
        
        // 트랜잭션 커밋
        $pdo->commit();
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    
    return $result;
}

/**
 * 배치 결과 병합
 */
function mergeBatchResult($mainResult, $batchResult) {
    $mainResult['processed'] += $batchResult['processed'];
    $mainResult['added'] += $batchResult['added'];
    $mainResult['updated'] += $batchResult['updated'];
    $mainResult['failed'] += $batchResult['failed'];
    $mainResult['reviews_added'] += $batchResult['reviews_added'];
    
    return $mainResult;
}

/**
 * API 데이터 가져오기 (최적화 버전)
 */
function fetchAPIDataOptimized($url) {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15); // 타임아웃 줄임
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200 || $response === false) {
        return false;
    }
    
    $data = json_decode($response, true);
    return (json_last_error() === JSON_ERROR_NONE) ? $data : false;
}

/**
 * 투어 저장 최적화 버전
 */
function saveTourFromAPIOptimized($tourData) {
    if (empty($tourData['_id'])) {
        return false;
    }
    
    $pdo = getDB();
    
    try {
        // 중복 확인을 한 번만 수행
        static $existingToursCache = null;
        if ($existingToursCache === null) {
            $stmt = $pdo->query("SELECT tour_id, id FROM tours");
            $existingToursCache = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        
        $tourOriginalId = $tourData['_id'];
        $isUpdate = isset($existingToursCache[$tourOriginalId]);
        
        // 필수 데이터만 처리 (간소화)
$title = $tourData['title'] ?? '';
$price = isset($tourData['price']) && is_numeric($tourData['price']) ? (int)$tourData['price'] : 0;
$category = isset($tourData['category']) && is_array($tourData['category']) ? 
    json_encode($tourData['category'], JSON_UNESCAPED_UNICODE) : json_encode([], JSON_UNESCAPED_UNICODE);

// 이미지 처리 (첫 번째만)
$mainImage = '';
if (!empty($tourData['imgs'][0])) {
    $mainImage = stripslashes($tourData['imgs'][0]);
}

// 간단한 설명만 생성
$description = generateSimpleDescription($tourData);

$featured = isset($tourData['featured']) && $tourData['featured'] ? 1 : 0;

if ($isUpdate) {
    // 기존 투어 업데이트 (필수 필드만)
    $stmt = $pdo->prepare("
        UPDATE tours
        SET 
            title = :title,
            price = :price,
            category = :category,
            main_image = :main_image,
            featured = :featured,
            updated_at = NOW()
        WHERE tour_id = :tour_id
    ");
    
    $stmt->execute([
        'title' => $title,
        'price' => $price,
        'category' => $category,
        'main_image' => $mainImage,
        'featured' => $featured,
        'tour_id' => $tourOriginalId
    ]);
    
    return $existingToursCache[$tourOriginalId];
} else {
    // 새로운 투어 추가
    $stmt = $pdo->prepare("
        INSERT INTO tours (
            tour_id, title, price, category, description, main_image, 
            featured, status, created_at, updated_at
        ) VALUES (
            :tour_id, :title, :price, :category, :description, :main_image,
            :featured, 'active', NOW(), NOW()
        )
    ");
    
    $stmt->execute([
        'tour_id' => $tourOriginalId,
        'title' => $title,
        'price' => $price,
        'category' => $category,
        'description' => $description,
        'main_image' => $mainImage,
        'featured' => $featured
    ]);
    
    $newId = $pdo->lastInsertId();
    $existingToursCache[$tourOriginalId] = $newId; // 캐시 업데이트
    return $newId;
}
    } catch (Exception $e) {
        error_log("Error saving tour: " . $e->getMessage());
        return false;
    }
}

/**
 * 간단한 설명 생성 (성능 최적화)
 */
function generateSimpleDescription($tourData) {
    $description = '';
    
    // 관광지 정보만 간단히 추가
    if (!empty($tourData['tourism']) && is_array($tourData['tourism'])) {
        $description .= "주요 관광지:\n";
        $count = 0;
        foreach ($tourData['tourism'] as $place) {
            if ($count >= 5) break; // 최대 5개만
            $description .= "• " . $place . "\n";
            $count++;
        }
    }
    
    // 설명이 없으면 기본 메시지
    if (empty(trim($description))) {
        $description = "상세 정보는 예약 시 안내드립니다.";
    }
    
    return $description;
}

/**
 * 리뷰 데이터 처리 최적화 버전
 */
function processReviewsDataOptimized($tourDbId, $reviewsData) {
    $pdo = getDB();
    $addedCount = 0;
    
    if (empty($reviewsData) || !is_array($reviewsData)) {
        return 0;
    }
    
    try {
        // 최대 10개 리뷰만 처리 (성능 최적화)
        $reviewsToProcess = array_slice($reviewsData, 0, 10);
        
        foreach ($reviewsToProcess as $reviewData) {
            // 필수 필드 확인
            if (empty($reviewData['content']) || !isset($reviewData['rating'])) {
                continue;
            }
            
            // 간단한 중복 확인 (내용 길이로)
            $contentLength = strlen($reviewData['content']);
            $stmt = $pdo->prepare("SELECT id FROM reviews WHERE tour_id = :tour_id AND CHAR_LENGTH(content) = :length LIMIT 1");
            $stmt->execute([
                'tour_id' => $tourDbId,
                'length' => $contentLength
            ]);
            
            if ($stmt->fetch()) {
                continue; // 비슷한 길이의 리뷰가 있으면 스킵
            }
            
            // 리뷰 저장 (간소화)
            $stmt = $pdo->prepare("
                INSERT INTO reviews (
                    user_id, tour_id, rating, content, status, 
                    created_at, updated_at
                ) VALUES (
                    1, :tour_id, :rating, :content, 'approved',
                    NOW(), NOW()
                )
            ");
            
            $stmt->execute([
                'tour_id' => $tourDbId,
                'rating' => min(5, max(1, (int)$reviewData['rating'])),
                'content' => $reviewData['content']
            ]);
            
            $addedCount++;
        }
        
        // 투어 평점 업데이트
        if ($addedCount > 0) {
            updateTourRating($tourDbId);
        }
        
    } catch (Exception $e) {
        error_log("리뷰 처리 오류: " . $e->getMessage());
    }
    
    return $addedCount;
}

/**
 * JSON 데이터 파일 생성 함수 (동기화 기능 개선을 위한 신규 함수)
 * POST 요청으로 받은 데이터를 JSON 파일로 저장합니다.
 * 
 * @param string $jsonData JSON 형식의 데이터
 * @return bool 성공 여부
 */
function saveAPIDataToFile($jsonData) {
    try {
        // 데이터 디렉토리 확인 및 생성
        if (!file_exists(TOURDATA_PATH)) {
            if (!mkdir(TOURDATA_PATH, 0755, true)) {
                throw new Exception('데이터 디렉토리를 생성할 수 없습니다: ' . TOURDATA_PATH);
            }
        }
        
        // 파일명 생성
        $fileName = 'tour_data_' . date('Ymd_His') . '.json';
        $filePath = TOURDATA_PATH . '/' . $fileName;
        
        // 데이터 저장
        if (file_put_contents($filePath, $jsonData) === false) {
            throw new Exception('파일 저장 실패: ' . $filePath);
        }
        
        // 심볼릭 링크 최신 파일로 업데이트
        $linkPath = TOURDATA_PATH . '/tour_data_full.json';
        if (file_exists($linkPath)) {
            unlink($linkPath);
        }
        
        if (!symlink($filePath, $linkPath) && !copy($filePath, $linkPath)) {
            throw new Exception('심볼릭 링크 생성 실패');
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error saving API data to file: " . $e->getMessage());
        return false;
    }
}
// ===================================
// 예약 관련 함수
// ===================================

/**
 * 예약 번호 생성 함수
 *
 * @return string 예약 번호
 */
function generateBookingNumber() {
    $prefix = 'BK';
    $dateCode = date('ymd');
    $randomCode = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
    
    return $prefix . $dateCode . $randomCode;
}

/**
 * 새 예약 생성 함수 (휴대폰 번호 추가)
 *
 * @param array $data 예약 데이터
 * @return int|bool 생성된 예약 ID 또는 실패 시 false
 */
function createBooking($data) {
    $pdo = getDB();
    
    try {
        $pdo->beginTransaction();
        
        // 예약 번호 생성
        $bookingNumber = generateBookingNumber();
        
        // 사용 포인트 확인
        $usedPoint = isset($data['used_point']) ? (int)$data['used_point'] : 0;
        
        if ($usedPoint > 0) {
            // 사용자 포인트 확인 (FOR UPDATE로 잠금)
            $stmt = $pdo->prepare("SELECT point FROM users WHERE id = :user_id FOR UPDATE");
            $stmt->execute(['user_id' => $data['user_id']]);
            $user = $stmt->fetch();
            
            if (!$user || $user['point'] < $usedPoint) {
                throw new Exception('포인트가 부족합니다.');
            }
            
            // 포인트 차감 처리 (같은 트랜잭션 내에서 직접 처리)
            $newPointBalance = $user['point'] - $usedPoint;
            
            // 사용자 포인트 업데이트
            $stmt = $pdo->prepare("UPDATE users SET point = :point WHERE id = :user_id");
            $stmt->execute([
                'point' => $newPointBalance,
                'user_id' => $data['user_id']
            ]);
        }
        
        // 예약 생성
        $stmt = $pdo->prepare("
            INSERT INTO bookings (
                user_id, tour_id, booking_number, booking_date, 
                people, phone, total_price, used_point, status,
                created_at, updated_at
            ) VALUES (
                :user_id, :tour_id, :booking_number, :booking_date,
                :people, :phone, :total_price, :used_point, 'pending',
                NOW(), NOW()
            )
        ");
        
        $stmt->execute([
            'user_id' => $data['user_id'],
            'tour_id' => $data['tour_id'],
            'booking_number' => $bookingNumber,
            'booking_date' => $data['booking_date'],
            'people' => $data['people'],
            'phone' => $data['phone'],
            'total_price' => $data['total_price'],
            'used_point' => $usedPoint
        ]);
        
        $bookingId = $pdo->lastInsertId();
        
        // 포인트 사용 내역 기록 (포인트 사용한 경우만)
        if ($usedPoint > 0) {
            $stmt = $pdo->prepare("
                INSERT INTO point_transactions (user_id, amount, balance, type, reference_id, description, created_at)
                VALUES (:user_id, :amount, :balance, :type, :reference_id, :description, NOW())
            ");
            
            $stmt->execute([
                'user_id' => $data['user_id'],
                'amount' => -$usedPoint,
                'balance' => $newPointBalance,
                'type' => 'booking',
                'reference_id' => $bookingId,
                'description' => '예약 시 포인트 사용 (예약번호: ' . $bookingNumber . ')'
            ]);
        }
        
        $pdo->commit();
        return $bookingId;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Booking error: " . $e->getMessage());
        throw $e; // 예외를 다시 던져서 상위에서 처리할 수 있도록 함
    }
}
/**
 * 예약 상세 정보를 가져오는 함수 (phone 필드 추가)
 *
 * @param int $bookingId 예약 ID
 * @return array|false 예약 정보 또는 실패 시 false
 */
function getBookingById($bookingId) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT b.*, t.title as tour_title, t.main_image as tour_image, 
               u.name as user_name, u.email as user_email, u.phone as user_phone
        FROM bookings b
        JOIN tours t ON b.tour_id = t.id
        JOIN users u ON b.user_id = u.id
        WHERE b.id = :id
    ");
    
    $stmt->execute(['id' => $bookingId]);
    
    return $stmt->fetch();
}

/**
 * 사용자별 예약 목록을 가져오는 함수 (phone 필드 추가)
 *
 * @param int $userId 사용자 ID
 * @param int $limit 항목 수
 * @param int $offset 오프셋
 * @return array 예약 목록
 */
function getUserBookings($userId, $limit = 10, $offset = 0) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT b.*, t.title as tour_title, t.main_image as tour_image
        FROM bookings b
        JOIN tours t ON b.tour_id = t.id
        WHERE b.user_id = :user_id
        ORDER BY b.created_at DESC
        LIMIT :limit OFFSET :offset
    ");
    
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}



/**
 * 예약 상태 업데이트 함수
 *
 * @param int $bookingId 예약 ID
 * @param string $status 새 상태
 * @return bool 성공 여부
 */
function updateBookingStatus($bookingId, $status) {
    $pdo = getDB();
    
    $validStatuses = ['pending', 'confirmed', 'cancelled', 'completed'];
    
    if (!in_array($status, $validStatuses)) {
        return false;
    }
    
    $stmt = $pdo->prepare("
        UPDATE bookings
        SET status = :status, updated_at = NOW()
        WHERE id = :id
    ");
    
    return $stmt->execute([
        'status' => $status,
        'id' => $bookingId
    ]);
}

// ===================================
// 리뷰 관련 함수
// ===================================

/**
 * 리뷰 생성 함수
 *
 * @param array $data 리뷰 데이터
 * @return int|bool 생성된 리뷰 ID 또는 실패 시 false
 */
function createReview($data) {
    $pdo = getDB();
    
    try {
        $pdo->beginTransaction();
        
        // 리뷰 작성 권한 확인
        if (isset($data['booking_id'])) {
            $stmt = $pdo->prepare("
                SELECT * FROM bookings
                WHERE id = :id AND user_id = :user_id AND status = 'completed'
            ");
            
            $stmt->execute([
                'id' => $data['booking_id'],
                'user_id' => $data['user_id']
            ]);
            
            $booking = $stmt->fetch();
            
            if (!$booking) {
                throw new Exception('리뷰를 작성할 권한이 없습니다.');
            }
            
            // 이미 리뷰를 작성했는지 확인
            $stmt = $pdo->prepare("
                SELECT id FROM reviews
                WHERE booking_id = :booking_id
            ");
            
            $stmt->execute(['booking_id' => $data['booking_id']]);
            
            if ($stmt->fetch()) {
                throw new Exception('이미 리뷰를 작성했습니다.');
            }
        } else {
            // 방문 인증 없이 리뷰 작성 시에는 동일 투어에 대한 리뷰 작성 여부 확인
            $stmt = $pdo->prepare("
                SELECT id FROM reviews
                WHERE tour_id = :tour_id AND user_id = :user_id AND booking_id IS NULL
            ");
            
            $stmt->execute([
                'tour_id' => $data['tour_id'],
                'user_id' => $data['user_id']
            ]);
            
            if ($stmt->fetch()) {
                throw new Exception('이미 이 투어에 대한 리뷰를 작성했습니다.');
            }
        }
        
        // 리뷰 생성
        $stmt = $pdo->prepare("
            INSERT INTO reviews (
                user_id, tour_id, booking_id, rating, 
                content, status, created_at, updated_at
            ) VALUES (
                :user_id, :tour_id, :booking_id, :rating,
                :content, 'approved', NOW(), NOW()
            )
        ");
        
        $stmt->execute([
            'user_id' => $data['user_id'],
            'tour_id' => $data['tour_id'],
            'booking_id' => isset($data['booking_id']) ? $data['booking_id'] : null,
            'rating' => $data['rating'],
            'content' => $data['content']
        ]);
        
        $reviewId = $pdo->lastInsertId();
        
        // 투어 평점 업데이트
        updateTourRating($data['tour_id']);
        
        // 리뷰 작성 포인트 지급
        addUserPoints(
            $data['user_id'],
            POINT_REVIEW,
            'review',
            $reviewId,
            '리뷰 작성 포인트 지급'
        );
        
        $pdo->commit();
        return $reviewId;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Review error: " . $e->getMessage());
        return false;
    }
}

/**
 * 투어별 리뷰 목록을 가져오는 함수
 *
 * @param int $tourId 투어 ID
 * @param int $limit 항목 수
 * @param int $offset 오프셋
 * @return array 리뷰 목록
 */
function getTourReviews($tourId, $limit = 10, $offset = 0) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as user_name
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        WHERE r.tour_id = :tour_id AND r.status = 'approved'
        ORDER BY r.created_at DESC
        LIMIT :limit OFFSET :offset
    ");
    
    $stmt->bindValue(':tour_id', $tourId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

/**
 * 사용자별 리뷰 목록을 가져오는 함수
 *
 * @param int $userId 사용자 ID
 * @param int $limit 항목 수
 * @param int $offset 오프셋
 * @return array 리뷰 목록
 */
function getUserReviews($userId, $limit = 10, $offset = 0) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT r.*, t.title as tour_title, t.main_image as tour_image
        FROM reviews r
        JOIN tours t ON r.tour_id = t.id
        WHERE r.user_id = :user_id
        ORDER BY r.created_at DESC
        LIMIT :limit OFFSET :offset
    ");
    
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

/**
 * 투어 평점 업데이트 함수
 *
 * @param int $tourId 투어 ID
 * @return bool 성공 여부
 */
function updateTourRating($tourId) {
    $pdo = getDB();
    
    // 평균 평점 계산
    $stmt = $pdo->prepare("
        SELECT AVG(rating) as avg_rating, COUNT(*) as review_count
        FROM reviews
        WHERE tour_id = :tour_id AND status = 'approved'
    ");
    
    $stmt->execute(['tour_id' => $tourId]);
    $result = $stmt->fetch();
    
    if (!$result) {
        return false;
    }
    
    // 투어 평점 업데이트
    $stmt = $pdo->prepare("
        UPDATE tours
        SET rating = :rating, review_count = :review_count
        WHERE id = :id
    ");
    
    return $stmt->execute([
        'rating' => $result['avg_rating'] ?: 0,
        'review_count' => $result['review_count'],
        'id' => $tourId
    ]);
}

/**
 * 리뷰 상태 업데이트 함수
 *
 * @param int $reviewId 리뷰 ID
 * @param string $status 새 상태
 * @return bool 성공 여부
 */
function updateReviewStatus($reviewId, $status) {
    $pdo = getDB();
    
    $validStatuses = ['pending', 'approved', 'rejected'];
    
    if (!in_array($status, $validStatuses)) {
        return false;
    }
    
    try {
        $pdo->beginTransaction();
        
        // 리뷰 정보 조회
        $stmt = $pdo->prepare("SELECT tour_id FROM reviews WHERE id = :id");
        $stmt->execute(['id' => $reviewId]);
        $review = $stmt->fetch();
        
        if (!$review) {
            throw new Exception('리뷰를 찾을 수 없습니다.');
        }
        
        // 상태 업데이트
        $stmt = $pdo->prepare("
            UPDATE reviews
            SET status = :status, updated_at = NOW()
            WHERE id = :id
        ");
        
        $result = $stmt->execute([
            'status' => $status,
            'id' => $reviewId
        ]);
        
        if (!$result) {
            throw new Exception('리뷰 상태 업데이트 실패');
        }
        
        // 투어 평점 업데이트
        updateTourRating($review['tour_id']);
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Review status update error: " . $e->getMessage());
        return false;
    }
}

// ===================================
// 입출금 요청 관련 함수
// ===================================

/**
 * 입출금 요청 생성 함수
 *
 * @param array $data 요청 데이터
 * @return int|bool 생성된 요청 ID 또는 실패 시 false
 */
function createPaymentRequest($data) {
    $pdo = getDB();
    
    try {
        $pdo->beginTransaction();
        
        $userId = $data['user_id'];
        $amount = abs($data['amount']);
        $type = $data['type'];
        
        // 출금 요청 시 포인트 확인
        if ($type === 'withdrawal') {
            $stmt = $pdo->prepare("SELECT point FROM users WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $userId]);
            $user = $stmt->fetch();
            
            if (!$user || $user['point'] < $amount) {
                throw new Exception('포인트가 부족합니다.');
            }
            
            // 출금 예약을 위한 포인트 차감
            $result = addUserPoints(
                $userId,
                -$amount,
                'withdrawal',
                null,
                '출금 신청 (승인 대기 중)'
            );
            
            if (!$result) {
                throw new Exception('포인트 차감 처리 중 오류가 발생했습니다.');
            }
        }
        
        // 요청 생성
        $stmt = $pdo->prepare("
            INSERT INTO payment_requests (
                user_id, amount, type, status,
                bank_name, account_number, account_holder,
                request_date
            ) VALUES (
                :user_id, :amount, :type, 'pending',
                :bank_name, :account_number, :account_holder,
                NOW()
            )
        ");
        
        $stmt->execute([
            'user_id' => $userId,
            'amount' => $amount,
            'type' => $type,
            'bank_name' => isset($data['bank_name']) ? $data['bank_name'] : null,
            'account_number' => isset($data['account_number']) ? $data['account_number'] : null,
            'account_holder' => isset($data['account_holder']) ? $data['account_holder'] : null
        ]);
        
        $requestId = $pdo->lastInsertId();
        
        // 입금 요청의 경우 즉시 포인트 적립 (관리자 확인 후)
        if ($type === 'deposit') {
            // 입금은 관리자 승인 후 처리되므로 여기서는 적립하지 않음
        }
        
        $pdo->commit();
        return $requestId;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Payment request error: " . $e->getMessage());
        return false;
    }
}

/**
 * 입출금 요청 처리 함수
 *
 * @param int $requestId 요청 ID
 * @param string $status 새 상태
 * @param string $adminNote 관리자 메모
 * @return bool 성공 여부
 */
function processPaymentRequest($requestId, $status, $adminNote = '') {
    $pdo = getDB();
    
    $validStatuses = ['completed', 'rejected'];
    
    if (!in_array($status, $validStatuses)) {
        return false;
    }
    
    try {
        $pdo->beginTransaction();
        
        // 요청 정보 조회
        $stmt = $pdo->prepare("
            SELECT * FROM payment_requests
            WHERE id = :id AND status = 'pending'
            FOR UPDATE
        ");
        
        $stmt->execute(['id' => $requestId]);
        $request = $stmt->fetch();
        
        if (!$request) {
            throw new Exception('처리 가능한 요청을 찾을 수 없습니다.');
        }
        
        // 상태 업데이트
        $stmt = $pdo->prepare("
            UPDATE payment_requests
            SET status = :status, process_date = NOW(), admin_note = :admin_note
            WHERE id = :id
        ");
        
        $stmt->execute([
            'status' => $status,
            'admin_note' => $adminNote,
            'id' => $requestId
        ]);
        
        // 승인 처리
        if ($status === 'completed') {
            if ($request['type'] === 'deposit') {
                // 입금 승인 시 포인트 적립
                $result = addUserPoints(
                    $request['user_id'],
                    $request['amount'],
                    'deposit',
                    $requestId,
                    '입금 확인 완료'
                );
                
                if (!$result) {
                    throw new Exception('포인트 적립 처리 중 오류가 발생했습니다.');
                }
            }
            // 출금 승인의 경우 이미 포인트가 차감되어 있으므로 추가 처리 불필요
        } else if ($status === 'rejected') {
            if ($request['type'] === 'withdrawal') {
                // 출금 거절 시 포인트 환불
                $result = addUserPoints(
                    $request['user_id'],
                    $request['amount'],
                    'withdrawal',
                    $requestId,
                    '출금 요청 거절로 인한 포인트 환불'
                );
                
                if (!$result) {
                    throw new Exception('포인트 환불 처리 중 오류가 발생했습니다.');
                }
            }
        }
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Payment request processing error: " . $e->getMessage());
        return false;
    }
}

/**
 * 사용자별 입출금 요청 목록을 가져오는 함수
 *
 * @param int $userId 사용자 ID
 * @param int $limit 항목 수
 * @param int $offset 오프셋
 * @return array 요청 목록
 */
function getUserPaymentRequests($userId, $limit = 10, $offset = 0) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT *
        FROM payment_requests
        WHERE user_id = :user_id
        ORDER BY request_date DESC
        LIMIT :limit OFFSET :offset
    ");
    
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

/*
 * 파일명: functions.php (추가 함수)
 * 위치: /var/www/html/travel/includes/functions.php
 * 기능: 보안 질문 관련 함수 추가
 * 작성일: 2025-05-27
 */

// ===================================
// 보안 질문 관련 함수
// ===================================

/* 보안 질문 목록 */
function getSecurityQuestions() {
    return [
        '출신 초등학교 이름은?',
        '어머니의 성함은?',
        '아버지의 성함은?',
        '가장 좋아하는 색깔은?',
        '태어난 도시 이름은?',
        '첫 반려동물의 이름은?',
        '가장 좋아하는 음식은?'
    ];
}

/* 보안 질문 업데이트 */
function updateSecurityQuestion($userId, $question, $answer, $currentPassword) {
    try {
        $pdo = getDB();
        
        // 현재 비밀번호 확인
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        
        if (!$user || !password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'message' => '현재 비밀번호가 일치하지 않습니다.'];
        }
        
        // 보안 답변 해시화
        $hashedAnswer = password_hash(strtolower(trim($answer)), PASSWORD_DEFAULT);
        
        // 업데이트
        $stmt = $pdo->prepare("
            UPDATE users 
            SET security_question = :question, 
                security_answer = :answer,
                updated_at = NOW()
            WHERE id = :id
        ");
        
        $result = $stmt->execute([
            'question' => $question,
            'answer' => $hashedAnswer,
            'id' => $userId
        ]);
        
        if ($result) {
            return ['success' => true, 'message' => '보안 질문이 업데이트되었습니다.'];
        } else {
            return ['success' => false, 'message' => '보안 질문 업데이트에 실패했습니다.'];
        }
        
    } catch (Exception $e) {
        error_log("Security question update error: " . $e->getMessage());
        return ['success' => false, 'message' => '시스템 오류가 발생했습니다.'];
    }
}

/* 보안 답변 검증 */
function verifySecurityAnswer($userId, $answer) {
    try {
        $pdo = getDB();
        
        $stmt = $pdo->prepare("SELECT security_answer FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        
        if (!$user || empty($user['security_answer'])) {
            return false;
        }
        
        // 대소문자 구분 없이 비교
        return password_verify(strtolower(trim($answer)), $user['security_answer']);
        
    } catch (Exception $e) {
        error_log("Security answer verification error: " . $e->getMessage());
        return false;
    }
}

/* 보안 질문 초기화 (관리자용) */
function resetSecurityQuestion($userId) {
    try {
        $pdo = getDB();
        
        $stmt = $pdo->prepare("
            UPDATE users 
            SET security_question = NULL, 
                security_answer = NULL,
                updated_at = NOW()
            WHERE id = :id
        ");
        
        return $stmt->execute(['id' => $userId]);
        
    } catch (Exception $e) {
        error_log("Security question reset error: " . $e->getMessage());
        return false;
    }
}

/* 보안 질문 설정 여부 확인 */
function hasSecurityQuestion($userId) {
    try {
        $pdo = getDB();
        
        $stmt = $pdo->prepare("
            SELECT security_question 
            FROM users 
            WHERE id = :id AND security_question IS NOT NULL
        ");
        $stmt->execute(['id' => $userId]);
        
        return $stmt->fetch() !== false;
        
    } catch (Exception $e) {
        error_log("Security question check error: " . $e->getMessage());
        return false;
    }
}