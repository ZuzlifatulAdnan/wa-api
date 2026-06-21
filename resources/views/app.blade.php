<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $branding['site_name'] ?? 'WA-API' }}</title>
    <meta name="description" content="{{ $branding['site_tagline'] ?? 'Self-hosted WhatsApp API Gateway' }}">
    @if (!empty($branding['favicon_url']))
        <link rel="icon" href="{{ $branding['favicon_url'] }}">
    @else
        <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='5' fill='%2310b981'/%3E%3Cpath fill='white' d='M12 4a8 8 0 0 0-7 12l-1 4 4-1a8 8 0 1 0 4-15Z'/%3E%3C/svg%3E">
    @endif
    @if (!empty($branding['brand_color']))
        <meta name="theme-color" content="{{ $branding['brand_color'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 text-slate-800 antialiased">
    <div id="app"></div>
</body>
</html>
