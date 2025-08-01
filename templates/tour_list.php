<?php
/*
 * 파일명: tour_list.php
 * 위치: /var/www/html/travel/templates/tour_list.php
 * 기능: 목적지별 투어 목록 표시 템플릿
 * 작성일: 2025-05-21
 * 수정일: 2025-05-21
 */

// 페이지 제목 설정
$pageTitle = '';
if (!empty($destination)) {
    $pageTitle .= $destination;
    
    if (!empty($region)) {
        $pageTitle .= ' - ' . $region;
    }
    
    $pageTitle .= ' 여행';
} else if (!empty($region)) {
    $pageTitle = $region . ' 여행';
} else {
    $pageTitle = '투어 목록';
}

// 필터 상태 확인
$sortOption = isset($_GET['sort']) ? $_GET['sort'] : 'rating';
$priceRange = isset($_GET['price']) ? $_GET['price'] : '';
$minRating = isset($_GET['rating']) ? $_GET['rating'] : '';

// 현재 URL에서 페이지 파라미터만 제외한 베이스 URL 생성
$currentUrl = SITE_URL . '/tour?';
$queryParams = [];

if (!empty($destination)) {
    $queryParams[] = 'destination=' . urlencode($destination);
}

if (!empty($region)) {
    $queryParams[] = 'region=' . urlencode($region);
}

if (!empty($sortOption)) {
    $queryParams[] = 'sort=' . urlencode($sortOption);
}

if (!empty($priceRange)) {
    $queryParams[] = 'price=' . urlencode($priceRange);
}

if (!empty($minRating)) {
    $queryParams[] = 'rating=' . urlencode($minRating);
}

$baseUrl = $currentUrl . implode('&', $queryParams);
$pageUrl = $baseUrl . (empty($queryParams) ? '' : '&') . 'page=';

// 배경 이미지 결정
$bgImage = '';
if (!empty($destination) && file_exists(__DIR__ . '/../assets/images/destinations/' . strtolower($destination) . '.jpg')) {
    $bgImage = SITE_URL . '/assets/images/destinations/' . strtolower($destination) . '.jpg';
} else if (!empty($region) && file_exists(__DIR__ . '/../assets/images/destinations/' . strtolower($region) . '.jpg')) {
    $bgImage = SITE_URL . '/assets/images/destinations/' . strtolower($region) . '.jpg';
} else {
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($pageTitle); ?> - 여행사 웹사이트</title>
    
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
        .destination-header {
            background-size: cover;
            background-position: center;
            min-height: 250px;
            display: flex;
            align-items: center;
            padding: 30px;
            border-radius: 15px;
            position: relative;
            overflow: hidden;
            margin-bottom: 30px;
        }
        .destination-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, rgba(0,0,0,0.2), rgba(0,0,0,0.7));
            z-index: 1;
        }
        .destination-header-content {
            position: relative;
            z-index: 2;
            color: white;
        }
        .tour-card {
            transition: transform 0.2s;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            height: 100%;
        }
        .tour-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        .tour-image {
            height: 200px;
            object-fit: cover;
        }
        .tour-price {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background-color: rgba(25, 135, 84, 0.9);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: bold;
        }
        .filter-section {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            padding: 20px;
            margin-bottom: 30px;
        }
        /* 페이지네이션 스타일 수정 */
        .pagination .page-item .page-link {
            color: #198754;
            border-color: #dee2e6;
        }
        .pagination .page-item.active .page-link {
            background-color: #198754;
            border-color: #198754;
            color: white;
        }
        .pagination .page-item .page-link:hover {
            background-color: #e9ecef;
            color: #198754;
        }
        .pagination .page-item.disabled .page-link {
            color: #6c757d;
        }
    </style>
