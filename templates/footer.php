</main>

    <?php include_once('./includes/setting_functions.php');?>
    <!-- 푸터 -->
    <footer class="bg-dark text-white pt-5 pb-4 mt-4">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <h5 class="mb-3"><?php echo getSetting('COMPANY_NAME'); ?></h5>
                    <p class="text-white-50 mb-2">최고의 여행 상품을 만나보세요</p>
                    <ul class="list-unstyled text-white-50 small">
                        <li class="mb-1"><i class="bi bi-geo-alt me-2"></i><?php echo h(getSetting('COMPANY_ADDRESS')); ?></li>
                        <li class="mb-1"><i class="bi bi-person me-2"></i>대표: <?php echo h(getSetting('COMPANY_CEO')); ?></li>
                        <li class="mb-1"><i class="bi bi-building me-2"></i>사업자등록번호: <?php echo h(getSetting('COMPANY_BUSINESS_NUMBER')); ?></li>
                        <li class="mb-1"><i class="bi bi-telephone me-2"></i><?php echo h(getSetting('COMPANY_PHONE')); ?></li>
                        <li><i class="bi bi-envelope me-2"></i><?php echo h(getSetting('COMPANY_EMAIL')); ?></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 col-6 mb-4">
                    <h5 class="mb-3">여행 정보</h5>
                    <ul class="list-unstyled footer-links">
                        <li class="mb-2"><a href="<?php echo SITE_URL; ?>/tour?destination=해외여행" class="text-white-50">해외여행</a></li>
                        <li class="mb-2"><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행" class="text-white-50">자유여행</a></li>
                        <li class="mb-2"><a href="<?php echo SITE_URL; ?>/tour?destination=허니문" class="text-white-50">허니문</a></li>
                        <li class="mb-2"><a href="<?php echo SITE_URL; ?>/tour?destination=골프여행" class="text-white-50">골프여행</a></li>
                        <li class="mb-2"><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행" class="text-white-50">국내여행</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 col-6 mb-4">
                    <h5 class="mb-3">고객 지원</h5>
                    <ul class="list-unstyled footer-links">
                        <li class="mb-2">
                            <button type="button" class="btn btn-link text-white-50 p-0 service-modal-btn" data-service="contact">
                                고객센터
                            </button>
                        </li>
                        <li class="mb-2">
                            <button type="button" class="btn btn-link text-white-50 p-0 service-modal-btn" data-service="faq">
                                자주 묻는 질문
                            </button>
                        </li>
                        <li class="mb-2">
                            <button type="button" class="btn btn-link text-white-50 p-0 service-modal-btn" data-service="terms">
                                이용약관
                            </button>
                        </li>
                        <li class="mb-2">
                            <button type="button" class="btn btn-link text-white-50 p-0 service-modal-btn" data-service="privacy">
                                개인정보처리방침
                            </button>
                        </li>
                    </ul>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4">
                    <h5 class="mb-3">뉴스레터 구독</h5>
                    <p class="text-white-50 small">최신 여행 정보와 특가 상품 소식을 받아보세요.</p>
                    <form action="<?php echo SITE_URL; ?>/newsletter-subscribe.php" method="post" class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-envelope text-primary"></i>
                            </span>
                            <input type="email" name="email" class="form-control border-start-0" placeholder="이메일 주소 입력" required>
                            <button type="submit" class="btn btn-primary">구독</button>
                        </div>
                    </form>
                    
                </div>
            </div>
            
            <hr class="border-secondary my-4">
            
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
                <div class="text-white-50 small mb-3 mb-md-0">
                    &copy; <?php echo date('Y'); ?> <?php echo getSetting('COMPANY_NAME'); ?>. All rights reserved.
                </div>
                
                <!-- 인증서류 링크 추가 -->
                <div class="certificate-links">
                    <button type="button" class="btn btn-link text-white-50 small p-0 me-3 certificate-btn" data-certificate="business">
                        <i class="bi bi-file-earmark-text me-1"></i>사업자등록증
                    </button>
                    <button type="button" class="btn btn-link text-white-50 small p-0 me-3 certificate-btn" data-certificate="tourism">
                        <i class="bi bi-file-earmark-check me-1"></i>관광사업등록증
                    </button>
                    <button type="button" class="btn btn-link text-white-50 small p-0 certificate-btn" data-certificate="insurance">
                        <i class="bi bi-shield-check me-1"></i>보험증권
                    </button>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- 인증서류 팝업 모달 -->
    <div class="modal fade" id="certificateModal" tabindex="-1" aria-labelledby="certificateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="certificateModalLabel">인증서류</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
				
                    <!-- 로딩 스피너 -->
                    <div class="certificate-loading d-none">
                        <div class="spinner-border text-primary mb-3" role="status">
                            <span class="visually-hidden">로딩 중...</span>
                        </div>
                        <p class="text-muted">인증서류를 불러오는 중입니다...</p>
                    </div>
                    
					<!-- 인증서류 이미지 -->
					<div class="certificate-image-container">
						<img id="certificateImage" src="" alt="인증서류" class="img-fluid rounded shadow" style="max-height: 70vh;">
					</div>

					<!-- 에러 메시지 -->
					<div class="certificate-error d-none">
						<div class="alert alert-warning mb-0">
							<i class="bi bi-exclamation-triangle me-2"></i>
							인증서류를 불러올 수 없습니다. 관리자에게 문의해 주세요.
						</div>
					</div>

