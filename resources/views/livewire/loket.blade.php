<?php

use App\Enums\JenisAntrean;
use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Poli;
use App\Services\AntreanService;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public ?int $poli_id = null;

    public string $jenis = 'mjkn';

    public ?int $nomorTerakhirId = null;

    public function mount(): void
    {
        $this->poli_id = $this->poliAktif()->first()?->id;
    }

    public function with(): array
    {
        $service = app(AntreanService::class);
        $riwayat = Antrean::query()
            ->with('poli')
            ->whereDate('tanggal', now()->toDateString())
            ->orderByDesc('id')
            ->get();

        return [
            'daftarPoli' => $this->poliAktif()->get(),
            'riwayat' => $riwayat,
            'dilewati' => Antrean::query()
                ->with('poli')
                ->whereDate('tanggal', now()->toDateString())
                ->where('status', StatusAntrean::Dilewati)
                ->orderBy('waktu_antri')
                ->get(),
            'nomorTerakhir' => $this->nomorTerakhirId
                ? Antrean::with('poli')->find($this->nomorTerakhirId)
                : null,
            'berikutnya' => $service->berikutnyaPerPoli()
                ->keyBy(fn (array $item) => $item['poli']->id),
            'peringatan' => $riwayat
                ->filter(fn (Antrean $antrean) => $antrean->status === StatusAntrean::Menunggu)
                ->mapWithKeys(fn (Antrean $antrean) => [$antrean->id => $service->melanggarPrioritas($antrean)]),
        ];
    }

    public function terbitkan(AntreanService $service): void
    {
        $data = $this->validate([
            'poli_id' => ['required', 'exists:poli,id'],
            'jenis' => ['required', 'in:mjkn,non_mjkn'],
        ]);

        $poli = Poli::findOrFail($data['poli_id']);

        $antrean = $service->terbitkanNomor($poli, JenisAntrean::from($data['jenis']));

        $this->nomorTerakhirId = $antrean->id;
    }

    public function panggil(int $id, AntreanService $service): void
    {
        $service->panggil(Antrean::findOrFail($id));
    }

    public function panggilBerikutnya(int $poliId, AntreanService $service): void
    {
        $poli = $this->poliAktif()->findOrFail($poliId);
        $antrean = $service->nomorBerikutnya($poli);

        if (! $antrean) {
            session()->flash('galat', "Tidak ada antrean menunggu di {$poli->nama}.");

            return;
        }

        $service->panggil($antrean);
        session()->flash('sukses', "Memanggil {$antrean->kode} — {$poli->nama}.");
    }

    public function panggilUlang(int $id, AntreanService $service): void
    {
        $service->panggilUlang(Antrean::findOrFail($id));
    }

    public function selesai(int $id, AntreanService $service): void
    {
        $service->selesaikan(Antrean::findOrFail($id));
    }

    public function lewati(int $id, AntreanService $service): void
    {
        $service->lewati(Antrean::findOrFail($id));
    }

    public function kembalikan(int $id, AntreanService $service): void
    {
        $antrean = Antrean::findOrFail($id);

        if ($antrean->status === StatusAntrean::Dilewati) {
            $service->kembalikanKeAntrean($antrean);
            session()->flash('sukses', "Nomor {$antrean->kode} dikembalikan ke antrean.");
        }
    }

    private function poliAktif()
    {
        return Poli::query()->where('aktif', true)->orderBy('kode');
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

        <div class="grid gap-6 md:grid-cols-2">
            {{-- Kolom terbitkan nomor --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 space-y-5">
                    <h3 class="text-lg font-semibold text-gray-900">Terbitkan Nomor</h3>

                    @if ($daftarPoli->isEmpty())
                        <p class="text-gray-600">
                            Belum ada poli aktif. Minta admin menambahkan poli terlebih dahulu.
                        </p>
                    @else
                        <form wire:submit="terbitkan" class="space-y-5">
                            <div>
                                <x-input-label for="poli_id" value="Poli" />
                                <select id="poli_id" wire:model="poli_id"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    @foreach ($daftarPoli as $poli)
                                        <option value="{{ $poli->id }}">{{ $poli->nama }} ({{ $poli->kode }})</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('poli_id')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label value="Jenis Pasien" />
                                <div class="mt-2 grid grid-cols-2 gap-3">
                                    <button type="button" wire:click="$set('jenis', 'mjkn')"
                                        @class([
                                            'rounded-lg border-2 p-4 text-center font-semibold transition',
                                            'border-indigo-600 bg-indigo-50 text-indigo-700' => $jenis === 'mjkn',
                                            'border-gray-200 text-gray-600 hover:border-gray-300' => $jenis !== 'mjkn',
                                        ])>
                                        MJKN
                                    </button>
                                    <button type="button" wire:click="$set('jenis', 'non_mjkn')"
                                        @class([
                                            'rounded-lg border-2 p-4 text-center font-semibold transition',
                                            'border-indigo-600 bg-indigo-50 text-indigo-700' => $jenis === 'non_mjkn',
                                            'border-gray-200 text-gray-600 hover:border-gray-300' => $jenis !== 'non_mjkn',
                                        ])>
                                        Non-MJKN
                                    </button>
                                </div>
                                <x-input-error :messages="$errors->get('jenis')" class="mt-2" />
                            </div>

                            <x-primary-button type="submit" class="w-full justify-center py-4 text-lg">
                                Terbitkan Nomor
                            </x-primary-button>
                        </form>
                    @endif

                    @if ($nomorTerakhir)
                        <div class="rounded-lg bg-gray-900 text-white p-6 text-center">
                            <div class="text-sm uppercase tracking-widest text-gray-400">Nomor Anda</div>
                            <div class="text-6xl font-black my-2">{{ $nomorTerakhir->kode }}</div>
                            <div class="text-gray-300">
                                {{ $nomorTerakhir->poli->nama }}
                                &middot; {{ $nomorTerakhir->jenis === JenisAntrean::MJKN ? 'MJKN' : 'Non-MJKN' }}
                            </div>
                            <div class="text-xs text-gray-500 mt-2">
                                Diambil {{ $nomorTerakhir->waktu_diambil?->format('H:i') }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Kolom nomor dilewati --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Nomor Dilewati Hari Ini</h3>

                    <div class="h-80 overflow-y-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="sticky top-0 bg-white">
                                <tr class="border-b border-gray-200 text-gray-500">
                                    <th class="py-2 pr-4">Nomor</th>
                                    <th class="py-2 pr-4">Poli</th>
                                    <th class="py-2 pr-4">Jenis</th>
                                    <th class="py-2">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($dilewati as $antrean)
                                    <tr class="border-b border-gray-100">
                                        <td class="py-2 pr-4 font-medium text-gray-900">{{ $antrean->kode }}</td>
                                        <td class="py-2 pr-4 text-gray-700">{{ $antrean->poli->nama }}</td>
                                        <td class="py-2 pr-4 text-gray-700">
                                            {{ $antrean->jenis === JenisAntrean::MJKN ? 'MJKN' : 'Non-MJKN' }}
                                        </td>
                                        <td class="py-2">
                                            <button wire:click="kembalikan({{ $antrean->id }})"
                                                class="text-indigo-600 hover:underline">Kembalikan</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-4 text-center text-gray-500">
                                            Tidak ada nomor dilewati.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Panggil berikutnya per poli --}}
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Panggil Berikutnya per Poli</h3>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($daftarPoli as $poli)
                        @php($antrean = $berikutnya[$poli->id]['antrean'] ?? null)
                        <div class="rounded-lg border border-gray-200 p-4 flex flex-col gap-3">
                            <div class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                                {{ $poli->nama }}
                            </div>

                            @if ($antrean)
                                <div class="flex items-baseline gap-2">
                                    <span class="text-3xl font-black text-gray-900">{{ $antrean->kode }}</span>
                                    <span @class([
                                        'px-2 py-1 rounded text-xs font-semibold',
                                        'bg-green-100 text-green-800' => $antrean->jenis === JenisAntrean::MJKN,
                                        'bg-gray-200 text-gray-700' => $antrean->jenis !== JenisAntrean::MJKN,
                                    ])>{{ $antrean->jenis === JenisAntrean::MJKN ? 'MJKN' : 'Non-MJKN' }}</span>
                                </div>
                                <button wire:click="panggilBerikutnya({{ $poli->id }})"
                                    class="w-full rounded-md bg-indigo-600 px-4 py-3 text-white font-semibold hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    Panggil
                                </button>
                            @else
                                <div class="text-3xl font-black text-gray-300">&mdash;</div>
                                <div class="text-sm text-gray-500">Tidak ada antrean menunggu.</div>
                                <button disabled
                                    class="w-full rounded-md bg-gray-200 px-4 py-3 text-gray-400 font-semibold cursor-not-allowed">
                                    Panggil
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Antrean hari ini --}}
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Antrean Hari Ini</h3>
                <div class="h-96 overflow-y-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="sticky top-0 bg-white">
                            <tr class="border-b border-gray-200 text-gray-500">
                                <th class="py-2 pr-4">Nomor</th>
                                <th class="py-2 pr-4">Poli</th>
                                <th class="py-2 pr-4">Jenis</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2 pr-4">Panggil</th>
                                <th class="py-2 pr-4">Diambil</th>
                                <th class="py-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayat as $antrean)
                                <tr class="border-b border-gray-100">
                                    <td class="py-2 pr-4 font-medium text-gray-900">{{ $antrean->kode }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->poli->nama }}</td>
                                    <td class="py-2 pr-4 text-gray-700">
                                        {{ $antrean->jenis === JenisAntrean::MJKN ? 'MJKN' : 'Non-MJKN' }}
                                    </td>
                                    <td class="py-2 pr-4">
                                        <span @class([
                                            'px-2 py-1 rounded text-xs',
                                            'bg-yellow-100 text-yellow-800' => $antrean->status === StatusAntrean::Menunggu,
                                            'bg-blue-100 text-blue-800' => $antrean->status === StatusAntrean::Dipanggil,
                                            'bg-green-100 text-green-800' => $antrean->status === StatusAntrean::Selesai,
                                            'bg-gray-200 text-gray-700' => $antrean->status === StatusAntrean::Dilewati,
                                        ])>{{ $antrean->status->value }}</span>
                                    </td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->jumlah_panggil }}x</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->waktu_diambil?->format('H:i') }}</td>
                                    <td class="py-2">
                                        <div class="flex flex-wrap gap-2">
                                            @if ($antrean->status === StatusAntrean::Menunggu)
                                                <button wire:click="panggil({{ $antrean->id }})"
                                                    @if ($peringatan[$antrean->id] ?? false)
                                                        wire:confirm="Nomor berikutnya untuk {{ $antrean->poli->nama }} adalah {{ $berikutnya[$antrean->poli_id]['antrean']?->kode }}. Tetap panggil {{ $antrean->kode }} lebih dulu?"
                                                    @endif
                                                    class="text-blue-600 hover:underline">Panggil</button>
                                            @endif
                                            @if (in_array($antrean->status, [StatusAntrean::Menunggu, StatusAntrean::Dipanggil], true))
                                                <button wire:click="panggilUlang({{ $antrean->id }})"
                                                    class="text-indigo-600 hover:underline">Panggil Ulang</button>
                                                <button wire:click="lewati({{ $antrean->id }})"
                                                    class="text-amber-600 hover:underline">Lewati</button>
                                                <button wire:click="selesai({{ $antrean->id }})"
                                                    class="text-green-600 hover:underline">Selesai</button>
                                            @endif
                                            @if ($antrean->status === StatusAntrean::Dilewati)
                                                <button wire:click="kembalikan({{ $antrean->id }})"
                                                    class="text-indigo-600 hover:underline">Kembalikan</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-4 text-center text-gray-500">Belum ada nomor terbit hari ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
