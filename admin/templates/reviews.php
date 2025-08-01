<?php
/*
 * 파일명: reviews.php
 * 위치: /var/www/html/travel/admin/templates/reviews.php
 * 기능: 관리자 페이지 - 리뷰 관리
 * 작성일: 2025-05-19
 * 수정일: 2025-05-21
 */

// 액션 확인
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// 리뷰 ID 확인
$reviewId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 필터 파라미터
$tourId = isset($_GET['tour_id']) ? (int)$_GET['tour_id'] : 0;
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';

// 페이지 번호
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$itemsPerPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $itemsPerPage;

// 검색 파라미터
$search = isset($_GET['search']) ? $_GET['search'] : '';

// 데이터베이스 연결
$pdo = getDB();

/* 리뷰 수정 처리 추가 - PHP 처리 섹션에 추가 */
// 리뷰 수정 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'edit') {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 리뷰 ID 확인
        $editReviewId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($editReviewId <= 0) {
            throw new Exception('유효하지 않은 리뷰 ID입니다.');
        }
        
        // 입력값 검증
        $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';
        $adminNote = isset($_POST['admin_note']) ? trim($_POST['admin_note']) : '';
        
        if ($rating < 1 || $rating > 5) {
            throw new Exception('평점은 1점부터 5점까지 선택해주세요.');
        }
        
        if (empty($content)) {
            throw new Exception('리뷰 내용을 입력해주세요.');
        }
        
        if (mb_strlen($content) < 10) {
            throw new Exception('리뷰 내용은 최소 10자 이상 입력해주세요.');
        }
        
        // 리뷰 존재 여부 확인
        $stmt = $pdo->prepare("SELECT tour_id FROM reviews WHERE id = :id");
        $stmt->execute(['id' => $editReviewId]);
        $tourId = $stmt->fetchColumn();
        
        if (!$tourId) {
            throw new Exception('존재하지 않는 리뷰입니다.');
        }
        
        // 리뷰 업데이트
        $updateSql = "
            UPDATE reviews 
            SET rating = :rating, 
                content = :content, 
                admin_note = :admin_note,
                updated_at = NOW() 
            WHERE id = :id
        ";
        
        $stmt = $pdo->prepare($updateSql);
        $result = $stmt->execute([
            'rating' => $rating,
            'content' => $content,
            'admin_note' => $adminNote,
            'id' => $editReviewId
        ]);
        
        if ($result) {
            // 투어 평점 업데이트
            updateTourRating($tourId);
            
            setFlashMessage('success', '리뷰가 성공적으로 수정되었습니다.');
            redirect("index.php?tab=reviews&action=view&id={$editReviewId}");
        } else {
            throw new Exception('리뷰 수정 중 오류가 발생했습니다.');
        }
        
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        if (isset($_GET['id'])) {
            redirect("index.php?tab=reviews&action=edit&id=" . (int)$_GET['id']);
        } else {
            redirect("index.php?tab=reviews");
        }
    }
}

// 리뷰 상태 업데이트 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'update_status') {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 리뷰 ID 확인
        $updateReviewId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($updateReviewId <= 0) {
            throw new Exception('유효하지 않은 리뷰 ID입니다.');
        }
        
        // 상태 값 검증
        $status = isset($_POST['status']) ? $_POST['status'] : '';
        if (!in_array($status, ['pending', 'approved', 'rejected'])) {
            throw new Exception('유효하지 않은 상태 값입니다.');
        }
        
        // 관리자 메모 준비
        $adminNote = isset($_POST['admin_note']) ? $_POST['admin_note'] : '';
        
        // 리뷰 상태 업데이트
        $result = updateReviewStatus($updateReviewId, $status);
        
        if ($result) {
            // 관리자 메모가 있으면 저장
            if (!empty($adminNote)) {
                $stmt = $pdo->prepare("UPDATE reviews SET admin_note = :admin_note, updated_at = NOW() WHERE id = :id");
                $stmt->execute([
                    'admin_note' => $adminNote,
                    'id' => $updateReviewId
                ]);
            }
            
            setFlashMessage('success', '리뷰 상태가 성공적으로 업데이트되었습니다.');
        } else {
            throw new Exception('리뷰 상태 업데이트 중 오류가 발생했습니다.');
        }
        
        // 리디렉션
        if (isset($_POST['redirect']) && !empty($_POST['redirect'])) {
            redirect($_POST['redirect']);
        } else {
            redirect("index.php?tab=reviews");
        }
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        
        if (isset($_POST['id'])) {
            redirect("index.php?tab=reviews&action=view&id=" . (int)$_POST['id']);
        } else {
            redirect("index.php?tab=reviews");
        }
    }
}