<?php if (isAdmin()): ?>
<!-- 관리자 업로드 영역 -->
<div class="admin-upload-section mt-3 p-3 border rounded bg-light">
    <h6 class="mb-2"><i class="bi bi-gear me-2"></i>관리자 전용</h6>
    
    <!-- 현재 이미지 상태 -->
    <div class="mb-2">
        <small class="text-muted">
            <i class="bi bi-info-circle me-1"></i>
            현재 등록된 인증서류를 교체하려면 새 파일을 선택하세요.
        </small>
    </div>
    
    <form id="certificateUploadForm" enctype="multipart/form-data">
        <input type="hidden" id="uploadCertificateType" name="certificate_type" value="">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <div class="mb-2">
            <label for="certificateFile" class="form-label small">새 인증서류 선택</label>
            <input type="file" class="form-control form-control-sm" id="certificateFile" 
                   name="certificate_file" accept="image/*" required>
            <div class="form-text">JPG, PNG, GIF 파일만 가능 (최대 5MB)</div>
        </div>
        
        <!-- 미리보기 영역이 여기에 동적으로 추가됩니다 -->
        
        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                <i class="bi bi-x-circle me-1"></i>취소
            </button>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-upload me-1"></i>업로드
            </button>
        </div>
    </form>
</div>

<style>
.admin-upload-section {
    background-color: #f8f9fa;
    border: 2px dashed #dee2e6 !important;
}

.admin-upload-section:hover {
    border-color: #0d6efd !important;
    background-color: #e7f1ff;
}

#uploadPreview img {
    border-radius: 4px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.alert-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}
