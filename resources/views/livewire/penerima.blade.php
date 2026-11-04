<?php

use App\Models\Antrean;
use App\Services\AntreanService;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public ?Antrean $nomorBaru = null;

    public function with(): array
    {
        return [
            'jumlahMenunggu' => app(AntreanService::class)->jumlahMenunggu(),
        ];
    }

    public function terbitkan(): void
    {
        $this->nomorBaru = app(AntreanService::class)->terbitkanNomor();
    }
}; ?>

<div class="py-12">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if ($nomorBaru)
            <div class="bg-indigo-700 text-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-8 text-center space-y-2">
                    <p class="text-sm uppercase tracking-widest text-indigo-200">Nomor Baru</p>
                    <p class="text-7xl font-black leading-none">{{ $nomorBaru->nomorTampil() }}</p>
                    <p class="text-indigo-200">Berikan nomor ini kepada pasien.</p>
                    <p class="text-sm text-indigo-200">Loket ditentukan saat nomor dipanggil.</p>
                </div>
            </div>
        @endif

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 space-y-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-1">Terbitkan Nomor</h3>
                    <p class="text-sm text-gray-600">Nomor berlaku untuk seluruh loket.</p>
                </div>

                <p class="text-sm text-gray-700">
                    Menunggu: <strong class="text-gray-900">{{ $jumlahMenunggu }}</strong>
                </p>

                <x-primary-button
                    type="button"
                    wire:click="terbitkan"
                    wire:loading.attr="disabled"
                    class="w-full justify-center py-4 text-lg"
                >
                    Terbitkan Nomor
                </x-primary-button>
            </div>
        </div>
    </div>
</div>
