@extends('layout')

@section('title', 'Forum - Movie Discussions')

@push('meta')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@push('styles')
<style>
    .forum-container {
        display: grid;
        grid-template-columns: 250px 1fr;
        gap: 2rem;
        margin-top: 2rem;
    }

    .sidebar {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        height: fit-content;
        position: sticky;
        top: 100px;
    }

    .sidebar h3 {
        color: var(--primary-red);
        margin-bottom: 1rem;
        font-size: 1.1rem;
    }

    .hashtag-list {
        list-style: none;
    }

    .hashtag-item {
        margin-bottom: 0.5rem;
    }

    .hashtag-link {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.5rem;
        border-radius: var(--border-radius);
        text-decoration: none;
        color: var(--text-color);
        transition: all 0.3s ease;
    }

    .hashtag-link:hover {
        background: rgba(255, 107, 107, 0.1);
        color: var(--primary-red);
    }

    .hashtag-count {
        background: rgba(255, 255, 255, 0.1);
        padding: 0.25rem 0.5rem;
        border-radius: 10px;
        font-size: 0.8rem;
    }

    .main-content {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 2rem;
    }

    .filter-section {
        margin-bottom: 2rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .filter-controls {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: center;
    }

    .search-box {
        display: flex;
        flex: 1;
        min-width: 300px;
    }

    .search-input {
        flex: 1;
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
        border-right: none;
        padding: 0.75rem 1rem;
        border: 2px solid rgba(255, 255, 255, 0.15);
        background: rgba(255, 255, 255, 0.08);
        color: var(--text-color);
        font-size: 0.95rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        backdrop-filter: blur(10px);
        outline: none;
    }

    .search-input::placeholder {
        color: rgba(255, 255, 255, 0.5);
        font-style: italic;
    }

    .search-input:focus {
        border-color: rgba(255, 107, 107, 0.4);
        background: rgba(255, 255, 255, 0.12);
        box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.1);
        transform: translateY(-1px);
    }

    .search-btn {
        padding: 0.75rem 1.5rem;
        background: linear-gradient(135deg, var(--primary-red) 0%, #ff4757 100%);
        color: white;
        border: 2px solid var(--primary-red);
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
        cursor: pointer;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        font-weight: 600;
        backdrop-filter: blur(10px);
        box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
    }

    .search-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: left 0.6s ease;
    }

    .search-btn:hover::before {
        left: 100%;
    }

    .search-btn:hover {
        background: linear-gradient(135deg, transparent 0%, rgba(255, 107, 107, 0.1) 100%);
        color: var(--primary-red);
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
    }

    .filter-dropdown {
        padding: 0.75rem 1rem;
        border: 2px solid rgba(255, 255, 255, 0.15);
        border-radius: 25px;
        background: rgba(255, 255, 255, 0.08);
        color: var(--text-color);
        min-width: 180px;
        font-size: 0.95rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        backdrop-filter: blur(10px);
        outline: none;
        appearance: none;
        background-image: linear-gradient(45deg, transparent 50%, rgba(255, 255, 255, 0.6) 50%),
                          linear-gradient(135deg, rgba(255, 255, 255, 0.6) 50%, transparent 50%);
        background-position: calc(100% - 15px) calc(50% - 2px),
                           calc(100% - 10px) calc(50% - 2px);
        background-size: 5px 5px, 5px 5px;
        background-repeat: no-repeat;
        padding-right: 2.5rem;
    }

    .filter-dropdown:hover {
        border-color: rgba(255, 107, 107, 0.3);
        background: rgba(255, 255, 255, 0.12);
        transform: translateY(-1px);
        box-shadow: 0 4px 15px rgba(255, 107, 107, 0.1);
    }

    .filter-dropdown:focus {
        border-color: rgba(255, 107, 107, 0.4);
        background: rgba(255, 255, 255, 0.15);
        box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.1);
        transform: translateY(-2px);
    }

    .filter-dropdown option {
        background: rgba(30, 30, 30, 0.95);
        color: var(--text-color);
        padding: 0.5rem;
        border: none;
    }

    .filter-btn, .clear-filter-btn {
        padding: 0.75rem 1.5rem;
        border: 2px solid rgba(255, 107, 107, 0.3);
        background: rgba(255, 107, 107, 0.08);
        color: var(--primary-red);
        border-radius: 25px;
        cursor: pointer;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        font-weight: 500;
        position: relative;
        overflow: hidden;
        backdrop-filter: blur(10px);
        box-shadow: 0 2px 10px rgba(255, 107, 107, 0.1);
    }

    .filter-btn::before, .clear-filter-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
        transition: left 0.6s ease;
    }

    .filter-btn:hover::before, .clear-filter-btn:hover::before {
        left: 100%;
    }

    .filter-btn:hover {
        background: linear-gradient(135deg, var(--primary-red) 0%, #ff4757 100%);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(255, 107, 107, 0.3);
    }

    .clear-filter-btn {
        border-color: rgba(255, 255, 255, 0.3);
        color: rgba(255, 255, 255, 0.7);
        background: rgba(255, 255, 255, 0.05);
    }

    .clear-filter-btn:hover {
        background: rgba(255, 255, 255, 0.15);
        color: white;
        border-color: rgba(255, 255, 255, 0.5);
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(255, 255, 255, 0.1);
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
        padding: 1rem 2rem;
        border-radius: 30px;
        text-decoration: none;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        font-weight: 600;
        font-size: 1rem;
        position: relative;
        overflow: hidden;
        backdrop-filter: blur(10px);
        border: 2px solid transparent;
    }

    .btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: left 0.6s ease;
    }

    .btn:hover::before {
        left: 100%;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary-red) 0%, #ff4757 100%);
        color: white;
        border-color: var(--primary-red);
        box-shadow: 0 6px 20px rgba(255, 107, 107, 0.3);
    }

    .btn-primary:hover {
        background: linear-gradient(135deg, #ff4757 0%, #ff3742 100%);
        transform: translateY(-3px) scale(1.02);
        box-shadow: 0 12px 35px rgba(255, 107, 107, 0.4);
        color: white;
    }

    .btn-primary i {
        font-size: 1.1em;
        transition: transform 0.3s ease;
    }

    .btn-primary:hover i {
        transform: rotate(90deg);
    }

    /* Responsive Button Adjustments */
    @media (max-width: 768px) {
        .btn {
            padding: 0.8rem 1.5rem;
            font-size: 0.9rem;
        }
        
        .like-btn, .comment-btn, .delete-btn {
            padding: 0.6rem 1rem;
            font-size: 0.85rem;
        }
        
        .search-btn {
            padding: 0.75rem 1.2rem;
        }
        
        .filter-btn, .clear-filter-btn {
            padding: 0.6rem 1.2rem;
            font-size: 0.85rem;
        }
    }

    @media (max-width: 480px) {
        .btn {
            padding: 0.7rem 1.2rem;
            font-size: 0.85rem;
            gap: 0.5rem;
        }
        
        .like-btn, .comment-btn, .delete-btn {
            padding: 0.5rem 0.8rem;
            font-size: 0.8rem;
        }
    }

    /* Responsive Form Elements */
    @media (max-width: 768px) {
        .search-box {
            min-width: 250px;
        }

        .search-input {
            padding: 0.7rem 0.9rem;
            font-size: 0.9rem;
        }

        .filter-dropdown {
            padding: 0.7rem 0.9rem;
            min-width: 150px;
            font-size: 0.9rem;
            padding-right: 2rem;
        }

        .comment-input {
            padding: 0.7rem 0.9rem;
            font-size: 0.9rem;
        }

        .comment-submit {
            padding: 0.7rem 1.2rem;
            font-size: 0.85rem;
        }
    }

    @media (max-width: 480px) {
        .search-box {
            min-width: 200px;
        }

        .search-input {
            padding: 0.6rem 0.8rem;
            font-size: 0.85rem;
        }

        .filter-dropdown {
            padding: 0.6rem 0.8rem;
            min-width: 120px;
            font-size: 0.85rem;
            padding-right: 1.8rem;
        }

        .comment-input {
            padding: 0.6rem 0.8rem;
            font-size: 0.85rem;
        }

        .comment-submit {
            padding: 0.6rem 1rem;
            font-size: 0.8rem;
        }
    }

    /* Comment Section Enhancements */
    .no-comments-message {
        text-align: center;
        padding: 2rem;
        color: rgba(255, 255, 255, 0.4);
        font-style: italic;
        font-size: 0.9rem;
    }

    .no-comments-message i {
        font-size: 2rem;
        margin-bottom: 1rem;
        display: block;
        color: rgba(69, 183, 209, 0.3);
    }

    .comments-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid rgba(69, 183, 209, 0.2);
    }

    .comments-title {
        font-weight: 600;
        color: #45b7d1;
        font-size: 1.1rem;
    }

    .comments-count-badge {
        background: linear-gradient(135deg, #45b7d1, #2196F3);
        color: white;
        padding: 0.3rem 0.8rem;
        border-radius: 15px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .login-prompt {
        text-align: center;
        padding: 1.5rem;
        background: rgba(255, 255, 255, 0.05);
        border-radius: 15px;
        margin-top: 1rem;
    }

    .login-prompt a {
        color: #45b7d1;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.3s ease;
    }

    .login-prompt a:hover {
        color: #2196F3;
        text-decoration: underline;
    }

    .post-item {
        background: rgba(255, 255, 255, 0.05);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        transition: all 0.3s ease;
    }

    .post-item:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    .post-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .post-author {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .author-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--primary-gradient);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 0.9rem;
    }

    .author-info h4 {
        margin: 0;
        font-size: 1rem;
        color: var(--text-color);
    }

    .post-date {
        font-size: 0.8rem;
        color: rgba(255, 255, 255, 0.6);
    }

    .post-content h4 {
        color: var(--text-color);
        margin-bottom: 0.5rem;
        font-size: 1.2rem;
    }

    .post-text {
        color: rgba(255, 255, 255, 0.8);
        margin-bottom: 1rem;
        line-height: 1.6;
    }

    .post-image {
        max-width: 150px;
        height: 100px;
        object-fit: cover;
        border-radius: var(--border-radius);
        margin: 0.25rem;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-block;
        border: 2px solid transparent;
    }

    .post-image:hover {
        border-color: var(--primary-accent);
        transform: scale(1.05);
        box-shadow: 0 4px 15px rgba(255, 255, 255, 0.2);
    }

    .post-images-container {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin: 1rem 0;
    }

    .post-images-container.single-image .post-image {
        max-width: 300px;
        height: 200px;
    }

    .post-images-container.multiple-images .post-image {
        max-width: 120px;
        height: 80px;
    }

    .post-hashtags {
        margin: 1rem 0;
    }

    .post-stats {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .stat-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .like-btn, .comment-btn {
        background: rgba(255, 255, 255, 0.08);
        border: 2px solid rgba(255, 255, 255, 0.15);
        color: rgba(255, 255, 255, 0.8);
        cursor: pointer;
        padding: 0.8rem 1.2rem;
        border-radius: 25px;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-weight: 500;
        font-size: 0.9rem;
        position: relative;
        overflow: hidden;
        backdrop-filter: blur(10px);
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .like-btn::before, .comment-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
        transition: left 0.6s ease;
    }

    .like-btn:hover::before, .comment-btn:hover::before {
        left: 100%;
    }

    .like-btn:hover, .comment-btn:hover {
        background: rgba(255, 107, 107, 0.15);
        border-color: rgba(255, 107, 107, 0.4);
        color: #ff6b6b;
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(255, 107, 107, 0.3);
    }

    .comment-btn:hover {
        background: rgba(69, 183, 209, 0.15);
        border-color: rgba(69, 183, 209, 0.4);
        color: #45b7d1;
        box-shadow: 0 8px 25px rgba(69, 183, 209, 0.3);
    }

    /* Comment Toggle Button Styles */
    .comment-toggle-btn {
        background: rgba(69, 183, 209, 0.08);
        border: 2px solid rgba(69, 183, 209, 0.15);
        color: rgba(69, 183, 209, 0.8);
        cursor: pointer;
        padding: 0.8rem 1.2rem;
        border-radius: 25px;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-weight: 500;
        font-size: 0.9rem;
        position: relative;
        overflow: hidden;
        backdrop-filter: blur(10px);
        box-shadow: 0 2px 10px rgba(69, 183, 209, 0.1);
    }

    .comment-toggle-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(69, 183, 209, 0.1), transparent);
        transition: left 0.6s ease;
    }

    .comment-toggle-btn:hover::before {
        left: 100%;
    }

    .comment-toggle-btn:hover {
        background: rgba(69, 183, 209, 0.15);
        border-color: rgba(69, 183, 209, 0.4);
        color: #45b7d1;
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(69, 183, 209, 0.3);
    }

    .comment-toggle-btn.active {
        background: linear-gradient(135deg, rgba(69, 183, 209, 0.2) 0%, rgba(33, 150, 243, 0.2) 100%);
        border-color: #45b7d1;
        color: #45b7d1;
        box-shadow: 0 4px 20px rgba(69, 183, 209, 0.4);
    }

    .comment-toggle-btn .comment-count {
        font-weight: 600;
        font-size: 0.85rem;
    }

    .comment-toggle-btn i {
        transition: transform 0.3s ease;
    }

    .comment-toggle-btn:hover i {
        transform: scale(1.1);
    }

    .comment-toggle-btn.active i {
        transform: rotate(15deg) scale(1.1);
    }

    .like-btn.liked {
        color: var(--primary-red);
    }

    .delete-btn {
        background: linear-gradient(135deg, rgba(255, 107, 107, 0.1) 0%, rgba(220, 53, 69, 0.2) 100%);
        border: 2px solid rgba(255, 107, 107, 0.3);
        color: #ff6b6b;
        cursor: pointer;
        padding: 0.8rem 1.2rem;
        border-radius: 25px;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        font-weight: 600;
        font-size: 0.85rem;
        position: relative;
        overflow: hidden;
        backdrop-filter: blur(10px);
        box-shadow: 0 2px 10px rgba(255, 107, 107, 0.1);
    }

    .delete-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.15), transparent);
        transition: left 0.6s ease;
    }

    .delete-btn:hover::before {
        left: 100%;
    }

    .delete-btn:hover {
        background: linear-gradient(135deg, rgba(255, 107, 107, 0.3) 0%, rgba(220, 53, 69, 0.4) 100%);
        border-color: #ff6b6b;
        color: white;
        transform: translateY(-3px) scale(1.02);
        box-shadow: 0 10px 30px rgba(255, 107, 107, 0.4);
    }

    .comments-section {
        margin-top: 1.5rem;
        padding: 1.5rem;
        border-top: 2px solid rgba(69, 183, 209, 0.2);
        background: linear-gradient(135deg, rgba(69, 183, 209, 0.05) 0%, rgba(255, 255, 255, 0.03) 100%);
        border-radius: 0 0 var(--border-radius) var(--border-radius);
        backdrop-filter: blur(5px);
        transition: all 0.3s ease;
    }

    .comments-section.expanded {
        animation: expandComments 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    @keyframes expandComments {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .comment-item {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(69, 183, 209, 0.1);
        border-radius: 15px;
        padding: 1.2rem;
        margin-bottom: 1rem;
        transition: all 0.3s ease;
        position: relative;
        backdrop-filter: blur(8px);
    }

    .comment-item:hover {
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(69, 183, 209, 0.2);
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(69, 183, 209, 0.1);
    }

    .comment-item::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 3px;
        background: linear-gradient(to bottom, #45b7d1, #2196F3);
        border-radius: 0 3px 3px 0;
    }

    .comment-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.8rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid rgba(69, 183, 209, 0.1);
    }

    .comment-author {
        font-weight: 600;
        color: #45b7d1;
        font-size: 0.95rem;
    }

    .comment-date {
        color: rgba(255, 255, 255, 0.5);
        font-size: 0.8rem;
        font-style: italic;
    }

    .comment-text {
        color: rgba(255, 255, 255, 0.9);
        line-height: 1.6;
        font-size: 0.95rem;
        padding-left: 0.5rem;
        margin-bottom: 0.5rem;
    }

    .comment-form {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
    }

    .comment-input {
        flex: 1;
        padding: 0.8rem 1rem;
        border: 2px solid rgba(255, 255, 255, 0.15);
        border-radius: 25px;
        background: rgba(255, 255, 255, 0.08);
        color: var(--text-color);
        font-size: 0.95rem;
        resize: vertical;
        min-height: 45px;
        max-height: 120px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        backdrop-filter: blur(10px);
        outline: none;
        font-family: inherit;
    }

    .comment-input::placeholder {
        color: rgba(255, 255, 255, 0.5);
        font-style: italic;
    }

    .comment-input:focus {
        border-color: rgba(69, 183, 209, 0.4);
        background: rgba(255, 255, 255, 0.12);
        box-shadow: 0 0 0 3px rgba(69, 183, 209, 0.1);
        transform: translateY(-1px);
    }

    .comment-input:hover {
        border-color: rgba(255, 255, 255, 0.25);
        background: rgba(255, 255, 255, 0.1);
    }

    .comment-submit {
        padding: 0.8rem 1.5rem;
        background: linear-gradient(135deg, #45b7d1 0%, #2196F3 100%);
        color: white;
        border: 2px solid rgba(69, 183, 209, 0.3);
        border-radius: 25px;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        backdrop-filter: blur(10px);
        box-shadow: 0 4px 15px rgba(69, 183, 209, 0.2);
        position: relative;
        overflow: hidden;
    }

    .comment-submit::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: left 0.6s ease;
    }

    .comment-submit:hover::before {
        left: 100%;
    }

    .comment-submit:hover {
        background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(69, 183, 209, 0.3);
        border-color: #45b7d1;
    }

    .comment-submit:active {
        transform: translateY(0);
        box-shadow: 0 4px 15px rgba(69, 183, 209, 0.2);
    }

    .no-posts {
        text-align: center;
        padding: 3rem;
        color: rgba(255, 255, 255, 0.6);
    }

    .no-posts-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
    }

    @media (max-width: 768px) {
        .forum-container {
            grid-template-columns: 1fr;
        }

        .sidebar {
            position: static;
        }

        .filter-controls {
            flex-direction: column;
            align-items: stretch;
        }

        .search-box {
            min-width: auto;
        }

        .post-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }

        .post-stats {
            flex-wrap: wrap;
        }
    }

    /* Image Modal Styles */
    .image-modal {
        display: none;
        position: fixed;
        z-index: 9999;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.9);
        backdrop-filter: blur(5px);
    }

    .image-modal.active {
        display: flex;
        justify-content: center;
        align-items: center;
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .modal-content {
        position: relative;
        max-width: 90%;
        max-height: 90%;
        margin: auto;
    }

    .modal-image {
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: 8px;
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.3);
    }

    .modal-close {
        position: absolute;
        top: -40px;
        right: 0;
        color: white;
        font-size: 35px;
        font-weight: bold;
        cursor: pointer;
        background: rgba(0, 0, 0, 0.5);
        border-radius: 50%;
        width: 40px;
        height: 40px;
        display: flex;
        justify-content: center;
        align-items: center;
        transition: all 0.3s ease;
    }

    .modal-close:hover {
        background: var(--primary-accent);
        transform: scale(1.1);
    }

    .modal-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(0, 0, 0, 0.7);
        color: white;
        border: none;
        font-size: 24px;
        padding: 15px 20px;
        cursor: pointer;
        border-radius: 50%;
        transition: all 0.3s ease;
        user-select: none;
    }

    .modal-nav:hover {
        background: var(--primary-accent);
        transform: translateY(-50%) scale(1.1);
    }

    .modal-prev {
        left: 20px;
    }

    .modal-next {
        right: 20px;
    }

    .modal-counter {
        position: absolute;
        bottom: -40px;
        left: 50%;
        transform: translateX(-50%);
        color: white;
        background: rgba(0, 0, 0, 0.7);
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 14px;
    }

    .more-images-indicator {
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(0, 0, 0, 0.7);
        color: white;
        border-radius: var(--border-radius);
        font-size: 12px;
        font-weight: bold;
        min-width: 120px;
        height: 80px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .more-images-indicator:hover {
        background: var(--primary-accent);
        transform: scale(1.05);
    }

    @media (max-width: 768px) {
        .modal-content {
            max-width: 95%;
            max-height: 85%;
        }
        
        .modal-close {
            top: -35px;
            font-size: 28px;
            width: 35px;
            height: 35px;
        }
        
        .modal-nav {
            font-size: 20px;
            padding: 12px 16px;
        }
        
        .post-images-container.multiple-images .post-image {
            max-width: 100px;
            height: 70px;
        }
    }
</style>
@endpush

@section('content')
<div class="forum-container">
    <!-- Sidebar with Popular Hashtags -->
    <div class="sidebar">
        <h3>Popular Topics</h3>
        <ul class="hashtag-list">
            @forelse($hashtags as $hashtag)
                <li class="hashtag-item">
                    <a href="?hashtag={{ $hashtag->hashtag }}" class="hashtag-link">
                        <span class="tag-text">#{{ $hashtag->hashtag }}</span>
                        <span class="hashtag-count">{{ $hashtag->post_count }}</span>
                    </a>
                </li>
            @empty
                <li>No hashtags available</li>
            @endforelse
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Create New Discussion Button -->
        <div style="margin-bottom: 2rem;">
            <a href="{{ route('forum.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create New Discussion
            </a>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="{{ route('forum.index') }}" class="filter-controls">
                <div class="search-box">
                    <input type="text" name="search" value="{{ $search }}" 
                           class="search-input" placeholder="Search discussions...">
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>

                <select name="sort" class="filter-dropdown">
                    <option value="recent" {{ $sort === 'recent' ? 'selected' : '' }}>Most Recent</option>
                    <option value="popular" {{ $sort === 'popular' ? 'selected' : '' }}>Most Popular</option>
                    <option value="comments" {{ $sort === 'comments' ? 'selected' : '' }}>Most Comments</option>
                    <option value="least_recent" {{ $sort === 'least_recent' ? 'selected' : '' }}>Least Recent</option>
                    <option value="least_popular" {{ $sort === 'least_popular' ? 'selected' : '' }}>Least Popular</option>
                    <option value="least_comments" {{ $sort === 'least_comments' ? 'selected' : '' }}>Least Comments</option>
                </select>

                <button type="submit" class="filter-btn">Apply Filter</button>
                <a href="{{ route('forum.index') }}" class="clear-filter-btn">Clear</a>
            </form>
        </div>

        <!-- Posts Section -->
        <div class="posts-section">
            <h3>Recent Discussions</h3>
            <div id="posts-container">
                @forelse($posts as $post)
                    <div class="post-item" data-post-id="{{ $post->id }}">
                        <div class="post-header">
                            <div class="post-author">
                                <div class="author-avatar">{{ $post->author->initials ?? 'U' }}</div>
                                <div class="author-info">
                                    <h4>{{ $post->author->name ?? 'Unknown User' }}</h4>
                                    <div class="post-date">{{ $post->created_at->diffForHumans() }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="post-content">
                            <h4>{{ $post->title }}</h4>
                            <div class="post-text">{{ $post->content }}</div>
                            
                            @if($post->images && count($post->images) > 0)
                                <div class="post-images-container {{ count($post->images) === 1 ? 'single-image' : 'multiple-images' }}">
                                    @foreach($post->images as $index => $image)
                                        <img src="{{ $image }}" 
                                             alt="Post image {{ $index + 1 }}" 
                                             class="post-image"
                                             data-post-id="{{ $post->id }}"
                                             data-image-index="{{ $index }}"
                                             onclick="openImageModal({{ $post->id }}, {{ $index }})">
                                    @endforeach
                                    @if(count($post->images) > 4)
                                        <div class="more-images-indicator">
                                            +{{ count($post->images) - 4 }} more
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div class="post-hashtags">
                                @foreach($post->hashtags as $hashtag)
                                    <a href="?hashtag={{ $hashtag->hashtag }}" class="hashtag">#{{ $hashtag->hashtag }}</a>
                                @endforeach
                            </div>
                        </div>
                        <div class="post-stats">
                            <div class="stat-item">
                                @if(session('user_id'))
                                    <form method="POST" action="{{ route('forum.like', $post->id) }}" class="like-form">
                                        @csrf
                                        <button type="submit" class="like-btn {{ $post->isLikedBy(session('user_id')) ? 'liked' : '' }}">
                                            <i class="fas fa-heart"></i>
                                            <span class="like-count">{{ $post->like_count }}</span>
                                        </button>
                                    </form>
                                @else
                                    <button class="like-btn disabled" disabled title="Please log in to like posts">
                                        <i class="fas fa-heart"></i>
                                        <span class="like-count">{{ $post->like_count }}</span>
                                    </button>
                                @endif
                            </div>
                            <div class="stat-item">
                                <button class="comment-toggle-btn" data-post-id="{{ $post->id }}">
                                    <i class="fas fa-comment"></i>
                                    <span class="comment-count">{{ $post->comment_count }}</span>
                                </button>
                            </div>
                            @auth
                                @if($post->author && $post->author->userID === session('user_id'))
                                    <div class="stat-item">
                                        <form method="POST" action="{{ route('forum.delete', $post->id) }}" 
                                              onsubmit="return confirm('Are you sure you want to delete this post?')" class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="delete-btn">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            @endauth
                        </div>
                        <div class="comments-section" id="comments-{{ $post->id }}" style="display: none;">
                            <div class="comments-list" id="comments-list-{{ $post->id }}">
                                @if($post->comments->count() > 0)
                                    @foreach($post->comments as $comment)
                                        <div class="comment-item">
                                            <div class="comment-header">
                                                <span class="comment-author">
                                                    {{ $comment->user->name ?? 'Deleted User' }}
                                                </span>
                                                <span class="comment-date">{{ $comment->created_at->diffForHumans() }}</span>
                                            </div>
                                            <div class="comment-text">{{ $comment->content }}</div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                            @if(session('user_id'))
                                <form method="POST" action="{{ route('forum.comment', $post->id) }}" class="comment-form">
                                    @csrf
                                    <input type="text" name="content" class="comment-input" 
                                           placeholder="Write a comment..." required>
                                    <button type="submit" class="comment-submit">Post</button>
                                </form>
                            @else
                                <div class="login-prompt">
                                    <p>Please <a href="/login">log in</a> to comment.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="no-posts">
                        <div class="no-posts-icon">📝</div>
                        <h3>No discussions found</h3>
                        <p>Try adjusting your search or filter criteria</p>
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            @if($posts->lastPage() > 1)
                <div class="pagination">
                    @if($posts->currentPage() > 1)
                        <a href="{{ $posts->previousPageUrl() }}" class="btn btn-secondary">Previous</a>
                    @endif
                    
                    <span class="pagination-info">
                        Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}
                    </span>
                    
                    @if($posts->currentPage() < $posts->lastPage())
                        <a href="{{ $posts->nextPageUrl() }}" class="btn btn-secondary">Next</a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Image Modal -->
<div id="imageModal" class="image-modal">
    <div class="modal-content">
        <span class="modal-close" onclick="closeImageModal()">&times;</span>
        <img id="modalImage" class="modal-image" src="" alt="Enlarged image">
        <button class="modal-nav modal-prev" onclick="prevImage()">&larr;</button>
        <button class="modal-nav modal-next" onclick="nextImage()">&rarr;</button>
        <div class="modal-counter">
            <span id="currentImageIndex">1</span> / <span id="totalImages">1</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Image Modal Functionality
let currentPostImages = [];
let currentImageIndex = 0;

// Collect all images for each post
const postImages = {};
document.querySelectorAll('.post-image').forEach(img => {
    const postId = img.dataset.postId;
    const imageIndex = parseInt(img.dataset.imageIndex);
    
    if (!postImages[postId]) {
        postImages[postId] = [];
    }
    
    postImages[postId][imageIndex] = {
        src: img.src,
        alt: img.alt
    };
});

function openImageModal(postId, imageIndex) {
    const modal = document.getElementById('imageModal');
    const modalImage = document.getElementById('modalImage');
    const currentIndexSpan = document.getElementById('currentImageIndex');
    const totalImagesSpan = document.getElementById('totalImages');
    
    currentPostImages = postImages[postId] || [];
    currentImageIndex = imageIndex;
    
    if (currentPostImages.length > 0) {
        modalImage.src = currentPostImages[currentImageIndex].src;
        modalImage.alt = currentPostImages[currentImageIndex].alt;
        
        currentIndexSpan.textContent = currentImageIndex + 1;
        totalImagesSpan.textContent = currentPostImages.length;
        
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        // Hide navigation buttons if only one image
        const prevBtn = document.querySelector('.modal-prev');
        const nextBtn = document.querySelector('.modal-next');
        const counter = document.querySelector('.modal-counter');
        
        if (currentPostImages.length === 1) {
            prevBtn.style.display = 'none';
            nextBtn.style.display = 'none';
            counter.style.display = 'none';
        } else {
            prevBtn.style.display = 'block';
            nextBtn.style.display = 'block';
            counter.style.display = 'block';
        }
    }
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    modal.classList.remove('active');
    document.body.style.overflow = 'auto';
}

function nextImage() {
    if (currentPostImages.length > 1) {
        currentImageIndex = (currentImageIndex + 1) % currentPostImages.length;
        updateModalImage();
    }
}

function prevImage() {
    if (currentPostImages.length > 1) {
        currentImageIndex = (currentImageIndex - 1 + currentPostImages.length) % currentPostImages.length;
        updateModalImage();
    }
}

function updateModalImage() {
    const modalImage = document.getElementById('modalImage');
    const currentIndexSpan = document.getElementById('currentImageIndex');
    
    modalImage.src = currentPostImages[currentImageIndex].src;
    modalImage.alt = currentPostImages[currentImageIndex].alt;
    currentIndexSpan.textContent = currentImageIndex + 1;
}

// Close modal when clicking outside the image
document.getElementById('imageModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeImageModal();
    }
});

