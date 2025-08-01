<?php
require_once(__DIR__ . '/includes/config.php');
require_once(__DIR__ . '/includes/functions.php');
require_once(__DIR__ . '/auto_login.php');

// 로그인 확인
if (!isLoggedIn()) {
    setFlashMessage('error', '로그인이 필요한 페이지입니다.');
    redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// 예약 ID 확인
$bookingId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($bookingId <= 0) {
    setFlashMessage('error', '잘못된 접근입니다.');
    redirect('mypage.php?tab=bookings');
    exit;
}

// 데이터베이스 연결
$pdo = getDB();

// 현재 로그인한 사용자 정보
$user = getCurrentUser();

// 예약 정보 조회
$sql = "
    SELECT b.*, t.title as tour_title, t.main_image as tour_image, t.description as tour_description
    FROM bookings b
    JOIN tours t ON b.tour_id = t.id
    WHERE b.id = :id AND b.user_id = :user_id
";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $bookingId, PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
$stmt->execute();

$booking = $stmt->fetch();

// 예약이 존재하지 않거나 다른 사용자의 예약인 경우
if (!$booking) {
    setFlashMessage('error', '해당 예약 정보를 찾을 수 없습니다.');
    redirect('mypage.php?tab=bookings');
    exit;
}

// 관련 리뷰 조회
$reviewSql = "
    SELECT *
    FROM reviews
    WHERE booking_id = :booking_id AND user_id = :user_id
";

$reviewStmt = $pdo->prepare($reviewSql);
$reviewStmt->bindValue(':booking_id', $bookingId, PDO::PARAM_INT);
$reviewStmt->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
$reviewStmt->execute();

$review = $reviewStmt->fetch();

// 취소 요청 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 취소 가능 상태 확인 (대기 또는 확정 상태만 취소 가능)
        if (!in_array($booking['status'], ['pending', 'confirmed'])) {
            throw new Exception('취소할 수 없는 예약 상태입니다.');
        }
        
        // 예약 취소 처리
        $cancelSql = "
            UPDATE bookings
            SET status = 'cancelled', updated_at = NOW()
            WHERE id = :id AND user_id = :user_id
        ";
        
        $cancelStmt = $pdo->prepare($cancelSql);
        $cancelStmt->bindValue(':id', $bookingId, PDO::PARAM_INT);
        $cancelStmt->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
        
        $pdo->beginTransaction();
        
        $cancelStmt->execute();
        
        // 사용한 포인트가 있으면 환불
        if ($booking['used_point'] > 0) {
            // 포인트 반환
            $refundResult = addUserPoints(
                $user['id'],
                $booking['used_point'],
                'booking',
                $bookingId,
                '예약 취소로 인한 포인트 환불 (예약번호: ' . $booking['booking_number'] . ')'
            );
            
            if (!$refundResult) {
                throw new Exception('포인트 환불 처리 중 오류가 발생했습니다.');
            }
        }
        
        $pdo->commit();
        
        setFlashMessage('success', '예약이 성공적으로 취소되었습니다.' . ($booking['used_point'] > 0 ? ' 사용하신 ' . number_format($booking['used_point']) . 'P가 환불되었습니다.' : ''));
        redirect('booking_detail.php?id=' . $bookingId);
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlashMessage('error', $e->getMessage());
        redirect('booking_detail.php?id=' . $bookingId);
    }
}

