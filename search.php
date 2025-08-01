<?php
/*
 * 파일명: search.php
 * 위치: /var/www/html/travel/search.php
 * 기능: 여행 상품 검색 처리 및 결과 표시 (최종 안정 버전)
 * 작성일: 2025-05-20
 */

// 기본 파일 포함
require_once(__DIR__ . '/includes/config.php');
require_once(__DIR__ . '/includes/functions.php');
require_once(__DIR__ . '/auto_login.php');

// 현재 사용자 정보
$user = getCurrentUser();

// 기본 검색 매개변수
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$destination = isset($_GET['destination']) ? trim($_GET['destination']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$region = isset($_GET['region']) ? trim($_GET['region']) : '';
$minPrice = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (int)$_GET['min_price'] : 0;
$maxPrice = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (int)$_GET['max_price'] : 1000000;
$featured = isset($_GET['featured']) ? (int)$_GET['featured'] : 0;
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12; // 페이지당 상품 수
$offset = ($page - 1) * $limit;

// 페이지 메타 데이터
$pageTitle = empty($search) ? "여행 상품 검색" : "'{$search}' 검색 결과";
if (!empty($destination)) {
    $pageTitle .= " - {$destination}";
}
$pageDescription = "다양한 여행 상품을 검색하고 비교해보세요.";
$pageKeywords = "여행, 검색, 패키지여행, 자유여행, 여행상품";

// 기본 투어 목록과 카테고리 목록
$tours = [];
$totalCount = 0;
$totalPages = 1;

// 목적지, 카테고리, 지역 목록 (고정값)
$destinations = ['해외여행', '국내여행', '패키지여행', '자유여행', '허니문', '골프여행', '지방출발'];
$categories = ['패키지', '허니문', '골프', '휴양', '투어', '자유일정'];
$regions = ['동남아', '유럽', '미주', '일본', '중국', '호주', '제주도', '강원', '경상', '전라', '충청', '경기'];

// 정렬 필드 및 순서 결정
$sortField = 'created_at';
$sortOrder = 'DESC';

switch ($sort) {
    case 'price_low':
        $sortField = 'price';
        $sortOrder = 'ASC';
        break;
    case 'price_high':
        $sortField = 'price';
        $sortOrder = 'DESC';
        break;
    case 'rating':
        $sortField = 'rating';
        $sortOrder = 'DESC';
        break;
    case 'reviews':
        $sortField = 'review_count';
        $sortOrder = 'DESC';
        break;
    case 'oldest':
        $sortField = 'created_at';
        $sortOrder = 'ASC';
        break;
    // 기본값 newest는 이미 설정됨
}

try {
    // 데이터베이스 연결
    $pdo = getDB();
    
    // 기본 검색 쿼리
    $sql = "SELECT * FROM tours WHERE 1=1";
    $countSql = "SELECT COUNT(*) FROM tours WHERE 1=1";
    $params = [];
    
    // 검색어 조건 추가
    if (!empty($search)) {
        $sql .= " AND (title LIKE ? OR description LIKE ?)";
        $countSql .= " AND (title LIKE ? OR description LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }
    
    // 목적지 조건 추가
    if (!empty($destination)) {
        $sql .= " AND category LIKE ?";
        $countSql .= " AND category LIKE ?";
        $params[] = "%{$destination}%";
    }
    
    // 카테고리 조건 추가
    if (!empty($category)) {
        $sql .= " AND category LIKE ?";
        $countSql .= " AND category LIKE ?";
        $params[] = "%{$category}%";
    }
    
    // 지역 조건 추가
    if (!empty($region)) {
        $sql .= " AND category LIKE ?";
        $countSql .= " AND category LIKE ?";
        $params[] = "%{$region}%";
    }
    
    // 가격 범위 조건 추가
    if ($minPrice > 0) {
        $sql .= " AND price >= ?";
        $countSql .= " AND price >= ?";
        $params[] = $minPrice;
    }
    
    if ($maxPrice < 1000000) {
        $sql .= " AND price <= ?";
        $countSql .= " AND price <= ?";
        $params[] = $maxPrice;
    }
    
    // 추천 상품 조건 추가
    if ($featured == 1) {
        $sql .= " AND featured = 1";
        $countSql .= " AND featured = 1";
    }
    
    // 상태 조건 추가 (활성 상품만)
    $sql .= " AND status = 'active'";
    $countSql .= " AND status = 'active'";
    
    // 정렬 설정
    $sql .= " ORDER BY {$sortField} {$sortOrder}";
    
    // 카운트 쿼리 실행
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalCount = $countStmt->fetchColumn();
    
    // 페이지네이션 계산
    $totalPages = ceil($totalCount / $limit);
    if ($page > $totalPages && $totalPages > 0) {
        $page = $totalPages;
        $offset = ($page - 1) * $limit;
    }
    
    // 페이지네이션 추가
    $sql .= " LIMIT ?, ?";
    $params[] = $offset;
    $params[] = $limit;
    
    // 검색 쿼리 실행
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // 오류 로깅
    error_log("검색 쿼리 실행 오류: " . $e->getMessage());
    
    // 오류 메시지 설정
    $errorMessage = "데이터베이스 검색 중 오류가 발생했습니다. 잠시 후 다시 시도해주세요.";
    
    // 빈 결과로 설정
    $tours = [];
    $totalCount = 0;
    $totalPages = 1;
}

// 현재 URL 설정 (페이지네이션용)
$queryParams = $_GET;
unset($queryParams['page']);
$baseUrl = SITE_URL . '/search.php?' . http_build_query($queryParams);

// 헤더 포함
include(__DIR__ . '/templates/header.php');
?>

<div class="container">
    <div class="row">
        <!-- 필터 사이드바 -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">검색 필터</h5>
                </div>
                <div class="card-body">
                    <form action="<?php echo SITE_URL; ?>/search.php" method="GET" id="searchFilterForm">
                        <!-- 검색어 필드 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">검색어</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-search text-primary"></i>
                                </span>
                                <input type="text" name="search" class="form-control border-start-0" 
                                       value="<?php echo htmlspecialchars($search); ?>" placeholder="검색어 입력...">
                            </div>
                        </div>
                        
                        <!-- 목적지 필터 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">목적지</label>
                            <select name="destination" class="form-select">
                                <option value="">모든 목적지</option>
                                <?php foreach ($destinations as $dest): ?>
                                    <option value="<?php echo htmlspecialchars($dest); ?>" 
                                            <?php echo ($destination == $dest) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dest); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- 지역 필터 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">지역</label>
                            <select name="region" class="form-select">
                                <option value="">모든 지역</option>
                                <?php foreach ($regions as $reg): ?>
                                    <option value="<?php echo htmlspecialchars($reg); ?>" 
                                            <?php echo ($region == $reg) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($reg); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- 카테고리 필터 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">카테고리</label>
                            <select name="category" class="form-select">
                                <option value="">모든 카테고리</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>" 
                                            <?php echo ($category == $cat) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- 가격 범위 필터 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">가격 범위</label>
                            <div class="d-flex justify-content-between mb-2">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0">￦</span>
                                    <input type="number" name="min_price" class="form-control border-start-0" 
                                           value="<?php echo $minPrice; ?>" min="0" placeholder="최소">
                                </div>
                                <div class="mx-2 align-self-center">~</div>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0">￦</span>
                                    <input type="number" name="max_price" class="form-control border-start-0" 
                                           value="<?php echo $maxPrice < 1000000 ? $maxPrice : ''; ?>" placeholder="최대">
                                </div>
                            </div>
                        </div>
                        
                        <!-- 추천 상품 필터 -->
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="featuredFilter" name="featured" value="1" 
                                  <?php echo $featured ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="featuredFilter">추천 상품만 보기</label>
                        </div>
                        
                        <!-- 정렬 옵션 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">정렬</label>
                            <select name="sort" class="form-select">
                                <option value="newest" <?php echo ($sort == 'newest') ? 'selected' : ''; ?>>최신순</option>
                                <option value="price_low" <?php echo ($sort == 'price_low') ? 'selected' : ''; ?>>가격 낮은순</option>
                                <option value="price_high" <?php echo ($sort == 'price_high') ? 'selected' : ''; ?>>가격 높은순</option>
                                <option value="rating" <?php echo ($sort == 'rating') ? 'selected' : ''; ?>>평점순</option>
                                <option value="reviews" <?php echo ($sort == 'reviews') ? 'selected' : ''; ?>>리뷰 많은순</option>
                            </select>
                        </div>
                        
                        <!-- 필터 버튼 -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">검색</button>
                            <a href="<?php echo SITE_URL; ?>/search.php" class="btn btn-outline-secondary">필터 초기화</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- 검색 결과 영역 -->
        <div class="col-lg-9">
            <!-- 검색 결과 헤더 -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">
                    <?php echo htmlspecialchars($pageTitle); ?>
                    <small class="text-muted fs-6">(<?php echo number_format($totalCount); ?>개 결과)</small>
                </h2>
            </div>
            
            <?php if (isset($errorMessage)): ?>
                <!-- 오류 메시지 표시 -->
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $errorMessage; ?>
                </div>
            <?php endif; ?>
            
            <?php if (empty($tours)): ?>
                <!-- 검색 결과가 없는 경우 -->
                <div class="alert alert-info">
                    <h4 class="alert-heading"><i class="bi bi-info-circle me-2"></i>검색 결과가 없습니다</h4>
                    <p>검색어를 변경하거나 필터를 조정해보세요.</p>
                </div>
            <?php else: ?>
                <!-- 검색 결과 표시 -->
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4 mb-4">
                    <?php foreach ($tours as $tour): ?>
                        <div class="col">
                            <div class="card h-100">
                                <?php if (isset($tour['featured']) && $tour['featured'] == 1): ?>
                                    <div class="position-absolute top-0 end-0 bg-warning text-dark px-2 py-1 m-2 rounded-pill">
                                        <i class="bi bi-star-fill me-1"></i>추천
                                    </div>
                                <?php endif; ?>
                                
                                <!-- 상품 이미지 -->
                                <img src="<?php echo !empty($tour['main_image']) ? htmlspecialchars($tour['main_image']) : SITE_URL . '/assets/images/no-image.jpg'; ?>"
                                     class="card-img-top" alt="<?php echo htmlspecialchars($tour['title']); ?>" style="height: 180px; object-fit: cover;">
                                
                                <div class="card-body">
                                    <!-- 상품 제목 -->
                                    <h5 class="card-title">
                                        <a href="<?php echo SITE_URL; ?>/tour/<?php echo $tour['id']; ?>" class="text-decoration-none text-dark">
                                            <?php echo htmlspecialchars($tour['title']); ?>
                                        </a>
                                    </h5>
                                    
                                    <!-- 별점 및 리뷰 수 -->
                                    <div class="mb-2">
                                        <?php if (isset($tour['review_count']) && $tour['review_count'] > 0): ?>
                                            <span class="text-warning">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <?php if ($i <= round($tour['rating'])): ?>
                                                        <i class="bi bi-star-fill"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-star"></i>
                                                    <?php endif; ?>
                                                <?php endfor; ?>
                                            </span>
                                            <small class="text-muted">(<?php echo $tour['review_count']; ?> 리뷰)</small>
                                        <?php else: ?>
                                            <small class="text-muted">리뷰 없음</small>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- 상품 가격 -->
                                    <div class="fs-5 fw-bold text-primary mb-2">
                                        <?php echo isset($tour['price']) ? number_format($tour['price']) : '가격 문의'; ?>원
                                    </div>
                                    
                                    <!-- 상품 설명 (짧은 버전) -->
                                    <p class="card-text">
                                        <?php 
                                        if (!empty($tour['description'])) {
                                            echo mb_substr(strip_tags($tour['description']), 0, 100) . '...';
                                        } else {
                                            echo '상품 설명이 없습니다.';
                                        }
                                        ?>
                                    </p>
                                </div>
                                
                                <div class="card-footer bg-white border-top-0">
                                    <a href="<?php echo SITE_URL; ?>/tour/<?php echo $tour['id']; ?>" class="btn btn-outline-primary w-100">
                                        상세보기
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- 페이지네이션 -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="검색 결과 페이지 네비게이션">
                        <ul class="pagination justify-content-center">
                            <!-- 이전 페이지 -->
                            <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="<?php echo $baseUrl . '&page=' . ($page - 1); ?>" aria-label="이전">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                            
                            <?php
                            // 페이지 번호 표시 (현재 페이지 주변 3개)
                            $startPage = max(1, $page - 1);
                            $endPage = min($totalPages, $page + 1);
                            
                            // 페이지 번호 표시
                            for ($i = $startPage; $i <= $endPage; $i++) {
                                $activeClass = ($i == $page) ? 'active' : '';
                                echo "<li class='page-item {$activeClass}'>";
                                echo "<a class='page-link' href='{$baseUrl}&page={$i}'>{$i}</a>";
                                echo "</li>";
                            }
                            ?>
                            
                            <!-- 다음 페이지 -->
                            <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="<?php echo $baseUrl . '&page=' . ($page + 1); ?>" aria-label="다음">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// 푸터 포함
include(__DIR__ . '/templates/footer.php');
?>