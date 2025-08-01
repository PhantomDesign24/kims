<?php
/*
 * 파일명: tours.php
 * 위치: /var/www/html/travel/admin/templates/tours.php
 * 기능: 관리자 페이지 - 여행 상품 관리
 * 작성일: 2025-05-19
 * 수정일: 2025-05-21
 */

// 액션 확인
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// 투어 ID 확인
$tourId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 페이지 번호
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$itemsPerPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $itemsPerPage;

// 검색 파라미터
$search = isset($_GET['search']) ? $_GET['search'] : '';
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : '';
$featuredFilter = isset($_GET['featured']) ? (int)$_GET['featured'] : -1;

// 정렬 파라미터
$sortField = isset($_GET['sort']) ? $_GET['sort'] : 'id';
$sortOrder = isset($_GET['order']) ? $_GET['order'] : 'desc';

// 유효한 정렬 필드 확인
$validSortFields = ['id', 'title', 'price', 'rating', 'review_count', 'created_at'];
if (!in_array($sortField, $validSortFields)) {
    $sortField = 'id';
}

// 유효한 정렬 순서 확인
$validSortOrders = ['asc', 'desc'];
if (!in_array($sortOrder, $validSortOrders)) {
    $sortOrder = 'desc';
}

// 정렬 방향 전환 헬퍼 함수
function getOppositeSortOrder($currentOrder) {
    return $currentOrder === 'asc' ? 'desc' : 'asc';
}

// 정렬 링크 생성 헬퍼 함수
function getSortLink($field, $currentField, $currentOrder, $baseUrl) {
    $order = ($field === $currentField) ? getOppositeSortOrder($currentOrder) : 'asc';
    return $baseUrl . "&sort={$field}&order={$order}";
}

// 정렬 화살표 표시 헬퍼 함수
function getSortArrow($field, $currentField, $currentOrder) {
    if ($field !== $currentField) {
        return '<i class="bi bi-arrow-down-up text-muted"></i>';
    }
    
    return $currentOrder === 'asc' 
        ? '<i class="bi bi-sort-up-alt text-primary"></i>' 
        : '<i class="bi bi-sort-down text-primary"></i>';
}

// 필터 조건
$filters = [];
if (!empty($search)) {
    $filters['search'] = $search;
}
if (!empty($categoryFilter)) {
    $filters['category'] = $categoryFilter;
}
if ($featuredFilter !== -1) {
    $filters['featured'] = $featuredFilter;
}

// 데이터베이스 연결
$pdo = getDB();

// 투어 상품 생성/수정 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 필수 필드 검증
        if (empty($_POST['title'])) {
            throw new Exception('상품명을 입력하세요.');
        }
        
        if (!isset($_POST['price']) || !is_numeric($_POST['price']) || (int)$_POST['price'] < 0) {
            throw new Exception('유효한 가격을 입력하세요.');
        }
        
        // 카테고리 처리
        $categories = isset($_POST['categories']) ? $_POST['categories'] : [];
        if (empty($categories)) {
            throw new Exception('최소 하나 이상의 카테고리를 선택하세요.');
        }
        
        // 추천 상품 여부
        $featured = isset($_POST['featured']) ? 1 : 0;
        
        // 상태 값 검증
        $status = in_array($_POST['status'], ['active', 'inactive']) ? $_POST['status'] : 'active';
        
        // 투어 상품 ID 생성 (신규 추가인 경우)
        $tourOriginalId = '';
        if ($action === 'add') {
            $tourOriginalId = 'TOUR_' . date('YmdHis') . '_' . substr(md5(uniqid()), 0, 6);
        }
        
        // 이미지 URL 처리
        $mainImage = $_POST['main_image'] ?? '';
        $imageUrls = isset($_POST['image_urls']) ? explode("\n", trim($_POST['image_urls'])) : [];
        $imageUrls = array_map('trim', $imageUrls);
        $imageUrls = array_filter($imageUrls, function($url) {
            return !empty($url);
        });
        
        // 추가 이미지가 없으면 메인 이미지만 사용
        if (empty($imageUrls) && !empty($mainImage)) {
            $imageUrls[] = $mainImage;
        }
        
        if ($action === 'add') {
            // 새 투어 상품 추가
            $stmt = $pdo->prepare("
                INSERT INTO tours (
                    tour_id, title, price, description, category, 
                    main_image, images, featured, status, created_at, updated_at
                ) VALUES (
                    :tour_id, :title, :price, :description, :category,
                    :main_image, :images, :featured, :status, NOW(), NOW()
                )
            ");
            
            $stmt->execute([
                'tour_id' => $tourOriginalId,
                'title' => $_POST['title'],
                'price' => (int)$_POST['price'],
                'description' => $_POST['description'] ?? '',
                'category' => json_encode($categories),
                'main_image' => $mainImage,
                'images' => json_encode($imageUrls),
                'featured' => $featured,
                'status' => $status
            ]);
            
            $tourId = $pdo->lastInsertId();
            setFlashMessage('success', '새 여행 상품이 성공적으로 추가되었습니다.');
        } else {
            // 기존 투어 상품 수정
            $stmt = $pdo->prepare("
                UPDATE tours SET
                    title = :title,
                    price = :price,
                    description = :description,
                    category = :category,
                    main_image = :main_image,
                    images = :images,
                    featured = :featured,
                    status = :status,
                    updated_at = NOW()
                WHERE id = :id
            ");
            
            $stmt->execute([
                'title' => $_POST['title'],
                'price' => (int)$_POST['price'],
                'description' => $_POST['description'] ?? '',
                'category' => json_encode($categories),
                'main_image' => $mainImage,
                'images' => json_encode($imageUrls),
                'featured' => $featured,
                'status' => $status,
                'id' => $tourId
            ]);
            
            setFlashMessage('success', '여행 상품이 성공적으로 수정되었습니다.');
        }
        
        redirect("index.php?tab=tours&action=view&id={$tourId}");
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        if ($action === 'add') {
            redirect("index.php?tab=tours&action=add");
        } else {
            redirect("index.php?tab=tours&action=edit&id={$tourId}");
        }
    }
}

