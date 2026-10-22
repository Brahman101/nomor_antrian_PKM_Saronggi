<?php

use App\Enums\JenisAntrean;
use App\Services\AntreanService;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.display')] class extends Component
{
    public function with(): array
    {
        $service = app(AntreanService::class);

        return [
            'sedangDipanggil' => $service->sedangDipanggil(),
            'berikutnya' => $service->berikutnyaPerPoli(),
        ];
    }
}; ?>

<div wire:poll.2s class="min-h-screen flex flex-col p-6 gap-6">
    {{-- Baris 1: sedang dipanggil --}}
    <div class="flex-1 flex flex-col items-center justify-center rounded-2xl bg-gray-900 border border-gray-800">
        <div class="text-2xl uppercase tracking-[0.3em] text-gray-400 mb-4">Sedang Dipanggil</div>

        @if ($sedangDipanggil)
            <div class="text-[10rem] leading-none font-black text-yellow-400">
                {{ $sedangDipanggil->kode }}
            </div>
            <div class="text-4xl font-semibold text-white mt-4">
                Silakan menuju {{ $sedangDipanggil->poli->nama }}
            </div>
        @else
            <div class="text-8xl font-black text-gray-600">—</div>
            <div class="text-2xl text-gray-500 mt-4">Belum ada panggilan</div>
        @endif
    </div>

    {{-- Pesan MJKN --}}
    <div class="text-center text-xl font-medium text-emerald-400">
        Pasien MJKN dilayani lebih dahulu
    </div>

    {{-- Baris 2: berikutnya per poli --}}
    <div class="flex-none">
        <div class="text-xl uppercase tracking-widest text-gray-400 mb-3 text-center">Berikutnya</div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @forelse ($berikutnya as $item)
                <div class="rounded-xl bg-gray-900 border border-gray-800 p-4 text-center">
                    <div class="text-lg font-semibold text-gray-300 mb-2">{{ $item['poli']->nama }}</div>
                    @if ($item['antrean'])
                        <div class="text-5xl font-bold {{ $item['antrean']->jenis === JenisAntrean::MJKN ? 'text-emerald-400' : 'text-white' }}">
                            {{ $item['antrean']->kode }}
                        </div>
                        <div class="text-sm text-gray-500 mt-2">
                            {{ $item['antrean']->jenis === JenisAntrean::MJKN ? 'MJKN' : 'Non-MJKN' }}
                        </div>
                    @else
                        <div class="text-5xl font-bold text-gray-700">—</div>
                        <div class="text-sm text-gray-600 mt-2">Tidak ada antrean</div>
                    @endif
                </div>
            @empty
                <div class="col-span-full text-center text-gray-500 py-8">Belum ada poli aktif.</div>
            @endforelse
        </div>
    </div>
</div>