</style>
<?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary" id="downloadCertificate">
                        <i class="bi bi-download me-2"></i>다운로드
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">닫기</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- 고객지원 서비스 모달 -->
    <div class="modal fade" id="serviceModal" tabindex="-1" aria-labelledby="serviceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="serviceModalLabel">고객지원</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="serviceModalBody">
                    <!-- 동적으로 내용이 삽입됩니다 -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">닫기</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- 메인 스크립트 -->
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
    
    <!-- 모바일 메뉴 스크립트 -->
    <script src="<?php echo SITE_URL; ?>/assets/js/mobile-menu.js"></script>
    
    <!-- 추가 JavaScript 파일 -->
    <?php if (isset($extraJS)): ?>
        <?php foreach ($extraJS as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- 페이지별 인라인 스크립트 (필요한 경우) -->
    <?php if (isset($pageScript)): ?>
        <script>
            <?php echo $pageScript; ?>
        </script>
    <?php endif; ?>
    
    <!-- 인증서류 및 고객지원 모달 스크립트 -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // ===================================
        // 인증서류 팝업 기능
        // ===================================
        
        // 인증서류 이미지 경로 설정
        const certificateImages = {
            business: '<?php echo SITE_URL; ?>/assets/images/certificates/business-license.jpg',
            tourism: '<?php echo SITE_URL; ?>/assets/images/certificates/tourism-license.jpg',
            insurance: '<?php echo SITE_URL; ?>/assets/images/certificates/insurance-policy.jpg'
        };
        
        // 인증서류 제목 설정
        const certificateTitles = {
            business: '사업자등록증',
            tourism: '관광사업등록증',
            insurance: '보험증권'
        };
        
        // 모달 요소들
        const modal = document.getElementById('certificateModal');
        const modalTitle = document.getElementById('certificateModalLabel');
        const certificateImage = document.getElementById('certificateImage');
        const certificateLoading = modal.querySelector('.certificate-loading');
        const certificateError = modal.querySelector('.certificate-error');
        const certificateContainer = modal.querySelector('.certificate-image-container');
        const downloadBtn = document.getElementById('downloadCertificate');
        
        let currentCertificateType = '';
        let currentImageUrl = '';
        
		// 인증서류 버튼 클릭 이벤트
		document.querySelectorAll('.certificate-btn').forEach(button => {
			button.addEventListener('click', function() {
				const certificateType = this.getAttribute('data-certificate');
				currentCertificateType = certificateType;
				currentImageUrl = certificateImages[certificateType];
				
				// 모달 제목 설정
				modalTitle.textContent = certificateTitles[certificateType];
				
				// 관리자 업로드 폼이 있으면 타입 설정
				const uploadTypeInput = document.getElementById('uploadCertificateType');
				if (uploadTypeInput) {
					uploadTypeInput.value = certificateType;
				}
				
				// 초기 상태 설정
				showLoading();
				
				// 모달 표시
				const bootstrapModal = new bootstrap.Modal(modal);
				bootstrapModal.show();
				
				// 이미지 로드
				loadCertificateImage(currentImageUrl);
			});
		});

// 관리자 업로드 폼 처리
const certificateUploadForm = document.getElementById('certificateUploadForm');
if (certificateUploadForm) {
    // 파일 선택 시 미리보기
    const fileInput = document.getElementById('certificateFile');
    const previewContainer = document.createElement('div');
    previewContainer.className = 'mt-2';
    previewContainer.id = 'uploadPreview';
    certificateUploadForm.appendChild(previewContainer);
    
    fileInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        previewContainer.innerHTML = '';
        
        if (file && file.type.startsWith('image/')) {
            // 파일 크기 체크
            if (file.size > 5 * 1024 * 1024) {
                previewContainer.innerHTML = '<div class="alert alert-danger alert-sm">파일 크기가 5MB를 초과합니다.</div>';
                this.value = '';
                return;
            }
            
            const reader = new FileReader();
            
            reader.onload = function(e) {
                previewContainer.innerHTML = `
                    <div class="border rounded p-2">
                        <img src="${e.target.result}" alt="미리보기" class="img-fluid" style="max-height: 200px;">
                        <div class="mt-2">
                            <small class="text-muted">
                                파일명: ${file.name}<br>
                                크기: ${(file.size / 1024).toFixed(2)} KB
                            </small>
                        </div>
                    </div>
                `;
            };
            
            reader.readAsDataURL(file);
        } else if (file) {
            previewContainer.innerHTML = '<div class="alert alert-warning alert-sm">이미지 파일만 업로드 가능합니다.</div>';
            this.value = '';
        }
    });
    
    // 폼 제출 처리
    certificateUploadForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const fileInput = document.getElementById('certificateFile');
        if (!fileInput.files[0]) {
            alert('파일을 선택해주세요.');
            return;
        }
        
        // 확인 대화상자
        const certificateType = document.getElementById('uploadCertificateType').value;
        const certificateNames = {
            'business': '사업자등록증',
            'tourism': '관광사업등록증',
            'insurance': '보험증권'
        };
        
        if (!confirm(`${certificateNames[certificateType]}을(를) 업로드하시겠습니까?\n기존 파일은 교체됩니다.`)) {
            return;
        }
        
        const formData = new FormData(this);
        const submitButton = this.querySelector('button[type="submit"]');
        
        // 버튼 비활성화
        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>업로드 중...';
        
        fetch('<?php echo SITE_URL; ?>/admin/certificate_upload.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
.then(data => {
    if (data.success) {
        // 성공 메시지
        alert(data.message);
        
        // 이미지 URL 업데이트 (캐시 방지)
        const newUrl = data.url + '&t=' + new Date().getTime();
        certificateImages[formData.get('certificate_type')] = newUrl;
        
        // 현재 모달에 표시된 이미지 즉시 업데이트
        const certificateImage = document.getElementById('certificateImage');
        if (certificateImage) {
            certificateImage.src = newUrl;
            
            // 에러 상태 숨기고 이미지 컨테이너 표시
            const errorDiv = document.querySelector('.certificate-error');
            const imageContainer = document.querySelector('.certificate-image-container');
            
            if (errorDiv) errorDiv.classList.add('d-none');
            if (imageContainer) imageContainer.classList.remove('d-none');
        }
        
        // 다운로드 버튼 URL도 업데이트
        const downloadBtn = document.getElementById('downloadCertificate');
        if (downloadBtn) {
            downloadBtn.href = newUrl;
        }
        
        // 폼 리셋
        this.reset();
        previewContainer.innerHTML = '';
        
        // 선택 사항: 2초 후 모달 닫기
        setTimeout(() => {
            const modal = bootstrap.Modal.getInstance(document.getElementById('certificateModal'));
            if (modal) {
                modal.hide();
            }
        }, 2000);
    } else {
        alert('오류: ' + data.message);
    }
})
        .catch(error => {
            console.error('Error:', error);
            alert('업로드 중 오류가 발생했습니다.');
        })
        .finally(() => {
            // 버튼 활성화
            submitButton.disabled = false;
            submitButton.innerHTML = '<i class="bi bi-upload me-1"></i>업로드';
        });
    });
}
        
        // 이미지 로딩 함수
        function loadCertificateImage(imageUrl) {
            const img = new Image();
            
            img.onload = function() {
                certificateImage.src = imageUrl;
                certificateImage.alt = certificateTitles[currentCertificateType];
                showImage();
            };
            
            img.onerror = function() {
                showError();
            };
            
            // 2초 후에도 로딩이 완료되지 않으면 이미지 표시 (캐시된 경우)
            setTimeout(() => {
                if (certificateLoading.classList.contains('d-none')) {
                    return;
                }
                certificateImage.src = imageUrl;
                certificateImage.alt = certificateTitles[currentCertificateType];
                showImage();
            }, 2000);
            
            img.src = imageUrl;
        }
        
        // 로딩 상태 표시
        function showLoading() {
            certificateLoading.classList.remove('d-none');
            certificateContainer.classList.add('d-none');
            certificateError.classList.add('d-none');
        }
        
        // 이미지 표시
        function showImage() {
            certificateLoading.classList.add('d-none');
            certificateContainer.classList.remove('d-none');
            certificateError.classList.add('d-none');
        }
        
        // 에러 상태 표시
        function showError() {
            certificateLoading.classList.add('d-none');
            certificateContainer.classList.add('d-none');
            certificateError.classList.remove('d-none');
        }
        
        // 다운로드 버튼 클릭 이벤트
        downloadBtn.addEventListener('click', function() {
            if (currentImageUrl) {
                const link = document.createElement('a');
                link.href = currentImageUrl;
                link.download = certificateTitles[currentCertificateType] + '.jpg';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        });
        
        // 모달이 닫힐 때 상태 초기화
        modal.addEventListener('hidden.bs.modal', function() {
            certificateImage.src = '';
            currentCertificateType = '';
            currentImageUrl = '';
            showLoading();
        });
        
        // ===================================
        // 고객지원 서비스 모달 기능
        // ===================================
        
        // 서비스 내용 데이터
        const serviceContent = {
            contact: {
                title: '고객센터',
                icon: 'bi-headset',
                content: `
                    <div class="text-center mb-4">
                        <i class="bi bi-headset display-1 text-primary mb-3"></i>
                        <h4>고객센터</h4>
                        <p class="text-muted">궁금한 점이 있으시면 언제든지 문의해 주세요.</p>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-body text-center">
                                    <i class="bi bi-telephone-fill text-primary fs-1 mb-3"></i>
                                    <h5>전화 상담</h5>
                                    <h4 class="text-primary"><?php echo h(getSetting('COMPANY_PHONE')); ?></h4>
                                    <p class="text-muted mb-0">
                                        평일: 09:00 ~ 18:00<br>
                                        토요일: 09:00 ~ 13:00<br>
                                        일요일/공휴일: 휴무
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-body text-center">
                                    <i class="bi bi-envelope-fill text-primary fs-1 mb-3"></i>
                                    <h5>이메일 문의</h5>
                                    <h6 class="text-primary"><?php echo h(getSetting('COMPANY_EMAIL')); ?></h6>
                                    <p class="text-muted mb-0">
                                        24시간 접수 가능<br>
                                        평일 기준 24시간 내 답변<br>
                                        주말/공휴일 제외
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-geo-alt me-2"></i>오시는 길</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>주소:</strong> <?php echo h(getSetting('COMPANY_ADDRESS')); ?></p>
                            <p><strong>대표:</strong> <?php echo h(getSetting('COMPANY_CEO')); ?></p>
                            <p><strong>사업자등록번호:</strong> <?php echo h(getSetting('COMPANY_BUSINESS_NUMBER')); ?></p>
                        </div>
                    </div>
                `
            },
            faq: {
                title: '자주 묻는 질문',
                icon: 'bi-question-circle',
                content: `
                    <div class="text-center mb-4">
                        <i class="bi bi-question-circle display-1 text-primary mb-3"></i>
                        <h4>자주 묻는 질문</h4>
                        <p class="text-muted">고객님들이 자주 문의하시는 내용을 정리했습니다.</p>
                    </div>
                    
                    <div class="accordion" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    <strong>Q. 예약은 어떻게 하나요?</strong>
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    <p>웹사이트에서 원하시는 여행 상품을 선택한 후 예약하기 버튼을 클릭하여 예약하실 수 있습니다.</p>
                                    <p>예약 완료 후 예약 확인서가 이메일로 발송됩니다.</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    <strong>Q. 예약 취소는 언제까지 가능한가요?</strong>
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    <p>여행 출발일 기준으로 취소 정책이 다릅니다:</p>
                                    <ul>
                                        <li>출발 7일 전: 전액 환불</li>
                                        <li>출발 3~6일 전: 20% 수수료</li>
                                        <li>출발 1~2일 전: 50% 수수료</li>
                                        <li>출발 당일: 환불 불가</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    <strong>Q. 포인트는 어떻게 사용하나요?</strong>
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    <p>포인트는 다음과 같이 적립되고 사용됩니다:</p>
                                    <ul>
                                        <li><strong>적립:</strong> 리뷰 작성 시 100포인트 지급</li>
                                        <li><strong>사용:</strong> 예약 시 현금처럼 사용 가능</li>
                                        <li><strong>출금:</strong> 마이페이지에서 출금 신청 가능</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                    <strong>Q. 여행자 보험은 포함되어 있나요?</strong>
                                </button>
                            </h2>
                            <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    <p>네, 모든 해외여행 상품에는 여행자 보험이 포함되어 있습니다.</p>
                                    <p>보험 내용:</p>
                                    <ul>
                                        <li>해외여행 상해보험: 최대 1억원</li>
                                        <li>해외여행 질병보험: 최대 3천만원</li>
                                        <li>휴대품 손해보험: 최대 50만원</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                    <strong>Q. 결제 방법은 어떤 것들이 있나요?</strong>
                                </button>
                            </h2>
                            <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    <p>다양한 결제 방법을 지원합니다:</p>
                                    <ul>
                                        <li>신용카드 (국내 모든 카드사)</li>
                                        <li>계좌이체</li>
                                        <li>포인트 사용</li>
                                        <li>무통장 입금</li>
                                    </ul>
                                    <p class="text-muted">결제는 안전한 PG사를 통해 처리됩니다.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                `
            },
            terms: {
                title: '이용약관',
                icon: 'bi-file-text',
                content: `
                    <div class="text-center mb-4">
                        <i class="bi bi-file-text display-1 text-primary mb-3"></i>
                        <h4>이용약관</h4>
                        <p class="text-muted">서비스 이용 시 준수해야 할 약관입니다.</p>
                    </div>
                    
                    <div class="terms-content">
                        <h5>제1조 (목적)</h5>
                        <p>이 약관은 <?php echo getSetting('COMPANY_NAME');?>(이하 "회사")가 제공하는 여행 서비스(이하 "서비스")의 이용과 관련하여 회사와 이용자 간의 권리, 의무 및 책임사항, 기타 필요한 사항을 규정함을 목적으로 합니다.</p>
                        
                        <hr>
                        
                        <h5>제2조 (정의)</h5>
                        <p>이 약관에서 사용하는 용어의 정의는 다음과 같습니다:</p>
                        <ol>
                            <li>"서비스"란 회사가 제공하는 여행 관련 모든 서비스를 의미합니다.</li>
                            <li>"이용자"란 이 약관에 따라 회사가 제공하는 서비스를 받는 회원 및 비회원을 말합니다.</li>
                            <li>"회원"이란 회사에 개인정보를 제공하여 회원등록을 한 자로서, 회사의 정보를 지속적으로 제공받으며, 회사가 제공하는 서비스를 계속적으로 이용할 수 있는 자를 말합니다.</li>
                        </ol>
                        
                        <hr>
                        
                        <h5>제3조 (약관의 게시와 개정)</h5>
                        <p>① 회사는 이 약관의 내용을 이용자가 쉽게 알 수 있도록 서비스 초기 화면에 게시합니다.</p>
                        <p>② 회사는 약관의 규제에 관한 법률, 정보통신망 이용촉진 및 정보보호 등에 관한 법률(이하 "정보통신망법") 등 관련법을 위배하지 않는 범위에서 이 약관을 개정할 수 있습니다.</p>
                        
                        <hr>
                        
                        <h5>제4조 (서비스의 제공 및 변경)</h5>
                        <p>① 회사는 다음과 같은 업무를 수행합니다:</p>
                        <ol>
                            <li>여행 상품 정보 제공 및 예약 서비스</li>
                            <li>여행 관련 부대 서비스 제공</li>
                            <li>기타 회사가 정하는 업무</li>
                        </ol>
                        
                        <hr>
                        
                        <h5>제5조 (서비스 이용계약의 성립)</h5>
                        <p>① 이용계약은 이용자가 약관의 내용에 대하여 동의를 하고 서비스 이용신청을 한 후 회사가 이러한 신청에 대하여 승낙함으로써 성립합니다.</p>
                        <p>② 회사는 다음 각 호에 해당하는 신청에 대하여는 승낙을 하지 않을 수 있습니다:</p>
                        <ol>
                            <li>실명이 아니거나 타인의 명의를 이용한 경우</li>
                            <li>허위의 정보를 기재하거나, 회사가 제시하는 내용을 기재하지 않은 경우</li>
                            <li>기타 회사가 정한 이용신청요건이 미비한 경우</li>
                        </ol>
                        
                        <hr>
                        
                        <h5>제6조 (개인정보보호)</h5>
                        <p>회사는 이용자의 개인정보를 보호하기 위하여 정보통신망법 및 개인정보보호법 등 관련 법령에서 정하는 바를 준수하며, 개인정보처리방침을 별도로 정하여 이를 준수합니다.</p>
                        
                        <hr>
                        
                        <div class="text-center mt-4">
                            <p class="text-muted">시행일자: 2025년 1월 1일</p>
                        </div>
                    </div>
                `
            },
            privacy: {
                title: '개인정보처리방침',
                icon: 'bi-shield-lock',
                content: `
                    <div class="text-center mb-4">
                        <i class="bi bi-shield-lock display-1 text-primary mb-3"></i>
                        <h4>개인정보처리방침</h4>
                        <p class="text-muted">개인정보 수집 및 이용에 관한 안내입니다.</p>
                    </div>
                    
                    <div class="privacy-content">
                        <h5>1. 개인정보의 처리 목적</h5>
                        <p><?php echo getSetting('COMPANY_NAME');?>(이하 "회사")는 다음의 목적을 위하여 개인정보를 처리합니다. 처리하고 있는 개인정보는 다음의 목적 이외의 용도로는 이용되지 않으며, 이용 목적이 변경되는 경우에는 개인정보보호법 제18조에 따라 별도의 동의를 받는 등 필요한 조치를 이행할 예정입니다.</p>
                        
                        <ul>
                            <li>홈페이지 회원가입 및 관리</li>
                            <li>재화 또는 서비스 제공</li>
                            <li>마케팅 및 광고에의 활용</li>
                        </ul>
                        
                        <hr>
                        
                        <h5>2. 개인정보의 처리 및 보유기간</h5>
                        <p>① 회사는 정보주체로부터 개인정보를 수집할 때 동의받은 개인정보 보유·이용기간 또는 법령에 따른 개인정보 보유·이용기간 내에서 개인정보를 처리·보유합니다.</p>
                        
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>처리목적</th>
                                    <th>보유기간</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>홈페이지 회원가입 및 관리</td>
                                    <td>회원 탈퇴 시까지</td>
                                </tr>
                                <tr>
                                    <td>재화 또는 서비스 제공</td>
                                    <td>재화·서비스 공급완료 및 요금결제·정산 완료시까지</td>
                                </tr>
                                <tr>
                                    <td>마케팅 및 광고에의 활용</td>
                                    <td>동의철회 시까지</td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <hr>
                        
                        <h5>3. 개인정보의 제3자 제공</h5>
                        <p>① 회사는 정보주체의 동의, 법률의 특별한 규정 등 개인정보보호법 제17조 및 제18조에 해당하는 경우에만 개인정보를 제3자에게 제공합니다.</p>
                        
                        <p>② 회사는 다음과 같이 개인정보를 제3자에게 제공하고 있습니다:</p>
                        <ul>
                            <li><strong>제공받는 자:</strong> 여행 관련 협력업체</li>
                            <li><strong>제공목적:</strong> 여행 서비스 제공</li>
                            <li><strong>제공항목:</strong> 성명, 연락처, 이메일</li>
                            <li><strong>보유기간:</strong> 서비스 제공 완료 시까지</li>
                        </ul>
                        
                        <hr>
                        
                        <h5>4. 개인정보처리 위탁</h5>
                        <p>① 회사는 원활한 개인정보 업무처리를 위하여 다음과 같이 개인정보 처리업무를 위탁하고 있습니다:</p>
                        
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>위탁업체</th>
                                    <th>위탁업무</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>결제대행업체</td>
                                    <td>결제 처리 및 배송</td>
                                </tr>
                                <tr>
                                    <td>SMS/이메일 발송업체</td>
                                    <td>예약확인 및 마케팅 정보 발송</td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <hr>
                        
                        <h5>5. 정보주체의 권리·의무 및 행사방법</h5>
                        <p>① 정보주체는 회사에 대해 언제든지 다음 각 호의 개인정보 보호 관련 권리를 행사할 수 있습니다:</p>
                        <ol>
                            <li>개인정보 처리현황 통지요구</li>
                            <li>오류 등이 있을 경우 정정·삭제 요구</li>
                            <li>처리정지 요구</li>
                        </ol>
                        
                        <hr>
                        
                        <h5>6. 개인정보 보호책임자</h5>
                        <p>회사는 개인정보 처리에 관한 업무를 총괄해서 책임지고, 개인정보 처리와 관련한 정보주체의 불만처리 및 피해구제 등을 위하여 아래와 같이 개인정보 보호책임자를 지정하고 있습니다:</p>
                        
                        <div class="card">
                            <div class="card-body">
                                <p><strong>개인정보 보호책임자</strong></p>
                                <ul class="list-unstyled">
                                    <li>성명: <?php echo h(getSetting('COMPANY_CEO')); ?></li>
                                    <li>연락처: <?php echo h(getSetting('COMPANY_PHONE')); ?></li>
                                    <li>이메일: <?php echo h(getSetting('COMPANY_EMAIL')); ?></li>
                                </ul>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="text-center mt-4">
                            <p class="text-muted">이 개인정보처리방침은 2025년 1월 1일부터 적용됩니다.</p>
                        </div>
                    </div>
                `
            }
        };
        
        // 서비스 모달 요소들
        const serviceModal = document.getElementById('serviceModal');
        const serviceModalTitle = document.getElementById('serviceModalLabel');
        const serviceModalBody = document.getElementById('serviceModalBody');
        
        // 서비스 모달 버튼 클릭 이벤트
        document.querySelectorAll('.service-modal-btn').forEach(button => {
            button.addEventListener('click', function() {
                const serviceType = this.getAttribute('data-service');
                const service = serviceContent[serviceType];
                
                if (service) {
                    // 모달 제목과 내용 설정
                    serviceModalTitle.innerHTML = '<i class="' + service.icon + ' me-2"></i>' + service.title;
                    serviceModalBody.innerHTML = service.content;
                    
                    // 모달 표시
                    const bootstrapModal = new bootstrap.Modal(serviceModal);
                    bootstrapModal.show();
                }
            });
        });
    });
    </script>

    
