<?php

use App\Enums\StatusAntrean;
use App\Exceptions\NomorMasihDipanggil;
use App\Models\Antrean;
use App\Models\Loket;
use App\Services\AntreanService;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public ?Antrean $nomorBaru = null;

    public bool $nomorBaruDiserahkan = false;

    public function with(): array
    {
        $loket = $this->loket();
        $service = app(AntreanService::class);

        return [
            'loket' => $loket,
            'sedangDipanggil' => $service->dipanggilHariIni($loket),
            'berikutnya' => $service->nomorBerikutnya($loket),
            'dilewati' => $service->dilewatiHariIni($loket),
            'monitoring' => $service->monitoringHariIni(),
            'jumlahMenunggu' => $service->jumlahMenunggu($loket),
        ];
    }

    public function terbitkan(AntreanService $service): void
    {
        $this->nomorBaru = $service->terbitkanNomor($this->loket());
        $this->nomorBaruDiserahkan = false;
    }

    public function tandaiDiserahkan(): void
    {
        if ($this->nomorBaru === null) {
            return;
        }

        $this->nomorBaruDiserahkan = true;
    }

    public function panggilBerikutnya(AntreanService $service): void
    {
        $loket = $this->loket();

        try {
            $antrean = $service->panggilBerikutnya($loket);
        } catch (NomorMasihDipanggil $exception) {
            session()->flash('galat', $exception->getMessage());

            return;
        }

        if ($antrean === null) {
            session()->flash('galat', 'Tidak ada antrean menunggu.');

            return;
        }

        session()->flash('sukses', "Memanggil nomor {$antrean->nomorTampil()} — {$loket->nama}.");
    }

    public function panggilUlang(int $id, AntreanService $service): void
    {
        $antrean = $this->antreanLoket($id);

        if ($antrean === null) {
            session()->flash('galat', 'Nomor ini bukan milik loket Anda.');

            return;
        }

        if ($antrean->status !== StatusAntrean::Dipanggil) {
            session()->flash('galat', 'Nomor ini tidak sedang dipanggil.');

            return;
        }

        $hasil = $service->panggilUlang($antrean);

        if ($hasil->status === StatusAntrean::Dilewati) {
            session()->flash('galat', "Nomor {$hasil->nomorTampil()} dilewati karena melewati batas panggilan.");

            return;
        }

        session()->flash('sukses', "Memanggil ulang nomor {$hasil->nomorTampil()} — {$this->loket()->nama}.");
    }

    public function lewati(int $id, AntreanService $service): void
    {
        $antrean = $this->antreanLoket($id);

        if ($antrean === null) {
            session()->flash('galat', 'Nomor ini bukan milik loket Anda.');

            return;
        }

        if ($antrean->status !== StatusAntrean::Dipanggil) {
            session()->flash('galat', 'Nomor ini tidak sedang dipanggil.');

            return;
        }

        $service->lewati($antrean);
        session()->flash('sukses', "Nomor {$antrean->nomorTampil()} dilewati.");
    }

    public function selesaikan(int $id, AntreanService $service): void
    {
        $antrean = $this->antreanLoket($id);

        if ($antrean === null) {
            session()->flash('galat', 'Nomor ini bukan milik loket Anda.');

            return;
        }

        if ($antrean->status !== StatusAntrean::Dipanggil) {
            session()->flash('galat', 'Nomor ini tidak sedang dipanggil.');

            return;
        }

        $service->selesaikan($antrean);
        session()->flash('sukses', "Nomor {$antrean->nomorTampil()} selesai.");
    }

    public function kembalikan(int $id, AntreanService $service): void
    {
        $antrean = $this->antreanLoket($id);

        if ($antrean === null) {
            session()->flash('galat', 'Nomor ini bukan milik loket Anda.');

            return;
        }

        if ($antrean->status !== StatusAntrean::Dilewati) {
            session()->flash('galat', 'Nomor ini tidak berstatus dilewati.');

            return;
        }

        $service->kembalikanKeAntrean($antrean);
        session()->flash('sukses', "Nomor {$antrean->nomorTampil()} dikembalikan ke antrean.");
    }

    private function loket(): Loket
    {
        $loket = auth()->user()->loket;

        abort_if($loket === null, 403, 'Akun ini belum terhubung ke loket.');

        return $loket;
    }

    private function antreanLoket(int $id): ?Antrean
    {
        return Antrean::query()
            ->whereKey($id)
            ->where('diterbitkan_oleh_loket_id', $this->loket()->id)
            ->whereDate('tanggal', now()->toDateString())
            ->first();
    }
}; ?>

