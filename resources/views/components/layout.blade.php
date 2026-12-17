@props(['footer' => true])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ config('app.name') }}</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />


    @stack('styles')
    @stack('scripts')

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="stylesheet" href="{{ asset('message-alerts/src/css/style.css') }}"/>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="{{ asset('message-alerts/src/main.js') }}"></script>
</head>
<body class="bg-tea-green min-h-screen overflow-x-hidden! max-w-[100vw]">
    <x-success-banner />
    <x-nav />
    <section class="px-5 sm:px-8 lg:px-16">
        {{ $slot }}
    </section>
    @if($footer)
        <x-footer />
    @endif
</body>

</html>
