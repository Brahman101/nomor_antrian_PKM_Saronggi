const KUNCI_AKTIF = 'antrean-suara-aktif';
const BATAS_ANTREAN = 20;

const DAFTAR_KLIP = [
    'angka/0.mp3',
    'angka/1.mp3',
    'angka/2.mp3',
    'angka/3.mp3',
    'angka/4.mp3',
    'angka/5.mp3',
    'angka/6.mp3',
    'angka/7.mp3',
    'angka/8.mp3',
    'angka/9.mp3',
    'frasa/nomor-antrean.mp3',
    'frasa/silahkan-menuju.mp3',
    'kata/loket.mp3',
];

let terpasang = false;

function jeda(milidetik) {
    return new Promise((resolve) => setTimeout(resolve, milidetik));
}

export function pasangSuaraAntrean() {
    if (terpasang) {
        return;
    }

    const root = document.querySelector('[data-suara-base]');
    const tombol = document.getElementById('tombol-suara');
    const petunjuk = document.getElementById('petunjuk-suara');

    if (root === null || tombol === null) {
        return;
    }

    terpasang = true;

    const base = root.dataset.suaraBase.replace(/\/$/, '');
    const jedaKlipMs = Number(root.dataset.jedaKlipMs) || 40;
    const jedaAngkaMs = Number(root.dataset.jedaAngkaMs) || 0;
    const jedaPanggilanMs = Number(root.dataset.jedaPanggilanMs) || 700;
    const cache = new Map();
    const antrean = [];
    let aktif = localStorage.getItem(KUNCI_AKTIF) === '1';
    let sedangMemutar = false;
    let audioAktif = null;
    let selesaikanKlip = null;

    const ambilAudio = (url) => {
        let audio = cache.get(url);

        if (audio === undefined) {
            audio = new Audio();
            audio.preload = 'auto';
            audio.src = url;
            cache.set(url, audio);
        }

        return audio;
    };

    DAFTAR_KLIP.forEach((path) => {
        ambilAudio(`${base}/${path}`);
    });

    const perbaruiTombol = () => {
        tombol.textContent = aktif ? 'Matikan Suara' : 'Aktifkan Suara';
        tombol.setAttribute('aria-pressed', aktif ? 'true' : 'false');

        if (petunjuk !== null) {
            petunjuk.textContent = aktif
                ? 'Suara aktif. Klik untuk mematikan.'
                : 'Klik sekali untuk mengaktifkan suara.';
        }
    };

    const mainkanKlip = async (url) => {
        const audio = ambilAudio(url);

        audioAktif = audio;
        selesaikanKlip = null;
        audio.currentTime = 0;

        try {
            await audio.play();
        } catch (error) {
            if (audioAktif === audio) {
                audioAktif = null;
            }

            selesaikanKlip = null;

            if (error.name === 'NotAllowedError') {
                return 'tertahan';
            }

            console.error('[SuaraAntrean] Gagal memutar klip.', url, error);

            return 'gagal';
        }

        if (!aktif) {
            audio.pause();

            if (audioAktif === audio) {
                audioAktif = null;
            }

            return 'dijeda';
        }

        return new Promise((resolve) => {
            let selesai = false;

            const beres = (hasil) => {
                if (selesai) {
                    return;
                }

                selesai = true;
                audio.removeEventListener('ended', saatSelesai);
                audio.removeEventListener('error', saatGagal);
                clearTimeout(batasWaktu);

                if (selesaikanKlip === beres) {
                    selesaikanKlip = null;
                }

                if (audioAktif === audio) {
                    audioAktif = null;
                }

                resolve(hasil);
            };

            const saatSelesai = () => beres('ok');
            const saatGagal = () => {
                console.error('[SuaraAntrean] Berkas audio gagal diputar.', url);
                beres('gagal');
            };
            const batasWaktu = setTimeout(() => beres('gagal'), 15000);

            selesaikanKlip = beres;

            audio.addEventListener('ended', saatSelesai);
            audio.addEventListener('error', saatGagal);
        });
    };

    const nonaktifkan = () => {
        aktif = false;
        localStorage.setItem(KUNCI_AKTIF, '0');
        perbaruiTombol();

        if (audioAktif !== null) {
            audioAktif.pause();
        }

        if (selesaikanKlip !== null) {
            selesaikanKlip('dijeda');
        }
    };

    const prosesAntrean = async () => {
        if (sedangMemutar || !aktif) {
            return;
        }

        sedangMemutar = true;

        while (aktif && antrean.length > 0) {
            const naskah = antrean[0];
            let tertahan = false;

            for (let i = 0; i < naskah.length; i++) {
                if (!aktif) {
                    tertahan = true;
                    break;
                }

                const hasil = await mainkanKlip(naskah[i]);

                if (hasil === 'tertahan') {
                    nonaktifkan();
                    tertahan = true;
                    break;
                }

                if (hasil === 'dijeda') {
                    tertahan = true;
                    break;
                }

                if (i < naskah.length - 1) {
                    const jedaBerikutnya = naskah[i].includes('/angka/') && naskah[i + 1].includes('/angka/')
                        ? jedaAngkaMs
                        : jedaKlipMs;

                    if (jedaBerikutnya > 0) {
                        await jeda(jedaBerikutnya);
                    }
                }
            }

            if (tertahan) {
                break;
            }

            antrean.shift();

            if (antrean.length > 0) {
                await jeda(jedaPanggilanMs);
            }
        }

        sedangMemutar = false;
    };

    const aktifkan = () => {
        aktif = true;
        localStorage.setItem(KUNCI_AKTIF, '1');
        perbaruiTombol();
        prosesAntrean();
    };

    const tambahNaskah = (naskah) => {
        if (!Array.isArray(naskah) || naskah.length === 0) {
            return;
        }

        antrean.push(naskah);

        if (antrean.length > BATAS_ANTREAN) {
            antrean.splice(0, antrean.length - BATAS_ANTREAN);
        }
    };

    tombol.addEventListener('click', () => {
        if (aktif) {
            nonaktifkan();
        } else {
            aktifkan();
        }
    });

    window.addEventListener('panggilan-baru', (event) => {
        const daftarNaskah = event.detail?.[0];

        if (!Array.isArray(daftarNaskah)) {
            return;
        }

        daftarNaskah.forEach(tambahNaskah);

        if (aktif) {
            prosesAntrean();
        }
    });

    perbaruiTombol();
}