<div class="py-8">
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('sukses'))
            <div class="bg-green-100 text-green-800 p-4 rounded-lg">{{ session('sukses') }}</div>
        @endif

        @if (session('galat'))
            <div class="bg-red-100 text-red-800 p-4 rounded-lg">{{ session('galat') }}</div>
        @endif

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 grid gap-6 md:grid-cols-2 md:items-center">
                <div>
                    <p class="text-sm text-gray-500">Loket</p>
                    <h3 class="text-2xl font-semibold text-gray-900">{{ $loket->nama }}</h3>
                    <p class="text-sm text-gray-700 mt-2">
                        Menunggu ({{ $loket->nama }}): <strong class="text-gray-900">{{ $jumlahMenunggu }}</strong>
                    </p>
                </div>

                <div class="space-y-3">
                    @if ($nomorBaru)
                        <div class="rounded-lg bg-indigo-700 text-white p-4 text-center">
                            <p class="text-sm uppercase tracking-widest text-indigo-200">Nomor Baru</p>
                            <p class="text-5xl font-black leading-none">{{ $nomorBaru->nomorTampil() }}</p>
                            <p class="text-sm text-indigo-200 mt-2">Berikan nomor ini kepada pasien.</p>
                            <p class="text-sm text-indigo-200 mt-1">Diterbitkan di {{ $nomorBaru->penerbit?->nama ?? '—' }}</p>

                            @if ($nomorBaruDiserahkan)
                                <div class="mt-3 rounded-md bg-green-100 px-3 py-2 text-sm font-semibold text-green-800">
                                    Sudah diserahkan ke pasien
                                </div>
                            @else
                                <div class="mt-3 rounded-md bg-amber-100 px-3 py-2 text-sm font-semibold text-amber-900">
                                    Cetak atau serahkan nomor ini ke pasien sebelum memanggil nomor berikutnya.
                                </div>
                            @endif

                            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                                <a
                                    href="{{ route('antrean.tiket', $nomorBaru) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex w-full items-center justify-center rounded-md bg-white px-4 py-2 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50"
                                >
                                    Cetak Tiket
                                </a>

                                @if (! $nomorBaruDiserahkan)
                                    <button
                                        type="button"
                                        wire:click="tandaiDiserahkan"
                                        class="inline-flex w-full items-center justify-center rounded-md bg-green-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-green-400"
                                    >
                                        Sudah Diserahkan
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif

                    <x-primary-button
                        type="button"
                        wire:click="terbitkan"
                        wire:loading.attr="disabled"
                        wire:target="terbitkan"
                        wire:confirm="Terbitkan nomor baru?"
                        class="w-full justify-center py-3 text-lg"
                    >
                        Terbitkan Nomor
                    </x-primary-button>
                </div>
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Sedang Dipanggil</h3>

                    @forelse ($sedangDipanggil as $antrean)
                        <div class="rounded-lg bg-indigo-700 text-white p-6 text-center space-y-3 {{ ! $loop->last ? 'mb-4' : '' }}">
                            <p class="text-sm uppercase tracking-widest text-indigo-200">Nomor</p>
                            <p class="text-6xl font-black leading-none">{{ $antrean->nomorTampil() }}</p>
                            <p class="text-sm text-indigo-200">Panggilan ke-{{ $antrean->jumlah_panggil }}</p>

                            <div class="flex flex-wrap justify-center gap-2 pt-2">
                                <button
                                    wire:click="panggilUlang({{ $antrean->id }})"
                                    class="rounded-md bg-white/10 px-4 py-2 font-semibold hover:bg-white/20"
                                >
                                    Panggil Ulang
                                </button>
                                <button
                                    wire:click="lewati({{ $antrean->id }})"
                                    class="rounded-md bg-amber-500 px-4 py-2 font-semibold hover:bg-amber-400"
                                >
                                    Lewati
                                </button>
                                <button
                                    wire:click="selesaikan({{ $antrean->id }})"
                                    class="rounded-md bg-green-500 px-4 py-2 font-semibold hover:bg-green-400"
                                >
                                    Selesai
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="text-gray-500">Belum ada nomor yang dipanggil.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Antrean Loket Berikutnya</h3>

                    @if ($berikutnya && $sedangDipanggil->isEmpty())
                        <div class="text-center space-y-4">
                            <p class="text-sm text-gray-500">Nomor berikutnya</p>
                            <p class="text-6xl font-black text-gray-900">{{ $berikutnya->nomorTampil() }}</p>
                            <x-primary-button
                                type="button"
                                wire:click="panggilBerikutnya"
                                wire:loading.attr="disabled"
                                class="w-full justify-center py-4 text-lg"
                            >
                                Panggil Nomor Berikutnya
                            </x-primary-button>
                        </div>
                    @else
                        @if ($sedangDipanggil->isNotEmpty())
                            <p class="text-sm text-amber-600">Selesaikan nomor yang sedang dipanggil dulu.</p>
                        @else
                            <p class="text-gray-500">Tidak ada antrean menunggu.</p>
                        @endif
                        <x-primary-button type="button" disabled class="w-full justify-center py-4 text-lg mt-4">
                            Panggil Nomor Berikutnya
                        </x-primary-button>
                    @endif
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Nomor Dilewati Hari Ini</h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-gray-500">
                                <th class="py-2 pr-4">Nomor</th>
                                <th class="py-2 pr-4">Panggilan</th>
                                <th class="py-2 pr-4">Waktu</th>
                                <th class="py-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($dilewati as $antrean)
                                <tr class="border-b border-gray-100">
                                    <td class="py-2 pr-4 font-medium text-gray-900">{{ $antrean->nomorTampil() }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->jumlah_panggil }}x</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->waktu_dipanggil?->format('H:i') ?? '-' }}</td>
                                    <td class="py-2">
                                        <button
                                            wire:click="kembalikan({{ $antrean->id }})"
                                            class="text-indigo-600 hover:underline"
                                        >
                                            Kembalikan
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 text-center text-gray-500">Tidak ada nomor dilewati.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Monitoring Antrean Hari Ini</h3>
                <p class="text-sm text-gray-500 mb-4">Hanya pantauan. Tidak ada tindakan lintas loket.</p>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-gray-500">
                                <th class="py-2 pr-4">Nomor</th>
                                <th class="py-2 pr-4">Loket Penerbit</th>
                                <th class="py-2 pr-4">Loket Pemanggil</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2 pr-4">Waktu</th>
                                <th class="py-2">Tiket</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($monitoring as $antrean)
                                <tr class="border-b border-gray-100">
                                    <td class="py-2 pr-4 font-medium text-gray-900">{{ $antrean->nomorTampil() }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->penerbit?->nama ?? '—' }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->loket?->nama ?? '—' }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->status->value }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->waktu_antri?->format('H:i') ?? '-' }}</td>
                                    <td class="py-2">
                                        @if ($antrean->diterbitkan_oleh_loket_id === $loket->id)
                                            <a
                                                href="{{ route('antrean.tiket', $antrean) }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="font-semibold text-indigo-600 hover:underline"
                                            >
                                                Cetak Tiket
                                            </a>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-4 text-center text-gray-500">Belum ada antrean hari ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
