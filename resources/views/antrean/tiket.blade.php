@php
    $waktuTerbit = $antrean->waktu_diambil ?? $antrean->waktu_antri;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Tiket Antrean {{ $antrean->nomorTampil() }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 16px;
            background: #f3f4f6;
            color: #111827;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .tiket {
            width: 280px;
            max-width: 100%;
            padding: 24px 20px;
            border: 1px dashed #6b7280;
            border-radius: 12px;
            background: #ffffff;
            box-shadow: 0 12px 30px rgba(17, 24, 39, 0.12);
            text-align: center;
        }

        .instansi {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: 0.04em;
        }

        .layanan {
            margin: 4px 0 0;
            font-size: 12px;
            font-weight: 600;
            color: #4b5563;
        }

        .label-nomor {
            margin: 22px 0 0;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: #4b5563;
        }

        .nomor {
            margin: 4px 0 0;
            font-size: 76px;
            line-height: 1;
            font-weight: 900;
            letter-spacing: 0.06em;
            color: #4338ca;
        }

        .garis {
            margin: 20px 0;
            border: 0;
            border-top: 1px dashed #9ca3af;
        }

        .baris {
            margin: 8px 0;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 12px;
            text-align: left;
        }

        .baris span {
            color: #6b7280;
        }

        .baris strong {
            font-weight: 700;
            text-align: right;
        }

        .petunjuk {
            margin: 18px 0 0;
            font-size: 13px;
            line-height: 1.45;
            font-weight: 700;
        }

        .petunjuk-kecil {
            margin: 6px 0 0;
            font-size: 11px;
            line-height: 1.4;
            color: #6b7280;
        }

        .aksi {
            display: flex;
            gap: 8px;
        }

        .aksi button {
            border: 0;
            border-radius: 8px;
            padding: 10px 16px;
            background: #4338ca;
            color: #ffffff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        .aksi button.kembali {
            background: #ffffff;
            color: #374151;
            box-shadow: inset 0 0 0 1px #d1d5db;
        }

        @page {
            size: 80mm auto;
            margin: 4mm;
        }

        @media print {
            body {
                min-height: auto;
                padding: 0;
                display: block;
                background: #ffffff;
            }

            .tiket {
                width: 100%;
                max-width: none;
                padding: 0;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }

            .aksi {
                display: none;
            }
        }
    </style>
</head>
<body>
    <main class="tiket" role="document" aria-label="Tiket antrean {{ $antrean->nomorTampil() }}">
        <p class="instansi">Puskesmas Saronggi</p>
        <p class="layanan">Loket Pendaftaran</p>

        <p class="label-nomor">Nomor Antrean</p>
        <p class="nomor">{{ $antrean->nomorTampil() }}</p>

        <hr class="garis">

        <p class="baris">
            <span>Loket</span>
            <strong>{{ $antrean->penerbit?->nama ?? '—' }}</strong>
        </p>
        <p class="baris">
            <span>Terbit</span>
            <strong>{{ $waktuTerbit?->format('d/m/Y H:i') ?? '—' }}</strong>
        </p>

        <p class="petunjuk">Tunggu panggilan di layar ruang tunggu.</p>
        <p class="petunjuk-kecil">Simpan tiket ini sampai nomor dipanggil.</p>
    </main>

    <div class="aksi">
        <button type="button" onclick="window.print()">Cetak Lagi</button>
        <button type="button" class="kembali" onclick="window.close()">Tutup</button>
    </div>

    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
</body>
</html>
