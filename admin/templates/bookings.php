<?php
/*
 * 파일명: bookings.php
 * 위치: /var/www/html/travel/admin/templates/bookings.php
 * 기능: 관리자 페이지 - 예약 관리
 * 작성일: 2025-05-19
 * 수정일: 2025-05-21
 */

// 액션 확인
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// 예약 ID 확인
$bookingId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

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

// functions.php에 이미 정의된 updateBookingStatus() 함수를 사용합니다.
// 이 파일에서는 함수를 다시 정의하지 않습니다.

// 예약 상태 업데이트 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_booking_status'])) {
    try {
        // 예약 ID 확인
        $updateBookingId = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
        if ($updateBookingId <= 0) {
            throw new Exception('유효하지 않은 예약 ID입니다.');
        }
        
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 상태 값 검증
        $status = isset($_POST['booking_status']) ? $_POST['booking_status'] : '';
        if (!in_array($status, ['pending', 'confirmed', 'cancelled', 'completed'])) {
            throw new Exception('유효하지 않은 상태 값입니다.');
        }
        
        // 관리자 메모 준비
        $adminNote = isset($_POST['admin_note']) ? $_POST['admin_note'] : '';
        
        // 예약 상태 업데이트
        $result = updateBookingStatus($updateBookingId, $status);
        
        if ($result) {
            // 관리자 메모가 있으면 저장
            if (!empty($adminNote)) {
                $stmt = $pdo->prepare("UPDATE bookings SET admin_note = :admin_note, updated_at = NOW() WHERE id = :id");
                $stmt->execute([
                    'admin_note' => $adminNote,
                    'id' => $updateBookingId
                ]);
            }
            
            setFlashMessage('success', '예약 상태가 성공적으로 업데이트되었습니다.');
        } else {
            throw new Exception('예약 상태 업데이트 중 오류가 발생했습니다.');
        }
        
        // 리디렉션 처리
        if (isset($_GET['action']) && $_GET['action'] === 'view' && isset($_GET['id'])) {
            // 상세 페이지에서 왔으면 상세 페이지로 돌아가기
            redirect("index.php?tab=bookings&action=view&id={$updateBookingId}");
        } else {
            // 목록 페이지에서 왔으면 목록 페이지로 돌아가기
            redirect("index.php?tab=bookings");
        }
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        if (isset($_GET['action']) && $_GET['action'] === 'view' && isset($_GET['id'])) {
            redirect("index.php?tab=bookings&action=view&id={$_GET['id']}");
        } else {
            redirect("index.php?tab=bookings");
        }
    }
}