<!-- 고객지원 모달 전용 스타일 -->
<!-- 고객지원 모달 전용 스타일 - 민트 그린 테마 -->
<style>
.service-modal-btn {
    border: none !important;
    text-decoration: none !important;
    font-size: inherit;
    padding: 0 !important;
    transition: color 0.3s ease;
}

.service-modal-btn:hover {
    color: #34d399 !important; /* 밝은 민트 */
    text-decoration: underline !important;
}

.terms-content, .privacy-content {
    text-align: left;
    line-height: 1.6;
}

.terms-content h5, .privacy-content h5 {
    color: #10b981; /* 메인 민트 */
    margin-top: 2rem;
    margin-bottom: 1rem;
}

.terms-content p, .privacy-content p {
    margin-bottom: 1rem;
}

.terms-content ul, .privacy-content ul {
    margin-bottom: 1rem;
    padding-left: 1.5rem;
}

.terms-content ol, .privacy-content ol {
    margin-bottom: 1rem;
    padding-left: 1.5rem;
}

#serviceModal .modal-body {
    max-height: 70vh;
    overflow-y: auto;
}

/* 서비스 모달 아이콘 색상 */
#serviceModal .text-primary {
    color: #10b981 !important;
}

/* 서비스 모달 카드 호버 효과 */
#serviceModal .card {
    transition: all 0.3s ease;
}

