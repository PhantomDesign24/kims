<?php
/*
 * 파일명: tour.php
 * 위치: /var/www/html/travel/tour.php
 * 기능: 투어 상세 페이지
 * 작성일: 2025-05-21
 * 수정일: 2025-06-11
 */

require_once(__DIR__ . '/includes/config.php');
require_once(__DIR__ . '/includes/functions.php');
require_once(__DIR__ . '/auto_login.php');

// ===================================
// 검색 및 정렬 파라미터 처리
// ===================================

/* 검색 파라미터 확인 */
$destination = isset($_GET['destination']) ? $_GET['destination'] : '';
$region = isset($_GET['region']) ? $_GET['region'] : '';

/* 정렬 파라미터 처리 */
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'rating_high';

// 정렬 옵션 매핑
$sortOptions = [
    'rating_high' => 'rating DESC',
    'rating_low' => 'rating ASC',
    'price_high' => 'price DESC',
    'price_low' => 'price ASC',
    'newest' => 'created_at DESC',
    'oldest' => 'created_at ASC',
    'title_asc' => 'title ASC',
    'title_desc' => 'title DESC',
    'popular' => 'review_count DESC',
    'review' => 'review_count DESC',  // review 파라미터도 추가
    'review_count' => 'review_count DESC'
];

// 기본값 설정
$orderBy = isset($sortOptions[$sort]) ? $sortOptions[$sort] : 'rating DESC';

/* 필터 파라미터 처리 */
$filters = [];

// 목적지 필터
if (!empty($destination)) {
    $filters['destination'] = $destination;
}

// 지역 필터
if (!empty($region)) {
    $filters['region'] = $region;
}

// 카테고리 필터
if (isset($_GET['category']) && !empty($_GET['category'])) {
    $filters['category'] = $_GET['category'];
}

// 가격 필터
if (isset($_GET['min_price']) && $_GET['min_price'] !== '') {
    $filters['min_price'] = (int)$_GET['min_price'];
}

if (isset($_GET['max_price']) && $_GET['max_price'] !== '') {
    $filters['max_price'] = (int)$_GET['max_price'];
}

// 가격 범위 파라미터 처리 (price=10000-50000 형식)
if (isset($_GET['price']) && !empty($_GET['price'])) {
    if (strpos($_GET['price'], '-') !== false) {
        list($min, $max) = explode('-', $_GET['price']);
        if (is_numeric($min)) {
            $filters['min_price'] = (int)$min;
        }
        if (is_numeric($max)) {
            $filters['max_price'] = (int)$max;
        }
    }
}

// 평점 필터
if (isset($_GET['rating']) && $_GET['rating'] !== '') {
    $filters['min_rating'] = (float)$_GET['rating'];
}

// 추천 상품 필터
if (isset($_GET['featured']) && $_GET['featured'] == '1') {
    $filters['featured'] = 1;
}

// 검색어 필터
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $filters['search'] = $_GET['search'];
}

/* 페이지 번호 설정 */
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$itemsPerPage = 12;
$offset = ($page - 1) * $itemsPerPage;

/* 투어 목록 가져오기 - orderBy 파라미터 추가 */
$tours = getFilteredTours($filters, $itemsPerPage, $offset, $orderBy);
$totalTours = getTotalFilteredTours($filters);
$totalPages = ceil($totalTours / $itemsPerPage);

// destination 또는 region 파라미터가 있는 경우 (투어 목록 표시)
if (!empty($destination) || !empty($region) || !empty($filters)) {
    // 목록 페이지 템플릿 포함
    include(__DIR__ . '/templates/tour_list.php');
    exit;
}

// ===================================
// 투어 상세 페이지 처리
// ===================================

// 투어 ID 확인
$tourId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($tourId <= 0) {
    setFlashMessage('error', '잘못된 접근입니다.');
    redirect('index.php');
    exit;
}

// 데이터베이스 연결
$pdo = getDB();

// 투어 정보 조회
$sql = "
    SELECT *
    FROM tours
    WHERE id = :id AND status = 'active'
";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $tourId, PDO::PARAM_INT);
$stmt->execute();

$tour = $stmt->fetch();

// 투어가 존재하지 않는 경우
if (!$tour) {
    setFlashMessage('error', '해당 투어 상품을 찾을 수 없습니다.');
    redirect('index.php');
    exit;
}

// 투어 이미지 배열 변환
$tourImages = json_decode($tour['images'], true);
if (!is_array($tourImages)) {
    $tourImages = [];
}

// 투어 카테고리 배열 변환
$tourCategories = json_decode($tour['category'], true);
if (!is_array($tourCategories)) {
    $tourCategories = [];
}

