<?php
/*
 * 파일명: mypage.php
 * 위치: /var/www/html/travel/mypage.php
 * 기능: 사용자 마이페이지
 * 작성일: 2025-05-20
 */

require_once(__DIR__ . '/includes/config.php');
require_once(__DIR__ . '/includes/functions.php');
require_once(__DIR__ . '/auto_login.php');

// 로그인 확인
if (!isLoggedIn()) {
    setFlashMessage('error', '로그인이 필요한 페이지입니다.');
    redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// 사용자 정보 가져오기
$user = getCurrentUser();

// 현재 탭 확인
$currentTab = isset($_GET['tab']) ? $_GET['tab'] : 'bookings';
if (!in_array($currentTab, ['bookings', 'reviews', 'points', 'profile', 'payment', 'security'])) {
    $currentTab = 'bookings';
}

// 페이지 번호
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$itemsPerPage = 10;
$offset = ($page - 1) * $itemsPerPage;

// 데이터베이스 연결
$pdo = getDB();

// 각 탭별 데이터 조회
switch ($currentTab) {
case 'bookings':
    // 예약 내역 조회
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    
    $where = ['b.user_id = :user_id']; // 테이블 별칭 'b.' 추가
    $params = ['user_id' => $user['id']];
    
    if (!empty($status) && in_array($status, ['pending', 'confirmed', 'cancelled', 'completed'])) {
        $where[] = "b.status = :status"; // 테이블 별칭 'b.' 추가
        $params['status'] = $status;
    }
    
    $whereClause = implode(' AND ', $where);
    
    $sql = "
        SELECT b.*, t.title as tour_title, t.main_image as tour_image
        FROM bookings b
        JOIN tours t ON b.tour_id = t.id
        WHERE {$whereClause}
        ORDER BY b.created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $bookings = $stmt->fetchAll();
    
    // 총 개수 조회
    $countSql = "
        SELECT COUNT(*) 
        FROM bookings b
        WHERE {$whereClause}
    ";
    
    $countStmt = $pdo->prepare($countSql);
    
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    
    $countStmt->execute();
    $totalItems = $countStmt->fetchColumn();
    $totalPages = ceil($totalItems / $itemsPerPage);
    break;
        
case 'reviews':
    // 리뷰 내역 조회
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    
    $where = ['r.user_id = :user_id']; // 테이블 별칭 'r.' 추가
    $params = ['user_id' => $user['id']];
    
    if (!empty($status) && in_array($status, ['pending', 'approved', 'rejected'])) {
        $where[] = "r.status = :status"; // 테이블 별칭 'r.' 추가
        $params['status'] = $status;
    }
    
    $whereClause = implode(' AND ', $where);
    
    $sql = "
        SELECT r.*, t.title as tour_title, t.main_image as tour_image
        FROM reviews r
        JOIN tours t ON r.tour_id = t.id
        WHERE {$whereClause}
        ORDER BY r.created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $reviews = $stmt->fetchAll();
    
    // 총 개수 조회
    $countSql = "
        SELECT COUNT(*) 
        FROM reviews r
        WHERE {$whereClause}
    ";
    
    $countStmt = $pdo->prepare($countSql);
    
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    
    $countStmt->execute();
    $totalItems = $countStmt->fetchColumn();
    $totalPages = ceil($totalItems / $itemsPerPage);
    break;
    case 'points':
    // 포인트 내역 조회
    $type = isset($_GET['type']) ? $_GET['type'] : '';
    
    $where = ['user_id = :user_id'];
    $params = ['user_id' => $user['id']];
    
    // 복구 관련 내역 제외 조건 추가
    $where[] = "description NOT LIKE '%복구%'";
    $where[] = "description NOT LIKE '%삭제됨%'";
    
    if (!empty($type) && in_array($type, ['review', 'booking', 'admin', 'signup', 'withdrawal', 'deposit'])) {
        $where[] = "type = :type";
        $params['type'] = $type;
    }
    
    $whereClause = implode(' AND ', $where);
    
    $sql = "
        SELECT *
        FROM point_transactions
        WHERE {$whereClause}
        ORDER BY created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $points = $stmt->fetchAll();
    
    // 총 개수 조회 (복구 관련 내역 제외)
    $countSql = "
        SELECT COUNT(*) 
        FROM point_transactions
        WHERE {$whereClause}
    ";
    
    $countStmt = $pdo->prepare($countSql);
    
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    
    $countStmt->execute();
    $totalItems = $countStmt->fetchColumn();
    $totalPages = ceil($totalItems / $itemsPerPage);
    
    // 입출금 요청 내역 조회
    $paymentSql = "
        SELECT *
        FROM payment_requests
        WHERE user_id = :user_id
        ORDER BY request_date DESC
        LIMIT 5
    ";
    
    $paymentStmt = $pdo->prepare($paymentSql);
    $paymentStmt->bindValue(':user_id', $user['id']);
    $paymentStmt->execute();
    
    $recentPayments = $paymentStmt->fetchAll();
    break;
        // 포인트 내역 조회
        $type = isset($_GET['type']) ? $_GET['type'] : '';
        
        $where = ['user_id = :user_id'];
        $params = ['user_id' => $user['id']];
        
        if (!empty($type) && in_array($type, ['review', 'booking', 'admin', 'signup', 'withdrawal', 'deposit'])) {
            $where[] = "type = :type";
            $params['type'] = $type;
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "
            SELECT *
            FROM point_transactions
            WHERE {$whereClause}
            ORDER BY created_at DESC
            LIMIT :limit OFFSET :offset
        ";
        
        $stmt = $pdo->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $points = $stmt->fetchAll();
        
        // 총 개수 조회
        $countSql = "
            SELECT COUNT(*) 
            FROM point_transactions
            WHERE {$whereClause}
        ";
        
        $countStmt = $pdo->prepare($countSql);
        
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        
        $countStmt->execute();
        $totalItems = $countStmt->fetchColumn();
        $totalPages = ceil($totalItems / $itemsPerPage);
        
        // 입출금 요청 내역 조회
        $paymentSql = "
            SELECT *
            FROM payment_requests
            WHERE user_id = :user_id
            ORDER BY request_date DESC
            LIMIT 5
        ";
        
        $paymentStmt = $pdo->prepare($paymentSql);
        $paymentStmt->bindValue(':user_id', $user['id']);
        $paymentStmt->execute();
        
        $recentPayments = $paymentStmt->fetchAll();
        break;
        
/* mypage.php의 profile case 섹션에 추가할 완전한 회원탈퇴 로직 */

case 'profile':
    // 회원탈퇴 처리
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'withdraw') {
        try {
            // CSRF 토큰 검증
            if (!verifyCSRFToken($_POST['csrf_token'])) {
                throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
            }
            
            // 비밀번호 확인
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            $withdrawReason = isset($_POST['withdraw_reason']) ? trim($_POST['withdraw_reason']) : '';
            
            if (empty($password)) {
                throw new Exception('비밀번호를 입력해주세요.');
            }
            
            if (!password_verify($password, $user['password'])) {
                throw new Exception('비밀번호가 일치하지 않습니다.');
            }
            
            if (empty($withdrawReason)) {
                throw new Exception('탈퇴 사유를 선택해주세요.');
            }
            
            // 탈퇴 처리 시작 (트랜잭션)
            $pdo->beginTransaction();
            
            try {
                // 진행 중인 예약이 있다면 자동 취소 처리
                $stmt = $pdo->prepare("
                    UPDATE bookings 
                    SET status = 'cancelled', updated_at = NOW() 
                    WHERE user_id = :user_id 
                    AND status IN ('pending', 'confirmed') 
                    AND booking_date >= CURDATE()
                ");
                $stmt->execute(['user_id' => $user['id']]);
                
                // 처리 중인 입출금 요청이 있다면 자동 거절 처리
                $stmt = $pdo->prepare("
                    UPDATE payment_requests 
                    SET status = 'rejected', admin_note = '회원탈퇴로 인한 자동 거절', process_date = NOW() 
                    WHERE user_id = :user_id 
                    AND status = 'pending'
                ");
                $stmt->execute(['user_id' => $user['id']]);
                
                // 회원 정보 비활성화 (완전 삭제 대신 비활성화)
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET 
                        status = 'withdrawn',
                        username = CONCAT('withdrawn_', id, '_', username),
                        email = CONCAT('withdrawn_', id, '_', email),
                        phone = NULL,
                        address = NULL,
                        point = 0,
                        withdraw_date = NOW(),
                        withdraw_reason = :withdraw_reason,
                        updated_at = NOW()
                    WHERE id = :user_id
                ");
                $stmt->execute([
                    'withdraw_reason' => $withdrawReason,
                    'user_id' => $user['id']
                ]);
                
                // 포인트가 있었다면 차감 기록 남기기
                if ($user['point'] > 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO point_transactions 
                        (user_id, amount, type, description, balance, created_at) 
                        VALUES 
                        (:user_id, :amount, 'withdrawal', '회원탈퇴로 인한 포인트 소멸', 0, NOW())
                    ");
                    $stmt->execute([
                        'user_id' => $user['id'],
                        'amount' => -$user['point']
                    ]);
                }
                
                // 리뷰 상태 변경 (비공개 처리)
                $stmt = $pdo->prepare("
                    UPDATE reviews 
                    SET status = 'withdrawn', updated_at = NOW() 
                    WHERE user_id = :user_id
                ");
                $stmt->execute(['user_id' => $user['id']]);
                
                // 예약 정보는 관리 목적으로 유지 (user_id로 연결되어 있으므로 별도 마스킹 불필요)
                
                $pdo->commit();
                
                // 세션 삭제
                session_destroy();
                
                // 탈퇴 완료 메시지와 함께 메인 페이지로 리디렉션
                setFlashMessage('success', '회원탈퇴가 완료되었습니다. 그동안 이용해주셔서 감사합니다.');
                redirect('index.php');
                
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            
        } catch (Exception $e) {
            setFlashMessage('error', $e->getMessage());
        }
    }
    
    // 프로필 수정 처리 (기존 코드)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['action']) || $_POST['action'] !== 'withdraw')) {
        try {
            // CSRF 토큰 검증
            if (!verifyCSRFToken($_POST['csrf_token'])) {
                throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
            }
            
            // 입력값 검증
            $name = isset($_POST['name']) ? trim($_POST['name']) : '';
            $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
            $address = isset($_POST['address']) ? trim($_POST['address']) : '';
            
            if (empty($name)) {
                throw new Exception('이름을 입력해주세요.');
            }
            
            // 현재 비밀번호 확인 (비밀번호 변경 시)
            $currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
            $newPassword = isset($_POST['new_password']) ? $_POST['new_password'] : '';
            $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
            
            // 비밀번호 변경 요청 확인
            $changePassword = false;
            
            if (!empty($newPassword) || !empty($confirmPassword)) {
                $changePassword = true;
                
                if (empty($currentPassword)) {
                    throw new Exception('현재 비밀번호를 입력해주세요.');
                }
                
                if (empty($newPassword)) {
                    throw new Exception('새 비밀번호를 입력해주세요.');
                }
                
                if (strlen($newPassword) < 6) {
                    throw new Exception('비밀번호는 최소 6자 이상이어야 합니다.');
                }
                
                if ($newPassword !== $confirmPassword) {
                    throw new Exception('새 비밀번호와 확인 비밀번호가 일치하지 않습니다.');
                }
                
                // 현재 비밀번호 확인
                if (!password_verify($currentPassword, $user['password'])) {
                    throw new Exception('현재 비밀번호가 일치하지 않습니다.');
                }
            }
            
            // 데이터베이스 업데이트
            $updateFields = [];
            $updateParams = [];
            
            // 기본 정보 업데이트
            $updateFields[] = "name = :name";
            $updateParams['name'] = $name;
            
            $updateFields[] = "phone = :phone";
            $updateParams['phone'] = $phone;
            
            $updateFields[] = "address = :address";
            $updateParams['address'] = $address;
            
            $updateFields[] = "updated_at = :updated_at";
            $updateParams['updated_at'] = date('Y-m-d H:i:s');
            
            // 비밀번호 변경이 필요한 경우
            if ($changePassword) {
                $updateFields[] = "password = :password";
                $updateParams['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
            
            $updateParams['id'] = $user['id'];
            
            $updateSql = "
                UPDATE users
                SET " . implode(', ', $updateFields) . "
                WHERE id = :id
            ";
            
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute($updateParams);
            
            setFlashMessage('success', '프로필 정보가 업데이트되었습니다.');
            
            // 세션 사용자 정보 업데이트
            $user = getUserById($user['id']);
            $_SESSION['user'] = $user;
            
            redirect('mypage.php?tab=profile');
        } catch (Exception $e) {
            setFlashMessage('error', $e->getMessage());
        }
    }
    break;
	case 'payment':
		// 입출금 요청 처리
		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			try {
				// CSRF 토큰 검증
				if (!verifyCSRFToken($_POST['csrf_token'])) {
					throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
				}
				
				$type = isset($_POST['type']) ? $_POST['type'] : '';
				$amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 0;
				
				if (!in_array($type, ['deposit', 'withdrawal'])) {
					throw new Exception('올바르지 않은 요청 유형입니다.');
				}
				
				// 금액 검증
				if ($type === 'deposit') {
					$minAmount = (int)getSetting('MIN_DEPOSIT_AMOUNT', '1000');
					if ($amount < $minAmount) {
						throw new Exception('최소 충전 금액은 ' . number_format($minAmount) . 'P입니다.');
					}
				} else {
					$minAmount = (int)getSetting('MIN_WITHDRAWAL_AMOUNT', '1000');
					$maxAmount = (int)getSetting('MAX_WITHDRAWAL_AMOUNT', '1000000');
					
					if ($amount < $minAmount) {
						throw new Exception('최소 출금 금액은 ' . number_format($minAmount) . 'P입니다.');
					}
					
					if ($amount > $maxAmount) {
						throw new Exception('최대 출금 금액은 ' . number_format($maxAmount) . 'P입니다.');
					}
					
					// 현재 사용자 정보 다시 조회 (최신 포인트 확인)
					$user = getUserById($user['id']);
					
					if ($amount > $user['point']) {
						throw new Exception('출금 요청 금액이 현재 포인트 잔액보다 큽니다.');
					}
					
					// 진행 중인 출금 요청 확인
					$pendingCheckSql = "
						SELECT SUM(amount) as pending_amount
						FROM payment_requests
						WHERE user_id = :user_id 
						AND type = 'withdrawal' 
						AND status = 'pending'
					";
					
					$pendingStmt = $pdo->prepare($pendingCheckSql);
					$pendingStmt->execute(['user_id' => $user['id']]);
					$pendingAmount = (int)$pendingStmt->fetchColumn();
					
					// 실제 사용 가능한 포인트 = 현재 포인트 - 대기 중인 출금 금액
					$availablePoint = $user['point'] - $pendingAmount;
					
					if ($amount > $availablePoint) {
						throw new Exception('출금 가능한 포인트가 부족합니다. (사용 가능: ' . number_format($availablePoint) . 'P)');
					}
				}
				
				// 은행 정보 (출금 요청 시)
				$bankName = '';
				$accountNumber = '';
				$accountHolder = '';
				
				if ($type === 'withdrawal') {
					$bankName = isset($_POST['bank_name']) ? trim($_POST['bank_name']) : '';
					$accountNumber = isset($_POST['account_number']) ? trim($_POST['account_number']) : '';
					$accountHolder = isset($_POST['account_holder']) ? trim($_POST['account_holder']) : '';
					
					if (empty($bankName) || empty($accountNumber) || empty($accountHolder)) {
						throw new Exception('은행 정보를 모두 입력해주세요.');
					}
				}
				
				// 트랜잭션 시작
				$pdo->beginTransaction();
				
				try {
					// 요청 등록
					$insertSql = "
						INSERT INTO payment_requests
						(user_id, amount, type, status, bank_name, account_number, account_holder, request_date)
						VALUES
						(:user_id, :amount, :type, 'pending', :bank_name, :account_number, :account_holder, NOW())
					";
					
					$insertStmt = $pdo->prepare($insertSql);
					$insertStmt->execute([
						'user_id' => $user['id'],
						'amount' => $amount,
						'type' => $type,
						'bank_name' => $bankName,
						'account_number' => $accountNumber,
						'account_holder' => $accountHolder
					]);
					
					$requestId = $pdo->lastInsertId();
					
					// 출금 요청인 경우 즉시 포인트 차감
					if ($type === 'withdrawal') {
						// 포인트 차감
						$updatePointSql = "
							UPDATE users 
							SET point = point - :amount, 
								updated_at = NOW() 
							WHERE id = :user_id
						";
						
						$updatePointStmt = $pdo->prepare($updatePointSql);
						$updatePointStmt->execute([
							'amount' => $amount,
							'user_id' => $user['id']
						]);
						
						// 포인트 거래 내역 기록
						$newBalance = $user['point'] - $amount;
						
						$pointTransactionSql = "
							INSERT INTO point_transactions 
							(user_id, amount, balance, type, reference_id, description, created_at)
							VALUES 
							(:user_id, :amount, :balance, 'withdrawal', :reference_id, :description, NOW())
						";
						
						$pointStmt = $pdo->prepare($pointTransactionSql);
						$pointStmt->execute([
							'user_id' => $user['id'],
							'amount' => -$amount, // 음수로 기록
							'balance' => $newBalance,
							'reference_id' => $requestId,
							'description' => '포인트 출금 신청'
						]);
						
						// 세션의 사용자 정보 업데이트
						$_SESSION['user']['point'] = $newBalance;
					}
					
					$pdo->commit();
					
					setFlashMessage('success', ($type === 'deposit' ? '입금' : '출금') . ' 요청이 등록되었습니다. 관리자 승인 후 처리됩니다.');
					redirect('mypage.php?tab=payment');
					
				} catch (Exception $e) {
					$pdo->rollBack();
					throw $e;
				}
				
			} catch (Exception $e) {
				setFlashMessage('error', $e->getMessage());
			}
		}
		
		// 입출금 요청 내역 조회
		$paymentSql = "
			SELECT *
			FROM payment_requests
			WHERE user_id = :user_id
			ORDER BY request_date DESC
			LIMIT :limit OFFSET :offset
		";
		
		$paymentStmt = $pdo->prepare($paymentSql);
		$paymentStmt->bindValue(':user_id', $user['id']);
		$paymentStmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
		$paymentStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
		$paymentStmt->execute();
		
		$payments = $paymentStmt->fetchAll();
		
		// 총 개수 조회
		$countSql = "
			SELECT COUNT(*) 
			FROM payment_requests
			WHERE user_id = :user_id
		";
		
		$countStmt = $pdo->prepare($countSql);
		$countStmt->bindValue(':user_id', $user['id']);
		$countStmt->execute();
		$totalItems = $countStmt->fetchColumn();
		$totalPages = ceil($totalItems / $itemsPerPage);
		break;
    // 입출금 요청 처리
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            // CSRF 토큰 검증
            if (!verifyCSRFToken($_POST['csrf_token'])) {
                throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
            }
            
			$type = isset($_POST['type']) ? $_POST['type'] : '';
            $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 0;
            
            if (!in_array($type, ['deposit', 'withdrawal'])) {
                throw new Exception('올바르지 않은 요청 유형입니다.');
            }
            
            // 금액 검증
            if ($type === 'deposit') {
                $minAmount = (int)getSetting('MIN_DEPOSIT_AMOUNT', '1000');
                if ($amount < $minAmount) {
                    throw new Exception('최소 충전 금액은 ' . number_format($minAmount) . 'P입니다.');
                }
            } else {
                $minAmount = (int)getSetting('MIN_WITHDRAWAL_AMOUNT', '1000');
                $maxAmount = (int)getSetting('MAX_WITHDRAWAL_AMOUNT', '1000000');
                
                if ($amount < $minAmount) {
                    throw new Exception('최소 출금 금액은 ' . number_format($minAmount) . 'P입니다.');
                }
                
                if ($amount > $maxAmount) {
                    throw new Exception('최대 출금 금액은 ' . number_format($maxAmount) . 'P입니다.');
                }
                
                if ($amount > $user['point']) {
                    throw new Exception('출금 요청 금액이 현재 포인트 잔액보다 큽니다.');
                }
            }
            
            // 은행 정보 (출금 요청 시)
            $bankName = '';
            $accountNumber = '';
            $accountHolder = '';
            
            if ($type === 'withdrawal') {
                $bankName = isset($_POST['bank_name']) ? trim($_POST['bank_name']) : '';
                $accountNumber = isset($_POST['account_number']) ? trim($_POST['account_number']) : '';
                $accountHolder = isset($_POST['account_holder']) ? trim($_POST['account_holder']) : '';
                
                if (empty($bankName) || empty($accountNumber) || empty($accountHolder)) {
                    throw new Exception('은행 정보를 모두 입력해주세요.');
                }
            }
            
            // 요청 등록
            $insertSql = "
                INSERT INTO payment_requests
                (user_id, amount, type, status, bank_name, account_number, account_holder, request_date)
                VALUES
                (:user_id, :amount, :type, 'pending', :bank_name, :account_number, :account_holder, NOW())
            ";
            
            $insertStmt = $pdo->prepare($insertSql);
            $insertStmt->execute([
                'user_id' => $user['id'],
                'amount' => $amount,
                'type' => $type,
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'account_holder' => $accountHolder
            ]);
            
            setFlashMessage('success', ($type === 'deposit' ? '입금' : '출금') . ' 요청이 등록되었습니다. 관리자 승인 후 처리됩니다.');
            redirect('mypage.php?tab=payment');
        } catch (Exception $e) {
            setFlashMessage('error', $e->getMessage());
        }
    }
    
    // 입출금 요청 내역 조회
    $paymentSql = "
        SELECT *
        FROM payment_requests
        WHERE user_id = :user_id
        ORDER BY request_date DESC
        LIMIT :limit OFFSET :offset
    ";
    
    $paymentStmt = $pdo->prepare($paymentSql);
    $paymentStmt->bindValue(':user_id', $user['id']);
    $paymentStmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
    $paymentStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $paymentStmt->execute();
    
    $payments = $paymentStmt->fetchAll();
    
    // 총 개수 조회
    $countSql = "
        SELECT COUNT(*) 
        FROM payment_requests
        WHERE user_id = :user_id
    ";
    
    $countStmt = $pdo->prepare($countSql);
    $countStmt->bindValue(':user_id', $user['id']);
    $countStmt->execute();
    $totalItems = $countStmt->fetchColumn();
    $totalPages = ceil($totalItems / $itemsPerPage);
    break;
	case 'security':
		// 보안 질문 업데이트 처리
		if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_security'])) {
			try {
				// CSRF 토큰 검증
				if (!verifyCSRFToken($_POST['csrf_token'])) {
					throw new Exception('보안 토큰이 올바르지 않습니다. 페이지를 새로고침한 후 다시 시도하세요.');
				}
				
				$currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
				$securityQuestion = isset($_POST['security_question']) ? trim($_POST['security_question']) : '';
				$securityAnswer = isset($_POST['security_answer']) ? trim($_POST['security_answer']) : '';
				
				if (empty($currentPassword)) {
					throw new Exception('현재 비밀번호를 입력해주세요.');
				}
				
				if (empty($securityQuestion)) {
					throw new Exception('보안 질문을 선택해주세요.');
				}
				
				if (empty($securityAnswer)) {
					throw new Exception('보안 답변을 입력해주세요.');
				}
				
				// 보안 질문 업데이트
				$result = updateSecurityQuestion($user['id'], $securityQuestion, $securityAnswer, $currentPassword);
				
				if ($result['success']) {
					setFlashMessage('success', $result['message']);
					// 세션 사용자 정보 업데이트
					$user = getUserById($user['id']);
					$_SESSION['user'] = $user;
				} else {
					throw new Exception($result['message']);
				}
				
				redirect('mypage.php?tab=security');
				
			} catch (Exception $e) {
				setFlashMessage('error', $e->getMessage());
			}
		}
	break;
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>마이페이지 - 여행사 웹사이트</title>
    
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
        .nav-tabs .nav-link {
            color: #495057;
        }
        .nav-tabs .nav-link.active {
            font-weight: bold;
            color: #198754;
            border-bottom: 2px solid #198754;
        }
        .info-card {
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .amount-positive {
            color: #198754;
            font-weight: bold;
        }
        .amount-negative {
            color: #dc3545;
            font-weight: bold;
        }
        .booking-card {
            transition: transform 0.2s;
        }
        .booking-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        .nav-tabs .nav-link:not(.active):hover {
            background-color: rgba(25, 135, 84, 0.1);
        }
    </style>
</head>
<body>
    <?php include(__DIR__ . '/templates/header.php'); ?>
    
    <div class="container my-5">
        <div class="row">
            <!-- 사이드바/프로필 카드 -->
            <div class="col-lg-3 mb-4">
                <div class="card info-card mb-4">
                    <div class="card-body text-center">
                        <div class="display-1 mb-3">
                            <i class="bi bi-person-circle text-primary"></i>
                        </div>
                        <h5 class="card-title"><?php echo h($user['name']); ?></h5>
                        <p class="card-text text-muted"><?php echo h($user['email']); ?></p>
                        <div class="d-flex justify-content-center align-items-center mb-3">
                            <i class="bi bi-coin text-warning me-2"></i>
                            <h4 class="mb-0"><?php echo number_format($user['point']); ?> P</h4>
                        </div>
                    </div>
                </div>

				<div class="list-group mb-4">
					<a href="?tab=bookings" class="list-group-item list-group-item-action <?php echo $currentTab === 'bookings' ? 'active' : ''; ?>">
						<i class="bi bi-calendar-check me-2"></i> 예약 내역
					</a>
					<a href="?tab=reviews" class="list-group-item list-group-item-action <?php echo $currentTab === 'reviews' ? 'active' : ''; ?>">
						<i class="bi bi-star me-2"></i> 리뷰 관리
					</a>
					<a href="?tab=points" class="list-group-item list-group-item-action <?php echo $currentTab === 'points' ? 'active' : ''; ?>">
						<i class="bi bi-cash-stack me-2"></i> 포인트 내역
					</a>
					<a href="?tab=payment" class="list-group-item list-group-item-action <?php echo $currentTab === 'payment' ? 'active' : ''; ?>">
						<i class="bi bi-wallet2 me-2"></i> 포인트 충전/출금
					</a>
					<a href="?tab=profile" class="list-group-item list-group-item-action <?php echo $currentTab === 'profile' ? 'active' : ''; ?>">
						<i class="bi bi-gear me-2"></i> 프로필 관리
					</a>
					<a href="?tab=security" class="list-group-item list-group-item-action <?php echo $currentTab === 'security' ? 'active' : ''; ?>">
						<i class="bi bi-shield-lock me-2"></i> 보안 설정
					</a>
				</div>
                
                <div class="d-grid gap-2">
                    <a href="index.php" class="btn btn-outline-primary">
                        <i class="bi bi-house-door"></i> 메인으로
                    </a>
                    <a href="logout.php" class="btn btn-outline-danger">
                        <i class="bi bi-box-arrow-right"></i> 로그아웃
                    </a>
                </div>
            </div>
			
			<!-- 메인 콘텐츠 -->
            <div class="col-lg-9">
                <!-- 플래시 메시지 표시 -->
                <?php displayFlashMessage(); ?>
                
                <!-- 각 탭별 콘텐츠 -->
                <?php if ($currentTab === 'bookings'): ?>
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="bi bi-calendar-check text-primary me-2"></i>
                                예약 내역
                            </h5>
                            
                            <!-- 필터링 -->
                            <div class="btn-group">
                                <a href="?tab=bookings" class="btn btn-sm <?php echo empty($status) ? 'btn-primary' : 'btn-outline-primary'; ?>">전체</a>
                                <a href="?tab=bookings&status=pending" class="btn btn-sm <?php echo $status === 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>">대기</a>
                                <a href="?tab=bookings&status=confirmed" class="btn btn-sm <?php echo $status === 'confirmed' ? 'btn-success' : 'btn-outline-success'; ?>">확정</a>
                                <a href="?tab=bookings&status=completed" class="btn btn-sm <?php echo $status === 'completed' ? 'btn-info' : 'btn-outline-info'; ?>">완료</a>
                                <a href="?tab=bookings&status=cancelled" class="btn btn-sm <?php echo $status === 'cancelled' ? 'btn-danger' : 'btn-outline-danger'; ?>">취소</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($bookings)): ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    예약 내역이 없습니다.
                                </div>
                                <div class="text-center">
                                    <a href="index.php" class="btn btn-primary">여행 상품 둘러보기</a>
                                </div>
                            <?php else: ?>
                                <div class="row row-cols-1 row-cols-md-2 g-4">
                                    <?php foreach ($bookings as $booking): ?>
                                        <div class="col">
                                            <div class="card booking-card h-100">
                                                <div class="row g-0">
                                                    <div class="col-md-4">
                                                        <img src="<?php echo h($booking['tour_image']); ?>" class="img-fluid rounded-start h-100" alt="<?php echo h($booking['tour_title']); ?>" style="object-fit: cover;">
                                                    </div>
                                                    <div class="col-md-8">
                                                        <div class="card-body">
                                                            <div class="d-flex justify-content-between align-items-start">
                                                                <h5 class="card-title"><?php echo h($booking['tour_title']); ?></h5>
                                                                <?php
                                                                $statusBadge = '';
                                                                switch ($booking['status']) {
                                                                    case 'pending':
                                                                        $statusBadge = '<span class="badge bg-warning">대기</span>';
                                                                        break;
                                                                    case 'confirmed':
                                                                        $statusBadge = '<span class="badge bg-success">확정</span>';
                                                                        break;
                                                                    case 'completed':
                                                                        $statusBadge = '<span class="badge bg-info">완료</span>';
                                                                        break;
                                                                    case 'cancelled':
                                                                        $statusBadge = '<span class="badge bg-danger">취소</span>';
                                                                        break;
                                                                }
                                                                echo $statusBadge;
                                                                ?>
                                                            </div>
                                                            <p class="card-text">
                                                                <small class="text-muted">예약번호: <?php echo h($booking['booking_number']); ?></small>
                                                            </p>
                                                            <p class="card-text">
                                                                <i class="bi bi-calendar me-1"></i> <?php echo date('Y년 m월 d일', strtotime($booking['booking_date'])); ?><br>
                                                                <i class="bi bi-people me-1"></i> <?php echo h($booking['people']); ?>명<br>
                                                                <i class="bi bi-cash me-1"></i> <?php echo number_format($booking['total_price']); ?>원
                                                                <?php if ($booking['used_point'] > 0): ?>
                                                                    <br><i class="bi bi-coin me-1"></i> <?php echo number_format($booking['used_point']); ?>P 사용
                                                                <?php endif; ?>
                                                            </p>
                                                            <div class="d-flex justify-content-between align-items-center">
                                                                <small class="text-muted"><?php echo date('Y-m-d H:i', strtotime($booking['created_at'])); ?></small>
                                                                <a href="booking_detail.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-outline-primary">상세보기</a>
                                                            </div>
                                                        </div>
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
                                                    <a class="page-link" href="?tab=bookings&page=1<?php echo !empty($status) ? "&status={$status}" : ""; ?>" aria-label="처음">
                                                        <span aria-hidden="true">&laquo;&laquo;</span>
                                                    </a>
                                                </li>
                                                <li class="page-item">
                                                    <a class="page-link" href="?tab=bookings&page=<?php echo $page - 1; ?><?php echo !empty($status) ? "&status={$status}" : ""; ?>" aria-label="이전">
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
                                                    <a class="page-link" href="?tab=bookings&page=<?php echo $i; ?><?php echo !empty($status) ? "&status={$status}" : ""; ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $totalPages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?tab=bookings&page=<?php echo $page + 1; ?><?php echo !empty($status) ? "&status={$status}" : ""; ?>" aria-label="다음">
                                                        <span aria-hidden="true">&raquo;</span>
                                                    </a>
                                                </li>
                                                <li class="page-item">
                                                    <a class="page-link" href="?tab=bookings&page=<?php echo $totalPages; ?><?php echo !empty($status) ? "&status={$status}" : ""; ?>" aria-label="마지막">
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
                
                <?php elseif ($currentTab === 'reviews'): ?>
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="bi bi-star text-primary me-2"></i>
                                리뷰 관리
                            </h5>
                            
                            <!-- 필터링 -->
                            <div class="btn-group">
                                <a href="?tab=reviews" class="btn btn-sm <?php echo empty($status) ? 'btn-primary' : 'btn-outline-primary'; ?>">전체</a>
                                <a href="?tab=reviews&status=pending" class="btn btn-sm <?php echo $status === 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>">대기</a>
                                <a href="?tab=reviews&status=approved" class="btn btn-sm <?php echo $status === 'approved' ? 'btn-success' : 'btn-outline-success'; ?>">승인</a>
                                <a href="?tab=reviews&status=rejected" class="btn btn-sm <?php echo $status === 'rejected' ? 'btn-danger' : 'btn-outline-danger'; ?>">거부</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($reviews)): ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    작성한 리뷰가 없습니다.
                                </div>
                            <?php else: ?>
                                <div class="row row-cols-1 row-cols-md-2 g-4">
                                    <?php foreach ($reviews as $review): ?>
                                        <div class="col">
                                            <div class="card booking-card h-100">
                                                <div class="row g-0">
                                                    <div class="col-md-4">
                                                        <img src="<?php echo h($review['tour_image']); ?>" class="img-fluid rounded-start h-100" alt="<?php echo h($review['tour_title']); ?>" style="object-fit: cover;">
                                                    </div>
                                                    <div class="col-md-8">
                                                        <div class="card-body">
                                                            <div class="d-flex justify-content-between align-items-start">
                                                                <h5 class="card-title"><?php echo h($review['tour_title']); ?></h5>
                                                                <?php
                                                                $statusBadge = '';
                                                                switch ($review['status']) {
                                                                    case 'pending':
                                                                        $statusBadge = '<span class="badge bg-warning">대기</span>';
                                                                        break;
                                                                    case 'approved':
                                                                        $statusBadge = '<span class="badge bg-success">승인</span>';
                                                                        break;
                                                                    case 'rejected':
                                                                        $statusBadge = '<span class="badge bg-danger">거부</span>';
                                                                        break;
                                                                }
                                                                echo $statusBadge;
                                                                ?>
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
                                                            <p class="card-text">
                                                                <?php echo h(mb_substr($review['content'], 0, 50)) . (mb_strlen($review['content']) > 50 ? '...' : ''); ?>
                                                            </p>
                                                            <div class="d-flex justify-content-between align-items-center">
                                                                <small class="text-muted"><?php echo date('Y-m-d', strtotime($review['created_at'])); ?></small>
                                                                <div>
                                                                    <?php if ($review['status'] === 'pending' || $review['status'] === 'rejected'): ?>
                                                                        <a href="review_edit.php?id=<?php echo $review['id']; ?>" class="btn btn-sm btn-outline-primary">수정</a>
                                                                    <?php endif; ?>
                                                                    <a href="tour.php?id=<?php echo $review['tour_id']; ?>#reviews" class="btn btn-sm btn-outline-secondary">상품보기</a>
                                                                </div>
                                                            </div>
                                                            <?php if ($review['status'] === 'rejected' && !empty($review['admin_note'])): ?>
                                                                <div class="mt-2 alert alert-danger py-1 px-2">
                                                                    <small><?php echo h($review['admin_note']); ?></small>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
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
                                                    <a class="page-link" href="?tab=reviews&page=1<?php echo !empty($status) ? "&status={$status}" : ""; ?>" aria-label="처음">
                                                        <span aria-hidden="true">&laquo;&laquo;</span>
                                                    </a>
                                                </li>
                                                <li class="page-item">
                                                    <a class="page-link" href="?tab=reviews&page=<?php echo $page - 1; ?><?php echo !empty($status) ? "&status={$status}" : ""; ?>" aria-label="이전">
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
                                                    <a class="page-link" href="?tab=reviews&page=<?php echo $i; ?><?php echo !empty($status) ? "&status={$status}" : ""; ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $totalPages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?tab=reviews&page=<?php echo $page + 1; ?><?php echo !empty($status) ? "&status={$status}" : ""; ?>" aria-label="다음">
                                                        <span aria-hidden="true">&raquo;</span>
                                                    </a>
                                                </li>
                                                <li class="page-item">
                                                    <a class="page-link" href="?tab=reviews&page=<?php echo $totalPages; ?><?php echo !empty($status) ? "&status={$status}" : ""; ?>" aria-label="마지막">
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
					
<?php elseif ($currentTab === 'points'): ?>
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="bi bi-cash-stack text-primary me-2"></i>
                                포인트 내역
                            </h5>
                            
                            <!-- 필터링 -->
                            <div class="btn-group flex-wrap">
                                <a href="?tab=points" class="btn btn-sm <?php echo empty($type) ? 'btn-primary' : 'btn-outline-primary'; ?>">전체</a>
                                <a href="?tab=points&type=booking" class="btn btn-sm <?php echo $type === 'booking' ? 'btn-info' : 'btn-outline-info'; ?>">예약</a>
                                <a href="?tab=points&type=review" class="btn btn-sm <?php echo $type === 'review' ? 'btn-success' : 'btn-outline-success'; ?>">리뷰</a>
                                <a href="?tab=points&type=deposit" class="btn btn-sm <?php echo $type === 'deposit' ? 'btn-success' : 'btn-outline-success'; ?>">입금</a>
                                <a href="?tab=points&type=withdrawal" class="btn btn-sm <?php echo $type === 'withdrawal' ? 'btn-danger' : 'btn-outline-danger'; ?>">출금</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($points)): ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    포인트 내역이 없습니다.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>날짜</th>
                                                <th>내용</th>
                                                <th>유형</th>
                                                <th>금액</th>
                                                <th>잔액</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($points as $point): ?>
                                                <tr>
                                                    <td><?php echo date('Y-m-d H:i', strtotime($point['created_at'])); ?></td>
                                                    <td><?php echo h($point['description']); ?></td>
                                                    <td>
                                                        <?php
                                                        $typeBadge = '';
                                                        switch ($point['type']) {
                                                            case 'booking':
                                                                $typeBadge = '<span class="badge bg-info">예약</span>';
                                                                break;
                                                            case 'review':
                                                                $typeBadge = '<span class="badge bg-success">리뷰</span>';
                                                                break;
                                                            case 'admin':
                                                                $typeBadge = '<span class="badge bg-dark">관리자</span>';
                                                                break;
                                                            case 'signup':
                                                                $typeBadge = '<span class="badge bg-primary">가입</span>';
                                                                break;
                                                            case 'deposit':
                                                                $typeBadge = '<span class="badge bg-success">입금</span>';
                                                                break;
                                                            case 'withdrawal':
                                                                $typeBadge = '<span class="badge bg-danger">출금</span>';
                                                                break;
                                                            default:
                                                                $typeBadge = '<span class="badge bg-secondary">' . h($point['type']) . '</span>';
                                                                break;
                                                        }
                                                        echo $typeBadge;
                                                        ?>
                                                    </td>
                                                    <td class="<?php echo $point['amount'] > 0 ? 'amount-positive' : 'amount-negative'; ?>">
                                                        <?php echo ($point['amount'] > 0 ? '+' : '') . number_format($point['amount']); ?> P
                                                    </td>
                                                    <td><?php echo number_format($point['balance']); ?> P</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- 페이지네이션 -->
                                <?php if ($totalPages > 1): ?>
                                    <nav class="mt-4" aria-label="페이지 네비게이션">
                                        <ul class="pagination justify-content-center">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?tab=points&page=1<?php echo !empty($type) ? "&type={$type}" : ""; ?>" aria-label="처음">
                                                        <span aria-hidden="true">&laquo;&laquo;</span>
                                                    </a>
                                                </li>
                                                <li class="page-item">
                                                    <a class="page-link" href="?tab=points&page=<?php echo $page - 1; ?><?php echo !empty($type) ? "&type={$type}" : ""; ?>" aria-label="이전">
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
                                                    <a class="page-link" href="?tab=points&page=<?php echo $i; ?><?php echo !empty($type) ? "&type={$type}" : ""; ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $totalPages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?tab=points&page=<?php echo $page + 1; ?><?php echo !empty($type) ? "&type={$type}" : ""; ?>" aria-label="다음">
                                                        <span aria-hidden="true">&raquo;</span>
                                                    </a>
                                                </li>
                                                <li class="page-item">
                                                    <a class="page-link" href="?tab=points&page=<?php echo $totalPages; ?><?php echo !empty($type) ? "&type={$type}" : ""; ?>" aria-label="마지막">
                                                        <span aria-hidden="true">&raquo;&raquo;</span>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <!-- 최근 입출금 요청 내역 -->
                            <?php if (!empty($recentPayments)): ?>
                                <h5 class="mt-4 mb-3">최근 입출금 요청</h5>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead>
                                            <tr>
                                                <th>요청일</th>
                                                <th>유형</th>
                                                <th>금액</th>
                                                <th>상태</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentPayments as $payment): ?>
                                                <tr>
                                                    <td><?php echo date('Y-m-d', strtotime($payment['request_date'])); ?></td>
                                                    <td>
                                                        <?php
                                                        if ($payment['type'] === 'deposit') {
                                                            echo '<span class="badge bg-success">입금</span>';
                                                        } else {
                                                            echo '<span class="badge bg-danger">출금</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td><?php echo number_format($payment['amount']); ?> P</td>
                                                    <td>
                                                        <?php
                                                        $statusBadge = '';
                                                        switch ($payment['status']) {
                                                            case 'pending':
                                                                $statusBadge = '<span class="badge bg-warning">대기</span>';
                                                                break;
                                                            case 'completed':
                                                                $statusBadge = '<span class="badge bg-success">완료</span>';
                                                                break;
                                                            case 'rejected':
                                                                $statusBadge = '<span class="badge bg-danger">거부</span>';
                                                                break;
                                                        }
                                                        echo $statusBadge;
                                                        ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-end">
                                    <a href="?tab=payment" class="btn btn-sm btn-outline-primary">모든 입출금 요청 보기</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                
                <?php elseif ($currentTab === 'profile'): ?>
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="bi bi-gear text-primary me-2"></i>
                                프로필 관리
                            </h5>
                        </div>
                        <div class="card-body">
                            <form action="?tab=profile" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                
                                <h5 class="mb-3">기본 정보</h5>
                                <div class="mb-3">
                                    <label for="username" class="form-label">아이디</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-person text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="username" value="<?php echo h($user['username']); ?>" readonly>
                                    </div>
                                    <div class="form-text">아이디는 변경할 수 없습니다.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">이메일</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-envelope text-primary"></i>
                                        </span>
                                        <input type="email" class="form-control border-start-0" id="email" value="<?php echo h($user['email']); ?>" readonly>
                                    </div>
                                    <div class="form-text">이메일은 변경할 수 없습니다.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="name" class="form-label">이름</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-person-badge text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="name" name="name" value="<?php echo h($user['name']); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="phone" class="form-label">연락처</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-telephone text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="phone" name="phone" value="<?php echo h($user['phone']); ?>">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="address" class="form-label">주소</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-house text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="address" name="address" value="<?php echo h($user['address']); ?>">
                                    </div>
                                </div>
                                
                                <hr class="my-4">
                                
                                <h5 class="mb-3">비밀번호 변경</h5>
                                <p class="text-muted small mb-3">비밀번호를 변경하지 않으려면 아래 항목을 비워두세요.</p>
                                
                                <div class="mb-3">
                                    <label for="current_password" class="form-label">현재 비밀번호</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-lock text-primary"></i>
                                        </span>
                                        <input type="password" class="form-control border-start-0" id="current_password" name="current_password">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">새 비밀번호</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-lock-fill text-primary"></i>
                                        </span>
                                        <input type="password" class="form-control border-start-0" id="new_password" name="new_password">
                                    </div>
                                    <div class="form-text">비밀번호는 6자 이상이어야 합니다.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">새 비밀번호 확인</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-lock-fill text-primary"></i>
                                        </span>
                                        <input type="password" class="form-control border-start-0" id="confirm_password" name="confirm_password">
                                    </div>
                                </div>
                                
                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-lg me-2"></i>프로필 정보 저장
                                    </button>
                                </div>
                            </form>
                            
                            <!-- 회원탈퇴 섹션 -->
                            <hr class="my-5">
                            <div class="alert alert-warning">
                                <h5 class="alert-heading"><i class="bi bi-exclamation-triangle me-2"></i>회원탈퇴</h5>
                                <p class="mb-0">탈퇴 시 모든 개인정보가 삭제되며, 보유 포인트는 소멸됩니다. 진행 중인 예약은 자동으로 취소되고, 입출금 요청은 거절 처리됩니다.</p>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card border-danger">
                                        <div class="card-header bg-danger text-white">
                                            <i class="bi bi-person-x me-2"></i>탈퇴 시 처리사항
                                        </div>
                                        <div class="card-body">
                                            <ul class="mb-0">
                                                <li>보유 포인트: <span class="fw-bold text-warning"><?php echo number_format($user['point']); ?>P</span> → 소멸</li>
                                                <li>진행 중인 예약 → 자동 취소</li>
                                                <li>처리 중인 입출금 요청 → 자동 거절</li>
                                                <li>작성한 리뷰 → 비공개 처리</li>
                                                <li>개인정보 → 즉시 삭제</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-outline-danger w-100 h-100" data-bs-toggle="modal" data-bs-target="#withdrawModal">
                                        <i class="bi bi-person-x display-6 d-block mb-2"></i>
                                        <h5>회원탈퇴</h5>
                                        <p class="mb-0 small">모든 정보가 삭제됩니다</p>
                                    </button>
                                </div>
                            </div>
                            </div>
                            </form>
                        </div>
                    </div>

    
    <!-- 회원탈퇴 모달 -->
    <div class="modal fade" id="withdrawModal" tabindex="-1" aria-labelledby="withdrawModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="?tab=profile" method="POST" id="withdrawForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="withdraw">
                    
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="withdrawModalLabel">
                            <i class="bi bi-person-x me-2"></i>회원탈퇴
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger">
                            <h6 class="alert-heading"><i class="bi bi-exclamation-triangle me-2"></i>탈퇴 시 처리사항</h6>
                            <ul class="mb-0">
                                <li>모든 개인정보가 즉시 삭제됩니다</li>
                                <li>보유 포인트(<?php echo number_format($user['point']); ?>P)가 소멸됩니다</li>
                                <li>진행 중인 예약이 자동으로 취소됩니다</li>
                                <li>처리 중인 입출금 요청이 자동으로 거절됩니다</li>
                                <li>작성한 리뷰가 비공개 처리됩니다</li>
                                <li>탈퇴 후 같은 아이디로 재가입할 수 없습니다</li>
                                <li>탈퇴 처리는 즉시 완료되며 되돌릴 수 없습니다</li>
                            </ul>
                        </div>
                        
                        <!-- 탈퇴 사유 선택 -->
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-question-circle me-2"></i>탈퇴 사유 <span class="text-danger">*</span></label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="withdraw_reason" id="reason1" value="서비스 불만족" required>
                                <label class="form-check-label" for="reason1">서비스 불만족</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="withdraw_reason" id="reason2" value="이용 빈도 낮음" required>
                                <label class="form-check-label" for="reason2">이용 빈도 낮음</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="withdraw_reason" id="reason3" value="개인정보 보호" required>
                                <label class="form-check-label" for="reason3">개인정보 보호</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="withdraw_reason" id="reason4" value="타 서비스 이용" required>
                                <label class="form-check-label" for="reason4">타 서비스 이용</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="withdraw_reason" id="reason5" value="기타" required>
                                <label class="form-check-label" for="reason5">기타</label>
                            </div>
                        </div>
                        
                        <!-- 비밀번호 확인 -->
                        <div class="mb-3">
                            <label for="withdraw_password" class="form-label"><i class="bi bi-lock me-2"></i>비밀번호 확인 <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-lock text-danger"></i>
                                </span>
                                <input type="password" class="form-control border-start-0" id="withdraw_password" name="password" required placeholder="현재 비밀번호를 입력하세요">
                            </div>
                        </div>
                        
                        <!-- 최종 확인 -->
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="final_confirm" required>
                                <label class="form-check-label fw-bold text-danger" for="final_confirm">
                                    위 내용을 모두 확인했으며, 회원탈퇴에 동의합니다
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg me-2"></i>취소
                        </button>
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-person-x me-2"></i>회원탈퇴
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 탈퇴 폼 제출 시 최종 확인
            document.getElementById('withdrawForm').addEventListener('submit', function(e) {
                if (!confirm('정말로 탈퇴하시겠습니까?\n\n이 작업은 되돌릴 수 없으며, 모든 데이터가 즉시 삭제됩니다.')) {
                    e.preventDefault();
                }
            });
        });
    </script>
					
					<?php elseif ($currentTab === 'payment'): ?>
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="bi bi-wallet2 text-primary me-2"></i>
                                포인트 충전/출금
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="card info-card h-100">
                                        <div class="card-body text-center">
                                            <div class="display-6 mb-3">
                                                <i class="bi bi-coin text-warning"></i>
                                            </div>
                                            <h5 class="card-title">현재 포인트</h5>
                                            <h2 class="mt-3"><?php echo number_format($user['point']); ?> P</h2>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card bg-light h-100">
                                        <div class="card-body">
                                           <h5 class="card-title">포인트 안내</h5>
                                            <ul class="mb-0">
                                                <li>포인트는 여행 상품 예약 시 사용할 수 있습니다.</li>
                                                <li>충전/출금 요청은 관리자 승인 후 처리됩니다.</li>
                                                <li>처리 소요 시간: 영업일 기준 1-2일</li>
                                                <li>최소 충전 금액: <?php echo number_format(getSetting('MIN_DEPOSIT_AMOUNT', '1000')); ?>P</li>
                                                <li>최소 출금 금액: <?php echo number_format(getSetting('MIN_WITHDRAWAL_AMOUNT', '1000')); ?>P</li>
                                                <li>최대 출금 금액(1회): <?php echo number_format(getSetting('MAX_WITHDRAWAL_AMOUNT', '1000000')); ?>P</li>
                                                <li>문의: <?php echo getSetting('COMPANY_EMAIL', 'info@travelplus.co.kr'); ?></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 충전/출금 요청 폼 -->
                            <ul class="nav nav-tabs mb-4" id="paymentTab" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="deposit-tab" data-bs-toggle="tab" data-bs-target="#deposit-content" type="button" role="tab" aria-controls="deposit-content" aria-selected="true">
                                        <i class="bi bi-arrow-down-circle me-1"></i> 포인트 충전
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="withdrawal-tab" data-bs-toggle="tab" data-bs-target="#withdrawal-content" type="button" role="tab" aria-controls="withdrawal-content" aria-selected="false">
                                        <i class="bi bi-arrow-up-circle me-1"></i> 포인트 출금
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history-content" type="button" role="tab" aria-controls="history-content" aria-selected="false">
                                        <i class="bi bi-clock-history me-1"></i> 요청 내역
                                    </button>
                                </li>
                            </ul>
                            
                            <div class="tab-content" id="paymentTabContent">
                                <!-- 충전 요청 폼 -->
                                <div class="tab-pane fade show active" id="deposit-content" role="tabpanel" aria-labelledby="deposit-tab">
                                    <form action="?tab=payment" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <input type="hidden" name="type" value="deposit">
                                        
                                       <div class="mb-3">
                                            <label for="deposit_amount" class="form-label">충전 금액</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="bi bi-coin text-primary"></i>
                                                </span>
                                                <input type="number" class="form-control border-start-0" id="deposit_amount" name="amount" 
                                                       min="<?php echo getSetting('MIN_DEPOSIT_AMOUNT', '1000'); ?>" 
                                                       step="1" required>
                                                <span class="input-group-text">P</span>
                                            </div>
                                            <div class="form-text">최소 충전 금액은 <?php echo number_format(getSetting('MIN_DEPOSIT_AMOUNT', '1000')); ?>P입니다.</div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <p>충전 방법 안내:</p>
                                            <ol>
                                                <li>아래 계좌로 입금 후 충전 요청을 등록해주세요.</li>
                                                <li>입금자명은 반드시 회원 이름(<?php echo h($user['name']); ?>)과 동일해야 합니다.</li>
                                                <li>관리자 확인 후 포인트가 충전됩니다 (영업일 기준 1-2일 소요).</li>
                                            </ol>
                                            
                                            <div class="card bg-light mb-3">
                                                <div class="card-body">
                                                    <h6 class="card-title">입금 계좌 정보</h6>
                                                    <p class="card-text">
                                                        <?php echo getSetting('COMPANY_BANK_NAME', '우리은행'); ?><br>
                                                        <?php echo getSetting('COMPANY_ACCOUNT_NUMBER', '1234-567-890123'); ?><br>
                                                        예금주: <?php echo getSetting('COMPANY_ACCOUNT_HOLDER', '(주)여행플러스'); ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bi bi-check-circle me-2"></i>충전 요청하기
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                
                                <!-- 출금 요청 폼 -->
                                <div class="tab-pane fade" id="withdrawal-content" role="tabpanel" aria-labelledby="withdrawal-tab">
                                    <form action="?tab=payment" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <input type="hidden" name="type" value="withdrawal">
                                        
										<div class="mb-3">
                                            <label for="withdrawal_amount" class="form-label">출금 금액</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="bi bi-coin text-primary"></i>
                                                </span>
                                                <input type="number" class="form-control border-start-0" id="withdrawal_amount" name="amount" 
                                                       min="<?php echo (int)getSetting('MIN_WITHDRAWAL_AMOUNT', '1000'); ?>" 
                                                       step="1"
                                                       max="<?php echo min((int)$user['point'], (int)getSetting('MAX_WITHDRAWAL_AMOUNT', '1000000')); ?>" required>
                                                <span class="input-group-text">P</span>
                                            </div>
                                            <div class="form-text">
                                                최소 <?php echo number_format((int)getSetting('MIN_WITHDRAWAL_AMOUNT', '1000')); ?>P, 
                                                최대 <?php echo number_format((int)getSetting('MAX_WITHDRAWAL_AMOUNT', '1000000')); ?>P까지 출금 가능합니다.
                                                <?php if ((int)$user['point'] < (int)getSetting('MIN_WITHDRAWAL_AMOUNT', '1000')): ?>
                                                    <br><small class="text-warning">현재 보유 포인트: <?php echo number_format($user['point']); ?>P (출금 불가)</small>
                                                <?php else: ?>
                                                    <br><small class="text-info">현재 보유 포인트: <?php echo number_format($user['point']); ?>P</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="bank_name" class="form-label">은행명</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="bi bi-bank text-primary"></i>
                                                </span>
                                                <input type="text" class="form-control border-start-0" id="bank_name" name="bank_name" required>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="account_number" class="form-label">계좌번호</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="bi bi-credit-card text-primary"></i>
                                                </span>
                                                <input type="text" class="form-control border-start-0" id="account_number" name="account_number" required>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="account_holder" class="form-label">예금주</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="bi bi-person text-primary"></i>
                                                </span>
                                                <input type="text" class="form-control border-start-0" id="account_holder" name="account_holder" required>
                                            </div>
                                            <div class="form-text">예금주는 반드시 회원 본인 명의여야 합니다.</div>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bi bi-check-circle me-2"></i>출금 요청하기
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                
                                <!-- 요청 내역 -->
                                <div class="tab-pane fade" id="history-content" role="tabpanel" aria-labelledby="history-tab">
                                    <?php if (empty($payments)): ?>
                                        <div class="alert alert-info">
                                            <i class="bi bi-info-circle me-2"></i>
                                            입출금 요청 내역이 없습니다.
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>요청일</th>
                                                        <th>유형</th>
                                                        <th>금액</th>
                                                        <th>상태</th>
                                                        <th>처리일</th>
                                                        <th>비고</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($payments as $payment): ?>
                                                        <tr>
                                                            <td><?php echo date('Y-m-d', strtotime($payment['request_date'])); ?></td>
                                                            <td>
                                                                <?php
                                                                if ($payment['type'] === 'deposit') {
                                                                    echo '<span class="badge bg-success">입금</span>';
                                                                } else {
                                                                    echo '<span class="badge bg-danger">출금</span>';
                                                                }
                                                                ?>
                                                            </td>
                                                            <td><?php echo number_format($payment['amount']); ?> P</td>
                                                            <td>
                                                                <?php
                                                                $statusBadge = '';
                                                                switch ($payment['status']) {
                                                                    case 'pending':
                                                                        $statusBadge = '<span class="badge bg-warning">대기</span>';
                                                                        break;
                                                                    case 'completed':
                                                                        $statusBadge = '<span class="badge bg-success">완료</span>';
                                                                        break;
                                                                    case 'rejected':
                                                                        $statusBadge = '<span class="badge bg-danger">거부</span>';
                                                                        break;
                                                                }
                                                                echo $statusBadge;
                                                                ?>
                                                            </td>
                                                            <td><?php echo $payment['process_date'] ? date('Y-m-d', strtotime($payment['process_date'])) : '-'; ?></td>
                                                            <td>
                                                                <?php if ($payment['type'] === 'withdrawal'): ?>
                                                                    <?php echo h($payment['bank_name']); ?><br>
                                                                    <?php echo h(mb_substr($payment['account_number'], 0, 4)) . '****'; ?><br>
                                                                    <?php echo h($payment['account_holder']); ?>
                                                                <?php else: ?>
                                                                    -
                                                                <?php endif; ?>
                                                                
                                                                <?php if (!empty($payment['admin_note'])): ?>
                                                                    <div class="mt-1">
                                                                        <small class="text-muted"><?php echo h($payment['admin_note']); ?></small>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <!-- 페이지네이션 -->
                                        <?php if ($totalPages > 1): ?>
                                            <nav class="mt-4" aria-label="페이지 네비게이션">
                                                <ul class="pagination justify-content-center">
                                                    <?php if ($page > 1): ?>
                                                        <li class="page-item">
                                                            <a class="page-link" href="?tab=payment&page=1" aria-label="처음">
                                                                <span aria-hidden="true">&laquo;&laquo;</span>
                                                            </a>
                                                        </li>
                                                        <li class="page-item">
                                                            <a class="page-link" href="?tab=payment&page=<?php echo $page - 1; ?>" aria-label="이전">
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
                                                            <a class="page-link" href="?tab=payment&page=<?php echo $i; ?>">
                                                                <?php echo $i; ?>
                                                            </a>
                                                        </li>
                                                    <?php endfor; ?>
                                                    
                                                    <?php if ($page < $totalPages): ?>
                                                        <li class="page-item">
                                                            <a class="page-link" href="?tab=payment&page=<?php echo $page + 1; ?>" aria-label="다음">
                                                                <span aria-hidden="true">&raquo;</span>
                                                            </a>
                                                        </li>
                                                        <li class="page-item">
                                                            <a class="page-link" href="?tab=payment&page=<?php echo $totalPages; ?>" aria-label="마지막">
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
                        </div>
                    </div>
					
					
