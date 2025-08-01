<?php
/*
 * 파일명: tour_detail.php
 * 위치: /var/www/html/travel/templates/tour_detail.php
 * 기능: 투어 상세 템플릿
 * 작성일: 2025-05-21
 */
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($tour['title']); ?> - 여행사 웹사이트</title>
    
    <!-- Bootstrap CSS 비동기 로드 -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"></noscript>
    
    <!-- Bootstrap Icons 비동기 로드 -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"></noscript>
    
    <!-- Swiper CSS 비동기 로드 -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css"></noscript>
    
    <!-- 중요 인라인 스타일 -->
    <style>
        body {
            background-color: #f8f9fa;
        }
		/* 리뷰 모달 관련 스타일 - tour_detail.php 파일의 <style> 태그 내에 추가 */

/* 기존 스타일 유지 */

/* 리뷰 모달 관련 추가 스타일 */
.stars input:checked ~ label {
    color: #ffcc00;
}

.is-invalid {
    border-color: #dc3545 !important;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right calc(0.375em + 0.1875rem) center;
    background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
}

.invalid-feedback {
    display: none;
    width: 100%;
    margin-top: 0.25rem;
    font-size: 0.875em;
    color: #dc3545;
}

.character-counter {
    font-size: 0.875em;
    color: #6c757d;
}

.character-counter.invalid {
    color: #dc3545;
}

/* 별점 필수 마크 스타일 */
.stars-container {
    position: relative;
}

.required-star {
    color: #dc3545;
    margin-left: 0.25rem;
}

/* 모달 헤더 스타일 */
.modal-header.bg-success, .modal-header.bg-danger {
    color: white;
}

/* 버튼 비활성화 스타일 */
.btn:disabled {
    cursor: not-allowed;
    opacity: 0.65;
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
</head>
<body>
    <?php include(__DIR__ . '/../templates/header.php'); ?>
    
    <div class="container my-5">
        <!-- 플래시 메시지 표시 -->
        <?php displayFlashMessage(); ?>
        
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
                                <a href="<?php echo SITE_URL; ?>/tour?destination=<?php echo urlencode($category); ?>" class="badge rounded-pill category-badge me-1 text-decoration-none">
                                    <?php echo h($category); ?>
                                </a>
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
                        <?php if (empty($reviews)): ?>
                            <div class="text-center py-4">
                                <div class="mb-3"><i class="bi bi-chat-square-text display-4 text-muted"></i></div>
                                <p class="lead">아직 리뷰가 없습니다</p>
                                <p class="text-muted">이 투어의 첫 번째 리뷰어가 되어보세요!</p>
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
                            
                            <!-- 페이지네이션 -->
                            <?php if ($totalReviewPages > 1): ?>
                                <nav class="mt-4" aria-label="페이지 네비게이션">
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="<?php echo SITE_URL; ?>/tour/<?php echo $tourId; ?>?page=1#reviews" aria-label="처음">
                                                    <span aria-hidden="true">&laquo;&laquo;</span>
                                                </a>
                                            </li>
                                            <li class="page-item">
                                                <a class="page-link" href="<?php echo SITE_URL; ?>/tour/<?php echo $tourId; ?>?page=<?php echo $page - 1; ?>#reviews" aria-label="이전">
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
                                                <a class="page-link" href="<?php echo SITE_URL; ?>/tour/<?php echo $tourId; ?>?page=<?php echo $i; ?>#reviews">
                                                    <?php echo $i; ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $totalReviewPages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="<?php echo SITE_URL; ?>/tour/<?php echo $tourId; ?>?page=<?php echo $page + 1; ?>#reviews" aria-label="다음">
                                                    <span aria-hidden="true">&raquo;</span>
                                                </a>
                                            </li>
                                            <li class="page-item">
                                                <a class="page-link" href="<?php echo SITE_URL; ?>/tour/<?php echo $tourId; ?>?page=<?php echo $totalReviewPages; ?>#reviews" aria-label="마지막">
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
                <!-- 예약 폼 -->
                <div class="booking-form mb-4 p-4">
                    <h4 class="mb-3">예약하기</h4>
                    <form action="<?php echo SITE_URL; ?>/tour/<?php echo $tourId; ?>" method="POST">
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
                        
                        <div class="mb-3">
                            <label class="form-label">가격 정보</label>
                            <div class="card bg-light">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <div>1인 가격</div>
                                        <div><?php echo number_format($tour['price']); ?>원</div>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2" id="peoplePriceRow" style="display: none !important;">
                                        <div><span id="peopleCount">0</span>명 가격</div>
                                        <div id="peoplePrice">0원</div>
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
                                <a href="<?php echo SITE_URL; ?>/login?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-primary">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>로그인하고 예약하기
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <!-- 여행 정보 카드 -->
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
            <form action="<?php echo SITE_URL; ?>/<?php echo $tourId; ?>#reviews" method="POST" id="reviewForm" onsubmit="return validateReviewForm()">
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
    
    <?php include(__DIR__ . '/../templates/footer.php'); ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Swiper 초기화 등 기존 코드...
        
        // 리뷰 관련 변수 및 요소
        const contentTextarea = document.getElementById('content');
        const charCount = document.getElementById('charCount');
        const reviewForm = document.getElementById('reviewForm');
        const ratingInputs = document.querySelectorAll('input[name="rating"]');
        const ratingFeedback = document.getElementById('ratingFeedback');
        const contentFeedback = document.getElementById('contentFeedback');
        
        // 문자 수 실시간 업데이트
        if (contentTextarea) {
            contentTextarea.addEventListener('input', function() {
                const length = this.value.length;
                charCount.textContent = length;
                
                // 유효성 검사 시각적 피드백
                if (length < 10) {
                    this.classList.add('is-invalid');
                    contentFeedback.style.display = 'block';
                } else {
                    this.classList.remove('is-invalid');
                    contentFeedback.style.display = 'none';
                }
            });
        }
        
        // URL에서 플래시 메시지 확인 및 모달 표시
        const urlParams = new URLSearchParams(window.location.search);
        const reviewStatus = urlParams.get('review_status');
        const reviewMessage = urlParams.get('review_message');
        
        if (reviewStatus && reviewMessage) {
            const decodedMessage = decodeURIComponent(reviewMessage);
            
            if (reviewStatus === 'error') {
                const reviewErrorModal = new bootstrap.Modal(document.getElementById('reviewErrorModal'));
                document.getElementById('reviewErrorMessage').textContent = decodedMessage;
                reviewErrorModal.show();
            } else if (reviewStatus === 'success' || reviewStatus === 'pending') {
                const reviewSuccessModal = new bootstrap.Modal(document.getElementById('reviewSuccessModal'));
                document.getElementById('reviewSuccessMessage').textContent = decodedMessage;
                reviewSuccessModal.show();
            }
        }
        
        // 리뷰 폼 유효성 검사 함수
        window.validateReviewForm = function() {
            let isValid = true;
            
            // 평점 확인
            let ratingSelected = false;
            ratingInputs.forEach(input => {
                if (input.checked) {
                    ratingSelected = true;
                }
            });
            
            if (!ratingSelected) {
                ratingFeedback.style.display = 'block';
                isValid = false;
            } else {
                ratingFeedback.style.display = 'none';
            }
            
            // 내용 길이 확인
            if (contentTextarea.value.length < 10) {
                contentTextarea.classList.add('is-invalid');
                contentFeedback.style.display = 'block';
                isValid = false;
            } else {
                contentTextarea.classList.remove('is-invalid');
                contentFeedback.style.display = 'none';
            }
            
            return isValid;
        };
        
        // 별점 선택 시 피드백 숨기기
        ratingInputs.forEach(input => {
            input.addEventListener('change', function() {
                ratingFeedback.style.display = 'none';
            });
        });
    });
