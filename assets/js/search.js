/**
 * 검색 및 필터 관련 JavaScript 함수
 * 파일명: search.js
 * 위치: /var/www/html/travel/assets/js/search.js
 * 기능: 검색 페이지 기능 향상을 위한 JavaScript 함수 모음
 * 작성일: 2025-05-20
 */

// ===================================
// 필터 폼 관련 기능
// ===================================

/* 필터 폼 제출 전 유효성 검사 */
function validateFilterForm(formId) {
    const form = document.getElementById(formId || 'searchFilterForm');
    if (!form) return true;
    
    const minPrice = parseInt(form.querySelector('[name="min_price"]').value) || 0;
    const maxPrice = parseInt(form.querySelector('[name="max_price"]').value) || 0;
    
    // 최소 가격이 최대 가격보다 큰 경우 체크
    if (maxPrice > 0 && minPrice > maxPrice) {
        alert('최소 가격이 최대 가격보다 클 수 없습니다.');
        return false;
    }
    
    return true;
}

// 필터 폼 제출 이벤트 처리
document.addEventListener('DOMContentLoaded', function() {
    // PC 필터 폼
    const filterForm = document.getElementById('searchFilterForm');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            if (!validateFilterForm('searchFilterForm')) {
                e.preventDefault();
            }
        });
    }
    
    // 모바일 필터 폼
    const mobileFilterForm = document.getElementById('mobileSearchFilterForm');
    if (mobileFilterForm) {
        mobileFilterForm.addEventListener('submit', function(e) {
            if (!validateFilterForm('mobileSearchFilterForm')) {
                e.preventDefault();
            }
        });
    }
    
    // 필터 변경시 자동 제출 설정 (선택사항)
    const autoSubmitFilters = [
        'destinationFilter', 
        'regionFilter', 
        'categoryFilter', 
        'sortFilter', 
        'featuredFilter'
    ];
    
    autoSubmitFilters.forEach(filterId => {
        const filterElement = document.getElementById(filterId);
        if (filterElement) {
            // select 요소는 change 이벤트, checkbox는 click 이벤트
            const eventType = filterElement.type === 'checkbox' ? 'click' : 'change';
            
            filterElement.addEventListener(eventType, function() {
                if (validateFilterForm('searchFilterForm')) {
                    filterForm.submit();
                }
            });
        }
    });
});

// ===================================
// 가격 슬라이더 기능
// ===================================

/**
 * 가격 범위 슬라이더 초기화 함수
 * @param {string} sliderId - 슬라이더 요소 ID
 * @param {string} minInputId - 최소 가격 입력 필드 ID
 * @param {string} maxInputId - 최대 가격 입력 필드 ID
 */
function initPriceRangeSlider(sliderId, minInputId, maxInputId) {
    const sliderElement = document.getElementById(sliderId);
    if (!sliderElement) return;
    
    const minInput = document.getElementById(minInputId);
    const maxInput = document.getElementById(maxInputId);
    
    if (!minInput || !maxInput) return;
    
    // 최소/최대 가격 설정
    const minValue = parseInt(minInput.value) || 0;
    const maxValue = parseInt(maxInput.value) || 10000000;
    
    // noUiSlider 초기화
    if (typeof noUiSlider !== 'undefined') {
        // 이미 슬라이더가 초기화되어 있으면 제거
        if (sliderElement.noUiSlider) {
            sliderElement.noUiSlider.destroy();
        }
        
        noUiSlider.create(sliderElement, {
            start: [minValue, maxValue],
            connect: true,
            step: 10000,
            range: {
                'min': 0,
                'max': 10000000
            },
            format: {
                to: function(value) {
                    return Math.round(value);
                },
                from: function(value) {
                    return Number(value);
                }
            }
        });
        
        // 슬라이더 값 변경 시 입력 필드 업데이트
        sliderElement.noUiSlider.on('update', function(values, handle) {
            const value = values[handle];
            if (handle === 0) {
                minInput.value = value;
            } else {
                maxInput.value = value;
            }
        });
        
        // 입력 필드 변경 시 슬라이더 업데이트
        minInput.addEventListener('change', function() {
            sliderElement.noUiSlider.set([this.value, null]);
        });
        
        maxInput.addEventListener('change', function() {
            sliderElement.noUiSlider.set([null, this.value]);
        });
    }
}

// ===================================
// 모바일 필터 기능
// ===================================

/**
 * 모바일 필터 초기화
 */
