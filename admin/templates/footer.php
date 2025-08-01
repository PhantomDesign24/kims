<?php
/*
 * 파일명: footer.php
 * 위치: /var/www/html/travel/admin/templates/footer.php
 * 기능: 관리자 페이지 푸터 템플릿
 * 작성일: 2025-05-19
 */
?>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- 부트스트랩 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- 데이터테이블 JS -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- 차트 JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- 관리자 스크립트 -->
    <script>
        // 사이드바 토글
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('wrapper').classList.toggle('toggled');
        });
        
        // 데이터테이블 초기화
        $(document).ready(function() {
            $('.datatable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/ko.json'
                },
                responsive: true,
                order: [[0, 'desc']]
            });
            
            // 모달이 표시될 때 포커스 설정
            $('.modal').on('shown.bs.modal', function() {
                $(this).find('input:first').focus();
            });
            
            // 폼 제출 시 버튼 비활성화 (중복 제출 방지)
            $('form').on('submit', function() {
                $(this).find('button[type="submit"]').prop('disabled', true);
                return true;
            });
            
            // 삭제 확인 대화상자
            $('.btn-delete').on('click', function(e) {
                if (!confirm('정말로 삭제하시겠습니까? 이 작업은 되돌릴 수 없습니다.')) {
                    e.preventDefault();
                }
            });
            
            // 상태 변경 확인 대화상자
            $('.status-change').on('change', function() {
                if (confirm('상태를 변경하시겠습니까?')) {
                    $(this).closest('form').submit();
                } else {
                    // 취소 시 원래 값으로 되돌림
                    this.selectedIndex = this.dataset.originalIndex;
                }
            });
            
            // 상태 변경 셀렉트 박스 원래 인덱스 저장
            $('.status-change').each(function() {
                this.dataset.originalIndex = this.selectedIndex;
            });
        });
        
        // 이미지 미리보기
        function previewImage(input, previewId) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                
                reader.onload = function(e) {
                    document.getElementById(previewId).src = e.target.result;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // 차트 초기화 (대시보드에 사용)
        function initCharts() {
            // 예약 상태 차트 (차트가 있는 경우)
            var bookingStatusChart = document.getElementById('bookingStatusChart');
            if (bookingStatusChart) {
                new Chart(bookingStatusChart, {
                    type: 'doughnut',
                    data: {
                        labels: ['확정', '대기', '취소', '완료'],
                        datasets: [{
                            data: [
                                parseInt(bookingStatusChart.dataset.confirmed || 0),
                                parseInt(bookingStatusChart.dataset.pending || 0),
                                parseInt(bookingStatusChart.dataset.cancelled || 0),
                                parseInt(bookingStatusChart.dataset.completed || 0)
                            ],
                            backgroundColor: [
                                '#28a745',
                                '#ffc107',
                                '#dc3545',
                                '#6c757d'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }
            
            // 월별 매출 차트 (차트가 있는 경우)
            var monthlySalesChart = document.getElementById('monthlySalesChart');
            if (monthlySalesChart) {
                // 데이터 가져오기
                var months = JSON.parse(monthlySalesChart.dataset.months || '[]');
                var sales = JSON.parse(monthlySalesChart.dataset.sales || '[]');
                
                new Chart(monthlySalesChart, {
                    type: 'line',
                    data: {
                        labels: months,
                        datasets: [{
                            label: '월별 매출',
                            data: sales,
                            borderColor: '#f60',
                            backgroundColor: 'rgba(255, 102, 0, 0.1)',
                            tension: 0.1,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return value.toLocaleString() + '원';
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }
        
        // 차트가 있으면 초기화
        if (document.getElementById('bookingStatusChart') || document.getElementById('monthlySalesChart')) {
            initCharts();
        }
    </script>
</body>
</html>