// 리뷰 삭제 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'delete') {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 리뷰 ID 확인
        $deleteReviewId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($deleteReviewId <= 0) {
            throw new Exception('유효하지 않은 리뷰 ID입니다.');
        }
        
        // 리뷰 정보 조회
        $stmt = $pdo->prepare("SELECT tour_id FROM reviews WHERE id = :id");
        $stmt->execute(['id' => $deleteReviewId]);
        $tourId = $stmt->fetchColumn();
        
        if (!$tourId) {
            throw new Exception('존재하지 않는 리뷰입니다.');
        }
        
        // 리뷰 삭제
        $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = :id");
        $result = $stmt->execute(['id' => $deleteReviewId]);
        
        if ($result) {
            // 투어 평점 업데이트
            updateTourRating($tourId);
            
            setFlashMessage('success', '리뷰가 성공적으로 삭제되었습니다.');
        } else {
            throw new Exception('리뷰 삭제 중 오류가 발생했습니다.');
        }
        
        redirect("index.php?tab=reviews");
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        if (isset($_GET['id'])) {
            redirect("index.php?tab=reviews&action=view&id=" . (int)$_GET['id']);
        } else {
            redirect("index.php?tab=reviews");
        }
    }
}

// ===================================
// 리뷰 목록 조회 함수 수정
// ===================================