function initMobileFilter() {
    const originalForm = document.getElementById('searchFilterForm');
    const mobileContainer = document.getElementById('mobileFilterContainer');
    
    if (originalForm && mobileContainer) {
        // 기존 내용 제거
        mobileContainer.innerHTML = '';
        
        // 폼 복제 및 삽입
        const clonedForm = originalForm.cloneNode(true);
        clonedForm.id = 'mobileSearchFilterForm';
        mobileContainer.appendChild(clonedForm);
        
        // 모바일 가격 슬라이더 요소 ID 변경
        const mobileSlider = mobileContainer.querySelector('#priceRangeSlider');
        if (mobileSlider) {
            mobileSlider.id = 'mobilePriceRangeSlider';
            
            // 모바일 입력 필드 ID 업데이트
            const mobileMinPrice = mobileContainer.querySelector('#minPrice');
            const mobileMaxPrice = mobileContainer.querySelector('#maxPrice');
            
            if (mobileMinPrice && mobileMaxPrice) {
                mobileMinPrice.id = 'mobileMinPrice';
                mobileMaxPrice.id = 'mobileMaxPrice';
                
                // 모바일 슬라이더 초기화
                setTimeout(() => {
                    initPriceRangeSlider('mobilePriceRangeSlider', 'mobileMinPrice', 'mobileMaxPrice');
                }, 100);
            }
        }
        
        // 모바일 폼 제출 이벤트 설정
        clonedForm.addEventListener('submit', function(e) {
            if (!validateFilterForm('mobileSearchFilterForm')) {
                e.preventDefault();
            }
        });
    }
}

// 페이지 로드 시 실행
document.addEventListener('DOMContentLoaded', function() {
    // 필터 오프캔버스 이벤트 리스너 설정
    const filterOffcanvas = document.getElementById('filterOffcanvas');
    if (filterOffcanvas) {
        filterOffcanvas.addEventListener('shown.bs.offcanvas', function() {
            initMobileFilter();
        });
    }
    
    // PC 가격 슬라이더 초기화
    setTimeout(() => {
        initPriceRangeSlider('priceRangeSlider', 'minPrice', 'maxPrice');
    }, 100);
});

// ===================================
// 검색 결과 관련 기능
// ===================================

/**
 * 로딩 스피너 표시/숨김 함수
 * @param {boolean} show - true: 표시, false: 숨김
 */
function toggleLoadingSpinner(show) {
    let spinner = document.getElementById('loadingSpinner');
    
    if (!spinner && show) {
        // 스피너 요소 생성
        spinner = document.createElement('div');
        spinner.id = 'loadingSpinner';
        spinner.className = 'position-fixed top-0 start-0 w-100 h-100 d-flex justify-content-center align-items-center bg-white bg-opacity-75';
        spinner.style.zIndex = '9999';
        spinner.innerHTML = `
            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                <span class="visually-hidden">로딩 중...</span>
            </div>
        `;
        document.body.appendChild(spinner);
    } else if (spinner && !show) {
        // 스피너 요소 제거
        spinner.remove();
    }
}

// 페이지 전환 시 로딩 표시
document.addEventListener('DOMContentLoaded', function() {
    // 링크 클릭 이벤트 처리
    document.querySelectorAll('a[href^="' + window.location.origin + '"]').forEach(link => {
        link.addEventListener('click', function() {
            // 같은 페이지 내 앵커 링크는 제외
            if (this.getAttribute('href').indexOf('#') === -1) {
                toggleLoadingSpinner(true);
            }
        });
    });
    
    // 폼 제출 이벤트 처리
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function() {
            // 비동기 폼은 제외
            if (!this.hasAttribute('data-async')) {
                toggleLoadingSpinner(true);
            }
        });
    });
});

// ===================================
// 기타 UI 개선 기능
// ===================================

// 스크롤 위치 기억 및 복원
document.addEventListener('DOMContentLoaded', function() {
    // 스크롤 위치 복원
    if (sessionStorage.getItem('scrollPosition')) {
        const scrollPosition = parseInt(sessionStorage.getItem('scrollPosition'));
        window.scrollTo(0, scrollPosition);
        sessionStorage.removeItem('scrollPosition');
    }
    
    // 페이지네이션 링크 클릭 시 스크롤 위치 저장
    document.querySelectorAll('.pagination .page-link').forEach(link => {
        link.addEventListener('click', function() {
            sessionStorage.setItem('scrollPosition', window.scrollY);
        });
    });
});

// 이미지 지연 로딩
document.addEventListener('DOMContentLoaded', function() {
    if ('loading' in HTMLImageElement.prototype) {
        // 브라우저가 loading="lazy" 지원
        document.querySelectorAll('img[data-src]').forEach(img => {
            img.src = img.dataset.src;
            img.loading = 'lazy';
        });
    } else {
        // Intersection Observer를 사용한 대체 구현
        const imgObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    observer.unobserve(img);
                }
            });
        });
        
        document.querySelectorAll('img[data-src]').forEach(img => {
            imgObserver.observe(img);
        });
    }
});