<?php elseif ($currentTab === 'security'): ?>
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0">
                <i class="bi bi-shield-lock text-primary me-2"></i>
                보안 설정
            </h5>
        </div>
        <div class="card-body">
            <!-- 보안 질문 현황 -->
            <div class="alert <?php echo !empty($user['security_question']) ? 'alert-success' : 'alert-warning'; ?> mb-4">
                <h6 class="alert-heading">
                    <i class="bi <?php echo !empty($user['security_question']) ? 'bi-check-circle' : 'bi-exclamation-triangle'; ?> me-2"></i>
                    보안 질문 설정 상태
                </h6>
                <?php if (!empty($user['security_question'])): ?>
                    <p class="mb-0">보안 질문이 설정되어 있습니다. 비밀번호를 잊어버린 경우 보안 질문으로 재설정할 수 있습니다.</p>
                    <hr>
                    <p class="mb-0 small">현재 질문: <strong><?php echo h($user['security_question']); ?></strong></p>
                <?php else: ?>
                    <p class="mb-0">보안 질문이 설정되어 있지 않습니다. 비밀번호 분실 시 복구를 위해 보안 질문을 설정해주세요.</p>
                <?php endif; ?>
            </div>
            
            <!-- 보안 질문 설정/변경 폼 -->
            <form action="?tab=security" method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="update_security" value="1">
                
                <h5 class="mb-3">
                    <?php echo !empty($user['security_question']) ? '보안 질문 변경' : '보안 질문 설정'; ?>
                </h5>
                
                <?php if (!empty($user['security_question'])): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        보안 질문을 변경하려면 현재 비밀번호를 입력해야 합니다.
                    </div>
                <?php endif; ?>
                
                <div class="mb-3">
                    <label for="current_password_security" class="form-label">현재 비밀번호 <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-lock text-primary"></i>
                        </span>
                        <input type="password" class="form-control border-start-0" id="current_password_security" name="current_password" required placeholder="현재 비밀번호를 입력하세요">
                        <div class="invalid-feedback">현재 비밀번호를 입력해주세요.</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="security_question" class="form-label">보안 질문 <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-question-circle text-primary"></i>
                        </span>
                        <select class="form-select border-start-0" id="security_question" name="security_question" required>
                            <option value="">보안 질문을 선택하세요</option>
                            <?php foreach (getSecurityQuestions() as $question): ?>
                                <option value="<?php echo h($question); ?>" <?php echo ($user['security_question'] === $question) ? 'selected' : ''; ?>>
                                    <?php echo h($question); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">보안 질문을 선택해주세요.</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="security_answer" class="form-label">보안 답변 <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-shield-check text-primary"></i>
                        </span>
                        <input type="text" class="form-control border-start-0" id="security_answer" name="security_answer" required placeholder="보안 질문에 대한 답변을 입력하세요">
                        <div class="invalid-feedback">보안 답변을 입력해주세요.</div>
                    </div>
                    <div class="form-text">
                        <i class="bi bi-info-circle text-info"></i>
                        답변은 대소문자를 구분하지 않습니다. 기억하기 쉬운 답변을 입력하세요.
                    </div>
                </div>
                
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-shield-lock me-2"></i>
                        <?php echo !empty($user['security_question']) ? '보안 질문 변경' : '보안 질문 설정'; ?>
                    </button>
                </div>
            </form>
            
            <!-- 보안 팁 -->
            <div class="card mt-4 bg-light">
                <div class="card-body">
                    <h6 class="card-title">
                        <i class="bi bi-lightbulb text-warning me-2"></i>보안 팁
                    </h6>
                    <ul class="mb-0 small">
                        <li>보안 답변은 본인만 알 수 있는 정보로 설정하세요.</li>
                        <li>답변은 정확히 기억할 수 있는 내용으로 입력하세요.</li>
                        <li>보안 질문과 답변은 비밀번호 재설정 시 사용됩니다.</li>
                        <li>주기적으로 보안 질문을 변경하여 계정을 안전하게 보호하세요.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // 폼 유효성 검사
    document.addEventListener('DOMContentLoaded', function() {
        const securityForm = document.querySelector('#security-content form');
        if (securityForm) {
            securityForm.addEventListener('submit', function(event) {
                if (!this.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                this.classList.add('was-validated');
            });
        }
    });
    </script>
					
                <?php endif; ?>
				
				
				
            </div>
        </div>
    </div>
    
    <?php include(__DIR__ . '/templates/footer.php'); ?>
    
    <!-- Bootstrap 및 JS 비동기 로드 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
    
    <script>
/* JavaScript 입력 처리 개선 */
document.addEventListener('DOMContentLoaded', function() {
    // Tab 처리 (URL에서 가져온 탭으로 활성화)
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    
    if (tabParam === 'payment') {
        // URL에서 subtab 확인 (payment 내 탭)
        const subtab = urlParams.get('subtab') || 'deposit';
        const tabElement = document.getElementById(subtab + '-tab');
        if (tabElement) {
            const tab = new bootstrap.Tab(tabElement);
            tab.show();
        }
    }
    
// 출금 금액 최대값 설정 개선
    const withdrawalAmount = document.getElementById('withdrawal_amount');
    if (withdrawalAmount) {
        const maxPoint = <?php echo (int)$user['point']; ?>;
        const maxWithdrawal = <?php echo (int)getSetting('MAX_WITHDRAWAL_AMOUNT', '1000000'); ?>;
        const actualMax = Math.min(maxPoint, maxWithdrawal);
        const minWithdrawal = <?php echo (int)getSetting('MIN_WITHDRAWAL_AMOUNT', '1000'); ?>;
        
        // input 이벤트에서는 최대값만 체크 (사용자 입력 방해하지 않음)
        withdrawalAmount.addEventListener('input', function() {
            let value = parseInt(this.value) || 0;
            
            // 최대값 체크만 수행
            if (value > actualMax) {
                this.value = actualMax;
            }
        });
        
        // 포커스 아웃 시 최소값 체크
        withdrawalAmount.addEventListener('blur', function() {
            let value = parseInt(this.value) || 0;
            
            // 빈 값이면 그대로 둠
            if (this.value === '' || value === 0) {
                this.value = '';
                return;
            }
            
            // 최소값보다 작으면 최소값으로 설정
            if (value < minWithdrawal) {
                this.value = minWithdrawal;
                // 사용자에게 알림
                this.style.borderColor = '#ffc107';
                setTimeout(() => {
                    this.style.borderColor = '';
                }, 2000);
            }
        });
        
        // 폼 제출 시에도 한번 더 체크
        const withdrawForm = withdrawalAmount.closest('form');
        if (withdrawForm) {
            withdrawForm.addEventListener('submit', function(e) {
                let value = parseInt(withdrawalAmount.value) || 0;
                
                if (value === 0 || withdrawalAmount.value === '') {
                    e.preventDefault();
                    alert('출금 금액을 입력해주세요.');
                    withdrawalAmount.focus();
                    return;
                }
                
                if (value < minWithdrawal) {
                    e.preventDefault();
                    withdrawalAmount.value = minWithdrawal;
                    withdrawalAmount.focus();
                    alert('최소 출금 금액은 ' + minWithdrawal.toLocaleString() + 'P입니다.');
                    return;
                }
                
                if (value > actualMax) {
                    e.preventDefault();
                    withdrawalAmount.value = actualMax;
                    withdrawalAmount.focus();
                    alert('최대 출금 가능 금액은 ' + actualMax.toLocaleString() + 'P입니다.');
                    return;
                }
            });
        }
    }
    
    // 충전 금액 최소값 설정 개선
    const depositAmount = document.getElementById('deposit_amount');
    if (depositAmount) {
        const minDeposit = <?php echo (int)getSetting('MIN_DEPOSIT_AMOUNT', '1000'); ?>;
        
        // input 이벤트에서는 최소값 체크하지 않음 (사용자 입력 방해하지 않음)
        // 대신 blur 이벤트에서만 체크
        depositAmount.addEventListener('blur', function() {
            let value = parseInt(this.value) || 0;
            
            // 빈 값이면 그대로 둠
            if (this.value === '' || value === 0) {
                this.value = '';
                return;
            }
            
            // 최소값보다 작으면 최소값으로 설정
            if (value < minDeposit) {
                this.value = minDeposit;
                // 사용자에게 알림
                this.style.borderColor = '#ffc107';
                setTimeout(() => {
                    this.style.borderColor = '';
                }, 2000);
            }
        });
        
        // 폼 제출 시에도 한번 더 체크
        const form = depositAmount.closest('form');
        if (form) {
            form.addEventListener('submit', function(e) {
                let value = parseInt(depositAmount.value) || 0;
                if (value > 0 && value < minDeposit) {
                    e.preventDefault();
                    depositAmount.value = minDeposit;
                    depositAmount.focus();
                    alert('최소 충전 금액은 ' + minDeposit.toLocaleString() + 'P입니다.');
                }
            });
        }
        
        // 빠른 금액 선택 버튼 추가
        const quickAmounts = [10000, 30000, 50000, 100000];
        const quickButtonsContainer = depositAmount.closest('.input-group').parentNode;
        
        // 빠른 선택 버튼 컨테이너 생성
        const quickSelectDiv = document.createElement('div');
        quickSelectDiv.className = 'mt-2';
        quickSelectDiv.innerHTML = '<small class="text-muted me-2">빠른 선택:</small>';
        
        quickAmounts.forEach(amount => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-outline-secondary btn-sm me-1';
            btn.textContent = (amount >= 10000 ? (amount / 10000) + '만' : amount.toLocaleString()) + 'P';
            btn.addEventListener('click', function() {
                depositAmount.value = amount;
            });
            quickSelectDiv.appendChild(btn);
        });
        
        quickButtonsContainer.appendChild(quickSelectDiv);
    }
});
    </script>
</body>
</html>