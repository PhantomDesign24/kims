<?php
/*
 * 파일명: payments.php
 * 위치: /var/www/html/travel/admin/templates/payments.php
 * 기능: 관리자 페이지 - 포인트 및 결제 요청 관리
 * 작성일: 2025-05-19
 * 수정일: 2025-05-21
 */

// 액션 확인
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// 요청 ID 확인
$requestId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 필터 파라미터
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$typeFilter = isset($_GET['type']) ? $_GET['type'] : '';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';

// 날짜 필터 파라미터
$dateFilter = isset($_GET['date_filter']) ? $_GET['date_filter'] : '';
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// 날짜 필터 적용
if (!empty($dateFilter)) {
    $now = new DateTime('now', new DateTimeZone('Asia/Seoul'));
    $endDate = $now->format('Y-m-d');
    
    switch ($dateFilter) {
        case 'today':
            $startDate = $endDate;
            break;
        case 'this_month':
            $startDate = $now->format('Y-m-01');
            break;
        case '1month':
            $now->modify('-1 month');
            $startDate = $now->format('Y-m-d');
            break;
        case '3months':
            $now->modify('-3 months');
            $startDate = $now->format('Y-m-d');
            break;
        case '6months':
            $now->modify('-6 months');
            $startDate = $now->format('Y-m-d');
            break;
        case 'this_year':
            $startDate = $now->format('Y-01-01');
            break;
        case 'all':
            $startDate = '';
            $endDate = '';
            break;
        default:
            // 기본값은 전체 데이터
            $startDate = '';
            $endDate = '';
    }
}

// 페이지 번호
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$itemsPerPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $itemsPerPage;

// 검색 파라미터
$search = isset($_GET['search']) ? $_GET['search'] : '';

// 데이터베이스 연결
$pdo = getDB();

// 입출금 요청 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment_request'])) {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 상태 값 검증
        $status = isset($_POST['status']) ? $_POST['status'] : '';
        if (!in_array($status, ['completed', 'rejected'])) {
            throw new Exception('유효하지 않은 상태 값입니다.');
        }
        
        // 관리자 메모 준비
        $adminNote = isset($_POST['admin_note']) ? $_POST['admin_note'] : '';
        
        // 요청 ID 확인
        $requestId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($requestId <= 0) {
            throw new Exception('유효하지 않은 요청 ID입니다.');
        }
        
        // 요청 정보 조회
        $request = getPaymentRequestDetails($requestId);
        if (!$request) {
            throw new Exception('존재하지 않는 요청입니다.');
        }
        
        // 이미 처리된 요청인지 확인
        if ($request['status'] !== 'pending') {
            throw new Exception('이미 처리된 요청입니다.');
        }
        
        // 요청 처리 및 포인트 반영
        if ($status === 'completed') {
            // 포인트 반영
            if ($request['type'] === 'deposit') {
                // 입금 요청 승인 - 포인트 추가
                $result = addUserPoints(
                    $request['user_id'],
                    $request['amount'],
                    'deposit',
                    $requestId, // reference_id 필드에 입출금 요청 ID 저장
                    '입금 요청 승인'
                );
                
                if (!$result) {
                    throw new Exception('포인트 추가 중 오류가 발생했습니다.');
                }
            } elseif ($request['type'] === 'withdrawal') {
                // 출금 요청 승인 - 포인트 차감
                // 이미 차감되어 있는지 확인 (요청 시 차감되었을 수 있음)
                $transactionExists = checkWithdrawalTransaction($requestId);
                
                if (!$transactionExists) {
                    $result = addUserPoints(
                        $request['user_id'],
                        -$request['amount'],
                        'withdrawal',
                        $requestId, // reference_id 필드에 입출금 요청 ID 저장
                        '출금 요청 승인'
                    );
                    
                    if (!$result) {
                        throw new Exception('포인트 차감 중 오류가 발생했습니다.');
                    }
                }
            }
        } else if ($status === 'rejected' && $request['type'] === 'withdrawal') {
            // 출금 요청 거부 - 이미 차감된 포인트 반환
            $transactionExists = checkWithdrawalTransaction($requestId);
            
            if ($transactionExists) {
                $result = addUserPoints(
                    $request['user_id'],
                    $request['amount'],
                    'admin',
                    $requestId, // reference_id 필드에 입출금 요청 ID 저장
                    '출금 요청 거부로 인한 포인트 반환'
                );
                
                if (!$result) {
                    throw new Exception('포인트 반환 중 오류가 발생했습니다.');
                }
            }
        }
        
        // 요청 상태 업데이트
        $updateResult = updatePaymentRequestStatus($requestId, $status, $adminNote);
        
        if ($updateResult) {
            $statusText = ($status === 'completed') ? '승인' : '거부';
            setFlashMessage('success', '입출금 요청이 성공적으로 ' . $statusText . '되었습니다.');
        } else {
            throw new Exception('입출금 요청 처리 중 오류가 발생했습니다.');
        }
        
        // 리디렉션
        $redirectUrl = isset($_POST['current_url']) && !empty($_POST['current_url']) 
            ? $_POST['current_url'] 
            : "index.php?tab=payments&subtab=requests";
            
        header("Location: " . $redirectUrl);
        exit();
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        $redirectUrl = isset($_POST['current_url']) && !empty($_POST['current_url']) 
            ? $_POST['current_url'] 
            : "index.php?tab=payments" . ($requestId > 0 ? "&action=view&id={$requestId}" : "&subtab=requests");
            
        header("Location: " . $redirectUrl);
        exit();
    }
}

