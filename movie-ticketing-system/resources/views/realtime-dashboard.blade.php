@extends('layouts.app')

@section('title', 'Real-time Forum Dashboard')

@push('meta')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@push('styles')
<style>
    .dashboard-container {
        max-width: 1200px;
        margin: 2rem auto;
        padding: 0 1rem;
    }

    .dashboard-header {
        text-align: center;
        margin-bottom: 2rem;
    }

    .dashboard-header h1 {
        color: var(--primary-red);
        margin-bottom: 0.5rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        text-align: center;
        border: 1px solid rgba(255, 255, 255, 0.1);
        transition: all 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    .stat-number {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--primary-red);
        margin-bottom: 0.5rem;
    }

    .stat-label {
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .activity-section {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        margin-bottom: 2rem;
    }

    .activity-section h3 {
        color: var(--text-color);
        margin-bottom: 1rem;
        font-size: 1.5rem;
    }

    .activity-list {
        max-height: 400px;
        overflow-y: auto;
    }

    .activity-item {
        padding: 1rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        transition: all 0.3s ease;
    }

    .activity-item:hover {
        background: rgba(255, 255, 255, 0.05);
    }

    .activity-item:last-child {
        border-bottom: none;
    }

    .activity-content {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .activity-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        color: white;
    }

    .activity-icon.post-created {
        background: var(--primary-red);
    }

    .activity-icon.comment-added {
        background: var(--primary-mint);
    }

    .activity-icon.post-liked {
        background: #ffd93d;
        color: #333;
    }

    .activity-text {
        flex: 1;
    }

    .activity-text h4 {
        margin: 0 0 0.25rem 0;
        color: var(--text-color);
        font-size: 1rem;
    }

    .activity-text p {
        margin: 0;
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.9rem;
    }

    .activity-time {
        color: rgba(255, 255, 255, 0.5);
        font-size: 0.8rem;
    }

    .controls-section {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .controls-section h3 {
        color: var(--text-color);
        margin-bottom: 1rem;
        font-size: 1.5rem;
    }

    .control-buttons {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .btn {
        padding: 0.75rem 1.5rem;
        border: none;
        border-radius: var(--border-radius);
        cursor: pointer;
        font-size: 1rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.3s ease;
    }

    .btn-primary {
        background: var(--primary-red);
        color: var(--text-color);
    }

    .btn-primary:hover {
        background: #ff5252;
        transform: translateY(-2px);
    }

    .btn-secondary {
        background: transparent;
        color: var(--text-color);
        border: 2px solid rgba(255, 255, 255, 0.3);
    }

    .btn-secondary:hover {
        background: rgba(255, 255, 255, 0.1);
        border-color: var(--primary-red);
    }

    .btn-success {
        background: var(--primary-mint);
        color: #000;
    }

    .btn-success:hover {
        background: #3bb5ad;
        transform: translateY(-2px);
    }

    .btn-warning {
        background: #ff9800;
        color: white;
    }

    .btn-warning:hover {
        background: #f57c00;
        transform: translateY(-2px);
    }

    .connection-status {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 1000;
        background: rgba(0, 0, 0, 0.8);
        color: white;
        padding: 8px 12px;
        border-radius: 20px;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .status-indicator {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #ff6b6b;
        animation: pulse 2s infinite;
    }

    .status-indicator.online {
        background: #4ecdc4;
    }

    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.5; }
        100% { opacity: 1; }
    }

    @media (max-width: 768px) {
        .dashboard-container {
            margin: 1rem;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }

        .control-buttons {
            flex-direction: column;
        }

        .connection-status {
            position: static;
            margin-bottom: 1rem;
        }
    }
</style>
@endpush

@section('content')
<!-- Real-time Updates Component -->
<x-realtime-updates :user-id="auth()->id()" />

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>Real-time Forum Dashboard</h1>
        <p>Monitor live forum activity and statistics</p>
    </div>

    <!-- Real-time Statistics -->
    <div class="stats-grid" id="stats-grid">
        <div class="stat-card">
            <div class="stat-number" id="total-posts">-</div>
            <div class="stat-label">Total Posts</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" id="total-comments">-</div>
            <div class="stat-label">Total Comments</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" id="total-likes">-</div>
            <div class="stat-label">Total Likes</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" id="online-users">-</div>
            <div class="stat-label">Online Users</div>
        </div>
    </div>

    <!-- Live Activity Feed -->
    <div class="activity-section">
        <h3>Live Activity Feed</h3>
        <div class="activity-list" id="activity-list">
            <div class="activity-item">
                <div class="activity-content">
                    <div class="activity-icon post-created">📝</div>
                    <div class="activity-text">
                        <h4>Loading...</h4>
                        <p>Connecting to real-time feed...</p>
                    </div>
                    <div class="activity-time">-</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Real-time Controls -->
    <div class="controls-section">
        <h3>Real-time Controls</h3>
        <div class="control-buttons">
            <button class="btn btn-primary" onclick="refreshStats()">
                <i class="fas fa-sync"></i> Refresh Stats
            </button>
            <button class="btn btn-secondary" onclick="clearActivity()">
                <i class="fas fa-trash"></i> Clear Activity
            </button>
            <button class="btn btn-success" onclick="testNotification()">
                <i class="fas fa-bell"></i> Test Notification
            </button>
            <button class="btn btn-warning" onclick="broadcastTestEvent()">
                <i class="fas fa-broadcast-tower"></i> Test Broadcast
            </button>
        </div>
    </div>
</div>

<script>
class RealtimeDashboard {
    constructor() {
        this.activityList = document.getElementById('activity-list');
        this.stats = {
            totalPosts: document.getElementById('total-posts'),
            totalComments: document.getElementById('total-comments'),
            totalLikes: document.getElementById('total-likes'),
            onlineUsers: document.getElementById('online-users')
        };
        this.init();
    }

    init() {
        this.loadStats();
        this.setupEventHandlers();
    }

    loadStats() {
        fetch('/realtime/stats')
            .then(response => response.json())
            .then(data => {
                this.stats.totalPosts.textContent = data.total_posts || 0;
                this.stats.totalComments.textContent = data.total_comments || 0;
                this.stats.totalLikes.textContent = data.total_likes || 0;
                this.stats.onlineUsers.textContent = data.online_users || 0;
            })
            .catch(error => {
                console.error('Error loading stats:', error);
            });
    }

    setupEventHandlers() {
        // Listen for real-time events from the global realtimeManager
        if (window.realtimeManager) {
            // Override the addToActivityFeed method to use our custom display
            const originalAddToActivityFeed = window.realtimeManager.addToActivityFeed.bind(window.realtimeManager);
            window.realtimeManager.addToActivityFeed = (activity) => {
                this.addActivityItem(activity);
                originalAddToActivityFeed(activity);
            };
        }
    }

    addActivityItem(activity) {
        const activityItem = document.createElement('div');
        activityItem.className = 'activity-item';
        
        const icon = this.getActivityIcon(activity.type);
        const time = this.formatTime(activity.timestamp);
        
        activityItem.innerHTML = `
            <div class="activity-content">
                <div class="activity-icon ${activity.type}">${icon}</div>
                <div class="activity-text">
                    <h4>${activity.message}</h4>
                    <p>Real-time update</p>
                </div>
                <div class="activity-time">${time}</div>
            </div>
        `;
        
        this.activityList.insertBefore(activityItem, this.activityList.firstChild);
        
        // Keep only last 20 activities
        while (this.activityList.children.length > 20) {
            this.activityList.removeChild(this.activityList.lastChild);
        }
    }

    getActivityIcon(type) {
        const icons = {
            'new-post': '📝',
            'post-updated': '✏️',
            'post-deleted': '🗑️',
            'new-comment': '💬',
            'new-like': '❤️',
            'post-created': '📝',
            'comment-added': '💬',
            'post-liked': '❤️'
        };
        return icons[type] || '📢';
    }

    formatTime(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diffInSeconds = Math.floor((now - date) / 1000);

        if (diffInSeconds < 60) {
            return 'Just now';
        } else if (diffInSeconds < 3600) {
            const minutes = Math.floor(diffInSeconds / 60);
            return `${minutes}m ago`;
        } else if (diffInSeconds < 86400) {
            const hours = Math.floor(diffInSeconds / 3600);
            return `${hours}h ago`;
        } else {
            return date.toLocaleDateString();
        }
    }
}

// Global functions for button actions
function refreshStats() {
    if (window.dashboard) {
        window.dashboard.loadStats();
    }
}

function clearActivity() {
    const activityList = document.getElementById('activity-list');
    activityList.innerHTML = `
        <div class="activity-item">
            <div class="activity-content">
                <div class="activity-icon post-created">📝</div>
                <div class="activity-text">
                    <h4>Activity Cleared</h4>
                    <p>Waiting for new real-time updates...</p>
                </div>
                <div class="activity-time">-</div>
            </div>
        </div>
    `;
}

function testNotification() {
    if (window.realtimeManager) {
        window.realtimeManager.showNotification('This is a test notification!', 'info');
    } else {
        alert('Real-time manager not available');
    }
}

function broadcastTestEvent() {
    fetch('/realtime/broadcast', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            event_type: 'post.created',
            data: {
                post: {
                    id: 'test-' + Date.now(),
                    title: 'Test Post',
                    content: 'This is a test post for real-time broadcasting',
                    author: {
                        name: 'Test User',
                        initials: 'TU'
                    },
                    hashtags: ['test', 'realtime'],
                    like_count: 0,
                    comment_count: 0,
                    formatted_date: 'Just now'
                }
            }
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Test event broadcasted successfully!');
        } else {
            alert('Error broadcasting test event: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error broadcasting test event:', error);
        alert('Error broadcasting test event');
    });
}

// Initialize dashboard when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.dashboard = new RealtimeDashboard();
});
</script>
@endsection
