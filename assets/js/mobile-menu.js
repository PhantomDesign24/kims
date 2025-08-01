/*
 * 파일명: mobile-menu.js
 * 위치: /var/www/html/travel/assets/js/mobile-menu.js
 * 기능: 전체화면 모바일 메뉴 기능
 * 작성일: 2025-05-21
 */

// ===================================
// 전체화면 모바일 메뉴
// ===================================

document.addEventListener('DOMContentLoaded', function() {
  // PC와 모바일 환경 감지
  const isMobile = window.innerWidth < 992;
  
  // PC 환경에서는 스크립트 동작하지 않음
  if (!isMobile) {
    return;
  }
  
  // 요소들 가져오기
  const menuToggleBtn = document.getElementById('mobileMenuToggle');
  const fullscreenMenu = document.getElementById('fullscreenMenu');
  const closeBtn = document.getElementById('menuCloseBtn');
  const menuItems = document.querySelectorAll('.fullscreen-menu-item.has-submenu');
  const body = document.body;
  
  // 모바일 메뉴 토글 기능
  if (menuToggleBtn && fullscreenMenu) {
    menuToggleBtn.addEventListener('click', function(e) {
      e.preventDefault(); // 링크 동작 방지
      fullscreenMenu.classList.add('active');
      body.classList.add('menu-open');
      
      // 햄버거 아이콘 애니메이션
      const hamburgerIcon = this.querySelector('.hamburger-icon');
      if (hamburgerIcon) {
        hamburgerIcon.classList.add('open');
      }
      
      console.log('모바일 메뉴 열림'); // 디버깅용
    });
  }
  
  // 메뉴 닫기 기능
  if (closeBtn && fullscreenMenu) {
    closeBtn.addEventListener('click', function(e) {
      e.preventDefault(); // 링크 동작 방지
      fullscreenMenu.classList.remove('active');
      body.classList.remove('menu-open');
      
      // 햄버거 아이콘 애니메이션 리셋
      const hamburgerIcon = document.querySelector('.hamburger-icon');
      if (hamburgerIcon) {
        hamburgerIcon.classList.remove('open');
      }
      
      console.log('모바일 메뉴 닫힘'); // 디버깅용
    });
  }
  
  // 하위 메뉴 토글 기능
  if (menuItems && menuItems.length > 0) {
    menuItems.forEach(item => {
      const link = item.querySelector('a');
      
      if (link) {
        link.addEventListener('click', function(e) {
          // 링크의 기본 동작 방지 (페이지 이동 방지)
          e.preventDefault();
          
          // 클릭한 메뉴 항목의 open 클래스 토글
          const isCurrentlyOpen = item.classList.contains('open');
          
          // 다른 열린 메뉴 항목 닫기
          menuItems.forEach(otherItem => {
            if (otherItem !== item && otherItem.classList.contains('open')) {
              otherItem.classList.remove('open');
              const otherSubmenu = otherItem.querySelector('.fullscreen-submenu');
              if (otherSubmenu) {
                otherSubmenu.style.height = '0';
              }
            }
          });
          
          // 현재 항목 토글
          item.classList.toggle('open');
          
          // 서브메뉴 높이 조정
          const submenu = item.querySelector('.fullscreen-submenu');
          if (submenu) {
            if (!isCurrentlyOpen) {
              // 서브메뉴가 열릴 때 높이 계산
              const submenuHeight = submenu.scrollHeight;
              submenu.style.height = submenuHeight + 'px';
              console.log('서브메뉴 열림 - 높이:', submenuHeight + 'px');
            } else {
              // 서브메뉴가 닫힐 때
              submenu.style.height = '0';
              console.log('서브메뉴 닫힘');
            }
          }
        });
      }
    });
  }
  
  // 서브메뉴 링크 클릭 시 처리
  const submenuLinks = document.querySelectorAll('.fullscreen-submenu-item a');
  if (submenuLinks && submenuLinks.length > 0) {
    submenuLinks.forEach(link => {
      link.addEventListener('click', function(e) {
        // 이 경우에는 기본 동작 허용 (페이지 이동)
        fullscreenMenu.classList.remove('active');
        body.classList.remove('menu-open');
        
        // 햄버거 아이콘 애니메이션 리셋
        const hamburgerIcon = document.querySelector('.hamburger-icon');
        if (hamburgerIcon) {
          hamburgerIcon.classList.remove('open');
        }
      });
    });
  }
  
  // 모바일 메뉴 내부의 링크 클릭 시 메뉴 닫기 (서브메뉴 토글 링크 제외)
  const menuLinks = document.querySelectorAll('.fullscreen-menu-item:not(.has-submenu) a');
  if (menuLinks && menuLinks.length > 0) {
    menuLinks.forEach(link => {
      link.addEventListener('click', function() {
        // javascript:void(0) 링크가 아닌 경우에만 메뉴 닫기
        if (!this.getAttribute('href').includes('javascript:void(0)')) {
          fullscreenMenu.classList.remove('active');
          body.classList.remove('menu-open');
          
          // 햄버거 아이콘 애니메이션 리셋
          const hamburgerIcon = document.querySelector('.hamburger-icon');
          if (hamburgerIcon) {
            hamburgerIcon.classList.remove('open');
          }
        }
      });
    });
  }
  
  // 창 크기 변경 시 처리
  window.addEventListener('resize', function() {
    if (window.innerWidth > 991) {
      // 태블릿/데스크톱 크기로 변경 시 모바일 메뉴 닫기
      if (fullscreenMenu && fullscreenMenu.classList.contains('active')) {
        fullscreenMenu.classList.remove('active');
        body.classList.remove('menu-open');
        
        // 햄버거 아이콘 리셋
        const hamburgerIcon = document.querySelector('.hamburger-icon');
        if (hamburgerIcon) {
          hamburgerIcon.classList.remove('open');
        }
      }
    }
  });
  
  // ESC 키로 메뉴 닫기
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && fullscreenMenu && fullscreenMenu.classList.contains('active')) {
      fullscreenMenu.classList.remove('active');
      body.classList.remove('menu-open');
      
      // 햄버거 아이콘 리셋
      const hamburgerIcon = document.querySelector('.hamburger-icon');
      if (hamburgerIcon) {
        hamburgerIcon.classList.remove('open');
      }
    }
  });
  
  // 기존 메가메뉴와의 상호작용 처리
  const megaMenuLinks = document.querySelectorAll('.nav-item.position-static > a');
  if (megaMenuLinks && megaMenuLinks.length > 0) {
    // 모바일 전체화면 메뉴가 열렸을 때 기존 메가메뉴 닫기
    menuToggleBtn.addEventListener('click', function() {
      document.querySelectorAll('.mega-menu').forEach(menu => {
        menu.classList.remove('show');
      });
    });
    
    // 메가메뉴 클릭 시 전체화면 메뉴 닫기
    megaMenuLinks.forEach(link => {
      link.addEventListener('click', function(e) {
        // 모바일 전체화면 메뉴가 열려있으면 닫지 않음 (클릭 이벤트가 겹치지 않도록)
        if (fullscreenMenu && !fullscreenMenu.classList.contains('active')) {
          // 일반 메가메뉴 동작은 유지
          if (window.innerWidth < 992) {
            if (e.currentTarget.nextElementSibling && e.currentTarget.nextElementSibling.classList.contains('mega-menu')) {
              e.preventDefault();
              e.stopPropagation();
              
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
          }
        }
      });
    });
  }
});