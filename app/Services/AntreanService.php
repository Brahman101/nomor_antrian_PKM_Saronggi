<?php

namespace App\Services;

use App\Enums\JenisPanggilan;
use App\Enums\StatusAntrean;
use App\Exceptions\NomorMasihDipanggil;
use App\Models\Antrean;
use App\Models\Loket;
use App\Models\Panggilan;
use App\Models\Pengaturan;
use App\Models\PenomoranHarian;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AntreanService
{
    public function terbitkanNomor(?Loket $penerbit = null): Antrean
    {
        return DB::transaction(function () use ($penerbit): Antrean {
            $tanggal = now()->toDateString();

            PenomoranHarian::query()->firstOrCreate(
                ['tanggal' => $tanggal],
                ['nomor_terakhir' => 0],
            );

            $penomoran = PenomoranHarian::query()
                ->where('tanggal', $tanggal)
                ->lockForUpdate()
                ->firstOrFail();

            $nomorUrut = $penomoran->nomor_terakhir + 1;

            $penomoran->update(['nomor_terakhir' => $nomorUrut]);

            return Antrean::create([
                'loket_id' => null,
                'diterbitkan_oleh_loket_id' => $penerbit?->id,
                'tanggal' => $tanggal,
                'nomor_urut' => $nomorUrut,
                'status' => StatusAntrean::Menunggu,
                'waktu_antri' => now(),
                'waktu_diambil' => now(),
            ]);
        });
    }

    public function nomorBerikutnya(Loket $loket): ?Antrean
    {
        return Antrean::query()
            ->where('diterbitkan_oleh_loket_id', $loket->id)
            ->where('status', StatusAntrean::Menunggu)
            ->whereDate('tanggal', now()->toDateString())
            ->orderBy('nomor_urut')
            ->orderBy('id')
            ->first();
    }

    public function panggilBerikutnya(Loket $loket): ?Antrean
    {
        return DB::transaction(function () use ($loket): ?Antrean {
            $ini = $this->panggilanAktifTerkunci($loket);

            if ($ini !== null) {
                throw new NomorMasihDipanggil($ini);
            }

            $antrean = Antrean::query()
                ->where('diterbitkan_oleh_loket_id', $loket->id)
                ->where('status', StatusAntrean::Menunggu)
                ->whereDate('tanggal', now()->toDateString())
                ->orderBy('nomor_urut')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($antrean === null) {
                return null;
            }

            return $this->panggil($antrean, $loket);
        });
    }

    public function panggil(Antrean $antrean, Loket $loket): Antrean
    {
        return DB::transaction(function () use ($antrean, $loket): Antrean {
            $ini = $this->panggilanAktifTerkunci($loket);

            if ($ini !== null && ! $ini->is($antrean)) {
                throw new NomorMasihDipanggil($ini);
            }

            $antrean = Antrean::query()
                ->whereKey($antrean->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $waktu = now();

            $antrean->update([
                'loket_id' => $loket->id,
                'status' => StatusAntrean::Dipanggil,
                'jumlah_panggil' => $antrean->jumlah_panggil + 1,
                'waktu_dipanggil' => $waktu,
            ]);

            $this->catatPanggilan($antrean->refresh(), JenisPanggilan::Panggil, $waktu);

            return $antrean;
        });
    }

    public function panggilUlang(Antrean $antrean): Antrean
    {
        return DB::transaction(function () use ($antrean): Antrean {
            $antrean = Antrean::query()
                ->whereKey($antrean->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $jumlah = $antrean->jumlah_panggil + 1;
            $status = $jumlah > $this->batasPanggilUlang()
                ? StatusAntrean::Dilewati
                : StatusAntrean::Dipanggil;
            $waktu = now();

            $antrean->update([
                'status' => $status,
                'jumlah_panggil' => $jumlah,
                'waktu_dipanggil' => $waktu,
            ]);

            $antrean->refresh();

            if ($status === StatusAntrean::Dipanggil) {
                $this->catatPanggilan($antrean, JenisPanggilan::PanggilUlang, $waktu);
            }

            return $antrean;
        });
    }

    public function selesaikan(Antrean $antrean): Antrean
    {
        $antrean->update([
            'status' => StatusAntrean::Selesai,
            'waktu_selesai' => now(),
        ]);

        return $antrean->refresh();
    }

    public function lewati(Antrean $antrean): Antrean
    {
        $antrean->update([
            'status' => StatusAntrean::Dilewati,
        ]);

        return $antrean->refresh();
    }

    public function kembalikanKeAntrean(Antrean $antrean): Antrean
    {
        $antrean->update([
            'status' => StatusAntrean::Menunggu,
            'loket_id' => null,
            'waktu_antri' => now(),
        ]);

        return $antrean->refresh();
    }

    public function sedangDipanggil(): ?Antrean
    {
        return Antrean::query()
            ->with('loket')
            ->whereDate('tanggal', now()->toDateString())
            ->where('status', StatusAntrean::Dipanggil)
            ->orderByDesc('waktu_dipanggil')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Panggilan terakhir tiap loket aktif.
     *
     * @return Collection<int, array{loket: Loket, antrean: ?Antrean}>
     */
    public function sedangDipanggilPerLoket(): Collection
    {
        return Loket::query()
            ->where('aktif', true)
            ->orderBy('kode')
            ->get()
            ->map(fn (Loket $loket) => [
                'loket' => $loket,
                'antrean' => Antrean::query()
                    ->where('loket_id', $loket->id)
                    ->whereDate('tanggal', now()->toDateString())
                    ->where('status', StatusAntrean::Dipanggil)
                    ->orderByDesc('waktu_dipanggil')
                    ->orderByDesc('id')
                    ->first(),
            ]);
    }

    public function jumlahMenunggu(Loket $loket): int
    {
        return Antrean::query()
            ->where('diterbitkan_oleh_loket_id', $loket->id)
            ->where('status', StatusAntrean::Menunggu)
            ->whereDate('tanggal', now()->toDateString())
            ->count();
    }

    /**
     * @return Collection<int, array{loket: Loket, antrean: ?Antrean}>
     */
    public function nomorMenungguPerLoket(): Collection
    {
        return Loket::query()
            ->where('aktif', true)
            ->orderBy('kode')
            ->get()
            ->map(fn (Loket $loket) => [
                'loket' => $loket,
                'antrean' => Antrean::query()
                    ->where('diterbitkan_oleh_loket_id', $loket->id)
                    ->where('status', StatusAntrean::Menunggu)
                    ->whereDate('tanggal', now()->toDateString())
                    ->orderBy('nomor_urut')
                    ->orderBy('id')
                    ->first(),
            ]);
    }

    /**
     * @return Collection<int, Antrean>
     */
    public function monitoringHariIni(): Collection
    {
        return Antrean::query()
            ->with(['penerbit', 'loket'])
            ->whereDate('tanggal', now()->toDateString())
            ->orderBy('nomor_urut')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, Antrean>
     */
    public function dipanggilHariIni(Loket $loket): Collection
    {
        return Antrean::query()
            ->where('loket_id', $loket->id)
            ->whereDate('tanggal', now()->toDateString())
            ->where('status', StatusAntrean::Dipanggil)
            ->orderByDesc('waktu_dipanggil')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return Collection<int, Antrean>
     */
    public function dilewatiHariIni(Loket $loket): Collection
    {
        return Antrean::query()
            ->where('loket_id', $loket->id)
            ->whereDate('tanggal', now()->toDateString())
            ->where('status', StatusAntrean::Dilewati)
            ->orderBy('nomor_urut')
            ->orderBy('id')
            ->get();
    }

    public function idPanggilanTerakhir(): int
    {
        return (int) Panggilan::query()->max('id');
    }

    /**
     * @return Collection<int, Panggilan>
     */
    public function panggilanSetelah(int $id): Collection
    {
        return Panggilan::query()
            ->with('loket')
            ->where('id', '>', $id)
            ->orderBy('id')
            ->get();
    }

    private function panggilanAktifTerkunci(Loket $loket): ?Antrean
    {
        return Antrean::query()
            ->where('diterbitkan_oleh_loket_id', $loket->id)
            ->where('status', StatusAntrean::Dipanggil)
            ->whereDate('tanggal', now()->toDateString())
            ->orderBy('id')
            ->lockForUpdate()
            ->first();
    }

    private function catatPanggilan(Antrean $antrean, JenisPanggilan $jenis, \DateTimeInterface $waktu): void
    {
        Panggilan::create([
            'antrean_id' => $antrean->id,
            'loket_id' => $antrean->loket_id,
            'nomor_urut' => $antrean->nomor_urut,
            'jumlah_panggil' => $antrean->jumlah_panggil,
            'jenis' => $jenis,
            'waktu' => $waktu,
        ]);
    }

    private function batasPanggilUlang(): int
    {
        return (int) Pengaturan::nilai(
            'batas_panggil_ulang',
            (string) config('antrean.batas_panggil_ulang'),
        );
    }
}
