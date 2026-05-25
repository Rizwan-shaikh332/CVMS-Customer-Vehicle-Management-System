<?php
/**
 * Global Progress Indicator Component
 * Include this in all admin pages to show message queue progress
 */
?>
<!-- Task Progress Indicator - Global -->
<div class="task-indicator" id="taskIndicator">
    <svg class="progress-ring" id="progressRing">
        <circle class="progress-ring-circle" id="progressCircle" stroke="white" r="39" cx="40" cy="40" />
    </svg>
    <div class="task-count">
        <div class="task-number" id="taskNumber">0</div>
        <div class="task-label">Sending...</div>
    </div>
</div>

<!-- Task Popup Details -->
<div class="task-popup" id="taskPopup">
    <div class="task-popup-title">📬 Message Queue</div>
    <div class="task-stat">
        <span class="task-stat-label">Total:</span>
        <span class="task-stat-value" id="taskTotal">0</span>
    </div>
    <div class="task-stat">
        <span class="task-stat-label">Sent:</span>
        <span class="task-stat-value" id="taskSent">0</span>
    </div>
    <div class="task-stat">
        <span class="task-stat-label">Remaining:</span>
        <span class="task-stat-value" id="taskRemaining">0</span>
    </div>
    <div class="task-progress-bar">
        <div class="task-progress-fill" id="taskProgressFill"></div>
    </div>
</div>

<style>
    /* Task Progress Indicator */
    .task-indicator {
        position: fixed;
        bottom: 20px;
        left: 20px;
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        z-index: 999;
        cursor: pointer;
        transition: all 0.3s ease;
        opacity: 0;
        visibility: hidden;
        transform: scale(0.8);
    }
    
    .task-indicator.active {
        opacity: 1;
        visibility: visible;
        transform: scale(1);
    }
    
    .task-indicator:hover {
        transform: scale(1.1);
        box-shadow: 0 12px 35px rgba(102, 126, 234, 0.4);
    }
    
    .task-count {
        position: absolute;
        width: 100%;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        text-align: center;
    }
    
    .task-number {
        font-size: 28px;
        line-height: 1;
    }
    
    .task-label {
        font-size: 10px;
        margin-top: 4px;
        opacity: 0.9;
    }
    
    .progress-ring {
        transform: rotate(-90deg);
        position: absolute;
        width: 80px;
        height: 80px;
    }
    
    .progress-ring-circle {
        transition: stroke-dashoffset 0.35s;
        transform-origin: 50% 50%;
        stroke: rgba(255, 255, 255, 0.3);
        fill: none;
        stroke-width: 3;
        stroke-dasharray: 251.2;
        stroke-dashoffset: 251.2;
    }
    
    .task-popup {
        position: fixed;
        bottom: 110px;
        left: 20px;
        background: white;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        z-index: 998;
        width: 280px;
        opacity: 0;
        visibility: hidden;
        transform: translateY(10px);
        transition: all 0.3s ease;
    }
    
    .task-popup.show {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }
    
    .task-popup-title {
        font-weight: 700;
        color: #333;
        margin-bottom: 15px;
        font-size: 14px;
    }
    
    .task-stat {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        font-size: 12px;
    }
    
    .task-stat-label {
        color: #666;
    }
    
    .task-stat-value {
        font-weight: 600;
        color: #333;
    }
    
    .task-progress-bar {
        width: 100%;
        height: 6px;
        background: #f0f0f0;
        border-radius: 3px;
        margin-top: 12px;
        overflow: hidden;
    }
    
    .task-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        border-radius: 3px;
        transition: width 0.3s ease;
        width: 0%;
    }
</style>

<script>
    // Global Task Progress Manager
    const GlobalTaskProgress = {
        taskIndicator: document.getElementById('taskIndicator'),
        taskPopup: document.getElementById('taskPopup'),
        taskNumber: document.getElementById('taskNumber'),
        taskTotal: document.getElementById('taskTotal'),
        taskSent: document.getElementById('taskSent'),
        taskRemaining: document.getElementById('taskRemaining'),
        taskProgressFill: document.getElementById('taskProgressFill'),
        progressCircle: document.getElementById('progressCircle'),
        pollInterval: null,
        baseUrl: '/Hatim mamu/',
        
        init: function() {
            // Check for active batch on page load
            this.checkProgress();
            
            // Add hover listeners
            if (this.taskIndicator) {
                this.taskIndicator.addEventListener('mouseenter', () => {
                    this.taskPopup.classList.add('show');
                });
                
                this.taskPopup.addEventListener('mouseleave', () => {
                    this.taskPopup.classList.remove('show');
                });
            }
        },
        
        checkProgress: function() {
            fetch(this.baseUrl + 'process-queue.php?action=status')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'processing') {
                        this.show();
                        this.startPolling();
                    }
                })
                .catch(error => console.error('Error checking progress:', error));
        },
        
        show: function() {
            if (this.taskIndicator) {
                this.taskIndicator.classList.add('active');
            }
        },
        
        hide: function() {
            if (this.taskIndicator) {
                this.taskIndicator.classList.remove('active');
            }
            if (this.taskPopup) {
                this.taskPopup.classList.remove('show');
            }
            if (this.pollInterval) {
                clearInterval(this.pollInterval);
                this.pollInterval = null;
            }
        },
        
        startPolling: function() {
            if (this.pollInterval) {
                return; // Already polling
            }
            
            this.pollInterval = setInterval(() => {
                this.pollProgress();
            }, 2000);
        },
        
        pollProgress: function() {
            fetch(this.baseUrl + 'process-queue.php?action=status')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'processing') {
                        this.updateProgress(data);
                    } else {
                        this.hide();
                    }
                })
                .catch(error => console.error('Error polling progress:', error));
        },
        
        updateProgress: function(data) {
            if (!data.total || data.total === 0) return;
            
            const progress = (data.sent / data.total) * 100;
            
            // Update numbers
            if (this.taskNumber) this.taskNumber.textContent = data.sent;
            if (this.taskTotal) this.taskTotal.textContent = data.total;
            if (this.taskSent) this.taskSent.textContent = data.sent;
            if (this.taskRemaining) this.taskRemaining.textContent = data.remaining;
            
            // Update progress bar
            if (this.taskProgressFill) {
                this.taskProgressFill.style.width = progress + '%';
            }
            
            // Update progress ring
            if (this.progressCircle) {
                const circumference = 2 * Math.PI * 39;
                const offset = circumference - (progress / 100) * circumference;
                this.progressCircle.style.strokeDashoffset = offset;
            }
            
            // Auto-hide when complete
            if (progress >= 100) {
                setTimeout(() => this.hide(), 2000);
            }
        }
    };
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        GlobalTaskProgress.init();
    });
</script>
