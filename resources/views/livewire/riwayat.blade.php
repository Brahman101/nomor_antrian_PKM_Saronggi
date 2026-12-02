<?php

use App\Services\RiwayatAntrean;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public function with(): array
    {
        return [
            'riwayat' => app(RiwayatAntrean::class)->query()->paginate(25),
        ];
    }
}; ?>

<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Riwayat Antrean</h3>
                        <p class="text-sm text-gray-500 mt-1">Semua nomor yang pernah diterbitkan.</p>
                    </div>

                    <a
                        href="{{ route('riwayat.ekspor') }}"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                    >
                        Ekspor CSV
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead>
                            <tr class="border-b border-gray-200 text-gray-500">
                                <th class="py-2 pr-4">Tanggal</th>
                                <th class="py-2 pr-4">Nomor</th>
                                <th class="py-2 pr-4">Loket</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2 pr-4">Waktu Ambil</th>
                                <th class="py-2 pr-4">Waktu Dipanggil</th>
                                <th class="py-2 pr-4">Waktu Selesai</th>
                                <th class="py-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayat as $antrean)
                                <tr class="border-b border-gray-100">
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->tanggal->format('d/m/Y') }}</td>
                                    <td class="py-2 pr-4 font-semibold text-gray-900">{{ $antrean->nomorTampil() }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->loket?->nama ?? '-' }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ ucfirst($antrean->status->value) }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->waktu_diambil?->format('H:i:s') ?? '-' }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->waktu_dipanggil?->format('H:i:s') ?? '-' }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $antrean->waktu_selesai?->format('H:i:s') ?? '-' }}</td>
                                    <td class="py-2">
                                        <a
                                            href="{{ route('antrean.tiket', $antrean) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="font-semibold text-indigo-600 hover:underline"
                                        >
                                            Cetak Tiket
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-4 text-center text-gray-500">Belum ada riwayat antrean.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($riwayat->hasPages())
                    <div class="mt-4">
                        {{ $riwayat->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
