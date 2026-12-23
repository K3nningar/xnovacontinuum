{{--
Author / Contributor : Nicolas BOUTINAUD (Kenningar)
Code Version : 0.6.0-alpha
Revision : 34ddc84
Description : Defines the main Blade application HTML shell.
--}}

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#070b12">
    <meta name="description" data-inertia="description" content="{{ $page['props']['seo']['description'] ?? __('meta.description') }}">
    <title data-inertia="">{{ $page['props']['seo']['title'] ?? config('app.name', 'XNova') }}</title>
    @if (isset($page['props']['seo']['canonical']))
        <link rel="canonical" data-inertia="canonical" href="{{ $page['props']['seo']['canonical'] }}">
    @endif
    @foreach (['vendor.min.css', 'app.min.css'] as $stylesheet)
        <link data-hud-stylesheet="{{ asset('vendor/hud/css/'.$stylesheet) }}"
            @if ($page['props']['usesHud'] ?? true)
                rel="stylesheet" href="{{ asset('vendor/hud/css/'.$stylesheet) }}"
            @endif
        >
    @endforeach
    @vite(['resources/css/app.css', 'resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>
<body class="app-init{{ ($page['props']['usesHud'] ?? true) ? '' : ' public-shell' }}">
    @inertia
</body>
</html>