#serviceModal .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.15);
}

/* FAQ 아코디언 스타일 */
#faqAccordion .accordion-button:not(.collapsed) {
    background-color: #d1fae5;
    color: #10b981;
}

#faqAccordion .accordion-button:focus {
    box-shadow: 0 0 0 0.25rem rgba(16, 185, 129, 0.25);
}

/* 테이블 헤더 색상 */
.table thead th {
    background-color: #ecfdf5;
    color: #059669;
}

/* 인증서류 모달 헤더 */
#certificateModal .modal-header {
    background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
}

/* 다운로드 버튼 */
#downloadCertificate {
    background-color: #10b981;
    border-color: #10b981;
}

#downloadCertificate:hover {
    background-color: #059669;
    border-color: #059669;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(16, 185, 129, 0.2);
}

/* 인증서류 버튼 스타일 */
.certificate-btn {
    color: #cbd5e1 !important;
    transition: all 0.3s ease;
}

.certificate-btn:hover {
    color: #34d399 !important;
    transform: translateY(-2px);
}

/* 푸터 개선 스타일 */
footer.bg-dark {
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%) !important;
    border-top: 3px solid #10b981;
}

/* 푸터 제목 스타일 */
footer h5 {
    color: #34d399;
    font-weight: 600;
    margin-bottom: 1.25rem;
    position: relative;
    padding-bottom: 0.5rem;
}

