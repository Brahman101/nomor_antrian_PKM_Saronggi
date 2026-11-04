<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dasbor
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    Selamat datang, {{ auth()->user()->name }}.
                    Anda masuk sebagai <strong>{{ auth()->user()->peran->value }}</strong>.
                    @if (auth()->user()->loket)
                        Loket Anda: <strong>{{ auth()->user()->loket->nama }}</strong>.
                    @endif
                </div>
            </div>

            @if (auth()->user()->adalahPenerima())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <a href="{{ route('penerima') }}" wire:navigate class="text-indigo-600 hover:underline font-medium">
                            Penerima Tamu
                        </a>
                    </div>
                </div>
            @endif

            @if (auth()->user()->adalahPetugas() && auth()->user()->loket)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <a href="{{ route('loket') }}" wire:navigate class="text-indigo-600 hover:underline font-medium">
                            Loket {{ auth()->user()->loket->kode }}
                        </a>
                    </div>
                </div>
            @endif

            @if (auth()->user()->adalahAdmin())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <a href="{{ route('kelola-loket') }}" wire:navigate class="text-indigo-600 hover:underline font-medium">
                            Kelola Loket
                        </a>
                    </div>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <a href="{{ route('display') }}" target="_blank" class="text-indigo-600 hover:underline font-medium">
                        Layar Display Ruang Tunggu
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