// 리뷰 작성/수정 처리
// 리뷰 작성 처리 - 개선된 버전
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
        
        // 예약 확인 (방문 인증)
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
        
        // 리뷰 작성
        $reviewData = [
            'user_id' => $user['id'],
            'tour_id' => $tourId,
            'booking_id' => $bookingId,
            'rating' => $rating,
            'content' => $content,
            'status' => $bookingId ? 'approved' : 'pending' // 예약 확인된 경우 자동 승인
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
            $status = 'success';
        } else {
            $message = '리뷰가 등록되었습니다. 관리자 승인 후 반영됩니다.';
            $status = 'pending';
        }
        
        // 투어 평점 업데이트 (승인된 경우에만)
        if ($reviewData['status'] === 'approved') {
            updateTourRating($tourId);
        }
        
        $pdo->commit();
        
        // URL 파라미터를 통해 성공 메시지 전달
        redirect(SITE_URL . '/tour.php?id=' . $tourId . '&review_status=' . $status . '&review_message=' . urlencode($message) . '#reviews');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        // URL 파라미터를 통해 오류 메시지 전달
        redirect(SITE_URL . '/tour.php?id=' . $tourId . '&review_status=error&review_message=' . urlencode($e->getMessage()) . '#reviews');
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>예약 상세 정보 - 여행사 웹사이트</title>
    
    <!-- Bootstrap CSS 비동기 로드 -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"></noscript>
    
    <!-- Bootstrap Icons 비동기 로드 -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"></noscript>
    
    <!-- 중요 인라인 스타일 -->
    <style>
        body {
            background-color: #f8f9fa;
        }
        .booking-header {
            background-color: #f8f9fa;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .booking-status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .booking-status-confirmed {
            background-color: #d4edda;
            color: #155724;
        }
        .booking-status-completed {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .booking-status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        .info-box {
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .review-form {
            background-color: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .stars input {
            display: none;
        }
        .stars label {
            font-size: 30px;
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
    </style>
</head>
<body>
    <?php include(__DIR__ . '/templates/header.php'); ?>
    
    <div class="container my-5">
        <!-- 플래시 메시지 표시 -->
        <?php displayFlashMessage(); ?>
        
        <!-- 예약 상세 정보 -->
        <div class="row mb-4">
            <div class="col-lg-12 mx-auto">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <a href="mypage.php?tab=bookings" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> 예약 목록으로
                    </a>
                    
                    <?php if (in_array($booking['status'], ['pending', 'confirmed'])): ?>
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#cancelModal">
                            <i class="bi bi-x-circle"></i> 예약 취소
                        </button>
                    <?php endif; ?>
                </div>
                
                <!-- 예약 개요 -->
                <div class="booking-header p-4 mb-4">
                    <div class="row">
                        <div class="col-md-8">
                            <h4 class="mb-3"><?php echo h($booking['tour_title']); ?></h4>
                            <p class="text-muted mb-1">예약번호: <?php echo h($booking['booking_number']); ?></p>
                            <p class="mb-3"><i class="bi bi-calendar-check me-2"></i> <?php echo date('Y년 m월 d일', strtotime($booking['booking_date'])); ?></p>
                            
                            <div class="mb-2">
                                <?php
                                $statusClass = '';
                                $statusText = '';
                                
                                switch ($booking['status']) {
                                    case 'pending':
                                        $statusClass = 'booking-status-pending';
                                        $statusText = '대기중';
                                        break;
                                    case 'confirmed':
                                        $statusClass = 'booking-status-confirmed';
                                        $statusText = '확정됨';
                                        break;
                                    case 'completed':
                                        $statusClass = 'booking-status-completed';
                                        $statusText = '완료됨';
                                        break;
                                    case 'cancelled':
                                        $statusClass = 'booking-status-cancelled';
                                        $statusText = '취소됨';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $statusClass; ?> p-2">
                                    <i class="bi bi-circle-fill me-1 small"></i>
                                    <?php echo $statusText; ?>
                                </span>
                                
                                <span class="text-muted small ms-2">
                                    <?php echo date('Y-m-d H:i', strtotime($booking['created_at'])); ?> 예약
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="mb-2">
                                <span class="fs-5 fw-bold"><?php echo number_format($booking['total_price']); ?>원</span>
                            </div>
                            <div class="small text-muted">
                                <?php echo h($booking['people']); ?>명
                                <?php if ($booking['used_point'] > 0): ?>
                                    <br><i class="bi bi-coin"></i> <?php echo number_format($booking['used_point']); ?>P 사용
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 상품 정보 -->
                <div class="card mb-4">
                    <div class="row g-0">
                        <div class="col-md-4">
                            <img src="<?php echo h($booking['tour_image']); ?>" class="img-fluid rounded-start" alt="<?php echo h($booking['tour_title']); ?>" style="height: 100%; object-fit: cover;">
                        </div>
                        <div class="col-md-8">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo h($booking['tour_title']); ?></h5>
                                <p class="card-text">
                                    <?php echo mb_substr(strip_tags($booking['tour_description']), 0, 150) . '...'; ?>
                                </p>
                                <a href="tour.php?id=<?php echo $booking['tour_id']; ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-box-arrow-up-right"></i> 상품 상세보기
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 예약 상세 정보 -->
				<div class="row mb-4">
					<div class="col-md-6">
						<div class="info-box bg-white">
							<h5 class="mb-3"><i class="bi bi-calendar2-check text-primary me-2"></i>예약 정보</h5>
							<ul class="list-unstyled">
								<li class="mb-2"><strong>예약자:</strong> <?php echo h($user['name']); ?></li>
								<li class="mb-2"><strong>연락처:</strong> <?php echo h($booking['phone'] ?? $user['phone'] ?? '미등록'); ?></li>
								<li class="mb-2"><strong>여행 일자:</strong> <?php echo date('Y년 m월 d일', strtotime($booking['booking_date'])); ?></li>
								<li class="mb-2"><strong>예약 인원:</strong> <?php echo h($booking['people']); ?>명</li>
								<li class="mb-2"><strong>예약 번호:</strong> <?php echo h($booking['booking_number']); ?></li>
								<li class="mb-2"><strong>예약 상태:</strong> <?php echo $statusText; ?></li>
								<li class="mb-2"><strong>예약 일시:</strong> <?php echo date('Y-m-d H:i', strtotime($booking['created_at'])); ?></li>
								<?php if ($booking['updated_at']): ?>
									<li class="mb-2"><strong>최근 업데이트:</strong> <?php echo date('Y-m-d H:i', strtotime($booking['updated_at'])); ?></li>
								<?php endif; ?>
							</ul>
						</div>
					</div>
					<div class="col-md-6">
						<div class="info-box bg-white">
							<h5 class="mb-3"><i class="bi bi-cash-coin text-primary me-2"></i>결제 정보</h5>
							<ul class="list-unstyled">
								<li class="mb-2"><strong>상품 금액:</strong> <?php echo number_format($booking['total_price'] + $booking['used_point']); ?>원</li>
								<?php if ($booking['used_point'] > 0): ?>
									<li class="mb-2"><strong>포인트 사용:</strong> <?php echo number_format($booking['used_point']); ?>P</li>
									<li class="mb-2"><strong>실 결제 금액:</strong> <?php echo number_format($booking['total_price']); ?>원</li>
								<?php else: ?>
									<li class="mb-2"><strong>결제 금액:</strong> <?php echo number_format($booking['total_price']); ?>원</li>
								<?php endif; ?>
								<li class="mb-2"><strong>결제 수단:</strong> 무통장 입금</li>
								<li class="mb-2"><strong>입금 계좌:</strong> <?php echo getSetting('COMPANY_BANK_NAME', '우리은행') . ' ' . getSetting('COMPANY_ACCOUNT_NUMBER', '1234-567-890123'); ?></li>
								<li class="mb-2"><strong>예금주:</strong> <?php echo getSetting('COMPANY_ACCOUNT_HOLDER', '(주)여행플러스'); ?></li>
							</ul>
						</div>
					</div>
				</div>
                
                <!-- 안내 사항 -->
                <div class="alert alert-info mb-4">
                    <h5><i class="bi bi-info-circle me-2"></i>안내 사항</h5>
                    <ul class="mb-0">
                        <li>예약 확정은 입금 확인 후 처리됩니다.</li>
                        <li>예약 취소는 여행일 3일 전까지 가능합니다.</li>
                        <li>취소 시 사용한 포인트는 환불됩니다.</li>
                        <li>문의사항은 고객센터(<?php echo getSetting('CUSTOMER_SERVICE_PHONE', '1544-1234'); ?>)로 연락주세요.</li>
                    </ul>
                </div>
                
                <!-- 리뷰 섹션 -->
                <?php if ($booking['status'] === 'completed'): ?>
                    <?php if ($review): ?>
                        <div class="card mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-star text-warning me-2"></i>내 리뷰</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <?php for ($i = 0; $i < 5; $i++): ?>
                                            <?php if ($i < $review['rating']): ?>
                                                <i class="bi bi-star-fill text-warning"></i>
                                            <?php else: ?>
                                                <i class="bi bi-star text-warning"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                        <span class="ms-2 text-muted small"><?php echo date('Y-m-d', strtotime($review['created_at'])); ?></span>
                                    </div>
                                    <span class="badge <?php echo $review['status'] === 'approved' ? 'bg-success' : ($review['status'] === 'pending' ? 'bg-warning' : 'bg-danger'); ?>">
                                        <?php echo $review['status'] === 'approved' ? '승인' : ($review['status'] === 'pending' ? '대기' : '거부'); ?>
                                    </span>
                                </div>
                                
                                <p class="mb-3"><?php echo nl2br(h($review['content'])); ?></p>
                                
                                <?php if ($review['status'] === 'rejected' && !empty($review['admin_note'])): ?>
                                    <div class="alert alert-danger">
                                        <small><?php echo h($review['admin_note']); ?></small>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($review['status'] === 'pending' || $review['status'] === 'rejected'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#reviewModal">
                                        리뷰 수정하기
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="review-form mb-4">
                            <h5 class="mb-3"><i class="bi bi-star text-warning me-2"></i>리뷰 작성</h5>
                            <p class="text-muted small mb-3">이 여행에 대한 리뷰를 작성하고 <?php echo number_format(REVIEW_POINT_AMOUNT); ?>P를 받으세요!</p>
                            
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reviewModal">
                                <i class="bi bi-pencil me-2"></i>리뷰 작성하기
                            </button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- 예약 취소 모달 -->
    <?php if (in_array($booking['status'], ['pending', 'confirmed'])): ?>
        <div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="cancelModalLabel">예약 취소 확인</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>정말로 이 예약을 취소하시겠습니까?</p>
                        <ul>
                            <li>예약 취소 후에는 복구할 수 없습니다.</li>
                            <li>사용한 포인트는 계정으로 환불됩니다.</li>
                            <?php if ($booking['used_point'] > 0): ?>
                                <li>환불될 포인트: <?php echo number_format($booking['used_point']); ?>P</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">닫기</button>
                        <form action="booking_detail.php?id=<?php echo $bookingId; ?>" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="cancel">
                            <button type="submit" class="btn btn-danger">취소 확인</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- 리뷰 작성/수정 모달 -->
    <?php if ($booking['status'] === 'completed'): ?>
        <div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="reviewModalLabel">
                            <?php echo $review ? '리뷰 수정하기' : '리뷰 작성하기'; ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="booking_detail.php?id=<?php echo $bookingId; ?>" method="POST">
                        <div class="modal-body">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="review">
                            
                            <div class="mb-3">
                                <label class="form-label">평점</label>
                                <div class="stars mb-2">
                                    <input type="radio" id="star5" name="rating" value="5" <?php echo $review && $review['rating'] == 5 ? 'checked' : ''; ?>>
                                    <label for="star5"><i class="bi bi-star-fill"></i></label>
                                    
                                    <input type="radio" id="star4" name="rating" value="4" <?php echo $review && $review['rating'] == 4 ? 'checked' : ''; ?>>
                                    <label for="star4"><i class="bi bi-star-fill"></i></label>
                                    
                                    <input type="radio" id="star3" name="rating" value="3" <?php echo $review && $review['rating'] == 3 ? 'checked' : ''; ?>>
                                    <label for="star3"><i class="bi bi-star-fill"></i></label>
                                    
                                    <input type="radio" id="star2" name="rating" value="2" <?php echo $review && $review['rating'] == 2 ? 'checked' : ''; ?>>
                                    <label for="star2"><i class="bi bi-star-fill"></i></label>
                                    
                                    <input type="radio" id="star1" name="rating" value="1" <?php echo $review && $review['rating'] == 1 ? 'checked' : ''; ?>>
                                    <label for="star1"><i class="bi bi-star-fill"></i></label>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="content" class="form-label">리뷰 내용</label>
                                <textarea class="form-control" id="content" name="content" rows="5" required><?php echo $review ? h($review['content']) : ''; ?></textarea>
                                <div class="form-text">최소 10자 이상 입력해주세요.</div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                <?php if ($review): ?>
                                    리뷰 수정 시 관리자 승인 후 반영됩니다.
                                <?php else: ?>
                                    첫 리뷰 작성 시 <?php echo number_format(REVIEW_POINT_AMOUNT); ?>P가 적립됩니다.
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">닫기</button>
                            <button type="submit" class="btn btn-primary">
                                <?php echo $review ? '리뷰 수정하기' : '리뷰 등록하기'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <?php include(__DIR__ . '/templates/footer.php'); ?>
    
    <!-- Bootstrap 및 JS 비동기 로드 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
</body>
</html>