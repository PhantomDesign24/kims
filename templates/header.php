<?php
/*
 * 파일명: header.php
 * 위치: /var/www/html/travel/templates/header.php
 * 기능: 사이트 헤더 템플릿 (전체화면 모바일 메뉴 적용)
 * 작성일: 2025-05-19
 * 수정일: 2025-05-28
 */

require_once(__DIR__ . '/../includes/functions.php');
$user = getCurrentUser();

// SEO 최적화를 위한 메타 정보 설정
$pageDescription = isset($pageDescription) ? $pageDescription : SITE_NAME . ' - 최고의 여행 상품을 만나보세요. 해외여행, 국내여행, 패키지, 자유여행, 허니문까지 다양한 상품을 제공합니다.';
$pageKeywords = isset($pageKeywords) ? $pageKeywords : '여행, 해외여행, 국내여행, 패키지여행, 자유여행, 허니문, 항공권, 호텔';
$pageImage = isset($pageImage) ? $pageImage : SITE_URL . '/assets/images/og-image.jpg';
$pageUrl = isset($pageUrl) ? $pageUrl : (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? h($pageTitle) . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    
    <!-- SEO 메타 태그 -->
    <meta name="description" content="<?php echo h($pageDescription); ?>">
    <meta name="keywords" content="<?php echo h($pageKeywords); ?>">
    <meta name="author" content="<?php echo SITE_NAME; ?>">
    
    <!-- 오픈 그래프 태그 (소셜 미디어 공유) -->
    <meta property="og:title" content="<?php echo isset($pageTitle) ? h($pageTitle) . ' - ' . SITE_NAME : SITE_NAME; ?>">
    <meta property="og:description" content="<?php echo h($pageDescription); ?>">
    <meta property="og:image" content="<?php echo $pageImage; ?>">
    <meta property="og:url" content="<?php echo $pageUrl; ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?php echo SITE_NAME; ?>">
    
    <!-- 트위터 카드 -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo isset($pageTitle) ? h($pageTitle) . ' - ' . SITE_NAME : SITE_NAME; ?>">
    <meta name="twitter:description" content="<?php echo h($pageDescription); ?>">
    <meta name="twitter:image" content="<?php echo $pageImage; ?>">
    
    <!-- 파비콘 -->
    <link rel="icon" href="<?php echo SITE_URL; ?>/favicon.ico" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo SITE_URL; ?>/favicon.ico" type="image/x-icon">
    
    <!-- 캐노니컬 태그 -->
    <link rel="canonical" href="<?php echo $pageUrl; ?>">
    
    <!-- 주요 CSS -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"></noscript>
    
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"></noscript>
    
    <!-- 중요 스타일은 인라인으로 포함 -->
    <style>
        /* 필수 스타일 */
        body { font-family: 'Noto Sans KR', sans-serif; color: #333; line-height: 1.6; }
        
        /* 색상 변수 정의 */
        :root {
            --blue-primary: #2563eb;
            --blue-secondary: #3b82f6;
            --blue-light: #dbeafe;
            --blue-dark: #1e40af;
            --blue-darker: #1e3a8a;
        }
        
        /* 기본 색상 클래스 */
        .bg-primary { background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%) !important; }
        .text-primary { color: #2563eb !important; }
        .btn-primary { 
            background-color: #2563eb; 
            border-color: #2563eb; 
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-primary:hover { 
            background-color: #1e40af; 
            border-color: #1e40af; 
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(37, 99, 235, 0.25);
        }
        .btn-outline-primary { 
            color: #2563eb; 
            border-color: #2563eb; 
        }
        .btn-outline-primary:hover { 
            background-color: #2563eb; 
            border-color: #2563eb; 
            color: white; 
        }
        
        /* 헤더 관련 스타일 */
        header { 
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); 
        }
        
        /* 헤더 컴팩트하게 */
        header .container {
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
        }
        

        
        /* 드롭다운 메뉴 스타일 */
        .custom-dropdown {
            position: relative;
            display: inline-block;
        }
        
        .custom-dropdown-toggle {
            color: white;
            text-decoration: none;
            padding: 0.4rem 0.8rem;
            display: inline-block;
            border-radius: 20px;
            transition: all 0.2s ease;
            font-size: 0.95rem;
        }
        
        .custom-dropdown-toggle:hover,
        .custom-dropdown-toggle:focus {
            color: white;
            text-decoration: none;
            background-color: rgba(255, 255, 255, 0.15);
        }
        
        .custom-dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            z-index: 1000;
            display: none;
            min-width: 10rem;
            padding: 0.5rem 0;
            margin: 0.125rem 0 0;
            font-size: 1rem;
            color: #212529;
            text-align: left;
            list-style: none;
            background-color: #fff;
            background-clip: padding-box;
            border: 1px solid rgba(0,0,0,.15);
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .custom-dropdown-menu.show {
            display: block;
        }
        
        .custom-dropdown-item {
            display: block;
            width: 100%;
            padding: 0.25rem 1.5rem;
            clear: both;
            font-weight: 400;
            color: #212529;
            text-align: inherit;
            white-space: nowrap;
            background-color: transparent;
            border: 0;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        
        .custom-dropdown-item:hover,
        .custom-dropdown-item:focus {
            color: #16181b;
            text-decoration: none;
            background-color: #f8f9fa;
        }
        
        .custom-dropdown-divider {
            height: 0;
            margin: 0.5rem 0;
            overflow: hidden;
            border-top: 1px solid #e9ecef;
        }
        
        /* 배지 스타일 */
        .badge.bg-warning {
            background-color: #fbbf24 !important;
            color: #92400e !important;
            font-weight: 600;
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-size: 0.75rem;
        }
        
        /* 모바일 메뉴 토글 버튼 스타일 */
        .mobile-menu-toggle {
            background: transparent;
            border: none;
            padding: 0.5rem;
            cursor: pointer;
            display: none;
            z-index: 2000;
            position: relative;
        }
        
        @media (max-width: 991.98px) {
            .mobile-menu-toggle {
                display: block;
            }
            
            /* 모바일에서 검색창 숨기기 */
            .search-form.d-block {
                display: none !important;
            }
            
            /* 모바일 로고 크기 */
            .site-logo .fs-4 {
                font-size: 1.25rem !important;
            }
        }
        
        @media (min-width: 992px) {
            .fullscreen-menu {
                display: none !important;
            }
            
            .mobile-menu-toggle {
                display: none !important;
            }
        }
        
        /* 햄버거 아이콘 */
        .hamburger-icon {
            width: 20px;
            height: 16px;
            position: relative;
            margin: 0;
            transform: rotate(0deg);
            transition: .5s ease-in-out;
            cursor: pointer;
        }
        
        .hamburger-icon span {
            display: block;
            position: absolute;
            height: 2px;
            width: 100%;
            background: #fff;
            border-radius: 3px;
            opacity: 1;
            left: 0;
            transform: rotate(0deg);
            transition: .25s ease-in-out;
        }
        
        .hamburger-icon span:nth-child(1) {
            top: 0px;
        }
        
        .hamburger-icon span:nth-child(2),
        .hamburger-icon span:nth-child(3) {
            top: 7px;
        }
        
        .hamburger-icon span:nth-child(4) {
            top: 14px;
        }
        
        /* 닫기 아이콘 변환 애니메이션 */
        .hamburger-icon.open span:nth-child(1) {
            top: 7px;
            width: 0%;
            left: 50%;
        }
        
        .hamburger-icon.open span:nth-child(2) {
            transform: rotate(45deg);
        }
        
        .hamburger-icon.open span:nth-child(3) {
            transform: rotate(-45deg);
        }
        
        .hamburger-icon.open span:nth-child(4) {
            top: 7px;
            width: 0%;
            left: 50%;
        }
        
        /* 전체화면 모바일 메뉴 기본 스타일 */
        .fullscreen-menu {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: #fff;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transform: translateX(-100%);
            transition: transform 0.3s ease, opacity 0.3s, visibility 0.3s;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        
        .fullscreen-menu.active {
            opacity: 1;
            visibility: visible;
            transform: translateX(0);
        }
        
        /* 메뉴 열렸을 때 스크롤 방지 */
        body.menu-open {
            overflow: hidden;
        }
        
        /* 전체화면 메뉴 헤더 */
        .fullscreen-menu-header {
            background-color: #2563eb;
        }
        
        /* 사용자 포인트 색상 */
        .user-points {
            color: #2563eb;
        }
        
        /* 메뉴 아이템 호버 */
        .fullscreen-menu-item a:hover,
        .fullscreen-menu-item a:focus {
            color: #2563eb;
        }
        
        .fullscreen-menu-item a.active {
            background-color: #dbeafe;
            color: #2563eb;
        }
        
        /* 액션 버튼 */
        .user-action-btn.primary {
            background-color: #2563eb;
        }
        
        .user-action-btn.primary:hover {
            background-color: #1e40af;
        }
        
        /* 모바일에서 헤더 더 컴팩트하게 */
        @media (max-width: 767.98px) {
            header .container {
                padding-top: 0.4rem;
                padding-bottom: 0.4rem;
            }
        }
    </style>
    
    <!-- 메인 CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/styles.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/fullscreen-menu.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/blue-theme.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/navbar-redesign.css">
    
    <!-- 추가 CSS (필요한 경우) -->
    <?php if (isset($extraCSS)): ?>
        <?php foreach ($extraCSS as $css): ?>
            <link rel="preload" href="<?php echo $css; ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
            <noscript><link rel="stylesheet" href="<?php echo $css; ?>"></noscript>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- 구조화된 데이터 (Schema.org) -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "TravelAgency",
        "name": "<?php echo SITE_NAME; ?>",
        "url": "<?php echo SITE_URL; ?>",
        "logo": "<?php echo SITE_URL; ?>/assets/images/logo.png",
        "description": "<?php echo h($pageDescription); ?>",
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "테헤란로 123",
            "addressLocality": "강남구",
            "addressRegion": "서울특별시",
            "postalCode": "06133",
            "addressCountry": "KR"
        },
        "telephone": "02-123-4567",
        "email": "<?php echo SITE_EMAIL; ?>"
    }
    </script>
    
    <!-- JavaScript 파일 - jQuery -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
</head>
<body>
    <!-- 헤더 -->
    <header class="bg-primary text-white">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-between py-3">
                <div class="site-logo">
                    <a href="<?php echo SITE_URL; ?>" class="d-flex align-items-center text-white text-decoration-none">
                        <span class="fs-4 fw-bold"><?php echo SITE_NAME; ?></span>
                    </a>
                </div>
                
                <div class="search-form flex-grow-1 mx-3 d-block">
                    <form action="<?php echo SITE_URL; ?>/search.php" method="GET" class="d-flex">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-search text-primary"></i>
                            </span>
                            <input type="text" name="search" class="form-control border-start-0" placeholder="여행 상품 검색...">
                            <button type="submit" class="btn btn-light">검색</button>
                        </div>
                    </form>
                </div>
                
<!-- 수정된 헤더 우측 영역 HTML -->
<div class="header-right d-flex align-items-center">
    <!-- 데스크톱 사용자 메뉴 -->
    <ul class="nav d-none d-lg-flex align-items-center">
        <?php if ($user): ?>
            <li class="nav-item custom-dropdown">
                <a class="nav-link custom-dropdown-toggle" href="#" id="userDropdown">
                    <i class="bi bi-person-circle me-2"></i>
                    <?php echo h($user['name']); ?> 님
                    <span class="badge bg-warning text-dark ms-2"><?php echo number_format($user['point']); ?>P</span>
                </a>
                <ul class="custom-dropdown-menu">
                    <li><a class="custom-dropdown-item" href="<?php echo SITE_URL; ?>/mypage.php">마이페이지</a></li>
                    <li><a class="custom-dropdown-item" href="<?php echo SITE_URL; ?>/mypage.php?tab=bookings">예약 내역</a></li>
                    <li><a class="custom-dropdown-item" href="<?php echo SITE_URL; ?>/mypage.php?tab=reviews">내 리뷰</a></li>
                    <li><a class="custom-dropdown-item" href="<?php echo SITE_URL; ?>/mypage.php?tab=points">포인트 내역</a></li>
                    <?php if (isAdmin()): ?>
                        <li><div class="custom-dropdown-divider"></div></li>
                        <li><a class="custom-dropdown-item" href="<?php echo SITE_URL; ?>/admin/">관리자 페이지</a></li>
                    <?php endif; ?>
                    <li><div class="custom-dropdown-divider"></div></li>
                    <li><a class="custom-dropdown-item" href="<?php echo SITE_URL; ?>/logout.php">로그아웃</a></li>
                </ul>
            </li>
        <?php else: ?>
            <li class="nav-item">
                <a href="<?php echo SITE_URL; ?>/login.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i>로그인
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-light btn-sm text-primary">
                    <i class="bi bi-person-plus me-1"></i>회원가입
                </a>
            </li>
        <?php endif; ?>
    </ul>
    
    <!-- 모바일 메뉴 토글 버튼 -->
    <button id="mobileMenuToggle" class="mobile-menu-toggle d-lg-none ms-2">
        <div class="hamburger-icon">
            <span></span>
            <span></span>
            <span></span>
            <span></span>
        </div>
    </button>
</div>

<!-- 추가 스타일 -->
<style>
/* 헤더 우측 영역 개선 스타일 */
.header-right .nav {
    margin-bottom: 0;
}

/* 로그인/회원가입 버튼 스타일 */
.header-right .btn-outline-light {
    border: 1px solid rgba(255, 255, 255, 0.5);
    color: white;
    transition: all 0.3s ease;
    padding: 0.375rem 1rem;
    font-weight: 500;
}

.header-right .btn-outline-light:hover {
    background-color: rgba(255, 255, 255, 0.2);
    border-color: white;
    transform: translateY(-1px);
}

.header-right .btn-light {
    background-color: white;
    border: none;
    transition: all 0.3s ease;
    padding: 0.375rem 1rem;
    font-weight: 500;
}

.header-right .btn-light:hover {
    background-color: #f8f9fa;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

/* 버튼 아이콘 스타일 */
.header-right .btn i {
    font-size: 0.9rem;
}

/* 사용자 드롭다운 개선 */
.custom-dropdown-toggle {
    display: flex;
    align-items: center;
    padding: 0.5rem 1rem;
    border-radius: 25px;
    transition: all 0.2s ease;
    background-color: rgba(255, 255, 255, 0.1);
}

.custom-dropdown-toggle:hover {
    background-color: rgba(255, 255, 255, 0.2);
}

.custom-dropdown-toggle i {
    font-size: 1.2rem;
}

/* 포인트 배지 개선 */
.badge.bg-warning {
    background-color: #fbbf24 !important;
    color: #92400e !important;
    font-weight: 600;
    padding: 0.25rem 0.5rem;
    border-radius: 15px;
    font-size: 0.75rem;
}

/* 모바일 버튼 조정 */
@media (max-width: 991.98px) {
    .header-right {
        gap: 0.5rem;
    }
    
    .mobile-menu-toggle {
        padding: 0.375rem;
    }
}

/* 대안 디자인 1: 아이콘만 표시 */
.header-right-v2 .nav-item a {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background-color: rgba(255, 255, 255, 0.1);
    transition: all 0.3s ease;
    position: relative;
}

.header-right-v2 .nav-item a:hover {
    background-color: rgba(255, 255, 255, 0.2);
    transform: scale(1.1);
}

.header-right-v2 .nav-item a i {
    font-size: 1.2rem;
    color: white;
}

/* 툴팁 */
.header-right-v2 .nav-item a::after {
    content: attr(data-tooltip);
    position: absolute;
    bottom: -30px;
    left: 50%;
    transform: translateX(-50%);
    background-color: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.75rem;
    white-space: nowrap;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s ease;
}

.header-right-v2 .nav-item a:hover::after {
    opacity: 1;
}

/* 대안 디자인 2: 한 개의 통합 버튼 */
.header-right-v3 .auth-button {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.2) 0%, rgba(255, 255, 255, 0.1) 100%);
    border: 1px solid rgba(255, 255, 255, 0.3);
    color: white;
    padding: 0.5rem 1.25rem;
    border-radius: 25px;
    font-weight: 500;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.header-right-v3 .auth-button:hover {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.3) 0%, rgba(255, 255, 255, 0.2) 100%);
    border-color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.header-right-v3 .auth-button i {
    font-size: 1rem;
    margin-right: 0.5rem;
}
</style>
            </div>
        </div>
    </header>
    
    <!-- 네비게이션 메뉴 -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom shadow-sm">
        <div class="container">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/">홈</a>
                    </li>
                    
                    <!-- 해외여행 메가메뉴 -->
                    <li class="nav-item position-static">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/tour?destination=해외여행" id="megaMenu1">
                            해외여행 <i class="bi bi-chevron-down small"></i>
                        </a>
                        <div class="mega-menu">
                            <div class="container">
                                <div class="mega-menu-content">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <!-- 여행 배너 이미지 - CDN URL 적용 -->
                                            <img src="https://tourdbzone.b-cdn.net/page/menu/1.gif?w=300&h=600&fit=crop&quality=30" alt="해외여행" class="img-fluid rounded">
                                        </div>
                                        <div class="col-md-9">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">유럽/아프리카</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=서유럽">서유럽</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=프랑스">프랑스 <span class="popular-tag">인기</span></a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=스위스">스위스</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=이탈리아">이탈리아</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=영국">영국/아이슬란드</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=동유럽">동유럽</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=발칸">발칸</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=북유럽">북유럽/발트</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">동남아</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=방콕">방콕/파타야 <span class="popular-tag">HOT</span></a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=치앙마이">치앙마이</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=푸켓">푸켓</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=싱가포르">싱가포르</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=발리">발리 <span class="popular-tag">인기</span></a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=다낭">다낭/호이안</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=나트랑">나트랑/달랏</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=보홀">보홀</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">일본/중국</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=도쿄">도쿄 <span class="popular-tag">HOT</span></a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=오사카">오사카</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=큐슈">큐슈</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=홋카이도">홋카이도</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=대만">대만</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=홍콩">홍콩/마카오</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=상해">상해/북경</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=장가계">장가계</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="row mt-3">
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">미주/하와이</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=미서부">미서부</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=미동부">미동부</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=캐나다">캐나다</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=중남미">중남미</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=하와이">하와이 <span class="popular-tag">인기</span></a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">괌/사이판/호주</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=괌">괌</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=사이판">사이판</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=호주">호주</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=뉴질랜드">뉴질랜드</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">기타 지역</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=인도">인도</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=몰디브">몰디브</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=두바이">두바이/중동</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=모로코">모로코</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>
                    
                    <!-- 국내여행 메뉴 -->
                    <li class="nav-item position-static">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/tour?destination=국내여행" id="megaMenu5">
                            국내여행 <i class="bi bi-chevron-down small"></i>
                        </a>
                        <div class="mega-menu">
                            <div class="container">
                                <div class="mega-menu-content">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <!-- 국내여행 배너 이미지 - CDN URL 적용 -->
                                            <img src="https://tourdbzone.b-cdn.net/page/menu/6.gif?w=300&h=600&fit=crop&quality=30" alt="국내여행" class="img-fluid rounded">
                                        </div>
                                        <div class="col-md-9">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">제주도</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=제주도&type=패키지">버스 패키지 <span class="popular-tag">인기</span></a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=제주도&type=자유">자유 여행</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=제주도&type=렌터카">렌터카 패키지</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=제주도&type=특가">특가 항공권</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">내륙 여행</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=강원">강원도</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=경상">경상도</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=전라">전라도</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=충청">충청도</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=경기">서울/경기</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">섬 여행</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=울릉도">울릉도/독도</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=홍도">홍도/백령도</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=서해">서해안 섬</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=다도해">다도해</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=한려수도">한려수도</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>
                    
                    <!-- 자유여행 메가메뉴 -->
                    <li class="nav-item position-static">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/tour?destination=자유여행" id="megaMenu2">
                            자유여행 <i class="bi bi-chevron-down small"></i>
                        </a>
                        <div class="mega-menu">
                            <div class="container">
                                <div class="mega-menu-content">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <!-- 자유여행 배너 이미지 - CDN URL 적용 -->
                                            <img src="https://tourdbzone.b-cdn.net/page/menu/2.gif?w=300&h=600&fit=crop&quality=30" alt="자유여행" class="img-fluid rounded">
                                        </div>
                                        <div class="col-md-9">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">유럽</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=프랑스">프랑스</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=스위스">스위스</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=이탈리아">이탈리아</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=영국">영국</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=스페인">스페인/포르투갈</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">일본</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=도쿄">도쿄 <span class="popular-tag">HOT</span></a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=오사카">오사카</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=큐슈">큐슈</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=삿포로">삿포로</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=오키나와">오키나와</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">아시아</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=대만">대만</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=홍콩">홍콩/마카오</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=방콕">방콕/파타야</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=다낭">다낭/호이안 <span class="popular-tag">인기</span></a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=싱가포르">싱가포르</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="row mt-3">
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">하와이/괌/사이판</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=하와이">하와이</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=괌">괌</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=사이판">사이판</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">제주</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=제주시">제주시</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=서귀포">서귀포/중문</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=애월">애월/한림</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=자유여행&region=성산">성산/우도</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>
                    
                    <!-- 허니문 메뉴 -->
                    <li class="nav-item position-static">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/tour?destination=허니문" id="megaMenu3">
                            허니문 <i class="bi bi-chevron-down small"></i>
                        </a>
                        <div class="mega-menu">
                            <div class="container">
                                <div class="mega-menu-content">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <!-- 허니문 배너 이미지 - CDN URL 적용 -->
                                            <img src="https://tourdbzone.b-cdn.net/page/menu/3.gif?w=300&h=600&fit=crop&quality=30" alt="허니문" class="img-fluid rounded">
                                        </div>
                                        <div class="col-md-9">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">인기 허니문</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=몰디브">몰디브 <span class="popular-tag">HOT</span></a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=발리">발리</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=하와이">하와이</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=유럽">유럽</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=푸켓">푸켓/카오락</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">이색 허니문</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=타히티">타히티/피지</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=모리셔스">세이셸/모리셔스</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=칸쿤">칸쿤</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=오로라">캐나다 오로라</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>
                    
                    <!-- 골프여행 메뉴 -->
                    <li class="nav-item position-static">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/tour?destination=골프여행" id="megaMenu4">
                            골프여행 <i class="bi bi-chevron-down small"></i>
                        </a>
                        <div class="mega-menu">
                            <div class="container">
                                <div class="mega-menu-content">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <!-- 골프여행 배너 이미지 - CDN URL 적용 -->
                                            <img src="https://tourdbzone.b-cdn.net/page/menu/4.gif?w=300&h=600&fit=crop&quality=30" alt="골프여행" class="img-fluid rounded">
                                        </div>
                                        <div class="col-md-9">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">인천 출발</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=중국">중국</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=일본">일본</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=태국">태국 <span class="popular-tag">인기</span></a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=베트남">베트남</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=필리핀">필리핀</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">지방 출발</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=부산출발">부산 출발</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=대구출발">대구 출발</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=청주출발">청주 출발</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>
                    
                    <!-- 지방출발 메뉴 -->
                    <li class="nav-item position-static">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/tour?destination=지방출발" id="megaMenu5">
                            지방출발 <i class="bi bi-chevron-down small"></i>
                        </a>
                        <div class="mega-menu">
                            <div class="container">
                                <div class="mega-menu-content">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <!-- 지방출발 배너 이미지 - CDN URL 적용 -->
                                            <img src="https://tourdbzone.b-cdn.net/page/menu/5.gif?w=300&h=600&fit=crop&quality=30" alt="지방출발" class="img-fluid rounded">
                                        </div>
                                        <div class="col-md-9">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">부산출발</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=부산&country=일본">일본</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=부산&country=태국">태국</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=부산&country=베트남">베트남</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=부산&country=중국">중국</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">대구출발</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=대구&country=일본">일본</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=대구&country=태국">태국</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=대구&country=베트남">베트남</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="mega-menu-category">
                                                        <h5 class="menu-title">청주출발</h5>
                                                        <ul class="list-unstyled">
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=청주&country=베트남">베트남</a></li>
                                                            <li><a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=청주&country=중국">중국</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>
                    
                    <!-- 추천여행 메뉴 -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/tour?featured=1">추천여행</a>
                    </li>
                    
                    <!-- 포인트 충전 메뉴 -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/mypage.php?tab=payment">포인트 충전</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- 전체화면 모바일 메뉴 -->
    <div id="fullscreenMenu" class="fullscreen-menu">
        <!-- 메뉴 헤더 -->
        <div class="fullscreen-menu-header">
            <div class="site-logo">
                <?php echo SITE_NAME; ?>
            </div>
            <button id="menuCloseBtn" class="fullscreen-menu-close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        
        <!-- 메뉴 콘텐츠 -->
        <div class="fullscreen-menu-content">
            <!-- 검색 폼 -->
            <div class="fullscreen-menu-search">
                <form action="<?php echo SITE_URL; ?>/search.php" method="GET">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-search text-primary"></i>
                        </span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="여행 상품 검색...">
                        <button type="submit" class="btn btn-primary">검색</button>
                    </div>
                </form>
            </div>
            
            <!-- 사용자 정보 영역 -->
            <?php if ($user): ?>
                <div class="fullscreen-menu-user d-flex align-items-center">
                    <div class="user-info">
                        <div class="user-name"><?php echo h($user['name']); ?> 님</div>
                        <div class="user-points"><?php echo number_format($user['point']); ?> 포인트</div>
                    </div>
                </div>
                <div class="user-actions">
                    <a href="<?php echo SITE_URL; ?>/mypage.php" class="user-action-btn primary">마이페이지</a>
                    <a href="<?php echo SITE_URL; ?>/logout.php" class="user-action-btn secondary">로그아웃</a>
                </div>
            <?php else: ?>
                <div class="fullscreen-menu-user">
                    <h5>로그인하고 더 많은 혜택을 누려보세요!</h5>
                    <div class="login-buttons">
                        <a href="<?php echo SITE_URL; ?>/login.php" class="user-action-btn secondary">로그인</a>
                        <a href="<?php echo SITE_URL; ?>/register.php" class="user-action-btn primary">회원가입</a>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- 메뉴 카테고리 -->
            <div class="fullscreen-menu-category mt-4">
                <h3>여행 카테고리</h3>
                <ul class="fullscreen-menu-items">
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/">
                            <i class="bi bi-house-fill"></i>
                            <span>홈</span>
                        </a>
                    </li>
					<li class="fullscreen-menu-item has-submenu">
						<a href="javascript:void(0);">
							<i class="bi bi-globe"></i>
							<span>해외여행</span>
							<i class="bi bi-chevron-down dropdown-icon"></i>
						</a>
						<ul class="fullscreen-submenu">
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=서유럽">서유럽</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=프랑스">프랑스</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=스위스">스위스</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=이탈리아">이탈리아</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=영국">영국/아이슬란드</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=방콕">방콕/파타야</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=푸켓">푸켓</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=도쿄">도쿄</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=오사카">오사카</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=대만">대만</a>
							</li>
						</ul>
					</li>
					<li class="fullscreen-menu-item has-submenu">
						<a href="javascript:void(0);">
							<i class="bi bi-map"></i>
							<span>국내여행</span>
							<i class="bi bi-chevron-down dropdown-icon"></i>
						</a>
						<ul class="fullscreen-submenu">
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=제주도&type=패키지">제주 패키지</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=제주도&type=자유">제주 자유여행</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=강원">강원도</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=경상">경상도</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=전라">전라도</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=충청">충청도</a>
							</li>
							<li class="fullscreen-submenu-item">
								<a href="<?php echo SITE_URL; ?>/tour?destination=국내여행&region=경기">서울/경기</a>
							</li>
						</ul>
					</li>
                    <li class="fullscreen-menu-item has-submenu">
                        <a href="javascript:void(0);">
                            <i class="bi bi-heart"></i>
                            <span>허니문</span>
                            <i class="bi bi-chevron-down dropdown-icon"></i>
                        </a>
                        <ul class="fullscreen-submenu">
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=몰디브">몰디브</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=발리">발리</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=하와이">하와이</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=유럽">유럽</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=푸켓">푸켓/카오락</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=타히티">타히티/피지</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=허니문&region=모리셔스">세이셸/모리셔스</a>
                            </li>
                        </ul>
                    </li>
                    <li class="fullscreen-menu-item has-submenu">
                        <a href="javascript:void(0);">
                            <i class="bi bi-flag"></i>
                            <span>골프여행</span>
                            <i class="bi bi-chevron-down dropdown-icon"></i>
                        </a>
                        <ul class="fullscreen-submenu">
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=태국">태국</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=베트남">베트남</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=일본">일본</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=중국">중국</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=골프여행&region=필리핀">필리핀</a>
                            </li>
                        </ul>
                    </li>
                    <li class="fullscreen-menu-item has-submenu">
                        <a href="javascript:void(0);">
                            <i class="bi bi-signpost-split"></i>
                            <span>지방출발</span>
                            <i class="bi bi-chevron-down dropdown-icon"></i>
                        </a>
                        <ul class="fullscreen-submenu">
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=부산&country=일본">부산→일본</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=부산&country=태국">부산→태국</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=대구&country=일본">대구→일본</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=대구&country=태국">대구→태국</a>
                            </li>
                            <li class="fullscreen-submenu-item">
                                <a href="<?php echo SITE_URL; ?>/tour?destination=지방출발&region=청주&country=베트남">청주→베트남</a>
                            </li>
                        </ul>
                    </li>
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/tour?featured=1">
                            <i class="bi bi-star"></i>
                            <span>추천여행</span>
                        </a>
                    </li>
                </ul>
            </div>
            
            <!-- 내 여행 관리 -->
            <?php if ($user): ?>
            <div class="fullscreen-menu-category">
                <h3>내 여행 관리</h3>
                <ul class="fullscreen-menu-items">
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/mypage.php?tab=bookings">
                            <i class="bi bi-calendar-check"></i>
                            <span>예약 내역</span>
                        </a>
                    </li>
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/mypage.php?tab=reviews">
                            <i class="bi bi-chat-dots"></i>
                            <span>내 리뷰</span>
                        </a>
                    </li>
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/mypage.php?tab=points">
                            <i class="bi bi-coin"></i>
                            <span>포인트 내역</span>
                        </a>
                    </li>
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/mypage.php?tab=payment">
                            <i class="bi bi-credit-card"></i>
                            <span>포인트 충전</span>
                        </a>
                    </li>
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/mypage.php?tab=profile">
                            <i class="bi bi-person-gear"></i>
                            <span>내 정보 관리</span>
                        </a>
                    </li>
                    <?php if (isAdmin()): ?>
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/admin/">
                            <i class="bi bi-gear"></i>
                            <span>관리자 페이지</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <!-- 고객 지원 -->
            <div class="fullscreen-menu-category">
                <h3>고객 지원</h3>
                <ul class="fullscreen-menu-items">
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/service/contact.php">
                            <i class="bi bi-headset"></i>
                            <span>고객센터</span>
                        </a>
                    </li>
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/service/faq.php">
                            <i class="bi bi-question-circle"></i>
                            <span>자주 묻는 질문</span>
                        </a>
                    </li>
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/service/terms.php">
                            <i class="bi bi-file-text"></i>
                            <span>이용약관</span>
                        </a>
                    </li>
                    <li class="fullscreen-menu-item">
                        <a href="<?php echo SITE_URL; ?>/service/privacy.php">
                            <i class="bi bi-shield-check"></i>
                            <span>개인정보처리방침</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- 푸터 -->
        <div class="fullscreen-menu-footer">
            <p>© <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. 모든 권리 보유.</p>
            <p>고객센터: <?php echo h(getSetting('COMPANY_PHONE')); ?> | <a href="mailto:<?php echo SITE_EMAIL; ?>"><?php echo h(getSetting('COMPANY_EMAIL')); ?></a></p>
        </div>
    </div>
    
    <!-- 스크롤 및 메뉴 관련 JavaScript -->
    <script>
    // 스크롤 시 네비게이션 스타일 변경
    window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });

    // 현재 페이지에 따른 액티브 메뉴 표시
    document.addEventListener('DOMContentLoaded', function() {
        const currentUrl = window.location.href;
        const navLinks = document.querySelectorAll('.navbar-nav .nav-link');
        
        navLinks.forEach(link => {
            if (link.href && currentUrl.includes(link.href)) {
                link.classList.add('active');
            }
        });
    });

    // PC와 모바일 환경 감지
    const isMobile = window.innerWidth < 992;
    
    // 사용자 드롭다운 토글
    const userDropdown = document.getElementById('userDropdown');
    
    if (userDropdown) {
        const dropdownParent = userDropdown.closest('.custom-dropdown');
        const dropdownMenu = dropdownParent.querySelector('.custom-dropdown-menu');
        
        userDropdown.addEventListener('click', function(e) {
            e.preventDefault();
            dropdownMenu.classList.toggle('show');
        });
        
        // 외부 클릭 시 드롭다운 닫기
        document.addEventListener('click', function(e) {
            if (!dropdownParent.contains(e.target)) {
                dropdownMenu.classList.remove('show');
            }
        });
    }
    
    // 모바일 메뉴 처리 (기존 코드도 유지)
    if (isMobile) {
        const mobileMenuLinks = document.querySelectorAll('.nav-item.position-static > a');
        mobileMenuLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                if (e.currentTarget.nextElementSibling && e.currentTarget.nextElementSibling.classList.contains('mega-menu')) {
                    e.preventDefault();
                    
                    // 모든 메가메뉴 닫기
                    document.querySelectorAll('.mega-menu').forEach(menu => {
                        if (menu !== e.currentTarget.nextElementSibling) {
                            menu.classList.remove('show');
                        }
                    });
                    
                    // 현재 메가메뉴 토글
                    const megaMenu = e.currentTarget.nextElementSibling;
                    megaMenu.classList.toggle('show');
                }
            });
        });
    }
    
    // 창 크기 변경 시 메가메뉴 초기화
    window.addEventListener('resize', function() {
        const isNowMobile = window.innerWidth < 992;
        
        if (!isNowMobile) {
            // PC 모드로 전환 시 클래스 초기화
            document.querySelectorAll('.mega-menu').forEach(menu => {
                menu.classList.remove('show');
            });
        }
    });
    </script>
    
<!-- 메인 컨텐츠 영역 -->
    <?php
    // 현재 페이지가 메인 페이지(index.php)인지 확인
    $isMainPage = (basename($_SERVER['PHP_SELF']) === 'index.php');
    
    // 메인 페이지일 경우 상단 여백(my-4) 제거하고 하단 여백(mb-4)만 적용
    // 그 외 페이지에서는 기존대로 상하단 여백(my-4) 모두 적용
    $mainClass = $isMainPage ? "container " : "container my-4";
    ?>
    <main class="<?php echo $mainClass; ?>">
        <!-- 플래시 메시지 출력 -->
        <?php echo displayFlashMessage(); ?>