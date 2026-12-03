<?php

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] class extends Component
{
    use WithFileUploads;

    public $poster = null;

    public function with(): array
    {
        $path = Pengaturan::posterDisplay();

        return [
            'posterPath' => $path,
            'posterUrl' => $path !== null ? Storage::disk('public')->url($path) : null,
        ];
    }

    public function simpan(): void
    {
        $this->validate([
            'poster' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $disk = Storage::disk('public');
        $pathBaru = $this->poster->store('display', 'public');

        Pengaturan::query()->updateOrCreate(
            ['kunci' => 'display_poster_path'],
            ['nilai' => $pathBaru, 'deskripsi' => 'Path poster yang ditampilkan di layar display.'],
        );

        collect($disk->files('display'))
            ->filter(fn (string $file) => preg_match('/\.(jpe?g|png|webp)$/i', $file) === 1)
            ->reject(fn (string $file) => $file === $pathBaru)
            ->each(fn (string $file) => $disk->delete($file));

        $this->reset('poster');
        session()->flash('sukses', 'Poster display tersimpan.');
    }

    public function hapus(): void
    {
        $disk = Storage::disk('public');

        collect($disk->files('display'))
            ->filter(fn (string $file) => preg_match('/\.(jpe?g|png|webp)$/i', $file) === 1)
            ->each(fn (string $file) => $disk->delete($file));

        Pengaturan::query()->where('kunci', 'display_poster_path')->delete();
        $this->reset('poster');
        session()->flash('sukses', 'Poster display dihapus.');
    }
}; ?>

<div class="py-12">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('sukses'))
            <div class="bg-green-100 text-green-800 p-4 rounded-lg">{{ session('sukses') }}</div>
        @endif

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Poster Display</h3>
                <p class="text-sm text-gray-600 mb-6">Unggah satu gambar poster/flier untuk ditampilkan di layar display. Jika tidak ada poster, slot tidak ditampilkan.</p>

                @if ($posterUrl)
                    <div class="mb-6">
                        <p class="text-sm font-medium text-gray-700 mb-2">Poster saat ini</p>
                        <img src="{{ $posterUrl }}" alt="Poster pengumuman" class="max-h-96 w-auto rounded-lg border border-gray-200 object-contain">
                        <div class="mt-3">
                            <x-danger-button type="button" wire:click="hapus" wire:confirm="Hapus poster display?">
                                Hapus Poster
                            </x-danger-button>
                        </div>
                    </div>
                @else
                    <p class="mb-6 text-sm text-gray-500">Belum ada poster. Slot poster disembunyikan di display.</p>
                @endif

                <form wire:submit="simpan" class="space-y-4">
                    <div>
                        <x-input-label for="poster" value="Gambar Poster" />
                        <input
                            id="poster"
                            type="file"
                            wire:model="poster"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                        >
                        <p class="mt-1 text-xs text-gray-500">Format JPG, PNG, atau WebP. Maksimal 2 MB.</p>
                        <x-input-error :messages="$errors->get('poster')" class="mt-2" />
                    </div>

                    @if ($poster && str_starts_with((string) $poster->getMimeType(), 'image/'))
                        <div>
                            <p class="text-sm font-medium text-gray-700 mb-2">Pratinjau</p>
                            <img src="{{ $poster->temporaryUrl() }}" alt="Pratinjau poster" class="max-h-96 w-auto rounded-lg border border-gray-200 object-contain">
                        </div>
                    @endif

                    <div wire:loading wire:target="poster" class="text-sm text-gray-500">Mengunggah pratinjau...</div>

                    <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="simpan,poster">
                        Simpan Poster
                    </x-primary-button>
                </form>
            </div>
        </div>
    </div>
</div>
