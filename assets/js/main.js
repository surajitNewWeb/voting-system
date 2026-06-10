// assets/js/main.js
// Theme Management
class ThemeManager {
    constructor() {
        this.init();
    }
    
    init() {
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            document.body.classList.add('dark-mode');
        }
        this.setupToggle();
    }
    
    setupToggle() {
        const toggle = document.getElementById('themeToggle');
        if (toggle) {
            toggle.addEventListener('click', () => {
                document.body.classList.toggle('dark-mode');
                const isDark = document.body.classList.contains('dark-mode');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            });
        }
    }
}

// Sidebar Management
class SidebarManager {
    constructor() {
        this.sidebar = document.querySelector('.sidebar');
        this.mainContent = document.querySelector('.main-content');
        this.init();
    }
    
    init() {
        const toggle = document.getElementById('sidebarToggle');
        if (toggle) {
            toggle.addEventListener('click', () => this.toggle());
        }
        
        const savedState = localStorage.getItem('sidebarCollapsed');
        if (savedState === 'true') {
            this.collapse();
        }
        
        this.setupMobile();
    }
    
    toggle() {
        if (this.sidebar.classList.contains('collapsed')) {
            this.expand();
        } else {
            this.collapse();
        }
    }
    
    collapse() {
        this.sidebar.classList.add('collapsed');
        this.mainContent.classList.add('expanded');
        localStorage.setItem('sidebarCollapsed', 'true');
    }
    
    expand() {
        this.sidebar.classList.remove('collapsed');
        this.mainContent.classList.remove('expanded');
        localStorage.setItem('sidebarCollapsed', 'false');
    }
    
    setupMobile() {
        const mobileToggle = document.getElementById('mobileMenuToggle');
        if (mobileToggle) {
            mobileToggle.addEventListener('click', () => {
                this.sidebar.classList.toggle('mobile-open');
            });
        }
    }
}

// Toast Notifications
class ToastManager {
    static show(message, type = 'success') {
        const container = document.getElementById('toastContainer') || this.createContainer();
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
            <span>${message}</span>
        `;
        container.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }
    
    static createContainer() {
        const container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        document.body.appendChild(container);
        return container;
    }
}

// AJAX Handler
class API {
    static async request(url, method = 'GET', data = null) {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        
        if (data) {
            options.body = JSON.stringify(data);
        }
        
        try {
            const response = await fetch(url, options);
            const result = await response.json();
            
            if (!response.ok) {
                throw new Error(result.message || 'Something went wrong');
            }
            
            return result;
        } catch (error) {
            ToastManager.show(error.message, 'error');
            throw error;
        }
    }
    
    static get(url) {
        return this.request(url);
    }
    
    static post(url, data) {
        return this.request(url, 'POST', data);
    }
    
    static put(url, data) {
        return this.request(url, 'PUT', data);
    }
    
    static delete(url) {
        return this.request(url, 'DELETE');
    }
}

// Charts Initialization
class ChartManager {
    static initUserGrowthChart() {
        const ctx = document.getElementById('userGrowthChart');
        if (!ctx) return;
        
        return new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Users',
                    data: [0, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55],
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
    
    static initRevenueChart() {
        const ctx = document.getElementById('revenueChart');
        if (!ctx) return;
        
        return new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Revenue',
                    data: [12500, 15000, 18000, 22000, 28000, 35000],
                    backgroundColor: '#6366f1',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                }
            }
        });
    }
    
    static initElectionStatsChart() {
        const ctx = document.getElementById('electionStatsChart');
        if (!ctx) return;
        
        return new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'Ongoing', 'Upcoming'],
                datasets: [{
                    data: [5, 2, 3],
                    backgroundColor: ['#10b981', '#f59e0b', '#6366f1'],
                    borderWidth: 0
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
}

// Face Authentication
class FaceAuth {
    static async setupWebcam(videoElement) {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: true });
            videoElement.srcObject = stream;
            return stream;
        } catch (error) {
            ToastManager.show('Unable to access webcam', 'error');
            throw error;
        }
    }
    
    static async capturePhoto(videoElement) {
        const canvas = document.createElement('canvas');
        canvas.width = videoElement.videoWidth;
        canvas.height = videoElement.videoHeight;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(videoElement, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL('image/jpeg');
    }
    
    static async verifyFace(imageData, userId) {
        try {
            const response = await API.post('/api/face-verify.php', {
                image: imageData,
                user_id: userId
            });
            return response;
        } catch (error) {
            throw error;
        }
    }
}

// Initialize on DOM Load
document.addEventListener('DOMContentLoaded', () => {
    new ThemeManager();
    new SidebarManager();
    
    // Initialize charts if they exist
    ChartManager.initUserGrowthChart();
    ChartManager.initRevenueChart();
    ChartManager.initElectionStatsChart();
    
    // Setup CSRF token for all AJAX requests
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (csrfToken) {
        fetch = (function(originalFetch) {
            return function(url, options = {}) {
                options.headers = options.headers || {};
                options.headers['X-CSRF-Token'] = csrfToken;
                return originalFetch(url, options);
            };
        })(fetch);
    }
});