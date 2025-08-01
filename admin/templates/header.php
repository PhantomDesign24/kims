<?php
/*
 * 파일명: header.php
 * 위치: /var/www/html/travel/admin/templates/header.php
 * 기능: 관리자 페이지 헤더 템플릿
 * 작성일: 2025-05-19
 */
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo isset($pageTitle) ? h($pageTitle) : '관리자 페이지'; ?> - <?php echo SITE_NAME; ?></title>
    
    <!-- 부트스트랩 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- 데이터테이블 CSS -->
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <!-- 관리자 스타일 -->
    <style>
        body {
            font-family: 'Noto Sans KR', sans-serif;
            background-color: #f8f9fa;
        }
        
        #sidebar-wrapper {
            min-height: 100vh;
            width: 250px;
            margin-left: -250px;
            transition: margin 0.25s ease-out;
        }
        
        #sidebar-wrapper .sidebar-heading {
            padding: 0.875rem 1.25rem;
            font-size: 1.2rem;
            font-weight: bold;
        }
        
        #wrapper.toggled #sidebar-wrapper {
            margin-left: 0;
        }
        
        #page-content-wrapper {
            min-width: 100vw;
        }
        
        @media (min-width: 768px) {
            #sidebar-wrapper {
                margin-left: 0;
            }
            
            #page-content-wrapper {
                min-width: 0;
                width: 100%;
            }
            
            #wrapper.toggled #sidebar-wrapper {
                margin-left: -250px;
            }
        }
        
        .list-group-item.active {
            background-color: #f60;
            border-color: #f60;
        }
        
        .btn-primary {
            background-color: #f60;
            border-color: #f60;
        }
        
        .btn-primary:hover,
        .btn-primary:focus {
            background-color: #e55c00;
            border-color: #e55c00;
        }
        
        .btn-outline-primary {
            color: #f60;
            border-color: #f60;
        }
        
        .btn-outline-primary:hover,
        .btn-outline-primary:focus {
            background-color: #f60;
            border-color: #f60;
        }
        
        .bg-primary {
            background-color: #f60 !important;
        }
        
        .text-primary {
            color: #f60 !important;
        }
        
        .card {
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid rgba(0, 0, 0, 0.125);
        }
        
        .table th {
            font-weight: 600;
        }
        
        /* 데이터테이블 커스텀 스타일 */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 1rem;
        }
        
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            margin-top: 1rem;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #f60;
            color: #fff !important;
            border-color: #f60;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #e55c00;
            color: #fff !important;
            border-color: #e55c00;
        }
    </style>
</head>
<body>