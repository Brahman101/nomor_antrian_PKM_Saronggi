<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    Selamat datang, {{ auth()->user()->name }}.
                    Anda masuk sebagai <strong>{{ auth()->user()->peran->value }}</strong>.
                </div>
            </div>

            @if (auth()->user()->adalahAdmin())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <a href="{{ route('kelola-poli') }}" wire:navigate class="text-indigo-600 hover:underline font-medium">
                            Kelola Poli
                        </a>
                    </div>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <a href="{{ route('loket') }}" wire:navigate class="text-indigo-600 hover:underline font-medium">
                        Loket Pendaftaran
                    </a>
                </div>
            </div>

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
