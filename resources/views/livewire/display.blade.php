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

        $posterPath = \App\Models\Pengaturan::nilai('display_poster_path');
        $posterUrl = $posterPath !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($posterPath)
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($posterPath)
            : null;

        return [
            'panggilan' => $service->sedangDipanggil(),
            'kartu' => $service->nomorMenungguPerLoket(),
            'info' => config('antrean.info_display'),
            'pollDetik' => max(1, (int) config('antrean.poll_detik')),
            'posterUrl' => $posterUrl,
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
    class="flex h-screen w-screen flex-col overflow-hidden bg-white text-gray-900"
>
    <div wire:offline class="bg-red-700 text-white text-center py-2 text-sm font-semibold">
        Koneksi terputus. Mencoba menyambung kembali...
    </div>

    <div class="grid min-h-0 flex-1 grid-cols-1 lg:grid-cols-[3fr_2fr]">
        <section class="relative flex flex-col items-center border-b border-gray-200 px-8 py-10 text-center lg:border-b-0 lg:border-r">
            <div class="absolute right-6 top-6 z-20 flex flex-col items-end gap-1">
                <button
                    id="tombol-suara"
                    type="button"
                    wire:ignore
                    aria-pressed="false"
                    class="rounded-lg bg-indigo-700 px-5 py-2 text-base font-semibold text-white shadow-lg transition hover:bg-indigo-600 focus:outline-none focus:ring-4 focus:ring-indigo-300"
                >
                    Aktifkan Suara
                </button>
                <p
                    id="petunjuk-suara"
                    wire:ignore
                    class="rounded bg-white/85 px-2 py-1 text-xs font-semibold text-gray-700"
                >
                    Klik sekali untuk mengaktifkan suara.
                </p>
            </div>

            <div class="flex w-full flex-1 flex-col items-center justify-center">
                @if ($panggilan)
                    <p class="text-xl font-bold uppercase tracking-[0.35em] text-indigo-700 sm:text-2xl">Sedang Dipanggil</p>
                    <p class="mt-4 text-[clamp(7rem,18vw,15rem)] font-black leading-none text-indigo-700">{{ $panggilan->nomorTampil() }}</p>
                    <p class="mt-4 text-3xl font-bold text-gray-900 sm:text-4xl">{{ $panggilan->loket?->nama ?? '—' }}</p>
                @else
                    <p class="text-4xl font-semibold text-gray-400 sm:text-5xl">Belum ada panggilan hari ini</p>
                @endif

                <div class="mt-8 w-full max-w-4xl">
                    <p class="text-sm font-bold uppercase tracking-[0.25em] text-indigo-700 sm:text-base">Nomor Selanjutnya</p>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($kartu as $baris)
                            <div class="rounded-2xl bg-indigo-50 px-5 py-4 text-center ring-1 ring-indigo-100">
                                <p class="text-sm font-semibold text-gray-700 sm:text-base">{{ $baris['loket']->nama }}</p>
                                @if ($baris['antrean'])
                                    <p class="mt-2 text-5xl font-black leading-none text-indigo-700 sm:text-6xl">{{ $baris['antrean']->nomorTampil() }}</p>
                                @else
                                    <p class="mt-2 text-xl font-semibold text-gray-500 sm:text-2xl">Tidak ada antrean</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <section class="mt-4 w-full max-w-4xl shrink-0 rounded-xl bg-indigo-50 p-3 text-left ring-1 ring-indigo-100 sm:p-4">
                <h3 class="text-sm font-bold text-indigo-700 sm:text-base">{{ $info['cara_judul'] }}</h3>
                <ol class="mt-2 grid grid-cols-1 gap-1 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($info['cara'] as $langkah)
                        <li class="flex gap-2 text-[clamp(0.8rem,1.3vh,1rem)] leading-snug text-gray-700">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-indigo-700 text-xs font-bold text-white">{{ $loop->iteration }}</span>
                            <span>{{ $langkah }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </section>

        <aside class="min-h-0 overflow-hidden bg-gray-50 px-6 py-6 sm:px-8">
            <div class="mx-auto flex h-full max-w-3xl flex-col justify-center gap-2 sm:gap-3">
                @if ($posterUrl)
                    <section class="flex min-h-0 flex-1 items-center justify-center overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                        <img src="{{ $posterUrl }}" alt="Poster pengumuman" class="h-full w-auto max-w-full object-contain">
                    </section>
                @endif

                <div class="flex shrink-0 items-stretch justify-between gap-2 sm:gap-3">
                    <section class="w-[48%] rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-200 sm:p-4">
                        <h3 class="text-base font-bold text-indigo-700 sm:text-lg">{{ $info['umum_judul'] }}</h3>
                        <p class="mt-1 text-[clamp(0.8rem,1.5vh,1rem)] leading-snug text-gray-700">{{ $info['umum'] }}</p>
                    </section>

                    <section class="w-[48%] rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-200 sm:p-4">
                        <h3 class="text-base font-bold text-indigo-700 sm:text-lg">{{ $info['mobile_jkn_judul'] }}</h3>
                        <p class="mt-1 text-[clamp(0.8rem,1.5vh,1rem)] leading-snug text-gray-700">{{ $info['mobile_jkn'] }}</p>
                    </section>
                </div>
            </div>
        </aside>
    </div>
</div>