</head>
<body>
    <?php include(__DIR__ . '/../templates/header.php'); ?>
    
    <div class="container my-5">
        <!-- 플래시 메시지 표시 -->
        <?php displayFlashMessage(); ?>
        
        <!-- 목적지 헤더 -->
        <div class="destination-header" style="background-image: url('<?php echo $bgImage; ?>')">
            <div class="destination-header-content">
                <h1 class="display-4 mb-2"><?php echo h($pageTitle); ?></h1>
                <p class="lead mb-0">
                    <?php if (!empty($destination) && !empty($region)): ?>
                        최고의 <?php echo h($destination); ?> <?php echo h($region); ?> 투어 상품을 만나보세요
                    <?php elseif (!empty($destination)): ?>
                        최고의 <?php echo h($destination); ?> 투어 상품을 만나보세요
                    <?php elseif (!empty($region)): ?>
                        최고의 <?php echo h($region); ?> 투어 상품을 만나보세요
                    <?php else: ?>
                        다양한 투어 상품을 만나보세요
                    <?php endif; ?>
                </p>
            </div>
        </div>
        
        <!-- 필터 섹션 -->
        <div class="filter-section">
            <form id="filterForm" action="<?php echo SITE_URL; ?>/tour" method="GET">
                <!-- 기존 파라미터 유지 -->
                <?php if (!empty($destination)): ?>
                    <input type="hidden" name="destination" value="<?php echo h($destination); ?>">
                <?php endif; ?>
                
                <?php if (!empty($region)): ?>
                    <input type="hidden" name="region" value="<?php echo h($region); ?>">
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-3 mb-3 mb-md-0">
                        <label for="sort" class="form-label">정렬</label>
                        <select class="form-select" id="sort" name="sort">
                            <option value="rating" <?php echo $sortOption === 'rating' ? 'selected' : ''; ?>>평점 높은순</option>
                            <option value="price_low" <?php echo $sortOption === 'price_low' ? 'selected' : ''; ?>>가격 낮은순</option>
                            <option value="price_high" <?php echo $sortOption === 'price_high' ? 'selected' : ''; ?>>가격 높은순</option>
                            <option value="review" <?php echo $sortOption === 'review' ? 'selected' : ''; ?>>리뷰 많은순</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3 mb-md-0">
                        <label for="price" class="form-label">가격대</label>
                        <select class="form-select" id="price" name="price">
                            <option value="" <?php echo $priceRange === '' ? 'selected' : ''; ?>>전체</option>
                            <option value="0-50000" <?php echo $priceRange === '0-50000' ? 'selected' : ''; ?>>~5만원</option>
                            <option value="50000-100000" <?php echo $priceRange === '50000-100000' ? 'selected' : ''; ?>>5만원~10만원</option>
                            <option value="100000-200000" <?php echo $priceRange === '100000-200000' ? 'selected' : ''; ?>>10만원~20만원</option>
                            <option value="200000-" <?php echo $priceRange === '200000-' ? 'selected' : ''; ?>>20만원~</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3 mb-md-0">
                        <label for="rating" class="form-label">최소 평점</label>
                        <select class="form-select" id="rating" name="rating">
                            <option value="" <?php echo $minRating === '' ? 'selected' : ''; ?>>전체</option>
                            <option value="4.5" <?php echo $minRating === '4.5' ? 'selected' : ''; ?>>4.5 이상</option>
                            <option value="4.0" <?php echo $minRating === '4.0' ? 'selected' : ''; ?>>4.0 이상</option>
                            <option value="3.5" <?php echo $minRating === '3.5' ? 'selected' : ''; ?>>3.5 이상</option>
                            <option value="3.0" <?php echo $minRating === '3.0' ? 'selected' : ''; ?>>3.0 이상</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel me-2"></i>필터 적용
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- 투어 목록 -->
        <div class="mb-4">
            <h4 class="mb-3">
                <?php if (!empty($destination) && !empty($region)): ?>
                    <?php echo h($destination); ?> <?php echo h($region); ?> 투어
                <?php elseif (!empty($destination)): ?>
                    <?php echo h($destination); ?> 투어
                <?php elseif (!empty($region)): ?>
                    <?php echo h($region); ?> 투어
                <?php else: ?>
                    투어 목록
                <?php endif; ?>
                <span class="text-muted">(총 <?php echo $totalTours; ?>개)</span>
            </h4>
            
            <?php if (empty($tours)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    해당 조건에 맞는 투어 상품이 없습니다.
                </div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                    <?php foreach ($tours as $tour): ?>
                        <div class="col">
                            <div class="card tour-card">
                                <div class="position-relative">
                                    <img src="<?php echo h($tour['main_image']); ?>" class="card-img-top tour-image" alt="<?php echo h($tour['title']); ?>" loading="lazy">
                                    <div class="tour-price">
                                        <?php echo number_format($tour['price']); ?>원
                                    </div>
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo h($tour['title']); ?></h5>
                                    <div class="mb-2">
                                        <?php for ($i = 0; $i < 5; $i++): ?>
                                            <?php if ($i < round($tour['rating'])): ?>
                                                <i class="bi bi-star-fill text-warning"></i>
                                            <?php else: ?>
                                                <i class="bi bi-star text-warning"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                        <span class="ms-1"><?php echo number_format($tour['rating'], 1); ?></span>
                                        <span class="text-muted">(<?php echo $tour['review_count']; ?>)</span>
                                    </div>
									<div class="card-text small mb-2">
										<?php 
										// 투어 설명에서 정보 추출하기
										$description = $tour['description'];
										$displayItems = []; // 표시할 항목들
										$displaySections = []; // 각 항목의 섹션 타입
										
										// 정보 섹션 우선순위: 관광지 정보 > 포함 사항 > 숙박 정보 > 식사 정보 > 보험 정보
										$sectionPriorities = [
											'관광지 정보' => '# 관광지 정보',
											'포함 사항' => '# 포함 사항',
											'숙박 정보' => '# 숙박 정보',
											'식사 정보' => '# 식사 정보',
											'보험 정보' => '# 보험 정보',
											'불포함 사항' => '# 불포함 사항'
										];
										
										// 첫 표시될 섹션 타입
										$firstSectionType = '';
										
										// 우선순위에 따라 정보를 수집하고 최대 3개까지 채우기
										foreach ($sectionPriorities as $type => $sectionHeader) {
											if (count($displayItems) >= 3) {
												break; // 이미 3개가 찼으면 종료
											}
											
											if (preg_match('/' . preg_quote($sectionHeader, '/') . '\s*\n(.*?)(?=\s*#|$)/s', $description, $matches)) {
												$infoSection = $matches[1];
												
												// 항목 추출
												preg_match_all('/- (.*?)(?:\n|$)/', $infoSection, $pointMatches);
												if (!empty($pointMatches[1])) {
													// 첫 번째 섹션인 경우 섹션 타입 저장
													if (empty($firstSectionType)) {
														$firstSectionType = $type;
													}
													
													// 필요한 만큼 항목 추가
													$itemsNeeded = 3 - count($displayItems);
													$itemsToAdd = array_slice($pointMatches[1], 0, $itemsNeeded);
													
													foreach ($itemsToAdd as $item) {
														$displayItems[] = $item;
														$displaySections[] = $type;
													}
												}
											}
										}
										
										// 수집된 정보 표시
										if (!empty($displayItems)) {
											// 첫 번째 섹션 타입에 따른 아이콘 및 색상 선택
											$iconClass = 'bi-info-circle';
											$textClass = 'text-primary';
											
											if ($firstSectionType == '관광지 정보') {
												$iconClass = 'bi-geo-alt';
												$textClass = 'text-success';
											} elseif ($firstSectionType == '포함 사항') {
												$iconClass = 'bi-check2-all';
												$textClass = 'text-primary';
											} elseif ($firstSectionType == '불포함 사항') {
												$iconClass = 'bi-x-circle';
												$textClass = 'text-danger';
											} elseif ($firstSectionType == '숙박 정보') {
												$iconClass = 'bi-house';
												$textClass = 'text-info';
											} elseif ($firstSectionType == '식사 정보') {
												$iconClass = 'bi-cup-hot';
												$textClass = 'text-warning';
											} elseif ($firstSectionType == '보험 정보') {
												$iconClass = 'bi-shield-check';
												$textClass = 'text-secondary';
											}
											
											echo '<div class="text-muted mb-1"><i class="bi ' . $iconClass . ' me-1 ' . $textClass . '"></i> <strong>' . $firstSectionType . (count(array_unique($displaySections)) > 1 ? ' 외' : '') . ':</strong></div>';
											echo '<ul class="list-unstyled small ms-3 mb-0">';
											
											foreach ($displayItems as $index => $item) {
												// 콜론(:) 기준으로 주요 내용만 표시 (선택적)
												$parts = explode(':', $item, 2);
												$mainText = $parts[0];
												$subText = isset($parts[1]) ? ': ' . trim($parts[1]) : '';
												
												// 항목명이 너무 길면 자르기
												if (mb_strlen($mainText . $subText) > 30) {
													$mainText = mb_substr($mainText, 0, 27);
													$subText = '...';
												}
												
												// 두 번째 섹션부터는 섹션 타입을 접두어로 추가
												$prefix = '';
												if ($index > 0 && $displaySections[$index] != $displaySections[$index-1]) {
													$prefix = '<span class="text-muted">[' . $displaySections[$index] . ']</span> ';
												}
												
												echo '<li><i class="bi bi-check-circle-fill text-success me-1"></i> ' . $prefix . h($mainText . $subText) . '</li>';
											}
											echo '</ul>';
										} else {
											// 아무 정보도 찾지 못한 경우
											echo '<p class="text-muted small">상세 페이지에서 더 많은 정보를 확인하세요.</p>';
										}
										?>
									</div>
                                    <div class="d-grid">
                                        <a href="<?php echo SITE_URL; ?>/tour/<?php echo $tour['id']; ?>" class="btn btn-outline-primary">자세히 보기</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- 페이지네이션 -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-4" aria-label="페이지 네비게이션">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $pageUrl; ?>1" aria-label="처음">
                                        <span aria-hidden="true">&laquo;&laquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $pageUrl . ($page - 1); ?>" aria-label="이전">
                                        <span aria-hidden="true">&laquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php 
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            
                            for ($i = $startPage; $i <= $endPage; $i++): 
                            ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="<?php echo $pageUrl . $i; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $pageUrl . ($page + 1); ?>" aria-label="다음">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $pageUrl . $totalPages; ?>" aria-label="마지막">
                                        <span aria-hidden="true">&raquo;&raquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <!-- 추천 정보 -->
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">
                    <?php if (!empty($destination) && !empty($region)): ?>
                        <?php echo h($destination); ?> <?php echo h($region); ?> 여행 정보
                    <?php elseif (!empty($destination)): ?>
                        <?php echo h($destination); ?> 여행 정보
                    <?php elseif (!empty($region)): ?>
                        <?php echo h($region); ?> 여행 정보
                    <?php else: ?>
                        여행 정보
                    <?php endif; ?>
                </h5>
                <p class="card-text">
                    <?php if (!empty($destination) && !empty($region)): ?>
                        <?php echo h($destination); ?>의 <?php echo h($region); ?> 지역에서 즐길 수 있는 다양한 여행 상품을 통해 특별한 경험을 만들어보세요.
                    <?php elseif (!empty($destination)): ?>
                        <?php echo h($destination); ?>의 다양한 여행 상품을 통해 특별한 경험을 만들어보세요.
                    <?php elseif (!empty($region)): ?>
                        <?php echo h($region); ?>의 다양한 여행 상품을 통해 특별한 경험을 만들어보세요.
                    <?php else: ?>
                        다양한 여행 상품을 통해 특별한 경험을 만들어보세요.
                    <?php endif; ?>
                    현지 가이드와 함께하는 투어부터 자유 여행까지, 모든 스타일의 여행을 준비했습니다.
                    성수기에는 예약이 빨리 마감될 수 있으니, 미리 계획을 세우는 것이 좋습니다.
                </p>
                <p class="card-text">
                    모든 투어는 사전 예약이 필요하며, 최소 3일 전까지 취소 시 100% 환불이 가능합니다. 
                    궁금한 점이 있으시면 언제든지 고객센터로 문의해주세요.
                </p>
                <div class="text-center">
                    <a href="<?php echo SITE_URL; ?>" class="btn btn-outline-primary">
                        <i class="bi bi-house me-2"></i>메인으로 돌아가기
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <?php include(__DIR__ . '/../templates/footer.php'); ?>
    
    <!-- JavaScript 비동기 로드 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
</body>
</html>