// 리뷰 목록 조회 함수
function getReviews($filters = [], $limit = 10, $offset = 0) {
    global $pdo;
    
    $where = [];
    $params = [];
    
    // 투어 ID 필터
    if (!empty($filters['tour_id'])) {
        $where[] = "r.tour_id = :tour_id";
        $params['tour_id'] = $filters['tour_id'];
    }
    
    // 사용자 ID 필터
    if (!empty($filters['user_id'])) {
        $where[] = "r.user_id = :user_id";
        $params['user_id'] = $filters['user_id'];
    }
    
    // 상태 필터
    if (!empty($filters['status'])) {
        $where[] = "r.status = :status";
        $params['status'] = $filters['status'];
    }
    
    // 검색어 필터
    if (!empty($filters['search'])) {
        $where[] = "(r.content LIKE :search1 OR t.title LIKE :search2 OR u.name LIKE :search3)";
        $searchParam = '%' . $filters['search'] . '%';
        $params['search1'] = $searchParam;
        $params['search2'] = $searchParam;
        $params['search3'] = $searchParam;
    }
    
    // WHERE 절 구성
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    // 쿼리 실행
    $sql = "
        SELECT r.*, t.title as tour_title, u.name as user_name, u.email as user_email, 
               b.booking_number
        FROM reviews r
        JOIN tours t ON r.tour_id = t.id
        JOIN users u ON r.user_id = u.id
        LEFT JOIN bookings b ON r.booking_id = b.id
        {$whereClause}
        ORDER BY r.created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

// ===================================
// 리뷰 총 개수 조회 함수 수정
// ===================================

// 리뷰 총 개수 조회 함수
function getTotalReviews($filters = []) {
    global $pdo;
    
    $where = [];
    $params = [];
    
    // 투어 ID 필터
    if (!empty($filters['tour_id'])) {
        $where[] = "r.tour_id = :tour_id";
        $params['tour_id'] = $filters['tour_id'];
    }
    
    // 사용자 ID 필터
    if (!empty($filters['user_id'])) {
        $where[] = "r.user_id = :user_id";
        $params['user_id'] = $filters['user_id'];
    }
    
    // 상태 필터
    if (!empty($filters['status'])) {
        $where[] = "r.status = :status";
        $params['status'] = $filters['status'];
    }
    
    // 검색어 필터
    if (!empty($filters['search'])) {
        $where[] = "(r.content LIKE :search1 OR t.title LIKE :search2 OR u.name LIKE :search3)";
        $searchParam = '%' . $filters['search'] . '%';
        $params['search1'] = $searchParam;
        $params['search2'] = $searchParam;
        $params['search3'] = $searchParam;
    }
    
    // WHERE 절 구성
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    // 쿼리 실행
    $sql = "
        SELECT COUNT(*) 
        FROM reviews r
        JOIN tours t ON r.tour_id = t.id
        JOIN users u ON r.user_id = u.id
        LEFT JOIN bookings b ON r.booking_id = b.id
        {$whereClause}
    ";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    
    return $stmt->fetchColumn();
}
// 리뷰 상세 정보 조회 함수
function getReviewById($reviewId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT r.*, t.title as tour_title, u.name as user_name, u.email as user_email, 
               b.booking_number, t.main_image as tour_image
        FROM reviews r
        JOIN tours t ON r.tour_id = t.id
        JOIN users u ON r.user_id = u.id
        LEFT JOIN bookings b ON r.booking_id = b.id
        WHERE r.id = :id
    ");
    
    $stmt->execute(['id' => $reviewId]);
    
    return $stmt->fetch();
}
?>

<?php if ($action === 'list'): ?>
    <!-- 리뷰 목록 -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <?php if ($tourId): ?>
                    <?php
                    $stmt = $pdo->prepare("SELECT title FROM tours WHERE id = :id");
                    $stmt->execute(['id' => $tourId]);
                    $tourTitle = $stmt->fetchColumn();
                    ?>
                    <span class="text-primary"><?php echo h($tourTitle); ?></span> 상품의 리뷰 목록
                <?php elseif ($userId): ?>
                    <?php
                    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = :id");
                    $stmt->execute(['id' => $userId]);
                    $userName = $stmt->fetchColumn();
                    ?>
                    <span class="text-primary"><?php echo h($userName); ?></span> 회원의 리뷰 목록
                <?php else: ?>
                    전체 리뷰 목록
                <?php endif; ?>
            </h5>
            <div>
                <?php if ($tourId): ?>
                    <a href="?tab=tours&action=view&id=<?php echo $tourId; ?>" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-arrow-left"></i> 상품으로
                    </a>
                <?php elseif ($userId): ?>
                    <a href="?tab=users&action=view&id=<?php echo $userId; ?>" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-arrow-left"></i> 회원으로
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <!-- 검색 및 필터 -->
            <form action="" method="GET" class="mb-4">
                <input type="hidden" name="tab" value="reviews">
                <?php if ($tourId): ?>
                    <input type="hidden" name="tour_id" value="<?php echo $tourId; ?>">
                <?php endif; ?>
                <?php if ($userId): ?>
                    <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-search text-primary"></i>
                            </span>
                            <input type="text" name="search" class="form-control border-start-0" placeholder="리뷰 내용, 상품명, 작성자 검색..." value="<?php echo h($search); ?>">
                            <button type="submit" class="btn btn-primary">검색</button>
                        </div>
                    </div>
                    <div class="col-md-4 mb-2">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-filter text-primary"></i>
                            </span>
                            <select name="status" class="form-select border-start-0">
                                <option value="">상태 전체</option>
                                <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>대기 중</option>
                                <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>승인됨</option>
                                <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>거부됨</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
                        <a href="?tab=reviews<?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?>" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> 초기화
                        </a>
                    </div>
                </div>
            </form>
            
            <?php
            // 필터 구성
            $filters = [];
            if ($tourId) {
                $filters['tour_id'] = $tourId;
            }
            if ($userId) {
                $filters['user_id'] = $userId;
            }
            if (!empty($statusFilter)) {
                $filters['status'] = $statusFilter;
            }
            if (!empty($search)) {
                $filters['search'] = $search;
            }
            
            // 데이터 조회
            try {
                // 전체 리뷰 수 조회
                $totalItems = getTotalReviews($filters);
                $totalPages = ceil($totalItems / $itemsPerPage);
                
                // 리뷰 목록 조회
                $reviews = getReviews($filters, $itemsPerPage, $offset);
            } catch (Exception $e) {
                echo '<div class="alert alert-danger">데이터를 불러오는 중 오류가 발생했습니다: ' . h($e->getMessage()) . '</div>';
                $reviews = [];
                $totalItems = 0;
                $totalPages = 0;
            }
            ?>
            
            <?php if ($totalItems > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>상품</th>
                                <th>작성자</th>
                                <th>평점</th>
                                <th>내용</th>
                                <th>인증</th>
                                <th>상태</th>
                                <th>작성일</th>
                                <th>관리</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reviews as $review): ?>
                                <tr>
                                    <td><?php echo h($review['id']); ?></td>
                                    <td>
                                        <a href="?tab=tours&action=view&id=<?php echo $review['tour_id']; ?>" title="<?php echo h($review['tour_title']); ?>">
                                            <?php echo h(mb_substr($review['tour_title'], 0, 15)) . (mb_strlen($review['tour_title']) > 15 ? '...' : ''); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="?tab=users&action=view&id=<?php echo $review['user_id']; ?>" title="<?php echo h($review['user_email']); ?>">
                                            <?php echo h($review['user_name']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="text-warning">
                                            <?php echo str_repeat('★', $review['rating']); ?>
                                            <?php echo str_repeat('☆', 5 - $review['rating']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="?tab=reviews&action=view&id=<?php echo $review['id']; ?>" title="자세히 보기">
                                            <?php echo h(mb_substr($review['content'], 0, 30)) . (mb_strlen($review['content']) > 30 ? '...' : ''); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($review['booking_id']): ?>
                                            <span class="badge bg-success" title="예약번호: <?php echo h($review['booking_number']); ?>">
                                                <i class="bi bi-check-circle"></i> 방문 인증
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                <i class="bi bi-question-circle"></i> 미인증
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($review['status'] === 'approved'): ?>
                                            <span class="badge bg-success">승인됨</span>
                                        <?php elseif ($review['status'] === 'rejected'): ?>
                                            <span class="badge bg-danger">거부됨</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">대기 중</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo formatDate($review['created_at']); ?></td>
									<td>
										<div class="btn-group btn-group-sm">
											<a href="?tab=reviews&action=view&id=<?php echo $review['id']; ?>" class="btn btn-primary" title="상세보기">
												<i class="bi bi-eye"></i>
											</a>
											<a href="?tab=reviews&action=edit&id=<?php echo $review['id']; ?>" class="btn btn-warning" title="수정">
												<i class="bi bi-pencil-square"></i>
											</a>
											<button type="button" class="btn btn-success review-action-btn" data-id="<?php echo $review['id']; ?>" data-action="approved" title="승인">
												<i class="bi bi-check-lg"></i>
											</button>
											<button type="button" class="btn btn-danger review-action-btn" data-id="<?php echo $review['id']; ?>" data-action="rejected" title="거부">
												<i class="bi bi-x-lg"></i>
											</button>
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
                                    <a class="page-link" href="?tab=reviews&page=1<?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?>" aria-label="처음">
                                        <span aria-hidden="true">&laquo;&laquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?tab=reviews&page=<?php echo $page - 1; ?><?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?>" aria-label="이전">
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
                                    <a class="page-link" href="?tab=reviews&page=<?php echo $i; ?><?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?tab=reviews&page=<?php echo $page + 1; ?><?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?>" aria-label="다음">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?tab=reviews&page=<?php echo $totalPages; ?><?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?>" aria-label="마지막">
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
                    if (!empty($search) || !empty($statusFilter) || $tourId || $userId) {
                        echo '<i class="bi bi-info-circle me-2"></i> 검색 결과가 없습니다. 다른 검색어나 필터를 사용해보세요.';
                    } else {
                        echo '<i class="bi bi-info-circle me-2"></i> 등록된 리뷰가 없습니다.';
                    }
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- 리뷰 상태 변경 모달 -->
    <div class="modal fade" id="reviewActionModal" tabindex="-1" aria-labelledby="reviewActionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="index.php?tab=reviews&action=update_status" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="id" id="review_id">
                    <input type="hidden" name="status" id="review_status">
                    <input type="hidden" name="redirect" value="<?php echo $_SERVER['REQUEST_URI']; ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="reviewActionModalLabel">리뷰 상태 변경</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p id="review_action_text">리뷰 상태를 변경하시겠습니까?</p>
                        <div class="mb-3">
                            <label for="admin_note" class="form-label">관리자 메모 (선택사항)</label>
                            <textarea class="form-control" id="admin_note" name="admin_note" rows="3" placeholder="해당 리뷰에 대한 내부 메모를 작성하세요..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">취소</button>
                        <button type="submit" class="btn btn-primary">확인</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 리뷰 상태 변경 버튼 이벤트
            const actionButtons = document.querySelectorAll('.review-action-btn');
            
            actionButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const reviewId = this.getAttribute('data-id');
                    const action = this.getAttribute('data-action');
                    const modal = new bootstrap.Modal(document.getElementById('reviewActionModal'));
                    
                    document.getElementById('review_id').value = reviewId;
                    document.getElementById('review_status').value = action;
                    
                    let actionText = '리뷰 상태를 ';
                    if (action === 'approved') {
                        actionText += '<strong class="text-success">승인</strong>';
                    } else if (action === 'rejected') {
                        actionText += '<strong class="text-danger">거부</strong>';
                    }
                    actionText += '로 변경하시겠습니까?';
                    
                    document.getElementById('review_action_text').innerHTML = actionText;
                    
                    modal.show();
                });
            });
        });
    </script>