// 예약 삭제 처리 수정
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_booking'])) {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 예약 ID 확인
        $deleteBookingId = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
        if ($deleteBookingId <= 0) {
            throw new Exception('유효하지 않은 예약 ID입니다.');
        }
        
        // 예약 정보 조회
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = :id");
        $stmt->execute(['id' => $deleteBookingId]);
        $booking = $stmt->fetch();
        
        if (!$booking) {
            throw new Exception('존재하지 않는 예약입니다.');
        }
        
        // 트랜잭션 시작
        $pdo->beginTransaction();
        
        // 사용 포인트가 있는 경우 환불 처리
        if ($booking['used_point'] > 0) {
            $result = addUserPoints(
                $booking['user_id'],
                $booking['used_point'],
                'booking',
                $deleteBookingId,
                '예약 삭제로 인한 포인트 환불 (예약번호: '.$booking['booking_number'].')'
            );
            
            if (!$result) {
                throw new Exception('포인트 환불 처리 중 오류가 발생했습니다.');
            }
        }
        
        // 예약 삭제
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = :id");
        $result = $stmt->execute(['id' => $deleteBookingId]);
        
        if ($result) {
            $pdo->commit();
            setFlashMessage('success', '예약이 성공적으로 삭제되었습니다.' . 
                ($booking['used_point'] > 0 ? ' 사용된 포인트 ' . number_format($booking['used_point']) . 'P가 환불되었습니다.' : ''));
        } else {
            throw new Exception('예약 삭제 중 오류가 발생했습니다.');
        }
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlashMessage('error', $e->getMessage());
    }
    
    // 리디렉션
    redirect("index.php?tab=bookings");
    exit;
}
// 예약 목록 조회 함수
function getBookings($filters = [], $limit = 10, $offset = 0) {
    global $pdo;
    
    $where = [];
    $params = [];
    
    // 투어 ID 필터
    if (!empty($filters['tour_id'])) {
        $where[] = "b.tour_id = :tour_id";
        $params['tour_id'] = $filters['tour_id'];
    }
    
    // 사용자 ID 필터
    if (!empty($filters['user_id'])) {
        $where[] = "b.user_id = :user_id";
        $params['user_id'] = $filters['user_id'];
    }
    
    // 상태 필터
    if (!empty($filters['status'])) {
        $where[] = "b.status = :status";
        $params['status'] = $filters['status'];
    }
    
    // 검색어 필터 - phone 추가
    if (!empty($filters['search'])) {
        $where[] = "(b.booking_number LIKE :search1 OR t.title LIKE :search2 OR u.name LIKE :search3 OR u.email LIKE :search4 OR b.phone LIKE :search5)";
        $searchParam = '%' . $filters['search'] . '%';
        $params['search1'] = $searchParam;
        $params['search2'] = $searchParam;
        $params['search3'] = $searchParam;
        $params['search4'] = $searchParam;
        $params['search5'] = $searchParam;
    }
    
    // WHERE 절 구성
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    // 쿼리 실행 - phone 필드 추가
    $sql = "
        SELECT b.*, t.title as tour_title, u.name as user_name, u.email as user_email, u.phone as user_phone
        FROM bookings b
        JOIN tours t ON b.tour_id = t.id
        JOIN users u ON b.user_id = u.id
        {$whereClause}
        ORDER BY b.created_at DESC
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

// 예약 총 개수 조회 함수
function getTotalBookings($filters = []) {
    global $pdo;
    
    $where = [];
    $params = [];
    
    // 투어 ID 필터
    if (!empty($filters['tour_id'])) {
        $where[] = "b.tour_id = :tour_id";
        $params['tour_id'] = $filters['tour_id'];
    }
    
    // 사용자 ID 필터
    if (!empty($filters['user_id'])) {
        $where[] = "b.user_id = :user_id";
        $params['user_id'] = $filters['user_id'];
    }
    
    // 상태 필터
    if (!empty($filters['status'])) {
        $where[] = "b.status = :status";
        $params['status'] = $filters['status'];
    }
    
    // 검색어 필터 - phone 추가
    if (!empty($filters['search'])) {
        $where[] = "(b.booking_number LIKE :search1 OR t.title LIKE :search2 OR u.name LIKE :search3 OR u.email LIKE :search4 OR b.phone LIKE :search5)";
        $searchParam = '%' . $filters['search'] . '%';
        $params['search1'] = $searchParam;
        $params['search2'] = $searchParam;
        $params['search3'] = $searchParam;
        $params['search4'] = $searchParam;
        $params['search5'] = $searchParam;
    }
    
    // WHERE 절 구성
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    // 쿼리 실행
    $sql = "
        SELECT COUNT(*) 
        FROM bookings b
        JOIN tours t ON b.tour_id = t.id
        JOIN users u ON b.user_id = u.id
        {$whereClause}
    ";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    
    return $stmt->fetchColumn();
}

// 예약 상세 정보 조회 함수
function getBookingDetails($bookingId) {
    global $pdo;
    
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
?>

<?php if ($action === 'list'): ?>
    <!-- 예약 목록 -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <?php if ($tourId): ?>
                    <?php
                    $stmt = $pdo->prepare("SELECT title FROM tours WHERE id = :id");
                    $stmt->execute(['id' => $tourId]);
                    $tourTitle = $stmt->fetchColumn();
                    ?>
                    <span class="text-primary"><?php echo h($tourTitle); ?></span> 상품의 예약 목록
                <?php elseif ($userId): ?>
                    <?php
                    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = :id");
                    $stmt->execute(['id' => $userId]);
                    $userName = $stmt->fetchColumn();
                    ?>
                    <span class="text-primary"><?php echo h($userName); ?></span> 회원의 예약 목록
                <?php else: ?>
                    <i class="bi bi-calendar-check me-2"></i> 전체 예약 목록
                <?php endif; ?>
            </h5>
            <div>
                <?php if ($tourId): ?>
                    <a href="index.php?tab=tours&action=view&id=<?php echo $tourId; ?>" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-arrow-left"></i> 상품으로
                    </a>
                <?php elseif ($userId): ?>
                    <a href="index.php?tab=users&action=view&id=<?php echo $userId; ?>" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-arrow-left"></i> 회원으로
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <!-- 검색 및 필터 -->
			<form action="index.php" method="GET" class="mb-4">
				<input type="hidden" name="tab" value="bookings">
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
							<input type="text" name="search" class="form-control border-start-0" 
								   placeholder="예약번호, 상품명, 회원명, 이메일, 연락처 검색..." 
								   value="<?php echo h($search); ?>">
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
								<option value="confirmed" <?php echo $statusFilter === 'confirmed' ? 'selected' : ''; ?>>확정됨</option>
								<option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>취소됨</option>
								<option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>완료됨</option>
							</select>
						</div>
					</div>
					<div class="col-md-2 mb-2 d-grid gap-2">
						<button type="submit" class="btn btn-primary">
							<i class="bi bi-search me-1"></i> 검색
						</button>
					</div>
				</div>
				<div class="text-end mt-2">
					<a href="index.php?tab=bookings<?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?>" class="btn btn-outline-secondary">
						<i class="bi bi-arrow-counterclockwise me-1"></i> 필터 초기화
					</a>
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
                // 전체 예약 수 조회
                $totalItems = getTotalBookings($filters);
                $totalPages = ceil($totalItems / $itemsPerPage);
                
                // 예약 목록 조회
                $bookings = getBookings($filters, $itemsPerPage, $offset);
            } catch (Exception $e) {
                echo '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i> 데이터를 불러오는 중 오류가 발생했습니다: ' . h($e->getMessage()) . '</div>';
                $bookings = [];
                $totalItems = 0;
                $totalPages = 0;
            }
            ?>
            
            <?php if ($totalItems > 0): ?>
				<div class="table-responsive">
					<table class="table table-striped datatable">
						<thead>
							<tr>
								<th>예약번호</th>
								<th>상품</th>
								<th>회원</th>
								<th>연락처</th>
								<th>예약일</th>
								<th>인원</th>
								<th>금액</th>
								<th>상태</th>
								<th>등록일</th>
								<th>관리</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($bookings as $booking): ?>
								<tr>
									<td>
										<a href="index.php?tab=bookings&action=view&id=<?php echo $booking['id']; ?>" title="상세보기">
											<?php echo h($booking['booking_number']); ?>
										</a>
									</td>
									<td>
										<a href="index.php?tab=tours&action=view&id=<?php echo $booking['tour_id']; ?>" title="상품 상세보기">
											<?php echo h(mb_substr($booking['tour_title'], 0, 15)) . (mb_strlen($booking['tour_title']) > 15 ? '...' : ''); ?>
										</a>
									</td>
									<td>
										<a href="index.php?tab=users&action=view&id=<?php echo $booking['user_id']; ?>" title="회원 상세보기">
											<?php echo h($booking['user_name']); ?>
										</a>
									</td>
									<td><?php echo h($booking['phone'] ?? '미등록'); ?></td>
									<td><?php echo formatDate($booking['booking_date']); ?></td>
									<td><?php echo h($booking['people']); ?>명</td>
									<td><?php echo formatPrice($booking['total_price']); ?></td>
									<td>
										<?php if ($booking['status'] === 'pending'): ?>
											<span class="badge bg-warning">대기 중</span>
										<?php elseif ($booking['status'] === 'confirmed'): ?>
											<span class="badge bg-primary">확정됨</span>
										<?php elseif ($booking['status'] === 'cancelled'): ?>
											<span class="badge bg-danger">취소됨</span>
										<?php elseif ($booking['status'] === 'completed'): ?>
											<span class="badge bg-success">완료됨</span>
										<?php endif; ?>
									</td>
									<td><?php echo formatDate($booking['created_at']); ?></td>
									<td>
										<div class="btn-group btn-group-sm">
											<a href="index.php?tab=bookings&action=view&id=<?php echo $booking['id']; ?>" class="btn btn-primary" title="상세보기">
												<i class="bi bi-eye"></i>
											</a>
											<?php if ($booking['status'] === 'pending'): ?>
												<button type="button" class="btn btn-success booking-action-btn" data-id="<?php echo $booking['id']; ?>" data-action="confirmed" title="확정">
													<i class="bi bi-check-lg"></i>
												</button>
												<button type="button" class="btn btn-danger booking-action-btn" data-id="<?php echo $booking['id']; ?>" data-action="cancelled" title="취소">
													<i class="bi bi-x-lg"></i>
												</button>
											<?php elseif ($booking['status'] === 'confirmed'): ?>
												<button type="button" class="btn btn-success booking-action-btn" data-id="<?php echo $booking['id']; ?>" data-action="completed" title="완료">
													<i class="bi bi-check-square"></i>
												</button>
												<button type="button" class="btn btn-danger booking-action-btn" data-id="<?php echo $booking['id']; ?>" data-action="cancelled" title="취소">
													<i class="bi bi-x-lg"></i>
												</button>
											<?php endif; ?>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
                <?php if ($totalPages > 1 && !isset($_GET['datatable'])): ?>
                    <nav aria-label="페이지 네비게이션">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="index.php?tab=bookings&page=1<?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?>" aria-label="처음">
                                        <span aria-hidden="true">&laquo;&laquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="index.php?tab=bookings&page=<?php echo $page - 1; ?><?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?>" aria-label="이전">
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
                                    <a class="page-link" href="index.php?tab=bookings&page=<?php echo $i; ?><?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="index.php?tab=bookings&page=<?php echo $page + 1; ?><?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?>" aria-label="다음">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="index.php?tab=bookings&page=<?php echo $totalPages; ?><?php echo $tourId ? "&tour_id={$tourId}" : ""; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?>" aria-label="마지막">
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
                        echo '<i class="bi bi-info-circle me-2"></i> 등록된 예약이 없습니다.';
                    }
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- 예약 상태 변경 모달 (목록 페이지) -->
<div class="modal fade" id="bookingActionModal" tabindex="-1" aria-labelledby="bookingActionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="update_booking_status" value="1">
                <input type="hidden" name="booking_id" id="booking_id">
                <input type="hidden" name="booking_status" id="booking_status">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="bookingActionModalLabel">예약 상태 변경</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
					<div class="modal-body">
						<p id="booking_action_text">예약 상태를 변경하시겠습니까?</p>
						<div class="mb-3">
							<label for="admin_note" class="form-label">관리자 메모 (선택사항)</label>
							<textarea class="form-control" id="admin_note" name="admin_note" rows="3" placeholder="예약에 대한 내부 메모를 작성하세요..."></textarea>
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
            // 예약 상태 변경 버튼 이벤트
            const actionButtons = document.querySelectorAll('.booking-action-btn');
            
            actionButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const bookingId = this.getAttribute('data-id');
                    const action = this.getAttribute('data-action');
                    const modal = new bootstrap.Modal(document.getElementById('bookingActionModal'));
                    
                    document.getElementById('booking_id').value = bookingId;
                    document.getElementById('booking_status').value = action;
                    
                    let actionText = '예약 상태를 ';
                    if (action === 'confirmed') {
                        actionText += '<strong class="text-primary">확정됨</strong>';
                    } else if (action === 'cancelled') {
                        actionText += '<strong class="text-danger">취소됨</strong>';
                    } else if (action === 'completed') {
                        actionText += '<strong class="text-success">완료됨</strong>';
                    }
                    actionText += '으로 변경하시겠습니까?';
                    
                    document.getElementById('booking_action_text').innerHTML = actionText;
                    
                    modal.show();
                });
            });
        });
    </script>

