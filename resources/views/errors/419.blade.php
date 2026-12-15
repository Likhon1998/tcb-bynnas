<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="0;url={{ url()->previous() ?: url('/') }}">
    <title>{{ __('Page Expired') }} — {{ config('app.name') }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f4f7f5; color: #1f2a37; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 1.5rem; }
        .box { max-width: 28rem; background: #fff; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 10px 30px rgba(15, 40, 25, 0.08); text-align: center; }
        a { color: #00471b; font-weight: 700; }
    </style>
</head>
<body>
    <div class="box">
        <h1 style="font-size: 1.15rem; margin: 0 0 0.5rem;">{{ __('Page Expired') }}</h1>
        <p style="margin: 0 0 1rem; color: #5b6b7c; line-height: 1.45;">
            {{ __('This page expired. Going back so you can submit again.') }}
        </p>
        <a href="{{ url()->previous() ?: url('/') }}">{{ __('Go back') }}</a>
    </div>
    <script>
        const target = @json(url()->previous() ?: url('/'));
        window.setTimeout(() => { window.location.replace(target); }, 50);
    </script>
</body>
</html>
