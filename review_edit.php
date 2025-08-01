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

// 리뷰 ID 확인
$reviewId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($reviewId <= 0) {
    setFlashMessage('error', '잘못된 접근입니다.');
    redirect('mypage.php?tab=reviews');
    exit;
}

// 데이터베이스 연결
$pdo = getDB();

// 현재 로그인한 사용자 정보
$user = getCurrentUser();

// 리뷰 정보 조회
$sql = "
    SELECT r.*, t.title as tour_title, t.main_image as tour_image, t.id as tour_id, b.booking_number
    FROM reviews r
    JOIN tours t ON r.tour_id = t.id
    LEFT JOIN bookings b ON r.booking_id = b.id
    WHERE r.id = :id AND r.user_id = :user_id
";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $reviewId, PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
$stmt->execute();

$review = $stmt->fetch();

// 리뷰가 존재하지 않거나 다른 사용자의 리뷰인 경우
if (!$review) {
    setFlashMessage('error', '해당 리뷰 정보를 찾을 수 없습니다.');
    redirect('mypage.php?tab=reviews');
    exit;
}

// 승인된 리뷰는 수정 불가능
if ($review['status'] === 'approved') {
    setFlashMessage('error', '이미 승인된 리뷰는 수정할 수 없습니다.');
    redirect('mypage.php?tab=reviews');
    exit;
}

// 리뷰 수정 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            throw new Exception('리뷰 내용은 최소 10자 이상 입력해주세요.');
        }
        
        // 리뷰 수정
        $updateSql = "
            UPDATE reviews
            SET rating = :rating, content = :content, status = 'pending', updated_at = NOW()
            WHERE id = :id AND user_id = :user_id
        ";
        
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->bindValue(':rating', $rating, PDO::PARAM_INT);
        $updateStmt->bindValue(':content', $content, PDO::PARAM_STR);
        $updateStmt->bindValue(':id', $reviewId, PDO::PARAM_INT);
        $updateStmt->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
        $updateStmt->execute();
        
        setFlashMessage('success', '리뷰가 성공적으로 수정되었습니다. 관리자 승인 후 반영됩니다.');
        
        // 리디렉션 (referrer가 있으면 해당 페이지로, 없으면 리뷰 목록으로)
        $referrer = isset($_POST['referrer']) ? $_POST['referrer'] : '';
        
        if (!empty($referrer) && (strpos($referrer, 'booking_detail.php') !== false || strpos($referrer, 'tour.php') !== false)) {
            redirect($referrer);
        } else {
            redirect('mypage.php?tab=reviews');
        }
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
    }
}

// 이전 페이지 URL 저장
$referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>리뷰 수정 - 여행사 웹사이트</title>
    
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
        .review-form {
            background-color: #fff;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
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
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <!-- 플래시 메시지 표시 -->
                <?php displayFlashMessage(); ?>
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <a href="<?php echo !empty($referrer) ? $referrer : 'mypage.php?tab=reviews'; ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> 뒤로 가기
                    </a>
                </div>
                
                <!-- 리뷰 수정 폼 -->
                <div class="card review-form">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="bi bi-pencil-square text-primary me-2"></i>
                            리뷰 수정
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- 여행 상품 정보 -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <img src="<?php echo h($review['tour_image']); ?>" class="img-fluid rounded" alt="<?php echo h($review['tour_title']); ?>">
                            </div>
                            <div class="col-md-8">
                                <h5><?php echo h($review['tour_title']); ?></h5>
                                <?php if (!empty($review['booking_number'])): ?>
                                    <p class="text-muted">예약번호: <?php echo h($review['booking_number']); ?></p>
                                <?php endif; ?>
                                
                                <?php if ($review['status'] === 'rejected' && !empty($review['admin_note'])): ?>
                                    <div class="alert alert-danger">
                                        <h6><i class="bi bi-exclamation-triangle me-2"></i>거부 사유</h6>
                                        <p class="mb-0"><?php echo h($review['admin_note']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <form action="review_edit.php?id=<?php echo $reviewId; ?>" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="referrer" value="<?php echo h($referrer); ?>">
                            
                            <div class="mb-4">
                                <label class="form-label">평점</label>
                                <div class="stars mb-2">
                                    <input type="radio" id="star5" name="rating" value="5" <?php echo $review['rating'] == 5 ? 'checked' : ''; ?>>
                                    <label for="star5"><i class="bi bi-star-fill"></i></label>
                                    
                                    <input type="radio" id="star4" name="rating" value="4" <?php echo $review['rating'] == 4 ? 'checked' : ''; ?>>
                                    <label for="star4"><i class="bi bi-star-fill"></i></label>
                                    
                                    <input type="radio" id="star3" name="rating" value="3" <?php echo $review['rating'] == 3 ? 'checked' : ''; ?>>
                                    <label for="star3"><i class="bi bi-star-fill"></i></label>
                                    
                                    <input type="radio" id="star2" name="rating" value="2" <?php echo $review['rating'] == 2 ? 'checked' : ''; ?>>
                                    <label for="star2"><i class="bi bi-star-fill"></i></label>
                                    
                                    <input type="radio" id="star1" name="rating" value="1" <?php echo $review['rating'] == 1 ? 'checked' : ''; ?>>
                                    <label for="star1"><i class="bi bi-star-fill"></i></label>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="content" class="form-label">리뷰 내용</label>
                                <textarea class="form-control" id="content" name="content" rows="5" required><?php echo h($review['content']); ?></textarea>
                                <div class="form-text">최소 10자 이상 입력해주세요.</div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                수정된 리뷰는 관리자 승인 후 반영됩니다.
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="<?php echo !empty($referrer) ? $referrer : 'mypage.php?tab=reviews'; ?>" class="btn btn-outline-secondary">
                                    취소
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-lg me-2"></i>리뷰 수정하기
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include(__DIR__ . '/templates/footer.php'); ?>
    
    <!-- Bootstrap 및 JS 비동기 로드 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
</body>
</html>