// Parcel Delivery System - Main JavaScript

class ParcelDeliverySystem {
    constructor() {
        this.init();
    }

    init() {
        this.initEventListeners();
        this.initAutoSave();
        this.initRealTimeUpdates();
    }

    initEventListeners() {
        // Form validation
        this.setupFormValidation();
        
        // Auto-complete for addresses
        this.setupAddressAutocomplete();
        
        // Real-time tracking updates
        this.setupTrackingUpdates();
        
        // Notification system
        this.setupNotifications();
    }

    setupFormValidation() {
        const forms = document.querySelectorAll('form[needs-validation]');
        
        forms.forEach(form => {
            form.addEventListener('submit', (e) => {
                if (!this.validateForm(form)) {
                    e.preventDefault();
                    this.showFormErrors(form);
                }
            });
        });
    }

    validateForm(form) {
        let isValid = true;
        const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
        
        inputs.forEach(input => {
            if (!input.value.trim()) {
                isValid = false;
                this.markFieldInvalid(input, 'This field is required');
            } else {
                this.markFieldValid(input);
            }
            
            // Email validation
            if (input.type === 'email' && input.value) {
                if (!this.isValidEmail(input.value)) {
                    isValid = false;
                    this.markFieldInvalid(input, 'Please enter a valid email address');
                }
            }
            
            // Phone validation
            if (input.type === 'tel' && input.value) {
                if (!this.isValidPhone(input.value)) {
                    isValid = false;
                    this.markFieldInvalid(input, 'Please enter a valid phone number');
                }
            }
        });
        
        return isValid;
    }

    markFieldInvalid(field, message) {
        field.classList.add('border-red-500');
        field.classList.remove('border-green-500');
        
        // Remove existing error message
        const existingError = field.parentNode.querySelector('.field-error');
        if (existingError) {
            existingError.remove();
        }
        
        // Add error message
        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error text-red-500 text-xs mt-1';
        errorDiv.textContent = message;
        field.parentNode.appendChild(errorDiv);
    }

    markFieldValid(field) {
        field.classList.remove('border-red-500');
        field.classList.add('border-green-500');
        
        // Remove error message
        const existingError = field.parentNode.querySelector('.field-error');
        if (existingError) {
            existingError.remove();
        }
    }

    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    isValidPhone(phone) {
        const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
        return phoneRegex.test(phone.replace(/[\s\-\(\)]/g, ''));
    }

