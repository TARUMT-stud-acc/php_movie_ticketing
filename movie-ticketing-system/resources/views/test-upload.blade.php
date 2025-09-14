<!DOCTYPE html>
<html>
<head>
    <title>Image Upload Test</title>
</head>
<body>
    <h2>Image Upload Test</h2>
    
    @if(session('error'))
        <div style="color: red; background: #ffeaea; padding: 10px; margin: 10px 0;">
            {{ session('error') }}
        </div>
    @endif
    
    @if(session('success'))
        <div style="color: green; background: #eafaea; padding: 10px; margin: 10px 0;">
            {{ session('success') }}
        </div>
    @endif

    <form action="{{ url('/test-upload') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div style="margin: 10px 0;">
            <label>Select PNG file:</label><br>
            <input type="file" name="test_image" accept="image/png" onchange="testFileSelection(this)">
        </div>
        <div style="margin: 10px 0;">
            <button type="submit">Test Upload</button>
        </div>
    </form>
    
    <div id="debug-info"></div>

    <script>
    function testFileSelection(input) {
        const debugDiv = document.getElementById('debug-info');
        if (input.files && input.files[0]) {
            const file = input.files[0];
            debugDiv.innerHTML = `
                <h3>File Selected:</h3>
                <p><strong>Name:</strong> ${file.name}</p>
                <p><strong>Type:</strong> ${file.type}</p>
                <p><strong>Size:</strong> ${file.size} bytes</p>
                <p><strong>Last Modified:</strong> ${new Date(file.lastModified)}</p>
            `;
        }
    }
    </script>
</body>
</html>