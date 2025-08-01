<?php
/*
 * 파일명: settings.php
 * 위치: /var/www/html/travel/admin/templates/settings.php
 * 기능: 관리자 사이트 설정 페이지
 * 작성일: 2025-05-20
 * 수정일: 2025-05-25
 */

// 설정 카테고리
$categories = [
    'company' => '회사 정보',
    'payment' => '결제 정보',
    'contact' => '연락처 정보'
   // 'point' => '포인트 정책',
    //'system' => '시스템 설정'
];

// 폼 제출 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_settings') {
    // CSRF 토큰 검증
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        setFlashMessage('error', '보안 토큰이 올바르지 않습니다. 다시 시도해주세요.');
        redirect("index.php?tab=settings" . (isset($_GET['category']) ? '&category=' . $_GET['category'] : ''));
        exit;
    }
    
    // 설정 값 업데이트
    $updated = false;
    $pdo = getDB();
    
    try {
        // 트랜잭션 시작
        $pdo->beginTransaction();
        
        foreach ($_POST as $key => $value) {
            // POST 배열에서 설정 키 필터링
            if (strpos($key, 'setting_') === 0) {
                $settingKey = substr($key, 8); // 'setting_' 제거
                
                // 값 정리 (기본 XSS 방지)
                $settingValue = trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
                
                // 현재 카테고리 가져오기
                $currentCategory = isset($_GET['category']) && array_key_exists($_GET['category'], $categories) 
                    ? $_GET['category'] 
                    : 'company';
                
                // 기존 설정 확인
                $stmt = $pdo->prepare("SELECT id FROM settings WHERE setting_key = :key");
                $stmt->execute([':key' => $settingKey]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    // 기존 설정 업데이트
                    $stmt = $pdo->prepare("
                        UPDATE settings 
                        SET setting_value = :value, updated_at = NOW() 
                        WHERE setting_key = :key
                    ");
                    $stmt->execute([
                        ':value' => $settingValue,
                        ':key' => $settingKey
                    ]);
                } else {
                    // 새 설정 삽입
                    $stmt = $pdo->prepare("
                        INSERT INTO settings (setting_key, setting_value, category, created_at) 
                        VALUES (:key, :value, :category, NOW())
                    ");
                    $stmt->execute([
                        ':key' => $settingKey,
                        ':value' => $settingValue,
                        ':category' => $currentCategory
                    ]);
                }
                
                if ($stmt->rowCount() > 0) {
                    $updated = true;
                }
            }
        }
        
        // 트랜잭션 커밋
        $pdo->commit();
        
        if ($updated) {
            setFlashMessage('success', '설정이 성공적으로 업데이트되었습니다.');
        } else {
            setFlashMessage('warning', '변경된 설정이 없습니다.');
        }
    } catch (Exception $e) {
        // 트랜잭션 롤백
        $pdo->rollBack();
        setFlashMessage('error', '설정 업데이트 중 오류가 발생했습니다: ' . $e->getMessage());
    }
    
    // 페이지 새로고침하여 GET 요청으로 전환
    redirect("index.php?tab=settings" . (isset($_GET['category']) ? '&category=' . $_GET['category'] : ''));
    exit;
}

// 현재 카테고리 가져오기
$currentCategory = isset($_GET['category']) && array_key_exists($_GET['category'], $categories) 
    ? $_GET['category'] 
    : 'company';

// 해당 카테고리의 설정 가져오기
$settings = [];
$pdo = getDB();

try {
    $stmt = $pdo->prepare("SELECT * FROM settings WHERE category = :category");
    $stmt->execute([':category' => $currentCategory]);
    $settingsData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 설정 데이터를 연관 배열로 변환
    foreach ($settingsData as $setting) {
        $settings[$setting['setting_key']] = $setting['setting_value'];
    }
} catch (Exception $e) {
    setFlashMessage('error', '설정을 불러오는 중 오류가 발생했습니다: ' . $e->getMessage());
}

// CSRF 토큰 생성
$csrf_token = generateCSRFToken();


?>

<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-gear me-1"></i>
        환경 설정
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="bi bi-list-check me-1"></i>
                        설정 카테고리
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($categories as $key => $name): ?>
                                <a href="index.php?tab=settings&category=<?php echo $key; ?>" 
                                   class="list-group-item list-group-item-action <?php echo $currentCategory === $key ? 'active' : ''; ?>">
                                    <?php echo $name; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-9">
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="bi bi-pencil-square me-1"></i>
                        <?php echo $categories[$currentCategory]; ?> 설정
                    </div>
                    <div class="card-body">
                        <form method="post" action="index.php?tab=settings&category=<?php echo $currentCategory; ?>">
                            <input type="hidden" name="action" value="update_settings">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <?php if ($currentCategory === 'company'): ?>
                                <div class="mb-3">
                                    <label for="setting_COMPANY_NAME" class="form-label">회사명</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-building text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="setting_COMPANY_NAME" name="setting_COMPANY_NAME" 
                                               value="<?php echo h(getSetting('COMPANY_NAME', '여행플러스')); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_COMPANY_ADDRESS" class="form-label">회사 주소</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-geo-alt text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="setting_COMPANY_ADDRESS" name="setting_COMPANY_ADDRESS" 
                                               value="<?php echo h(getSetting('COMPANY_ADDRESS', '서울특별시 강남구 테헤란로 123')); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_COMPANY_BUSINESS_NUMBER" class="form-label">사업자등록번호</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-card-text text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="setting_COMPANY_BUSINESS_NUMBER" name="setting_COMPANY_BUSINESS_NUMBER" 
                                               value="<?php echo h(getSetting('COMPANY_BUSINESS_NUMBER', '123-45-67890')); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_COMPANY_CEO" class="form-label">대표자명</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-person text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="setting_COMPANY_CEO" name="setting_COMPANY_CEO" 
                                               value="<?php echo h(getSetting('COMPANY_CEO', '홍길동')); ?>">
                                    </div>
                                </div>
                                
<?php elseif ($currentCategory === 'payment'): ?>
                                <div class="mb-3">
                                    <label for="setting_COMPANY_BANK_NAME" class="form-label">은행명</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-bank text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="setting_COMPANY_BANK_NAME" name="setting_COMPANY_BANK_NAME" 
                                               value="<?php echo h(getSetting('COMPANY_BANK_NAME', '우리은행')); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_COMPANY_ACCOUNT_NUMBER" class="form-label">계좌번호</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-credit-card text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="setting_COMPANY_ACCOUNT_NUMBER" name="setting_COMPANY_ACCOUNT_NUMBER" 
                                               value="<?php echo h(getSetting('COMPANY_ACCOUNT_NUMBER', '1234-567-890123')); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_COMPANY_ACCOUNT_HOLDER" class="form-label">예금주</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-person-badge text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="setting_COMPANY_ACCOUNT_HOLDER" name="setting_COMPANY_ACCOUNT_HOLDER" 
                                               value="<?php echo h(getSetting('COMPANY_ACCOUNT_HOLDER', '(주)여행플러스')); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_DEFAULT_CURRENCY" class="form-label">기본 통화</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-currency-exchange text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="setting_DEFAULT_CURRENCY" name="setting_DEFAULT_CURRENCY" 
                                               value="<?php echo h(getSetting('DEFAULT_CURRENCY', 'KRW')); ?>">
                                    </div>
                                </div>
                                
                                <hr class="my-4">
                                <h6 class="text-muted mb-3">포인트 충전/출금 설정</h6>
                                
                                <div class="mb-3">
                                    <label for="setting_MIN_DEPOSIT_AMOUNT" class="form-label">최소 충전 금액</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-arrow-down-circle text-primary"></i>
                                        </span>
                                        <input type="number" class="form-control border-start-0" id="setting_MIN_DEPOSIT_AMOUNT" name="setting_MIN_DEPOSIT_AMOUNT" 
                                               value="<?php echo h(getSetting('MIN_DEPOSIT_AMOUNT', '1000')); ?>" min="100" step="100" required>
                                        <span class="input-group-text">P</span>
                                    </div>
                                    <div class="form-text">사용자가 한 번에 충전할 수 있는 최소 포인트 금액입니다.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_MIN_WITHDRAWAL_AMOUNT" class="form-label">최소 출금 금액</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-arrow-up-circle text-primary"></i>
                                        </span>
                                        <input type="number" class="form-control border-start-0" id="setting_MIN_WITHDRAWAL_AMOUNT" name="setting_MIN_WITHDRAWAL_AMOUNT" 
                                               value="<?php echo h(getSetting('MIN_WITHDRAWAL_AMOUNT', '1000')); ?>" min="100" step="100" required>
                                        <span class="input-group-text">P</span>
                                    </div>
                                    <div class="form-text">사용자가 한 번에 출금할 수 있는 최소 포인트 금액입니다.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_MAX_WITHDRAWAL_AMOUNT" class="form-label">최대 출금 금액 (1회)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-exclamation-triangle text-primary"></i>
                                        </span>
                                        <input type="number" class="form-control border-start-0" id="setting_MAX_WITHDRAWAL_AMOUNT" name="setting_MAX_WITHDRAWAL_AMOUNT" 
                                               value="<?php echo h(getSetting('MAX_WITHDRAWAL_AMOUNT', '1000000')); ?>" min="1000" step="1000" required>
                                        <span class="input-group-text">P</span>
                                    </div>
                                    <div class="form-text">사용자가 한 번에 출금할 수 있는 최대 포인트 금액입니다.</div>
                                </div>
                            <?php elseif ($currentCategory === 'contact'): ?>
                                <div class="mb-3">
                                    <label for="setting_COMPANY_EMAIL" class="form-label">회사 이메일</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-envelope text-primary"></i>
                                        </span>
                                        <input type="email" class="form-control border-start-0" id="setting_COMPANY_EMAIL" name="setting_COMPANY_EMAIL" 
                                               value="<?php echo h(getSetting('COMPANY_EMAIL', 'info@travelplus.co.kr')); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_COMPANY_PHONE" class="form-label">대표전화</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-telephone text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="setting_COMPANY_PHONE" name="setting_COMPANY_PHONE" 
                                               value="<?php echo h(getSetting('COMPANY_PHONE', '02-123-4567')); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_CUSTOMER_SERVICE_PHONE" class="form-label">고객센터 전화</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-headset text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="setting_CUSTOMER_SERVICE_PHONE" name="setting_CUSTOMER_SERVICE_PHONE" 
                                               value="<?php echo h(getSetting('CUSTOMER_SERVICE_PHONE', '1544-1234')); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_CUSTOMER_SERVICE_HOURS" class="form-label">고객센터 운영시간</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-clock text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0" id="setting_CUSTOMER_SERVICE_HOURS" name="setting_CUSTOMER_SERVICE_HOURS" 
                                               value="<?php echo h(getSetting('CUSTOMER_SERVICE_HOURS', '평일 09:00-18:00 (공휴일 제외)')); ?>">
                                    </div>
                                </div>
                                
                            <?php elseif ($currentCategory === 'point'): ?>
                                <div class="mb-3">
                                    <label for="setting_POINT_RATE" class="form-label">포인트 적립률 (%)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-percent text-primary"></i>
                                        </span>
                                        <input type="number" class="form-control border-start-0" id="setting_POINT_RATE" name="setting_POINT_RATE" 
                                               value="<?php echo h(getSetting('POINT_RATE', '1')); ?>" min="0" max="100" step="0.1" required>
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <div class="form-text">결제 금액의 몇 %를 포인트로 적립할지 설정합니다.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_REVIEW_POINT" class="form-label">리뷰 작성 포인트</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-star text-primary"></i>
                                        </span>
                                        <input type="number" class="form-control border-start-0" id="setting_REVIEW_POINT" name="setting_REVIEW_POINT" 
                                               value="<?php echo h(getSetting('REVIEW_POINT', '500')); ?>" min="0" required>
                                        <span class="input-group-text">P</span>
                                    </div>
                                    <div class="form-text">리뷰 작성 시 지급되는 포인트입니다.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_SIGNUP_POINT" class="form-label">회원가입 포인트</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-person-plus text-primary"></i>
                                        </span>
                                        <input type="number" class="form-control border-start-0" id="setting_SIGNUP_POINT" name="setting_SIGNUP_POINT" 
                                               value="<?php echo h(getSetting('SIGNUP_POINT', '1000')); ?>" min="0" required>
                                        <span class="input-group-text">P</span>
                                    </div>
                                    <div class="form-text">회원가입 시 지급되는 포인트입니다.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_MIN_POINT_USE" class="form-label">최소 포인트 사용 단위</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-coin text-primary"></i>
                                        </span>
                                        <input type="number" class="form-control border-start-0" id="setting_MIN_POINT_USE" name="setting_MIN_POINT_USE" 
                                               value="<?php echo h(getSetting('MIN_POINT_USE', '1000')); ?>" min="0" required>
                                        <span class="input-group-text">P</span>
                                    </div>
                                    <div class="form-text">최소 얼마 이상의 포인트를 사용해야 하는지 설정합니다.</div>
                                </div>
                                
                            <?php elseif ($currentCategory === 'system'): ?>
                                <div class="mb-3">
                                    <label for="setting_AUTO_APPROVE_REVIEWS" class="form-label">리뷰 자동 승인</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-check-circle text-primary"></i>
                                        </span>
                                        <select class="form-select border-start-0" id="setting_AUTO_APPROVE_REVIEWS" name="setting_AUTO_APPROVE_REVIEWS">
                                            <option value="1" <?php echo getSetting('AUTO_APPROVE_REVIEWS', '1') == '1' ? 'selected' : ''; ?>>활성화</option>
                                            <option value="0" <?php echo getSetting('AUTO_APPROVE_REVIEWS', '1') == '0' ? 'selected' : ''; ?>>비활성화</option>
                                        </select>
                                    </div>
                                    <div class="form-text">리뷰를 자동으로 승인할지 여부를 설정합니다.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_MIN_REVIEW_LENGTH" class="form-label">최소 리뷰 길이</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-text-paragraph text-primary"></i>
                                        </span>
                                        <input type="number" class="form-control border-start-0" id="setting_MIN_REVIEW_LENGTH" name="setting_MIN_REVIEW_LENGTH" 
                                               value="<?php echo h(getSetting('MIN_REVIEW_LENGTH', '10')); ?>" min="0" required>
                                        <span class="input-group-text">자</span>
                                    </div>
                                    <div class="form-text">리뷰 작성 시 최소 글자 수를 설정합니다.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_PAGINATION_PER_PAGE" class="form-label">페이지당 항목 수</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-list-ol text-primary"></i>
                                        </span>
                                        <input type="number" class="form-control border-start-0" id="setting_PAGINATION_PER_PAGE" name="setting_PAGINATION_PER_PAGE" 
                                               value="<?php echo h(getSetting('PAGINATION_PER_PAGE', '10')); ?>" min="1" required>
                                        <span class="input-group-text">개</span>
                                    </div>
                                    <div class="form-text">목록 페이지에서 한 페이지당 표시할 항목 수를 설정합니다.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="setting_MAINTENANCE_MODE" class="form-label">점검 모드</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="bi bi-tools text-primary"></i>
                                        </span>
                                        <select class="form-select border-start-0" id="setting_MAINTENANCE_MODE" name="setting_MAINTENANCE_MODE">
                                            <option value="0" <?php echo getSetting('MAINTENANCE_MODE', '0') == '0' ? 'selected' : ''; ?>>비활성화</option>
                                            <option value="1" <?php echo getSetting('MAINTENANCE_MODE', '0') == '1' ? 'selected' : ''; ?>>활성화</option>
                                        </select>
                                    </div>
                                    <div class="form-text">사이트를 점검 모드로 전환합니다. 관리자만 접속 가능합니다.</div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> 설정 저장
                                </button>
                                <a href="index.php?tab=dashboard" class="btn btn-secondary ms-2">
                                    <i class="bi bi-x-circle me-1"></i> 취소
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>