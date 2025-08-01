<?php
/*
 * 파일명: index.php
 * 위치: /var/www/html/travel/admin/index.php
 * 기능: 관리자 대시보드 메인 페이지
 * 작성일: 2025-05-19
 * 수정일: 2025-05-21
 */
ob_start();
require_once(__DIR__ . '/../includes/functions.php');

// 관리자 권한 확인
requireAdmin();

// 현재 선택된 메뉴 탭
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';

// 페이지 제목 설정
$pageTitle = '관리자 페이지';
$tabTitle = '';
/*
 * 파일명: index.php의 AJAX 처리 코드 수정 (최종 버전)
 * 위치: /var/www/html/travel/admin/index.php
 * 기능: AJAX 회원 검색 코드 수정 - 직접 SQL 구성
 * 수정일: 2025-05-20
 */

// AJAX 요청 처리
if (isset($_GET['tab']) && $_GET['tab'] === 'ajax') {
    // 헤더 설정
    header('Content-Type: application/json');
    
    // 액션 확인
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    
    // AJAX 요청 처리
    switch ($action) {
        case 'search_users':
            // 검색어 확인
            $keyword = isset($_GET['keyword']) ? $_GET['keyword'] : '';
            
            if (empty($keyword) || strlen($keyword) < 2) {
                echo json_encode(['error' => '검색어는 2글자 이상 입력해주세요.']);
                exit;
            }
            
            try {
                // 데이터베이스 연결
                $pdo = getDB();
                
                // 검색어에 와일드카드 추가
                $searchKeyword = '%' . $keyword . '%';
                
                // SQL 쿼리 준비
                $sql = "
                    SELECT id, username, name, email, point
                    FROM users
                    WHERE name LIKE ? OR email LIKE ? OR username LIKE ?
                    ORDER BY name ASC
                    LIMIT 10
                ";
                
                // 준비된 문 생성
                $stmt = $pdo->prepare($sql);
                
                // 순서 기반 바인딩 (? 사용)
                $stmt->bindValue(1, $searchKeyword, PDO::PARAM_STR);
                $stmt->bindValue(2, $searchKeyword, PDO::PARAM_STR); 
                $stmt->bindValue(3, $searchKeyword, PDO::PARAM_STR);
                
                // 쿼리 실행
                $stmt->execute();
                
                // 결과 가져오기
                $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // 결과 반환
                echo json_encode($users);
            } catch (Exception $e) {
                // 오류 로깅
                error_log('회원 검색 오류: ' . $e->getMessage());
                
                // 클라이언트에게 오류 메시지 반환
                echo json_encode(['error' => '데이터베이스 오류: ' . $e->getMessage()]);
            }
            exit;
            break;
            
        default:
            echo json_encode(['error' => '잘못된 요청입니다.']);
            exit;
            break;
    }
}

