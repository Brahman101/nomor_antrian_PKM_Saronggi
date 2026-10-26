<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Antrean') }} — Display</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,900&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-950 text-white overflow-hidden">
        {{ $slot }}

        <div id="status-koneksi"
            class="fixed inset-x-0 top-0 z-50 hidden bg-red-600 px-4 py-3 text-center text-xl font-semibold text-white">
            Koneksi terputus — menampilkan data terakhir
        </div>

        <script>
            (function () {
                var status = document.getElementById('status-koneksi');
                var perbarui = function () {
                    status.classList.toggle('hidden', navigator.onLine);
                };

                window.addEventListener('online', perbarui);
                window.addEventListener('offline', perbarui);
                perbarui();

                setInterval(function () {
                    if (navigator.onLine) {
                        window.location.reload();
                    }
                }, 900000);
            })();
        </script>
    </body>
</html>
