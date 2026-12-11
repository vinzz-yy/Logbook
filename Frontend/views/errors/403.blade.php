<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access denied — DMW Digital Logbook</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f5f7fa; font-family: "Segoe UI", system-ui, sans-serif; }
        .box { max-width: 460px; text-align: center; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 2.5rem 2rem; }
        .code { font-size: 2.6rem; font-weight: 800; color: #0038a8; line-height: 1; }
        h1 { font-size: 1.1rem; margin: .6rem 0 .4rem; }
        p { color: #64748b; font-size: .85rem; }
    </style>
</head>
<body>
<div class="box">
    <img src="{{ url('/assets/ui/logo/dmw-logo.png') }}" alt="DMW seal" style="width:78px;height:78px;margin-bottom:.75rem">
    <div class="code">403</div>
    <h1>Access denied</h1>
    <p>@if (isset($exception) && $exception->getMessage()) {{ $exception->getMessage() }} @else Your account is not authorized to open this module. @endif</p>
    <a href="{{ url()->previous() ?: url('/login') }}" class="btn btn-primary" style="background:#0038a8;border-color:#0038a8">Go back</a>
</div>
</body>
</html>