// 회원 관리 탭에서 포인트 내역 AJAX 요청 처리
if (isset($_GET['tab']) && $_GET['tab'] === 'users' && isset($_GET['ajax']) && $_GET['ajax'] === 'point_history' && isset($_GET['user_id'])) {
    // 다른 출력이 없도록 출력 버퍼 정리
    if (ob_get_level()) {
        ob_clean();
    }
    
    header('Content-Type: application/json; charset=utf-8');
    
    try {
        $pdo = getDB();
        $targetUserId = (int)$_GET['user_id'];
        
        // 최근 포인트 내역 10개 조회
        $stmt = $pdo->prepare("
            SELECT pt.*, u.name as user_name
            FROM point_transactions pt
            JOIN users u ON pt.user_id = u.id
            WHERE pt.user_id = :user_id
            ORDER BY pt.created_at DESC
            LIMIT 10
        ");
        $stmt->execute(['user_id' => $targetUserId]);
        $pointHistory = $stmt->fetchAll();
        
        // HTML 생성
        $html = '';
        if (count($pointHistory) > 0) {
            $html .= '<div class="table-responsive">';
            $html .= '<table class="table table-sm table-striped">';
            $html .= '<thead><tr>';
            $html .= '<th>날짜</th>';
            $html .= '<th>유형</th>';
            $html .= '<th>내용</th>';
            $html .= '<th>변동</th>';
            $html .= '<th>잔액</th>';
            $html .= '</tr></thead>';
            $html .= '<tbody>';
            
            foreach ($pointHistory as $point) {
                $typeLabels = [
                    'signup' => '회원가입',
                    'review' => '리뷰 작성',
                    'booking' => '예약',
                    'admin' => '관리자',
                    'deposit' => '충전',
                    'withdrawal' => '출금'
                ];
                $typeLabel = isset($typeLabels[$point['type']]) ? $typeLabels[$point['type']] : $point['type'];
                $typeClass = $point['amount'] >= 0 ? 'bg-success' : 'bg-danger';
                $amountClass = $point['amount'] >= 0 ? 'text-success' : 'text-danger';
                $amountPrefix = $point['amount'] >= 0 ? '+' : '';
                
                $html .= '<tr>';
                $html .= '<td><small>' . date('m/d H:i', strtotime($point['created_at'])) . '</small></td>';
                $html .= '<td><span class="badge ' . $typeClass . '" style="font-size: 0.7rem;">' . $typeLabel . '</span></td>';
                $html .= '<td><small>' . htmlspecialchars($point['description'], ENT_QUOTES, 'UTF-8') . '</small></td>';
                $html .= '<td class="' . $amountClass . '"><small><strong>' . $amountPrefix . number_format($point['amount']) . '</strong></small></td>';
                $html .= '<td><small>' . number_format($point['balance']) . '</small></td>';
                $html .= '</tr>';
            }
            
            $html .= '</tbody>';
            $html .= '</table>';
            $html .= '</div>';
            
            // 전체 내역 보기 링크
            $html .= '<div class="text-center mt-2">';
            $html .= '<a href="?tab=users&action=points&id=' . $targetUserId . '" class="btn btn-sm btn-outline-primary" target="_blank">';
            $html .= '<i class="bi bi-list-ul"></i> 전체 포인트 내역 보기';
            $html .= '</a>';
            $html .= '</div>';
        } else {
            $html .= '<div class="alert alert-info mb-0">포인트 내역이 없습니다.</div>';
        }
        
        echo json_encode(['success' => true, 'html' => $html]);
    } catch (Exception $e) {
        error_log('Point history AJAX error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit; // 여기서 종료하여 HTML 출력 방지
}

// 기존 index.php 코드는 여기서부터 계속...
// 통계 데이터 가져오기
switch ($tab) {
    case 'dashboard':
        $tabTitle = '대시보드';
        $totalUsers = countUsers();
        $totalTours = countTours();
        $totalBookings = countBookings();
        $pendingBookings = countBookingsByStatus('pending');
        $recentBookings = getRecentBookings(5);
        $recentUsers = getRecentUsers(5);
        
        // 추가 통계: 포인트 관련
        $totalPoints = getTotalPoints();
        $pendingWithdrawals = getPendingWithdrawals();
        $monthlyPointStats = getMonthlyPointStats();
        
        // 추가 통계: 예약 상태별
        $confirmedBookings = countBookingsByStatus('confirmed');
        $cancelledBookings = countBookingsByStatus('cancelled');
        $completedBookings = countBookingsByStatus('completed');
        
        break;
        
    case 'tours':
        $tabTitle = '여행 상품 관리';
        break;
        
    case 'bookings':
        $tabTitle = '예약 관리';
        break;
        
    case 'users':
        $tabTitle = '회원 관리';
        break;
        
    case 'reviews':
        $tabTitle = '리뷰 관리';
        break;
        
    case 'payments':
        $tabTitle = '포인트/결제 관리';
        break;
        
    case 'settings':
        $tabTitle = '시스템 설정';
        break;

}

// 페이지 타이틀 완성
$pageTitle .= ' - ' . $tabTitle;

// 헤더 포함 (관리자용 헤더)
include(__DIR__ . '/templates/header.php');
?>

<!-- 메인 컨테이너 -->
<div class="d-flex" id="wrapper">
    <!-- 사이드바 -->
    <div class="border-end bg-white" id="sidebar-wrapper">
        <div class="sidebar-heading border-bottom bg-light">
            <?php echo SITE_NAME; ?> 관리자
        </div>
        <div class="list-group list-group-flush">
            <a href="?tab=dashboard" class="list-group-item list-group-item-action <?php echo $tab === 'dashboard' ? 'active' : ''; ?>">
                <i class="bi bi-speedometer2 me-2"></i> 대시보드
            </a>
            <a href="?tab=tours" class="list-group-item list-group-item-action <?php echo $tab === 'tours' ? 'active' : ''; ?>">
                <i class="bi bi-globe me-2"></i> 여행 상품 관리
            </a>
            <a href="?tab=bookings" class="list-group-item list-group-item-action <?php echo $tab === 'bookings' ? 'active' : ''; ?>">
                <i class="bi bi-calendar-check me-2"></i> 예약 관리
            </a>
            <a href="?tab=users" class="list-group-item list-group-item-action <?php echo $tab === 'users' ? 'active' : ''; ?>">
                <i class="bi bi-people me-2"></i> 회원 관리
            </a>
            <a href="?tab=reviews" class="list-group-item list-group-item-action <?php echo $tab === 'reviews' ? 'active' : ''; ?>">
                <i class="bi bi-star me-2"></i> 리뷰 관리
            </a>
            <a href="?tab=payments" class="list-group-item list-group-item-action <?php echo $tab === 'payments' ? 'active' : ''; ?>">
                <i class="bi bi-cash-coin me-2"></i> 포인트/결제 관리
            </a>
            <a href="?tab=settings" class="list-group-item list-group-item-action <?php echo $tab === 'settings' ? 'active' : ''; ?>">
                <i class="bi bi-gear me-2"></i> 시스템 설정
            </a>
            <a href="<?php echo SITE_URL; ?>" class="list-group-item list-group-item-action">
                <i class="bi bi-box-arrow-up-right me-2"></i> 사이트로 이동
            </a>
            <a href="<?php echo SITE_URL; ?>/logout.php" class="list-group-item list-group-item-action text-danger">
                <i class="bi bi-box-arrow-right me-2"></i> 로그아웃
            </a>
        </div>
    </div>
    
    <!-- 페이지 콘텐츠 -->
    <div id="page-content-wrapper">
        <!-- 상단 내비게이션 -->
        <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
            <div class="container-fluid">
                <button class="btn btn-sm btn-primary" id="sidebarToggle">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="ms-3 my-0"><?php echo $tabTitle; ?></h5>
                <div class="ms-auto">
                    <span class="me-3">
                        <i class="bi bi-person-circle me-1"></i>
                        <?php echo h(getCurrentUser()['name']); ?>
                    </span>
                </div>
            </div>
        </nav>
        
        <!-- 콘텐츠 영역 -->
        <div class="container-fluid p-4">
            <?php echo displayFlashMessage(); ?>
            
            <?php if ($tab === 'dashboard'): ?>
                <!-- 대시보드 -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card bg-primary text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-white-50">총 회원 수</h6>
                                        <h2 class="mb-0"><?php echo number_format($totalUsers); ?></h2>
                                    </div>
                                    <div>
                                        <i class="bi bi-people-fill fs-1"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a href="?tab=users" class="text-white stretched-link">상세 보기</a>
                                <div class="text-white"><i class="bi bi-chevron-right"></i></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card bg-success text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-white-50">총 여행 상품</h6>
                                        <h2 class="mb-0"><?php echo number_format($totalTours); ?></h2>
                                    </div>
                                    <div>
                                        <i class="bi bi-globe fs-1"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a href="?tab=tours" class="text-white stretched-link">상세 보기</a>
                                <div class="text-white"><i class="bi bi-chevron-right"></i></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card bg-warning text-dark h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-dark-50">총 예약 수</h6>
                                        <h2 class="mb-0"><?php echo number_format($totalBookings); ?></h2>
                                    </div>
                                    <div>
                                        <i class="bi bi-calendar-check fs-1"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a href="?tab=bookings" class="text-dark stretched-link">상세 보기</a>
                                <div class="text-dark"><i class="bi bi-chevron-right"></i></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card bg-danger text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-white-50">승인 대기 예약</h6>
                                        <h2 class="mb-0"><?php echo number_format($pendingBookings); ?></h2>
                                    </div>
                                    <div>
                                        <i class="bi bi-hourglass-split fs-1"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a href="?tab=bookings&status=pending" class="text-white stretched-link">처리하기</a>
                                <div class="text-white"><i class="bi bi-chevron-right"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 포인트 통계 (추가) -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card bg-info text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-white-50">총 포인트 잔액</h6>
                                        <h2 class="mb-0"><?php echo number_format($totalPoints); ?> P</h2>
                                    </div>
                                    <div>
                                        <i class="bi bi-coin fs-1"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a href="?tab=payments&subtab=transactions" class="text-white stretched-link">상세 보기</a>
                                <div class="text-white"><i class="bi bi-chevron-right"></i></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card bg-warning text-dark h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-dark-50">대기 중인 출금</h6>
                                        <h2 class="mb-0"><?php echo number_format($pendingWithdrawals); ?> P</h2>
                                    </div>
                                    <div>
                                        <i class="bi bi-cash-stack fs-1"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a href="?tab=payments&subtab=requests&status=pending&type=withdrawal" class="text-dark stretched-link">처리하기</a>
                                <div class="text-dark"><i class="bi bi-chevron-right"></i></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <h6 class="mb-0">예약 상태별 통계</h6>
                            </div>
                            <div class="card-body d-flex align-items-center justify-content-center">
                                <div style="width: 100%; height: 160px;">
                                    <canvas id="bookingStatusChart" 
                                            data-pending="<?php echo $pendingBookings; ?>" 
                                            data-confirmed="<?php echo $confirmedBookings; ?>" 
                                            data-cancelled="<?php echo $cancelledBookings; ?>" 
                                            data-completed="<?php echo $completedBookings; ?>">
                                    </canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">최근 예약</h6>
                                <a href="?tab=bookings" class="btn btn-sm btn-outline-primary">모두 보기</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($recentBookings) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover table-sm">
                                            <thead>
                                                <tr>
                                                    <th>예약번호</th>
                                                    <th>회원</th>
                                                    <th>예약일</th>
                                                    <th>상태</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recentBookings as $booking): ?>
                                                    <tr>
                                                        <td>
                                                            <a href="?tab=bookings&action=view&id=<?php echo $booking['id']; ?>">
                                                                <?php echo h($booking['booking_number']); ?>
                                                            </a>
                                                        </td>
                                                        <td><?php echo h($booking['user_name']); ?></td>
                                                        <td><?php echo formatDate($booking['booking_date']); ?></td>
                                                        <td>
                                                            <?php
                                                            $statusClasses = [
                                                                'pending' => 'warning',
                                                                'confirmed' => 'success',
                                                                'cancelled' => 'danger',
                                                                'completed' => 'secondary'
                                                            ];
                                                            $statusClass = $statusClasses[$booking['status']] ?? 'secondary';
                                                            $statusLabels = [
                                                                'pending' => '대기',
                                                                'confirmed' => '확정',
                                                                'cancelled' => '취소',
                                                                'completed' => '완료'
                                                            ];
                                                            $statusLabel = $statusLabels[$booking['status']] ?? $booking['status'];
                                                            ?>
                                                            <span class="badge bg-<?php echo $statusClass; ?>">
                                                                <?php echo $statusLabel; ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-center my-4">최근 예약이 없습니다.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">신규 회원</h6>
                                <a href="?tab=users" class="btn btn-sm btn-outline-primary">모두 보기</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($recentUsers) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover table-sm">
                                            <thead>
                                                <tr>
                                                    <th>이름</th>
                                                    <th>이메일</th>
                                                    <th>포인트</th>
                                                    <th>가입일</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recentUsers as $user): ?>
                                                    <tr>
                                                        <td>
                                                            <a href="?tab=users&action=view&id=<?php echo $user['id']; ?>">
                                                                <?php echo h($user['name']); ?>
                                                            </a>
                                                        </td>
                                                        <td><?php echo h($user['email']); ?></td>
                                                        <td><?php echo number_format($user['point']); ?></td>
                                                        <td><?php echo formatDate($user['created_at']); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-center my-4">최근 가입한 회원이 없습니다.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 포인트 및 월별 매출 차트 (추가) -->
                <div class="row">
                    <div class="col-md-12 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">월별 포인트 사용/적립 현황</h6>
                            </div>
                            <div class="card-body">
                                <div style="height: 300px;">
                                    <canvas id="monthlySalesChart" 
                                            data-months='<?php echo json_encode(array_column($monthlyPointStats, "month")); ?>'
                                            data-earned='<?php echo json_encode(array_column($monthlyPointStats, "earned")); ?>'
                                            data-used='<?php echo json_encode(array_column($monthlyPointStats, "used")); ?>'>
                                    </canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
            <?php elseif ($tab === 'tours'): ?>
                <!-- 여행 상품 관리 -->
                <?php include(__DIR__ . '/templates/tours.php'); ?>
                
            <?php elseif ($tab === 'bookings'): ?>
                <!-- 예약 관리 -->
                <?php include(__DIR__ . '/templates/bookings.php'); ?>
                
            <?php elseif ($tab === 'users'): ?>
                <!-- 회원 관리 -->
                <?php include(__DIR__ . '/templates/users.php'); ?>
                
            <?php elseif ($tab === 'reviews'): ?>
                <!-- 리뷰 관리 -->
                <?php include(__DIR__ . '/templates/reviews.php'); ?>
                
            <?php elseif ($tab === 'payments'): ?>
                <!-- 포인트/결제 관리 -->
                <?php include(__DIR__ . '/templates/payments.php'); ?>
                
            <?php elseif ($tab === 'settings'): ?>
                <!-- 시스템 설정 -->
                <?php include(__DIR__ . '/templates/settings.php'); ?>
                
            <?php else: ?>
                <div class="alert alert-danger">
                    잘못된 탭을 요청했습니다.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// 푸터 포함 (관리자용 푸터)
include(__DIR__ . '/templates/footer.php');

/**
 * 전체 회원 수를 가져오는 함수
 */
function countUsers() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    return $stmt->fetchColumn();
}

