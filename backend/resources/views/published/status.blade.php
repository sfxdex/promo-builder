<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.min.css">
    <link rel="stylesheet" href="/builder/page.css?v={{ filemtime(public_path('builder/page.css')) }}">
</head>
<body>
    <div class="pb-status">
        <h1>{{ $message }}</h1>
        <p>{{ $detail }}</p>
    </div>
</body>
</html>
