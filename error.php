<?php
/*
 * 파일명: error.php
 * 위치: /var/www/html/travel/error.php
 * 기능: 사이트 오류 페이지
 * 작성일: 2025-05-20
 */

// 기본 설정 불러오기
require_once(__DIR__ . '/includes/config.php');

// 페이지 메타 정보 설정
$pageTitle = '오류가 발생했습니다';
$pageDescription = '죄송합니다. 오류가 발생했습니다.';

// 템플릿 헤더 포함
include_once(TEMPLATES_PATH . '/header.php');
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-exclamation-triangle text-danger" style="font-size: 4rem;"></i>
                    <h1 class="mt-4">죄송합니다</h1>
                    <p class="lead mb-4">예기치 않은 오류가 발생했습니다.</p>
                    <p class="text-muted mb-4">사이트 관리자에게 이 문제가 보고되었습니다. 불편을 드려 죄송합니다.</p>
                    <div class="mt-4">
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
    </div>
</div>

<?php
// 템플릿 푸터 포함
include_once(TEMPLATES_PATH . '/footer.php');
?>