/**
 * 전체 투어 수를 가져오는 함수
 */
function countTours() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
    return $stmt->fetchColumn();
}

/**
 * 전체 예약 수를 가져오는 함수
 */
function countBookings() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings");
    return $stmt->fetchColumn();
}

/**
 * 상태별 예약 수를 가져오는 함수
 */
function countBookingsByStatus($status) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE status = :status");
    $stmt->execute(['status' => $status]);
    return $stmt->fetchColumn();
}

/**
 * 최근 예약 목록을 가져오는 함수
 */
function getRecentBookings($limit = 5) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT b.*, u.name as user_name, t.title as tour_title
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN tours t ON b.tour_id = t.id
        ORDER BY b.created_at DESC
        LIMIT :limit
    ");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * 최근 가입 회원 목록을 가져오는 함수
 */
function getRecentUsers($limit = 5) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        ORDER BY created_at DESC
        LIMIT :limit
    ");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * 총 포인트 잔액을 가져오는 함수
 */
function getTotalPoints() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT SUM(point) as total_points FROM users");
    return $stmt->fetchColumn() ?: 0;
}

/**
 * 대기 중인 출금 요청 금액을 가져오는 함수
 */
function getPendingWithdrawals() {
    $pdo = getDB();
    $stmt = $pdo->query("
        SELECT SUM(amount) as pending_withdrawals 
        FROM payment_requests 
        WHERE type = 'withdrawal' AND status = 'pending'
    ");
    return $stmt->fetchColumn() ?: 0;
}

/**
 * 월별 포인트 통계를 가져오는 함수
 */
function getMonthlyPointStats($months = 6) {
    $pdo = getDB();
    
    // 최근 몇 개월간의 데이터를 가져옴
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            SUM(IF(amount > 0, amount, 0)) as earned,
            SUM(IF(amount < 0, ABS(amount), 0)) as used
        FROM point_transactions
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    
    $stmt->bindValue(':months', $months, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll();
    
    // 결과가 없으면 샘플 데이터 반환
    if (empty($results)) {
        $results = [];
        for ($i = 0; $i < $months; $i++) {
            $date = new DateTime();
            $date->modify("-{$i} month");
            $results[] = [
                'month' => $date->format('Y-m'),
                'earned' => 0,
                'used' => 0
            ];
        }
        // 역순 정렬하여 최신 달이 마지막에 오도록 함
        $results = array_reverse($results);
    }
    
    // 월 이름을 읽기 쉽게 변경 (YYYY-MM -> YYYY년 MM월)
    foreach ($results as &$row) {
        $date = DateTime::createFromFormat('Y-m', $row['month']);
        $row['month'] = $date->format('Y년 m월');
    }
    
    return $results;
}