// 투어 상품 삭제 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_tour'])) {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 투어 ID 확인
        $deleteTourId = isset($_POST['tour_id']) ? (int)$_POST['tour_id'] : 0;
        if ($deleteTourId <= 0) {
            throw new Exception('유효하지 않은 상품 ID입니다.');
        }
        
        // 예약 확인
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE tour_id = :tour_id");
        $stmt->execute(['tour_id' => $deleteTourId]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception('이 상품에 대한 예약 내역이 있어 삭제할 수 없습니다.');
        }
        
        // 상품 삭제
        $stmt = $pdo->prepare("DELETE FROM tours WHERE id = :id");
        $stmt->execute(['id' => $deleteTourId]);
        
        setFlashMessage('success', '여행 상품이 성공적으로 삭제되었습니다.');
        redirect("index.php?tab=tours");
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        redirect("index.php?tab=tours&action=view&id={$deleteTourId}");
    }
}

// 추천 상품 토글 처리
if ($action === 'toggle_featured' && $tourId > 0) {
    try {
        // 현재 추천 상태 확인
        $stmt = $pdo->prepare("SELECT featured FROM tours WHERE id = :id");
        $stmt->execute(['id' => $tourId]);
        $featured = $stmt->fetchColumn();
        
        // 상태 토글
        $newFeatured = $featured ? 0 : 1;
        
        // 업데이트
        $stmt = $pdo->prepare("UPDATE tours SET featured = :featured WHERE id = :id");
        $stmt->execute([
            'featured' => $newFeatured,
            'id' => $tourId
        ]);
        
        setFlashMessage('success', $newFeatured ? '추천 상품으로 설정되었습니다.' : '추천 상품에서 해제되었습니다.');
        redirect("index.php?tab=tours&action=list");
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        redirect("index.php?tab=tours&action=list");
    }
}

// 모든 카테고리 가져오기
function getAllCategoriesWithCount() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT 
                JSON_UNQUOTE(category_value) as category_name,
                COUNT(*) as tour_count
            FROM 
                tours t,
                JSON_TABLE(
                    t.category,
                    '$[*]' COLUMNS (
                        category_value VARCHAR(100) PATH '$'
                    )
                ) as j
            GROUP BY category_value
            ORDER BY tour_count DESC
        ");
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// 베이스 URL 생성 (정렬, 필터링, 페이지네이션에 사용)
$baseUrl = "index.php?tab=tours";
if (!empty($search)) {
    $baseUrl .= "&search=" . urlencode($search);
}
if (!empty($categoryFilter)) {
    $baseUrl .= "&category=" . urlencode($categoryFilter);
}
if ($featuredFilter !== -1) {
    $baseUrl .= "&featured=" . $featuredFilter;
}
?>

<?php if ($action === 'list'): ?>
    <!-- 투어 상품 목록 -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-globe me-2"></i> 여행 상품 목록</h5>
            <div>
