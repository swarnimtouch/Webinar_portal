<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{$title.' | '.app('event')->name??''}}</title>
    <link rel="icon" type="image/x-icon" href="{{ app('event')->favicon }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ app('event')->favicon }}">
    <link rel="apple-touch-icon" href="{{ app('event')->favicon }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC"
          crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    @if(Route::is('home', 'company.local.home', 'event.live.home'))
        <link rel="stylesheet" href="{{ asset('website/css/style.css') }}">
    @else
        <link rel="stylesheet" href="{{ asset('website/css/dashboard.css') }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
          rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    @php($eventThemeColor = app('event')->theme_color ?: '#b639a1')
    <style>
        :root {
            --event-theme-color: {{ $eventThemeColor }};
            --btn-gold: var(--event-theme-color);
            --btn-gold-dark: color-mix(in srgb, var(--event-theme-color) 82%, black);
            --btn-gold-shadow: color-mix(in srgb, var(--event-theme-color) 45%, transparent);
            --btn-gold-shadow-hover: color-mix(in srgb, var(--event-theme-color) 60%, transparent);
            --bg-body: color-mix(in srgb, var(--event-theme-color) 12%, white);
            --bg-hover: color-mix(in srgb, var(--event-theme-color) 7%, white);
            --accent-blue: var(--event-theme-color);
        }
    </style>

    @stack('styles')
    @include('partials.image-fallback')
</head>

<body class="webinar-app">
@include('partials.website.header')
@yield('body')
@if(Route::is('home', 'company.local.home', 'event.live.home'))
    @include('partials.website.footer')
@endif


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/additional-methods.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM"
        crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('website/js/script.js') }}"></script>


@stack('scripts')
</body>
</html>