    showFormErrors(form) {
        const firstError = form.querySelector('.border-red-500');
        if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstError.focus();
        }
    }

    setupAddressAutocomplete() {
        // This would integrate with Google Maps API
        const addressInputs = document.querySelectorAll('.address-autocomplete');
        
        addressInputs.forEach(input => {
            input.addEventListener('input', this.debounce((e) => {
                this.fetchAddressSuggestions(e.target.value);
            }, 300));
        });
    }

    async fetchAddressSuggestions(query) {
        if (query.length < 3) return;
        
        try {
            const response = await fetch(`/api/address/suggestions?q=${encodeURIComponent(query)}`);
            const suggestions = await response.json();
            this.showAddressSuggestions(suggestions);
        } catch (error) {
            console.error('Error fetching address suggestions:', error);
        }
    }

    setupTrackingUpdates() {
        // Real-time tracking updates using WebSocket or polling
        setInterval(() => {
            this.updateActiveTrackings();
        }, 10000); // Update every 10 seconds
    }

    async updateActiveTrackings() {
        const activeTrackings = document.querySelectorAll('[data-tracking-number]');
        
        for (const element of activeTrackings) {
            const trackingNumber = element.dataset.trackingNumber;
            try {
                const response = await fetch(`/api/tracking?tracking=${trackingNumber}`);
                const data = await response.json();
                this.updateTrackingUI(element, data);
            } catch (error) {
                console.error('Error updating tracking:', error);
            }
        }
    }

    updateTrackingUI(element, trackingData) {
        const statusElement = element.querySelector('.tracking-status');
        const progressElement = element.querySelector('.tracking-progress');
        
        if (statusElement) {
            statusElement.textContent = this.formatStatus(trackingData.current_status);
            statusElement.className = `tracking-status ${this.getStatusClass(trackingData.current_status)}`;
        }
        
        if (progressElement) {
            this.updateProgressBar(progressElement, trackingData.current_status);
        }
    }

    formatStatus(status) {
        const statusMap = {
            'pending': 'Pending',
            'assigned': 'Assigned to Rider',
            'picked_up': 'Picked Up',
            'in_transit': 'In Transit',
            'delivered': 'Delivered',
            'cancelled': 'Cancelled'
        };
        return statusMap[status] || status;
    }

    getStatusClass(status) {
        const classMap = {
            'pending': 'status-pending',
            'assigned': 'status-assigned',
            'picked_up': 'status-picked_up',
            'in_transit': 'status-in_transit',
            'delivered': 'status-delivered',
            'cancelled': 'status-cancelled'
        };
        return classMap[status] || 'status-pending';
    }

    updateProgressBar(progressElement, status) {
        const progressMap = {
            'pending': '20%',
            'assigned': '40%',
            'picked_up': '60%',
            'in_transit': '80%',
            'delivered': '100%',
            'cancelled': '0%'
        };
        
        progressElement.style.width = progressMap[status] || '20%';
    }

    setupNotifications() {
        // Check for new notifications
        if ('Notification' in window) {
            this.requestNotificationPermission();
        }
    }

    async requestNotificationPermission() {
        if (Notification.permission === 'default') {
            await Notification.requestPermission();
        }
    }

    showNotification(title, message) {
        if (Notification.permission === 'granted') {
            new Notification(title, {
                body: message,
                icon: '/assets/images/logo.png'
            });
        }
        
        // Also show in-app notification
        this.showInAppNotification(title, message);
    }

    showInAppNotification(title, message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg border-l-4 z-50 transform translate-x-full transition-transform duration-300 ${
            type === 'success' ? 'bg-green-50 border-green-500 text-green-800' :
            type === 'error' ? 'bg-red-50 border-red-500 text-red-800' :
            type === 'warning' ? 'bg-yellow-50 border-yellow-500 text-yellow-800' :
            'bg-blue-50 border-blue-500 text-blue-800'
        }`;
        
        notification.innerHTML = `
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas ${
                        type === 'success' ? 'fa-check-circle' :
                        type === 'error' ? 'fa-exclamation-circle' :
                        type === 'warning' ? 'fa-exclamation-triangle' :
                        'fa-info-circle'
                    }"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium">${title}</h3>
                    <div class="mt-1 text-sm">${message}</div>
                </div>
                <button class="ml-auto pl-3" onclick="this.parentElement.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => {
            notification.classList.remove('translate-x-full');
        }, 100);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.classList.add('translate-x-full');
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }
        }, 5000);
    }

    initAutoSave() {
        // Auto-save form data
        const autoSaveForms = document.querySelectorAll('form[data-auto-save]');
        
        autoSaveForms.forEach(form => {
            const inputs = form.querySelectorAll('input, textarea, select');
            
            inputs.forEach(input => {
                input.addEventListener('input', this.debounce(() => {
                    this.saveFormData(form);
                }, 1000));
            });
        });
    }

    saveFormData(form) {
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        
        localStorage.setItem(`autoSave_${form.id}`, JSON.stringify(data));
        
        this.showInAppNotification('Auto-saved', 'Your changes have been auto-saved', 'success');
    }

    loadFormData(form) {
        const savedData = localStorage.getItem(`autoSave_${form.id}`);
        
        if (savedData) {
            const data = JSON.parse(savedData);
            
            Object.keys(data).forEach(key => {
                const input = form.querySelector(`[name="${key}"]`);
                if (input) {
                    input.value = data[key];
                }
            });
            
            this.showInAppNotification('Form restored', 'Your previous changes have been restored', 'info');
        }
    }

    // Utility function for debouncing
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Utility function for formatting dates
    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    // Utility function for formatting currency
    formatCurrency(amount, currency = 'USD') {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: currency
        }).format(amount);
    }

    // API helper functions
    async apiCall(endpoint, options = {}) {
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'same-origin'
        };

        const config = { ...defaultOptions, ...options };

        try {
            const response = await fetch(endpoint, config);
            
            if (!response.ok) {
                throw new Error(`API call failed: ${response.statusText}`);
            }
            
            return await response.json();
        } catch (error) {
            console.error('API call error:', error);
            this.showInAppNotification('Error', 'Failed to fetch data. Please try again.', 'error');
            throw error;
        }
    }
}

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    window.ParcelApp = new ParcelDeliverySystem();
    
    // Add global utility functions
    window.formatDate = (dateString) => window.ParcelApp.formatDate(dateString);
    window.formatCurrency = (amount, currency) => window.ParcelApp.formatCurrency(amount, currency);
    
    // Add global notification function
    window.showNotification = (title, message, type) => window.ParcelApp.showInAppNotification(title, message, type);
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ParcelDeliverySystem;
}