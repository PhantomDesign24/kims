/*
 * 파일명: main.js
 * 위치: /var/www/html/travel/assets/js/main.js
 * 기능: 메인 자바스크립트 파일
 * 작성일: 2025-05-19
 */

// ===================================
// 문서 준비 함수
// ===================================

document.addEventListener('DOMContentLoaded', function() {
    // 툴팁 초기화
    initializeTooltips();
    
    // 폼 유효성 검사 초기화
    initializeFormValidation();
    
    // 이미지 지연 로딩
    initializeLazyLoading();
    
    // 부트스트랩 캐러셀 초기화
    initializeCarousels();
    
    // 메가메뉴 초기화
    initializeMegaMenu();
    
    // 투어 카드 이벤트
    initializeTourCards();
    
    // 별점 선택 초기화
    initializeRatingSelect();
    
    // 검색 필터 초기화
    initializeSearchFilters();
});

// ===================================
// 초기화 함수
// ===================================

/* 툴팁 초기화 */
function initializeTooltips() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/* 폼 유효성 검사 초기화 */
function initializeFormValidation() {
    // Bootstrap 폼 유효성 검사 활성화
    var forms = document.querySelectorAll('.needs-validation');
    
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
}

/* 이미지 지연 로딩 초기화 */
function initializeLazyLoading() {
    // 이미지 지연 로딩(Lazy Loading) 구현
    var lazyImages = [].slice.call(document.querySelectorAll('img.lazy'));
    
    if ('IntersectionObserver' in window) {
        let lazyImageObserver = new IntersectionObserver(function(entries, observer) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    let lazyImage = entry.target;
                    lazyImage.src = lazyImage.dataset.src;
                    lazyImage.classList.remove('lazy');
                    lazyImageObserver.unobserve(lazyImage);
                }
            });
        });
        
        lazyImages.forEach(function(lazyImage) {
            lazyImageObserver.observe(lazyImage);
        });
    } else {
        // IntersectionObserver를 지원하지 않는 브라우저 대체 처리
        let lazyImageTimeout;
        
        function lazyLoad() {
            if (lazyImageTimeout) {
                clearTimeout(lazyImageTimeout);
            }
            
            lazyImageTimeout = setTimeout(function() {
                let scrollTop = window.pageYOffset;
                lazyImages.forEach(function(lazyImage) {
                    if (lazyImage.offsetTop < window.innerHeight + scrollTop) {
                        lazyImage.src = lazyImage.dataset.src;
                        lazyImage.classList.remove('lazy');
                    }
                });
                
                if (lazyImages.length == 0) {
                    document.removeEventListener('scroll', lazyLoad);
                    window.removeEventListener('resize', lazyLoad);
                    window.removeEventListener('orientationChange', lazyLoad);
                }
            }, 20);
        }
        
        document.addEventListener('scroll', lazyLoad);
        window.addEventListener('resize', lazyLoad);
        window.addEventListener('orientationChange', lazyLoad);
    }
}

/* 캐러셀 초기화 */
function initializeCarousels() {
    var carousels = document.querySelectorAll('.carousel');
    carousels.forEach(function(carousel) {
        new bootstrap.Carousel(carousel, {
            interval: 5000,
            touch: true
        });
    });
}

/* 메가메뉴 초기화 */
function initializeMegaMenu() {
    // 모바일 메뉴에서 메가메뉴 토글
    var megaMenuToggles = document.querySelectorAll('[id^="megaMenu"]');
    
    megaMenuToggles.forEach(function(toggle) {
        toggle.addEventListener('click', function(e) {
            if (window.innerWidth < 992) {
                e.preventDefault();
                var targetId = this.getAttribute('id');
                var megaMenu = this.parentNode.querySelector('.mega-menu');
                
                if (megaMenu.style.display === 'block') {
                    megaMenu.style.display = 'none';
                } else {
                    // 다른 모든 메가메뉴 닫기
                    document.querySelectorAll('.mega-menu').forEach(function(menu) {
                        menu.style.display = 'none';
                    });
                    
                    megaMenu.style.display = 'block';
                }
            }
        });
    });
    
    // 창 크기 변경 시 모바일 메뉴 상태 초기화
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 992) {
            document.querySelectorAll('.mega-menu').forEach(function(menu) {
                menu.style.display = '';
            });
        }
    });
}

/* 투어 카드 이벤트 초기화 */
function initializeTourCards() {
    // 투어 카드 호버 효과
    var tourCards = document.querySelectorAll('.tour-card');
    
    tourCards.forEach(function(card) {
        card.addEventListener('mouseenter', function() {
            this.classList.add('shadow');
        });
        
        card.addEventListener('mouseleave', function() {
            this.classList.remove('shadow');
        });
    });
}

