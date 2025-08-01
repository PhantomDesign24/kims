<?php
/*
 * 파일명: setting_functions.php
 * 위치: /var/www/html/travel/includes/setting_functions.php
 * 기능: 설정 관련 함수
 * 작성일: 2025-05-20
 */

// ===================================
// 설정 관련 함수
// ===================================

/**
 * 설정 값을 가져오는 함수
 * 
 * @param string $key 설정 키
 * @param mixed $default 기본값
 * @return string 설정 값 또는 기본값
 */
function getSetting($key, $default = '') {
    static $settingsCache = [];
    
    // 캐시에서 먼저 확인
    if (isset($settingsCache[$key])) {
        return $settingsCache[$key];
    }
    
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1");
        $stmt->execute([':key' => $key]);
        $result = $stmt->fetch();
        
        if ($result) {
            $settingsCache[$key] = $result['setting_value'];
            return $result['setting_value'];
        } else {
            $settingsCache[$key] = $default;
            return $default;
        }
    } catch (Exception $e) {
        error_log("Error getting setting {$key}: " . $e->getMessage());
        return $default;
    }
}

/**
 * 설정 값을 저장하는 함수
 * 
 * @param string $key 설정 키
 * @param string $value 설정 값
 * @param string $category 카테고리
 * @param string $description 설명
 * @return bool 성공 여부
 */
function setSetting($key, $value, $category = 'general', $description = '') {
    try {
        $pdo = getDB();
        
        // 기존 설정 확인
        $stmt = $pdo->prepare("SELECT id FROM settings WHERE setting_key = :key");
        $stmt->execute([':key' => $key]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // 기존 설정 업데이트
            $stmt = $pdo->prepare("
                UPDATE settings 
                SET setting_value = :value, updated_at = NOW() 
                WHERE setting_key = :key
            ");
            $stmt->execute([
                ':value' => $value,
                ':key' => $key
            ]);
        } else {
            // 새 설정 삽입
            $stmt = $pdo->prepare("
                INSERT INTO settings (setting_key, setting_value, category, description, created_at) 
                VALUES (:key, :value, :category, :description, NOW())
            ");
            $stmt->execute([
                ':key' => $key,
                ':value' => $value,
                ':category' => $category,
                ':description' => $description
            ]);
        }
        
        // 캐시 무효화
        static $settingsCache = [];
        unset($settingsCache[$key]);
        
        return true;
    } catch (Exception $e) {
        error_log("Error setting {$key}: " . $e->getMessage());
        return false;
    }
}

/**
 * 여러 설정을 한 번에 가져오는 함수
 * 
 * @param string $category 카테고리 (선택사항)
 * @return array 설정 배열
 */
function getSettings($category = null) {
    try {
        $pdo = getDB();
        
        if ($category) {
            $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM settings WHERE category = :category");
            $stmt->execute([':category' => $category]);
        } else {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        }
        
        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        return $settings;
    } catch (Exception $e) {
        error_log("Error getting settings: " . $e->getMessage());
        return [];
    }
}

/**
 * 설정 값 업데이트
 *
 * @param {string} $key 설정 키
 * @param {string} $value 설정 값
 * @return {bool} 성공 여부
 */
function updateSetting($key, $value) {
    try {
        $pdo = getDB();
        
        // 설정이 존재하는지 확인
        $stmt = $pdo->prepare("SELECT id FROM settings WHERE setting_key = :key LIMIT 1");
        $stmt->execute([':key' => $key]);
        
        $now = (new DateTime('now', new DateTimeZone('Asia/Seoul')))->format('Y-m-d H:i:s');
        
        if ($stmt->rowCount() > 0) {
            // 기존 설정 업데이트
            $stmt = $pdo->prepare("UPDATE settings SET setting_value = :value, updated_at = :updated_at WHERE setting_key = :key");
            $stmt->execute([
                ':key' => $key,
                ':value' => $value,
                ':updated_at' => $now
            ]);
        } else {
            // 새 설정 추가
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value, created_at, updated_at) VALUES (:key, :value, :created_at, :updated_at)");
            $stmt->execute([
                ':key' => $key,
                ':value' => $value,
                ':created_at' => $now,
                ':updated_at' => $now
            ]);
        }
        
        // 설정 캐시 초기화
        clearSettingsCache();
        
        return true;
    } catch (PDOException $e) {
        logError('설정 업데이트 오류: ' . $e->getMessage());
        return false;
    }
}

/**
 * 카테고리별 설정 목록 가져오기
 *
 * @param {string} $category 설정 카테고리
 * @return {array} 설정 목록
 */
function getSettingsByCategory($category) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM settings WHERE category = :category ORDER BY id ASC");
        $stmt->execute([':category' => $category]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        logError('설정 목록 조회 오류: ' . $e->getMessage());
        return [];
    }
}

/**
 * 모든 설정 가져오기
 *
 * @return {array} 모든 설정의 키-값 배열
 */
function getAllSettings() {
    try {
        $pdo = getDB();
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        
        $settings = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        return $settings;
    } catch (PDOException $e) {
        logError('전체 설정 조회 오류: ' . $e->getMessage());
        return [];
    }
}

/**
 * 설정 캐시 초기화
 */
function clearSettingsCache() {
    // 이 함수가 호출되면 다음 getSetting() 호출 시 캐시가 다시 로드됨
    // 정적 캐시 변수에 직접 접근이 불가능하므로 빈 함수로 구현
    // 실제로는 캐시를 공유하는 다른 방식(ex: APCu, Redis 등)을 사용할 수 있음
}

/**
 * 설정 로드하기 (config.php에서 호출됨)
 */
function loadSettings() {
    try {
        $settings = getAllSettings();
        
        foreach ($settings as $key => $value) {
            // 상수로 정의되지 않은 경우에만 정의
            if (!defined($key)) {
                define($key, $value);
            }
        }
        
        return true;
    } catch (Exception $e) {
        logError('설정 로드 오류: ' . $e->getMessage());
        return false;
    }
}
?>