// 수동 포인트 추가 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_points'])) {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 입력 값 검증
        $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 0;
        $description = isset($_POST['description']) ? $_POST['description'] : '';
        
        if ($userId <= 0) {
            throw new Exception('유효하지 않은 사용자 ID입니다.');
        }
        
        if ($amount == 0) {
            throw new Exception('포인트 금액은 0이 아니어야 합니다.');
        }
        
        if (empty($description)) {
            throw new Exception('포인트 변경 사유를 입력해주세요.');
        }
        
        // 사용자 확인
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('존재하지 않는 사용자입니다.');
        }
        
        // 포인트 추가
        $result = addUserPoints(
            $userId,
            $amount,
            'admin',
            null,
            $description
        );
        
        if ($result) {
            setFlashMessage('success', '포인트가 성공적으로 ' . ($amount > 0 ? '추가' : '차감') . '되었습니다.');
        } else {
            throw new Exception('포인트 처리 중 오류가 발생했습니다.');
        }
        
        // 리디렉션
        if ($userId > 0) {
            redirect("index.php?tab=users&action=view&id={$userId}");
        } else {
            redirect("index.php?tab=payments");
        }
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        if ($userId > 0) {
            redirect("index.php?tab=users&action=view&id={$userId}");
        } else {
            redirect("index.php?tab=payments");
        }
    }
}
// 포인트 내역 삭제 처리 (기존 코드의 "수동 포인트 추가 처리" 부분 바로 다음에 추가)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_point_transaction'])) {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 트랜잭션 ID 확인
        $transactionId = isset($_POST['transaction_id']) ? (int)$_POST['transaction_id'] : 0;
        if ($transactionId <= 0) {
            throw new Exception('유효하지 않은 트랜잭션 ID입니다.');
        }
        
        // 트랜잭션 정보 조회
        $stmt = $pdo->prepare("
            SELECT pt.*, u.point as current_balance 
            FROM point_transactions pt
            JOIN users u ON pt.user_id = u.id
            WHERE pt.id = :id
        ");
        $stmt->execute(['id' => $transactionId]);
        $transaction = $stmt->fetch();
        
        if (!$transaction) {
            throw new Exception('존재하지 않는 포인트 내역입니다.');
        }
        
        // 삭제 사유 확인
        $deleteReason = isset($_POST['delete_reason']) ? trim($_POST['delete_reason']) : '';
        if (empty($deleteReason)) {
            throw new Exception('삭제 사유를 입력해주세요.');
        }
        
        // 트랜잭션 시작
        $pdo->beginTransaction();
        
        try {
            // 1. 포인트 복구 (삭제할 트랜잭션의 반대 금액 적용)
            $restoreAmount = -$transaction['amount'];
            $newBalance = $transaction['current_balance'] + $restoreAmount;
            
            // 2. 사용자 포인트 업데이트
            $stmt = $pdo->prepare("UPDATE users SET point = :point WHERE id = :id");
            $stmt->execute([
                'point' => $newBalance,
                'id' => $transaction['user_id']
            ]);
            
            // 3. 복구 내역 추가
            $now = new DateTime('now', new DateTimeZone('Asia/Seoul'));
            $currentTime = $now->format('Y-m-d H:i:s');
            
            $stmt = $pdo->prepare("
                INSERT INTO point_transactions (user_id, amount, balance, type, reference_id, description, created_at)
                VALUES (:user_id, :amount, :balance, :type, :reference_id, :description, :created_at)
            ");
            $stmt->execute([
                'user_id' => $transaction['user_id'],
                'amount' => $restoreAmount,
                'balance' => $newBalance,
                'type' => 'admin',
                'reference_id' => $transactionId,
                'description' => '포인트 내역 삭제로 인한 복구 - ' . $deleteReason,
                'created_at' => $currentTime
            ]);
            
            // 4. 원본 트랜잭션에 삭제 표시 (실제로 삭제하지 않고 설명에 추가)
            $stmt = $pdo->prepare("
                UPDATE point_transactions 
                SET description = CONCAT(description, ' [삭제됨: ', :reason, ']')
                WHERE id = :id
            ");
            $stmt->execute([
                'reason' => $deleteReason,
                'id' => $transactionId
            ]);
            
            // 트랜잭션 커밋
            $pdo->commit();
            
            setFlashMessage('success', '포인트 내역이 삭제되고 포인트가 복구되었습니다.');
        } catch (Exception $e) {
            // 롤백
            $pdo->rollback();
            throw $e;
        }
        
        // 리디렉션
        $redirectUrl = isset($_POST['current_url']) && !empty($_POST['current_url']) 
            ? $_POST['current_url'] 
            : "index.php?tab=payments&subtab=transactions";
            
        header("Location: " . $redirectUrl);
        exit();
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        $redirectUrl = isset($_POST['current_url']) && !empty($_POST['current_url']) 
            ? $_POST['current_url'] 
            : "index.php?tab=payments&subtab=transactions";
            
        header("Location: " . $redirectUrl);
        exit();
    }
}

// 출금 요청에 대한 포인트 차감 트랜잭션이 있는지 확인하는 함수
function checkWithdrawalTransaction($requestId) {
    global $pdo;
    
    // 스키마 확인 결과: point_transactions 테이블은 reference_id 필드를 사용
    try {
        $sql = "
            SELECT COUNT(*) 
            FROM point_transactions 
            WHERE reference_id = :requestId AND type = 'withdrawal'
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['requestId' => $requestId]);
        return ($stmt->fetchColumn() > 0);
    } catch (PDOException $e) {
        error_log('트랜잭션 확인 중 오류 발생: ' . $e->getMessage());
        return false;
    }
}