/* 별점 선택 초기화 */
function initializeRatingSelect() {
    var ratingSelect = document.querySelector('.rating-select');
    
    if (ratingSelect) {
        var stars = ratingSelect.querySelectorAll('i');
        var ratingInput = document.getElementById('rating');
        
        stars.forEach(function(star, index) {
            star.addEventListener('mouseenter', function() {
                // 호버 효과
                for (var i = 0; i <= index; i++) {
                    stars[i].classList.remove('bi-star');
                    stars[i].classList.add('bi-star-fill');
                }
                
                for (var i = index + 1; i < stars.length; i++) {
                    stars[i].classList.remove('bi-star-fill');
                    stars[i].classList.add('bi-star');
                }
            });
            
            star.addEventListener('click', function() {
                // 별점 선택
                ratingInput.value = index + 1;
            });
        });
        
        ratingSelect.addEventListener('mouseleave', function() {
            // 마우스가 벗어났을 때 현재 선택된 별점으로 복원
            var currentRating = parseInt(ratingInput.value) || 0;
            
            for (var i = 0; i < stars.length; i++) {
                if (i < currentRating) {
                    stars[i].classList.remove('bi-star');
                    stars[i].classList.add('bi-star-fill');
                } else {
                    stars[i].classList.remove('bi-star-fill');
                    stars[i].classList.add('bi-star');
                }
            }
        });
    }
}

/* 검색 필터 초기화 */
function initializeSearchFilters() {
    // 가격 범위 슬라이더
    var priceRangeSlider = document.getElementById('price-range');
    
    if (priceRangeSlider) {
        var priceMin = document.getElementById('price-min');
        var priceMax = document.getElementById('price-max');
        
        noUiSlider.create(priceRangeSlider, {
            start: [
                parseInt(priceMin.value) || 0,
                parseInt(priceMax.value) || 5000000
            ],
            connect: true,
            step: 10000,
            range: {
                'min': 0,
                'max': 5000000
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
        
        // 슬라이더 값 업데이트
        priceRangeSlider.noUiSlider.on('update', function(values, handle) {
            if (handle === 0) {
                priceMin.value = values[0];
                document.getElementById('price-min-display').textContent = formatNumber(values[0]) + '원';
            } else {
                priceMax.value = values[1];
                document.getElementById('price-max-display').textContent = formatNumber(values[1]) + '원';
            }
        });
    }
    
    // 필터 더보기/접기 토글
    var filterToggles = document.querySelectorAll('.filter-toggle');
    
    filterToggles.forEach(function(toggle) {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            
            var target = document.querySelector(this.getAttribute('data-target'));
            var icon = this.querySelector('i');
            
            if (target.style.display === 'none' || target.style.display === '') {
                target.style.display = 'block';
                this.textContent = '접기 ';
                icon.className = 'bi bi-chevron-up';
                this.appendChild(icon);
            } else {
                target.style.display = 'none';
                this.textContent = '더보기 ';
                icon.className = 'bi bi-chevron-down';
                this.appendChild(icon);
            }
        });
    });
}

// ===================================
// 유틸리티 함수
// ===================================

/* 숫자에 천단위 쉼표 추가 */
function formatNumber(num) {
    return num.toString().replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,');
}

/* URL 쿼리 파라미터 가져오기 */
function getQueryParam(param) {
    var searchParams = new URLSearchParams(window.location.search);
    return searchParams.get(param);
}

/* 폼 데이터를 객체로 변환 */
function formToObject(form) {
    var formData = new FormData(form);
    var obj = {};
    
    for (var key of formData.keys()) {
        obj[key] = formData.get(key);
    }
    
    return obj;
}

// ===================================
// 이벤트 핸들러
// ===================================

/* 포인트 사용 계산 */
function calculatePointUse(event) {
    var pointInput = event.target;
    var totalPrice = document.getElementById('totalPrice');
    var finalPrice = document.getElementById('finalPrice');
    var maxPoint = parseInt(document.getElementById('userPoint').value);
    
    var point = parseInt(pointInput.value) || 0;
    var price = parseInt(totalPrice.dataset.price);
    
    // 최대 포인트 체크
    if (point > maxPoint) {
        point = maxPoint;
        pointInput.value = maxPoint;
    }
    
    // 최대 가격 이상 사용 제한
    if (point > price) {
        point = price;
        pointInput.value = price;
    }
    
    // 최종 가격 계산
    var final = price - point;
    finalPrice.textContent = formatNumber(final) + '원';
    
    // 히든 필드 업데이트
    document.getElementById('used_point').value = point;
}

/* 리뷰 별점 선택 */
function selectRating(rating) {
    var stars = document.querySelectorAll('.rating-select i');
    var ratingInput = document.getElementById('rating');
    
    ratingInput.value = rating;
    
    for (var i = 0; i < stars.length; i++) {
        if (i < rating) {
            stars[i].classList.remove('bi-star');
            stars[i].classList.add('bi-star-fill');
        } else {
            stars[i].classList.remove('bi-star-fill');
            stars[i].classList.add('bi-star');
        }
    }
}

/* 투어 상품 공유하기 */
function shareTour(tourId, tourTitle) {
    // 공유할 URL 생성
    const shareUrl = `${window.location.origin}${window.location.pathname}?id=${tourId}`;
    
    // 브라우저가 공유 API를 지원하는지 확인
    if (navigator.share) {
        navigator.share({
            title: tourTitle,
            text: '오렌지투어에서 멋진 여행 상품을 확인해보세요!',
            url: shareUrl
        }).then(() => {
            console.log('공유 성공');
        }).catch((error) => {
            console.log('공유 오류:', error);
            fallbackShare(shareUrl);
        });
    } else {
        fallbackShare(shareUrl);
    }
}

/* 공유 API 미지원 시 대체 함수 */
function fallbackShare(url) {
    // 클립보드에 URL 복사
    const textarea = document.createElement('textarea');
    textarea.value = url;
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand('copy');
    document.body.removeChild(textarea);
    
    alert('URL이 클립보드에 복사되었습니다.');
}