# Image Access Configuration

To access images stored in `resources/image/forum/` from the web, we need to create a symbolic link or route.

## Method 1: Create a Route (Recommended for Laravel)

Add this route to your `routes/web.php`:

```php
Route::get('/image/forum/{filename}', function ($filename) {
    $path = resource_path('image/forum/' . $filename);
    
    if (!file_exists($path)) {
        abort(404);
    }
    
    $file = File::get($path);
    $type = File::mimeType($path);
    
    $response = Response::make($file, 200);
    $response->header("Content-Type", $type);
    
    return $response;
})->where('filename', '.*');
```

## Method 2: Create Symbolic Link

Run this command to create a symbolic link:
```bash
mklink /D "public\images" "resources\image"
```

This will allow images to be accessed via `/images/forum/filename.jpg`