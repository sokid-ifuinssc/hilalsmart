<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1f5fbf">
    <title>@yield('title', 'Ujian') — HilalSmart</title>
    <link rel="icon" type="image/png" href="{{ asset('images/icon-hilalsmart.png') }}?v={{ @filemtime(public_path('images/icon-hilalsmart.png')) ?: 1 }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="exam-body" oncontextmenu="return false;">
    @yield('content')
    @stack('scripts')
</body>
</html>

