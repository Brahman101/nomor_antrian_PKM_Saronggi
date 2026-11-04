<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Antrean Puskesmas') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-100 text-gray-900">
        <main class="min-h-screen flex items-center justify-center px-6">
            <div class="max-w-xl w-full bg-white shadow-sm rounded-lg p-10 text-center space-y-6">
                <div class="space-y-2">
                    <h1 class="text-2xl font-semibold">Sistem Antrean Loket Pendaftaran</h1>
                    <p class="text-gray-600">Puskesmas Saronggi</p>
                </div>

                <div class="flex flex-col items-center gap-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Buka Dasbor
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Masuk
                        </a>
                    @endauth

                    <a href="{{ route('display') }}" class="text-sm text-indigo-600 hover:underline">
                        Layar Display Ruang Tunggu
                    </a>
                </div>
            </div>
        </main>
    </body>
</html>