<?php elseif ($action === 'view' && $bookingId > 0): ?>
    <!-- 예약 상세 보기 -->
    <?php
    try {
        $booking = getBookingDetails($bookingId);
        
        if (!$booking) {
            throw new Exception('존재하지 않는 예약입니다.');
        }
    } catch (Exception $e) {
        echo '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i> ' . h($e->getMessage()) . '</div>';
        echo '<div class="text-center my-3"><a href="index.php?tab=bookings" class="btn btn-primary">예약 목록으로 돌아가기</a></div>';
        // 함수 종료
        return;
    }
    ?>
    
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-calendar-check me-2"></i> 예약 상세 정보</h5>
            <div>
                <a href="index.php?tab=bookings<?php echo isset($_GET['back']) ? '&' . $_GET['back'] : ''; ?>" class="btn btn-outline-secondary me-2">
                    <i class="bi bi-arrow-left"></i> 목록으로
                </a>
                <?php if ($booking['status'] === 'pending'): ?>
                    <button type="button" class="btn btn-success me-2 booking-action-btn" data-id="<?php echo $bookingId; ?>" data-action="confirmed">
                        <i class="bi bi-check-lg"></i> 확정으로 변경
                    </button>
                    <button type="button" class="btn btn-danger booking-action-btn" data-id="<?php echo $bookingId; ?>" data-action="cancelled">
                        <i class="bi bi-x-lg"></i> 취소로 변경
                    </button>
                <?php elseif ($booking['status'] === 'confirmed'): ?>
                    <button type="button" class="btn btn-success me-2 booking-action-btn" data-id="<?php echo $bookingId; ?>" data-action="completed">
                        <i class="bi bi-check-square"></i> 완료로 변경
                    </button>
                    <button type="button" class="btn btn-danger booking-action-btn" data-id="<?php echo $bookingId; ?>" data-action="cancelled">
                        <i class="bi bi-x-lg"></i> 취소로 변경
                    </button>
                <?php elseif ($booking['status'] === 'cancelled'): ?>
                    <button type="button" class="btn btn-success booking-action-btn" data-id="<?php echo $bookingId; ?>" data-action="confirmed">
                        <i class="bi bi-check-lg"></i> 확정으로 변경
                    </button>
                <?php elseif ($booking['status'] === 'completed'): ?>
                    <button type="button" class="btn btn-warning booking-action-btn" data-id="<?php echo $bookingId; ?>" data-action="confirmed">
                        <i class="bi bi-arrow-repeat"></i> 확정으로 되돌리기
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="text-center">
                        <?php if (!empty($booking['tour_image'])): ?>
                            <img src="<?php echo h($booking['tour_image']); ?>" alt="<?php echo h($booking['tour_title']); ?>" class="img-fluid rounded mb-3" style="max-height: 200px;">
                        <?php else: ?>
                            <div class="bg-light rounded p-4 mb-3 d-flex align-items-center justify-content-center" style="height: 200px;">
                                <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                            </div>
                        <?php endif; ?>
                        <h5><a href="index.php?tab=tours&action=view&id=<?php echo $booking['tour_id']; ?>"><?php echo h($booking['tour_title']); ?></a></h5>
                        <div class="mt-2">
                            <span class="badge <?php 
                                if ($booking['status'] === 'pending') echo 'bg-warning';
                                elseif ($booking['status'] === 'confirmed') echo 'bg-primary';
                                elseif ($booking['status'] === 'cancelled') echo 'bg-danger';
                                elseif ($booking['status'] === 'completed') echo 'bg-success';
                            ?> fs-6 p-2">
                                <?php 
                                    if ($booking['status'] === 'pending') echo '대기 중';
                                    elseif ($booking['status'] === 'confirmed') echo '확정됨';
                                    elseif ($booking['status'] === 'cancelled') echo '취소됨';
                                    elseif ($booking['status'] === 'completed') echo '완료됨';
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="mt-4">
						<h6><i class="bi bi-person-circle me-2"></i> 예약자 정보</h6>
						<p><i class="bi bi-person"></i> <a href="index.php?tab=users&action=view&id=<?php echo $booking['user_id']; ?>"><?php echo h($booking['user_name']); ?></a></p>
						<p><i class="bi bi-envelope"></i> <?php echo h($booking['user_email']); ?></p>
						<p><i class="bi bi-telephone"></i> <?php echo h($booking['phone'] ?? $booking['user_phone'] ?? '미등록'); ?></p>
					</div>
                </div>
                
                <div class="col-md-8">
					<table class="table table-bordered">
						<tr>
							<th style="width: 150px;">예약번호</th>
							<td><?php echo h($booking['booking_number']); ?></td>
						</tr>
						<tr>
							<th>예약일</th>
							<td><?php echo formatDate($booking['booking_date']); ?></td>
						</tr>
						<tr>
							<th>인원</th>
							<td><?php echo h($booking['people']); ?>명</td>
						</tr>
						<tr>
							<th>연락처</th>
							<td><?php echo h($booking['phone'] ?? '미등록'); ?></td>
						</tr>
						<tr>
							<th>총 금액</th>
							<td><?php echo formatPrice($booking['total_price']); ?></td>
						</tr>
						<?php if ($booking['used_point'] > 0): ?>
							<tr>
								<th>사용 포인트</th>
								<td><?php echo number_format($booking['used_point']); ?> P</td>
							</tr>
							<tr>
								<th>실제 결제금액</th>
								<td><?php echo formatPrice($booking['total_price']); ?></td>
							</tr>
						<?php endif; ?>
						<tr>
							<th>예약 등록일</th>
							<td><?php echo formatDate($booking['created_at'], true); ?></td>
						</tr>
						<tr>
							<th>최종 수정일</th>
							<td><?php echo formatDate($booking['updated_at'], true); ?></td>
						</tr>
						<?php if (!empty($booking['admin_note'])): ?>
							<tr>
								<th>관리자 메모</th>
								<td>
									<div class="p-3 bg-light rounded border-start border-4 border-primary">
										<?php echo nl2br(h($booking['admin_note'])); ?>
									</div>
								</td>
							</tr>
						<?php endif; ?>
					</table>
                    
                    <!-- 리뷰 목록 -->
                    <?php
                    $stmt = $pdo->prepare("
                        SELECT r.*, u.name as user_name
                        FROM reviews r
                        JOIN users u ON r.user_id = u.id
                        WHERE r.booking_id = :booking_id
                    ");
                    $stmt->execute(['booking_id' => $bookingId]);
                    $reviews = $stmt->fetchAll();
                    ?>
                    
                    <?php if (!empty($reviews)): ?>
                        <div class="mt-4">
                            <h5><i class="bi bi-star-fill text-warning me-2"></i> 이 예약의 리뷰</h5>
                            <?php foreach ($reviews as $review): ?>
                                <div class="card mb-3">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="fw-bold"><?php echo h($review['user_name']); ?></span>
                                            <span class="text-warning ms-2">
                                                <?php echo str_repeat('★', $review['rating']); ?>
                                                <?php echo str_repeat('☆', 5 - $review['rating']); ?>
                                            </span>
                                        </div>
                                        <div>
                                            <a href="index.php?tab=reviews&action=view&id=<?php echo $review['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye me-1"></i> 리뷰 상세보기
                                            </a>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <p><?php echo nl2br(h($review['content'])); ?></p>
                                        <div class="text-muted small">작성일: <?php echo formatDate($review['created_at']); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- 예약 삭제 폼 수정 (상세 페이지 하단) -->
					<form action="index.php?tab=bookings" method="POST" class="mt-4" 
						  onsubmit="return confirm('정말로 이 예약을 삭제하시겠습니까?\n\n이 작업은 되돌릴 수 없으며, 사용된 포인트는 환불됩니다.');">
						<input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
						<input type="hidden" name="delete_booking" value="1">
						<input type="hidden" name="booking_id" value="<?php echo $bookingId; ?>">
						<button type="submit" class="btn btn-danger">
							<i class="bi bi-trash"></i> 예약 삭제
						</button>
					</form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- 예약 상태 변경 모달 (상세 페이지) -->
<div class="modal fade" id="bookingActionModal" tabindex="-1" aria-labelledby="bookingActionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="update_booking_status" value="1">
                <input type="hidden" name="booking_id" id="booking_id" value="<?php echo $bookingId; ?>">
                <input type="hidden" name="booking_status" id="booking_status">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="bookingActionModalLabel">예약 상태 변경</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
					<div class="modal-body">
						<p id="booking_action_text">예약 상태를 변경하시겠습니까?</p>
						<div class="mb-3">
							<label for="admin_note" class="form-label">관리자 메모 (선택사항)</label>
							<textarea class="form-control" id="admin_note" name="admin_note" rows="3" placeholder="예약에 대한 내부 메모를 작성하세요..."><?php echo h($booking['admin_note'] ?? ''); ?></textarea>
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
            // 예약 상태 변경 버튼 이벤트
            const actionButtons = document.querySelectorAll('.booking-action-btn');
            
            actionButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const action = this.getAttribute('data-action');
                    const modal = new bootstrap.Modal(document.getElementById('bookingActionModal'));
                    
                    document.getElementById('booking_status').value = action;
                    
                    let actionText = '예약 상태를 ';
                    if (action === 'confirmed') {
                        actionText += '<strong class="text-primary">확정됨</strong>';
                    } else if (action === 'cancelled') {
                        actionText += '<strong class="text-danger">취소됨</strong>';
                    } else if (action === 'completed') {
                        actionText += '<strong class="text-success">완료됨</strong>';
                    }
                    actionText += '으로 변경하시겠습니까?';
                    
                    document.getElementById('booking_action_text').innerHTML = actionText;
                    
                    modal.show();
                });
            });
        });
    </script>
<?php endif; ?>