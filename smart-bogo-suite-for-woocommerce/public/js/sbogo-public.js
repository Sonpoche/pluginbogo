/**
 * Smart BOGO Suite Public JavaScript
 */

(function($) {
    'use strict';

    /**
     * Smart BOGO Suite Public Class
     */
    class SmartBogoPublic {
        constructor() {
            this.quantityTimeout = null;
            this.init();
        }

        init() {
            this.bindEvents();
            this.initProductSuggestions();
            this.updateCartStatus();
            this.initProgressBar();
            this.addStyles();
        }

        bindEvents() {
            // Product suggestions toggle
            $(document).on('click', '.sbogo-suggest-products', this.toggleSuggestions.bind(this));
            $(document).on('click', '.sbogo-close-suggestions', this.closeSuggestions.bind(this));
            $(document).on('click', '.sbogo-suggestions-popup', this.handlePopupClick.bind(this));

            // Quick add to cart
            $(document).on('click', '.sbogo-quick-add', this.quickAddToCart.bind(this));

            // Update cart on quantity changes
            $(document).on('change', '.qty', this.handleQuantityChange.bind(this));
            $(document).on('input', '.qty', this.handleQuantityChange.bind(this));

            // Update cart status on cart updates
            $(document.body).on('updated_cart_totals', this.updateCartStatus.bind(this));
            $(document.body).on('added_to_cart', this.handleAddedToCart.bind(this));
            $(document.body).on('removed_from_cart', this.updateCartStatus.bind(this));

            // Close popup on ESC key
            $(document).on('keydown', this.handleKeyDown.bind(this));

            // Message close handlers
            $(document).on('click', '.sbogo-message-close', this.handleMessageClose.bind(this));
        }

        toggleSuggestions(e) {
            e.preventDefault();
            
            const button = $(e.currentTarget);
            const popup = $('#sbogo-product-suggestions');
            
            if (popup.length && popup.hasClass('active')) {
                this.closeSuggestions();
            } else {
                this.loadSuggestions();
            }
        }

        openSuggestions() {
            const popup = $('#sbogo-product-suggestions');
            popup.addClass('active').show();
            $('body').addClass('sbogo-popup-open');
            
            // Focus management for accessibility
            setTimeout(() => {
                popup.find('.sbogo-close-suggestions').focus();
            }, 100);
        }

        closeSuggestions() {
            const popup = $('#sbogo-product-suggestions');
            popup.removeClass('active').fadeOut(300);
            $('body').removeClass('sbogo-popup-open');
            
            // Return focus to trigger button
            $('.sbogo-suggest-products').focus();
        }

        handlePopupClick(e) {
            if ($(e.target).hasClass('sbogo-suggestions-popup')) {
                this.closeSuggestions();
            }
        }

        handleKeyDown(e) {
            if (e.keyCode === 27 && $('#sbogo-product-suggestions').hasClass('active')) {
                this.closeSuggestions();
            }
        }

        loadSuggestions() {
            this.showLoading('.sbogo-suggest-products');

            $.ajax({
                url: sbogo_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'sbogo_get_suggested_products',
                    nonce: sbogo_ajax.nonce,
                    limit: 4
                },
                success: (response) => {
                    this.hideLoading('.sbogo-suggest-products');
                    
                    if (response.success && response.data.products && response.data.products.length > 0) {
                        this.renderSuggestions(response.data.products);
                        this.openSuggestions();
                    } else {
                        this.showMessage(sbogo_ajax.messages.error || 'No products found', 'error');
                    }
                },
                error: () => {
                    this.hideLoading('.sbogo-suggest-products');
                    this.showMessage(sbogo_ajax.messages.error || 'Connection error', 'error');
                }
            });
        }

        renderSuggestions(products) {
            let popup = $('#sbogo-product-suggestions');
            
            if (!popup.length) {
                popup = $('<div id="sbogo-product-suggestions" class="sbogo-suggestions-popup" style="display:none;"></div>');
                $('body').append(popup);
            }

            let html = '<div class="sbogo-suggestions-content">';
            html += '<div class="sbogo-suggestions-header">';
            html += '<h3>' + this.escapeHtml('Add one more to get one FREE!') + '</h3>';
            html += '<button type="button" class="sbogo-close-suggestions" aria-label="Close">&times;</button>';
            html += '</div>';
            html += '<div class="sbogo-products-grid">';

            products.forEach(product => {
                html += '<div class="sbogo-product-item">';
                
                if (product.image) {
                    html += '<div class="sbogo-product-image">';
                    html += '<img src="' + this.escapeHtml(product.image) + '" alt="' + this.escapeHtml(product.name) + '" loading="lazy" />';
                    html += '</div>';
                }
                
                html += '<div class="sbogo-product-info">';
                html += '<h4 class="sbogo-product-title">';
                html += '<a href="' + this.escapeHtml(product.url) + '">' + this.escapeHtml(product.name) + '</a>';
                html += '</h4>';
                html += '<div class="sbogo-product-price">' + product.price + '</div>';
                
                html += '<div class="sbogo-product-actions">';
                html += '<a href="' + this.escapeHtml(product.url) + '" class="button sbogo-view-product">View Product</a>';
                
                if (product.id) {
                    html += '<button type="button" class="button alt sbogo-quick-add" data-product-id="' + product.id + '" data-quantity="1">Add to Cart</button>';
                }
                
                html += '</div>';
                html += '</div>';
                html += '</div>';
            });

            html += '</div></div>';
            popup.html(html);
        }

        quickAddToCart(e) {
            e.preventDefault();
            
            const button = $(e.currentTarget);
            const productId = button.data('product-id');
            const quantity = button.data('quantity') || 1;
            
            if (!productId) {
                this.showMessage('Invalid product', 'error');
                return;
            }

            this.showLoading(button);

            $.ajax({
                url: sbogo_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'sbogo_quick_add_to_cart',
                    nonce: sbogo_ajax.nonce,
                    product_id: productId,
                    quantity: quantity
                },
                success: (response) => {
                    this.hideLoading(button);
                    
                    if (response.success) {
                        this.showMessage(response.data.message || 'Product added to cart', 'success');
                        this.updateCartStatus();
                        this.closeSuggestions();
                        
                        // Trigger WooCommerce events
                        $(document.body).trigger('added_to_cart', [
                            response.data.cart_item_key || '',
                            productId,
                            quantity,
                            button
                        ]);
                        
                        // Update cart widget
                        if (response.data.cart_count !== undefined) {
                            this.updateCartWidget(response.data);
                        }
                        
                    } else {
                        this.showMessage(response.data.message || sbogo_ajax.messages.error, 'error');
                    }
                },
                error: () => {
                    this.hideLoading(button);
                    this.showMessage(sbogo_ajax.messages.error || 'Connection error', 'error');
                }
            });
        }

        updateCartStatus() {
            if (!$('.sbogo-cart-message').length && !$('.sbogo-progress-container').length) {
                return;
            }

            $.ajax({
                url: sbogo_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'sbogo_get_cart_status',
                    nonce: sbogo_ajax.nonce
                },
                success: (response) => {
                    if (response.success && response.data.status) {
                        this.updateCartMessage(response.data.status);
                        this.updateProgressBar(response.data.status);
                    }
                },
                error: () => {
                    // Silent fail for status updates
                }
            });
        }

        updateCartMessage(status) {
            const messageEl = $('.sbogo-cart-message');
            
            if (!messageEl.length || !status.message) {
                return;
            }

            // Update message text
            messageEl.find('.sbogo-message-text').html(status.message);
            
            // Update message class
            messageEl.removeClass('sbogo-success sbogo-almost sbogo-info');
            
            if (status.eligible) {
                messageEl.addClass('sbogo-success');
                messageEl.find('.sbogo-icon').removeClass('sbogo-icon-warning sbogo-icon-info').addClass('sbogo-icon-success').html('✓');
                messageEl.find('.sbogo-suggest-products').hide();
            } else if (status.close) {
                messageEl.addClass('sbogo-almost');
                messageEl.find('.sbogo-icon').removeClass('sbogo-icon-success sbogo-icon-info').addClass('sbogo-icon-warning').html('!');
                messageEl.find('.sbogo-suggest-products').show();
            } else {
                messageEl.addClass('sbogo-info');
                messageEl.find('.sbogo-icon').removeClass('sbogo-icon-success sbogo-icon-warning').addClass('sbogo-icon-info').html('i');
                messageEl.find('.sbogo-suggest-products').show();
            }
        }

        updateProgressBar(status) {
            const progressBar = $('.sbogo-progress-fill');
            const progressText = $('.sbogo-progress-text');
            
            if (!progressBar.length) {
                return;
            }

            let progress = 0;
            let text = 'Add 2 items for BOGO offer';
            
            if (status.eligible) {
                progress = 100;
                text = 'BOGO offer active!';
            } else if (status.close) {
                progress = 50;
                text = 'Add 1 more item for BOGO!';
            }

            progressBar.animate({'width': progress + '%'}, 300);
            progressText.text(text);
        }

        handleQuantityChange() {
            clearTimeout(this.quantityTimeout);
            this.quantityTimeout = setTimeout(() => {
                this.updateCartStatus();
            }, 500);
        }

        handleAddedToCart(event, cartItemKey, productId, quantity) {
            setTimeout(() => {
                this.updateCartStatus();
                this.checkBogoActivation();
            }, 100);
        }

        checkBogoActivation() {
            $.ajax({
                url: sbogo_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'sbogo_get_cart_status',
                    nonce: sbogo_ajax.nonce
                },
                success: (response) => {
                    if (response.success && response.data.status && response.data.status.eligible) {
                        this.showMessage(sbogo_ajax.messages.bogo_active || 'BOGO offer is now active!', 'success');
                        this.announceToScreenReader('BOGO offer activated');
                    }
                }
            });
        }

        updateCartWidget(data) {
            // Update cart count in various possible selectors
            const cartCountSelectors = [
                '.cart-contents-count',
                '.cart-count',
                '.count',
                '.woocommerce-cart-tab-badge',
                '.cart-quantity'
            ];
            
            cartCountSelectors.forEach(selector => {
                $(selector).text(data.cart_count || '0');
            });
            
            // Update cart total
            if (data.cart_total) {
                $('.cart-total .amount, .cart-total, .cart-subtotal').html(data.cart_total);
            }
            
            // Animate cart icon
            $('.cart-icon, .cart-contents, .shopping-cart').addClass('sbogo-bounce');
            setTimeout(() => {
                $('.cart-icon, .cart-contents, .shopping-cart').removeClass('sbogo-bounce');
            }, 600);
        }

        initProductSuggestions() {
            // Initialize suggestions functionality
            if ($('.sbogo-suggest-products').length) {
                // Add accessibility attributes
                $('.sbogo-suggest-products').attr({
                    'aria-expanded': 'false',
                    'aria-haspopup': 'dialog'
                });
            }
        }

        initProgressBar() {
            if ($('.sbogo-progress-container').length) {
                // Initialize with current status
                setTimeout(() => {
                    this.updateCartStatus();
                }, 500);
            }
        }

        showLoading(element) {
            $(element).addClass('sbogo-loading').prop('disabled', true);
        }

        hideLoading(element) {
            $(element).removeClass('sbogo-loading').prop('disabled', false);
        }

        showMessage(message, type = 'info') {
            // Remove existing messages
            $('.sbogo-temp-message').remove();
            
            const messageClass = `sbogo-temp-message sbogo-message-${type}`;
            const messageHtml = `
                <div class="${messageClass}" role="alert">
                    <div class="sbogo-message-content">
                        <span class="sbogo-message-text">${this.escapeHtml(message)}</span>
                        <button type="button" class="sbogo-message-close" aria-label="Close message">&times;</button>
                    </div>
                </div>
            `;
            
            $('body').prepend(messageHtml);
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                $('.sbogo-temp-message').fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);

            // Announce to screen readers
            this.announceToScreenReader(message);
        }

        handleMessageClose(e) {
            $(e.currentTarget).closest('.sbogo-temp-message').fadeOut(300, function() {
                $(this).remove();
            });
        }

        escapeHtml(text) {
            if (typeof text !== 'string') return text;
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        announceToScreenReader(message) {
            const announcement = $('<div class="sbogo-sr-only" aria-live="polite"></div>');
            announcement.text(message);
            $('body').append(announcement);
            
            setTimeout(() => {
                announcement.remove();
            }, 1000);
        }

        addStyles() {
            if ($('#sbogo-temp-styles').length) return;
            
            const styles = `
                <style id="sbogo-temp-styles">
                .sbogo-temp-message {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    z-index: 10000;
                    background: white;
                    border: 1px solid #ddd;
                    border-radius: 6px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    max-width: 400px;
                    min-width: 300px;
                    animation: sbogo-slide-in 0.3s ease-out;
                }
                
                .sbogo-temp-message.sbogo-message-success {
                    border-color: var(--sbogo-success-color, #27ae60);
                    background: #d4edda;
                    color: #155724;
                }
                
                .sbogo-temp-message.sbogo-message-error {
                    border-color: #dc3545;
                    background: #f8d7da;
                    color: #721c24;
                }
                
                .sbogo-temp-message.sbogo-message-info {
                    border-color: #17a2b8;
                    background: #d1ecf1;
                    color: #0c5460;
                }
                
                .sbogo-temp-message .sbogo-message-content {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    padding: 12px 16px;
                    gap: 12px;
                }
                
                .sbogo-temp-message .sbogo-message-text {
                    flex: 1;
                    font-size: 14px;
                    line-height: 1.4;
                }
                
                .sbogo-temp-message .sbogo-message-close {
                    background: none;
                    border: none;
                    font-size: 18px;
                    cursor: pointer;
                    padding: 4px;
                    opacity: 0.7;
                    transition: opacity 0.2s;
                    flex-shrink: 0;
                }
                
                .sbogo-temp-message .sbogo-message-close:hover {
                    opacity: 1;
                }
                
                @keyframes sbogo-slide-in {
                    from {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                    to {
                        transform: translateX(0);
                        opacity: 1;
                    }
                }
                
                .sbogo-bounce {
                    animation: sbogo-bounce-animation 0.6s ease-in-out;
                }
                
                @keyframes sbogo-bounce-animation {
                    0%, 20%, 50%, 80%, 100% {
                        transform: translateY(0);
                    }
                    40% {
                        transform: translateY(-10px);
                    }
                    60% {
                        transform: translateY(-5px);
                    }
                }
                
                body.sbogo-popup-open {
                    overflow: hidden;
                }
                
                .sbogo-sr-only {
                    position: absolute !important;
                    width: 1px !important;
                    height: 1px !important;
                    padding: 0 !important;
                    margin: -1px !important;
                    overflow: hidden !important;
                    clip: rect(0, 0, 0, 0) !important;
                    white-space: nowrap !important;
                    border: 0 !important;
                }
                
                .sbogo-product-actions {
                    display: flex;
                    gap: 8px;
                    margin-top: 12px;
                }
                
                .sbogo-product-actions .button {
                    flex: 1;
                    text-align: center;
                    font-size: 12px;
                    padding: 8px 12px;
                }
                
                @media (max-width: 768px) {
                    .sbogo-temp-message {
                        top: 10px;
                        right: 10px;
                        left: 10px;
                        max-width: none;
                        min-width: auto;
                    }
                    
                    .sbogo-product-actions {
                        flex-direction: column;
                    }
                    
                    .sbogo-suggestions-popup {
                        padding: 10px;
                    }
                }
                
                @media (prefers-reduced-motion: reduce) {
                    .sbogo-temp-message {
                        animation: none;
                    }
                    
                    .sbogo-bounce {
                        animation: none;
                    }
                }
                </style>
            `;
            
            $('head').append(styles);
        }

        log(message, data = null) {
            if (window.console && window.console.log && typeof sbogo_ajax !== 'undefined' && sbogo_ajax.debug) {
                console.log('SBOGO:', message, data);
            }
        }
    }

    /**
     * Initialize when document is ready
     */
    $(document).ready(function() {
        // Check if sbogo_ajax is available
        if (typeof sbogo_ajax === 'undefined') {
            console.warn('SBOGO: sbogo_ajax object not found');
            return;
        }

        // Initialize Smart BOGO functionality
        window.smartBogoPublic = new SmartBogoPublic();
        
        // Auto-update cart status on page load if we're on relevant pages
        if (sbogo_ajax.is_cart || sbogo_ajax.is_checkout) {
            setTimeout(() => {
                if (window.smartBogoPublic) {
                    window.smartBogoPublic.updateCartStatus();
                }
            }, 1000);
        }
        
        // Handle fragment updates (for cart page)
        $(document.body).on('wc_fragments_refreshed', function() {
            if (window.smartBogoPublic) {
                setTimeout(() => {
                    window.smartBogoPublic.updateCartStatus();
                }, 100);
            }
        });
    });

})(jQuery);