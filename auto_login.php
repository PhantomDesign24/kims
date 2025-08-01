<?php
/*
 * 파일명: auto_login.php
 * 위치: /var/www/html/travel/includes/auto_login.php
 * 기능: 자동 로그인 처리 (Remember Me 기능)
 * 작성일: 2025-05-19
 * 수정일: 2025-05-19
 */

// 이미 로그인 상태가 아니고, 자동 로그인 쿠키가 있는 경우
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    try {
        // 쿠키에서 사용자 ID와 토큰 가져오기
        list($userId, $token) = explode(':', $_COOKIE['remember_token'], 2);
        
        $pdo = getDB();
        
        // 우선 user_tokens 테이블이 존재하는지 확인
        try {
            // 데이터베이스에서 유효한 토큰 찾기
            $stmt = $pdo->prepare("
                SELECT ut.*, u.username, u.role 
                FROM user_tokens ut
                JOIN users u ON ut.user_id = u.id
                WHERE ut.user_id = :user_id AND ut.expires_at > NOW()
                ORDER BY ut.created_at DESC
                LIMIT 1
            ");
            $stmt->execute(['user_id' => $userId]);
            $userToken = $stmt->fetch();
            
            if ($userToken && password_verify($token, $userToken['token'])) {
                // 세션에 사용자 ID 저장
                $_SESSION['user_id'] = $userId;
                
                // 마지막 사용 시간 업데이트
                $stmt = $pdo->prepare("
                    UPDATE user_tokens 
                    SET last_used_at = NOW() 
                    WHERE id = :id
                ");
                $stmt->execute(['id' => $userToken['id']]);
                
                // 사용자 마지막 로그인 시간 업데이트
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET last_login = NOW()
                    WHERE id = :id
                ");
                $stmt->execute(['id' => $userId]);
                
                // 토큰 재생성 (선택적)
                if (strtotime($userToken['expires_at']) - time() < 7 * 24 * 60 * 60) { // 만료까지 7일 미만인 경우
                    $newToken = bin2hex(random_bytes(32));
                    $expires = time() + (30 * 24 * 60 * 60); // 30일
                    
                    // 새 토큰 저장
                    $stmt = $pdo->prepare("
                        UPDATE user_tokens
                        SET token = :token, expires_at = FROM_UNIXTIME(:expires), created_at = NOW()
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        'token' => password_hash($newToken, PASSWORD_DEFAULT),
                        'expires' => $expires,
                        'id' => $userToken['id']
                    ]);
                    
                    // 쿠키 업데이트
                    setcookie(
                        'remember_token',
                        $userId . ':' . $newToken,
                        $expires,
                        '/',
                        '',
                        isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                        true
                    );
                }
            } else {
                // 토큰이 유효하지 않으면 쿠키 삭제
                setcookie('remember_token', '', time() - 3600, '/');
            }
        } catch (PDOException $e) {
            // user_tokens 테이블이 없는 경우 자동 로그인 기능 무시
            // 나중에 테이블을 생성하면 자동으로 활성화됨
            error_log("자동 로그인 처리 오류 (테이블 없음): " . $e->getMessage());
            setcookie('remember_token', '', time() - 3600, '/');
        }
    } catch (Exception $e) {
        // 오류 기록 및 쿠키 삭제
        error_log('자동 로그인 오류: ' . $e->getMessage());
        setcookie('remember_token', '', time() - 3600, '/');
    }
}
?>