</script>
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
            const peoplePriceRow = document.getElementById('peoplePriceRow');
            const peopleCount = document.getElementById('peopleCount');
            const peoplePrice = document.getElementById('peoplePrice');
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
                    
                    // 가격 계산에 필요한 변수들
                    const selectedPeople = parseInt(peopleSelect.value) || 0;
                    const subtotal = tourPrice * selectedPeople;
                    
                    // 포인트는 총 가격을 초과할 수 없음
                    if (value > subtotal) {
                        value = subtotal;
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
            
            // 인원 수 변경 시 가격 업데이트
            peopleSelect.addEventListener('change', function() {
                const selectedPeople = parseInt(this.value) || 0;
                
                if (selectedPeople > 0) {
                    // 인원수 가격 표시
                    peoplePriceRow.style.display = 'flex';
                    peopleCount.textContent = selectedPeople;
                    const subtotal = tourPrice * selectedPeople;
                    peoplePrice.textContent = formatPrice(subtotal);
                    
                    // 포인트 최대값 설정
                    if (pointAmountInput) {
                        pointAmountInput.max = Math.min(subtotal, userPoint);
                    }
                    
                    // 예약 버튼 활성화
                    if (bookingButton) {
                        bookingButton.disabled = false;
                    }
                } else {
                    // 인원을 선택하지 않은 경우
                    peoplePriceRow.style.display = 'none';
                    
                    // 예약 버튼 비활성화
                    if (bookingButton) {
                        bookingButton.disabled = true;
                    }
                }
                
                updateTotalPrice();
            });
            
            // 총 가격 업데이트 함수
            function updateTotalPrice() {
                const selectedPeople = parseInt(peopleSelect.value) || 0;
                let finalPrice = tourPrice * selectedPeople;
                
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