// Keyboard navigation
document.addEventListener('keydown', function(e) {
    const modal = document.getElementById('imageModal');
    if (modal.classList.contains('active')) {
        switch(e.key) {
            case 'Escape':
                closeImageModal();
                break;
            case 'ArrowRight':
                nextImage();
                break;
            case 'ArrowLeft':
                prevImage();
                break;
        }
    }
});

// Enhanced JavaScript for comment toggling with animations
function toggleComments(postId) {
    const commentsSection = document.getElementById('comments-' + postId);
    const toggleButton = document.querySelector(`[data-post-id="${postId}"]`);
    
    if (commentsSection.style.display === 'none' || commentsSection.style.display === '') {
        commentsSection.style.display = 'block';
        commentsSection.classList.add('expanded');
        toggleButton.classList.add('active');
        
        // Scroll to comments section smoothly
        setTimeout(() => {
            commentsSection.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'nearest' 
            });
        }, 100);
    } else {
        commentsSection.style.display = 'none';
        commentsSection.classList.remove('expanded');
        toggleButton.classList.remove('active');
    }
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });

    // Add event listeners for comment toggle buttons
    document.querySelectorAll('.comment-toggle-btn').forEach(button => {
        button.addEventListener('click', function() {
            const postId = this.getAttribute('data-post-id');
            toggleComments(postId);
        });
    });

    // Add event listeners for like buttons
    document.querySelectorAll('.like-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const postId = this.action.split('/').pop();
            const button = this.querySelector('.like-btn');
            const likeCount = button.querySelector('.like-count');
            
            // Disable button during request
            button.disabled = true;
            
            fetch(this.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                // Reload the page to show updated state
                window.location.reload();
            })
            .catch(error => {
                console.error('Error:', error);
                button.disabled = false;
            });
        });
    });
});
</script>
@endpush
