<?php
/*
 * 파일명: users.php
 * 위치: /var/www/html/travel/admin/templates/users.php
 * 기능: 관리자 페이지 - 회원 관리 (포인트 지급 기능 + 포인트 내역 표시)
 * 작성일: 2025-05-19
 * 수정일: 2025-05-22
 */

// 액션 확인
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// 사용자 ID 확인
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 페이지 번호
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$itemsPerPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $itemsPerPage;

// 검색 파라미터
$search = isset($_GET['search']) ? $_GET['search'] : '';
$roleFilter = isset($_GET['role']) ? $_GET['role'] : '';

// 역할 필터에 따른 조건
$roleCondition = '';
$roleParams = [];
if (!empty($roleFilter)) {
    $roleCondition = " AND role = :role";
    $roleParams['role'] = $roleFilter;
}

// ===================================
// 검색 조건 부분 수정
// ===================================

/* 검색 조건에 따른 처리 */
$searchCondition = '';
$searchParams = [];
if (!empty($search)) {
    $searchCondition = " AND (name LIKE :search1 OR email LIKE :search2 OR username LIKE :search3)";
    $searchParam = "%{$search}%";
    $searchParams['search1'] = $searchParam;
    $searchParams['search2'] = $searchParam;
    $searchParams['search3'] = $searchParam;
}
// 상태 필터 추가
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';

// 상태 필터에 따른 조건
$statusCondition = '';
$statusParams = [];
if (!empty($statusFilter)) {
    $statusCondition = " AND status = :status";
    $statusParams['status'] = $statusFilter;
}
// 데이터베이스 연결
$pdo = getDB();

// ===================================
// 포인트 지급 처리
// ===================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['give_points'])) {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 입력 값 검증
        $targetUserId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 0;
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';
        
        if ($targetUserId <= 0) {
            throw new Exception('유효하지 않은 사용자 ID입니다.');
        }
        
        if ($amount == 0) {
            throw new Exception('포인트 금액은 0이 아니어야 합니다.');
        }
        
        if (empty($description)) {
            throw new Exception('포인트 지급 사유를 입력해주세요.');
        }
        
        // 사용자 확인
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = :id");
        $stmt->execute(['id' => $targetUserId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('존재하지 않는 사용자입니다.');
        }
        
        // 포인트 지급
        $result = addUserPoints(
            $targetUserId,
            $amount,
            'admin',
            null,
            $description
        );
        
        if ($result) {
            $actionText = $amount > 0 ? '지급' : '차감';
            setFlashMessage('success', "{$user['name']} 회원에게 포인트가 성공적으로 {$actionText}되었습니다.");
        } else {
            throw new Exception('포인트 처리 중 오류가 발생했습니다.');
        }
        
        // 리디렉션 처리
        $redirectUrl = isset($_POST['redirect_url']) ? $_POST['redirect_url'] : "?tab=users";
        redirect($redirectUrl);
        
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        $redirectUrl = isset($_POST['redirect_url']) ? $_POST['redirect_url'] : "?tab=users";
        redirect($redirectUrl);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'reset_security' && $userId > 0) {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        $resetReason = isset($_POST['reset_reason']) ? trim($_POST['reset_reason']) : '';
        
        if (empty($resetReason)) {
            throw new Exception('초기화 사유를 입력해주세요.');
        }
        
        // 회원 정보 확인
        $stmt = $pdo->prepare("SELECT name, security_question FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('존재하지 않는 회원입니다.');
        }
        
        if (empty($user['security_question'])) {
            throw new Exception('이미 보안 질문이 설정되어 있지 않습니다.');
        }
        
        // 보안 질문 초기화
        if (resetSecurityQuestion($userId)) {
            // 로그 기록 (선택사항)
            error_log("Security question reset for user {$userId} by admin. Reason: {$resetReason}");
            
            setFlashMessage('success', '보안 질문이 초기화되었습니다.');
        } else {
            throw new Exception('보안 질문 초기화 중 오류가 발생했습니다.');
        }
        
        redirect("?tab=users&action=view&id={$userId}");
        
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        redirect("?tab=users&action=view&id={$userId}");
    }
}
// 회원 추가 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 필수 필드 검증
        if (empty($_POST['name'])) {
            throw new Exception('회원 이름을 입력하세요.');
        }
        
        if (empty($_POST['email']) || !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('유효한 이메일 주소를 입력하세요.');
        }
        
        if (empty($_POST['username'])) {
            throw new Exception('아이디를 입력하세요.');
        }
        
        if (empty($_POST['password'])) {
            throw new Exception('비밀번호를 입력하세요.');
        }
        
        if (strlen($_POST['password']) < 8) {
            throw new Exception('비밀번호는 최소 8자 이상이어야 합니다.');
        }
        
        // 아이디 형식 검증 (4~20자의 영문, 숫자, 밑줄)
        if (!preg_match('/^[a-zA-Z0-9_]{4,20}$/', $_POST['username'])) {
            throw new Exception('아이디는 4~20자의 영문자, 숫자, 밑줄(_)만 사용할 수 있습니다.');
        }
        
        // 아이디 중복 확인
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->execute(['username' => $_POST['username']]);
        if ($stmt->fetch()) {
            throw new Exception('이미 사용 중인 아이디입니다.');
        }
        
        // 이메일 중복 확인
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $_POST['email']]);
        if ($stmt->fetch()) {
            throw new Exception('이미 사용 중인 이메일 주소입니다.');
        }
        
        // 비밀번호 해시
        $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        // 포인트 값 검증
        $point = isset($_POST['point']) ? (int)$_POST['point'] : 0;
        if ($point < 0) {
            $point = 0;
        }
        
        // 역할 검증
        $role = $_POST['role'] === 'admin' ? 'admin' : 'user';
        
        // 회원 등록
        $stmt = $pdo->prepare("
            INSERT INTO users (
                username, password, email, name, phone, address, 
                point, role, created_at, updated_at
            ) VALUES (
                :username, :password, :email, :name, :phone, :address,
                :point, :role, NOW(), NOW()
            )
        ");
        
        $result = $stmt->execute([
            'username' => $_POST['username'],
            'password' => $hashedPassword,
            'email' => $_POST['email'],
            'name' => $_POST['name'],
            'phone' => $_POST['phone'] ?? null,
            'address' => $_POST['address'] ?? null,
            'point' => $point,
            'role' => $role
        ]);
        
        if ($result) {
            $userId = $pdo->lastInsertId();
            
            // 초기 포인트가 있는 경우 포인트 내역 추가
            if ($point > 0) {
                $stmt = $pdo->prepare("
                    INSERT INTO point_transactions (
                        user_id, amount, balance, type, description, created_at
                    ) VALUES (
                        :user_id, :amount, :balance, 'admin', :description, NOW()
                    )
                ");
                
                $stmt->execute([
                    'user_id' => $userId,
                    'amount' => $point,
                    'balance' => $point,
                    'description' => '관리자에 의한 초기 포인트 지급'
                ]);
            }
            
            setFlashMessage('success', '회원이 성공적으로 추가되었습니다.');
            redirect("?tab=users&action=view&id={$userId}");
        } else {
            throw new Exception('회원 추가 중 오류가 발생했습니다.');
        }
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        redirect("?tab=users&action=add");
    }
}