<?php elseif ($action === 'view' && $reviewId > 0): ?>
    <!-- 리뷰 상세 보기 -->
    <?php
    try {
        $review = getReviewById($reviewId);
        
        if (!$review) {
            throw new Exception('존재하지 않는 리뷰입니다.');
        }
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">' . h($e->getMessage()) . '</div>';
        echo '<div class="text-center my-3"><a href="?tab=reviews" class="btn btn-primary">리뷰 목록으로 돌아가기</a></div>';
        // 함수 종료
        return;
    }
    ?>
    
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-chat-square-text me-2"></i> 리뷰 상세 정보</h5>
			<div>
				<a href="index.php?tab=reviews<?php echo isset($_GET['back']) ? '&' . $_GET['back'] : ''; ?>" class="btn btn-outline-secondary me-2">
					<i class="bi bi-arrow-left"></i> 목록으로
				</a>
				<a href="index.php?tab=reviews&action=edit&id=<?php echo $reviewId; ?>" class="btn btn-outline-primary me-2">
					<i class="bi bi-pencil-square"></i> 수정
				</a>
				<?php if ($review['status'] === 'pending'): ?>
					<button type="button" class="btn btn-success me-2 review-action-btn" data-id="<?php echo $reviewId; ?>" data-action="approved">
						<i class="bi bi-check-lg"></i> 승인
					</button>
					<button type="button" class="btn btn-danger review-action-btn" data-id="<?php echo $reviewId; ?>" data-action="rejected">
						<i class="bi bi-x-lg"></i> 거부
					</button>
				<?php elseif ($review['status'] === 'approved'): ?>
					<button type="button" class="btn btn-danger review-action-btn" data-id="<?php echo $reviewId; ?>" data-action="rejected">
						<i class="bi bi-x-lg"></i> 거부로 변경
					</button>
				<?php elseif ($review['status'] === 'rejected'): ?>
					<button type="button" class="btn btn-success review-action-btn" data-id="<?php echo $reviewId; ?>" data-action="approved">
						<i class="bi bi-check-lg"></i> 승인으로 변경
					</button>
				<?php endif; ?>
			</div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="text-center">
                        <?php if (!empty($review['tour_image'])): ?>
                            <img src="<?php echo h($review['tour_image']); ?>" alt="<?php echo h($review['tour_title']); ?>" class="img-fluid rounded mb-3" style="max-height: 200px;">
                        <?php else: ?>
                            <div class="bg-light rounded p-4 mb-3 d-flex align-items-center justify-content-center" style="height: 200px;">
                                <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                            </div>
                        <?php endif; ?>
                        <h5><a href="index.php?tab=tours&action=view&id=<?php echo $review['tour_id']; ?>"><?php echo h($review['tour_title']); ?></a></h5>
                        <div class="mt-2">
                            <span class="text-warning" style="font-size: 1.5rem;">
                                <?php echo str_repeat('★', $review['rating']); ?>
                                <?php echo str_repeat('☆', 5 - $review['rating']); ?>
                            </span>
                            <p class="text-muted"><?php echo $review['rating']; ?>점 / 5점</p>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <h6><i class="bi bi-tag me-2"></i> 상태</h6>
                        <p>
                            <?php if ($review['status'] === 'approved'): ?>
                                <span class="badge bg-success">승인됨</span>
                            <?php elseif ($review['status'] === 'rejected'): ?>
                                <span class="badge bg-danger">거부됨</span>
                            <?php else: ?>
                                <span class="badge bg-warning">대기 중</span>
                            <?php endif; ?>
                            
                            <?php if ($review['booking_id']): ?>
                                <span class="badge bg-info ms-2" title="예약번호: <?php echo h($review['booking_number']); ?>">
                                    <i class="bi bi-check-circle"></i> 방문 인증
                                </span>
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <div class="mt-3">
                        <h6><i class="bi bi-person me-2"></i> 작성자 정보</h6>
                        <p><i class="bi bi-person"></i> <a href="index.php?tab=users&action=view&id=<?php echo $review['user_id']; ?>"><?php echo h($review['user_name']); ?></a></p>
                        <p><i class="bi bi-envelope"></i> <?php echo h($review['user_email']); ?></p>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <table class="table table-bordered">
                        <tr>
                            <th style="width: 150px;">리뷰 ID</th>
                            <td><?php echo h($review['id']); ?></td>
                        </tr>
                        <tr>
                            <th>작성일</th>
                            <td><?php echo formatDate($review['created_at'], true); ?></td>
                        </tr>
                        <tr>
                            <th>최종 수정일</th>
                            <td><?php echo formatDate($review['updated_at'], true); ?></td>
                        </tr>
                        <?php if ($review['booking_id']): ?>
                            <tr>
                                <th>예약 정보</th>
                                <td>
                                    <a href="?tab=bookings&action=view&id=<?php echo $review['booking_id']; ?>" class="text-decoration-none">
                                        <i class="bi bi-receipt me-1"></i> <?php echo h($review['booking_number']); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <th>리뷰 내용</th>
                            <td>
                                <div class="review-content p-3 bg-light rounded">
                                    <?php echo nl2br(h($review['content'])); ?>
                                </div>
                            </td>
                        </tr>
                        <?php if (!empty($review['admin_note'])): ?>
                            <tr>
                                <th>관리자 메모</th>
                                <td>
                                    <div class="admin-note p-3 bg-light rounded border-start border-4 border-primary">
                                        <?php echo nl2br(h($review['admin_note'])); ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </table>
                    
                    <!-- 리뷰 삭제 폼 -->
                    <form action="index.php?tab=reviews&action=delete&id=<?php echo $reviewId; ?>" method="POST" class="mt-4" onsubmit="return confirm('정말로 이 리뷰를 삭제하시겠습니까? 이 작업은 되돌릴 수 없습니다.');">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> 리뷰 삭제
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- 리뷰 상태 변경 모달 -->
    <div class="modal fade" id="reviewActionModal" tabindex="-1" aria-labelledby="reviewActionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="index.php?tab=reviews&action=update_status" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="id" id="review_id" value="<?php echo $reviewId; ?>">
                    <input type="hidden" name="status" id="review_status">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="reviewActionModalLabel">리뷰 상태 변경</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p id="review_action_text">리뷰 상태를 변경하시겠습니까?</p>
                        <div class="mb-3">
                            <label for="admin_note" class="form-label">관리자 메모 (선택사항)</label>
                            <textarea class="form-control" id="admin_note" name="admin_note" rows="3" placeholder="해당 리뷰에 대한 내부 메모를 작성하세요..."><?php echo h($review['admin_note'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">취소</button>
                        <button type="submit" class="btn btn-primary">확인</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 리뷰 상태 변경 버튼 이벤트
            const actionButtons = document.querySelectorAll('.review-action-btn');
            
            actionButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const action = this.getAttribute('data-action');
                    const modal = new bootstrap.Modal(document.getElementById('reviewActionModal'));
                    
                    document.getElementById('review_status').value = action;
                    
                    let actionText = '리뷰 상태를 ';
                    if (action === 'approved') {
                        actionText += '<strong class="text-success">승인</strong>';
                    } else if (action === 'rejected') {
                        actionText += '<strong class="text-danger">거부</strong>';
                    }
                    actionText += '로 변경하시겠습니까?';
                    
                    document.getElementById('review_action_text').innerHTML = actionText;
                    
                    modal.show();
                });
            });
        });
    </script>
