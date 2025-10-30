// assets/js/main.js

// Global AJAX fonksiyonları
class TarlaSystem {
    constructor() {
        this.baseUrl = window.location.origin;
        this.init();
    }
    
    init() {
        this.setupAjax();
        this.setupEventListeners();
        this.loadDashboardStats();
    }
    
    setupAjax() {
        // AJAX istekleri için global setup
        $.ajaxSetup({
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                TarlaSystem.showAlert('Bir hata oluştu: ' + error, 'danger');
            }
        });
    }
    
    setupEventListeners() {
        // Global event listeners
        $(document).on('submit', '.ajax-form', this.handleAjaxForm.bind(this));
        $(document).on('click', '.btn-delete', this.handleDelete.bind(this));
        $(document).on('change', '.status-select', this.handleStatusChange.bind(this));
    }
    
    // AJAX form handler
    handleAjaxForm(e) {
        e.preventDefault();
        const form = $(e.target);
        const submitBtn = form.find('button[type="submit"]');
        const originalText = submitBtn.text();
        
        submitBtn.prop('disabled', true).text('İşleniyor...');
        
        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: (response) => {
                if (response.success) {
                    TarlaSystem.showAlert(response.message || 'İşlem başarılı!', 'success');
                    if (response.redirect) {
                        setTimeout(() => {
                            window.location.href = response.redirect;
                        }, 1000);
                    }
                } else {
                    TarlaSystem.showAlert(response.message || 'Bir hata oluştu!', 'danger');
                }
            },
            complete: () => {
                submitBtn.prop('disabled', false).text(originalText);
            }
        });
    }
    
    // Delete handler
    handleDelete(e) {
        e.preventDefault();
        const button = $(e.target);
        const url = button.attr('href');
        const itemName = button.data('name') || 'öğe';
        
        if (confirm(`"${itemName}" öğesini silmek istediğinizden emin misiniz?`)) {
            $.ajax({
                url: url,
                method: 'POST',
                data: { _method: 'DELETE' },
                success: (response) => {
                    if (response.success) {
                        TarlaSystem.showAlert(response.message, 'success');
                        button.closest('tr').fadeOut();
                    }
                }
            });
        }
    }
    
    // Status change handler
    handleStatusChange(e) {
        const select = $(e.target);
        const url = select.data('url');
        const newStatus = select.val();
        
        $.ajax({
            url: url,
            method: 'POST',
            data: { status: newStatus },
            success: (response) => {
                if (response.success) {
                    TarlaSystem.showAlert('Durum güncellendi!', 'success');
                }
            }
        });
    }
    
    // Dashboard stats loader
    loadDashboardStats() {
        if ($('#dashboard-stats').length) {
            $.ajax({
                url: this.baseUrl + '/api/dashboard_stats.php',
                method: 'GET',
                success: (response) => {
                    if (response.success) {
                        this.updateDashboardStats(response.data);
                    }
                }
            });
        }
    }
    
    updateDashboardStats(stats) {
        // Dashboard istatistiklerini güncelle
        Object.keys(stats).forEach(key => {
            const element = $(`[data-stat="${key}"]`);
            if (element.length) {
                element.text(stats[key]);
            }
        });
    }
    
    // Utility functions
    static showAlert(message, type = 'info') {
        const alert = $(`
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `);
        $('#alerts-container').append(alert);
        
        setTimeout(() => {
            alert.alert('close');
        }, 5000);
    }
    
    static formatDate(dateString) {
        return new Date(dateString).toLocaleDateString('tr-TR');
    }
    
    static formatArea(area) {
        return `${parseFloat(area).toLocaleString('tr-TR')} ha`;
    }
}

// Document ready
$(document).ready(function() {
    window.tarlaSystem = new TarlaSystem();
    
    // Bootstrap tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Auto-dismiss alerts
    $('.alert-auto-dismiss').delay(3000).fadeOut('slow');
});