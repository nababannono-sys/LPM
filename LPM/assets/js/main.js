/**
 * LPM University System - Main JavaScript
 * Common JavaScript functions and utilities for the LPM system
 */

// Global configuration object
const LPM = {
    config: {
        baseUrl: window.BASE_URL || '',
        appName: window.APP_NAME || 'LPM University System',
        csrfToken: window.CSRF_TOKEN || '',
        sessionTimeout: window.SESSION_TIMEOUT || 3600,
        debug: window.DEBUG || false
    },
    
    // Initialize the application
    init: function() {
        this.setupEventListeners();
        this.initializeComponents();
        this.checkSessionTimeout();
        this.setupAjaxDefaults();
        
        if (this.config.debug) {
            console.log('LPM System initialized');
        }
    },
    
    // Setup event listeners
    setupEventListeners: function() {
        // Global click handlers
        document.addEventListener('click', this.handleGlobalClick.bind(this));
        
        // Form submission handlers
        document.addEventListener('submit', this.handleFormSubmit.bind(this));
        
        // Input validation handlers
        document.addEventListener('input', this.handleInputValidation.bind(this));
        
        // Window resize handler
        window.addEventListener('resize', this.handleWindowResize.bind(this));
        
        // Before unload handler
        window.addEventListener('beforeunload', this.handleBeforeUnload.bind(this));
    },
    
    // Initialize UI components
    initializeComponents: function() {
        this.initTooltips();
        this.initPopovers();
        this.initDataTables();
        this.initSelect2();
        this.initFlatpickr();
        this.initFileUploads();
        this.initImagePreviews();
        this.initCharts();
    },
    
    // Initialize Bootstrap tooltips
    initTooltips: function() {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    },
    
    // Initialize Bootstrap popovers
    initPopovers: function() {
        const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
        popoverTriggerList.map(function(popoverTriggerEl) {
            return new bootstrap.Popover(popoverTriggerEl);
        });
    },
    
    // Initialize DataTables
    initDataTables: function() {
        const tables = document.querySelectorAll('.data-table');
        tables.forEach(table => {
            const config = {
                responsive: true,
                pageLength: parseInt(table.dataset.pageLength) || 10,
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json'
                },
                order: [[0, 'desc']],
                columnDefs: [
                    { orderable: false, targets: 'no-sort' }
                ]
            };
            
            // Add custom configuration from data attributes
            if (table.dataset.orderColumn) {
                config.order = [[parseInt(table.dataset.orderColumn), table.dataset.orderDirection || 'asc']];
            }
            
            if (table.dataset.searching === 'false') {
                config.searching = false;
            }
            
            if (table.dataset.paging === 'false') {
                config.paging = false;
            }
            
            if (table.dataset.info === 'false') {
                config.info = false;
            }
            
            $(table).DataTable(config);
        });
    },
    
    // Initialize Select2
    initSelect2: function() {
        const selects = document.querySelectorAll('.select2');
        selects.forEach(select => {
            const config = {
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: select.dataset.placeholder || 'Select an option',
                allowClear: select.dataset.allowClear !== 'false'
            };
            
            if (select.dataset.ajax === 'true') {
                config.ajax = {
                    url: select.dataset.ajaxUrl,
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            q: params.term,
                            page: params.page || 1
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: data.results,
                            pagination: {
                                more: data.more
                            }
                        };
                    },
                    cache: true
                };
                
                config.minimumInputLength = parseInt(select.dataset.minimumInputLength) || 1;
            }
            
            $(select).select2(config);
        });
    },
    
    // Initialize Flatpickr
    initFlatpickr: function() {
        const dateInputs = document.querySelectorAll('.flatpickr');
        dateInputs.forEach(input => {
            const config = {
                dateFormat: input.dataset.dateFormat || 'Y-m-d',
                locale: 'id',
                allowInput: true
            };
            
            if (input.dataset.time === 'true') {
                config.enableTime = true;
                config.dateFormat = input.dataset.dateFormat || 'Y-m-d H:i';
            }
            
            if (input.dataset.range === 'true') {
                config.mode = 'range';
            }
            
            if (input.dataset.multiple === 'true') {
                config.mode = 'multiple';
            }
            
            flatpickr(input, config);
        });
    },
    
    // Initialize file uploads
    initFileUploads: function() {
        const uploadAreas = document.querySelectorAll('.file-upload-area');
        uploadAreas.forEach(area => {
            const input = document.getElementById(area.dataset.target);
            if (!input) return;
            
            // Click to upload
            area.addEventListener('click', () => input.click());
            
            // Drag and drop
            area.addEventListener('dragover', (e) => {
                e.preventDefault();
                area.classList.add('dragover');
            });
            
            area.addEventListener('dragleave', () => {
                area.classList.remove('dragover');
            });
            
            area.addEventListener('drop', (e) => {
                e.preventDefault();
                area.classList.remove('dragover');
                
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    input.files = files;
                    this.handleFileSelect(input);
                }
            });
            
            // File input change
            input.addEventListener('change', () => this.handleFileSelect(input));
        });
    },
    
    // Handle file selection
    handleFileSelect: function(input) {
        const files = input.files;
        const preview = document.getElementById(input.dataset.preview);
        
        if (preview) {
            preview.innerHTML = '';
            
            Array.from(files).forEach(file => {
                const fileInfo = document.createElement('div');
                fileInfo.className = 'file-info mb-2';
                fileInfo.innerHTML = `
                    <div class="d-flex align-items-center">
                        <i class="fas fa-file me-2"></i>
                        <div>
                            <div class="fw-bold">${file.name}</div>
                            <small class="text-muted">${this.formatFileSize(file.size)}</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger ms-auto remove-file" data-file="${file.name}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
                preview.appendChild(fileInfo);
            });
        }
    },
    
    // Initialize image previews
    initImagePreviews: function() {
        const imageInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
        imageInputs.forEach(input => {
            input.addEventListener('change', () => this.handleImagePreview(input));
        });
    },
    
    // Handle image preview
    handleImagePreview: function(input) {
        const files = input.files;
        const preview = document.getElementById(input.dataset.preview);
        
        if (preview) {
            preview.innerHTML = '';
            
            Array.from(files).forEach(file => {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const imageDiv = document.createElement('div');
                        imageDiv.className = 'image-preview';
                        imageDiv.innerHTML = `
                            <img src="${e.target.result}" alt="${file.name}" class="img-thumbnail">
                            <button type="button" class="remove-btn" data-file="${file.name}">
                                <i class="fas fa-times"></i>
                            </button>
                        `;
                        preview.appendChild(imageDiv);
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    },
    
    // Initialize charts
    initCharts: function() {
        const chartContainers = document.querySelectorAll('.chart-container');
        chartContainers.forEach(container => {
            const chartType = container.dataset.chartType;
            const chartData = JSON.parse(container.dataset.chartData || '{}');
            
            if (chartType && chartData) {
                this.createChart(container, chartType, chartData);
            }
        });
    },
    
    // Create chart
    createChart: function(container, type, data) {
        const ctx = container.getContext('2d');
        const config = {
            type: type,
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: !!data.title,
                        text: data.title || ''
                    }
                }
            }
        };
        
        // Add chart-specific options
        if (type === 'line' || type === 'bar') {
            config.options.scales = {
                y: {
                    beginAtZero: true
                }
            };
        }
        
        if (type === 'doughnut' || type === 'pie') {
            config.options.plugins.legend.position = 'bottom';
        }
        
        new Chart(ctx, config);
    },
    
    // Setup AJAX defaults
    setupAjaxDefaults: function() {
        $.ajaxSetup({
            headers: {
                'X-CSRF-Token': this.config.csrfToken
            },
            timeout: 30000, // 30 seconds
            error: (xhr, status, error) => {
                this.handleAjaxError(xhr, status, error);
            }
        });
    },
    
    // Handle AJAX errors
    handleAjaxError: function(xhr, status, error) {
        let message = 'An error occurred. Please try again.';
        
        if (status === 'timeout') {
            message = 'Request timed out. Please check your connection.';
        } else if (xhr.status === 0) {
            message = 'Network error. Please check your connection.';
        } else if (xhr.status === 401) {
            message = 'Session expired. Please login again.';
            setTimeout(() => {
                window.location.href = this.config.baseUrl + '/login.php';
            }, 2000);
        } else if (xhr.status === 403) {
            message = 'Access denied. You do not have permission.';
        } else if (xhr.status === 404) {
            message = 'Resource not found.';
        } else if (xhr.status === 500) {
            message = 'Server error. Please contact support.';
        }
        
        this.showAlert('error', 'Error', message);
    },
    
    // Global click handler
    handleGlobalClick: function(e) {
        // Handle remove file buttons
        if (e.target.closest('.remove-file')) {
            e.preventDefault();
            const btn = e.target.closest('.remove-file');
            const fileName = btn.dataset.file;
            const input = btn.closest('.file-upload-area').querySelector('input[type="file"]');
            
            if (input) {
                const dt = new DataTransfer();
                const files = Array.from(input.files).filter(f => f.name !== fileName);
                files.forEach(f => dt.items.add(f));
                input.files = dt.files;
                
                btn.closest('.file-info').remove();
            }
        }
        
        // Handle remove image buttons
        if (e.target.closest('.remove-btn')) {
            e.preventDefault();
            const btn = e.target.closest('.remove-btn');
            btn.closest('.image-preview').remove();
        }
    },
    
    // Form submission handler
    handleFormSubmit: function(e) {
        const form = e.target;
        
        // Check if form has validation
        if (form.classList.contains('needs-validation')) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                form.classList.add('was-validated');
                return;
            }
        }
        
        // Prevent double submission
        const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        if (submitBtn && submitBtn.disabled) {
            e.preventDefault();
            return;
        }
        
        // Disable submit button
        if (submitBtn) {
            submitBtn.disabled = true;
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            
            // Re-enable button after 3 seconds (safety measure)
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }, 3000);
        }
    },
    
    // Input validation handler
    handleInputValidation: function(e) {
        const input = e.target;
        
        // Real-time validation
        if (input.classList.contains('validate-email')) {
            this.validateEmail(input);
        } else if (input.classList.contains('validate-phone')) {
            this.validatePhone(input);
        } else if (input.classList.contains('validate-nip')) {
            this.validateNIP(input);
        }
    },
    
    // Validate email
    validateEmail: function(input) {
        const email = input.value;
        const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        
        if (email && !isValid) {
            input.classList.add('is-invalid');
            input.classList.remove('is-valid');
        } else if (email && isValid) {
            input.classList.add('is-valid');
            input.classList.remove('is-invalid');
        } else {
            input.classList.remove('is-valid', 'is-invalid');
        }
    },
    
    // Validate phone
    validatePhone: function(input) {
        const phone = input.value;
        const isValid = /^[\d\s\-\+\(\)]+$/.test(phone);
        
        if (phone && !isValid) {
            input.classList.add('is-invalid');
            input.classList.remove('is-valid');
        } else if (phone && isValid) {
            input.classList.add('is-valid');
            input.classList.remove('is-invalid');
        } else {
            input.classList.remove('is-valid', 'is-invalid');
        }
    },
    
    // Validate NIP (Nomor Induk Pegawai)
    validateNIP: function(input) {
        const nip = input.value;
        const isValid = /^\d{18}$/.test(nip);
        
        if (nip && !isValid) {
            input.classList.add('is-invalid');
            input.classList.remove('is-valid');
        } else if (nip && isValid) {
            input.classList.add('is-valid');
            input.classList.remove('is-invalid');
        } else {
            input.classList.remove('is-valid', 'is-invalid');
        }
    },
    
    // Window resize handler
    handleWindowResize: function() {
        // Adjust sidebar on mobile
        if (window.innerWidth < 992) {
            document.getElementById('sidebar').classList.remove('collapsed');
        }
    },
    
    // Before unload handler
    handleBeforeUnload: function(e) {
        // Check if there are unsaved changes
        const unsavedForms = document.querySelectorAll('form.dirty');
        if (unsavedForms.length > 0) {
            e.preventDefault();
            e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
        }
    },
    
    // Check session timeout
    checkSessionTimeout: function() {
        const timeout = this.config.sessionTimeout * 1000; // Convert to milliseconds
        const warningTime = timeout - 60000; // 1 minute before timeout
        
        if (warningTime > 0) {
            setTimeout(() => {
                this.showAlert('warning', 'Session Warning', 
                    'Your session will expire in 1 minute. Please save your work and refresh the page to continue.');
            }, warningTime);
        }
    },
    
    // Show toast notification
    showToast: function(type, title, message, duration = 3000) {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: duration,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            }
        });

        Toast.fire({
            icon: type,
            title: title,
            text: message
        });
    },
    
    // Show alert
    showAlert: function(type, title, message, confirmText = 'OK') {
        Swal.fire({
            icon: type,
            title: title,
            text: message,
            confirmButtonText: confirmText,
            confirmButtonColor: '#0d6efd'
        });
    },
    
    // Confirm dialog
    confirmDialog: function(title, message, confirmText = 'Yes', cancelText = 'Cancel') {
        return Swal.fire({
            title: title,
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: confirmText,
            cancelButtonText: cancelText,
            reverseButtons: true
        });
    },
    
    // Format file size
    formatFileSize: function(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    },
    
    // Format date
    formatDate: function(dateString, format = 'YYYY-MM-DD') {
        const date = new Date(dateString);
        const options = {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        };
        return date.toLocaleDateString('id-ID', options);
    },
    
    // Format currency
    formatCurrency: function(amount, currency = 'IDR') {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: currency
        }).format(amount);
    },
    
    // Generate random string
    generateRandomString: function(length = 8) {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        let result = '';
        for (let i = 0; i < length; i++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return result;
    },
    
    // AJAX request with error handling
    ajaxRequest: function(url, method = 'GET', data = null, successCallback = null, errorCallback = null) {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': this.config.csrfToken
            }
        };

        if (data && method !== 'GET') {
            options.body = JSON.stringify(data);
        }

        fetch(url, options)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (successCallback) successCallback(data);
                } else {
                    if (errorCallback) {
                        errorCallback(data);
                    } else {
                        this.showAlert('error', 'Error', data.message || 'An error occurred');
                    }
                }
            })
            .catch(error => {
                console.error('AJAX Error:', error);
                if (errorCallback) {
                    errorCallback({ message: 'Network error. Please try again.' });
                } else {
                    this.showAlert('error', 'Network Error', 'Please check your connection and try again.');
                }
            });
    },
    
    // Mark form as dirty (has unsaved changes)
    markFormDirty: function(form) {
        form.classList.add('dirty');
        
        // Add change listeners to all inputs
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('change', () => {
                form.classList.add('dirty');
            });
        });
    },
    
    // Mark form as clean (saved)
    markFormClean: function(form) {
        form.classList.remove('dirty');
    },
    
    // Log to console (only in debug mode)
    log: function(...args) {
        if (this.config.debug) {
            console.log('[LPM]', ...args);
        }
    },
    
    // Error handler
    error: function(...args) {
        console.error('[LPM Error]', ...args);
        if (this.config.debug) {
            debugger;
        }
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    LPM.init();
});

// Expose LPM object to global scope
window.LPM = LPM;