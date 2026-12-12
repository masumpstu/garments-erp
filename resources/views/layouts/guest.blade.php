<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bn-digits="{{ use_bn_digits() ? '1' : '0' }}">
<head>
    @include('partials.head')
    <title>{{ $title ?? setting('app_name') }}</title>
</head>
<body class="min-h-screen">
<div class="page-enter">{{ $slot }}</div>
</body>
</html>
