<?php
/*
 * 파일명: error_debug.php
 * 위치: /var/www/html/travel/error_debug.php
 * 기능: 개발 환경용 상세 오류 페이지
 * 작성일: 2025-05-20
 */

// 오류 표시 활성화
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 기본 설정 불러오기
require_once(__DIR__ . '/includes/config.php');

// 페이지 메타 정보 설정
$pageTitle = '오류 디버깅';
$pageDescription = '개발 환경에서 오류 정보를 확인합니다.';

// 오류 로그 확인 (최근 20줄)
$errorLog = '';
$logFile = ROOT_PATH . '/logs/error.log';
if (file_exists($logFile)) {
    $errorLog = shell_exec('tail -n 20 ' . escapeshellarg($logFile));
}

// 템플릿 헤더 포함
include_once(TEMPLATES_PATH . '/header.php');
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-danger text-white">
                    <h4 class="mb-0">오류 발생</h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        <strong>주의:</strong> 이 페이지는 개발 환경에서만 사용해야 합니다. 실제 운영 환경에서는 비활성화하세요.
                    </div>
                    
                    <h5 class="mt-4">PHP 정보</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <tr>
                                <th>PHP 버전</th>
                                <td><?php echo phpversion(); ?></td>
                            </tr>
                            <tr>
                                <th>Zend 버전</th>
                                <td><?php echo zend_version(); ?></td>
                            </tr>
                            <tr>
                                <th>PHP 경로</th>
                                <td><?php echo PHP_BINARY; ?></td>
                            </tr>
                            <tr>
                                <th>시스템</th>
                                <td><?php echo php_uname(); ?></td>
                            </tr>
                            <tr>
                                <th>로드된 PHP 모듈</th>
                                <td><?php echo implode(', ', get_loaded_extensions()); ?></td>
                            </tr>
                        </table>
                    </div>
                    
                    <h5 class="mt-4">최근 오류 로그</h5>
                    <div class="bg-dark text-white p-3 rounded" style="font-family: monospace;">
                        <pre><?php echo $errorLog ?: '오류 로그가 없거나 접근할 수 없습니다.'; ?></pre>
                    </div>
                    
                    <h5 class="mt-4">경로 정보</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <tr>
                                <th>루트 경로</th>
                                <td><?php echo ROOT_PATH; ?></td>
                            </tr>
                            <tr>
                                <th>인클루드 경로</th>
                                <td><?php echo INCLUDES_PATH; ?></td>
                            </tr>
                            <tr>
                                <th>템플릿 경로</th>
                                <td><?php echo TEMPLATES_PATH; ?></td>
                            </tr>
                            <tr>
                                <th>문서 루트</th>
                                <td><?php echo $_SERVER['DOCUMENT_ROOT']; ?></td>
                            </tr>
                            <tr>
                                <th>REQUEST_URI</th>
                                <td><?php echo $_SERVER['REQUEST_URI']; ?></td>
                            </tr>
                        </table>
                    </div>
                    
                    <h5 class="mt-4">PHP 설정</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <tr>
                                <th>display_errors</th>
                                <td><?php echo ini_get('display_errors'); ?></td>
                            </tr>
                            <tr>
                                <th>error_reporting</th>
                                <td><?php echo ini_get('error_reporting'); ?></td>
                            </tr>
                            <tr>
                                <th>memory_limit</th>
                                <td><?php echo ini_get('memory_limit'); ?></td>
                            </tr>
                            <tr>
                                <th>max_execution_time</th>
                                <td><?php echo ini_get('max_execution_time'); ?></td>
                            </tr>
                            <tr>
                                <th>upload_max_filesize</th>
                                <td><?php echo ini_get('upload_max_filesize'); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <a href="<?php echo SITE_URL; ?>" class="btn btn-primary me-2">
                    <i class="bi bi-house-door me-1"></i> 홈으로 돌아가기
                </a>
                <a href="javascript:history.back();" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> 이전 페이지로
                </a>
            </div>
        </div>
    </div>
</div>

<?php
// 템플릿 푸터 포함
include_once(TEMPLATES_PATH . '/footer.php');
?>