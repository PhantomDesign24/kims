/*
 * 파일명: category-slider.js
 * 위치: /var/www/html/travel/assets/js/category-slider.js
 * 기능: 카테고리 슬라이더 초기화 스크립트
 * 작성일: 2025-05-20
 */

// ===================================
// 카테고리 슬라이더 초기화
// ===================================

/* 문서 로드 완료 시 실행 */
document.addEventListener('DOMContentLoaded', function() {
    // 카테고리 슬라이더 초기화
    initCategorySlider();
});

/* 카테고리 스와이퍼 초기화 함수 */
function initCategorySlider() {
    // Swiper 객체가 있는지 확인
    if (typeof Swiper === 'undefined') {
        console.error('Swiper 라이브러리가 로드되지 않았습니다.');
        return;
    }

    // 카테고리 슬라이더 초기화
    const categorySwiper = new Swiper('#categorySwiper', {
        // 기본 설정
        slidesPerView: 1,
        spaceBetween: 20,
        loop: false,
        grabCursor: true,
        
        // 자동 재생 (선택 사항)
        autoplay: {
            delay: 5000,
            disableOnInteraction: false,
            pauseOnMouseEnter: true,
        },
        
        // 페이지네이션
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
        },
        
        // 내비게이션 버튼
        navigation: {
            nextEl: '#categoryNext',
            prevEl: '#categoryPrev',
        },
        
        // 반응형 설정
        breakpoints: {
            // 576px 이상일 때
            576: {
                slidesPerView: 2,
                spaceBetween: 20,
            },
            // 768px 이상일 때
            768: {
                slidesPerView: 3,
                spaceBetween: 20,
            },
            // 992px 이상일 때
            992: {
                slidesPerView: 3,
                spaceBetween: 20,
            },
            // 1200px 이상일 때
            1200: {
                slidesPerView: 4,
                spaceBetween: 20,
            },
        },
        
        // 접근성 향상을 위한 설정
        a11y: {
            prevSlideMessage: '이전 카테고리',
            nextSlideMessage: '다음 카테고리',
            firstSlideMessage: '첫 번째 카테고리',
            lastSlideMessage: '마지막 카테고리',
            paginationBulletMessage: '{{index}}번째 카테고리로 이동',
        },
        
        // 이펙트 설정 (선택 사항)
        effect: 'slide', // 'slide', 'fade', 'cube', 'coverflow', 'flip'
        
        // LazyLoading 설정
        lazy: {
            loadPrevNext: true,
            loadPrevNextAmount: 2,
        },
    });
    
    // 슬라이더 이벤트 리스너 (선택 사항)
    categorySwiper.on('slideChange', function() {
        // 슬라이드 변경 시 추가 작업 가능
        // console.log('현재 슬라이드 인덱스:', categorySwiper.activeIndex);
    });
}