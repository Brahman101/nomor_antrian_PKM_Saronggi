<?php

namespace App\Services;

use App\Enums\JenisAntrean;
use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Pengaturan;
use App\Models\Poli;
use Illuminate\Support\Facades\DB;

class AntreanService
{
    public function terbitkanNomor(Poli $poli, JenisAntrean $jenis): Antrean
    {
        return DB::transaction(function () use ($poli, $jenis) {
            Poli::query()->whereKey($poli->id)->lockForUpdate()->first();

            $tanggal = now()->toDateString();

            $nomorUrut = (int) Antrean::query()
                ->where('poli_id', $poli->id)
                ->where('jenis', $jenis)
                ->whereDate('tanggal', $tanggal)
                ->max('nomor_urut') + 1;

            return Antrean::create([
                'poli_id' => $poli->id,
                'jenis' => $jenis,
                'tanggal' => $tanggal,
                'nomor_urut' => $nomorUrut,
                'kode' => $this->susunKode($poli, $jenis, $nomorUrut),
                'status' => StatusAntrean::Menunggu,
                'waktu_antri' => now(),
                'waktu_diambil' => now(),
            ]);
        });
    }

    public function nomorBerikutnya(Poli $poli): ?Antrean
    {
        return $this->antreanMenungguPalingAwal($poli, JenisAntrean::MJKN)
            ?? $this->antreanMenungguPalingAwal($poli, JenisAntrean::NonMjkn);
    }

    public function melanggarPrioritas(Antrean $antrean): bool
    {
        if ($antrean->status !== StatusAntrean::Menunggu) {
            return false;
        }

        return $this->nomorBerikutnya($antrean->poli)?->id !== $antrean->id;
    }

    public function sedangDipanggil(): ?Antrean
    {
        return Antrean::query()
            ->with('poli')
            ->whereDate('tanggal', now()->toDateString())
            ->where('status', StatusAntrean::Dipanggil)
            ->orderByDesc('waktu_dipanggil')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Nomor berikutnya untuk tiap poli aktif, sesuai BR-1.
     *
     * @return \Illuminate\Support\Collection<int, array{poli: Poli, antrean: ?Antrean}>
     */
    public function berikutnyaPerPoli(): \Illuminate\Support\Collection
    {
        return Poli::query()
            ->where('aktif', true)
            ->orderBy('kode')
            ->get()
            ->map(fn (Poli $poli) => [
                'poli' => $poli,
                'antrean' => $this->nomorBerikutnya($poli),
            ]);
    }

    public function kembalikanKeAntrean(Antrean $antrean): Antrean
    {
        $antrean->update([
            'status' => StatusAntrean::Menunggu,
            'waktu_antri' => now(),
        ]);

        return $antrean->refresh();
    }

    public function panggil(Antrean $antrean): Antrean
    {
        $antrean->update([
            'status' => StatusAntrean::Dipanggil,
            'jumlah_panggil' => $antrean->jumlah_panggil + 1,
            'waktu_dipanggil' => now(),
        ]);

        return $antrean->refresh();
    }

    public function panggilUlang(Antrean $antrean): Antrean
    {
        $batas = (int) Pengaturan::nilai('batas_panggil_ulang', (string) config('antrean.batas_panggil_ulang'));
        $jumlah = $antrean->jumlah_panggil + 1;

        $antrean->update([
            'status' => $jumlah > $batas ? StatusAntrean::Dilewati : StatusAntrean::Dipanggil,
            'jumlah_panggil' => $jumlah,
            'waktu_dipanggil' => now(),
        ]);

        return $antrean->refresh();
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

    private function antreanMenungguPalingAwal(Poli $poli, JenisAntrean $jenis): ?Antrean
    {
        return Antrean::query()
            ->where('poli_id', $poli->id)
            ->where('jenis', $jenis)
            ->where('status', StatusAntrean::Menunggu)
            ->whereDate('tanggal', now()->toDateString())
            ->orderBy('waktu_antri')
            ->orderBy('id')
            ->first();
    }

    private function susunKode(Poli $poli, JenisAntrean $jenis, int $nomorUrut): string
    {
        $format = Pengaturan::nilai('format_kode', config('antrean.format_kode'));

        $hasil = strtr($format, [
            '{poli}' => $poli->kode,
            '{jenis}' => $jenis === JenisAntrean::MJKN ? 'J' : 'N',
        ]);

        return preg_replace_callback('/\{urut:(\d+)\}/', function (array $cocok) use ($nomorUrut): string {
            return str_pad((string) $nomorUrut, (int) $cocok[1], '0', STR_PAD_LEFT);
        }, $hasil);
    }
}
