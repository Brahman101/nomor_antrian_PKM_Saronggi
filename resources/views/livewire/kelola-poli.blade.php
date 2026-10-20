<?php

use App\Models\Poli;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public ?Poli $poliSedangDiedit = null;

    public string $kode = '';

    public string $nama = '';

    public bool $aktif = true;

    public function rules(): array
    {
        return [
            'kode' => [
                'required',
                'string',
                'max:10',
                Rule::unique('poli', 'kode')->ignore($this->poliSedangDiedit?->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'aktif' => ['boolean'],
        ];
    }

    public function with(): array
    {
        return [
            'daftarPoli' => Poli::query()->orderBy('kode')->get(),
        ];
    }

    public function simpan(): void
    {
        $data = $this->validate();

        if ($this->poliSedangDiedit !== null) {
            $this->poliSedangDiedit->update($data);
        } else {
            Poli::create($data);
        }

        $this->reset('kode', 'nama', 'aktif', 'poliSedangDiedit');
        $this->aktif = true;
        session()->flash('sukses', 'Data poli tersimpan.');
    }

    public function edit(int $id): void
    {
        $poli = Poli::findOrFail($id);

        $this->poliSedangDiedit = $poli;
        $this->kode = $poli->kode;
        $this->nama = $poli->nama;
        $this->aktif = $poli->aktif;
    }

    public function batal(): void
    {
        $this->reset('kode', 'nama', 'aktif', 'poliSedangDiedit');
        $this->aktif = true;
        $this->resetValidation();
    }

    public function toggleAktif(int $id): void
    {
        $poli = Poli::findOrFail($id);
        $poli->update(['aktif' => ! $poli->aktif]);
    }
}; ?>

<div class="py-12">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('sukses'))
            <div class="bg-green-100 text-green-800 p-4 rounded-lg">{{ session('sukses') }}</div>
        @endif

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    {{ $poliSedangDiedit ? 'Ubah Poli' : 'Tambah Poli' }}
                </h3>

                <form wire:submit="simpan" class="space-y-4">
                    <div>
                        <x-input-label for="kode" value="Kode" />
                        <x-text-input id="kode" type="text" class="mt-1 block w-full" wire:model="kode" />
                        <x-input-error :messages="$errors->get('kode')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="nama" value="Nama" />
                        <x-text-input id="nama" type="text" class="mt-1 block w-full" wire:model="nama" />
                        <x-input-error :messages="$errors->get('nama')" class="mt-2" />
                    </div>

                    <label class="flex items-center gap-2">
                        <input type="checkbox" wire:model="aktif" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <span class="text-sm text-gray-700">Aktif</span>
                    </label>

                    <div class="flex gap-3">
                        <x-primary-button type="submit">Simpan</x-primary-button>
                        @if ($poliSedangDiedit)
                            <x-secondary-button type="button" wire:click="batal">Batal</x-secondary-button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Daftar Poli</h3>

                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-500">
                            <th class="py-2 pr-4">Kode</th>
                            <th class="py-2 pr-4">Nama</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftarPoli as $poli)
                            <tr class="border-b border-gray-100">
                                <td class="py-2 pr-4 font-medium text-gray-900">{{ $poli->kode }}</td>
                                <td class="py-2 pr-4 text-gray-900">{{ $poli->nama }}</td>
                                <td class="py-2 pr-4">
                                    <span class="px-2 py-1 rounded text-xs {{ $poli->aktif ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                                        {{ $poli->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-2 space-x-2">
                                    <button wire:click="edit({{ $poli->id }})" class="text-indigo-600 hover:underline">Ubah</button>
                                    <button wire:click="toggleAktif({{ $poli->id }})" class="text-gray-600 hover:underline">
                                        {{ $poli->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-4 text-center text-gray-500">Belum ada poli.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