// 회원 정보 수정 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit' && $userId > 0) {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 필수 필드 검증
        if (empty($_POST['name'])) {
            throw new Exception('회원 이름을 입력하세요.');
        }
        
        if (empty($_POST['email']) || !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('유효한 이메일 주소를 입력하세요.');
        }
        
        // 이메일 중복 확인
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id");
        $stmt->execute(['email' => $_POST['email'], 'id' => $userId]);
        if ($stmt->fetch()) {
            throw new Exception('이미 사용 중인 이메일 주소입니다.');
        }
        
        // 회원 정보 업데이트
        $stmt = $pdo->prepare("
            UPDATE users SET
                name = :name,
                email = :email,
                phone = :phone,
                address = :address,
                role = :role,
                updated_at = NOW()
            WHERE id = :id
        ");
        
        $stmt->execute([
            'name' => $_POST['name'],
            'email' => $_POST['email'],
            'phone' => $_POST['phone'] ?? null,
            'address' => $_POST['address'] ?? null,
            'role' => $_POST['role'] ?? 'user',
            'id' => $userId
        ]);
        
        // 포인트 업데이트 (변경되었을 경우)
        if (isset($_POST['point']) && is_numeric($_POST['point'])) {
            $stmt = $pdo->prepare("SELECT point FROM users WHERE id = :id");
            $stmt->execute(['id' => $userId]);
            $currentPoint = (int)$stmt->fetchColumn();
            $newPoint = (int)$_POST['point'];
            
            if ($currentPoint !== $newPoint) {
                $pointDiff = $newPoint - $currentPoint;
                
                // 포인트 업데이트
                $stmt = $pdo->prepare("UPDATE users SET point = :point WHERE id = :id");
                $stmt->execute([
                    'point' => $newPoint,
                    'id' => $userId
                ]);
                
                // 포인트 내역 추가
                $stmt = $pdo->prepare("
                    INSERT INTO point_transactions (
                        user_id, amount, balance, type, description, created_at
                    ) VALUES (
                        :user_id, :amount, :balance, 'admin', :description, NOW()
                    )
                ");
                
                $stmt->execute([
                    'user_id' => $userId,
                    'amount' => $pointDiff,
                    'balance' => $newPoint,
                    'description' => '관리자에 의한 포인트 ' . ($pointDiff > 0 ? '지급' : '차감')
                ]);
            }
        }
        
        // 비밀번호 변경 (입력된 경우)
        if (!empty($_POST['password'])) {
            $password = $_POST['password'];
            
            // 비밀번호 복잡도 검증
            if (strlen($password) < 8) {
                throw new Exception('비밀번호는 최소 8자 이상이어야 합니다.');
            }
            
            // 비밀번호 해시
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // 비밀번호 업데이트
            $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
            $stmt->execute([
                'password' => $hashedPassword,
                'id' => $userId
            ]);
        }
        
        setFlashMessage('success', '회원 정보가 성공적으로 수정되었습니다.');
        redirect("?tab=users&action=view&id={$userId}");
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        redirect("?tab=users&action=edit&id={$userId}");
    }
}
/* 관리자 회원 관리 수정사항 */

/* 관리자 회원 관리 - 강제 탈퇴 처리 수정사항 */

