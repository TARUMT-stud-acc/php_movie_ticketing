@extends('layout')

@section('title', 'Create Post - Fixed')

@push('styles')
<style>
.test-container {
    max-width: 700px;
    margin: 2rem auto;
    background: rgba(255, 255, 255, 0.08);
    border-radius: 10px;
    padding: 2rem;
    text-align: center;
}
</style>
@endpush

@section('content')
@if(!session('user_id'))
    <div class="test-container">
        <h1>Access Denied</h1>
        <p>Please log in to create a post</p>
        <a href="/login" class="btn btn-primary">Go to Login</a>
    </div>
@else
    <div class="test-container">
        <h1>Create New Post</h1>
        <p>This would be the create post form.</p>
        <form>
            <input type="text" placeholder="Post title" style="width: 100%; padding: 10px; margin: 10px 0;">
            <textarea placeholder="Post content" style="width: 100%; padding: 10px; height: 100px;"></textarea>
            <button type="submit" style="padding: 10px 20px; background: #4ecdc4; border: none; color: white;">Create Post</button>
        </form>
    </div>
@endif
@endsection

@push('scripts')
<script>
console.log('Create page loaded successfully');
</script>
@endpush