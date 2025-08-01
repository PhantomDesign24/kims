<?php
/*
 * 파일명: index.php
 * 위치: /var/www/html/travel/index.php
 * 기능: 메인 페이지 (이미지 경로 수정 버전)
 * 작성일: 2025-05-19
 * 수정일: 2025-05-20
 */
 
require_once('includes/config.php');
require_once('includes/functions.php');
require_once('auto_login.php');

// 현재 사용자 정보
$user = getCurrentUser();

// 페이지 제목 설정
$pageTitle = '홈';

// 추가 CSS 및 JS 파일 설정
$extraCSS = [
    'https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css',
    SITE_URL . '/assets/css/category-styles.css'
];

$extraJS = [
    'https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.js',
    SITE_URL . '/assets/js/category-slider.js'
];

// 오류 처리를 위한 변수들
$featuredTours = [];
$latestTours = [];
$popularTours = [];

// index.php 파일의 상단에 있는 데이터 로드 부분을 다음과 같이 수정하세요

try {
    // 데이터베이스 연결
    $pdo = getDB();
    
    // 추천 상품 가져오기 (featured = 1)
    $stmt = $pdo->prepare("SELECT * FROM tours WHERE featured = 1 AND status = 'active' ORDER BY created_at DESC LIMIT 4");
    $stmt->execute();
    $featuredTours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 최신 상품 가져오기 (최근 등록 순)
    $stmt = $pdo->prepare("SELECT * FROM tours WHERE status = 'active' ORDER BY created_at DESC LIMIT 9");
    $stmt->execute();
    $latestTours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 인기 상품 가져오기 (평점 높은 순)
    $stmt = $pdo->prepare("SELECT * FROM tours WHERE status = 'active' ORDER BY rating DESC, review_count DESC LIMIT 24");
    $stmt->execute();
    $popularTours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 특가 상품 가져오기 (가격이 낮은 순)
    $stmt = $pdo->prepare("SELECT * FROM tours WHERE status = 'active' AND price < 2000000 ORDER BY price ASC LIMIT 16");
    $stmt->execute();
    $specialTours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 리뷰가 많은 상품 가져오기 (리뷰 개수 순)
    $stmt = $pdo->prepare("SELECT * FROM tours WHERE status = 'active' AND review_count > 0 ORDER BY review_count DESC LIMIT 4");
    $stmt->execute();
    $reviewedTours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 직접 카테고리 목록 생성
    $categories = [
        ['category_name' => '자유여행'],
        ['category_name' => '패키지'],
        ['category_name' => '체험+'],
        ['category_name' => '허니문']
    ];
    
    // 직접 목적지 목록 생성
    $destinations = [
        ['name' => '대만'],
        ['name' => '세부'],
        ['name' => '방콕/파타야'],
        ['name' => '코타키나발루'],
        ['name' => '다낭'],
        ['name' => '푸꾸옥'],
        ['name' => '발리']
    ];
    
} catch (PDOException $e) {
    // 오류 로깅
    error_log("메인 페이지 데이터 로드 오류: " . $e->getMessage());
    
    // 오류 발생 시 빈 배열로 초기화
    $featuredTours = [];
    $latestTours = [];
    $popularTours = [];
    $specialTours = [];
    $reviewedTours = [];
    $categories = [];
    
    // 목적지 배열은 항상 필요하므로 직접 설정
    $destinations = [
        ['name' => '대만'],
        ['name' => '세부'],
        ['name' => '방콕/파타야'],
        ['name' => '코타키나발루'],
        ['name' => '다낭'],
        ['name' => '푸꾸옥'],
        ['name' => '발리']
    ];
}

// 데이터 다양화: 섹션별로 표시되는 데이터가 다양하도록 보장
// 각 투어 배열의 ID를 추출하여 저장
$featuredIds = array_column($featuredTours, 'id');
$latestIds = array_column($latestTours, 'id');
$popularIds = array_column($popularTours, 'id');

// 최신 상품에서 추천 상품 제외 (이미 추천 섹션에 표시된 상품을 최신 섹션에서 제외)
if (!empty($featuredIds) && !empty($latestTours)) {
    $latestTours = array_filter($latestTours, function($tour) use ($featuredIds) {
        return !in_array($tour['id'], $featuredIds);
    });
    // 배열 키 재정렬
    $latestTours = array_values($latestTours);
}

