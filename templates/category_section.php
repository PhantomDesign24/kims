<?/*
 * 파일명: category_section.php
 * 위치: /var/www/html/travel/templates/category_section.php
 * 기능: 메인 페이지의 여행 카테고리 섹션
 * 작성일: 2025-05-20
 */

/* 카테고리 섹션 - 개선된 디자인 */
?>
<section class="categories my-5 py-4">
    <div class="container">
        <div class="row mb-4 align-items-center">
            <div class="col-md-8">
                <h2 class="section-title text-start mb-0">인기 여행지</h2>
                <p class="text-muted">매력적인 목적지로 여행을 떠나보세요</p>
            </div>
            <div class="col-md-4 text-end">
                <a href="<?php echo SITE_URL; ?>/search.php" class="btn btn-outline-primary">
                    전체보기 <i class="bi bi-arrow-up-right ms-2"></i>
                </a>
            </div>
        </div>
        
        <div class="position-relative category-slider-container">
            <div class="swiper-container" id="categorySwiper">
                <div class="swiper-wrapper">
                    <?php 
                    // 카테고리별 이미지 매핑
                    $destinationMapping = [
                        '대만' => '1.jpg',
                        '세부' => '2.jpg',
                        '방콕/파타야' => '3.jpg',
                        '코타키나발루' => '4.jpg',
                        '다낭' => '5.jpg',
                        '푸꾸옥' => '6.jpg',
                        '발리' => '7.jpg',
                    ];
                    
                    // 카테고리별 설명 추가
                    $destinationDescriptions = [
                        '대만' => '시간 여행이 시작되는 곳',
                        '세부' => '투명한 바다와 하얀 모래사장의 환상이 펼쳐지는 곳',
                        '방콕/파타야' => '활기 넘치는 카오산 로드에서 자유로운 여행의 진수를',
                        '코타키나발루' => '세계 3대 석양, 코타키나발루의 황홀한 저녁빛',
                        '다낭' => '아름다운 해변과 산, 역사가 어우러진 완벽한 휴가',
                        '푸꾸옥' => '잊지 못할 로맨스를 위한 최적의 장소',
                        '발리' => '발리의 찬란한 일몰 아래, 꿈같은 하루',
                    ];
                    
                    $destinations = [
                        ['name' => '대만'],
                        ['name' => '세부'],
                        ['name' => '방콕/파타야'],
                        ['name' => '코타키나발루'],
                        ['name' => '다낭'],
                        ['name' => '푸꾸옥'],
                        ['name' => '발리'],
                    ];
                    
                    foreach ($destinations as $index => $destination):
                        $destinationName = $destination['name'];
                        $imageFile = isset($destinationMapping[$destinationName]) ? $destinationMapping[$destinationName] : '1.jpg';
                        $description = isset($destinationDescriptions[$destinationName]) ? $destinationDescriptions[$destinationName] : '';
                    ?>
                        <div class="swiper-slide">
                            <a href="<?php echo SITE_URL; ?>/search.php?destination=<?php echo urlencode($destinationName); ?>" class="text-decoration-none">
                                <div class="card category-card h-100 rounded-4 border-0 shadow-sm overflow-hidden">
                                    <div class="position-relative">
                                        <img src="/img/home/<?php echo htmlspecialchars($imageFile); ?>" class="card-img" alt="<?php echo htmlspecialchars($destinationName); ?>" loading="lazy">
                                        <div class="card-img-overlay d-flex flex-column justify-content-end">
                                            <div class="category-content text-center p-3">
                                                <h4 class="card-title text-white mb-2"><?php echo htmlspecialchars($destinationName); ?></h4>
                                                <p class="card-text text-white mb-3 category-description"><?php echo htmlspecialchars($description); ?></p>
                                                <button class="btn btn-light btn-sm w-100 rounded-pill">
                                                    <span class="fw-bold">더 알아보기</span>
                                                    <i class="bi bi-arrow-right ms-2"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="swiper-pagination mt-4"></div>
            </div>
            <div class="swiper-button-prev category-nav-btn" id="categoryPrev">
                <i class="bi bi-chevron-left"></i>
            </div>
            <div class="swiper-button-next category-nav-btn" id="categoryNext">
                <i class="bi bi-chevron-right"></i>
            </div>
        </div>
    </div>
</section>