// 리뷰 조회
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$reviewsPerPage = 5; // 페이지당 리뷰 수
$reviewOffset = ($page - 1) * $reviewsPerPage;

$reviewSql = "
    SELECT r.*, u.name as user_name
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.tour_id = :tour_id AND r.status = 'approved'
    ORDER BY r.created_at DESC
    LIMIT :limit OFFSET :offset
";

$reviewStmt = $pdo->prepare($reviewSql);
$reviewStmt->bindValue(':tour_id', $tourId, PDO::PARAM_INT);
$reviewStmt->bindValue(':limit', $reviewsPerPage, PDO::PARAM_INT);
$reviewStmt->bindValue(':offset', $reviewOffset, PDO::PARAM_INT);
$reviewStmt->execute();

$reviews = $reviewStmt->fetchAll();

// 총 리뷰 수 조회
$reviewCountSql = "
    SELECT COUNT(*)
    FROM reviews
    WHERE tour_id = :tour_id AND status = 'approved'
";

$reviewCountStmt = $pdo->prepare($reviewCountSql);
$reviewCountStmt->bindValue(':tour_id', $tourId, PDO::PARAM_INT);
$reviewCountStmt->execute();

$totalReviews = $reviewCountStmt->fetchColumn();
$totalReviewPages = ceil($totalReviews / $reviewsPerPage);

// 관련 투어 상품 조회
$relatedSql = "
    SELECT *
    FROM tours
    WHERE id != :id AND status = 'active'
";

// 카테고리가 있으면 동일 카테고리 상품 우선 조회
if (!empty($tourCategories)) {
    $categoryClauses = [];
    $categoryParams = [];
    
    foreach ($tourCategories as $index => $category) {
        $paramName = "category_{$index}";
        $categoryClauses[] = "JSON_CONTAINS(category, :{$paramName}, '$')";
        $categoryParams[$paramName] = json_encode($category);
    }
    
    $relatedSql .= " AND (" . implode(" OR ", $categoryClauses) . ")";
    $relatedSql .= " ORDER BY RAND() LIMIT 4";
    
    $relatedStmt = $pdo->prepare($relatedSql);
    $relatedStmt->bindValue(':id', $tourId, PDO::PARAM_INT);
    
    foreach ($categoryParams as $key => $value) {
        $relatedStmt->bindValue($key, $value);
    }
} else {
    // 카테고리가 없으면 랜덤으로 조회
    $relatedSql .= " ORDER BY RAND() LIMIT 4";
    
    $relatedStmt = $pdo->prepare($relatedSql);
    $relatedStmt->bindValue(':id', $tourId, PDO::PARAM_INT);
}

$relatedStmt->execute();
$relatedTours = $relatedStmt->fetchAll();

// 현재 로그인한 사용자 정보
$user = getCurrentUser();