// 인기 상품에서 추천 상품과 최신 상품 제외
if (!empty($featuredIds) && !empty($latestIds) && !empty($popularTours)) {
    $popularTours = array_filter($popularTours, function($tour) use ($featuredIds, $latestIds) {
        return !in_array($tour['id'], $featuredIds) && !in_array($tour['id'], $latestIds);
    });
    // 배열 키 재정렬
    $popularTours = array_values($popularTours);
}

// 데이터가 너무 적어 필터링 후 표시할 항목이 없으면, 원래 데이터 사용
if (count($latestTours) < 4) {
    $stmt = $pdo->prepare("SELECT * FROM tours WHERE status = 'active' ORDER BY created_at DESC LIMIT 8");
    $stmt->execute();
    $latestTours = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if (count($popularTours) < 4) {
    $stmt = $pdo->prepare("SELECT * FROM tours WHERE status = 'active' ORDER BY rating DESC, review_count DESC LIMIT 8");
    $stmt->execute();
    $popularTours = $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// 템플릿 포함
include('templates/header.php');
?>
<!-- 메인 배너 - 컨테이너 밖으로 이동 (전체 화면 너비 사용) -->
</main> <!-- main 태그 닫기 - 컨테이너에서 벗어나기 위함 -->

<section class="main-banner position-relative">
    <div class="single-banner">
        <img src="/img/home/bg.jpg" class="w-100" alt="여행 배너" style="width: 100%; height: 90vh; object-fit: cover;">
        <div class="banner-content position-absolute top-0 left-0 w-100 h-100 d-flex flex-column justify-content-center">
            <div class="container">
                <div class="banner-caption text-white">
                    <h1 class="display-4 fw-bold mb-3">나만의 여행을 찾아보세요!</h1>
                    <p class="fs-4 mb-4"><?php echo getSetting('COMPANY_NAME'); ?>와 함께하는 잊지 못할 여행</p>
                    <a href="<?php echo SITE_URL; ?>/search.php" class="btn btn-primary btn-lg">여행 찾기</a>
                </div>
            </div>
        </div>
    </div>
</section>

<main class="container my-4"> <!-- main 태그 다시 열기 - 다음 콘텐츠를 위한 컨테이너 생성 -->

<style>
/* 메인 배너 스타일 */
.main-banner {
    margin-bottom: 3rem;
    height: 90vh;
    padding:0;
    width: 100%;
    max-width: 100%;
    overflow: hidden;
}

.single-banner {
    position: relative;
    overflow: hidden;
    height: 100%;
    width: 100%;
}

.banner-content {
    background: linear-gradient(to right, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.4) 50%, rgba(0,0,0,0.1) 100%);
}

.banner-caption {
    max-width: 700px;
    padding: 2rem;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.6);
}

/* 모바일에서의 배너 스타일 */
@media (max-width: 767.98px) {
    .main-banner {
        height: 70vh;
    }
    
    .main-banner img {
        height: 70vh !important;
    }
    
    .banner-caption {
        padding: 1rem;
    }
    
    .banner-caption h1 {
        font-size: 1.5rem;
    }
    
    .banner-caption p {
        font-size: 1rem !important;
    }
}

/* 추천 여행 섹션 스타일 */
.featured-card {
    border-radius: 12px;
    transition: transform 0.3s;
    will-change: transform;
}

.featured-card:hover {
    transform: translateY(-8px);
}

.featured-card:hover .card-img-top {
    transform: scale(1.05);
}

.price-badge {
    font-weight: 600;
    padding: 0.35rem 0.8rem;
    border-radius: 30px;
}

/* 최신 여행 섹션 스타일 */
.latest-card {
    transition: transform 0.3s, box-shadow 0.3s;
}

.latest-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.latest-card .card-title {
    font-weight: 600;
    margin-bottom: 0.5rem;
}

/* 인기 여행 섹션 스타일 */
.popular-card {
    border-radius: 8px;
    transition: transform 0.2s;
}