// ===================================
// 강제 탈퇴 처리 수정 (기존 삭제 처리 위에 추가)
// ===================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'force_withdraw' && $userId > 0) {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        $withdrawReason = isset($_POST['withdraw_reason']) ? trim($_POST['withdraw_reason']) : '';
        
        if (empty($withdrawReason)) {
            throw new Exception('탈퇴 사유를 입력해주세요.');
        }
        
        // 회원 정보 확인
        $stmt = $pdo->prepare("SELECT name, status, point FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $targetUser = $stmt->fetch();
        
        if (!$targetUser) {
            throw new Exception('존재하지 않는 회원입니다.');
        }
        
        if ($targetUser['status'] === 'withdrawn') {
            throw new Exception('이미 탈퇴한 회원입니다.');
        }
        
        // 탈퇴 처리 시작 (트랜잭션)
        $pdo->beginTransaction();
        
        try {
            // 진행 중인 예약 확인 및 모두 취소 처리
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM bookings 
                WHERE user_id = :user_id 
                AND status IN ('pending', 'confirmed') 
                AND booking_date >= CURDATE()
            ");
            $stmt->execute(['user_id' => $userId]);
            $activeBookings = $stmt->fetchColumn();
            
            if ($activeBookings > 0) {
                // 진행 중인 예약을 모두 취소 처리
                $stmt = $pdo->prepare("
                    UPDATE bookings 
                    SET status = 'cancelled', 
                        admin_note = '관리자 강제탈퇴로 인한 자동 취소',
                        updated_at = NOW() 
                    WHERE user_id = :user_id 
                    AND status IN ('pending', 'confirmed') 
                    AND booking_date >= CURDATE()
                ");
                $stmt->execute(['user_id' => $userId]);
            }
            
            // 처리 중인 입출금 요청 확인 및 모두 거절 처리
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM payment_requests 
                WHERE user_id = :user_id 
                AND status = 'pending'
            ");
            $stmt->execute(['user_id' => $userId]);
            $pendingPayments = $stmt->fetchColumn();
            
            if ($pendingPayments > 0) {
                // 처리 중인 입출금 요청을 모두 거절 처리
                $stmt = $pdo->prepare("
                    UPDATE payment_requests 
                    SET status = 'rejected', 
                        admin_note = '관리자 강제탈퇴로 인한 자동 거절', 
                        process_date = NOW() 
                    WHERE user_id = :user_id 
                    AND status = 'pending'
                ");
                $stmt->execute(['user_id' => $userId]);
            }
            
            // 현재 포인트 확인
            $currentPoint = (int)$targetUser['point'];
            
            // 포인트가 있었다면 차감 기록 남기기
            if ($currentPoint > 0) {
                $stmt = $pdo->prepare("
                    INSERT INTO point_transactions 
                    (user_id, amount, type, description, balance, created_at) 
                    VALUES 
                    (:user_id, :amount, 'withdrawal', '관리자 강제탈퇴로 인한 포인트 소멸', 0, NOW())
                ");
                $stmt->execute([
                    'user_id' => $userId,
                    'amount' => -$currentPoint
                ]);
            }
            
			// 수정된 코드 - 리뷰 삭제
			$stmt = $pdo->prepare("
				DELETE FROM reviews 
				WHERE user_id = :user_id
			");
			$stmt->execute(['user_id' => $userId]);
            
            // 자동 로그인 토큰 삭제
            $stmt = $pdo->prepare("
                DELETE FROM user_tokens 
                WHERE user_id = :user_id
            ");
            $stmt->execute(['user_id' => $userId]);
            
            // 비밀번호 재설정 토큰 삭제
            $stmt = $pdo->prepare("
                DELETE FROM password_resets 
                WHERE user_id = :user_id
            ");
            $stmt->execute(['user_id' => $userId]);
            
            // 회원 정보 완전 삭제
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = :user_id");
            $stmt->execute(['user_id' => $userId]);
            
            $pdo->commit();
            
            // 처리 결과 메시지 준비
            $resultMessage = $targetUser['name'] . ' 회원이 성공적으로 삭제되었습니다.';
            if ($activeBookings > 0) {
                $resultMessage .= ' 진행 중인 예약 ' . $activeBookings . '건이 자동으로 취소되었습니다.';
            }
            if ($pendingPayments > 0) {
                $resultMessage .= ' 처리 중인 입출금 요청 ' . $pendingPayments . '건이 자동으로 거절되었습니다.';
            }
            if ($currentPoint > 0) {
                $resultMessage .= ' 보유 포인트 ' . number_format($currentPoint) . 'P가 소멸되었습니다.';
            }
            
            setFlashMessage('success', $resultMessage);
            redirect("?tab=users");
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw new Exception('탈퇴 처리 중 오류가 발생했습니다: ' . $e->getMessage());
        }
        
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        redirect("?tab=users&action=view&id={$userId}");
    }
}
// 회원 삭제 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete' && $userId > 0) {
    try {
        // CSRF 토큰 검증
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
        }
        
        // 관리자 계정은 삭제 방지
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $role = $stmt->fetchColumn();
        
        if ($role === 'admin') {
            throw new Exception('관리자 계정은 삭제할 수 없습니다.');
        }
        
        // 예약 여부 확인
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception('이 회원에게 예약 내역이 있어 삭제할 수 없습니다.');
        }
        
        // 회원 삭제 (또는 비활성화)
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        
        setFlashMessage('success', '회원이 성공적으로 삭제되었습니다.');
        redirect("?tab=users");
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
        redirect("?tab=users&action=view&id={$userId}");
    }
}
?>

<?php if ($action === 'list'): ?>
    <!-- 회원 목록 -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">회원 목록</h5>
            <a href="?tab=users&action=add" class="btn btn-primary">
                <i class="bi bi-person-plus"></i> 회원 추가
            </a>
        </div>
        <div class="card-body">
            <!-- 검색 및 필터 -->
            <form action="" method="GET" class="mb-4">
                <input type="hidden" name="tab" value="users">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" placeholder="이름, 이메일, 아이디 검색..." value="<?php echo h($search); ?>">
                            <button type="submit" class="btn btn-primary">검색</button>
                        </div>
                    </div>
                    <div class="col-md-3 mb-2">
                        <select name="status" class="form-select">
                            <option value="">상태 전체</option>
                            <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>활성 회원</option>
                            <option value="withdrawn" <?php echo $statusFilter === 'withdrawn' ? 'selected' : ''; ?>>탈퇴 회원</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <select name="role" class="form-select">
                            <option value="">역할 전체</option>
                            <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>관리자</option>
                            <option value="user" <?php echo $roleFilter === 'user' ? 'selected' : ''; ?>>일반 회원</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <a href="?tab=users" class="btn btn-outline-secondary w-100">
                            필터 초기화
                        </a>
                    </div>
                </div>
            </form>
            
            <?php
            // 데이터 조회
            try {
                // 전체 회원 수 조회
                $countSql = "SELECT COUNT(*) FROM users WHERE 1=1" . $statusCondition . $roleCondition . $searchCondition;
                $countStmt = $pdo->prepare($countSql);
                
                // 파라미터 바인딩
                foreach (array_merge($statusParams, $roleParams, $searchParams) as $key => $value) {
                    $countStmt->bindValue($key, $value);
                }
                
                $countStmt->execute();
                $totalItems = $countStmt->fetchColumn();
                $totalPages = ceil($totalItems / $itemsPerPage);
                
                // 회원 목록 조회
                $sql = "SELECT * FROM users WHERE 1=1" . $statusCondition . $roleCondition . $searchCondition . 
                       " ORDER BY id DESC LIMIT :offset, :limit";
                $stmt = $pdo->prepare($sql);
                
                // 파라미터 바인딩
                foreach (array_merge($statusParams, $roleParams, $searchParams) as $key => $value) {
                    $stmt->bindValue($key, $value);
                }
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
                
                $stmt->execute();
                $users = $stmt->fetchAll();
            } catch (Exception $e) {
                echo '<div class="alert alert-danger">데이터를 불러오는 중 오류가 발생했습니다: ' . h($e->getMessage()) . '</div>';
                $users = [];
                $totalItems = 0;
                $totalPages = 0;
            }
            ?>
            
            <?php if ($totalItems > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped datatable">
						<thead>
							<tr>
								<th>ID</th>
								<th>이름</th>
								<th>이메일</th>
								<th>아이디</th>
								<th>상태</th>
								<th>역할</th>
								<th>포인트</th>
								<th>보안</th>
								<th>가입일</th>
								<th>최근 로그인</th>
								<th>관리</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($users as $user): ?>
								<tr <?php echo $user['status'] === 'withdrawn' ? 'class="table-secondary"' : ''; ?>>
									<td><?php echo h($user['id']); ?></td>
									<td>
										<a href="?tab=users&action=view&id=<?php echo $user['id']; ?>">
											<?php echo h($user['name']); ?>
											<?php if ($user['status'] === 'withdrawn'): ?>
												<small class="text-muted">(탈퇴)</small>
											<?php endif; ?>
										</a>
									</td>
									<td>
										<?php if ($user['status'] === 'withdrawn'): ?>
											<span class="text-muted">탈퇴한 회원</span>
										<?php else: ?>
											<?php echo h($user['email']); ?>
										<?php endif; ?>
									</td>
									<td>
										<?php if ($user['status'] === 'withdrawn'): ?>
											<span class="text-muted">탈퇴한 회원</span>
										<?php else: ?>
											<?php echo h($user['username']); ?>
										<?php endif; ?>
									</td>
									<td>
										<?php if ($user['status'] === 'withdrawn'): ?>
											<span class="badge bg-secondary">탈퇴</span>
											<?php if ($user['withdraw_date']): ?>
												<br><small class="text-muted"><?php echo date('Y-m-d', strtotime($user['withdraw_date'])); ?></small>
											<?php endif; ?>
										<?php else: ?>
											<span class="badge bg-success">활성</span>
										<?php endif; ?>
									</td>
									<td>
										<?php if ($user['role'] === 'admin'): ?>
											<span class="badge bg-danger">관리자</span>
										<?php else: ?>
											<span class="badge bg-primary">일반 회원</span>
										<?php endif; ?>
									</td>
									<td><?php echo number_format($user['point']); ?></td>
									<td>
										<?php if (!empty($user['security_question'])): ?>
											<span class="badge bg-success" title="보안 질문 설정됨">
												<i class="bi bi-shield-check"></i>
											</span>
										<?php else: ?>
											<span class="badge bg-warning" title="보안 질문 미설정">
												<i class="bi bi-shield-x"></i>
											</span>
										<?php endif; ?>
									</td>
									<td><?php echo formatDate($user['created_at'], true); ?></td>
									<td>
										<?php echo $user['last_login'] ? formatDate($user['last_login'], true) : '없음'; ?>
									</td>
									<td>
										<div class="btn-group btn-group-sm">
											<a href="?tab=users&action=view&id=<?php echo $user['id']; ?>" class="btn btn-primary" title="상세보기">
												<i class="bi bi-eye"></i>
											</a>
											<?php if ($user['status'] !== 'withdrawn'): ?>
												<a href="?tab=users&action=edit&id=<?php echo $user['id']; ?>" class="btn btn-warning" title="수정">
													<i class="bi bi-pencil"></i>
												</a>
												<!-- 포인트 지급 버튼 -->
												<button type="button" class="btn btn-success give-points-btn" data-user-id="<?php echo $user['id']; ?>" data-user-name="<?php echo h($user['name']); ?>" data-current-point="<?php echo $user['point']; ?>" title="포인트 지급">
													<i class="bi bi-coin"></i>
												</button>
											<?php else: ?>
												<button class="btn btn-secondary" disabled title="탈퇴한 회원">
													<i class="bi bi-pencil"></i>
												</button>
												<button class="btn btn-secondary" disabled title="탈퇴한 회원">
													<i class="bi bi-coin"></i>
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
                                    <a class="page-link" href="?tab=users&page=1<?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $statusFilter ? "&status=" . urlencode($statusFilter) : ""; ?><?php echo $roleFilter ? "&role=" . urlencode($roleFilter) : ""; ?>" aria-label="처음">
                                        <span aria-hidden="true">&laquo;&laquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?tab=users&page=<?php echo $page - 1; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $statusFilter ? "&status=" . urlencode($statusFilter) : ""; ?><?php echo $roleFilter ? "&role=" . urlencode($roleFilter) : ""; ?>" aria-label="이전">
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
                                    <a class="page-link" href="?tab=users&page=<?php echo $i; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $statusFilter ? "&status=" . urlencode($statusFilter) : ""; ?><?php echo $roleFilter ? "&role=" . urlencode($roleFilter) : ""; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?tab=users&page=<?php echo $page + 1; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $statusFilter ? "&status=" . urlencode($statusFilter) : ""; ?><?php echo $roleFilter ? "&role=" . urlencode($roleFilter) : ""; ?>" aria-label="다음">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?tab=users&page=<?php echo $totalPages; ?><?php echo $search ? "&search=" . urlencode($search) : ""; ?><?php echo $statusFilter ? "&status=" . urlencode($statusFilter) : ""; ?><?php echo $roleFilter ? "&role=" . urlencode($roleFilter) : ""; ?>" aria-label="마지막">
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
                    if (!empty($search) || !empty($roleFilter)) {
                        echo '검색 결과가 없습니다. 다른 검색어나 필터를 사용해보세요.';
                    } else {
                        echo '등록된 회원이 없습니다. 회원을 추가해보세요.';
                    }
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($action === 'view' && $userId > 0): ?>
    <!-- 회원 상세 보기 -->
    <?php
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('존재하지 않는 회원입니다.');
        }
        
        // 예약 수 확인
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        $bookingCount = $stmt->fetchColumn();
        
        // 리뷰 수 확인
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        $reviewCount = $stmt->fetchColumn();
        
        // 포인트 내역 확인
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM point_transactions 
            WHERE user_id = :user_id
        ");
        $stmt->execute(['user_id' => $userId]);
        $pointCount = $stmt->fetchColumn();
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">' . h($e->getMessage()) . '</div>';
        echo '<div class="text-center my-3"><a href="?tab=users" class="btn btn-primary">회원 목록으로 돌아가기</a></div>';
        // 함수 종료
        return;
    }
    ?>
    
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">회원 상세 정보</h5>
           <div>
                <a href="?tab=users" class="btn btn-outline-secondary me-2">
                    <i class="bi bi-arrow-left"></i> 목록으로
                </a>
                <?php if ($user['status'] !== 'withdrawn'): ?>
                    <!-- 포인트 지급 버튼 -->
                    <button type="button" class="btn btn-success me-2 give-points-btn" data-user-id="<?php echo $userId; ?>" data-user-name="<?php echo h($user['name']); ?>" data-current-point="<?php echo $user['point']; ?>">
                        <i class="bi bi-coin"></i> 포인트 지급
                    </button>
                    <a href="?tab=users&action=edit&id=<?php echo $userId; ?>" class="btn btn-warning me-2">
                        <i class="bi bi-pencil"></i> 수정
                    </a>
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#forceWithdrawModal">
                        <i class="bi bi-person-x"></i> 강제탈퇴
                    </button>
                <?php else: ?>
                    <span class="badge bg-secondary fs-6">탈퇴한 회원</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="text-center">
                        <img src="<?php echo SITE_URL; ?>/assets/images/user-profile.jpg" alt="프로필 이미지" class="rounded-circle mb-3" width="150" height="150">
                        <h4><?php echo h($user['name']); ?></h4>
                        <p class="text-muted"><?php echo h($user['username']); ?></p>
                        <?php if ($user['role'] === 'admin'): ?>
                            <span class="badge bg-danger">관리자</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">일반 회원</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mt-3">
                        <h6>포인트</h6>
                        <h4 class="text-primary"><?php echo number_format($user['point']); ?> P</h4>
                    </div>
                    
                    <div class="mt-3">
                        <h6>통계</h6>
                        <p>
                            <i class="bi bi-calendar-check"></i> 예약 수: 
                            <a href="?tab=bookings&user_id=<?php echo $userId; ?>"><?php echo number_format($bookingCount); ?>건</a>
                        </p>
                        <p>
                            <i class="bi bi-star"></i> 리뷰 수: 
                            <a href="?tab=reviews&user_id=<?php echo $userId; ?>"><?php echo number_format($reviewCount); ?>건</a>
                        </p>
                        <p>
                            <i class="bi bi-cash-coin"></i> 포인트 내역: 
                            <a href="?tab=users&action=points&id=<?php echo $userId; ?>"><?php echo number_format($pointCount); ?>건</a>
                        </p>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <table class="table table-bordered">
                        <tr>
                            <th style="width: 150px;">회원 ID</th>
                            <td><?php echo h($user['id']); ?></td>
                        </tr>
                        <tr>
                            <th>이름</th>
                            <td><?php echo h($user['name']); ?></td>
                        </tr>
                        <tr>
                            <th>아이디</th>
                            <td><?php echo h($user['username']); ?></td>
                        </tr>
                        <tr>
                            <th>이메일</th>
                            <td><?php echo h($user['email']); ?></td>
                        </tr>
                        <tr>
						<tr>
							<th>보안 질문</th>
							<td>
								<?php if (!empty($user['security_question'])): ?>
									<span class="badge bg-success me-2">설정됨</span>
									<?php echo h($user['security_question']); ?>
									<?php if ($user['status'] !== 'withdrawn'): ?>
										<button type="button" class="btn btn-sm btn-outline-danger float-end" data-bs-toggle="modal" data-bs-target="#resetSecurityModal">
											<i class="bi bi-shield-x me-1"></i>초기화
										</button>
									<?php endif; ?>
								<?php else: ?>
									<span class="badge bg-warning">미설정</span>
									<small class="text-muted ms-2">보안 질문이 설정되어 있지 않습니다.</small>
								<?php endif; ?>
							</td>
						</tr>
                            <th>연락처</th>
                            <td><?php echo !empty($user['phone']) ? h($user['phone']) : '<span class="text-muted">등록되지 않음</span>'; ?></td>
                        </tr>
                        <tr>
                            <th>주소</th>
                            <td><?php echo !empty($user['address']) ? h($user['address']) : '<span class="text-muted">등록되지 않음</span>'; ?></td>
                        </tr>
                        <tr>
                            <th>가입일</th>
                            <td><?php echo formatDate($user['created_at'], true); ?></td>
                        </tr>
                        <tr>
                            <th>최근 로그인</th>
                            <td><?php echo $user['last_login'] ? formatDate($user['last_login'], true) : '<span class="text-muted">로그인 기록 없음</span>'; ?></td>
                        </tr>
                        <tr>
                            <th>역할</th>
                            <td><?php echo $user['role'] === 'admin' ? '관리자' : '일반 회원'; ?></td>
                        </tr>
						<tr>
                            <th>상태</th>
                            <td>
                                <?php if ($user['status'] === 'withdrawn'): ?>
                                    <span class="badge bg-secondary">탈퇴</span>
                                    <?php if ($user['withdraw_date']): ?>
                                        <br><small class="text-muted">탈퇴일: <?php echo formatDate($user['withdraw_date'], true); ?></small>
                                    <?php endif; ?>
                                    <?php if ($user['withdraw_reason']): ?>
                                        <br><small class="text-muted">사유: <?php echo h($user['withdraw_reason']); ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-success">활성</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>역할</th>
                            <td><?php echo $user['role'] === 'admin' ? '관리자' : '일반 회원'; ?></td>
                        </tr>
                    </table>
                    
                    <!-- 회원 삭제 폼 -->
                    <form action="?tab=users&action=delete&id=<?php echo $userId; ?>" method="POST" class="mt-4" onsubmit="return confirm('정말로 이 회원을 삭제하시겠습니까? 이 작업은 되돌릴 수 없습니다.');">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <button type="submit" class="btn btn-danger" <?php echo ($user['role'] === 'admin' || $bookingCount > 0) ? 'disabled' : ''; ?>>
                            <i class="bi bi-trash"></i> 회원 삭제
                        </button>
                        <?php if ($user['role'] === 'admin'): ?>
                            <small class="text-muted ms-2">관리자 계정은 삭제할 수 없습니다.</small>
                        <?php elseif ($bookingCount > 0): ?>
                            <small class="text-muted ms-2">예약이 있는 회원은 삭제할 수 없습니다.</small>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($action === 'edit' && $userId > 0): ?>
    <!-- 회원 정보 수정 폼 -->
    <?php
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('존재하지 않는 회원입니다.');
        }
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">' . h($e->getMessage()) . '</div>';
        echo '<div class="text-center my-3"><a href="?tab=users" class="btn btn-primary">회원 목록으로 돌아가기</a></div>';
        // 함수 종료
        return;
    }
    ?>
    
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">회원 정보 수정</h5>
            <a href="?tab=users&action=view&id=<?php echo $userId; ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> 상세 정보로
            </a>
        </div>
        <div class="card-body">
            <form action="?tab=users&action=edit&id=<?php echo $userId; ?>" method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="row mb-3">
                    <label for="name" class="col-sm-2 col-form-label">이름 <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo h($user['name']); ?>" required>
                        <div class="invalid-feedback">이름을 입력하세요.</div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="email" class="col-sm-2 col-form-label">이메일 <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo h($user['email']); ?>" required>
                        <div class="invalid-feedback">유효한 이메일 주소를 입력하세요.</div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="username" class="col-sm-2 col-form-label">아이디</label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control" id="username" value="<?php echo h($user['username']); ?>" readonly>
                        <small class="text-muted">아이디는 변경할 수 없습니다.</small>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="password" class="col-sm-2 col-form-label">새 비밀번호</label>
                    <div class="col-sm-10">
                        <input type="password" class="form-control" id="password" name="password">
                        <small class="text-muted">변경하지 않으려면 비워두세요.</small>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="phone" class="col-sm-2 col-form-label">연락처</label>
                    <div class="col-sm-10">
                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo h($user['phone']); ?>">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="address" class="col-sm-2 col-form-label">주소</label>
                    <div class="col-sm-10">
                        <textarea class="form-control" id="address" name="address" rows="3"><?php echo h($user['address']); ?></textarea>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="point" class="col-sm-2 col-form-label">포인트</label>
                    <div class="col-sm-10">
                        <input type="number" class="form-control" id="point" name="point" value="<?php echo (int)$user['point']; ?>" min="0">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="role" class="col-sm-2 col-form-label">역할</label>
                    <div class="col-sm-10">
                        <select class="form-select" id="role" name="role">
                            <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>일반 회원</option>
                            <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>관리자</option>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-sm-10 offset-sm-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i> 저장하기
                        </button>
                        <a href="?tab=users&action=view&id=<?php echo $userId; ?>" class="btn btn-outline-secondary ms-2">
                            <i class="bi bi-x-lg"></i> 취소
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($action === 'add'): ?>
    <!-- 회원 추가 폼 -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">새 회원 추가</h5>
            <a href="?tab=users" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> 목록으로
            </a>
        </div>
        <div class="card-body">
            <form action="?tab=users&action=add" method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="row mb-3">
                    <label for="name" class="col-sm-2 col-form-label">이름 <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control" id="name" name="name" required>
                        <div class="invalid-feedback">이름을 입력하세요.</div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="email" class="col-sm-2 col-form-label">이메일 <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="email" class="form-control" id="email" name="email" required>
                        <div class="invalid-feedback">유효한 이메일 주소를 입력하세요.</div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="username" class="col-sm-2 col-form-label">아이디 <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control" id="username" name="username" required>
                        <div class="invalid-feedback">아이디를 입력하세요.</div>
                        <small class="text-muted">4~20자의 영문자, 숫자, 밑줄(_)만 사용할 수 있습니다.</small>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="password" class="col-sm-2 col-form-label">비밀번호 <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="invalid-feedback">비밀번호를 입력하세요.</div>
                        <small class="text-muted">최소 8자 이상이어야 합니다.</small>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="phone" class="col-sm-2 col-form-label">연락처</label>
                    <div class="col-sm-10">
                        <input type="tel" class="form-control" id="phone" name="phone">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="address" class="col-sm-2 col-form-label">주소</label>
                    <div class="col-sm-10">
                        <textarea class="form-control" id="address" name="address" rows="3"></textarea>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="point" class="col-sm-2 col-form-label">포인트</label>
                    <div class="col-sm-10">
                        <input type="number" class="form-control" id="point" name="point" value="0" min="0">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <label for="role" class="col-sm-2 col-form-label">역할</label>
                    <div class="col-sm-10">
                        <select class="form-select" id="role" name="role">
                            <option value="user" selected>일반 회원</option>
                            <option value="admin">관리자</option>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-sm-10 offset-sm-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i> 추가하기
                        </button>
                        <a href="?tab=users" class="btn btn-outline-secondary ms-2">
                            <i class="bi bi-x-lg"></i> 취소
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($action === 'points' && $userId > 0): ?>
    <!-- 포인트 내역 -->
    <?php
    try {
        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $userName = $stmt->fetchColumn();
        
        if (!$userName) {
            throw new Exception('존재하지 않는 회원입니다.');
        }
        
        // 포인트 내역 조회
        $stmt = $pdo->prepare("
            SELECT * 
            FROM point_transactions 
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT 50
        ");
        $stmt->execute(['user_id' => $userId]);
        $pointHistory = $stmt->fetchAll();
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">' . h($e->getMessage()) . '</div>';
        echo '<div class="text-center my-3"><a href="?tab=users" class="btn btn-primary">회원 목록으로 돌아가기</a></div>';
        // 함수 종료
        return;
    }
    ?>
    
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?php echo h($userName); ?> 님의 포인트 내역</h5>
            <a href="?tab=users&action=view&id=<?php echo $userId; ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> 회원 정보로
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>날짜</th>
                            <th>유형</th>
                            <th>내용</th>
                            <th>변동 포인트</th>
                            <th>잔액</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pointHistory) > 0): ?>
                            <?php foreach ($pointHistory as $point): ?>
                                <tr>
                                    <td><?php echo formatDate($point['created_at'], true); ?></td>
                                    <td>
                                        <?php
                                        $typeLabels = [
                                            'signup' => '회원가입',
                                            'review' => '리뷰 작성',
                                            'booking' => '예약',
                                            'admin' => '관리자',
                                            'deposit' => '충전',
                                            'withdrawal' => '출금'
                                        ];
                                        $typeLabel = $typeLabels[$point['type']] ?? $point['type'];
                                        ?>
                                        <span class="badge <?php echo $point['amount'] >= 0 ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $typeLabel; ?>
                                        </span>
                                    </td>
                                    <td><?php echo h($point['description']); ?></td>
                                    <td class="<?php echo $point['amount'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo $point['amount'] >= 0 ? '+' : ''; ?><?php echo number_format($point['amount']); ?>
                                    </td>
                                    <td><?php echo number_format($point['balance']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">포인트 내역이 없습니다.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>


<!-- 강제탈퇴 모달 - 수정된 안내 문구 -->
<div class="modal fade" id="forceWithdrawModal" tabindex="-1" aria-labelledby="forceWithdrawModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="?tab=users&action=force_withdraw&id=<?php echo $userId; ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="forceWithdrawModalLabel">
                        <i class="bi bi-person-x me-2"></i>강제탈퇴
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <h6 class="alert-heading"><i class="bi bi-exclamation-triangle me-2"></i>강제탈퇴 처리 사항</h6>
                        <ul class="mb-0">
                            <li><strong>회원의 모든 개인정보가 마스킹됩니다</strong></li>
                            <li><strong>보유 포인트(<?php echo number_format($user['point']); ?>P)가 소멸됩니다</strong></li>
                            <li><strong>진행 중인 예약이 있어도 모두 자동으로 취소됩니다</strong></li>
                            <li><strong>처리 중인 입출금 요청이 있어도 모두 자동으로 거절됩니다</strong></li>
                            <li><strong>작성한 리뷰가 모두 비공개 처리됩니다</strong></li>
                            <li><strong>자동 로그인 및 보안 설정이 모두 삭제됩니다</strong></li>
                            <li><strong>탈퇴 처리는 즉시 완료되며 되돌릴 수 없습니다</strong></li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-danger">
                        <h6 class="alert-heading"><i class="bi bi-shield-exclamation me-2"></i>중요 안내</h6>
                        <p class="mb-0">
                            <strong>예약이나 입출금 요청이 있어도 강제로 탈퇴 처리됩니다.</strong><br>
                            모든 진행 중인 거래는 관리자 권한으로 자동 취소/거절되며,<br>
                            이로 인한 회원의 불편함이나 손실에 대해 충분히 검토한 후 진행하세요.
                        </p>
                    </div>
                    
                    <!-- 대상 회원 정보 -->
                    <div class="mb-3">
                        <label class="form-label">대상 회원</label>
                        <div class="p-3 bg-light rounded">
                            <div class="fw-bold"><?php echo h($user['name']); ?></div>
                            <div class="text-muted"><?php echo h($user['email']); ?> (<?php echo h($user['username']); ?>)</div>
                            <div class="mt-2">
                                <small class="text-info">
                                    <i class="bi bi-coin me-1"></i>보유 포인트: <?php echo number_format($user['point']); ?>P
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 진행 중인 거래 확인 -->
                    <?php
                    // 진행 중인 예약 확인
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) FROM bookings 
                        WHERE user_id = :user_id 
                        AND status IN ('pending', 'confirmed') 
                        AND booking_date >= CURDATE()
                    ");
                    $stmt->execute(['user_id' => $userId]);
                    $activeBookings = $stmt->fetchColumn();
                    
                    // 처리 중인 입출금 요청 확인
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) FROM payment_requests 
                        WHERE user_id = :user_id 
                        AND status = 'pending'
                    ");
                    $stmt->execute(['user_id' => $userId]);
                    $pendingPayments = $stmt->fetchColumn();
                    ?>
                    
                    <?php if ($activeBookings > 0 || $pendingPayments > 0): ?>
                        <div class="alert alert-info">
                            <h6 class="alert-heading"><i class="bi bi-info-circle me-2"></i>진행 중인 거래</h6>
                            <ul class="mb-0">
                                <?php if ($activeBookings > 0): ?>
                                    <li><strong>진행 중인 예약: <?php echo $activeBookings; ?>건</strong> → 모두 자동 취소됩니다</li>
                                <?php endif; ?>
                                <?php if ($pendingPayments > 0): ?>
                                    <li><strong>처리 대기 입출금 요청: <?php echo $pendingPayments; ?>건</strong> → 모두 자동 거절됩니다</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle me-2"></i>진행 중인 예약이나 입출금 요청이 없습니다.
                        </div>
                    <?php endif; ?>
                    
                    <!-- 탈퇴 사유 입력 -->
                    <div class="mb-3">
                        <label for="withdraw_reason" class="form-label">탈퇴 사유 <span class="text-danger">*</span></label>
                        <select class="form-select mb-2" id="withdraw_reason_select">
                            <option value="">사유를 선택하세요</option>
                            <option value="정책 위반">정책 위반</option>
                            <option value="스팸/광고">스팸/광고</option>
                            <option value="부적절한 행동">부적절한 행동</option>
                            <option value="사용자 요청">사용자 요청</option>
                            <option value="진행 중인 거래 문제">진행 중인 거래 문제</option>
                            <option value="기타">기타</option>
                        </select>
                        <textarea class="form-control" id="withdraw_reason" name="withdraw_reason" rows="3" required placeholder="상세한 탈퇴 사유를 입력하세요"></textarea>
                    </div>
                    
                    <!-- 최종 확인 -->
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="confirm_force_withdraw" required>
                            <label class="form-check-label fw-bold text-danger" for="confirm_force_withdraw">
                                위 내용을 확인했으며, 진행 중인 모든 거래를 강제로 취소/거절하고 해당 회원을 즉시 탈퇴 처리합니다
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-2"></i>취소
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-person-x me-2"></i>강제탈퇴 실행
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 탈퇴 사유 선택 시 텍스트 자동 입력
    const reasonSelect = document.getElementById('withdraw_reason_select');
    const reasonTextarea = document.getElementById('withdraw_reason');
    
    if (reasonSelect && reasonTextarea) {
        reasonSelect.addEventListener('change', function() {
            if (this.value && this.value !== '기타') {
                reasonTextarea.value = this.value + ': ';
                reasonTextarea.focus();
                // 커서를 끝으로 이동
                reasonTextarea.setSelectionRange(reasonTextarea.value.length, reasonTextarea.value.length);
            } else if (this.value === '기타') {
                reasonTextarea.value = '';
                reasonTextarea.focus();
            }
        });
    }
    
    // 강제탈퇴 폼 제출 시 최종 확인
    const forceWithdrawForm = document.querySelector('#forceWithdrawModal form');
    if (forceWithdrawForm) {
        forceWithdrawForm.addEventListener('submit', function(e) {
            const activeBookings = <?php echo $activeBookings; ?>;
            const pendingPayments = <?php echo $pendingPayments; ?>;
            
            let confirmMessage = '정말로 강제탈퇴를 실행하시겠습니까?\n\n';
            
            if (activeBookings > 0) {
                confirmMessage += '⚠️ 진행 중인 예약 ' + activeBookings + '건이 모두 취소됩니다!\n';
            }
            
            if (pendingPayments > 0) {
                confirmMessage += '⚠️ 처리 대기 입출금 요청 ' + pendingPayments + '건이 모두 거절됩니다!\n';
            }
            
            confirmMessage += '⚠️ 이 작업은 되돌릴 수 없습니다!\n\n계속 진행하려면 "확인"을 클릭하세요.';
            
            if (!confirm(confirmMessage)) {
                e.preventDefault();
            }
        });
    }
});
</script>
<div class="modal fade" id="resetSecurityModal" tabindex="-1" aria-labelledby="resetSecurityModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="?tab=users&action=reset_security&id=<?php echo $userId; ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="resetSecurityModalLabel">
                        <i class="bi bi-shield-x me-2"></i>보안 질문 초기화
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <h6 class="alert-heading"><i class="bi bi-exclamation-triangle me-2"></i>주의사항</h6>
                        <ul class="mb-0">
                            <li>보안 질문과 답변이 모두 삭제됩니다.</li>
                            <li>회원은 더 이상 보안 질문으로 비밀번호를 재설정할 수 없습니다.</li>
                            <li>회원이 직접 마이페이지에서 다시 설정해야 합니다.</li>
                        </ul>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">대상 회원</label>
                        <div class="p-3 bg-light rounded">
                            <div class="fw-bold"><?php echo h($user['name']); ?></div>
                            <div class="text-muted"><?php echo h($user['email']); ?></div>
                            <div class="mt-2">
                                <small>현재 보안 질문: <strong><?php echo h($user['security_question']); ?></strong></small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="reset_reason" class="form-label">초기화 사유 <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="reset_reason" name="reset_reason" rows="3" required placeholder="보안 질문 초기화 사유를 입력하세요"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-2"></i>취소
                    </button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-shield-x me-2"></i>초기화 실행
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- ===================================
 * 포인트 지급 모달 (포인트 내역 표시 추가)
 * ===================================
 -->
 
