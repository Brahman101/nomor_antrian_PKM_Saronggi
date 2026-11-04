<?php

use App\Models\Panggilan;
use App\Services\AntreanService;
use App\Services\SuaraAntrean;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.display')] class extends Component
{
    public int $kursorSuara = 0;

    public function mount(AntreanService $service): void
    {
        $this->kursorSuara = $service->idPanggilanTerakhir();
    }

    public function with(): array
    {
        $service = app(AntreanService::class);

        return [
            'panggilan' => $service->sedangDipanggil(),
            'statusLoket' => $service->sedangDipanggilPerLoket(),
            'pollDetik' => max(1, (int) config('antrean.poll_detik')),
        ];
    }

    public function periksaPanggilan(AntreanService $service, SuaraAntrean $suara): void
    {
        $baru = $service->panggilanSetelah($this->kursorSuara);

        if ($baru->isEmpty()) {
            return;
        }

        $this->kursorSuara = (int) $baru->last()->id;

        $sejak = now()->subMinutes(max(1, (int) config('antrean.suara.backlog_menit', 10)));
        $maks = max(1, (int) config('antrean.suara.backlog_maks', 20));

        $untukDiputar = $baru
            ->filter(fn (Panggilan $panggilan) => $panggilan->waktu->greaterThanOrEqualTo($sejak))
            ->values();

        if ($untukDiputar->count() > $maks) {
            $untukDiputar = $untukDiputar->slice(-$maks)->values();
        }

        $daftarNaskah = [];

        foreach ($untukDiputar as $panggilan) {
            if ($panggilan->loket === null) {
                Log::warning('Log panggilan tanpa loket tidak dapat diumumkan.', [
                    'panggilan_id' => $panggilan->id,
                ]);

                continue;
            }

            $daftarNaskah[] = $suara->naskah($panggilan->nomor_urut, $panggilan->loket);
        }

        if ($daftarNaskah === []) {
            return;
        }

        $this->dispatch('panggilan-baru', $daftarNaskah);
    }
}; ?>

<div
    wire:poll.{{ $pollDetik }}s="periksaPanggilan"
    data-suara-base="{{ asset(trim((string) config('antrean.suara.direktori', 'suara'), '/')) }}"
    data-jeda-klip-ms="{{ (int) config('antrean.suara.jeda_klip_ms', 40) }}"
    data-jeda-angka-ms="{{ (int) config('antrean.suara.jeda_angka_ms', 0) }}"
    data-jeda-panggilan-ms="{{ (int) config('antrean.suara.jeda_panggilan_ms', 700) }}"
    class="min-h-screen flex flex-col bg-gray-950 text-white"
>
    <div wire:offline class="bg-red-700 text-white text-center py-2 text-sm font-semibold">
        Koneksi terputus. Mencoba menyambung kembali...
    </div>

    <button
        id="tombol-suara"
        type="button"
        wire:ignore
        aria-pressed="false"
        class="fixed right-6 top-6 z-20 rounded-lg bg-indigo-600 px-6 py-3 text-lg font-semibold text-white shadow-lg transition hover:bg-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-400"
    >
        Aktifkan Suara
    </button>

    <main class="flex-1 flex flex-col items-center justify-center px-8 text-center">
        @if ($panggilan)
            <p class="text-2xl uppercase tracking-[0.3em] text-gray-400">Sedang Dipanggil</p>
            <p class="text-[12rem] font-black leading-none text-white">{{ $panggilan->nomorTampil() }}</p>
            <p class="text-6xl font-bold text-indigo-300">{{ $panggilan->loket?->nama ?? '—' }}</p>
        @else
            <p class="text-5xl font-semibold text-gray-400">Belum ada panggilan hari ini</p>
        @endif
    </main>

    <footer class="bg-gray-900 border-t border-gray-800 px-8 py-6">
        <div class="grid gap-4 sm:grid-cols-3">
            @forelse ($statusLoket as $baris)
                <div class="rounded-lg bg-gray-800 px-6 py-4 text-center">
                    <p class="text-sm uppercase tracking-widest text-gray-400">{{ $baris['loket']->nama }}</p>
                    <p class="text-4xl font-bold text-white">{{ $baris['antrean']?->nomorTampil() ?? '—' }}</p>
                </div>
            @empty
                <p class="text-center text-gray-500 sm:col-span-3">Belum ada loket aktif.</p>
            @endforelse
        </div>
    </footer>
</div>