// 입출금 요청 상태 업데이트 함수
function updatePaymentRequestStatus($requestId, $status, $adminNote) {
    global $pdo;
    
    try {
        // 현재 시간 구하기
        $now = new DateTime('now', new DateTimeZone('Asia/Seoul'));
        $currentTime = $now->format('Y-m-d H:i:s');
        
        $stmt = $pdo->prepare("
            UPDATE payment_requests 
            SET status = :status, 
                admin_note = :admin_note, 
                process_date = :process_date 
            WHERE id = :id
        ");
        
        return $stmt->execute([
            'status' => $status,
            'admin_note' => $adminNote,
            'process_date' => $currentTime,
            'id' => $requestId
        ]);
    } catch (PDOException $e) {
        error_log('입출금 요청 상태 업데이트 오류: ' . $e->getMessage());
        return false;
    }
}

// ===================================
// 입출금 요청 목록 조회 함수 수정
// ===================================

// 입출금 요청 목록 조회 함수
function getPaymentRequests($filters = [], $limit = 10, $offset = 0) {
    global $pdo;
    
    $where = [];
    $params = [];
    
    // 사용자 ID 필터
    if (!empty($filters['user_id'])) {
        $where[] = "pr.user_id = :user_id";
        $params['user_id'] = $filters['user_id'];
    }
    
    // 타입 필터
    if (!empty($filters['type'])) {
        $where[] = "pr.type = :type";
        $params['type'] = $filters['type'];
    }
    
    // 상태 필터
    if (!empty($filters['status'])) {
        $where[] = "pr.status = :status";
        $params['status'] = $filters['status'];
    }
    
    // 검색어 필터
    if (!empty($filters['search'])) {
        $where[] = "(u.name LIKE :search1 OR u.email LIKE :search2 OR pr.account_holder LIKE :search3)";
        $searchParam = '%' . $filters['search'] . '%';
        $params['search1'] = $searchParam;
        $params['search2'] = $searchParam;
        $params['search3'] = $searchParam;
    }
    
    // 날짜 범위 필터
    if (!empty($filters['start_date'])) {
        $where[] = "DATE(pr.request_date) >= :start_date";
        $params['start_date'] = $filters['start_date'];
    }
    
    if (!empty($filters['end_date'])) {
        $where[] = "DATE(pr.request_date) <= :end_date";
        $params['end_date'] = $filters['end_date'];
    }
    
    // WHERE 절 구성
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    // 쿼리 실행
    $sql = "
        SELECT pr.*, u.name as user_name, u.email as user_email
        FROM payment_requests pr
        JOIN users u ON pr.user_id = u.id
        {$whereClause}
        ORDER BY pr.request_date DESC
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
// 입출금 요청 총 개수 조회 함수 수정
// ===================================

// 입출금 요청 총 개수 조회 함수
function getTotalPaymentRequests($filters = []) {
    global $pdo;
    
    $where = [];
    $params = [];
    
    // 사용자 ID 필터
    if (!empty($filters['user_id'])) {
        $where[] = "pr.user_id = :user_id";
        $params['user_id'] = $filters['user_id'];
    }
    
    // 타입 필터
    if (!empty($filters['type'])) {
        $where[] = "pr.type = :type";
        $params['type'] = $filters['type'];
    }
    
    // 상태 필터
    if (!empty($filters['status'])) {
        $where[] = "pr.status = :status";
        $params['status'] = $filters['status'];
    }
    
    // 검색어 필터
    if (!empty($filters['search'])) {
        $where[] = "(u.name LIKE :search1 OR u.email LIKE :search2 OR pr.account_holder LIKE :search3)";
        $searchParam = '%' . $filters['search'] . '%';
        $params['search1'] = $searchParam;
        $params['search2'] = $searchParam;
        $params['search3'] = $searchParam;
    }
    
    // 날짜 범위 필터
    if (!empty($filters['start_date'])) {
        $where[] = "DATE(pr.request_date) >= :start_date";
        $params['start_date'] = $filters['start_date'];
    }
    
    if (!empty($filters['end_date'])) {
        $where[] = "DATE(pr.request_date) <= :end_date";
        $params['end_date'] = $filters['end_date'];
    }
    
    // WHERE 절 구성
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    // 쿼리 실행
    $sql = "
        SELECT COUNT(*) 
        FROM payment_requests pr
        JOIN users u ON pr.user_id = u.id
        {$whereClause}
    ";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    
    return $stmt->fetchColumn();
}
// 입출금 요청 상세 정보 조회 함수
function getPaymentRequestDetails($requestId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT pr.*, u.name as user_name, u.email as user_email, u.point as user_point
        FROM payment_requests pr
        JOIN users u ON pr.user_id = u.id
        WHERE pr.id = :id
    ");
    
    $stmt->execute(['id' => $requestId]);
    
    return $stmt->fetch();
}

// 포인트 내역 목록 조회 함수
function getPointTransactions($filters = [], $limit = 10, $offset = 0) {
    global $pdo;
    
    $where = [];
    $params = [];
    
    // 사용자 ID 필터
    if (!empty($filters['user_id'])) {
        $where[] = "pt.user_id = :user_id";
        $params['user_id'] = $filters['user_id'];
    }
    
    // 타입 필터
    if (!empty($filters['type'])) {
        $where[] = "pt.type = :type";
        $params['type'] = $filters['type'];
    }
    
    // 검색어 필터
    if (!empty($filters['search'])) {
        $where[] = "(u.name LIKE :search1 OR u.email LIKE :search2 OR pt.description LIKE :search3)";
        $searchParam = '%' . $filters['search'] . '%';
        $params['search1'] = $searchParam;
        $params['search2'] = $searchParam;
        $params['search3'] = $searchParam;
    }
    
    // 날짜 범위 필터
    if (!empty($filters['start_date'])) {
        $where[] = "DATE(pt.created_at) >= :start_date";
        $params['start_date'] = $filters['start_date'];
    }
    
    if (!empty($filters['end_date'])) {
        $where[] = "DATE(pt.created_at) <= :end_date";
        $params['end_date'] = $filters['end_date'];
    }
    
    // WHERE 절 구성
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    // 쿼리 실행
    $sql = "
        SELECT pt.*, u.name as user_name, u.email as user_email
        FROM point_transactions pt
        JOIN users u ON pt.user_id = u.id
        {$whereClause}
        ORDER BY pt.created_at DESC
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
// 포인트 내역 총 개수 조회 함수 수정
// ===================================

// 포인트 내역 총 개수 조회 함수
function getTotalPointTransactions($filters = []) {
    global $pdo;
    
    $where = [];
    $params = [];
    
    // 사용자 ID 필터
    if (!empty($filters['user_id'])) {
        $where[] = "pt.user_id = :user_id";
        $params['user_id'] = $filters['user_id'];
    }
    
    // 타입 필터
    if (!empty($filters['type'])) {
        $where[] = "pt.type = :type";
        $params['type'] = $filters['type'];
    }
    
    // 검색어 필터
    if (!empty($filters['search'])) {
        $where[] = "(u.name LIKE :search1 OR u.email LIKE :search2 OR pt.description LIKE :search3)";
        $searchParam = '%' . $filters['search'] . '%';
        $params['search1'] = $searchParam;
        $params['search2'] = $searchParam;
        $params['search3'] = $searchParam;
    }
    
    // 날짜 범위 필터
    if (!empty($filters['start_date'])) {
        $where[] = "DATE(pt.created_at) >= :start_date";
        $params['start_date'] = $filters['start_date'];
    }
    
    if (!empty($filters['end_date'])) {
        $where[] = "DATE(pt.created_at) <= :end_date";
        $params['end_date'] = $filters['end_date'];
    }
    
    // WHERE 절 구성
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    // 쿼리 실행
    $sql = "
        SELECT COUNT(*) 
        FROM point_transactions pt
        JOIN users u ON pt.user_id = u.id
        {$whereClause}
    ";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    
    return $stmt->fetchColumn();
}

// 통계 정보 조회 함수
function getPointStatistics() {
    global $pdo;
    
    $stats = [];
    
    // 총 포인트 잔액
    $stmt = $pdo->query("SELECT SUM(point) as total_points FROM users");
    $stats['total_points'] = $stmt->fetchColumn() ?: 0;
    
    // 대기 중인 출금 요청 금액
    $stmt = $pdo->query("
        SELECT SUM(amount) as pending_withdrawals 
        FROM payment_requests 
        WHERE type = 'withdrawal' AND status = 'pending'
    ");
    $stats['pending_withdrawals'] = $stmt->fetchColumn() ?: 0;
    
    // 오늘 적립된 포인트
    $stmt = $pdo->prepare("
        SELECT SUM(amount) as today_earned
        FROM point_transactions
        WHERE amount > 0 AND DATE(created_at) = CURDATE()
    ");
    $stmt->execute();
    $stats['today_earned'] = $stmt->fetchColumn() ?: 0;
    
    // 오늘 사용된 포인트
    $stmt = $pdo->prepare("
        SELECT SUM(ABS(amount)) as today_used
        FROM point_transactions
        WHERE amount < 0 AND DATE(created_at) = CURDATE()
    ");
    $stmt->execute();
    $stats['today_used'] = $stmt->fetchColumn() ?: 0;
    
    // 이번달 적립된 포인트
    $stmt = $pdo->prepare("
        SELECT SUM(amount) as month_earned
        FROM point_transactions
        WHERE amount > 0 AND YEAR(created_at) = YEAR(CURDATE()) 
        AND MONTH(created_at) = MONTH(CURDATE())
    ");
    $stmt->execute();
    $stats['month_earned'] = $stmt->fetchColumn() ?: 0;
    
    // 이번달 사용된 포인트
    $stmt = $pdo->prepare("
        SELECT SUM(ABS(amount)) as month_used
        FROM point_transactions
        WHERE amount < 0 AND YEAR(created_at) = YEAR(CURDATE()) 
        AND MONTH(created_at) = MONTH(CURDATE())
    ");
    $stmt->execute();
    $stats['month_used'] = $stmt->fetchColumn() ?: 0;
    
    return $stats;
}

// 관리자 입출금/포인트 관리 페이지 구성
// 기본 페이지는 3개 탭으로 구성:
// 1. 입출금 요청 관리
// 2. 포인트 내역 조회
// 3. 포인트 수동 추가/차감

// 현재 선택된 탭
$currentTab = isset($_GET['subtab']) ? $_GET['subtab'] : 'requests';

// 서브탭 확인
if (!in_array($currentTab, ['requests', 'transactions', 'manual'])) {
    $currentTab = 'requests';
}

// 상세 조회일 경우 탭 구분 무시
if ($action === 'view' && $requestId > 0) {
    $currentTab = '';
}

// 날짜 포맷 헬퍼 함수
function formatDateForDisplay($date) {
    return date('Y-m-d', strtotime($date));
}

// 현재 페이지 URL 생성 헬퍼 함수 (날짜 필터 제외)
function getCurrentUrlWithoutDateFilter() {
    $params = $_GET;
    unset($params['date_filter']);
    unset($params['start_date']);
    unset($params['end_date']);
    
    $queryString = http_build_query($params);
    return 'index.php?' . $queryString;
}
?>

<?php if ($action === 'list'): ?>
    <!-- 탭 메뉴 -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?php echo $currentTab === 'requests' ? 'active' : ''; ?>" href="index.php?tab=payments&subtab=requests">
                <i class="bi bi-cash-stack"></i> 입출금 요청 관리
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $currentTab === 'transactions' ? 'active' : ''; ?>" href="index.php?tab=payments&subtab=transactions">
                <i class="bi bi-list-check"></i> 포인트 내역 조회
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $currentTab === 'manual' ? 'active' : ''; ?>" href="index.php?tab=payments&subtab=manual">
                <i class="bi bi-plus-circle"></i> 포인트 수동 추가/차감
            </a>
        </li>
    </ul>
    
    <?php if ($currentTab === 'requests'): ?>
        <!-- 입출금 요청 관리 -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <?php if ($userId): ?>
                        <?php
                        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = :id");
                        $stmt->execute(['id' => $userId]);
                        $userName = $stmt->fetchColumn();
                        ?>
                        <span class="text-primary"><?php echo h($userName); ?></span> 회원의 입출금 요청 목록
                    <?php else: ?>
                        입출금 요청 목록
                    <?php endif; ?>
                </h5>
                <div>
                    <?php if ($userId): ?>
                        <a href="index.php?tab=users&action=view&id=<?php echo $userId; ?>" class="btn btn-outline-secondary me-2">
                            <i class="bi bi-arrow-left"></i> 회원으로
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <!-- 통계 요약 -->
                <?php $stats = getPointStatistics(); ?>
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <h6 class="card-title">총 포인트 잔액</h6>
                                <h3 class="mb-0"><?php echo number_format($stats['total_points']); ?> P</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-dark">
                            <div class="card-body">
                                <h6 class="card-title">대기 중인 출금 요청</h6>
                                <h3 class="mb-0"><?php echo number_format($stats['pending_withdrawals']); ?> P</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <h6 class="card-title">오늘 적립된 포인트</h6>
                                <h3 class="mb-0"><?php echo number_format($stats['today_earned']); ?> P</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-danger text-white">
                            <div class="card-body">
                                <h6 class="card-title">오늘 사용된 포인트</h6>
                                <h3 class="mb-0"><?php echo number_format($stats['today_used']); ?> P</h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 검색 및 필터 -->
                <form action="index.php" method="GET" class="mb-4">
                    <input type="hidden" name="tab" value="payments">
                    <input type="hidden" name="subtab" value="requests">
                    <?php if ($userId): ?>
                        <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-search text-primary"></i>
                                </span>
                                <input type="text" name="search" class="form-control border-start-0" placeholder="회원명, 이메일, 예금주명 검색..." value="<?php echo h($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-2 mb-2">
                            <select name="type" class="form-select">
                                <option value="">유형 전체</option>
                                <option value="deposit" <?php echo $typeFilter === 'deposit' ? 'selected' : ''; ?>>입금</option>
                                <option value="withdrawal" <?php echo $typeFilter === 'withdrawal' ? 'selected' : ''; ?>>출금</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <select name="status" class="form-select">
                                <option value="">상태 전체</option>
                                <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>대기 중</option>
                                <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>완료됨</option>
                                <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>거부됨</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2 d-grid gap-2">
                            <button type="submit" class="btn btn-primary">검색</button>
                        </div>
                    </div>
                    
                    <!-- 날짜 검색 영역 추가 -->
                    <div class="row mt-2">
                        <div class="col-md-5 mb-2">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-calendar-date text-primary"></i>
                                </span>
                                <input type="date" name="start_date" class="form-control border-start-0" value="<?php echo h($startDate); ?>" placeholder="시작일">
                                <span class="input-group-text bg-white">~</span>
                                <input type="date" name="end_date" class="form-control" value="<?php echo h($endDate); ?>" placeholder="종료일">
                            </div>
                        </div>
                        <div class="col-md-7 mb-2">
                            <div class="btn-group date-filter-buttons" role="group">
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=today" class="btn <?php echo $dateFilter === 'today' ? 'btn-primary' : 'btn-outline-secondary'; ?>">오늘</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=this_month" class="btn <?php echo $dateFilter === 'this_month' ? 'btn-primary' : 'btn-outline-secondary'; ?>">이번 달</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=1month" class="btn <?php echo $dateFilter === '1month' ? 'btn-primary' : 'btn-outline-secondary'; ?>">1개월</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=3months" class="btn <?php echo $dateFilter === '3months' ? 'btn-primary' : 'btn-outline-secondary'; ?>">3개월</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=6months" class="btn <?php echo $dateFilter === '6months' ? 'btn-primary' : 'btn-outline-secondary'; ?>">6개월</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=this_year" class="btn <?php echo $dateFilter === 'this_year' ? 'btn-primary' : 'btn-outline-secondary'; ?>">올해</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=all" class="btn <?php echo $dateFilter === 'all' || empty($dateFilter) ? 'btn-primary' : 'btn-outline-secondary'; ?>">전체</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-end mt-2">
                        <a href="index.php?tab=payments&subtab=requests<?php echo $userId ? "&user_id={$userId}" : ""; ?>" class="btn btn-outline-secondary">
                            필터 초기화
                        </a>
                    </div>
                </form>
                
                <?php
                // 필터 구성
                $filters = [];
                if ($userId) {
                    $filters['user_id'] = $userId;
                }
                if (!empty($typeFilter)) {
                    $filters['type'] = $typeFilter;
                }
                if (!empty($statusFilter)) {
                    $filters['status'] = $statusFilter;
                }
                if (!empty($search)) {
                    $filters['search'] = $search;
                }
                if (!empty($startDate)) {
                    $filters['start_date'] = $startDate;
                }
                if (!empty($endDate)) {
                    $filters['end_date'] = $endDate;
                }
                
                // 데이터 조회
                try {
                    // 전체 요청 수 조회
                    $totalItems = getTotalPaymentRequests($filters);
                    $totalPages = ceil($totalItems / $itemsPerPage);
                    
                    // 요청 목록 조회
                    $requests = getPaymentRequests($filters, $itemsPerPage, $offset);
                } catch (Exception $e) {
                    echo '<div class="alert alert-danger">데이터를 불러오는 중 오류가 발생했습니다: ' . h($e->getMessage()) . '</div>';
                    $requests = [];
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
                                    <th>회원</th>
                                    <th>유형</th>
                                    <th>금액</th>
                                    <th>은행정보</th>
                                    <th>상태</th>
                                    <th>요청일</th>
                                    <th>처리일</th>
                                    <th>관리</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($requests as $request): ?>
                                    <tr>
                                        <td><?php echo h($request['id']); ?></td>
                                        <td>
                                            <a href="index.php?tab=users&action=view&id=<?php echo $request['user_id']; ?>" title="회원 상세보기">
                                                <?php echo h($request['user_name']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?php if ($request['type'] === 'deposit'): ?>
                                                <span class="badge bg-success">입금</span>
                                            <?php elseif ($request['type'] === 'withdrawal'): ?>
                                                <span class="badge bg-danger">출금</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo number_format($request['amount']); ?> P</td>
                                        <td>
                                            <?php if ($request['type'] === 'withdrawal'): ?>
                                                <?php echo h($request['bank_name']); ?><br>
                                                <?php echo h($request['account_number']); ?><br>
                                                <?php echo h($request['account_holder']); ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($request['status'] === 'pending'): ?>
                                                <span class="badge bg-warning">대기 중</span>
                                            <?php elseif ($request['status'] === 'completed'): ?>
                                                <span class="badge bg-success">완료됨</span>
                                            <?php elseif ($request['status'] === 'rejected'): ?>
                                                <span class="badge bg-danger">거부됨</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo formatDate($request['request_date']); ?></td>
                                        <td><?php echo $request['process_date'] ? formatDate($request['process_date']) : '-'; ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="index.php?tab=payments&action=view&id=<?php echo $request['id']; ?>" class="btn btn-primary" title="상세보기">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <?php if ($request['status'] === 'pending'): ?>
                                                    <button type="button" class="btn btn-success request-action-btn" data-id="<?php echo $request['id']; ?>" data-action="completed" title="승인">
                                                        <i class="bi bi-check-lg"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-danger request-action-btn" data-id="<?php echo $request['id']; ?>" data-action="rejected" title="거부">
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
                    
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="페이지 네비게이션">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="index.php?tab=payments&subtab=requests&page=1<?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $typeFilter ? "&type={$typeFilter}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $startDate ? "&start_date={$startDate}" : ""; ?><?php echo $endDate ? "&end_date={$endDate}" : ""; ?>" aria-label="처음">
                                            <span aria-hidden="true">&laquo;&laquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="index.php?tab=payments&subtab=requests&page=<?php echo $page - 1; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $typeFilter ? "&type={$typeFilter}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $startDate ? "&start_date={$startDate}" : ""; ?><?php echo $endDate ? "&end_date={$endDate}" : ""; ?>" aria-label="이전">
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
                                        <a class="page-link" href="index.php?tab=payments&subtab=requests&page=<?php echo $i; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $typeFilter ? "&type={$typeFilter}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $startDate ? "&start_date={$startDate}" : ""; ?><?php echo $endDate ? "&end_date={$endDate}" : ""; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="index.php?tab=payments&subtab=requests&page=<?php echo $page + 1; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $typeFilter ? "&type={$typeFilter}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $startDate ? "&start_date={$startDate}" : ""; ?><?php echo $endDate ? "&end_date={$endDate}" : ""; ?>" aria-label="다음">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="index.php?tab=payments&subtab=requests&page=<?php echo $totalPages; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $typeFilter ? "&type={$typeFilter}" : ""; ?><?php echo $statusFilter ? "&status={$statusFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $startDate ? "&start_date={$startDate}" : ""; ?><?php echo $endDate ? "&end_date={$endDate}" : ""; ?>" aria-label="마지막">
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
                        if (!empty($search) || !empty($typeFilter) || !empty($statusFilter) || $userId || !empty($startDate) || !empty($endDate)) {
                            echo '검색 결과가 없습니다. 다른 검색어나 필터를 사용해보세요.';
                        } else {
                            echo '등록된 입출금 요청이 없습니다.';
                        }
                        ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- 요청 처리 모달 -->
        <div class="modal fade" id="requestActionModal" tabindex="-1" aria-labelledby="requestActionModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="" method="POST" id="requestActionForm">
                        <input type="hidden" name="process_payment_request" value="1">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="id" id="request_id">
                        <input type="hidden" name="status" id="request_status">
                        <input type="hidden" name="current_url" value="<?php echo h($_SERVER['REQUEST_URI']); ?>">
                        
                        <div class="modal-header">
                            <h5 class="modal-title" id="requestActionModalLabel">입출금 요청 처리</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p id="request_action_text">입출금 요청을 처리하시겠습니까?</p>
                            <div class="mb-3">
                                <label for="admin_note" class="form-label">관리자 메모 (선택사항)</label>
                                <textarea class="form-control" id="admin_note" name="admin_note" rows="3"></textarea>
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
                // 요청 처리 버튼 이벤트
                const actionButtons = document.querySelectorAll('.request-action-btn');
                
                actionButtons.forEach(button => {
                    button.addEventListener('click', function() {
                        const requestId = this.getAttribute('data-id');
                        const action = this.getAttribute('data-action');
                        const modal = new bootstrap.Modal(document.getElementById('requestActionModal'));
                        
                        document.getElementById('request_id').value = requestId;
                        document.getElementById('request_status').value = action;
                        
                        let actionText = '입출금 요청을 ';
                        if (action === 'completed') {
                            actionText += '<strong class="text-success">승인</strong>';
                        } else if (action === 'rejected') {
                            actionText += '<strong class="text-danger">거부</strong>';
                        }
                        actionText += '하시겠습니까?';
                        
                        document.getElementById('request_action_text').innerHTML = actionText;
                        
                        modal.show();
                    });
                });
            });
        </script>
        
    <?php elseif ($currentTab === 'transactions'): ?>
        <!-- 포인트 내역 조회 -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <?php if ($userId): ?>
                        <?php
                        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = :id");
                        $stmt->execute(['id' => $userId]);
                        $userName = $stmt->fetchColumn();
                        ?>
                        <span class="text-primary"><?php echo h($userName); ?></span> 회원의 포인트 내역
                    <?php else: ?>
                        전체 포인트 내역
                    <?php endif; ?>
                </h5>
                <div>
                    <?php if ($userId): ?>
                        <a href="index.php?tab=users&action=view&id=<?php echo $userId; ?>" class="btn btn-outline-secondary me-2">
                            <i class="bi bi-arrow-left"></i> 회원으로
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <!-- 통계 요약 -->
                <?php $stats = getPointStatistics(); ?>
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <h6 class="card-title">총 포인트 잔액</h6>
                                <h3 class="mb-0"><?php echo number_format($stats['total_points']); ?> P</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <h6 class="card-title">이번달 적립된 포인트</h6>
                                <h3 class="mb-0"><?php echo number_format($stats['month_earned']); ?> P</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-danger text-white">
                            <div class="card-body">
                                <h6 class="card-title">이번달 사용된 포인트</h6>
                                <h3 class="mb-0"><?php echo number_format($stats['month_used']); ?> P</h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 검색 및 필터 -->
                <form action="index.php" method="GET" class="mb-4">
                    <input type="hidden" name="tab" value="payments">
                    <input type="hidden" name="subtab" value="transactions">
                    <?php if ($userId): ?>
                        <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-8 mb-2">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-search text-primary"></i>
                                </span>
                                <input type="text" name="search" class="form-control border-start-0" placeholder="회원명, 이메일, 설명 검색..." value="<?php echo h($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-2 mb-2">
                            <select name="type" class="form-select">
                                <option value="">유형 전체</option>
                                <option value="review" <?php echo $typeFilter === 'review' ? 'selected' : ''; ?>>리뷰</option>
                                <option value="booking" <?php echo $typeFilter === 'booking' ? 'selected' : ''; ?>>예약</option>
                                <option value="admin" <?php echo $typeFilter === 'admin' ? 'selected' : ''; ?>>관리자</option>
                                <option value="signup" <?php echo $typeFilter === 'signup' ? 'selected' : ''; ?>>회원가입</option>
                                <option value="withdrawal" <?php echo $typeFilter === 'withdrawal' ? 'selected' : ''; ?>>출금</option>
                                <option value="deposit" <?php echo $typeFilter === 'deposit' ? 'selected' : ''; ?>>입금</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2 d-grid gap-2">
                            <button type="submit" class="btn btn-primary">검색</button>
                        </div>
                    </div>
                    
                    <!-- 날짜 검색 영역 추가 -->
                    <div class="row mt-2">
                        <div class="col-md-5 mb-2">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-calendar-date text-primary"></i>
                                </span>
                                <input type="date" name="start_date" class="form-control border-start-0" value="<?php echo h($startDate); ?>" placeholder="시작일">
                                <span class="input-group-text bg-white">~</span>
                                <input type="date" name="end_date" class="form-control" value="<?php echo h($endDate); ?>" placeholder="종료일">
                            </div>
                        </div>
                        <div class="col-md-7 mb-2">
                            <div class="btn-group date-filter-buttons" role="group">
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=today" class="btn <?php echo $dateFilter === 'today' ? 'btn-primary' : 'btn-outline-secondary'; ?>">오늘</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=this_month" class="btn <?php echo $dateFilter === 'this_month' ? 'btn-primary' : 'btn-outline-secondary'; ?>">이번 달</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=1month" class="btn <?php echo $dateFilter === '1month' ? 'btn-primary' : 'btn-outline-secondary'; ?>">1개월</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=3months" class="btn <?php echo $dateFilter === '3months' ? 'btn-primary' : 'btn-outline-secondary'; ?>">3개월</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=6months" class="btn <?php echo $dateFilter === '6months' ? 'btn-primary' : 'btn-outline-secondary'; ?>">6개월</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=this_year" class="btn <?php echo $dateFilter === 'this_year' ? 'btn-primary' : 'btn-outline-secondary'; ?>">올해</a>
                                <a href="<?php echo getCurrentUrlWithoutDateFilter(); ?>&date_filter=all" class="btn <?php echo $dateFilter === 'all' || empty($dateFilter) ? 'btn-primary' : 'btn-outline-secondary'; ?>">전체</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-end mt-2">
                        <a href="index.php?tab=payments&subtab=transactions<?php echo $userId ? "&user_id={$userId}" : ""; ?>" class="btn btn-outline-secondary">
                            필터 초기화
                        </a>
                    </div>
                </form>
                
                <?php
                // 필터 구성
                $filters = [];
                if ($userId) {
                    $filters['user_id'] = $userId;
                }
                if (!empty($typeFilter)) {
                    $filters['type'] = $typeFilter;
                }
                if (!empty($search)) {
                    $filters['search'] = $search;
                }
                if (!empty($startDate)) {
                    $filters['start_date'] = $startDate;
                }
                if (!empty($endDate)) {
                    $filters['end_date'] = $endDate;
                }
                
                // 데이터 조회
                try {
                    // 전체 내역 수 조회
                    $totalItems = getTotalPointTransactions($filters);
                    $totalPages = ceil($totalItems / $itemsPerPage);
                    
                    // 내역 목록 조회
                    $transactions = getPointTransactions($filters, $itemsPerPage, $offset);
                } catch (Exception $e) {
                    echo '<div class="alert alert-danger">데이터를 불러오는 중 오류가 발생했습니다: ' . h($e->getMessage()) . '</div>';
                    $transactions = [];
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
									<th>회원</th>
									<th>유형</th>
									<th>포인트 변동</th>
									<th>잔액</th>
									<th>설명</th>
									<th>날짜</th>
									<th>관리</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($transactions as $transaction): ?>
									<tr>
										<td><?php echo h($transaction['id']); ?></td>
										<td>
											<a href="index.php?tab=users&action=view&id=<?php echo $transaction['user_id']; ?>" title="회원 상세보기">
												<?php echo h($transaction['user_name']); ?>
											</a>
										</td>
										<td>
											<?php
											$typeLabel = '';
											switch ($transaction['type']) {
												case 'review':
													$typeLabel = '<span class="badge bg-primary">리뷰</span>';
													break;
												case 'booking':
													$typeLabel = '<span class="badge bg-info">예약</span>';
													break;
												case 'admin':
													$typeLabel = '<span class="badge bg-dark">관리자</span>';
													break;
												case 'signup':
													$typeLabel = '<span class="badge bg-success">회원가입</span>';
													break;
												case 'withdrawal':
													$typeLabel = '<span class="badge bg-danger">출금</span>';
													break;
												case 'deposit':
													$typeLabel = '<span class="badge bg-success">입금</span>';
													break;
												default:
													$typeLabel = '<span class="badge bg-secondary">' . h($transaction['type']) . '</span>';
													break;
											}
											echo $typeLabel;
											?>
										</td>
										<td>
											<span class="<?php echo $transaction['amount'] > 0 ? 'text-success' : 'text-danger'; ?>">
												<?php echo $transaction['amount'] > 0 ? '+' : '-'; ?>
												<?php echo number_format(abs($transaction['amount'])); ?> P
											</span>
										</td>
										<td><?php echo number_format($transaction['balance']); ?> P</td>
										<td>
											<?php 
											$description = h($transaction['description']);
											// 삭제된 내역인지 확인
											$isDeleted = strpos($description, '[삭제됨:') !== false;
											if ($isDeleted) {
												echo '<span class="text-decoration-line-through text-muted">' . $description . '</span>';
											} else {
												echo $description;
											}
											?>
										</td>
										<td><?php echo formatDate($transaction['created_at'], true); ?></td>
										<td>
											<?php if (!$isDeleted): ?>
												<button type="button" class="btn btn-sm btn-danger delete-transaction-btn" 
														data-id="<?php echo $transaction['id']; ?>"
														data-user="<?php echo h($transaction['user_name']); ?>"
														data-amount="<?php echo $transaction['amount']; ?>"
														data-description="<?php echo h($transaction['description']); ?>"
														title="삭제">
													<i class="bi bi-trash"></i>
												</button>
											<?php else: ?>
												<span class="text-muted">삭제됨</span>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
                        </table>
                    </div>
                    <div class="modal fade" id="deleteTransactionModal" tabindex="-1" aria-labelledby="deleteTransactionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="" method="POST" id="deleteTransactionForm">
                <input type="hidden" name="delete_point_transaction" value="1">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="transaction_id" id="delete_transaction_id">
                <input type="hidden" name="current_url" value="<?php echo h($_SERVER['REQUEST_URI']); ?>">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteTransactionModalLabel">포인트 내역 삭제</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>주의:</strong> 포인트 내역을 삭제하면 해당 금액만큼 포인트가 복구됩니다.
                    </div>
                    
                    <div class="mb-3">
                        <strong>삭제할 내역 정보:</strong>
                        <ul class="mt-2">
                            <li>회원: <span id="delete_user_name"></span></li>
                            <li>금액: <span id="delete_amount"></span></li>
                            <li>설명: <span id="delete_description"></span></li>
                        </ul>
                    </div>
                    
                    <div class="mb-3">
                        <label for="delete_reason" class="form-label">삭제 사유 <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="delete_reason" name="delete_reason" rows="3" required placeholder="삭제 사유를 입력하세요..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">취소</button>
                    <button type="submit" class="btn btn-danger">삭제</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 포인트 내역 삭제 버튼 이벤트
    const deleteButtons = document.querySelectorAll('.delete-transaction-btn');
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const transactionId = this.getAttribute('data-id');
            const userName = this.getAttribute('data-user');
            const amount = parseInt(this.getAttribute('data-amount'));
            const description = this.getAttribute('data-description');
            
            // 모달에 정보 설정
            document.getElementById('delete_transaction_id').value = transactionId;
            document.getElementById('delete_user_name').textContent = userName;
            document.getElementById('delete_description').textContent = description;
            
            // 금액 표시
            const amountText = (amount > 0 ? '+' : '') + amount.toLocaleString() + ' P';
            const amountElement = document.getElementById('delete_amount');
            amountElement.textContent = amountText;
            amountElement.className = amount > 0 ? 'text-success' : 'text-danger';
            
            // 모달 표시
            const modal = new bootstrap.Modal(document.getElementById('deleteTransactionModal'));
            modal.show();
        });
    });
});
</script>
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="페이지 네비게이션">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="index.php?tab=payments&subtab=transactions&page=1<?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $typeFilter ? "&type={$typeFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $startDate ? "&start_date={$startDate}" : ""; ?><?php echo $endDate ? "&end_date={$endDate}" : ""; ?>" aria-label="처음">
                                            <span aria-hidden="true">&laquo;&laquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="index.php?tab=payments&subtab=transactions&page=<?php echo $page - 1; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $typeFilter ? "&type={$typeFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $startDate ? "&start_date={$startDate}" : ""; ?><?php echo $endDate ? "&end_date={$endDate}" : ""; ?>" aria-label="이전">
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
                                        <a class="page-link" href="index.php?tab=payments&subtab=transactions&page=<?php echo $i; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $typeFilter ? "&type={$typeFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $startDate ? "&start_date={$startDate}" : ""; ?><?php echo $endDate ? "&end_date={$endDate}" : ""; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="index.php?tab=payments&subtab=transactions&page=<?php echo $page + 1; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $typeFilter ? "&type={$typeFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $startDate ? "&start_date={$startDate}" : ""; ?><?php echo $endDate ? "&end_date={$endDate}" : ""; ?>" aria-label="다음">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="index.php?tab=payments&subtab=transactions&page=<?php echo $totalPages; ?><?php echo $userId ? "&user_id={$userId}" : ""; ?><?php echo $typeFilter ? "&type={$typeFilter}" : ""; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $startDate ? "&start_date={$startDate}" : ""; ?><?php echo $endDate ? "&end_date={$endDate}" : ""; ?>" aria-label="마지막">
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
                        if (!empty($search) || !empty($typeFilter) || $userId || !empty($startDate) || !empty($endDate)) {
                            echo '검색 결과가 없습니다. 다른 검색어나 필터를 사용해보세요.';
                        } else {
                            echo '등록된 포인트 내역이 없습니다.';
                        }
                        ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
<?php elseif ($currentTab === 'manual'): ?>
    <!-- 포인트 수동 추가/차감 -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">포인트 수동 추가/차감</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mx-auto">
                    <form action="" method="POST" id="add_points_form">
                        <input type="hidden" name="add_points" value="1">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-3">
                            <label for="user_search" class="form-label">회원 검색</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-person text-primary"></i>
                                </span>
                                <input type="text" class="form-control border-start-0" id="user_search" placeholder="회원명, 이메일 또는 아이디로 검색...">
                                <button type="button" class="btn btn-primary" id="user_search_btn">검색</button>
                            </div>
                            <div class="form-text">2글자 이상 입력하세요. 검색 결과는 최대 10명까지 표시됩니다.</div>
                        </div>
                        
                        <!-- 회원 검색 결과 목록 -->
                        <div class="mb-3" id="user_search_results_container" style="display: none;">
                            <label class="form-label">검색 결과</label>
                            <div class="list-group" id="user_search_results">
                                <!-- 검색 결과가 여기에 추가됩니다 -->
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="user_id" class="form-label">선택된 회원</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-check-circle text-primary"></i>
                                </span>
                                <input type="text" class="form-control border-start-0" id="selected_user_display" placeholder="회원을 선택하세요" readonly>
                                <button type="button" class="btn btn-outline-secondary" id="clear_user_btn">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                            <input type="hidden" id="user_id" name="user_id" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="amount" class="form-label">포인트 금액</label>
                            <div class="input-group">
                                <div class="input-group-text">
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="radio" name="amount_type" id="amount_add" value="add" checked>
                                        <label class="form-check-label" for="amount_add">추가 (+)</label>
                                    </div>
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="radio" name="amount_type" id="amount_subtract" value="subtract">
                                        <label class="form-check-label" for="amount_subtract">차감 (-)</label>
                                    </div>
                                </div>
                                <input type="number" class="form-control" id="amount_value" name="amount_value" min="1" required>
                                <span class="input-group-text">P</span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">사유</label>
                            <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary" id="submit_btn" disabled>포인트 변경 적용</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 변수 선언
            const userSearchBtn = document.getElementById('user_search_btn');
            const userSearchInput = document.getElementById('user_search');
            const userSearchResultsContainer = document.getElementById('user_search_results_container');
            const userSearchResults = document.getElementById('user_search_results');
            const selectedUserDisplay = document.getElementById('selected_user_display');
            const userIdInput = document.getElementById('user_id');
            const clearUserBtn = document.getElementById('clear_user_btn');
            const submitBtn = document.getElementById('submit_btn');
            const addPointsForm = document.getElementById('add_points_form');
            
            // 회원 검색 기능
            userSearchBtn.addEventListener('click', searchUsers);
            
            // Enter 키로 검색 실행
            userSearchInput.addEventListener('keyup', function(event) {
                if (event.key === 'Enter') {
                    searchUsers();
                }
            });
            
            // 회원 검색 함수
            function searchUsers() {
                const searchTerm = userSearchInput.value.trim();
                
                if (searchTerm.length < 2) {
                    alert('검색어는 2글자 이상 입력해주세요.');
                    return;
                }
                
                // 로딩 표시
                userSearchResults.innerHTML = '<div class="text-center p-3"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">로딩 중...</span></div></div>';
                userSearchResultsContainer.style.display = 'block';
                
                // AJAX를 통한 회원 검색 - index.php를 통해 처리
                fetch(`index.php?tab=ajax&action=search_users&keyword=${encodeURIComponent(searchTerm)}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('서버 응답이 정상적이지 않습니다.');
                        }
                        return response.text().then(text => {
                            try {
                                return JSON.parse(text);
                            } catch (e) {
                                console.error('파싱 에러:', e);
                                console.error('받은 응답:', text);
                                throw new Error('서버 응답을 JSON으로 파싱할 수 없습니다.');
                            }
                        });
                    })
                    .then(data => {
                        // 검색 결과 컨테이너 초기화
                        userSearchResults.innerHTML = '';
                        
                        if (data.error) {
                            userSearchResults.innerHTML = `<div class="alert alert-danger">${data.error}</div>`;
                            return;
                        }
                        
                        if (data.length === 0) {
                            userSearchResults.innerHTML = '<div class="alert alert-info">검색 결과가 없습니다.</div>';
                            return;
                        }
                        
                        // 검색 결과 목록 생성
                        data.forEach(user => {
                            const item = document.createElement('button');
                            item.type = 'button';
                            item.className = 'list-group-item list-group-item-action';
                            item.innerHTML = `
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-bold">${user.name}</div>
                                        <small class="text-muted">${user.email} (${user.username})</small>
                                    </div>
                                    <div class="badge bg-primary rounded-pill">${Number(user.point).toLocaleString()} P</div>
                                </div>
                            `;
                            
                            // 회원 선택 이벤트
                            item.addEventListener('click', function() {
                                selectUser(user);
                            });
                            
                            userSearchResults.appendChild(item);
                        });
                    })
                    .catch(error => {
                        console.error('회원 검색 중 오류가 발생했습니다:', error);
                        userSearchResults.innerHTML = '<div class="alert alert-danger">회원 검색 중 오류가 발생했습니다: ' + error.message + '</div>';
                    });
            }
            
            // 회원 선택 함수
            function selectUser(user) {
                userIdInput.value = user.id;
                selectedUserDisplay.value = `${user.name} (${user.email}) - 현재 ${Number(user.point).toLocaleString()} P`;
                userSearchResultsContainer.style.display = 'none';
                submitBtn.disabled = false;
                
                // 포인트 차감 시 최대값 설정
                const amountValueInput = document.getElementById('amount_value');
                const amountSubtractRadio = document.getElementById('amount_subtract');
                
                amountSubtractRadio.addEventListener('change', function() {
                    if (this.checked) {
                        amountValueInput.max = user.point;
                    }
                });
                
                const amountAddRadio = document.getElementById('amount_add');
                amountAddRadio.addEventListener('change', function() {
                    if (this.checked) {
                        amountValueInput.removeAttribute('max');
                    }
                });
                
                if (amountSubtractRadio.checked) {
                    amountValueInput.max = user.point;
                }
            }
            
            // 선택 초기화 기능
            clearUserBtn.addEventListener('click', function() {
                userIdInput.value = '';
                selectedUserDisplay.value = '';
                submitBtn.disabled = true;
                document.getElementById('amount_value').removeAttribute('max');
            });
            
            // 포인트 금액 처리
            addPointsForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // 사용자 선택 확인
                if (!userIdInput.value) {
                    alert('회원을 선택해주세요.');
                    return;
                }
                
                // 금액 확인
                const amountValue = document.getElementById('amount_value');
                if (!amountValue.value || amountValue.value <= 0) {
                    alert('올바른 금액을 입력해주세요.');
                    amountValue.focus();
                    return;
                }
                
                // 사유 확인
                const description = document.getElementById('description');
                if (!description.value.trim()) {
                    alert('포인트 변경 사유를 입력해주세요.');
                    description.focus();
                    return;
                }
                
                // 포인트 금액 계산
                const amount = parseInt(amountValue.value);
                const finalAmount = document.getElementById('amount_add').checked ? amount : -amount;
                
                // hidden input 생성
                const amountInput = document.createElement('input');
                amountInput.type = 'hidden';
                amountInput.name = 'amount';
                amountInput.value = finalAmount;
                
                // 기존 amount input 제거 및 새 input 추가
                const existingAmountInput = document.querySelector('input[name="amount"]');
                if (existingAmountInput) {
                    existingAmountInput.remove();
                }
                
                addPointsForm.appendChild(amountInput);
                addPointsForm.submit();
            });
        });
    </script>
    <?php endif; ?>
    
<?php elseif ($action === 'view' && $requestId > 0): ?>
    <!-- 입출금 요청 상세 보기 -->
    <?php
    try {
        $request = getPaymentRequestDetails($requestId);
        
        if (!$request) {
            throw new Exception('존재하지 않는 요청입니다.');
        }
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">' . h($e->getMessage()) . '</div>';
        echo '<div class="text-center my-3"><a href="index.php?tab=payments" class="btn btn-primary">목록으로 돌아가기</a></div>';
        // 함수 종료
        return;
    }
    ?>
    
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">입출금 요청 상세 정보</h5>
            <div>
                <a href="index.php?tab=payments&subtab=requests<?php echo isset($_GET['back']) ? '&' . $_GET['back'] : ''; ?>" class="btn btn-outline-secondary me-2">
                    <i class="bi bi-arrow-left"></i> 목록으로
                </a>
                <?php if ($request['status'] === 'pending'): ?>
                    <button type="button" class="btn btn-success me-2 request-action-btn" data-id="<?php echo $requestId; ?>" data-action="completed">
                        <i class="bi bi-check-lg"></i> 승인
                    </button>
                    <button type="button" class="btn btn-danger request-action-btn" data-id="<?php echo $requestId; ?>" data-action="rejected">
                        <i class="bi bi-x-lg"></i> 거부
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="text-center mb-4">
                        <div class="display-1">
                            <?php if ($request['type'] === 'deposit'): ?>
                                <i class="bi bi-box-arrow-in-down text-success"></i>
                            <?php elseif ($request['type'] === 'withdrawal'): ?>
                                <i class="bi bi-box-arrow-up text-danger"></i>
                            <?php endif; ?>
                        </div>
                        <h4>
                            <?php if ($request['type'] === 'deposit'): ?>
                                <span class="badge bg-success fs-5 p-2">입금 요청</span>
                            <?php elseif ($request['type'] === 'withdrawal'): ?>
                                <span class="badge bg-danger fs-5 p-2">출금 요청</span>
                            <?php endif; ?>
                        </h4>
                        
                        <div class="mt-3">
                            <h5>상태</h5>
                            <p>
                                <?php if ($request['status'] === 'pending'): ?>
                                    <span class="badge bg-warning fs-6 p-2">대기 중</span>
                                <?php elseif ($request['status'] === 'completed'): ?>
                                    <span class="badge bg-success fs-6 p-2">완료됨</span>
                                <?php elseif ($request['status'] === 'rejected'): ?>
                                    <span class="badge bg-danger fs-6 p-2">거부됨</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <h5>회원 정보</h5>
                        <p><i class="bi bi-person"></i> <a href="index.php?tab=users&action=view&id=<?php echo $request['user_id']; ?>"><?php echo h($request['user_name']); ?></a></p>
                        <p><i class="bi bi-envelope"></i> <?php echo h($request['user_email']); ?></p>
                        <p><i class="bi bi-piggy-bank"></i> 현재 포인트: <?php echo number_format($request['user_point']); ?> P</p>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <table class="table table-bordered">
                        <tr>
                            <th style="width: 150px;">요청 ID</th>
                            <td><?php echo h($request['id']); ?></td>
                        </tr>
                        <tr>
                            <th>금액</th>
                            <td class="fs-5 fw-bold"><?php echo number_format($request['amount']); ?> P</td>
                        </tr>
                        <?php if ($request['type'] === 'withdrawal'): ?>
                            <tr>
                                <th>은행명</th>
                                <td><?php echo h($request['bank_name']); ?></td>
                            </tr>
                            <tr>
                                <th>계좌번호</th>
                                <td><?php echo h($request['account_number']); ?></td>
                            </tr>
                            <tr>
                                <th>예금주</th>
                                <td><?php echo h($request['account_holder']); ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <th>요청일</th>
                            <td><?php echo formatDate($request['request_date'], true); ?></td>
                        </tr>
                        <?php if ($request['process_date']): ?>
                            <tr>
                                <th>처리일</th>
                                <td><?php echo formatDate($request['process_date'], true); ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if (!empty($request['admin_note'])): ?>
                            <tr>
                                <th>관리자 메모</th>
                                <td>
                                    <div class="p-3 bg-light rounded">
                                        <?php echo nl2br(h($request['admin_note'])); ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </table>
                    
                    <!-- 관련 포인트 내역 -->
                    <?php
                    // 타입에 따라 검색할 포인트 내역 타입
                    $pointType = $request['type'];
                    
                    $stmt = $pdo->prepare("
                        SELECT *
                        FROM point_transactions
                        WHERE user_id = :user_id AND type = :type
                        AND created_at >= :request_date
                        ORDER BY created_at DESC
                        LIMIT 5
                    ");
                    
                    $stmt->execute([
                        'user_id' => $request['user_id'],
                        'type' => $pointType,
                        'request_date' => $request['request_date']
                    ]);
                    
                    $relatedTransactions = $stmt->fetchAll();
                    ?>
                    
                    <?php if (!empty($relatedTransactions)): ?>
                        <h5 class="mt-4">관련 포인트 내역</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>금액</th>
                                        <th>잔액</th>
                                        <th>설명</th>
                                        <th>날짜</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($relatedTransactions as $transaction): ?>
                                        <tr>
                                            <td><?php echo h($transaction['id']); ?></td>
                                            <td>
                                                <span class="<?php echo $transaction['amount'] > 0 ? 'text-success' : 'text-danger'; ?>">
                                                    <?php echo $transaction['amount'] > 0 ? '+' : '-'; ?>
                                                    <?php echo number_format(abs($transaction['amount'])); ?> P
                                                </span>
                                            </td>
                                            <td><?php echo number_format($transaction['balance']); ?> P</td>
                                            <td><?php echo h($transaction['description']); ?></td>
                                            <td><?php echo formatDate($transaction['created_at'], true); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
						
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- 요청 처리 모달 -->
    <div class="modal fade" id="requestActionModal" tabindex="-1" aria-labelledby="requestActionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="" method="POST" id="requestActionForm">
                    <input type="hidden" name="process_payment_request" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="id" id="request_id" value="<?php echo $requestId; ?>">
                    <input type="hidden" name="status" id="request_status">
                    <input type="hidden" name="current_url" value="<?php echo h($_SERVER['REQUEST_URI']); ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="requestActionModalLabel">입출금 요청 처리</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p id="request_action_text">입출금 요청을 처리하시겠습니까?</p>
                        <div class="mb-3">
                            <label for="admin_note" class="form-label">관리자 메모 (선택사항)</label>
                            <textarea class="form-control" id="admin_note" name="admin_note" rows="3"><?php echo h($request['admin_note'] ?? ''); ?></textarea>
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
            // 요청 처리 버튼 이벤트
            const actionButtons = document.querySelectorAll('.request-action-btn');
            
            actionButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const action = this.getAttribute('data-action');
                    const modal = new bootstrap.Modal(document.getElementById('requestActionModal'));
                    
                    document.getElementById('request_status').value = action;
                    
                    let actionText = '입출금 요청을 ';
                    if (action === 'completed') {
                        actionText += '<strong class="text-success">승인</strong>';
                    } else if (action === 'rejected') {
                        actionText += '<strong class="text-danger">거부</strong>';
                    }
                    actionText += '하시겠습니까?';
                    
                    document.getElementById('request_action_text').innerHTML = actionText;
                    
                    modal.show();
                });
            });
        });
    </script>
<?php endif; ?>