<div class="modal fade" id="givePointsModal" tabindex="-1" aria-labelledby="givePointsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="" method="POST" id="givePointsForm">
                <input type="hidden" name="give_points" value="1">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="user_id" id="modal_user_id">
                <input type="hidden" name="redirect_url" id="modal_redirect_url">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="givePointsModalLabel">포인트 지급/차감</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <!-- 왼쪽: 포인트 지급 폼 -->
                        <div class="col-md-6">
                            <!-- 회원 정보 표시 -->
                            <div class="mb-3">
                                <label class="form-label">대상 회원</label>
                                <div class="p-3 bg-light rounded">
                                    <div class="fw-bold" id="modal_user_name"></div>
                                    <div class="text-muted">현재 포인트: <span id="modal_current_point"></span> P</div>
                                </div>
                            </div>
                            
                            <!-- 포인트 금액 입력 -->
                            <div class="mb-3">
                                <label for="modal_amount" class="form-label">포인트 금액</label>
                                <div class="input-group">
                                    <div class="input-group-text">
                                        <div class="form-check form-check-inline mb-0">
                                            <input class="form-check-input" type="radio" name="amount_type" id="modal_amount_add" value="add" checked>
                                            <label class="form-check-label" for="modal_amount_add">지급 (+)</label>
                                        </div>
                                        <div class="form-check form-check-inline mb-0 ms-3">
                                            <input class="form-check-input" type="radio" name="amount_type" id="modal_amount_subtract" value="subtract">
                                            <label class="form-check-label" for="modal_amount_subtract">차감 (-)</label>
                                        </div>
                                    </div>
                                    <input type="number" class="form-control" id="modal_amount_value" name="amount_value" min="1" required>
                                    <span class="input-group-text">P</span>
                                </div>
                            </div>
                            
                            <!-- 사유 입력 -->
                            <div class="mb-3">
                                <label for="modal_description" class="form-label">사유 <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="modal_description" name="description" rows="3" required placeholder="포인트 지급/차감 사유를 입력하세요"></textarea>
                            </div>
                        </div>
                        
                        <!-- 오른쪽: 최근 포인트 내역 -->
                        <div class="col-md-6">
                            <div class="mb-2">
                                <h6>최근 포인트 내역</h6>
                            </div>
                            <div id="modal_point_history" class="border rounded p-2" style="max-height: 350px; overflow-y: auto;">
                                <div class="text-center text-muted py-3">
                                    <div class="spinner-border spinner-border-sm" role="status">
                                        <span class="visually-hidden">로딩 중...</span>
                                    </div>
                                    <div>포인트 내역을 불러오는 중...</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">취소</button>
                    <button type="submit" class="btn btn-primary">포인트 변경 적용</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // ===================================
    // 포인트 지급 모달 관련 기능
    // ===================================
    
    /* 포인트 지급 버튼 이벤트 */
    const givePointsButtons = document.querySelectorAll('.give-points-btn');
    const givePointsModal = new bootstrap.Modal(document.getElementById('givePointsModal'));
    const givePointsForm = document.getElementById('givePointsForm');
    
    givePointsButtons.forEach(button => {
        button.addEventListener('click', function() {
            const userId = this.getAttribute('data-user-id');
            const userName = this.getAttribute('data-user-name');
            const currentPoint = this.getAttribute('data-current-point');
            
            // 모달에 정보 설정
            document.getElementById('modal_user_id').value = userId;
            document.getElementById('modal_user_name').textContent = userName;
            document.getElementById('modal_current_point').textContent = Number(currentPoint).toLocaleString();
            
            // 현재 URL을 리디렉션 URL로 설정
            document.getElementById('modal_redirect_url').value = window.location.search;
            
            // 폼 초기화
            document.getElementById('modal_amount_add').checked = true;
            document.getElementById('modal_amount_value').value = '';
            document.getElementById('modal_description').value = '';
            
            // 차감 시 최대값 설정
            updateAmountLimit(currentPoint);
            
            // 포인트 내역 로드
            loadPointHistory(userId);
            
            givePointsModal.show();
        });
    });
    
    /* 포인트 내역 로드 */
    function loadPointHistory(userId) {
        const historyDiv = document.getElementById('modal_point_history');
        
        // 로딩 표시
        historyDiv.innerHTML = `
            <div class="text-center text-muted py-3">
                <div class="spinner-border spinner-border-sm" role="status">
                    <span class="visually-hidden">로딩 중...</span>
                </div>
                <div>포인트 내역을 불러오는 중...</div>
            </div>
        `;
        
        // 현재 페이지의 기본 URL 가져오기
        const currentUrl = window.location.pathname + window.location.search;
        const baseUrl = currentUrl.split('?')[0];
        const ajaxUrl = baseUrl + '?tab=users&ajax=point_history&user_id=' + userId;
        
        console.log('AJAX URL:', ajaxUrl); // 디버깅용
        
        // AJAX 요청
        fetch(ajaxUrl, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            console.log('Response status:', response.status); // 디버깅용
            console.log('Response headers:', response.headers); // 디버깅용
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            // 응답 텍스트 먼저 확인
            return response.text();
        })
        .then(text => {
            console.log('Response text:', text); // 디버깅용
            
            // JSON 파싱 시도
            try {
                const data = JSON.parse(text);
                if (data.success) {
                    historyDiv.innerHTML = data.html;
                } else {
                    historyDiv.innerHTML = `<div class="alert alert-danger mb-0">포인트 내역을 불러올 수 없습니다: ${data.error || '알 수 없는 오류'}</div>`;
                }
            } catch (e) {
                console.error('JSON parse error:', e);
                historyDiv.innerHTML = `<div class="alert alert-warning mb-0">응답 형식 오류: ${e.message}</div>`;
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            historyDiv.innerHTML = `<div class="alert alert-danger mb-0">네트워크 오류: ${error.message}</div>`;
        });
    }
    
    /* 포인트 차감 시 최대값 설정 */
    function updateAmountLimit(currentPoint) {
        const amountValueInput = document.getElementById('modal_amount_value');
        const amountSubtractRadio = document.getElementById('modal_amount_subtract');
        const amountAddRadio = document.getElementById('modal_amount_add');
        
        amountSubtractRadio.addEventListener('change', function() {
            if (this.checked) {
                amountValueInput.max = currentPoint;
            }
        });
        
        amountAddRadio.addEventListener('change', function() {
            if (this.checked) {
                amountValueInput.removeAttribute('max');
            }
        });
    }
    
    /* 포인트 지급 폼 제출 처리 */
    givePointsForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // 금액 확인
        const amountValue = document.getElementById('modal_amount_value');
        if (!amountValue.value || amountValue.value <= 0) {
            alert('올바른 금액을 입력해주세요.');
            amountValue.focus();
            return;
        }
        
        // 사유 확인
        const description = document.getElementById('modal_description');
        if (!description.value.trim()) {
            alert('포인트 변경 사유를 입력해주세요.');
            description.focus();
            return;
        }
        
        // 확인 대화상자
        const amount = parseInt(amountValue.value);
        const isAdd = document.getElementById('modal_amount_add').checked;
        const actionText = isAdd ? '지급' : '차감';
        const userName = document.getElementById('modal_user_name').textContent;
        
        if (!confirm(`${userName} 회원에게 ${amount.toLocaleString()} 포인트를 ${actionText}하시겠습니까?`)) {
            return;
        }
        
        // 포인트 금액 계산
        const finalAmount = isAdd ? amount : -amount;
        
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
        
        givePointsForm.appendChild(amountInput);
        givePointsForm.submit();
    });
});
</script>