footer h5::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 40px;
    height: 2px;
    background-color: #10b981;
}

/* 푸터 링크 스타일 */
.footer-links a {
    color: #cbd5e1;
    transition: all 0.3s ease;
    display: inline-block;
}

.footer-links a:hover {
    color: #34d399;
    transform: translateX(5px);
}

/* 회사 정보 아이콘 색상 */
footer .bi {
    color: #34d399;
}

/* 뉴스레터 입력 그룹 */
footer .input-group {
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
    border-radius: 50px;
    overflow: hidden;
}

footer .input-group .form-control {
    background-color: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: white;
    padding: 0.75rem 1.25rem;
}

footer .input-group .form-control::placeholder {
    color: rgba(255, 255, 255, 0.6);
}

footer .input-group .form-control:focus {
    background-color: rgba(255, 255, 255, 0.15);
    border-color: #10b981;
    box-shadow: none;
    color: white;
}

footer .input-group-text {
    background-color: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

footer .input-group .btn-primary {
    background-color: #10b981;
    border: none;
    padding: 0.75rem 1.5rem;
    font-weight: 500;
}

footer .input-group .btn-primary:hover {
    background-color: #34d399;
}

/* 소셜 아이콘 스타일 */
.social-icon {
    width: 40px;
    height: 40px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background-color: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    transition: all 0.3s ease;
    font-size: 1.1rem;
}

.social-icon:hover {
    background-color: #10b981;
    transform: translateY(-3px);
    color: white !important;
}

@media (max-width: 767.98px) {
    .certificate-links {
        flex-direction: column;
        align-items: stretch;
        width: 100%;
        margin-top: 1rem;
    }
    
    .certificate-btn {
        margin-bottom: 0.5rem;
        text-align: center;
        padding: 0.5rem !important;
        border-radius: 6px;
        background-color: rgba(255, 255, 255, 0.05);
    }
    
    .certificate-btn:last-child {
        margin-bottom: 0;
    }
    
    footer h5 {
        font-size: 1.2rem;
    }
    
    footer h5::after {
        width: 30px;
    }
    
    .social-icon {
        width: 35px;
        height: 35px;
        font-size: 1rem;
    }
}
</style>
<script src="https://plugin-code.salesmartly.com/js/project_402021_413307_1753255624.js"></script>
</body>
</html>