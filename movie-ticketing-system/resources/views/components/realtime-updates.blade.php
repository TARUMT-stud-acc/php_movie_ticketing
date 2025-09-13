@props(['userId' => null, 'postId' => null])

<div id="realtime-container" class="realtime-container" data-user-id="{{ $userId ?? '' }}" data-post-id="{{ $postId ?? '' }}">
    <!-- Real-time status indicator -->
    <div id="realtime-status" class="realtime-status">
        <span class="status-indicator offline" id="status-indicator"></span>
        <span class="status-text" id="status-text">Connecting...</span>
    </div>

    <!-- Live activity feed -->
    <div id="live-activity" class="live-activity" style="display: none;">
        <h4>Live Activity</h4>
        <div id="activity-feed" class="activity-feed"></div>
    </div>

    <!-- Real-time notifications -->
    <div id="realtime-notifications" class="realtime-notifications"></div>

    <!-- Online users counter -->
    <div id="online-users" class="online-users" style="display: none;">
        <i class="fas fa-users"></i>
        <span id="online-count">0</span> online
    </div>
</div>

<style>
.realtime-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1000;
    max-width: 300px;
}

.realtime-status {
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 8px 12px;
    border-radius: 20px;
    font-size: 0.9rem;
    margin-bottom: 10px;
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

.status-indicator.offline {
    background: #ff6b6b;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}

.live-activity {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 10px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    max-height: 300px;
    overflow-y: auto;
}

.live-activity h4 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 1rem;
}

.activity-feed {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.activity-item {
    padding: 8px;
    background: #f8f9fa;
    border-radius: 4px;
    font-size: 0.85rem;
    border-left: 3px solid #4ecdc4;
}

.activity-item.new-post {
    border-left-color: #ff6b6b;
}

.activity-item.new-comment {
    border-left-color: #4ecdc4;
}

.activity-item.new-like {
    border-left-color: #ffd93d;
}

.realtime-notifications {
    position: fixed;
    top: 80px;
    right: 20px;
    z-index: 1001;
    max-width: 350px;
}

.notification {
    background: white;
    border-radius: 8px;
    padding: 12px 16px;
    margin-bottom: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    border-left: 4px solid #4ecdc4;
    animation: slideIn 0.3s ease;
    position: relative;
}

.notification.success {
    border-left-color: #4ecdc4;
}

.notification.info {
    border-left-color: #2196f3;
}

.notification.warning {
    border-left-color: #ff9800;
}

.notification.error {
    border-left-color: #f44336;
}

.notification .close-btn {
    position: absolute;
    top: 8px;
    right: 8px;
    background: none;
    border: none;
    font-size: 18px;
    cursor: pointer;
    color: #999;
}

@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.online-users {
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    gap: 6px;
}

@media (max-width: 768px) {
    .realtime-container {
        position: static;
        max-width: 100%;
        margin: 10px;
    }
    
    .realtime-notifications {
        position: static;
        max-width: 100%;
    }
}
</style>

<script>
class RealtimeManager {
    constructor() {
        this.eventSource = null;
        this.isConnected = false;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.reconnectDelay = 1000;

        const container = document.getElementById('realtime-container');
        this.userId = container ? (container.dataset.userId || null) : null;
        this.postId = container ? (container.dataset.postId || null) : null;
        this.init();
    }

    init() {
        if (!this.setupStatusIndicator()) {
            console.error('Failed to initialize realtime component - required DOM elements missing');
            return;
        }
        this.startConnection();
        this.setupEventHandlers();
    }

    setupStatusIndicator() {
        this.statusIndicator = document.getElementById('status-indicator');
        this.statusText = document.getElementById('status-text');
        this.activityFeed = document.getElementById('activity-feed');
        this.notificationsContainer = document.getElementById('realtime-notifications');
        this.onlineUsers = document.getElementById('online-users');
        this.onlineCount = document.getElementById('online-count');
        
        // Check if required elements exist
        if (!this.statusIndicator || !this.statusText || !this.activityFeed || !this.notificationsContainer) {
            console.error('Required DOM elements not found for realtime component');
            return false;
        }
        return true;
    }

    startConnection() {
        try {
            const url = '/realtime/stream';
            this.eventSource = new EventSource(url);
            
            this.eventSource.onopen = () => {
                this.isConnected = true;
                this.reconnectAttempts = 0;
                this.updateStatus('online', 'Connected');
                this.showOnlineUsers();
            };

            this.eventSource.onmessage = (event) => {
                this.handleMessage(event);
            };

            this.eventSource.addEventListener('post.created', (event) => {
                this.handlePostCreated(JSON.parse(event.data));
            });

            this.eventSource.addEventListener('post.updated', (event) => {
                this.handlePostUpdated(JSON.parse(event.data));
            });

            this.eventSource.addEventListener('post.deleted', (event) => {
                this.handlePostDeleted(JSON.parse(event.data));
            });

            this.eventSource.addEventListener('comment.added', (event) => {
                this.handleCommentAdded(JSON.parse(event.data));
            });

            this.eventSource.addEventListener('post.liked', (event) => {
                this.handlePostLiked(JSON.parse(event.data));
            });

            this.eventSource.addEventListener('keepalive', (event) => {
                // Keep connection alive
            });

            this.eventSource.addEventListener('connection', (event) => {
                const data = JSON.parse(event.data);
                if (data === 'connected') {
                    this.updateStatus('online', 'Connected');
                } else if (data === 'timeout') {
                    this.updateStatus('offline', 'Connection Timeout');
                    this.eventSource.close();
                } else if (data === 'disconnected') {
                    this.updateStatus('offline', 'Disconnected');
                }
            });

            this.eventSource.onerror = () => {
                this.handleConnectionError();
            };

        } catch (error) {
            console.error('Failed to start real-time connection:', error);
            this.updateStatus('offline', 'Connection Failed');
        }
    }

    handleConnectionError() {
        this.isConnected = false;
        this.updateStatus('offline', 'Connection Error');
        
        // Close existing connection
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
        }
        
        if (this.reconnectAttempts < this.maxReconnectAttempts) {
            this.reconnectAttempts++;
            this.updateStatus('offline', `Reconnecting... (${this.reconnectAttempts}/${this.maxReconnectAttempts})`);
            
            setTimeout(() => {
                this.startConnection();
            }, this.reconnectDelay * this.reconnectAttempts);
        } else {
            this.updateStatus('offline', 'Connection Lost - Please refresh the page');
        }
    }

    handleMessage(event) {
        try {
            const data = JSON.parse(event.data);
            this.addToActivityFeed(data);
        } catch (error) {
            console.error('Error parsing message:', error);
        }
    }

    handlePostCreated(data) {
        this.addToActivityFeed({
            type: 'new-post',
            message: `${data.post.author.name} created a new post: "${data.post.title}"`,
            timestamp: data.timestamp
        });
        
        this.showNotification(`${data.post.author.name} created a new post`, 'info');
        
        // If we're on the forum page, add the post to the list
        if (window.location.pathname === '/forum') {
            this.addPostToForum(data.post);
        }
    }

    handlePostUpdated(data) {
        this.addToActivityFeed({
            type: 'post-updated',
            message: `Post "${data.post.title}" was updated`,
            timestamp: data.timestamp
        });
        
        this.showNotification('A post was updated', 'info');
        
        // Update the post in the forum if visible
        this.updatePostInForum(data.post);
    }

    handlePostDeleted(data) {
        this.addToActivityFeed({
            type: 'post-deleted',
            message: 'A post was deleted',
            timestamp: data.timestamp
        });
        
        this.showNotification('A post was deleted', 'warning');
        
        // Remove the post from the forum if visible
        this.removePostFromForum(data.post_id);
    }

    handleCommentAdded(data) {
        this.addToActivityFeed({
            type: 'new-comment',
            message: `${data.comment.author.name} commented on "${data.post.title}"`,
            timestamp: data.timestamp
        });
        
        this.showNotification(`${data.comment.author.name} commented on a post`, 'info');
        
        // Add comment to the post if visible
        this.addCommentToPost(data.comment, data.post.id);
    }

    handlePostLiked(data) {
        this.addToActivityFeed({
            type: 'new-like',
            message: `${data.user.name} liked "${data.post.title}"`,
            timestamp: data.timestamp
        });
        
        // Only show notification for likes on user's own posts
        if (this.userId && data.post.author_id == this.userId) {
            this.showNotification(`${data.user.name} liked your post`, 'success');
        }
        
        // Update like count if visible
        this.updatePostLikes(data);
    }

    addToActivityFeed(activity) {
        if (!this.activityFeed) {
            console.error('Activity feed element not found');
            return;
        }
        
        const activityItem = document.createElement('div');
        activityItem.className = `activity-item ${activity.type}`;
        activityItem.innerHTML = `
            <div>${activity.message}</div>
            <small style="color: #666;">${this.formatTime(activity.timestamp)}</small>
        `;
        
        this.activityFeed.insertBefore(activityItem, this.activityFeed.firstChild);
        
        // Keep only last 10 activities
        while (this.activityFeed.children.length > 10) {
            this.activityFeed.removeChild(this.activityFeed.lastChild);
        }
        
        // Show activity feed
        const liveActivity = document.getElementById('live-activity');
        if (liveActivity) {
            liveActivity.style.display = 'block';
        }
    }

    addPostToForum(post) {
        const postsContainer = document.getElementById('posts-container');
        if (!postsContainer) return;

        const postElement = this.createPostElement(post);
        postsContainer.insertBefore(postElement, postsContainer.firstChild);
    }

    updatePostInForum(post) {
        const postElement = document.querySelector(`[data-post-id="${post.id}"]`);
        if (!postElement) return;

        // Update post content
        const titleElement = postElement.querySelector('h4');
        if (titleElement) titleElement.textContent = post.title;

        const contentElement = postElement.querySelector('.post-text');
        if (contentElement) contentElement.textContent = post.content;

        // Update hashtags
        const hashtagsContainer = postElement.querySelector('.post-hashtags');
        if (hashtagsContainer) {
            hashtagsContainer.innerHTML = post.hashtags
                .map(tag => `<span class="hashtag">#${tag}</span>`)
                .join('');
        }

        // Update counts
        const likeCountElement = postElement.querySelector('.like-count');
        if (likeCountElement) likeCountElement.textContent = post.like_count;

        const commentCountElement = postElement.querySelector('.comment-count');
        if (commentCountElement) commentCountElement.textContent = post.comment_count;
    }

    removePostFromForum(postId) {
        const postElement = document.querySelector(`[data-post-id="${postId}"]`);
        if (postElement) {
            postElement.remove();
        }
    }

    addCommentToPost(comment, postId) {
        const commentsList = document.getElementById(`comments-list-${postId}`);
        if (!commentsList) return;

        const commentElement = this.createCommentElement(comment);
        commentsList.appendChild(commentElement);

        // Update comment count
        const commentCountElement = document.querySelector(`.comment-btn[data-post-id="${postId}"] .comment-count`);
        if (commentCountElement) {
            commentCountElement.textContent = parseInt(commentCountElement.textContent) + 1;
        }
    }

    updatePostLikes(data) {
        const postElement = document.querySelector(`[data-post-id="${data.post_id}"]`);
        if (!postElement) return;

        const likeCountElement = postElement.querySelector('.like-count');
        if (likeCountElement) {
            likeCountElement.textContent = data.like_count;
        }
    }

    createPostElement(post) {
        const div = document.createElement('div');
        div.className = 'post-item';
        div.setAttribute('data-post-id', post.id);
        
        div.innerHTML = `
            <div class="post-header">
                <div class="post-author">
                    <div class="author-avatar">${post.author.initials}</div>
                    <div class="author-info">
                        <h4>${post.author.name}</h4>
                        <div class="post-date">${post.formatted_date}</div>
                    </div>
                </div>
            </div>
            <div class="post-content">
                <h4>${post.title}</h4>
                <div class="post-text">${post.content}</div>
                <div class="post-hashtags">
                    ${post.hashtags.map(tag => `<span class="hashtag">#${tag}</span>`).join('')}
                </div>
            </div>
            <div class="post-stats">
                <div class="stat-item">
                    <form method="POST" action="/forum/${post.id}/like" class="like-form">
                        <input type="hidden" name="_token" value="${this.getCsrfToken()}">
                        <button type="submit" class="like-btn">
                            <i class="fas fa-heart"></i>
                            <span class="like-count">${post.like_count}</span>
                        </button>
                    </form>
                </div>
                <div class="stat-item">
                    <button class="comment-toggle-btn" onclick="toggleComments(${post.id})">
                        <i class="fas fa-comment"></i>
                        <span class="comment-count">${post.comment_count}</span>
                    </button>
                </div>
            </div>
            <div class="comments-section" id="comments-${post.id}" style="display: none;">
                <div class="comments-list" id="comments-list-${post.id}"></div>
                <form class="comment-form" method="POST" action="/forum/${post.id}/comment">
                    <input type="hidden" name="_token" value="${this.getCsrfToken()}">
                    <input type="text" name="content" placeholder="Write a comment..." class="comment-input" required>
                    <button type="submit" class="comment-submit">Post</button>
                </form>
            </div>
        `;
        
        return div;
    }

    createCommentElement(comment) {
        const div = document.createElement('div');
        div.className = 'comment-item';
        div.setAttribute('data-comment-id', comment.id);
        
        div.innerHTML = `
            <div class="comment-header">
                <span class="comment-author">${comment.author.name}</span>
                <span class="comment-date">${comment.formatted_date}</span>
            </div>
            <div class="comment-text">${comment.content}</div>
        `;
        
        return div;
    }

    showNotification(message, type = 'info') {
        if (!this.notificationsContainer) {
            console.error('Notifications container not found');
            return;
        }
        
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <div>${message}</div>
            <button class="close-btn" onclick="this.parentElement.remove()">&times;</button>
        `;
        
        this.notificationsContainer.appendChild(notification);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }

    updateStatus(status, text) {
        if (this.statusIndicator) {
            this.statusIndicator.className = `status-indicator ${status}`;
        }
        if (this.statusText) {
            this.statusText.textContent = text;
        }
    }

    showOnlineUsers() {
        // Fetch online users count
        fetch('/realtime/stats')
            .then(response => response.json())
            .then(data => {
                if (this.onlineCount) {
                    this.onlineCount.textContent = data.online_users;
                }
                if (this.onlineUsers) {
                    this.onlineUsers.style.display = 'flex';
                }
            })
            .catch(error => {
                console.error('Error fetching online users:', error);
            });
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

    setupEventHandlers() {
        // Close notification handler
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('close-btn')) {
                e.target.parentElement.remove();
            }
        });
    }

    getCsrfToken() {
        const token = document.querySelector('meta[name="csrf-token"]');
        return token ? token.getAttribute('content') : '';
    }

    disconnect() {
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
        }
        this.isConnected = false;
        this.updateStatus('offline', 'Disconnected');
    }
}

// Initialize real-time manager when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.realtimeManager = new RealtimeManager();
});

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (window.realtimeManager) {
        window.realtimeManager.disconnect();
    }
});
</script>