.popular-card:hover {
    transform: translateY(-5px);
}
.bg-light { background:#fff !important; }
@media (min-width: 768px) {
    .popular-card .col-md-12:first-child {
        height: 180px;
    }
}

@media (max-width: 767.98px) {
    .popular-card {
        height: 120px !important;
    }
    
    .latest-card .card-img-top {
        height: 160px !important;
    }
    
    .featured-card .card-img-top {
        height: 180px !important;
    }
}
</style>

<!-- 추천 여행 섹션 (배경색 있는 특별 디자인) -->
<section class="featured-tours py-5 bg-light">
    <div class="container">
        <div class="row mb-4 align-items-center">
            <div class="col-md-8">
                <h2 class="section-title text-start mb-0"><i class="bi bi-star-fill text-warning me-2"></i> 추천 여행</h2>
                <p class="text-muted">특별히 선별된 최고의 여행 상품을 만나보세요</p>
            </div>
            <div class="col-md-4 text-end">
                <a href="<?php echo SITE_URL; ?>/search.php?featured=1" class="btn btn-outline-primary">
                    전체보기 <i class="bi bi-arrow-up-right ms-2"></i>
                </a>
            </div>
        </div>

        <?php if (empty($featuredTours)): ?>
            <div class="alert alert-info">
                <p class="mb-0">현재 추천 여행 정보가 없습니다. 곧 새로운 상품이 업데이트될 예정입니다.</p>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                <?php foreach ($featuredTours as $index => $tour): ?>
                    <div class="col">
                        <div class="card h-100 featured-card border-0 shadow-sm overflow-hidden">
                            <div class="position-relative overflow-hidden">
                                <?php if (!empty($tour['main_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($tour['main_image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($tour['title']); ?>" style="height: 220px; object-fit: cover; transition: transform 0.5s;">
                                <?php else: ?>
                                    <img src="/img/home/<?php echo (($index % 7) + 1); ?>.jpg" class="card-img-top" alt="이미지 없음" style="height: 220px; object-fit: cover; transition: transform 0.5s;">
                                <?php endif; ?>
                                <div class="featured-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-end p-3" style="background: linear-gradient(to top, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.2) 50%, rgba(0,0,0,0) 100%);">
                                    <div class="text-white w-100">
                                        <h5 class="card-title mb-2"><?php echo htmlspecialchars($tour['title']); ?></h5>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="rating">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <?php if ($i <= round($tour['rating'])): ?>
                                                        <i class="bi bi-star-fill text-warning"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-star text-warning"></i>
                                                    <?php endif; ?>
                                                <?php endfor; ?>
                                                <span class="ms-1 text-white small">(<?php echo isset($tour['review_count']) ? $tour['review_count'] : 0; ?>)</span>
                                            </div>
                                            <span class="price-badge badge bg-primary"><?php echo formatPrice($tour['price']); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <span class="badge bg-danger position-absolute top-0 end-0 m-3 py-2 px-3 rounded-pill">추천</span>
                            </div>
                            <div class="card-footer border-0 bg-white text-center p-3">
                                <a href="<?php echo SITE_URL; ?>/tour.php?id=<?php echo $tour['id']; ?>" class="btn btn-sm btn-primary w-100 rounded-pill">자세히 보기</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 인기 여행지 섹션 -->
<section class="categories my-5 py-4">
    <div class="container">
        <div class="row mb-4 align-items-center">
            <div class="col-md-8">
                <h2 class="section-title text-start mb-0"><i class="bi bi-geo-alt-fill text-danger me-2"></i> 인기 여행지</h2>
                <p class="text-muted">매력적인 목적지로 여행을 떠나보세요</p>
            </div>
            <div class="col-md-4 text-end">
                <a href="<?php echo SITE_URL; ?>/search.php" class="btn btn-outline-primary">
                    전체보기 <i class="bi bi-arrow-up-right ms-2"></i>
                </a>
            </div>
        </div>
        
        <div class="position-relative category-slider-container">
            <?php if (empty($destinations)): ?>
                <div class="alert alert-info">
                    <p class="mb-0">현재 인기 여행지 정보가 없습니다. 곧 새로운 목적지가 업데이트될 예정입니다.</p>
                </div>
            <?php else: ?>
            <div class="swiper-container" id="categorySwiper">
                <div class="swiper-wrapper">
                    <?php 
                    // 목적지별 이미지 매핑
                    $destinationMapping = [
                        '대만' => '1.jpg',
                        '세부' => '2.jpg',
                        '방콕/파타야' => '3.jpg',
                        '코타키나발루' => '4.jpg',
                        '다낭' => '5.jpg',
                        '푸꾸옥' => '6.jpg',
                        '발리' => '7.jpg',
                    ];
                    
                    // 목적지별 설명 추가
                    $destinationDescriptions = [
                        '대만' => '시간 여행이 시작되는 곳',
                        '세부' => '투명한 바다와 하얀 모래사장의 환상이 펼쳐지는 곳',
                        '방콕/파타야' => '활기 넘치는 카오산 로드에서 자유로운 여행의 진수를',
                        '코타키나발루' => '세계 3대 석양, 코타키나발루의 황홀한 저녁빛',
                        '다낭' => '아름다운 해변과 산, 역사가 어우러진 완벽한 휴가',
                        '푸꾸옥' => '잊지 못할 로맨스를 위한 최적의 장소',
                        '발리' => '발리의 찬란한 일몰 아래, 꿈같은 하루',
                    ];
                    
                    foreach ($destinations as $index => $destination):
                        $destinationName = $destination['name'];
                        $imageFile = isset($destinationMapping[$destinationName]) ? $destinationMapping[$destinationName] : '1.jpg';
                        $description = isset($destinationDescriptions[$destinationName]) ? $destinationDescriptions[$destinationName] : '';
                    ?>
                        <div class="swiper-slide">
                            <a href="<?php echo SITE_URL; ?>/search.php?destination=<?php echo urlencode($destinationName); ?>" class="text-decoration-none">
                                <div class="card category-card h-100 rounded-4 border-0 shadow-sm overflow-hidden">
                                    <div class="position-relative">
                                        <img src="/img/home/<?php echo htmlspecialchars($imageFile); ?>" class="card-img" alt="<?php echo htmlspecialchars($destinationName); ?>" loading="lazy">
                                        <div class="card-img-overlay d-flex flex-column justify-content-end">
                                            <div class="category-content text-center p-3">
                                                <h4 class="card-title text-white mb-2"><?php echo htmlspecialchars($destinationName); ?></h4>
                                                <p class="card-text text-white mb-3 category-description"><?php echo htmlspecialchars($description); ?></p>
                                                <button class="btn btn-light btn-sm w-100 rounded-pill">
                                                    <span class="fw-bold">더 알아보기</span>
                                                    <i class="bi bi-arrow-right ms-2"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="swiper-pagination mt-4"></div>
            </div>
            <div class="swiper-button-prev category-nav-btn" id="categoryPrev">
                <i class="bi bi-chevron-left"></i>
            </div>
            <div class="swiper-button-next category-nav-btn" id="categoryNext">
                <i class="bi bi-chevron-right"></i>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- 최신 여행 섹션 (심플 모던 스타일) -->
<section class="latest-tours my-5">
    <div class="container">
        <div class="row mb-4 align-items-center">
            <div class="col-md-8">
                <h2 class="section-title text-start mb-0"><i class="bi bi-calendar-check text-success me-2"></i> 최신 여행 상품</h2>
                <p class="text-muted">새롭게 등록된 여행 상품을 만나보세요</p>
            </div>
            <div class="col-md-4 text-end">
                <a href="<?php echo SITE_URL; ?>/search.php" class="btn btn-outline-primary">
                    전체보기 <i class="bi bi-arrow-up-right ms-2"></i>
                </a>
            </div>
        </div>
        
        <?php if (empty($latestTours)): ?>
            <div class="alert alert-info">
                <p class="mb-0">현재 최신 여행 상품 정보가 없습니다. 곧 새로운 상품이 업데이트될 예정입니다.</p>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-4 g-4">
                <?php foreach ($latestTours as $index => $tour): ?>
                    <div class="col">
                        <div class="card h-100 latest-card border-0">
                            <div class="position-relative">
                                <?php if (!empty($tour['main_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($tour['main_image']); ?>" class="card-img-top rounded-4" alt="<?php echo htmlspecialchars($tour['title']); ?>" style="height: 200px; object-fit: cover;">
                                <?php else: ?>
                                    <img src="/img/home/<?php echo (($index % 7) + 1); ?>.jpg" class="card-img-top rounded-4" alt="이미지 없음" style="height: 200px; object-fit: cover;">
                                <?php endif; ?>
                                <?php if (isset($tour['featured']) && $tour['featured']): ?>
                                    <span class="badge bg-danger position-absolute top-0 end-0 m-2">추천</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body px-1 py-3">
                                <h5 class="card-title text-truncate"><?php echo htmlspecialchars($tour['title']); ?></h5>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="rating small">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= round($tour['rating'])): ?>
                                                <i class="bi bi-star-fill text-warning"></i>
                                            <?php else: ?>
                                                <i class="bi bi-star text-warning"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                        <span class="ms-1 text-muted">(<?php echo isset($tour['review_count']) ? $tour['review_count'] : 0; ?>)</span>
                                    </div>
                                    <div class="price">
                                        <strong class="text-primary"><?php echo formatPrice($tour['price']); ?></strong>
                                    </div>
                                </div>
                                <a href="<?php echo SITE_URL; ?>/tour.php?id=<?php echo $tour['id']; ?>" class="stretched-link" aria-label="<?php echo htmlspecialchars($tour['title']); ?> 자세히 보기"></a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 인기 여행 섹션 (박스형 카드 디자인) -->
<section class="popular-tours py-5 bg-light">
    <div class="container">
        <div class="row mb-4 align-items-center">
            <div class="col-md-8">
                <h2 class="section-title text-start mb-0"><i class="bi bi-trophy-fill text-warning me-2"></i> 인기 여행 상품</h2>
                <p class="text-muted">여행객들의 사랑을 받는 인기 여행 상품입니다</p>
            </div>
            <div class="col-md-4 text-end">
                <div class="btn-group" role="group">
                    <a href="<?php echo SITE_URL; ?>/search.php?sort=rating" class="btn btn-outline-primary">평점순</a>
                    <a href="<?php echo SITE_URL; ?>/search.php?sort=reviews" class="btn btn-outline-primary">리뷰순</a>
                    <a href="<?php echo SITE_URL; ?>/search.php" class="btn btn-outline-primary">전체보기</a>
                </div>
            </div>
        </div>
        
        <?php if (empty($popularTours)): ?>
            <div class="alert alert-info">
                <p class="mb-0">현재 인기 여행 상품 정보가 없습니다. 곧 새로운 상품이 업데이트될 예정입니다.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach (array_slice($popularTours, 0, 4) as $index => $tour): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 popular-card border-0 shadow-sm">
                            <div class="row g-0 h-100">
                                <div class="col-4 col-md-12">
                                    <div class="position-relative h-100">
                                        <?php if (!empty($tour['main_image'])): ?>
                                            <img src="<?php echo htmlspecialchars($tour['main_image']); ?>" class="h-100 w-100" alt="<?php echo htmlspecialchars($tour['title']); ?>" style="object-fit: cover;">
                                        <?php else: ?>
                                            <img src="/img/home/<?php echo (($index % 7) + 1); ?>.jpg" class="h-100 w-100" alt="이미지 없음" style="object-fit: cover;">
                                        <?php endif; ?>
                                        <div class="position-absolute top-0 start-0 p-2">
                                            <span class="badge bg-primary rounded-pill px-3 py-2">
                                                <i class="bi bi-trophy-fill me-1"></i> TOP <?php echo $index + 1; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-8 col-md-12">
                                    <div class="card-body">
                                        <h5 class="card-title text-truncate"><?php echo htmlspecialchars($tour['title']); ?></h5>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="rating">
                                                <span class="badge bg-warning text-dark">
                                                    <i class="bi bi-star-fill me-1"></i><?php echo number_format($tour['rating'], 1); ?>
                                                </span>
                                                <span class="text-muted small ms-1">(<?php echo isset($tour['review_count']) ? $tour['review_count'] : 0; ?>)</span>
                                            </div>
                                            <strong class="text-primary"><?php echo formatPrice($tour['price']); ?></strong>
                                        </div>
                                        <a href="<?php echo SITE_URL; ?>/tour.php?id=<?php echo $tour['id']; ?>" class="btn btn-sm btn-outline-primary w-100">자세히 보기</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- 더 많은 인기 상품 -->
            <?php if (count($popularTours) > 4): ?>
                <div class="row g-4 mt-2" style="position:relative; overflow:hiddden;">
                    <?php foreach (array_slice($popularTours, 4, 4) as $index => $tour): ?>
                        <div class="col-md-3">
                            <div class="card h-100 bg-white border-0 shadow-sm overflow-hidden">
                                <div class="row g-0">
                                    <div class="col-4" style="height:100%; max-height:60px;">
                                        <?php if (!empty($tour['main_image'])): ?>
                                            <img src="<?php echo htmlspecialchars($tour['main_image']); ?>" class="img-fluid rounded-start h-100" alt="<?php echo htmlspecialchars($tour['title']); ?>" style="object-fit: cover;">
                                        <?php else: ?>
                                            <img src="/img/home/<?php echo (($index % 7) + 1); ?>.jpg" class="img-fluid rounded-start h-100" alt="이미지 없음" style="object-fit: cover;">
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-8">
                                        <div class="card-body p-2">
                                            <h6 class="card-title text-truncate small"><?php echo htmlspecialchars($tour['title']); ?></h6>
                                            <p class="card-text mb-0">
                                                <small class="text-primary fw-bold"><?php echo formatPrice($tour['price']); ?></small>
                                            </p>
                                            <div class="rating small">
                                                <i class="bi bi-star-fill text-warning"></i>
                                                <small><?php echo number_format($tour['rating'], 1); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <a href="<?php echo SITE_URL; ?>/tour.php?id=<?php echo $tour['id']; ?>" class="stretched-link" aria-label="<?php echo htmlspecialchars($tour['title']); ?> 자세히 보기"></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<!-- 특가 상품 섹션 -->
<section class="special-tours my-5">
    <div class="container">
        <div class="row mb-4 align-items-center">
            <div class="col-md-8">
                <h2 class="section-title text-start mb-0"><i class="bi bi-tags-fill text-danger me-2"></i> 특가 상품</h2>
                <p class="text-muted">가성비 좋은 특별한 가격의 여행 상품을 만나보세요</p>
            </div>
            <div class="col-md-4 text-end">
                <a href="<?php echo SITE_URL; ?>/search.php?special=1" class="btn btn-outline-primary">
                    전체보기 <i class="bi bi-arrow-up-right ms-2"></i>
                </a>
            </div>
        </div>
        
        <?php if (empty($specialTours)): ?>
            <div class="alert alert-info">
                <p class="mb-0">현재 특가 상품 정보가 없습니다. 곧 새로운 상품이 업데이트될 예정입니다.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($specialTours as $index => $tour): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 border-0 shadow-sm special-card overflow-hidden">
                            <div class="position-relative">
                                <?php if (!empty($tour['main_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($tour['main_image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($tour['title']); ?>" style="height: 180px; object-fit: cover;">
                                <?php else: ?>
                                    <img src="/img/home/<?php echo (($index % 7) + 1); ?>.jpg" class="card-img-top" alt="이미지 없음" style="height: 180px; object-fit: cover;">
                                <?php endif; ?>
                                <div class="position-absolute top-0 start-0 p-3 sale-badge">
                                    <span class="badge bg-danger p-2 rounded-pill">
                                        <i class="bi bi-lightning-fill"></i> 특가
                                    </span>
                                </div>
                            </div>
                            <div class="card-body p-3">
                                <h5 class="card-title text-truncate"><?php echo htmlspecialchars($tour['title']); ?></h5>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="rating small">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= round($tour['rating'])): ?>
                                                <i class="bi bi-star-fill text-warning"></i>
                                            <?php else: ?>
                                                <i class="bi bi-star text-warning"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                        <span class="ms-1 text-muted">(<?php echo isset($tour['review_count']) ? $tour['review_count'] : 0; ?>)</span>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="price">
                                        <del class="text-muted me-2"><?php echo formatPrice($tour['price'] * 1.2); ?></del>
                                        <strong class="text-danger fs-5"><?php echo formatPrice($tour['price']); ?></strong>
                                    </div>
                                    <a href="<?php echo SITE_URL; ?>/tour.php?id=<?php echo $tour['id']; ?>" class="btn btn-sm btn-outline-danger">
                                        상세보기
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 이벤트 배너 섹션 -->
<section class="promo-banner my-5">
    <div class="container">
        <div class="row mb-4 align-items-center">
            <div class="col-md-8">
                <h2 class="section-title text-start mb-0"><i class="bi bi-gift-fill text-danger me-2"></i> 특별한 프로모션</h2>
                <p class="text-muted">회원가입하고 특별한 혜택을 받아보세요</p>
            </div>
        </div>
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="row g-0">
                <div class="col-md-6">
                    <img src="/img/home/55.jpg" class="img-fluid" alt="프로모션 배너" style="height: 100%; object-fit: cover;">
                </div>
                <div class="col-md-6">
                    <div class="card-body h-100 d-flex flex-column justify-content-center p-4 p-md-5">
                        <h3 class="card-title fw-bold">회원가입 하고 포인트 받으세요!</h3>
                        <p class="card-text my-3">지금 회원가입을 하시면 포인트를 즉시 지급해 드립니다.</p>
                        <p class="card-text mb-4">리뷰 작성 시 추가 포인트 지급!</p>
                        <div>
                            <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-lg btn-primary rounded-pill px-5">지금 회원가입하기</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php
// 푸터 포함
include('templates/footer.php');
?>