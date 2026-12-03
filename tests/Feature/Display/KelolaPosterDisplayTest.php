<?php

namespace Tests\Feature\Display;

use App\Models\Loket;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Tests\TestCase;

class KelolaPosterDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_dapat_mengunggah_poster_display(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        Volt::test('kelola-display')
            ->set('poster', UploadedFile::fake()->image('poster.jpg', 1200, 800))
            ->call('simpan')
            ->assertHasNoErrors();

        $path = Pengaturan::nilai('display_poster_path');
        $this->assertNotSame('', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_upload_poster_baru_mengganti_dan_menghapus_file_lama(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        Volt::test('kelola-display')
            ->set('poster', UploadedFile::fake()->image('lama.jpg'))
            ->call('simpan')
            ->assertHasNoErrors();

        $lama = Pengaturan::nilai('display_poster_path');
        $fileLain = UploadedFile::fake()->image('sisa.jpg')->store('display', 'public');

        Volt::test('kelola-display')
            ->set('poster', UploadedFile::fake()->image('baru.png'))
            ->call('simpan')
            ->assertHasNoErrors();

        $baru = Pengaturan::nilai('display_poster_path');
        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertMissing($fileLain);
        Storage::disk('public')->assertExists($baru);
    }

    public function test_admin_dapat_menghapus_poster_display(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('poster.jpg')->store('display', 'public');
        $fileLain = UploadedFile::fake()->image('lama.jpg')->store('display', 'public');
        Pengaturan::create(['kunci' => 'display_poster_path', 'nilai' => $path]);
        $this->actingAs($this->admin());

        Volt::test('kelola-display')
            ->call('hapus')
            ->assertHasNoErrors();

        $this->assertSame('', Pengaturan::nilai('display_poster_path'));
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertMissing($fileLain);
    }

    public function test_poster_harus_gambar_dengan_tipe_dan_ukuran_valid(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        Volt::test('kelola-display')
            ->set('poster', UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'))
            ->call('simpan')
            ->assertHasErrors(['poster']);

        Volt::test('kelola-display')
            ->set('poster', UploadedFile::fake()->image('besar.jpg')->size(3072))
            ->call('simpan')
            ->assertHasErrors(['poster']);
    }

    public function test_tamu_dan_non_admin_tidak_dapat_mengelola_display(): void
    {
        $this->get('/kelola-display')->assertRedirect('/login');

        $petugas = User::factory()->petugas(Loket::factory()->create())->create();
        $this->actingAs($petugas);

        $this->get('/kelola-display')->assertForbidden();
    }

    public function test_display_menampilkan_poster_jika_ada(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('poster.jpg')->store('display', 'public');
        Pengaturan::create(['kunci' => 'display_poster_path', 'nilai' => $path]);

        $this->get('/display')
            ->assertOk()
            ->assertSee('Poster pengumuman', false)
            ->assertSee('storage/'.$path, false)
            ->assertSee('flex min-h-0 flex-1 items-center justify-center', false)
            ->assertSee('h-full w-auto max-w-full object-contain', false)
            ->assertSee('flex shrink-0 items-stretch justify-between gap-2 sm:gap-3', false)
            ->assertSee('w-[48%]', false)
            ->assertSeeInOrder(['Cara Mengambil Nomor', 'Poster pengumuman', 'Pasien Non-MJKN', 'Mobile JKN'])
            ->assertDontSee('h-1/2', false)
            ->assertDontSee('max-h-[36vh]', false);
    }

    public function test_display_menyembunyikan_slot_poster_jika_tidak_ada(): void
    {
        Storage::fake('public');

        $this->get('/display')
            ->assertOk()
            ->assertDontSee('Poster pengumuman', false);
    }
}
