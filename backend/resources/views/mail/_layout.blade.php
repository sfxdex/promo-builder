{{-- 메일 공통 틀. 각 메일은 @extends('mail._layout') 후 content 만 채워요. --}}
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <title>@yield('subject')</title>
</head>
<body style="margin:0;padding:24px;background:#f5f6fa;font-family:-apple-system,BlinkMacSystemFont,'Apple SD Gothic Neo','Malgun Gothic',sans-serif;color:#1a1f36;">
    <div style="max-width:480px;margin:0 auto;padding:32px;background:#ffffff;border-radius:12px;">
        @yield('content')
    </div>
</body>
</html>
