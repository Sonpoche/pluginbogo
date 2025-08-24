/**
 * Smart BOGO Suite Admin JavaScript
 */

(function($) {
    'use strict';

    /**
     * Smart BOGO Admin Class
     */
    class SmartBogoAdmin {
        constructor() {
            this.init();
        }

        init() {
            this.initColorPicker();
            this.bindEvents();
            this.initCategoryPreview();
            this.initTooltips();
        }

        bindEvents() {
            // Test settings button
            $(document).on('click', '.sbogo-test-settings', this.testSettings.bind(this));
            
            // Dismiss notices
            $(document).on('click', '.sbogo-dismiss-notice', this.dismissNotice.bind(this));
            
            // Category change handler
            $(document).on('change', '#sbogo_category', this.handleCategoryChange.bind(this));
            
            // Settings form validation
            $(document).on('submit', '.woocommerce-settings form', this.validateSettings.bind(this));
            
            // Premium feature clicks
            $(document).on('click', '.sbogo-premium-feature', this.handlePremiumFeature.bind(this));
        }

        initColorPicker() {
            // Initialize WordPress color picker
            if ($.fn.wpColorPicker) {
                $('#sbogo_primary_color').wpColorPicker({
                    change: this.handleColorChange.bind(this),
                    clear: this.handleColorClear.bind(this)
                });
            }
        }

        handleColorChange(event, ui) {
            const color = ui.color.toString();
            this.updateColorPreview(color);
        }

        handleColorClear() {
            this.updateColorPreview('#e74c3c');
        }

        updateColorPreview(color) {
            // Update any color preview elements
            $('.sbogo-color-preview').css('background-color', color);
            
            // Update CSS variables if in preview mode
            if ($('.sbogo-preview-mode').length) {
                document.documentElement.style.setProperty('--sbogo-primary-color', color);
            }
        }

        testSettings(e) {
            e.preventDefault();
            
            const button = $(e.currentTarget);
            this.showLoading(button);
            
            $.ajax({
                url: sbogo_admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'sbogo_test_bogo_settings',
                    nonce: sbogo_admin.nonce
                },
                success: (response) => {
                    this.hideLoading(button);
                    
                    if (response.success) {
                        this.displayTestResults(response.data.tests);
                    } else {
                        this.showNotice(response.data.message || 'Test failed', 'error');
                    }
                },
                error: () => {
                    this.hideLoading(button);
                    this.showNotice('Connection error occurred', 'error');
                }
            });
        }

        displayTestResults(tests) {
            let html = '<div class="sbogo-test-results"><h4>Configuration Test Results</h4>';
            
            tests.forEach(test => {
                html += '<div class="sbogo-test-item">';
                html += `<span class="sbogo-test-status ${test.status}">${this.getStatusIcon(test.status)}</span>`;
                html += `<strong>${this.escapeHtml(test.name)}:</strong>`;
                html += `<span>${this.escapeHtml(test.message)}</span>`;
                html += '</div>';
            });
            
            html += '</div>';
            
            // Remove existing results
            $('.sbogo-test-results').remove();
            
            // Add new results
            $('.sbogo-test-settings').after(html);
        }

        getStatusIcon(status) {
            switch(status) {
                case 'pass': return '✓';
                case 'fail': return '✗';
                case 'warning': return '!';
                default: return '?';
            }
        }

        handleCategoryChange(e) {
            const categoryId = $(e.target).val();
            
            if (categoryId) {
                this.loadCategoryProducts(categoryId);
            } else {
                this.clearCategoryPreview();
            }
        }

        loadCategoryProducts(categoryId) {
            $.ajax({
                url: sbogo_admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'sbogo_get_category_products',
                    nonce: sbogo_admin.nonce,
                    category_id: categoryId
                },
                success: (response) => {
                    if (response.success) {
                        this.displayCategoryProducts(response.data.products, response.data.total);
                    }
                }
            });
        }

        displayCategoryProducts(products, total) {
            let html = '<div class="sbogo-category-products">';
            html += `<h4>Products in Category (${total} total)</h4>`;
            
            if (products.length > 0) {
                html += '<ul class="sbogo-product-list">';
                products.forEach(product => {
                    html += `<li>${this.escapeHtml(product.name)} - $${product.price} (${product.stock})</li>`;
                });
                html += '</ul>';
                
                if (total > products.length) {
                    html += `<p><small>Showing first ${products.length} of ${total} products</small></p>`;
                }
            } else {
                html += '<p><em>No products found in this category.</em></p>';
            }
            
            html += '</div>';
            
            // Remove existing preview
            $('.sbogo-category-products').remove();
            
            // Add new preview
            $('#sbogo_category').closest('tr').after(`<tr><td colspan="2">${html}</td></tr>`);
        }

        clearCategoryPreview() {
            $('.sbogo-category-products').closest('tr').remove();
        }

        validateSettings(e) {
            const enabled = $('#sbogo_enable').is(':checked');
            const category = $('#sbogo_category').val();
            
            if (enabled && !category) {
                e.preventDefault();
                this.showNotice('Please select a category when BOGO is enabled', 'error');
                $('#sbogo_category').focus();
                return false;
            }
            
            return true;
        }

        handlePremiumFeature(e) {
            e.preventDefault();
            this.showNotice('This feature is available in the Premium version', 'info');
        }

        dismissNotice(e) {
            e.preventDefault();
            
            const noticeId = $(e.currentTarget).data('notice');
            
            $.ajax({
                url: sbogo_admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'sbogo_dismiss_notice',
                    nonce: sbogo_admin.nonce,
                    notice_id: noticeId
                },
                success: () => {
                    $(e.currentTarget).closest('.notice').fadeOut();
                }
            });
        }

        initCategoryPreview() {
            // Initialize category preview if category is already selected
            const selectedCategory = $('#sbogo_category').val();
            if (selectedCategory) {
                this.loadCategoryProducts(selectedCategory);
            }
        }

        initTooltips() {
            // Add tooltips to help icons
            $('.sbogo-setting-help').each(function() {
                const helpText = $(this).data('help');
                if (helpText) {
                    $(this).attr('title', helpText);
                }
            });
        }

        showLoading(element) {
            $(element).addClass('sbogo-loading').prop('disabled', true);
        }

        hideLoading(element) {
            $(element).removeClass('sbogo-loading').prop('disabled', false);
        }

        showNotice(message, type = 'info') {
            const noticeClass = `notice notice-${type} is-dismissible sbogo-admin-notice`;
            const noticeHtml = `
                <div class="${noticeClass}">
                    <p>${this.escapeHtml(message)}</p>
                    <button type="button" class="notice-dismiss">
                        <span class="screen-reader-text">Dismiss this notice.</span>
                    </button>
                </div>
            `;
            
            $('.sbogo-admin-wrap h1').after(noticeHtml);
            
            // Auto-dismiss after 5 seconds for non-error messages
            if (type !== 'error') {
                setTimeout(() => {
                    $(`.sbogo-admin-notice:contains("${message}")`).fadeOut();
                }, 5000);
            }
        }

        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        log(message, data = null) {
            if (window.console && window.console.log) {
                console.log('SBOGO Admin:', message, data);
            }
        }
    }

    /**
     * Initialize when document is ready
     */
    $(document).ready(function() {
        // Initialize Smart BOGO admin functionality
        window.smartBogoAdmin = new SmartBogoAdmin();
        
        // Handle WordPress notice dismissal
        $(document).on('click', '.notice-dismiss', function() {
            $(this).closest('.notice').fadeOut();
        });
        
        // Enhanced settings page experience
        if ($('body').hasClass('woocommerce_page_wc-settings')) {
            // Add test button to settings page
            const testButton = '<button type="button" class="button sbogo-test-settings">Test Configuration</button>';
            $('.woocommerce-save-button').after(testButton);
        }
    });

})(jQuery);