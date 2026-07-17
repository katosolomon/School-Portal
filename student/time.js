/**
 * Page Time Tracker - JavaScript Component
 * Tracks time spent on page and sends to server
 */

class PageTimeTracker {
    constructor(pageName, options = {}) {
        this.pageName = pageName || this.getPageName();
        this.startTime = Date.now();
        this.timeSpent = 0;
        this.isActive = true;
        this.saveInterval = options.saveInterval || 40000;
        this.minTimeToLog = options.minTimeToLog || 6;
        this.apiEndpoint = options.apiEndpoint || 'lofts.php';
        
        this.init();
    }
    
    /**
     * Get page name from URL or title
     */
    getPageName() {
        const path = window.location.pathname;
        const pageName = path.split('/').pop().replace('.php', '') || 'home';
        return pageName;
    }
    
    /**
     * Initialize tracking
     */
    init() {
        // Track when user leaves or switches tabs
        window.addEventListener('beforeunload', () => this.saveTime());
        window.addEventListener('pagehide', () => this.saveTime());
        
        // Track visibility changes (tab switching)
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.pauseTracking();
            } else {
                this.resumeTracking();
            }
        });
        
        // Track when window loses/gains focus
        window.addEventListener('blur', () => this.pauseTracking());
        window.addEventListener('focus', () => this.resumeTracking());
        
        // Auto-save periodically
        this.intervalId  = setInterval(() => {
            if (this.isActive) {
                this.saveTime();
            }
        }, this.saveInterval);
        
    }
    
    /**
     * Pause tracking when user is inactive
     */
    pauseTracking() {
        if (this.isActive) {
            this.updateTimeSpent();
            this.isActive = false;
            this.saveTime();
          
        }
    }
    
    /**
     * Resume tracking when user returns
     */
    resumeTracking() {
        if (!this.isActive) {
            this.startTime = Date.now();
            this.isActive = true;
          
        }
    }
    
    /**
     * Update accumulated time spent
     */
    updateTimeSpent() {
        if (this.isActive) {
            const currentTime = Date.now();
            const elapsed = Math.floor((currentTime - this.startTime) / 1000);
            this.timeSpent += elapsed;
            this.startTime = currentTime;
        }
    }
    
    /**
     * Save time to server
     */
    async saveTime() {
        this.updateTimeSpent();
        
        if (this.timeSpent < this.minTimeToLog) {
            
            return;
        }
        
        const data = {
            page_name: this.pageName,
            time_spent: this.timeSpent,
            page_url: window.location.href
        };
        
        try {
        
                // Fallback to fetch
                await fetch(this.apiEndpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data),
                    keepalive: true
                });
            
            
            
            // Reset counter after successful save
           this.timeSpent = 0;
            
        } catch (error) {
          
        }
    }
    
    /**
     * Get current time spent (without saving)
     */
    getCurrentTime() {
        this.updateTimeSpent();
        return this.timeSpent;
    }
    
    /**
     * Format seconds to readable time
     */
    formatTime(seconds) {
        const hours = Math.floor(seconds / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);
        const secs = seconds % 60;
        
        if (hours > 0) {
            return `${hours}h ${minutes}m ${secs}s`;
        } else if (minutes > 0) {
            return `${minutes}m ${secs}s`;
        } else {
            return `${secs}s`;
        }
    }
    
    /**
     * Stop tracking and clean up
     */
    destroy() {
        this.saveTime();
        clearInterval(this.intervalId);
        
    }
}