<?php elseif ($action === 'edit' && $reviewId > 0): ?>
    <!-- 리뷰 수정 폼 -->
    <?php
    try {
        $review = getReviewById($reviewId);
        
        if (!$review) {
            throw new Exception('존재하지 않는 리뷰입니다.');
        }
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">' . h($e->getMessage()) . '</div>';
        echo '<div class="text-center my-3"><a href="?tab=reviews" class="btn btn-primary">리뷰 목록으로 돌아가기</a></div>';
        return;
    }
    ?>
    
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i> 리뷰 수정</h5>
            <div>
                <a href="index.php?tab=reviews&action=view&id=<?php echo $reviewId; ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> 상세보기로
                </a>
            </div>
        </div>
        <div class="card-body">
            <form action="index.php?tab=reviews&action=edit&id=<?php echo $reviewId; ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <!-- 상품 정보 표시 -->
                        <div class="text-center mb-4">
                            <?php if (!empty($review['tour_image'])): ?>
                                <img src="<?php echo h($review['tour_image']); ?>" alt="<?php echo h($review['tour_title']); ?>" class="img-fluid rounded mb-3" style="max-height: 200px;">
                            <?php else: ?>
                                <div class="bg-light rounded p-4 mb-3 d-flex align-items-center justify-content-center" style="height: 200px;">
                                    <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                </div>
                            <?php endif; ?>
                            <h5><?php echo h($review['tour_title']); ?></h5>
                        </div>
                        
                        <!-- 작성자 정보 -->
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6><i class="bi bi-person me-2"></i> 작성자 정보</h6>
                                <p class="mb-1"><strong><?php echo h($review['user_name']); ?></strong></p>
                                <p class="mb-1 text-muted"><?php echo h($review['user_email']); ?></p>
                                <p class="mb-0 text-muted">작성일: <?php echo formatDate($review['created_at']); ?></p>
                                <?php if ($review['booking_id']): ?>
                                    <p class="mb-0">
                                        <span class="badge bg-success mt-2">
                                            <i class="bi bi-check-circle"></i> 방문 인증
                                        </span>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-8">
                        <!-- 평점 선택 -->
                        <div class="mb-4">
                            <label class="form-label"><i class="bi bi-star me-2"></i> 평점</label>
                            <div class="rating-input">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="rating" id="rating<?php echo $i; ?>" value="<?php echo $i; ?>" <?php echo $review['rating'] == $i ? 'checked' : ''; ?> required>
                                        <label class="form-check-label" for="rating<?php echo $i; ?>">
                                            <?php echo $i; ?>점 <?php echo str_repeat('★', $i); ?><?php echo str_repeat('☆', 5 - $i); ?>
                                        </label>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <!-- 리뷰 내용 -->
                        <div class="mb-4">
                            <label for="content" class="form-label"><i class="bi bi-chat-square-text me-2"></i> 리뷰 내용</label>
                            <textarea class="form-control" id="content" name="content" rows="8" required placeholder="리뷰 내용을 입력해주세요 (최소 10자 이상)"><?php echo h($review['content']); ?></textarea>
                            <div class="form-text">
                                <span id="content-counter">0</span> / 1000자 (최소 10자 이상)
                            </div>
                        </div>
                        
                        <!-- 관리자 메모 -->
                        <div class="mb-4">
                            <label for="admin_note" class="form-label"><i class="bi bi-sticky me-2"></i> 관리자 메모</label>
                            <textarea class="form-control" id="admin_note" name="admin_note" rows="3" placeholder="내부 관리용 메모를 작성하세요..."><?php echo h($review['admin_note'] ?? ''); ?></textarea>
                            <div class="form-text">이 메모는 관리자만 볼 수 있습니다.</div>
                        </div>
                        
                        <!-- 현재 상태 표시 -->
                        <div class="mb-4">
                            <label class="form-label"><i class="bi bi-tag me-2"></i> 현재 상태</label>
                            <div>
                                <?php if ($review['status'] === 'approved'): ?>
                                    <span class="badge bg-success fs-6">승인됨</span>
                                <?php elseif ($review['status'] === 'rejected'): ?>
                                    <span class="badge bg-danger fs-6">거부됨</span>
                                <?php else: ?>
                                    <span class="badge bg-warning fs-6">대기 중</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- 버튼 그룹 -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-2"></i>수정 완료
                            </button>
                            <a href="index.php?tab=reviews&action=view&id=<?php echo $reviewId; ?>" class="btn btn-secondary">
                                <i class="bi bi-x-lg me-2"></i>취소
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 글자 수 카운터
            const contentTextarea = document.getElementById('content');
            const counter = document.getElementById('content-counter');
            
            function updateCounter() {
                const length = contentTextarea.value.length;
                counter.textContent = length;
                
                if (length < 10) {
                    counter.style.color = '#dc3545';
                } else if (length > 900) {
                    counter.style.color = '#ffc107';
                } else {
                    counter.style.color = '#198754';
                }
            }
            
            contentTextarea.addEventListener('input', updateCounter);
            updateCounter(); // 초기 실행
            
            // 평점 라디오 버튼 스타일링
            const ratingInputs = document.querySelectorAll('input[name="rating"]');
            ratingInputs.forEach(input => {
                input.addEventListener('change', function() {
                    // 선택된 평점에 따라 시각적 피드백 제공
                    const selectedRating = parseInt(this.value);
                    const labels = document.querySelectorAll('.rating-input .form-check-label');
                    
                    labels.forEach((label, index) => {
                        if (index < selectedRating) {
                            label.style.color = '#ffc107';
                            label.style.fontWeight = 'bold';
                        } else {
                            label.style.color = '';
                            label.style.fontWeight = '';
                        }
                    });
                });
            });
            
            // 초기 평점 스타일 적용
            const checkedRating = document.querySelector('input[name="rating"]:checked');
            if (checkedRating) {
                checkedRating.dispatchEvent(new Event('change'));
            }
        });
    </script>
<?php endif; ?>