<!--                 <a href="index.php?tab=tours&action=sync" class="btn btn-outline-secondary me-2" data-bs-toggle="tooltip" title="API 데이터 동기화">
                    <i class="bi bi-arrow-repeat"></i> 데이터 동기화
                </a> -->
                <a href="index.php?tab=tours&action=add" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> 상품 추가
                </a>
            </div>
        </div>
        <div class="card-body">
            <!-- 검색 및 필터 -->
            <form action="index.php" method="GET" class="mb-4">
                <input type="hidden" name="tab" value="tours">
                <div class="row">
                    <div class="col-md-5 mb-2">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-search text-primary"></i>
                            </span>
                            <input type="text" name="search" class="form-control border-start-0" placeholder="상품명 검색..." value="<?php echo h($search); ?>">
                            <button type="submit" class="btn btn-primary">검색</button>
                        </div>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-tag text-primary"></i>
                            </span>
                            <select name="category" class="form-select border-start-0">
                                <option value="">카테고리 전체</option>
                                <?php 
                                $categories = getAllCategoriesWithCount();
                                foreach ($categories as $cat):
                                ?>
                                    <option value="<?php echo h($cat['category_name']); ?>" <?php echo $categoryFilter === $cat['category_name'] ? 'selected' : ''; ?>>
                                        <?php echo h($cat['category_name']); ?> (<?php echo (int)$cat['tour_count']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-star text-primary"></i>
                            </span>
                            <select name="featured" class="form-select border-start-0">
                                <option value="-1">추천 상품 전체</option>
                                <option value="1" <?php echo $featuredFilter === 1 ? 'selected' : ''; ?>>추천 상품만</option>
                                <option value="0" <?php echo $featuredFilter === 0 ? 'selected' : ''; ?>>일반 상품만</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
                        <a href="index.php?tab=tours" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> 필터 초기화
                        </a>
                    </div>
                </div>
            </form>
            
            <?php
            // 현재 정렬 정보에 따라 투어 목록 조회를 위한 정렬 문자열 생성
            $orderBy = $sortField . ' ' . strtoupper($sortOrder);
            
            // 데이터 조회
            try {
                // 전체 투어 수 조회
                $totalItems = getTotalTours($filters);
                $totalPages = ceil($totalItems / $itemsPerPage);
                
                // 투어 목록 조회
                $tours = getTours($filters, $itemsPerPage, $offset, $orderBy);
            } catch (Exception $e) {
                echo '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i> 데이터를 불러오는 중 오류가 발생했습니다: ' . h($e->getMessage()) . '</div>';
                $tours = [];
                $totalItems = 0;
                $totalPages = 0;
            }
            ?>
            
            <?php if ($totalItems > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th style="width: 60px">
                                    <a href="<?php echo getSortLink('id', $sortField, $sortOrder, $baseUrl); ?>" class="text-decoration-none">
                                        ID <?php echo getSortArrow('id', $sortField, $sortOrder); ?>
                                    </a>
                                </th>
                                <th style="width: 80px">이미지</th>
                                <th>
                                    <a href="<?php echo getSortLink('title', $sortField, $sortOrder, $baseUrl); ?>" class="text-decoration-none">
                                        상품명 <?php echo getSortArrow('title', $sortField, $sortOrder); ?>
                                    </a>
                                </th>
                                <th>카테고리</th>
                                <th>
                                    <a href="<?php echo getSortLink('price', $sortField, $sortOrder, $baseUrl); ?>" class="text-decoration-none">
                                        가격 <?php echo getSortArrow('price', $sortField, $sortOrder); ?>
                                    </a>
                                </th>
                                <th>추천</th>
                                <th>상태</th>
                                <th>
                                    <a href="<?php echo getSortLink('rating', $sortField, $sortOrder, $baseUrl); ?>" class="text-decoration-none">
                                        평점 <?php echo getSortArrow('rating', $sortField, $sortOrder); ?>
                                    </a>
                                </th>
                                <th>관리</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tours as $tour): ?>
                                <tr>
                                    <td><?php echo h($tour['id']); ?></td>
                                    <td>
                                        <?php if (!empty($tour['main_image'])): ?>
                                            <img src="<?php echo h($tour['main_image']); ?>" alt="<?php echo h($tour['title']); ?>" class="img-thumbnail" width="60">
                                        <?php else: ?>
                                            <div class="text-center text-muted">
                                                <i class="bi bi-image" style="font-size: 2rem;"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="index.php?tab=tours&action=view&id=<?php echo $tour['id']; ?>">
                                            <?php echo h($tour['title']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php
                                        $tourCategories = json_decode($tour['category'] ?? '[]', true);
                                        foreach ($tourCategories as $cat) {
                                            echo '<span class="badge bg-secondary me-1">' . h($cat) . '</span>';
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo formatPrice($tour['price']); ?></td>
                                    <td>
                                        <a href="index.php?tab=tours&action=toggle_featured&id=<?php echo $tour['id']; ?>" class="text-decoration-none">
                                            <?php if ($tour['featured']): ?>
                                                <span class="badge bg-warning">
                                                    <i class="bi bi-star-fill"></i> 추천
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">
                                                    <i class="bi bi-star"></i> 일반
                                                </span>
                                            <?php endif; ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($tour['status'] === 'active'): ?>
                                            <span class="badge bg-success">활성</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">비활성</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($tour['review_count'] > 0): ?>
                                            <span class="text-warning">
                                                <?php echo str_repeat('★', min(5, round($tour['rating']))); ?>
                                                <?php echo str_repeat('☆', 5 - min(5, round($tour['rating']))); ?>
                                            </span>
                                            <span class="ms-1">(<?php echo $tour['review_count']; ?>)</span>
                                        <?php else: ?>
                                            <span class="text-muted">리뷰 없음</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="index.php?tab=tours&action=view&id=<?php echo $tour['id']; ?>" class="btn btn-primary" title="상세보기">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="index.php?tab=tours&action=edit&id=<?php echo $tour['id']; ?>" class="btn btn-warning" title="수정">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="페이지 네비게이션">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $baseUrl; ?>&page=1&sort=<?php echo $sortField; ?>&order=<?php echo $sortOrder; ?>" aria-label="처음">
                                        <span aria-hidden="true">&laquo;&laquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $baseUrl; ?>&page=<?php echo $page - 1; ?>&sort=<?php echo $sortField; ?>&order=<?php echo $sortOrder; ?>" aria-label="이전">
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
                                    <a class="page-link" href="<?php echo $baseUrl; ?>&page=<?php echo $i; ?>&sort=<?php echo $sortField; ?>&order=<?php echo $sortOrder; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $baseUrl; ?>&page=<?php echo $page + 1; ?>&sort=<?php echo $sortField; ?>&order=<?php echo $sortOrder; ?>" aria-label="다음">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $baseUrl; ?>&page=<?php echo $totalPages; ?>&sort=<?php echo $sortField; ?>&order=<?php echo $sortOrder; ?>" aria-label="마지막">
                                        <span aria-hidden="true">&raquo;&raquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="alert alert-info">
                    <?php
                    if (!empty($search) || !empty($categoryFilter) || $featuredFilter !== -1) {
                        echo '<i class="bi bi-info-circle me-2"></i> 검색 결과가 없습니다. 다른 검색어나 필터를 사용해보세요.';
                    } else {
                        echo '<i class="bi bi-info-circle me-2"></i> 등록된 여행 상품이 없습니다. 상품을 추가해보세요.';
                    }
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($action === 'view' && $tourId > 0): ?>
    <!-- 투어 상품 상세 보기 -->
    <?php
    try {
        $tour = getTourById($tourId);
        
        if (!$tour) {
            throw new Exception('존재하지 않는 상품입니다.');
        }
        
        // 예약 수 확인
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE tour_id = :tour_id");
        $stmt->execute(['tour_id' => $tourId]);
        $bookingCount = $stmt->fetchColumn();
        
        // 리뷰 목록 가져오기 (최근 5개)
        $reviews = getTourReviews($tourId, 5);
    } catch (Exception $e) {
        echo '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i> ' . h($e->getMessage()) . '</div>';
        echo '<div class="text-center my-3"><a href="index.php?tab=tours" class="btn btn-primary">상품 목록으로 돌아가기</a></div>';
        // 함수 종료
        return;
    }
    
    // 카테고리 배열 처리
    $tourCategories = json_decode($tour['category'] ?? '[]', true);
    
    // 이미지 배열 처리
    $tourImages = json_decode($tour['images'] ?? '[]', true);
    ?>
    
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-globe me-2"></i> 여행 상품 상세 정보</h5>
            <div>
                <a href="index.php?tab=tours" class="btn btn-outline-secondary me-2">
                    <i class="bi bi-arrow-left"></i> 목록으로
                </a>
                <a href="index.php?tab=tours&action=edit&id=<?php echo $tourId; ?>" class="btn btn-warning">
                    <i class="bi bi-pencil"></i> 수정
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-5 mb-4">
                    <?php if (!empty($tour['main_image'])): ?>
                        <img src="<?php echo h($tour['main_image']); ?>" alt="<?php echo h($tour['title']); ?>" class="img-fluid rounded mb-3">
                        
                        <?php if (count($tourImages) > 1): ?>
                            <div class="row">
                                <?php foreach (array_slice($tourImages, 0, 6) as $img): ?>
                                    <div class="col-4 mb-3">
                                        <img src="<?php echo h($img); ?>" alt="" class="img-thumbnail">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center p-5 bg-light rounded">
                            <i class="bi bi-image" style="font-size: 5rem;"></i>
                            <p class="mt-3">이미지가 없습니다</p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-3">
                        <h6><i class="bi bi-tag me-2"></i> 상태</h6>
                        <p>
                            <?php if ($tour['status'] === 'active'): ?>
                                <span class="badge bg-success">활성</span>
                            <?php else: ?>
                                <span class="badge bg-danger">비활성</span>
                            <?php endif; ?>
                            
                            <?php if ($tour['featured']): ?>
                                <span class="badge bg-warning ms-2">
                                    <i class="bi bi-star-fill"></i> 추천 상품
                                </span>
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <div class="mt-3">
                        <h6><i class="bi bi-graph-up me-2"></i> 통계</h6>
                        <p>
                            <i class="bi bi-calendar-check"></i> 예약 수: 
                            <a href="index.php?tab=bookings&tour_id=<?php echo $tourId; ?>"><?php echo number_format($bookingCount); ?>건</a>
                        </p>
                        <p>
                            <i class="bi bi-star"></i> 리뷰: 
                            <?php if ($tour['review_count'] > 0): ?>
                                <span class="text-warning">
                                    <?php echo str_repeat('★', min(5, round($tour['rating']))); ?>
                                    <?php echo str_repeat('☆', 5 - min(5, round($tour['rating']))); ?>
                                </span>
                                <a href="index.php?tab=reviews&tour_id=<?php echo $tourId; ?>" class="ms-1">
                                    (<?php echo $tour['review_count']; ?>건)
                                </a>
                            <?php else: ?>
                                <span class="text-muted">없음</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                
                <div class="col-md-7">
                    <table class="table table-bordered">
                        <tr>
                            <th style="width: 150px;">상품 ID</th>
                            <td><?php echo h($tour['id']); ?></td>
                        </tr>
                        <tr>
                            <th>원본 ID</th>
                            <td><?php echo h($tour['tour_id']); ?></td>
                        </tr>
                        <tr>
                            <th>상품명</th>
                            <td><?php echo h($tour['title']); ?></td>
                        </tr>
                        <tr>
                            <th>카테고리</th>
                            <td>
                                <?php foreach ($tourCategories as $cat): ?>
                                    <span class="badge bg-secondary me-1"><?php echo h($cat); ?></span>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>가격</th>
                            <td><?php echo formatPrice($tour['price']); ?></td>
                        </tr>
                        <tr>
                            <th>상세 설명</th>
                            <td>
                                <?php if (!empty($tour['description'])): ?>
                                    <div class="tour-description">
                                        <?php echo nl2br(h($tour['description'])); ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">설명이 없습니다.</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>등록일</th>
                            <td><?php echo formatDate($tour['created_at'], true); ?></td>
                        </tr>
                        <tr>
                            <th>최근 수정일</th>
                            <td><?php echo formatDate($tour['updated_at'], true); ?></td>
                        </tr>
                    </table>
                    
                    <!-- 리뷰 요약 -->
                    <div class="card mt-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="bi bi-star me-2"></i> 최근 리뷰</h6>
                            <a href="index.php?tab=reviews&tour_id=<?php echo $tourId; ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-list-ul me-1"></i> 모든 리뷰 보기
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (count($reviews) > 0): ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($reviews as $review): ?>
                                        <li class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?php echo h($review['user_name']); ?></strong>
                                                    <small class="text-muted ms-2"><?php echo formatDate($review['created_at']); ?></small>
                                                </div>
                                                <div class="text-warning">
                                                    <?php echo str_repeat('★', $review['rating']); ?>
                                                    <?php echo str_repeat('☆', 5 - $review['rating']); ?>
                                                </div>
                                            </div>
                                            <p class="mt-2 mb-0"><?php echo nl2br(h($review['content'])); ?></p>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <div class="text-center p-3">
                                    <p class="text-muted mb-0">아직 리뷰가 없습니다.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- 상품 삭제 폼 -->
                    <form action="" method="POST" class="mt-4" onsubmit="return confirm('정말로 이 상품을 삭제하시겠습니까? 이 작업은 되돌릴 수 없습니다.');">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="delete_tour" value="1">
                        <input type="hidden" name="tour_id" value="<?php echo $tourId; ?>">
                        <button type="submit" class="btn btn-danger" <?php echo $bookingCount > 0 ? 'disabled' : ''; ?>>
                            <i class="bi bi-trash"></i> 상품 삭제
                        </button>
                        <?php if ($bookingCount > 0): ?>
                            <small class="text-muted ms-2">예약이 있는 상품은 삭제할 수 없습니다.</small>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php elseif (($action === 'add') || ($action === 'edit' && $tourId > 0)): ?>
    <!-- 투어 상품 추가/수정 폼 -->
    <?php
    $tour = null;
    $pageTitle = '새 여행 상품 추가';
    $formAction = "index.php?tab=tours&action=add";
    $tourCategories = [];
    $tourImages = [];
    
    if ($action === 'edit') {
        try {
            $tour = getTourById($tourId);
            
            if (!$tour) {
                throw new Exception('존재하지 않는 상품입니다.');
            }
            
            $pageTitle = '여행 상품 수정';
            $formAction = "index.php?tab=tours&action=edit&id={$tourId}";
            
            // 카테고리 배열 처리
            $tourCategories = json_decode($tour['category'] ?? '[]', true);
            
            // 이미지 배열 처리
            $tourImages = json_decode($tour['images'] ?? '[]', true);
            
        } catch (Exception $e) {
            echo '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i> ' . h($e->getMessage()) . '</div>';
            echo '<div class="text-center my-3"><a href="index.php?tab=tours" class="btn btn-primary">상품 목록으로 돌아가기</a></div>';
            // 함수 종료
            return;
        }
    }
    
    // 모든 카테고리 가져오기
    $allCategories = getAllCategoriesWithCount();
    ?>
    
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i> <?php echo $pageTitle; ?></h5>
            <a href="<?php echo $action === 'edit' ? "index.php?tab=tours&action=view&id={$tourId}" : "index.php?tab=tours"; ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> <?php echo $action === 'edit' ? '상세정보로' : '목록으로'; ?>
            </a>
        </div>
        <div class="card-body">
            <form action="<?php echo $formAction; ?>" method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="row mb-3">
                    <label for="title" class="col-sm-2 col-form-label">상품명 <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-type text-primary"></i>
                            </span>
                            <input type="text" class="form-control border-start-0" id="title" name="title" value="<?php echo $tour ? h($tour['title']) : ''; ?>" required>
                        </div>
                        <div class="invalid-feedback">상품명을 입력하세요.</div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="price" class="col-sm-2 col-form-label">가격 <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-currency-dollar text-primary"></i>
                            </span>
                            <input type="number" class="form-control border-start-0" id="price" name="price" value="<?php echo $tour ? (int)$tour['price'] : ''; ?>" min="0" required>
                            <span class="input-group-text">원</span>
                        </div>
                        <div class="invalid-feedback">유효한 가격을 입력하세요.</div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label class="col-sm-2 col-form-label">카테고리 <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <div class="row">
                            <?php foreach ($allCategories as $category): ?>
                                <div class="col-md-4 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="categories[]" 
                                               value="<?php echo h($category['category_name']); ?>" 
                                               id="category_<?php echo md5($category['category_name']); ?>"
                                               <?php echo in_array($category['category_name'], $tourCategories) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="category_<?php echo md5($category['category_name']); ?>">
                                            <?php echo h($category['category_name']); ?> (<?php echo (int)$category['tour_count']; ?>)
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-2">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-plus-circle text-primary"></i>
                                </span>
                                <input type="text" id="new_category" class="form-control border-start-0" placeholder="새 카테고리 추가">
                                <button type="button" class="btn btn-outline-secondary" id="add_category">추가</button>
                            </div>
                            <small class="text-muted">새 카테고리를 추가하려면 이름을 입력하고 '추가' 버튼을 클릭하세요.</small>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="main_image" class="col-sm-2 col-form-label">메인 이미지 URL</label>
                    <div class="col-sm-10">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-image text-primary"></i>
                            </span>
                            <input type="url" class="form-control border-start-0" id="main_image" name="main_image" value="<?php echo $tour ? h($tour['main_image']) : ''; ?>">
                        </div>
                        <small class="text-muted">메인 이미지의 URL을 입력하세요.</small>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="image_urls" class="col-sm-2 col-form-label">추가 이미지 URL</label>
                    <div class="col-sm-10">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-images text-primary"></i>
                            </span>
                            <textarea class="form-control border-start-0" id="image_urls" name="image_urls" rows="4" placeholder="각 URL을 줄바꿈으로 구분하여 입력하세요."><?php
                                if (!empty($tourImages)) {
                                    echo h(implode("\n", $tourImages));
                                }
                            ?></textarea>
                        </div>
                        <small class="text-muted">각 이미지 URL을 한 줄에 하나씩 입력하세요.</small>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="description" class="col-sm-2 col-form-label">상세 설명</label>
                    <div class="col-sm-10">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-file-text text-primary"></i>
                            </span>
                            <textarea class="form-control border-start-0" id="description" name="description" rows="8"><?php echo $tour ? h($tour['description']) : ''; ?></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="status" class="col-sm-2 col-form-label">상태</label>
                    <div class="col-sm-10">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-toggle-on text-primary"></i>
                            </span>
                            <select class="form-select border-start-0" id="status" name="status">
                                <option value="active" <?php echo ($tour && $tour['status'] === 'active') ? 'selected' : ''; ?>>활성</option>
                                <option value="inactive" <?php echo ($tour && $tour['status'] === 'inactive') ? 'selected' : ''; ?>>비활성</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-sm-2">추천 상품</div>
                    <div class="col-sm-10">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="featured" name="featured" <?php echo ($tour && $tour['featured']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="featured">
                                이 상품을 추천 상품으로 표시합니다.
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-sm-10 offset-sm-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i> <?php echo $action === 'edit' ? '수정하기' : '추가하기'; ?>
                        </button>
                        <a href="<?php echo $action === 'edit' ? "index.php?tab=tours&action=view&id={$tourId}" : "index.php?tab=tours"; ?>" class="btn btn-outline-secondary ms-2">
                            <i class="bi bi-x-lg"></i> 취소
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // 새 카테고리 추가 기능
        document.addEventListener('DOMContentLoaded', function() {
            const newCategoryInput = document.getElementById('new_category');
            const addCategoryBtn = document.getElementById('add_category');
            
            addCategoryBtn.addEventListener('click', function() {
                const categoryName = newCategoryInput.value.trim();
                
                if (categoryName) {
                    // 이미 존재하는 카테고리인지 확인
                    const existingCategory = document.querySelector(`input[name="categories[]"][value="${categoryName}"]`);
                    
                    if (existingCategory) {
                        // 이미 존재하면 체크
                        existingCategory.checked = true;
                        alert('이미 존재하는 카테고리입니다.');
                    } else {
                        // 새 카테고리 체크박스 추가
                        const categoriesContainer = document.querySelector('.row.mb-3 .row');
                        
                        const colDiv = document.createElement('div');
                        colDiv.className = 'col-md-4 mb-2';
                        
                        const formCheck = document.createElement('div');
                        formCheck.className = 'form-check';
                        
                        const inputId = 'category_' + Date.now();
                        
                        const input = document.createElement('input');
                        input.className = 'form-check-input';
                        input.type = 'checkbox';
                        input.name = 'categories[]';
                        input.value = categoryName;
                        input.id = inputId;
                        input.checked = true;
                        
                        const label = document.createElement('label');
                        label.className = 'form-check-label';
                        label.htmlFor = inputId;
                        label.textContent = categoryName + ' (새 카테고리)';
                        
                        formCheck.appendChild(input);
                        formCheck.appendChild(label);
                        colDiv.appendChild(formCheck);
                        categoriesContainer.appendChild(colDiv);
                        
                        // 입력 필드 초기화
                        newCategoryInput.value = '';
                    }
                } else {
                    alert('카테고리 이름을 입력하세요.');
                }
            });
            
            // Enter 키로도 카테고리 추가
            newCategoryInput.addEventListener('keyup', function(event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    addCategoryBtn.click();
                }
            });
        });
    </script>

<?php elseif ($action === 'sync'): ?>
    <!-- API 데이터 동기화 페이지 (최적화 버전) -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-arrow-repeat me-2"></i> API 데이터 동기화</h5>
            <a href="index.php?tab=tours" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> 목록으로
            </a>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <h5 class="alert-heading">⚡ 최적화된 데이터 동기화</h5>
                <p>Messe Tour API에서 최신 투어 정보를 가져와 로컬 데이터베이스와 동기화합니다.</p>
                <div class="row">
                    <div class="col-md-6">
                        <h6>✅ 성능 최적화</h6>
                        <ul class="mb-0">
                            <li>실행 시간 제한 해제</li>
                            <li>배치 처리로 효율성 증대</li>
                            <li>메모리 사용량 최적화</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>🚀 처리 속도</h6>
                        <ul class="mb-0">
                            <li>페이지당 약 10-15초</li>
                            <li>리뷰 포함 시 약 20-30초</li>
                            <li>실시간 진행 상황 표시</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <?php
            // 동기화 처리
            if (isset($_POST['start_sync'])) {
                try {
                    // 실행 시간 제한 해제 및 메모리 증가
                    ini_set('max_execution_time', 0);
                    ini_set('memory_limit', '512M');
                    
                    // 출력 버퍼링 설정
                    if (ob_get_level()) {
                        ob_end_flush();
                    }
                    ob_start();
                    
                    echo '<div class="alert alert-info">';
                    echo '<h5><i class="bi bi-hourglass-split me-2"></i>동기화 진행 중...</h5>';
                    echo '<div class="progress mb-3">';
                    echo '<div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 10%"></div>';
                    echo '</div>';
                    echo '<div id="sync-status">동기화를 시작합니다...</div>';
                    echo '</div>';
                    
                    // 즉시 출력
                    if (ob_get_level()) {
                        ob_flush();
                        flush();
                    }
                    
                    // 옵션 읽기
                    $includeReviews = isset($_POST['include_reviews']) ? true : false;
                    $maxPages = isset($_POST['max_pages']) ? max(1, min(20, (int)$_POST['max_pages'])) : 3; // 최대 20페이지로 제한
                    $syncMethod = isset($_POST['sync_method']) ? $_POST['sync_method'] : 'api';
                    
                    // 안전한 최대 페이지 설정
                    if ($maxPages > 10) {
                        echo '<script>document.getElementById("sync-status").innerHTML = "⚠️ 안전을 위해 최대 10페이지로 제한합니다...";</script>';
                        if (ob_get_level()) {
                            ob_flush();
                            flush();
                        }
                        $maxPages = 10;
                    }
                    
                    // 동시화 시작 메시지
                    echo '<script>';
                    echo 'document.getElementById("sync-status").innerHTML = "🔄 ' . $maxPages . '페이지 처리 중' . ($includeReviews ? ' (리뷰 포함)' : '') . '...";';
                    echo '</script>';
                    if (ob_get_level()) {
                        ob_flush();
                        flush();
                    }
                    
                    $startTime = time();
                    
                    // 동기화 실행
                    if ($syncMethod === 'api') {
                        $result = syncAllToursFromAPI('api', $includeReviews, $maxPages);
                    } else {
                        $result = syncAllToursFromAPI(); // 기존 파일 방식
                    }
                    
                    $executionTime = time() - $startTime;
                    
                    // 진행 상황 100% 업데이트
                    echo '<script>';
                    echo 'document.querySelector(".progress-bar").style.width = "100%";';
                    echo 'document.querySelector(".progress-bar").classList.remove("progress-bar-animated");';
                    echo '</script>';
                    
                    if ($result['success']) {
                        echo '<script>document.getElementById("sync-status").innerHTML = "✅ 동기화 완료!";</script>';
                        if (ob_get_level()) {
                            ob_flush();
                            flush();
                        }
                        
                        echo '<div class="alert alert-success mt-3">';
                        echo '<h5 class="alert-heading">🎉 동기화 성공!</h5>';
                        echo '<p>데이터가 성공적으로 동기화되었습니다. (소요시간: ' . $executionTime . '초)</p>';
                        
                        echo '<div class="row">';
                        echo '<div class="col-md-6">';
                        echo '<h6>📊 처리 결과</h6>';
                        echo '<ul class="list-unstyled">';
                        echo '<li><i class="bi bi-check-circle text-success me-2"></i><strong>처리된 항목:</strong> ' . number_format($result['processed']) . '개</li>';
                        echo '<li><i class="bi bi-plus-circle text-primary me-2"></i><strong>추가된 투어:</strong> ' . number_format($result['added']) . '개</li>';
                        echo '<li><i class="bi bi-arrow-repeat text-warning me-2"></i><strong>업데이트된 투어:</strong> ' . number_format($result['updated']) . '개</li>';
                        echo '</ul>';
                        echo '</div>';
                        echo '<div class="col-md-6">';
                        echo '<h6>⭐ 추가 정보</h6>';
                        echo '<ul class="list-unstyled">';
                        echo '<li><i class="bi bi-star text-info me-2"></i><strong>수집된 리뷰:</strong> ' . number_format($result['reviews_added']) . '개</li>';
                        echo '<li><i class="bi bi-x-circle text-danger me-2"></i><strong>실패한 항목:</strong> ' . number_format($result['failed']) . '개</li>';
                        echo '<li><i class="bi bi-clock text-muted me-2"></i><strong>소요 시간:</strong> ' . $executionTime . '초</li>';
                        echo '</ul>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                        
                        // 성공 시 추가 정보 표시
                        if ($result['reviews_added'] > 0) {
                            echo '<div class="alert alert-info mt-3">';
                            echo '<h6><i class="bi bi-info-circle me-2"></i>리뷰 데이터 안내</h6>';
                            echo '<p class="mb-0">수집된 리뷰는 자동으로 승인 상태로 설정되었습니다. <a href="index.php?tab=reviews">리뷰 관리</a>에서 확인하실 수 있습니다.</p>';
                            echo '</div>';
                        }
                        
                        // 추가 동기화 제안
                        if ($maxPages < 10 && $result['added'] > 0) {
                            echo '<div class="alert alert-warning mt-3">';
                            echo '<h6><i class="bi bi-lightbulb me-2"></i>추가 동기화 제안</h6>';
                            echo '<p class="mb-0">더 많은 데이터를 동기화하려면 페이지 수를 늘려서 다시 실행하세요. (권장: 5-10페이지)</p>';
                            echo '</div>';
                        }
                        
                    } else {
                        echo '<script>document.getElementById("sync-status").innerHTML = "❌ 동기화 실패";</script>';
                        
                        echo '<div class="alert alert-danger mt-3">';
                        echo '<h5 class="alert-heading">❌ 동기화 실패</h5>';
                        echo '<p>동기화 중 오류가 발생했습니다:</p>';
                        echo '<div class="bg-light p-3 rounded">';
                        echo '<code>' . h($result['error']) . '</code>';
                        echo '</div>';
                        
                        if ($result['processed'] > 0) {
                            echo '<div class="mt-3">';
                            echo '<h6>📊 부분 처리 결과 (소요시간: ' . $executionTime . '초)</h6>';
                            echo '<ul>';
                            echo '<li>처리 시도: ' . number_format($result['processed']) . '개</li>';
                            echo '<li>성공: ' . number_format($result['added'] + $result['updated']) . '개</li>';
                            echo '<li>실패: ' . number_format($result['failed']) . '개</li>';
                            echo '</ul>';
                            echo '</div>';
                        }
                        echo '</div>';
                    }
                    
                    // 출력 버퍼 정리
                    if (ob_get_level()) {
                        ob_end_flush();
                    }
                    
                } catch (Exception $e) {
                    echo '<div class="alert alert-danger mt-3">';
                    echo '<h5 class="alert-heading">❌ 시스템 오류</h5>';
                    echo '<p>동기화 중 시스템 오류가 발생했습니다:</p>';
                    echo '<div class="bg-light p-3 rounded">';
                    echo '<code>' . h($e->getMessage()) . '</code>';
                    echo '</div>';
                    echo '<div class="mt-3">';
                    echo '<h6>🔧 해결 방법</h6>';
                    echo '<ul>';
                    echo '<li>페이지 수를 줄여서 다시 시도해보세요 (1-3페이지 권장)</li>';
                    echo '<li>리뷰 포함을 해제하고 시도해보세요</li>';
                    echo '<li>서버 관리자에게 문의하세요</li>';
                    echo '</ul>';
                    echo '</div>';
                    echo '</div>';
                }
            }
            ?>
            
            <form action="index.php?tab=tours&action=sync" method="POST" onsubmit="return confirmSync();">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="start_sync" value="1">
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="bi bi-gear me-2"></i>동기화 설정</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">동기화 방법</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="sync_method" id="sync_api" value="api" checked>
                                        <label class="form-check-label" for="sync_api">
                                            <strong>API에서 직접 가져오기</strong> ⚡ (최적화됨)
                                            <small class="text-muted d-block">실시간 최신 데이터, 성능 최적화 적용</small>
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="sync_method" id="sync_file" value="file">
                                        <label class="form-check-label" for="sync_file">
                                            <strong>로컬 파일에서 읽기</strong>
                                            <small class="text-muted d-block">기존 JSON 파일 사용 (빠름)</small>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="mb-3" id="api_options">
                                    <label for="max_pages" class="form-label">최대 페이지 수 <span class="badge bg-warning">제한: 10페이지</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-collection text-primary"></i>
                                        </span>
                                        <input type="number" class="form-control border-start-0" id="max_pages" name="max_pages" value="3" min="1" max="10">
                                    </div>
                                    <small class="text-muted">안전을 위해 최대 10페이지로 제한됩니다. 테스트 시 3페이지 권장.</small>
                                </div>
                                
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="include_reviews" name="include_reviews">
                                    <label class="form-check-label" for="include_reviews">
                                        <i class="bi bi-star me-1"></i><strong>리뷰 데이터 포함</strong> ⚠️
                                        <small class="text-muted d-block">처리 시간이 2-3배 증가합니다. (투어당 최대 10개 리뷰)</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="bi bi-shield-check me-2"></i>안전 및 성능</h6>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-success mb-3">
                                    <h6><i class="bi bi-lightning me-2"></i>성능 최적화</h6>
                                    <ul class="mb-0">
                                        <li>실행 시간 제한 해제</li>
                                        <li>배치 처리 (5개씩 묶어서 처리)</li>
                                        <li>메모리 자동 정리</li>
                                        <li>실시간 진행 상황 표시</li>
                                    </ul>
                                </div>
                                
                                <div class="alert alert-info mb-0">
                                    <h6><i class="bi bi-clock me-2"></i>예상 처리 시간</h6>
                                    <ul class="mb-0">
                                        <li><strong>3페이지:</strong> 약 30초-1분</li>
                                        <li><strong>5페이지:</strong> 약 1분-2분</li>
                                        <li><strong>10페이지:</strong> 약 3분-5분</li>
                                        <li><strong>리뷰 포함 시:</strong> 2-3배 증가</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="text-center">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-rocket me-2"></i>최적화된 동기화 시작
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function confirmSync() {
            const includeReviews = document.getElementById('include_reviews').checked;
            const maxPages = parseInt(document.getElementById('max_pages').value);
            const syncMethod = document.querySelector('input[name="sync_method"]:checked').value;
            
            // 안전 검사
            if (maxPages > 10) {
                alert('안전을 위해 최대 10페이지로 제한됩니다.');
                document.getElementById('max_pages').value = 10;
                return false;
            }
            
            let message = '🚀 최적화된 동기화를 시작하시겠습니까?\n\n';
            message += '📋 설정 내용:\n';
            message += '• 동기화 방법: ' + (syncMethod === 'api' ? 'API 직접 연동 (최적화됨)' : '로컬 파일') + '\n';
            
            if (syncMethod === 'api') {
                message += '• 페이지 수: ' + maxPages + '페이지\n';
            }
            
            message += '• 리뷰 포함: ' + (includeReviews ? '예 (처리시간 증가)' : '아니오') + '\n\n';
            
            const estimatedTime = includeReviews ? (maxPages * 30) : (maxPages * 15);
            message += '⏱️ 예상 소요시간: 약 ' + Math.ceil(estimatedTime / 60) + '분\n\n';
            message += '✅ 성능 최적화가 적용되어 안전하게 처리됩니다.';
            
            return confirm(message);
        }
        
        // 동기화 방법에 따른 옵션 표시/숨김
        document.addEventListener('DOMContentLoaded', function() {
            const apiRadio = document.getElementById('sync_api');
            const fileRadio = document.getElementById('sync_file');
            const apiOptions = document.getElementById('api_options');
            
            function toggleApiOptions() {
                if (apiRadio.checked) {
                    apiOptions.style.display = 'block';
                } else {
                    apiOptions.style.display = 'none';
                }
            }
            
            apiRadio.addEventListener('change', toggleApiOptions);
            fileRadio.addEventListener('change', toggleApiOptions);
            
            // 초기 상태 설정
            toggleApiOptions();
        });
    </script>
<?php endif; ?>