/* 예약 처리 로직 - 연락처 검증 제거 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'booking') {
    // 로그인 확인
    if (!isLoggedIn()) {
        setFlashMessage('error', '예약하려면 로그인이 필요합니다.');
        redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
    
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 입력값 검증
        $bookingDate = isset($_POST['booking_date']) ? trim($_POST['booking_date']) : '';
        $people = isset($_POST['people']) ? (int)$_POST['people'] : 0;
        $usePoint = isset($_POST['use_point']) && $_POST['use_point'] === 'on';
        $pointAmount = isset($_POST['point_amount']) ? (int)$_POST['point_amount'] : 0;
        
        if (empty($bookingDate)) {
            throw new Exception('여행 날짜를 선택해주세요.');
        }
        
        // 날짜 형식 검증 및 미래 날짜 확인
        $bookingTimestamp = strtotime($bookingDate);
        if (!$bookingTimestamp) {
            throw new Exception('올바른 날짜 형식이 아닙니다.');
        }
        
        if ($bookingTimestamp < strtotime('today')) {
            throw new Exception('과거 날짜는 선택할 수 없습니다.');
        }
        
        if ($people <= 0) {
            throw new Exception('인원 수를 선택해주세요.');
        }
        
        // 총 가격 계산 - 모든 상품 인원수와 관계없이 고정 가격
        $totalPrice = $tour['price'];
        
        // 포인트 사용 검증
        if ($usePoint && $pointAmount > 0) {
            if ($pointAmount > $user['point']) {
                throw new Exception('포인트가 부족합니다.');
            }
            
            if ($pointAmount > $totalPrice) {
                throw new Exception('포인트는 총 가격을 초과하여 사용할 수 없습니다.');
            }
            
            $totalPrice -= $pointAmount;
        } else {
            $pointAmount = 0;
        }
        
        // 예약 생성
        $bookingData = [
            'user_id' => $user['id'],
            'tour_id' => $tourId,
            'booking_date' => $bookingDate,
            'people' => $people,
            'total_price' => $totalPrice,
            'used_point' => $pointAmount
        ];
        
        $bookingId = createBooking($bookingData);
        
        if (!$bookingId) {
            throw new Exception('예약 처리 중 오류가 발생했습니다.');
        }
        
        setFlashMessage('success', '예약이 완료되었습니다. 마이페이지에서 예약 내역을 확인하세요.');
        redirect('booking_detail.php?id=' . $bookingId);
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
    }
}

// 리뷰 작성 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'review') {
    // 로그인 확인
    if (!isLoggedIn()) {
        setFlashMessage('error', '리뷰를 작성하려면 로그인이 필요합니다.');
        redirect(SITE_URL . '/login.php?redirect=' . urlencode(SITE_URL . '/tour.php?id=' . $tourId . '#reviews'));
        exit;
    }
    
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 입력값 검증
        $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';
        
        if ($rating < 1 || $rating > 5) {
            throw new Exception('평점은 1점에서 5점 사이로 입력해주세요.');
        }
        
        if (empty($content)) {
            throw new Exception('리뷰 내용을 입력해주세요.');
        }
        
        if (mb_strlen($content) < 10) {
            // URL 파라미터를 통해 오류 메시지 전달
            redirect(SITE_URL . '/tour.php?id=' . $tourId . '&review_status=error&review_message=' . urlencode('리뷰 내용은 최소 10자 이상 입력해주세요.') . '#reviews');
            exit;
        }
        
        // 사용자가 이 투어에 대한 리뷰를 이미 작성했는지 확인
        $checkSql = "
            SELECT id FROM reviews
            WHERE user_id = :user_id AND tour_id = :tour_id
        ";
        
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
        $checkStmt->bindValue(':tour_id', $tourId, PDO::PARAM_INT);
        $checkStmt->execute();
        
        if ($checkStmt->fetch()) {
            throw new Exception('이 투어에 대한 리뷰를 이미 작성했습니다.');
        }
        
        // 예약 확인 (방문 인증) - 실제 예약과 관계없이 항상 approved 상태로 설정
        $bookingSql = "
            SELECT id FROM bookings
            WHERE user_id = :user_id AND tour_id = :tour_id AND status = 'completed'
        ";
        
        $bookingStmt = $pdo->prepare($bookingSql);
        $bookingStmt->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
        $bookingStmt->bindValue(':tour_id', $tourId, PDO::PARAM_INT);
        $bookingStmt->execute();
        
        $booking = $bookingStmt->fetch();
        $bookingId = $booking ? $booking['id'] : null;
        
        // 리뷰 작성 - 항상 approved 상태로 설정
        $reviewData = [
            'user_id' => $user['id'],
            'tour_id' => $tourId,
            'booking_id' => $bookingId,
            'rating' => $rating,
            'content' => $content,
            'status' => 'pending' // 항상 approved 상태로 설정
        ];
        
        // 트랜잭션 시작
        $pdo->beginTransaction();
        
        $reviewSql = "
            INSERT INTO reviews (user_id, tour_id, booking_id, rating, content, status, created_at)
            VALUES (:user_id, :tour_id, :booking_id, :rating, :content, :status, NOW())
        ";
        
        $reviewStmt = $pdo->prepare($reviewSql);
        $reviewStmt->execute([
            'user_id' => $reviewData['user_id'],
            'tour_id' => $reviewData['tour_id'],
            'booking_id' => $reviewData['booking_id'],
            'rating' => $reviewData['rating'],
            'content' => $reviewData['content'],
            'status' => $reviewData['status']
        ]);
        
        $reviewId = $pdo->lastInsertId();
        
        // 포인트 지급 (예약 확인된 경우에만)
        if ($bookingId) {
            $pointAmount = POINT_REVIEW; // 리뷰 포인트 금액 (config.php에 정의)
            $pointResult = addUserPoints(
                $user['id'],
                $pointAmount,
                'review',
                $reviewId,
                '리뷰 작성 보상 포인트'
            );
            
            if (!$pointResult) {
                throw new Exception('포인트 지급 처리 중 오류가 발생했습니다.');
            }
            
            $message = '리뷰가 성공적으로 등록되었습니다. ' . number_format($pointAmount) . 'P가 지급되었습니다.';
        } else {
            $message = '리뷰가 성공적으로 등록되었습니다.';
        }
        
        // 투어 평점 업데이트
        updateTourRating($tourId);
        
        $pdo->commit();
        
        // URL 파라미터를 통해 성공 메시지 전달
        redirect(SITE_URL . '/tour.php?id=' . $tourId . '&review_status=success&review_message=' . urlencode($message) . '#reviews');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        // URL 파라미터를 통해 오류 메시지 전달
        redirect(SITE_URL . '/tour.php?id=' . $tourId . '&review_status=error&review_message=' . urlencode($e->getMessage()) . '#reviews');
    }
}

// ===================================
// 페이지 메타데이터 설정
// ===================================
$pageTitle = $tour['title'];
$pageDescription = mb_substr(strip_tags($tour['description']), 0, 160) . '...';
$pageKeywords = implode(', ', $tourCategories);
$pageImage = $tour['main_image'];

// 추가 CSS 파일
$extraCSS = [
    'https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css'
];

// 헤더 포함
include(__DIR__ . '/templates/header.php');
?>

    <div class="container my-5">
        <!-- 투어 헤더 -->
        <div class="tour-header mb-4" style="background-image: url('<?php echo h($tour['main_image']); ?>')">
            <div class="tour-header-content w-100">
                <div class="d-flex justify-content-between align-items-end flex-wrap">
                    <div>
                        <h1 class="mb-2"><?php echo h($tour['title']); ?></h1>
                        <div class="mb-2">
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <?php if ($i < round($tour['rating'])): ?>
                                    <i class="bi bi-star-fill text-warning"></i>
                                <?php else: ?>
                                    <i class="bi bi-star text-warning"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <span class="ms-2"><?php echo number_format($tour['rating'], 1); ?>/5.0 (<?php echo $tour['review_count']; ?>개 리뷰)</span>
                        </div>
                        <div>
                            <?php foreach ($tourCategories as $category): ?>
                                <span class="badge rounded-pill category-badge me-1">
                                    <?php echo h($category); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="tour-price mt-3 mt-md-0">
                        <?php echo number_format($tour['price']); ?>원 / 인
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- 메인 콘텐츠 영역 -->
            <div class="col-lg-8">
                <!-- 이미지 슬라이더 -->
                <?php if (!empty($tourImages)): ?>
                    <div class="swiper mb-4">
                        <div class="swiper-wrapper">
                            <?php foreach ($tourImages as $image): ?>
                                <div class="swiper-slide">
                                    <img src="<?php echo h($image); ?>" alt="<?php echo h($tour['title']); ?>" loading="lazy">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="swiper-pagination"></div>
                        <div class="swiper-button-next"></div>
                        <div class="swiper-button-prev"></div>
                    </div>
                <?php else: ?>
                    <div class="mb-4">
                        <img src="<?php echo h($tour['main_image']); ?>" alt="<?php echo h($tour['title']); ?>" class="img-fluid rounded" style="width: 100%; height: 400px; object-fit: cover;">
                    </div>
                <?php endif; ?>
                
<!-- tour_detail.php 파일 내 설명 출력 부분 수정 -->
<div class="card info-card mb-4">
    <div class="card-body">
        <h4 class="card-title mb-3">상품 소개</h4>
        <div class="tour-description">
            <?php 
            // 렌더러 함수 로드
            require_once __DIR__ . '/includes/tour_renderer.php';
            
            // 마크다운을 HTML로 변환
            echo renderTourDescription($tour['description']);
            ?>
        </div>
    </div>
</div>
                
                <!-- 리뷰 섹션 -->
   <!-- 리뷰 섹션 수정 코드 -->
<div class="card info-card mb-4" id="reviews">
    <div class="card-header bg-white">
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="mb-0">리뷰 (<?php echo $totalReviews; ?>)</h4>
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#reviewModal">
                <i class="bi bi-pencil me-1"></i> 리뷰 작성
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php
        // 현재 로그인한 사용자의 승인 대기 중인 리뷰 확인
        $pendingReviews = [];
        if (isLoggedIn()) {
            $pendingReviewSql = "
                SELECT r.*, u.name as user_name
                FROM reviews r
                JOIN users u ON r.user_id = u.id
                WHERE r.tour_id = :tour_id AND r.status = 'pending'
                ORDER BY r.created_at DESC
            ";
            $pendingReviewStmt = $pdo->prepare($pendingReviewSql);
            $pendingReviewStmt->bindValue(':tour_id', $tourId, PDO::PARAM_INT);
            $pendingReviewStmt->execute();
            $pendingReviews = $pendingReviewStmt->fetchAll();
        }
        
        // 승인 대기 중인 리뷰가 있으면 표시
        if (!empty($pendingReviews)): 
        ?>
            <div class="alert alert-warning mb-4">
                <h5 class="alert-heading">
                    <i class="bi bi-clock-history me-2"></i>
                    승인 대기 중인 리뷰
                </h5>
                <p>다음 리뷰는 현재 관리자 승인 대기 중입니다:</p>
                <ul class="list-group list-group-flush">
                    <?php foreach ($pendingReviews as $pendingReview): ?>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold"><?php echo h($pendingReview['user_name']); ?></span>
                                <small class="text-muted"><?php echo date('Y-m-d', strtotime($pendingReview['created_at'])); ?></small>
                            </div>
                            <?php if ($pendingReview['user_id'] == $user['id']): ?>
                                <!-- 자신의 리뷰는 전체 내용 표시 -->
                                <div class="mt-1">
                                    <div class="mb-2">
                                        <?php for ($i = 0; $i < 5; $i++): ?>
                                            <?php if ($i < $pendingReview['rating']): ?>
                                                <i class="bi bi-star-fill text-warning"></i>
                                            <?php else: ?>
                                                <i class="bi bi-star text-warning"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="mb-0"><?php echo nl2br(h($pendingReview['content'])); ?></p>
                                </div>
                            <?php else: ?>
                                <!-- 다른 사람의 리뷰는 내용 가림 -->
                                <p class="text-muted mb-0">
                                    <i class="bi bi-eye-slash me-1"></i>
                                    승인 후 리뷰 내용이 공개됩니다.
                                </p>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <!-- 승인된 리뷰 목록 -->
        <?php if (empty($reviews)): ?>
            <div class="text-center py-4">
                <div class="mb-3"><i class="bi bi-chat-square-text display-4 text-muted"></i></div>
                <p class="lead">아직 리뷰가 없습니다</p>
                <?php if (empty($pendingReviews)): ?>
                    <p class="text-muted">이 투어의 첫 번째 리뷰어가 되어보세요!</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($reviews as $review): ?>
                <div class="review-item">
                    <div class="mb-2 d-flex justify-content-between align-items-start">
                        <h5 class="mb-0"><?php echo h($review['user_name']); ?></h5>
                        <small class="text-muted"><?php echo date('Y-m-d', strtotime($review['created_at'])); ?></small>
                    </div>
                    <div class="mb-2">
                        <?php for ($i = 0; $i < 5; $i++): ?>
                            <?php if ($i < $review['rating']): ?>
                                <i class="bi bi-star-fill text-warning"></i>
                            <?php else: ?>
                                <i class="bi bi-star text-warning"></i>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <p class="mb-0"><?php echo nl2br(h($review['content'])); ?></p>
                </div>
            <?php endforeach; ?>
            
            <!-- 페이지네이션 (기존 코드 유지) -->
            <?php if ($totalReviewPages > 1): ?>
                <nav class="mt-4" aria-label="페이지 네비게이션">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo SITE_URL; ?>/<?php echo $tourId; ?>&page=1#reviews" aria-label="처음">
                                    <span aria-hidden="true">&laquo;&laquo;</span>
                                </a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo SITE_URL; ?>/tour.php?id=<?php echo $tourId; ?>&page=<?php echo $page - 1; ?>#reviews" aria-label="이전">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php 
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalReviewPages, $page + 2);
                        
                        for ($i = $startPage; $i <= $endPage; $i++): 
                        ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="<?php echo SITE_URL; ?>/tour.php?id=<?php echo $tourId; ?>&page=<?php echo $i; ?>#reviews">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalReviewPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo SITE_URL; ?>/tour.php?id=<?php echo $tourId; ?>&page=<?php echo $page + 1; ?>#reviews" aria-label="다음">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo SITE_URL; ?>/tour.php?id=<?php echo $tourId; ?>&page=<?php echo $totalReviewPages; ?>#reviews" aria-label="마지막">
                                    <span aria-hidden="true">&raquo;&raquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
                
                <!-- 관련 투어 -->
                <?php if (!empty($relatedTours)): ?>
                    <div class="card info-card mb-4">
                        <div class="card-header bg-white">
                            <h4 class="mb-0">관련 투어</h4>
                        </div>
                        <div class="card-body">
                            <div class="row row-cols-1 row-cols-md-2 g-4">
                                <?php foreach ($relatedTours as $relatedTour): ?>
                                    <div class="col">
                                        <div class="card related-tour-card h-100">
                                            <div class="position-relative">
                                                <img src="<?php echo h($relatedTour['main_image']); ?>" class="card-img-top" alt="<?php echo h($relatedTour['title']); ?>" style="height: 180px; object-fit: cover;" loading="lazy">
                                                <div class="position-absolute bottom-0 end-0 p-2">
                                                    <span class="badge bg-primary"><?php echo number_format($relatedTour['price']); ?>원</span>
                                                </div>
                                            </div>
                                            <div class="card-body">
                                                <h5 class="card-title"><?php echo h($relatedTour['title']); ?></h5>
                                                <div class="mb-2">
                                                    <?php for ($i = 0; $i < 5; $i++): ?>
                                                        <?php if ($i < round($relatedTour['rating'])): ?>
                                                            <i class="bi bi-star-fill text-warning"></i>
                                                        <?php else: ?>
                                                            <i class="bi bi-star text-warning"></i>
                                                        <?php endif; ?>
                                                    <?php endfor; ?>
                                                    <small class="text-muted ms-1">(<?php echo $relatedTour['review_count']; ?>)</small>
                                                </div>
												<a href="<?php echo SITE_URL; ?>/tour/<?php echo $relatedTour['id']; ?>" class="btn btn-sm btn-outline-primary w-100">자세히 보기</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- 사이드바 영역 -->
            <div class="col-lg-4">
<div class="booking-form mb-4 p-4">
	<h4 class="mb-3">예약하기</h4>
	<!-- 폼 action 속성 수정: 전체 URL로 변경 -->
	<form action="<?php echo SITE_URL; ?>/tour.php?id=<?php echo $tourId; ?>" method="POST">
		<input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
		<input type="hidden" name="action" value="booking">
		
		<div class="mb-3">
			<label for="booking_date" class="form-label">여행 날짜</label>
			<div class="input-group">
				<span class="input-group-text bg-white border-end-0">
					<i class="bi bi-calendar text-primary"></i>
				</span>
				<input type="date" class="form-control border-start-0" id="booking_date" name="booking_date" min="<?php echo date('Y-m-d'); ?>" required>
			</div>
		</div>
		
		<div class="mb-3">
			<label for="people" class="form-label">인원 수</label>
			<div class="input-group">
				<span class="input-group-text bg-white border-end-0">
					<i class="bi bi-people text-primary"></i>
				</span>
				<select class="form-select border-start-0" id="people" name="people" required>
					<option value="">인원 선택</option>
					<?php for ($i = 1; $i <= 10; $i++): ?>
						<option value="<?php echo $i; ?>"><?php echo $i; ?>명</option>
					<?php endfor; ?>
				</select>
			</div>
		</div>
		
<!-- 가격 정보 표시 부분 단순화 -->
<div class="mb-3">
    <label class="form-label">가격 정보</label>
    <div class="card bg-light">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between mb-2">
                <div>상품 가격</div>
                <div><?php echo number_format($tour['price']); ?>원</div>
            </div>
            <div class="alert alert-info mb-2 py-2">
                <small><i class="bi bi-info-circle"></i> 모든 상품은 인원수와 관계없이 동일한 가격입니다.</small>
            </div>
            
            <?php if (isLoggedIn()): ?>
                <hr>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="use_point" name="use_point">
                    <label class="form-check-label" for="use_point">
                        포인트 사용 (보유: <?php echo number_format($user['point']); ?>P)
                    </label>
                </div>
                <div id="pointInputGroup" style="display: none;">
                    <div class="input-group mb-2">
                        <input type="number" class="form-control" id="point_amount" name="point_amount" min="0" max="<?php echo $user['point']; ?>" value="0">
                        <span class="input-group-text">P</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted small mb-2">
                        <div>포인트 할인</div>
                        <div id="pointDiscount">0원</div>
                    </div>
                </div>
                <hr>
            <?php endif; ?>
            
            <div class="d-flex justify-content-between fw-bold">
                <div>최종 결제 금액</div>
                <div id="totalPrice">0원</div>
            </div>
        </div>
    </div>
</div>
		
		<div class="d-grid">
			<?php if (isLoggedIn()): ?>
				<button type="submit" class="btn btn-primary" id="bookingButton" disabled>
					<i class="bi bi-check-circle me-2"></i>예약하기
				</button>
			<?php else: ?>
				<a href="<?php echo SITE_URL; ?>/login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-primary">
					<i class="bi bi-box-arrow-in-right me-2"></i>로그인하고 예약하기
				</a>
			<?php endif; ?>
		</div>
	</form>
</div>
                
                <!-- 여행 정보 카드 
                <div class="card info-card mb-4">
                    <div class="card-body">
                        <h5 class="card-title mb-3">투어 정보</h5>
                        <ul class="list-unstyled">
                            <li class="mb-3">
                                <div class="d-flex">
                                    <div class="me-3">
                                        <i class="bi bi-clock text-primary fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold">소요 시간</div>
                                        <div>약 6시간</div>
                                    </div>
                                </div>
                            </li>
                            <li class="mb-3">
                                <div class="d-flex">
                                    <div class="me-3">
                                        <i class="bi bi-people text-primary fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold">최소 인원</div>
                                        <div>1명 이상</div>
                                    </div>
                                </div>
                            </li>
                            <li class="mb-3">
                                <div class="d-flex">
                                    <div class="me-3">
                                        <i class="bi bi-tag text-primary fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold">포함 사항</div>
                                        <div>가이드, 교통, 입장료, 식사 1회</div>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div class="d-flex">
                                    <div class="me-3">
                                        <i class="bi bi-info-circle text-primary fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold">취소 정책</div>
                                        <div>여행 3일 전까지 100% 환불</div>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
                -->
                <!-- 문의 카드 -->
                <div class="card info-card">
                    <div class="card-body">
                        <h5 class="card-title mb-3">문의하기</h5>
                        <p>투어에 대해 궁금한 점이 있으신가요?</p>
                        <div class="d-grid gap-2">
                            <a href="tel:<?php echo getSetting('CUSTOMER_SERVICE_PHONE', '1544-1234'); ?>" class="btn btn-outline-primary">
                                <i class="bi bi-telephone me-2"></i><?php echo getSetting('CUSTOMER_SERVICE_PHONE', '1544-1234'); ?>
                            </a>
                            <a href="mailto:<?php echo getSetting('COMPANY_EMAIL', 'info@travelplus.co.kr'); ?>" class="btn btn-outline-primary">
                                <i class="bi bi-envelope me-2"></i>이메일 문의
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
<!-- 향상된 리뷰 모달 코드 -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reviewModalLabel">리뷰 작성하기</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <!-- 절대 경로 사용 및 onsubmit 이벤트 추가 -->
            <form action="<?php echo SITE_URL; ?>/tour.php?id=<?php echo $tourId; ?>#reviews" method="POST" id="reviewForm" onsubmit="return validateReviewForm()">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="review">
                    
                    <?php if (!isLoggedIn()): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            리뷰를 작성하려면 로그인이 필요합니다.
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label">평점 <span class="text-danger">*</span></label>
                        <div class="stars mb-2">
                            <input type="radio" id="star5" name="rating" value="5">
                            <label for="star5"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" id="star4" name="rating" value="4">
                            <label for="star4"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" id="star3" name="rating" value="3">
                            <label for="star3"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" id="star2" name="rating" value="2">
                            <label for="star2"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" id="star1" name="rating" value="1">
                            <label for="star1"><i class="bi bi-star-fill"></i></label>
                        </div>
                        <div id="ratingFeedback" class="invalid-feedback" style="display: none;">
                            평점을 선택해주세요.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="content" class="form-label">리뷰 내용 <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="content" name="content" rows="5" required minlength="10" <?php echo !isLoggedIn() ? 'disabled' : ''; ?>></textarea>
                        <div class="form-text">
                            <span id="charCount">0</span>/10자 이상 입력해주세요.
                        </div>
                        <div id="contentFeedback" class="invalid-feedback">
                            리뷰 내용은 최소 10자 이상 입력해주세요.
                        </div>
                    </div>
                    
                    <?php if (isLoggedIn()): ?>
                        <div class="alert alert-info">
                            <small>
                                <i class="bi bi-info-circle me-1"></i>
                                실제 여행 후 작성한 리뷰는 자동으로 승인되며, 그렇지 않은 경우 관리자 확인 후 승인됩니다. 
                                <?php if (defined('REVIEW_POINT_AMOUNT')): ?>
                                    예약 확인된 리뷰 작성 시 <?php echo number_format(REVIEW_POINT_AMOUNT); ?>P가 적립됩니다.
                                <?php endif; ?>
                            </small>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">취소</button>
                    <?php if (isLoggedIn()): ?>
                        <button type="submit" class="btn btn-primary" id="submitReviewBtn">리뷰 등록하기</button>
                    <?php else: ?>
                        <a href="<?php echo SITE_URL; ?>/login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-primary">로그인하고 계속하기</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 리뷰 등록 실패 모달 -->
<div class="modal fade" id="reviewErrorModal" tabindex="-1" aria-labelledby="reviewErrorModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="reviewErrorModalLabel">리뷰 등록 실패</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="reviewErrorMessage"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">확인</button>
            </div>
        </div>
    </div>
</div>

<!-- 리뷰 등록 성공/보류 모달 -->
<div class="modal fade" id="reviewSuccessModal" tabindex="-1" aria-labelledby="reviewSuccessModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="reviewSuccessModalLabel">리뷰 등록 완료</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="reviewSuccessMessage"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal" onclick="location.reload();">확인</button>
            </div>
        </div>
    </div>
</div>

<!-- 추가 스타일 -->
<style>
    body {
        background-color: #f8f9fa;
    }
    .tour-header {
        background-size: cover;
        background-position: center;
        min-height: 300px;
        display: flex;
        align-items: flex-end;
        padding: 30px;
        border-radius: 15px;
        position: relative;
        overflow: hidden;
    }
    .tour-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(to bottom, rgba(0,0,0,0.1), rgba(0,0,0,0.7));
        z-index: 1;
    }
    .tour-header-content {
        position: relative;
        z-index: 2;
        color: white;
    }
    .tour-price {
        background-color: #198754;
        color: white;
        padding: 10px 20px;
        border-radius: 30px;
        font-weight: bold;
    }
    .swiper {
        width: 100%;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    .swiper-slide img {
        width: 100%;
        height: 400px;
        object-fit: cover;
        display: block;
    }
    .info-card {
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }
    .stars input {
        display: none;
    }
    .stars label {
        font-size: 25px;
        color: #ddd;
        cursor: pointer;
    }
    .stars label:hover,
    .stars label:hover ~ label,
    .stars input:checked ~ label {
        color: #ffcc00;
    }
    .stars {
        direction: rtl;
        text-align: left;
    }
    .review-item {
        border-bottom: 1px solid #eee;
        padding: 20px 0;
    }
    .review-item:last-child {
        border-bottom: none;
    }
    .related-tour-card {
        transition: transform 0.2s;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }
    .related-tour-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }
    .category-badge {
        background-color: rgba(25, 135, 84, 0.1);
        color: #198754;
        border: 1px solid rgba(25, 135, 84, 0.2);
        font-size: 0.85rem;
    }
    .booking-form {
        background-color: #fff;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }
</style>
    
    <?php include(__DIR__ . '/templates/footer.php'); ?>
    
    <!-- JavaScript 비동기 로드 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.js" defer></script>
    
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Swiper 초기화
        const swiperEl = document.querySelector('.swiper');
        if (swiperEl) {
            const swiper = new Swiper('.swiper', {
                loop: true,
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true
                },
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
                autoplay: {
                    delay: 5000,
                },
            });
        }
        
        // 예약 폼 계산 기능
        const peopleSelect = document.getElementById('people');
        const totalPrice = document.getElementById('totalPrice');
        const bookingButton = document.getElementById('bookingButton');
        const tourPrice = <?php echo $tour['price']; ?>;

        // 포인트 관련 요소
        const usePointCheckbox = document.getElementById('use_point');
        const pointInputGroup = document.getElementById('pointInputGroup');
        const pointAmountInput = document.getElementById('point_amount');
        const pointDiscount = document.getElementById('pointDiscount');

        // 사용자 포인트
        const userPoint = <?php echo isLoggedIn() ? $user['point'] : 0; ?>;

        // 포인트 입력란 표시/숨김
        if (usePointCheckbox) {
            usePointCheckbox.addEventListener('change', function() {
                pointInputGroup.style.display = this.checked ? 'block' : 'none';
                updateTotalPrice();
            });
        }

        // 포인트 입력값 변경 시
        if (pointAmountInput) {
            pointAmountInput.addEventListener('input', function() {
                let value = parseInt(this.value);
                if (isNaN(value) || value < 0) {
                    value = 0;
                    this.value = 0;
                }
                
                // 포인트는 총 가격을 초과할 수 없음
                if (value > tourPrice) {
                    value = tourPrice;
                    this.value = value;
                }
                
                // 보유 포인트를 초과할 수 없음
                if (value > userPoint) {
                    value = userPoint;
                    this.value = value;
                }
                
                updateTotalPrice();
            });
        }

        // 인원 수 변경 시 - 단순화
        peopleSelect.addEventListener('change', function() {
            const selectedPeople = parseInt(this.value) || 0;
            
            if (selectedPeople > 0) {
                // 예약 버튼 활성화
                if (bookingButton) {
                    bookingButton.disabled = false;
                }
            } else {
                // 예약 버튼 비활성화
                if (bookingButton) {
                    bookingButton.disabled = true;
                }
            }
            
            updateTotalPrice();
        });

        // 총 가격 업데이트 함수 - 단순화
        function updateTotalPrice() {
            const selectedPeople = parseInt(peopleSelect.value) || 0;
            
            // 인원수와 관계없이 고정 가격
            let finalPrice = selectedPeople > 0 ? tourPrice : 0;
            
            // 포인트 사용 반영
            if (usePointCheckbox && usePointCheckbox.checked && pointAmountInput) {
                const pointAmount = parseInt(pointAmountInput.value) || 0;
                finalPrice -= pointAmount;
                pointDiscount.textContent = '-' + formatPrice(pointAmount);
            } else if (pointDiscount) {
                pointDiscount.textContent = '0원';
            }
            
            totalPrice.textContent = formatPrice(finalPrice);
        }

        // 가격 포맷 함수
        function formatPrice(price) {
            return price.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',') + '원';
        }
    });
</script>
</body>
</html>