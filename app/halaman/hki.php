<?php
// Pengajuan HKI (pencatatan hak cipta di DJKI).
// Dua jalur: layanan HKI saja (berbayar) dan HKI yang termasuk Paket Pustaka
// (terhubung ke pengajuan buku, tanpa biaya tambahan).

declare(strict_types=1);

const STATUS_HKI = [
	'DRAF'             => ['Draf', 'Formulir belum dikirim', 'pengaju'],
	'MENUNGGU_BAYAR'   => ['Menunggu pembayaran', 'Silakan bayar biaya layanan HKI', 'pengaju'],
	'VERIFIKASI_BAYAR' => ['Verifikasi pembayaran', 'Bukti bayar sedang dicek bagian keuangan', 'keuangan'],
	'DIPERIKSA'        => ['Berkas diperiksa', 'Admin sedang memeriksa data dan berkas Anda', 'admin'],
	'PERLU_PERBAIKAN'  => ['Perlu perbaikan', 'Ada catatan dari admin; perbaiki data atau berkas lalu kirim ulang', 'pengaju'],
	'DIAJUKAN'         => ['Diajukan ke DJKI', 'Permohonan sudah didaftarkan ke DJKI, menunggu sertifikat terbit', 'djki'],
	'SELESAI'          => ['Sertifikat terbit', 'Sertifikat hak cipta sudah bisa diunduh', ''],
	'DITOLAK'          => ['Ditolak', 'Permohonan tidak dapat diproses', ''],
];

/** Jenis ciptaan mengikuti daftar jenis & sub-jenis ciptaan pada e-Hak Cipta DJKI. Kunci disimpan di hki.jenis_ciptaan (maks. 30 huruf). */
const JENIS_CIPTAAN_KELOMPOK = [
	'Karya Tulisan' => [
		'atlas' => 'Atlas',
		'biografi' => 'Biografi',
		'booklet' => 'Booklet',
		'buku' => 'Buku',
		'buku_mewarnai' => 'Buku Mewarnai',
		'buku_panduan_petunjuk' => 'Buku Panduan/Petunjuk',
		'buku_pelajaran' => 'Buku Pelajaran',
		'buku_saku' => 'Buku Saku',
		'bunga_rampai' => 'Bunga Rampai',
		'cerita_bergambar' => 'Cerita Bergambar',
		'diklat' => 'Diklat',
		'dongeng' => 'Dongeng',
		'ebook' => 'E-book',
		'ensiklopedia' => 'Ensiklopedia',
		'jurnal' => 'Jurnal',
		'kamus' => 'Kamus',
		'karya_ilmiah' => 'Karya Ilmiah',
		'artikel' => 'Artikel',
		'disertasi' => 'Disertasi',
		'skripsi' => 'Skripsi',
		'tesis' => 'Tesis',
		'karya_tulis_lainnya' => 'Karya Tulis Lainnya',
		'komik' => 'Komik',
		'laporan_penelitian' => 'Laporan Penelitian',
		'majalah' => 'Majalah',
		'makalah' => 'Makalah',
		'modul' => 'Modul',
		'naskah_drama_pertunjukan' => 'Naskah Drama/Pertunjukan',
		'naskah_film' => 'Naskah Film',
		'naskah_karya_siaran' => 'Naskah Karya Siaran',
		'naskah_karya_sinematografi' => 'Naskah Karya Sinematografi',
		'novel' => 'Novel',
		'perwajahan_karya_tulis' => 'Perwajahan Karya Tulis',
		'proposal_penelitian' => 'Proposal Penelitian',
		'puisi' => 'Puisi',
		'resensi' => 'Resensi',
		'resume_ringkasan' => 'Resume/Ringkasan',
		'saduran' => 'Saduran',
		'sinopsis' => 'Sinopsis',
		'tafsir' => 'Tafsir',
		'terjemahan' => 'Terjemahan',
	],
	'Karya Seni' => [
		'alat_peraga' => 'Alat Peraga',
		'arsitektur' => 'Arsitektur',
		'baliho' => 'Baliho',
		'banner' => 'Banner',
		'brosur' => 'Brosur',
		'diorama' => 'Diorama',
		'flyer' => 'Flyer',
		'kaligrafi' => 'Kaligrafi',
		'karya_seni_batik' => 'Karya Seni Batik',
		'karya_seni_rupa' => 'Karya Seni Rupa',
		'kolase' => 'Kolase',
		'leaflet' => 'Leaflet',
		'motif_sasirangan' => 'Motif Sasirangan',
		'motif_tapis' => 'Motif Tapis',
		'motif_tenun_ikat' => 'Motif Tenun Ikat',
		'motif_ulos' => 'Motif Ulos',
		'pamflet' => 'Pamflet',
		'peta' => 'Peta',
		'poster' => 'Poster',
		'seni_gambar' => 'Seni Gambar',
		'seni_ilustrasi' => 'Seni Ilustrasi',
		'seni_lukis' => 'Seni Lukis',
		'seni_motif' => 'Seni Motif',
		'seni_motif_lainnya' => 'Seni Motif Lainnya',
		'seni_pahat' => 'Seni Pahat',
		'seni_patung' => 'Seni Patung',
		'seni_rupa' => 'Seni Rupa',
		'seni_songket' => 'Seni Songket',
		'seni_terapan' => 'Seni Terapan',
		'seni_umum' => 'Seni Umum',
		'sketsa' => 'Sketsa',
		'spanduk' => 'Spanduk',
		'ukiran' => 'Ukiran',
	],
	'Komposisi Musik' => [
		'aransemen' => 'Aransemen',
		'lagu_musik_dengan_teks' => 'Lagu (Musik dengan Teks)',
		'musik' => 'Musik',
		'musik_blues' => 'Musik Blues',
		'musik_country' => 'Musik Country',
		'musik_dangdut' => 'Musik Dangdut',
		'musik_elektronik' => 'Musik Elektronik',
		'musik_funk' => 'Musik Funk',
		'musik_gospel' => 'Musik Gospel',
		'musik_hip_hop_rap_rapcore' => 'Musik Hip Hop, Rap, Rapcore',
		'musik_jazz' => 'Musik Jazz',
		'musik_karawitan' => 'Musik Karawitan',
		'musik_klasik' => 'Musik Klasik',
		'musik_latin' => 'Musik Latin',
		'musik_metal' => 'Musik Metal',
		'musik_pop' => 'Musik Pop',
		'musik_rhythm_and_blues' => 'Musik Rhythm and Blues',
		'musik_rock' => 'Musik Rock',
		'musik_ska_reggae_dub' => 'Musik SKA, Reggae, Dub',
		'musik_tanpa_teks' => 'Musik Tanpa Teks',
	],
	'Karya Audio Visual' => [
		'film' => 'Film',
		'film_cerita' => 'Film Cerita',
		'film_dokumenter' => 'Film Dokumenter',
		'film_iklan' => 'Film Iklan',
		'film_kartun' => 'Film Kartun',
		'karya_rekaman_video' => 'Karya Rekaman Video',
		'karya_siaran' => 'Karya Siaran',
		'karya_siaran_media_radio' => 'Karya Siaran Media Radio',
		'siaran_televisi_film' => 'Karya Siaran Media Televisi dan Film',
		'karya_siaran_video' => 'Karya Siaran Video',
		'karya_sinematografi' => 'Karya Sinematografi',
		'kuliah' => 'Kuliah',
		'reportase' => 'Reportase',
	],
	'Karya Fotografi' => [
		'karya_fotografi' => 'Karya Fotografi',
		'potret' => 'Potret',
	],
	'Karya Drama & Koreografi' => [
		'drama_pertunjukan' => 'Drama/Pertunjukan',
		'drama_musikal' => 'Drama Musikal',
		'ketoprak' => 'Ketoprak',
		'komedi_lawak' => 'Komedi/Lawak',
		'koreografi' => 'Koreografi',
		'lenong' => 'Lenong',
		'ludruk' => 'Ludruk',
		'opera' => 'Opera',
		'pantomim' => 'Pantomim',
		'pentas_musik' => 'Pentas Musik',
		'pewayangan' => 'Pewayangan',
		'seni_akrobat' => 'Seni Akrobat',
		'seni_pertunjukan' => 'Seni Pertunjukan',
		'sirkus' => 'Sirkus',
		'sulap' => 'Sulap',
		'tari_sendratari' => 'Tari (Sendratari)',
	],
	'Karya Rekaman' => [
		'ceramah' => 'Ceramah',
		'karya_rekaman_suara_atau_bunyi' => 'Karya Rekaman Suara atau Bunyi',
		'khutbah' => 'Khutbah',
		'pidato' => 'Pidato',
	],
	'Karya Lainnya' => [
		'basis_data' => 'Basis Data',
		'kompilasi_ciptaan_data' => 'Kompilasi Ciptaan/Data',
		'permainan_video' => 'Permainan Video',
		'program_komputer' => 'Program Komputer',
	],
];

/** Pilihan lama (sebelum Des 2026), tetap dibaca untuk permohonan yang sudah ada. */
const JENIS_CIPTAAN_LAMA = [
	'panduan'      => 'Buku panduan atau petunjuk',
	'program'      => 'Program komputer atau aplikasi',
	'seni'         => 'Gambar, ilustrasi, atau seni rupa',
	'video'        => 'Video atau film',
	'foto'         => 'Fotografi',
	'poster'       => 'Poster, infografis, atau desain',
	'lainnya'      => 'Lainnya',
];

/**
 * Daftar jenis ciptaan yang berlaku: bawaan JENIS_CIPTAAN_KELOMPOK, atau versi yang sudah diatur admin
 * (pengaturan hki_jenis_ciptaan, JSON). Bentuk: ['daftar' => [jenis => [kunci => ['nama' => ..., 'tampil' => bool]]], 'arsip' => [kunci => nama]].
 * 'arsip' menyimpan nama pilihan yang sudah dihapus agar permohonan lama tetap terbaca.
 */
function jenis_ciptaan_atur(bool $segarkan = false): array
{
	static $atur = null;
	if ($atur === null || $segarkan) {
		$json = json_decode(pengaturan('hki_jenis_ciptaan'), true);
		if (is_array($json) && isset($json['daftar']) && is_array($json['daftar'])) {
			$atur = ['daftar' => $json['daftar'], 'arsip' => (array) ($json['arsip'] ?? [])];
		} else {
			$atur = ['daftar' => [], 'arsip' => []];
			foreach (JENIS_CIPTAAN_KELOMPOK as $jenis => $sub) {
				foreach ($sub as $k => $nama) {
					$atur['daftar'][$jenis][$k] = ['nama' => $nama, 'tampil' => true];
				}
			}
		}
	}
	return $atur;
}

function simpan_jenis_ciptaan(array $atur): void
{
	simpan_pengaturan('hki_jenis_ciptaan', json_encode(['daftar' => $atur['daftar'], 'arsip' => $atur['arsip']], JSON_UNESCAPED_UNICODE));
	jenis_ciptaan_atur(true);
}

/** Peta datar kunci => [jenis, sub-jenis]. Tanpa $semua hanya pilihan yang ditampilkan di formulir. */
function jenis_ciptaan_bawaan(): string
{
	$d = jenis_ciptaan_daftar();
	return isset($d['buku']) ? 'buku' : (string) (array_key_first($d) ?? 'buku');
}

function jenis_ciptaan_daftar(bool $semua = false): array
{
	$peta = [];
	foreach (jenis_ciptaan_atur()['daftar'] as $jenis => $sub) {
		foreach ($sub as $k => $d) {
			if ($semua || !empty($d['tampil'])) {
				$peta[(string) $k] = [$jenis, $d['nama']];
			}
		}
	}
	return $peta;
}

/** Nama jenis ciptaan untuk ditampilkan, mis. "Buku (Karya Tulisan)"; pilihan lama atau yang sudah dihapus tetap terbaca. */
function nama_jenis_ciptaan(?string $kunci, bool $lengkap = true): string
{
	$kunci = (string) $kunci;
	$d = jenis_ciptaan_daftar(true)[$kunci] ?? null;
	if ($d) {
		return $lengkap ? $d[1] . ' (' . $d[0] . ')' : $d[1];
	}
	return jenis_ciptaan_atur()['arsip'][$kunci] ?? JENIS_CIPTAAN_LAMA[$kunci] ?? $kunci;
}

const JENIS_BERKAS_HKI = [
	'ktp'        => ['KTP seluruh pencipta', ['pdf', 'jpg', 'jpeg', 'png'], 10],
	'ktp_orang'  => ['Foto KTP', ['jpg', 'jpeg', 'png', 'pdf'], 10],
	'npwp'       => ['Foto NPWP', ['jpg', 'jpeg', 'png', 'pdf'], 10],
	'pernyataan' => ['Surat pernyataan hak cipta', ['pdf', 'jpg', 'jpeg', 'png'], 5],
	'contoh'     => ['Contoh ciptaan', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'], 30],
	'pengalihan' => ['Surat pengalihan hak cipta', ['pdf', 'jpg', 'jpeg', 'png'], 5],
	'bukti'      => ['Bukti bayar layanan HKI', ['jpg', 'jpeg', 'png', 'pdf'], 5],
	'sertifikat' => ['Sertifikat hak cipta', ['pdf', 'jpg', 'jpeg', 'png'], 10],
];

const MAKS_PENCIPTA = 10;

/** Banyak versi surat pernyataan hak cipta (1 s.d. N pemegang) di assets/unduh/pernyataan-hki/. */
const MAKS_PEMEGANG_SURAT = 10;

/**
 * Pilihan unduh surat pernyataan hak cipta sesuai jumlah pemegang hak.
 * $awal = jumlah yang dipilih saat halaman dibuka. Di formulir, pilihan ikut
 * jumlah pencipta (selama pemohon belum memilih sendiri).
 */
function unduh_surat_pernyataan_hki(int $awal = 1): string
{
	$awal = max(1, min(MAKS_PEMEGANG_SURAT, $awal));
	$berkas = fn (int $n, string $ext) => url('/assets/unduh/pernyataan-hki/surat-pernyataan-hki-' . $n . '-pemegang.' . $ext);
	$opsi = '';
	for ($n = 1; $n <= MAKS_PEMEGANG_SURAT; $n++) {
		$opsi .= '<option value="' . $n . '"' . ($n === $awal ? ' selected' : '') . '>' . ($n === 1 ? '1 orang (tunggal)' : $n . ' orang') . '</option>';
	}
	return '<div class="pilih-surat" data-pilih-surat data-word="' . e($berkas(0, 'docx')) . '" data-pdf="' . e($berkas(0, 'pdf')) . '">'
		. '<label>Jumlah pemegang hak cipta <select data-jumlah-pemegang aria-label="Jumlah pemegang hak cipta">' . $opsi . '</select></label>'
		. '<span class="pilih-surat__unduh">' . ikon('unduh') . ' <a data-surat="docx" href="' . e($berkas($awal, 'docx')) . '" download>Word (bisa diisi)</a> · <a data-surat="pdf" href="' . e($berkas($awal, 'pdf')) . '" download>PDF (untuk dicetak)</a></span>'
		. '</div>'
		. '<script>document.querySelectorAll("[data-pilih-surat]:not([data-siap])").forEach(function(k){k.setAttribute("data-siap","1");var s=k.querySelector("[data-jumlah-pemegang]");'
		. 'k.atur=function(n){s.value=String(n);k.querySelectorAll("[data-surat]").forEach(function(a){var x=a.getAttribute("data-surat");a.href=k.getAttribute(x==="docx"?"data-word":"data-pdf").replace("hki-0-pemegang","hki-"+n+"-pemegang");});};'
		. 's.addEventListener("change",function(){k.dataset.manual="1";k.atur(s.value);});});</script>';
}
/** Kolom data pencipta/pemegang, mengikuti templat "Data Pencipta dan Pemegang Hak Karya". */
const KOLOM_PENCIPTA = [
	'nama' => 'Nama lengkap', 'nik' => 'NIK', 'email' => 'Email', 'hp' => 'Nomor HP/WhatsApp',
	'jenis_kelamin' => 'Jenis kelamin', 'npwp' => 'No. NPWP', 'kewarganegaraan' => 'Negara',
	'provinsi' => 'Provinsi', 'kabupaten' => 'Kabupaten/kota', 'kecamatan' => 'Kecamatan', 'kelurahan' => 'Kelurahan/desa',
	'alamat' => 'Alamat lengkap', 'kode_pos' => 'Kode pos',
];
/** Kolom wilayah yang wajib diisi untuk WNI. */
const KOLOM_WILAYAH = ['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'];


function harga_hki(): int
{
	return (int) pengaturan('harga_hki', '250000');
}

/** Harga khusus: penulis yang menerbitkan buku di sini dan pemegang kode harga khusus. */
function harga_hki_penulis(): int
{
	return (int) pengaturan('harga_hki_penulis', '250000');
}

const JENIS_BIAYA_HKI = [
	'umum'    => 'Harga umum',
	'penulis' => 'Harga penulis kami',
	'kode'    => 'Harga khusus (kode)',
	'pustaka' => 'Termasuk Paket Pustaka',
	'manual'  => 'Diubah admin',
];

/** Penulis kami: punya pengajuan buku yang biaya awalnya sudah diterima. */
function penulis_kami(int $uid): bool
{
	return (bool) satu("SELECT id FROM pengajuan WHERE pengguna_id = ? AND status IN ('DITINJAU', 'PERLU_REVISI', 'PROSES_ISBN', 'MENUNGGU_BAYAR_2', 'VERIFIKASI_BAYAR_2', 'LUNAS', 'SELESAI') LIMIT 1", [$uid]);
}

/**
 * Rapikan kode yang diketik pemohon: huruf besar, tanpa spasi, titik, atau
 * tanda baca lain (mis. " mhs 2026." menjadi "MHS2026"). Tanda hubung tetap.
 */
function rapikan_kode_hki(string $kode): string
{
	return substr((string) preg_replace('/[^A-Z0-9-]/', '', strtoupper($kode)), 0, 30);
}

/** Kode harga khusus yang masih aktif, atau null. */
function kode_hki_aktif(string $kode): ?array
{
	$kode = rapikan_kode_hki($kode);
	return $kode === '' ? null : satu('SELECT * FROM hki_kode WHERE kode = ? AND aktif = 1', [$kode]);
}

/** Biaya HKI otomatis untuk pemohon: [nominal, jenis]. */
function biaya_hki_untuk(int $uid, ?array $pj, string $kode = ''): array
{
	if ($pj && ($pj['paket'] ?? '') === 'pustaka') {
		return [0, 'pustaka'];
	}
	if (penulis_kami($uid)) {
		return [harga_hki_penulis(), 'penulis'];
	}
	if (kode_hki_aktif($kode)) {
		return [harga_hki_penulis(), 'kode'];
	}
	return [harga_hki(), 'umum'];
}

function pesan_kode_salah(string $kode): string
{
	return 'Kode harga khusus "' . $kode . '" tidak dikenal atau sudah tidak berlaku, jadi belum dipakai. Periksa lagi ejaannya atau tanyakan kode yang benar ke admin. Kode masih bisa dimasukkan di halaman pembayaran.';
}

/** Pemohon masih boleh memasukkan kode harga khusus (sebelum bukti bayar dikirim). */
function boleh_kode_hki(array $h): bool
{
	return $h['status'] === 'MENUNGGU_BAYAR' && ($h['bayar_status'] ?? '') !== 'menunggu'
		&& in_array($h['jenis_biaya'] ?? '', ['umum', ''], true) && (int) $h['biaya'] > harga_hki_penulis();
}

function label_biaya_hki(array $h): string
{
	if (($h['jenis_biaya'] ?? '') === 'kode') {
		return 'Harga khusus (kode ' . $h['kode_khusus'] . ')';
	}
	return JENIS_BIAYA_HKI[$h['jenis_biaya'] ?? ''] ?? ((int) $h['biaya'] ? 'Harga umum' : 'Termasuk Paket Pustaka');
}

/**
 * Selama belum dibayar dan tidak diubah admin, biaya mengikuti harga otomatis
 * terbaru (mis. buku pemohon baru saja diterima, sehingga berlaku harga penulis).
 */
function segarkan_biaya_hki(array $h): array
{
	if (!in_array($h['status'], ['DRAF', 'MENUNGGU_BAYAR'], true) || ($h['jenis_biaya'] ?? '') === 'manual') {
		return $h;
	}
	$pj = $h['pengajuan_id'] ? satu('SELECT * FROM pengajuan WHERE id = ?', [$h['pengajuan_id']]) : null;
	[$biaya, $jenis] = biaya_hki_untuk((int) $h['pengguna_id'], $pj, (string) ($h['kode_khusus'] ?? ''));
	if ($biaya === (int) $h['biaya'] && $jenis === ($h['jenis_biaya'] ?? '')) {
		return $h;
	}
	q('UPDATE hki SET biaya = ?, jenis_biaya = ? WHERE id = ?', [$biaya, $jenis, $h['id']]);
	if ($biaya !== (int) $h['biaya']) {
		$h = array_merge($h, ['biaya' => $biaya, 'jenis_biaya' => $jenis, 'biaya_lama' => $h['biaya']]);
		catat_hki((int) $h['id'], null, 'Biaya layanan HKI disesuaikan dari ' . rupiah($h['biaya_lama']) . ' menjadi ' . rupiah($biaya) . ' (' . label_biaya_hki($h) . ').', true);
	}
	$h = array_merge($h, ['biaya' => $biaya, 'jenis_biaya' => $jenis]);
	if ($biaya === 0 && $h['status'] === 'MENUNGGU_BAYAR') {
		ubah_status_hki($h, 'DIPERIKSA', 'Tidak ada biaya yang perlu dibayar.');
		$h['status'] = 'DIPERIKSA';
	}
	return $h;
}

/** Admin mengubah biaya satu permohonan sebelum dibayar. */
function ubah_biaya_hki(array $h, int $biaya, string $alasan): void
{
	if (!in_array($h['status'], ['DRAF', 'MENUNGGU_BAYAR'], true)) {
		throw new RuntimeException('Biaya hanya bisa diubah sebelum pemohon mengunggah bukti bayar.');
	}
	if ($biaya < 0 || $biaya > 100000000) {
		throw new RuntimeException('Nominal biaya tidak valid.');
	}
	if (trim($alasan) === '') {
		throw new RuntimeException('Tulis alasan perubahan biaya.');
	}
	if ($biaya === (int) $h['biaya']) {
		throw new RuntimeException('Nominal sama dengan biaya sekarang.');
	}
	$u = pengguna();
	$lama = (int) $h['biaya'];
	q("UPDATE hki SET biaya = ?, jenis_biaya = 'manual', diubah = ? WHERE id = ?", [$biaya, sekarang(), $h['id']]);
	$teks = 'Biaya layanan HKI diubah dari ' . rupiah($lama) . ' menjadi ' . rupiah($biaya) . '. Alasan: ' . $alasan;
	catat_hki((int) $h['id'], $u ? (int) $u['id'] : null, $teks, true);
	$h = array_merge($h, ['biaya' => $biaya, 'jenis_biaya' => 'manual']);
	if ($biaya === 0 && $h['status'] === 'MENUNGGU_BAYAR') {
		ubah_status_hki($h, 'DIPERIKSA', 'Biaya layanan dibebaskan. Alasan: ' . $alasan);
		return;
	}
	notif_hki($h, 'Biaya layanan HKI sekarang ' . rupiah($biaya) . '.');
	$pemilik = satu('SELECT * FROM pengguna WHERE id = ?', [$h['pengguna_id']]);
	if ($pemilik) {
		kirim_email(
			$pemilik['email'],
			'Biaya HKI "' . $h['judul'] . '" diperbarui',
			"Halo {$pemilik['nama']},\n\n$teks\n\nLihat detailnya di: " . url_absolut('/akun/hki/' . $h['id']) . "\n\nSalam,\n" . $GLOBALS['SITUS']['nama']
		);
	}
}

function label_hki(string $s): string
{
	$giliran = STATUS_HKI[$s][2] ?? '';
	$jenis = $giliran === 'pengaju' ? 'giliran' : ($s === 'SELESAI' ? 'selesai' : ($s === 'DITOLAK' ? 'tolak' : 'proses'));
	return '<span class="lencana lencana--' . $jenis . '">' . e(STATUS_HKI[$s][0] ?? $s) . '</span>';
}

function no_hki(array $h): string
{
	return 'HKI-' . str_pad((string) $h['id'], 4, '0', STR_PAD_LEFT);
}

function pencipta_hki(array $h): array
{
	$d = json_decode((string) ($h['pencipta'] ?? ''), true);
	return is_array($d) ? $d : [];
}

function pemegang_hki(array $h): array
{
	$d = json_decode((string) ($h['pemegang'] ?? ''), true);
	return is_array($d) ? $d : [];
}

/** HKI aktif (bukan ditolak) yang terhubung ke pengajuan buku. */
function hki_pengajuan(int $pengajuan_id): ?array
{
	return satu("SELECT * FROM hki WHERE pengajuan_id = ? AND status <> 'DITOLAK' ORDER BY id DESC LIMIT 1", [$pengajuan_id]);
}

function hki_milik(int $id, array $u): array
{
	$h = satu('SELECT * FROM hki WHERE id = ?', [$id]);
	if (!$h || (int) $h['pengguna_id'] !== (int) $u['id']) {
		tidak_ditemukan();
	}
	return $h;
}

function simpan_unggahan_hki(string $field, string $jenis, int $hki_id): ?int
{
	$hasil = pindahkan_unggahan($field, JENIS_BERKAS_HKI[$jenis], 'hki/' . $hki_id, $jenis);
	if (!$hasil) {
		return null;
	}
	$u = pengguna();
	q('INSERT INTO hki_berkas (hki_id, jenis, path, nama_asli, ukuran, pengunggah_id, dibuat) VALUES (?, ?, ?, ?, ?, ?, ?)',
		[$hki_id, $jenis, $hasil['path'], $hasil['nama_asli'], $hasil['ukuran'], $u ? $u['id'] : null, sekarang()]);
	return (int) db()->lastInsertId();
}

function berkas_hki(int $hki_id, string $jenis): ?array
{
	return satu('SELECT * FROM hki_berkas WHERE hki_id = ? AND jenis = ? ORDER BY id DESC LIMIT 1', [$hki_id, $jenis]);
}

function catat_hki(int $hki_id, ?int $uid, string $isi, bool $sistem = false): void
{
	q('INSERT INTO hki_catatan (hki_id, pengguna_id, isi, sistem, dibuat) VALUES (?, ?, ?, ?, ?)', [$hki_id, $uid, $isi, $sistem ? 1 : 0, sekarang()]);
}

/** Beri tahu pihak lawan: admin bila pemohon yang bertindak, pemohon bila staf yang bertindak. */
function notif_hki(array $h, string $pesan): void
{
	$u = pengguna();
	if ($u && $u['peran'] === 'pengaju') {
		notif_admin('HKI "' . $h['judul'] . '" (' . $u['nama'] . '): ' . $pesan, '/admin/hki/' . $h['id']);
	} else {
		notif((int) $h['pengguna_id'], 'HKI "' . $h['judul'] . '": ' . $pesan, '/akun/hki/' . $h['id']);
	}
}

function ubah_status_hki(array $h, string $baru, ?string $keterangan = null): void
{
	$u = pengguna();
	q('UPDATE hki SET status = ?, diubah = ? WHERE id = ?', [$baru, sekarang(), $h['id']]);
	$teks = STATUS_HKI[$baru][0] . ($keterangan ? '. ' . $keterangan : '');
	catat_hki((int) $h['id'], $u ? (int) $u['id'] : null, 'Status: ' . $teks, true);
	notif_hki($h, $teks);
	$pemilik = satu('SELECT * FROM pengguna WHERE id = ?', [$h['pengguna_id']]);
	if ($pemilik) {
		kirim_email(
			$pemilik['email'],
			'Status HKI "' . $h['judul'] . '": ' . STATUS_HKI[$baru][0],
			"Halo {$pemilik['nama']},\n\nStatus permohonan HKI \"{$h['judul']}\" sekarang: " . STATUS_HKI[$baru][0] . ".\n" . STATUS_HKI[$baru][1] . ".\n"
			. ($keterangan ? "\nCatatan: $keterangan\n" : '')
			. "\nLihat detailnya di: " . url_absolut('/akun/hki/' . $h['id']) . "\n\nSalam,\n" . $GLOBALS['SITUS']['nama']
		);
	}
}

/** Tahap sebelumnya yang bisa dipilih admin untuk mengembalikan permohonan (hanya tahap setelah pembayaran). */
function tahap_mundur_hki(string $s): array
{
	$opsi = [
		'PERLU_PERBAIKAN' => ['Perlu perbaikan', 'Pemohon mengganti data atau berkas, lalu mengirim ulang.'],
		'DIPERIKSA' => ['Pemeriksaan', 'Admin memeriksa ulang data dan berkas.'],
		'DIAJUKAN' => ['Diajukan ke DJKI', 'Menunggu sertifikat; admin mengunggah ulang sertifikat.'],
	];
	$tujuan = [
		'PERLU_PERBAIKAN' => ['DIPERIKSA'],
		'DIAJUKAN' => ['PERLU_PERBAIKAN', 'DIPERIKSA'],
		'SELESAI' => ['PERLU_PERBAIKAN', 'DIPERIKSA', 'DIAJUKAN'],
	][$s] ?? [];
	return array_intersect_key($opsi, array_flip($tujuan));
}

/** Terima atau tolak bukti bayar layanan HKI (keuangan, cadangan admin). */
function verifikasi_hki(array $h, bool $terima, string $catatan = ''): void
{
	if ($h['status'] !== 'VERIFIKASI_BAYAR') {
		throw new RuntimeException('Pembayaran HKI ini sudah diproses.');
	}
	$u = pengguna();
	if ($terima) {
		q("UPDATE hki SET bayar_status = 'diterima', diverifikasi = ?, pemeriksa_id = ? WHERE id = ?", [sekarang(), $u['id'] ?? null, $h['id']]);
		ubah_status_hki($h, 'DIPERIKSA', 'Pembayaran ' . rupiah($h['biaya']) . ' diterima.');
		notif_admin('HKI "' . $h['judul'] . '": pembayaran diterima. Berkas siap diperiksa.', '/admin/hki/' . $h['id']);
	} else {
		if (trim($catatan) === '') {
			throw new RuntimeException('Tulis alasan penolakan bukti bayar.');
		}
		q("UPDATE hki SET bayar_status = 'ditolak', catatan_bayar = ?, diverifikasi = ?, pemeriksa_id = ? WHERE id = ?", [$catatan, sekarang(), $u['id'] ?? null, $h['id']]);
		ubah_status_hki($h, 'MENUNGGU_BAYAR', 'Bukti bayar ditolak: ' . $catatan);
	}
}

// ---------------------------------------------------------------------------
// Pemohon (akun penulis)

function hki_daftar(bool $post): void
{
	$u = wajib_masuk();
	if ($u['peran'] !== 'pengaju') {
		arahkan($u['peran'] === 'admin' ? '/admin/hki' : beranda_peran($u['peran']));
	}
	$daftar = semua('SELECT * FROM hki WHERE pengguna_id = ? ORDER BY diubah DESC', [$u['id']]);
	[$biaya_saya, $jenis_saya] = biaya_hki_untuk((int) $u['id'], null);
	$pengantar = '<p class="catatan">Daftarkan hak cipta karya Anda ke Direktorat Jenderal Kekayaan Intelektual (DJKI). Biaya layanan ' . rupiah($biaya_saya) . ($jenis_saya === 'penulis' ? ' (harga khusus penulis kami)' : '') . ', sudah termasuk biaya pendaftaran. Untuk buku yang terbit dengan <strong>Paket Pustaka</strong>, HKI sudah termasuk paket: isi datanya dari halaman pengajuan buku Anda.</p>';
	if (!$daftar) {
		$isi = '<section class="panel kosong"><h1>Pengajuan HKI</h1>' . $pengantar . '<p><a class="tombol" href="' . e(url('/akun/hki/baru')) . '">Ajukan HKI</a></p></section>';
	} else {
		$baris = '';
		foreach ($daftar as $h) {
			$giliran = (STATUS_HKI[$h['status']][2] ?? '') === 'pengaju';
			$baris .= '<li class="daftar-pengajuan__item' . ($giliran ? ' perlu-tindakan' : '') . '">
				<a href="' . e(url('/akun/hki/' . $h['id'])) . '"><strong>' . e($h['judul']) . '</strong></a>
				' . label_hki($h['status']) . '
				<span class="catatan">' . e(no_hki($h)) . ' · ' . e(nama_jenis_ciptaan($h['jenis_ciptaan'])) . ($h['pengajuan_id'] ? ' · dari pengajuan buku' : '') . ' · diperbarui ' . e(tanggal($h['diubah'])) . '</span>
			</li>';
		}
		$isi = '<section class="panel"><div class="judul-baris"><h1>Pengajuan HKI</h1><a class="tombol" href="' . e(url('/akun/hki/baru')) . '">Ajukan HKI</a></div>' . $pengantar . '<ul class="daftar-pengajuan">' . $baris . '</ul></section>';
	}
	tampil('Pengajuan HKI', $isi, ['panel' => menu_pengaju('/akun/hki')]);
}

function hki_baru(bool $post): void
{
	$u = wajib_masuk();
	if ($u['peran'] !== 'pengaju') {
		pesan('Pengajuan HKI dibuat dari akun penulis.', 'info');
		arahkan(beranda_peran($u['peran']));
	}
	$pj = null;
	$pid = (int) ($_GET['pengajuan'] ?? 0);
	if ($pid) {
		$pj = satu('SELECT * FROM pengajuan WHERE id = ? AND pengguna_id = ?', [$pid, $u['id']]);
		if (!$pj || in_array($pj['status'], ['DRAF', 'DITOLAK'], true)) {
			pesan('HKI untuk buku bisa diajukan setelah pengajuan buku dikirim.', 'info');
			arahkan($pj ? '/akun/pengajuan/' . $pid : '/akun/hki');
		}
		$ada = hki_pengajuan($pid);
		if ($ada) {
			arahkan('/akun/hki/' . $ada['id']);
		}
	}
	formulir_hki($u, null, $pj, $post);
}

function hki_ubah(bool $post, string $id): void
{
	$u = wajib_masuk('pengaju');
	$h = hki_milik((int) $id, $u);
	if (!in_array($h['status'], ['DRAF', 'PERLU_PERBAIKAN'], true)) {
		pesan('Permohonan ini sedang diproses dan tidak dapat diubah.', 'info');
		arahkan('/akun/hki/' . $h['id']);
	}
	$pj = $h['pengajuan_id'] ? satu('SELECT * FROM pengajuan WHERE id = ?', [$h['pengajuan_id']]) : null;
	formulir_hki($u, $h, $pj, $post);
}

/** Baca daftar pencipta dari formulir (pencipta[i][kolom]). */
function baca_pencipta(): array
{
	$out = [];
	foreach (array_slice((array) ($_POST['pencipta'] ?? []), 0, MAKS_PENCIPTA, true) as $kunci => $baris) {
		if (!is_array($baris)) {
			continue;
		}
		$r = rapikan_orang($baris);
		if (implode('', array_diff_key($r, ['kewarganegaraan' => 1, 'ktp_id' => 1, 'npwp_id' => 1])) !== '' || $r['ktp_id'] || $r['npwp_id']) {
			$r['_k'] = (int) $kunci; // nomor baris di formulir, untuk mencocokkan unggahan foto KTP/NPWP
			$out[] = $r;
		}
	}
	return $out;
}

/** Rapikan satu baris data orang (pencipta atau pemegang) dari formulir. */
function rapikan_orang(array $baris): array
{
	$r = [];
	foreach (array_keys(KOLOM_PENCIPTA) as $k) {
		$r[$k] = mb_substr(trim((string) ($baris[$k] ?? '')), 0, $k === 'alamat' ? 500 : 150);
	}
	$r['nik'] = preg_replace('/\D/', '', $r['nik']);
	$r['hp'] = preg_replace('/[^0-9+]/', '', $r['hp']);
	$r['npwp'] = mb_substr(preg_replace('/[^0-9.\-]/', '', $r['npwp']), 0, 25);
	$r['kode_pos'] = mb_substr($r['kode_pos'], 0, 10);
	$r['jenis_kelamin'] = in_array($r['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true) ? $r['jenis_kelamin'] : '';
	$r['ktp_id'] = (int) ($baris['ktp_id'] ?? 0);
	$r['npwp_id'] = (int) ($baris['npwp_id'] ?? 0);
	return $r;
}

/** Simpan foto KTP/NPWP yang diunggah untuk satu orang; id berkas lama dipakai bila tidak ada unggahan baru. */
function simpan_foto_orang(array $r, string $awalan, int $hki_id): array
{
	foreach (['ktp' => 'ktp_orang', 'npwp' => 'npwp'] as $k => $jenis) {
		$id = (int) ($r[$k . '_id'] ?? 0);
		if ($id && !satu('SELECT id FROM hki_berkas WHERE id = ? AND hki_id = ? AND jenis = ?', [$id, $hki_id, $jenis])) {
			$id = 0; // jangan percaya id berkas milik permohonan lain
		}
		$baru = simpan_unggahan_hki($k . '_' . $awalan, $jenis, $hki_id);
		$r[$k . '_id'] = $baru ?: $id;
	}
	unset($r['_k']);
	return $r;
}

/** Berkas foto (KTP/NPWP) seseorang, atau null. */
function foto_orang(array $r, string $k): ?array
{
	$id = (int) ($r[$k . '_id'] ?? 0);
	return $id ? satu('SELECT * FROM hki_berkas WHERE id = ?', [$id]) : null;
}

/**
 * Kolom isian satu orang (pencipta/pemegang) sesuai templat Data Pencipta,
 * termasuk unggahan foto KTP dan NPWP.
 */
function kolom_orang(string $nama, string $idp, string $unggah, array $p, bool $wajib): string
{
	$bintang = $wajib ? ' *' : '';
	$f = fn (string $k, string $tipe = 'text', string $extra = '', string $tanda = '') => '<div><label for="' . $idp . '-' . $k . '">' . e(KOLOM_PENCIPTA[$k]) . $tanda . '</label><input id="' . $idp . '-' . $k . '" name="' . $nama . '[' . $k . ']" type="' . $tipe . '" value="' . e((string) ($p[$k] ?? '')) . '"' . $extra . '></div>';
	$jk = (string) ($p['jenis_kelamin'] ?? '');
	$pilih_jk = '<div><label for="' . $idp . '-jenis_kelamin">Jenis kelamin' . $bintang . '</label><select id="' . $idp . '-jenis_kelamin" name="' . $nama . '[jenis_kelamin]"><option value="">Pilih…</option>'
		. implode('', array_map(fn ($o) => '<option' . ($jk === $o ? ' selected' : '') . '>' . $o . '</option>', ['Laki-laki', 'Perempuan'])) . '</select></div>';
	$foto = function (string $k, string $label) use ($nama, $idp, $unggah, $p): string {
		$b = foto_orang($p, $k);
		return '<div><label for="' . $idp . '-foto-' . $k . '">' . $label . '</label>'
			. ($b ? '<p class="berkas-ada">Tersimpan: <a href="' . e(url('/hki/berkas/' . $b['id'])) . '">' . e($b['nama_asli']) . '</a></p>' : '')
			. '<input type="hidden" name="' . $nama . '[' . $k . '_id]" value="' . ($b ? (int) $b['id'] : '') . '">'
			. '<input type="file" id="' . $idp . '-foto-' . $k . '" name="' . $k . '_' . $unggah . '" accept=".jpg,.jpeg,.png,.pdf"></div>';
	};
	return '<div class="kolom-2">'
		. $f('nama', 'text', '', $bintang) . $f('nik', 'text', ' inputmode="numeric" maxlength="16" placeholder="16 angka sesuai KTP"', $bintang)
		. $f('email', 'email', '', $bintang) . $f('hp', 'tel', ' inputmode="tel"', $bintang)
		. $pilih_jk . $f('npwp', 'text', ' inputmode="numeric" placeholder="jika ada"')
		. $f('kewarganegaraan', 'text', '', $bintang) . $f('provinsi', 'text', '', $bintang)
		. $f('kabupaten', 'text', '', $bintang) . $f('kecamatan', 'text', '', $bintang)
		. $f('kelurahan', 'text', '', $bintang) . $f('kode_pos', 'text', ' inputmode="numeric" maxlength="10"', $bintang)
		. '<div class="lebar-penuh"><label for="' . $idp . '-alamat">Alamat lengkap' . $bintang . ' <span class="catatan">(nama jalan, nomor rumah, RT/RW, dusun)</span></label><textarea id="' . $idp . '-alamat" name="' . $nama . '[alamat]" rows="2">' . e((string) ($p['alamat'] ?? '')) . '</textarea></div>'
		. $foto('ktp', 'Foto KTP' . $bintang . ' <span class="catatan">(JPG/PNG/PDF, jelas dan tidak terpotong)</span>')
		. $foto('npwp', 'Foto NPWP <span class="catatan">(jika ada)</span>')
		. '</div>';
}

function formulir_hki(array $u, ?array $h, ?array $pj, bool $post): void
{
	$perbaikan = $h && $h['status'] === 'PERLU_PERBAIKAN';
	if ($h) {
		$h = segarkan_biaya_hki($h);
	}
	$boleh_kode = !$perbaikan && !($pj && ($pj['paket'] ?? '') === 'pustaka') && (!$h || $h['status'] === 'DRAF');
	$kode = $post && $boleh_kode ? rapikan_kode_hki(input('kode_khusus')) : (string) ($h['kode_khusus'] ?? '');
	// Kode yang salah tidak menggagalkan simpan/kirim (agar berkas yang diunggah tidak hilang):
	// permohonan disimpan dengan harga biasa, dan kode masih bisa dimasukkan di halaman pembayaran.
	$kode_salah = '';
	if ($kode !== '' && !kode_hki_aktif($kode)) {
		$kode_salah = $post ? trim(mb_substr(input('kode_khusus'), 0, 30)) : $kode;
		$kode = '';
	}
	[$biaya_otomatis, $jenis_otomatis] = biaya_hki_untuk((int) $u['id'], $pj, $kode);
	$v = $h ?: [
		'jenis_ciptaan' => jenis_ciptaan_bawaan(),
		'judul' => $pj ? trim($pj['judul'] . ($pj['subjudul'] ? ': ' . $pj['subjudul'] : '')) : '',
		'uraian' => $pj['sinopsis'] ?? '',
		'tanggal_umum' => '',
		'tempat_umum' => '',
		'tautan_contoh' => '',
	];
	$pencipta = $h ? pencipta_hki($h) : [];
	$pemegang = $h ? pemegang_hki($h) : [];
	if (!$pencipta) {
		$nama_awal = $pj ? array_filter(array_map('trim', explode("\n", (string) $pj['penulis']))) : [$u['nama']];
		foreach ($nama_awal ?: [$u['nama']] as $i => $nama) {
			$pencipta[] = ['nama' => $nama, 'kewarganegaraan' => 'Indonesia', 'email' => $i === 0 ? $u['email'] : '', 'hp' => $i === 0 ? $u['whatsapp'] : ''];
		}
	}
	$galat = [];

	if ($post) {
		$v = array_merge($v, [
			'jenis_ciptaan' => isset(jenis_ciptaan_daftar()[input('jenis_ciptaan')]) || ($h && input('jenis_ciptaan') === $h['jenis_ciptaan']) ? input('jenis_ciptaan') : jenis_ciptaan_bawaan(),
			'judul' => mb_substr(input('judul'), 0, 255),
			'uraian' => mb_substr(input('uraian'), 0, 5000),
			'tanggal_umum' => preg_match('/^\d{4}-\d{2}-\d{2}$/', input('tanggal_umum')) ? input('tanggal_umum') : '',
			'tempat_umum' => mb_substr(input('tempat_umum'), 0, 150),
			'tautan_contoh' => mb_substr(input('tautan_contoh'), 0, 255),
		]);
		$pencipta = baca_pencipta();
		$pemegang = input('pemegang_tipe') === 'lain'
			? ['jenis' => (($_POST['pemegang']['jenis'] ?? '') === 'badan' ? 'badan' : 'perorangan')] + rapikan_orang((array) ($_POST['pemegang'] ?? []))
			: [];
		if ($kode_salah !== '') {
			pesan(pesan_kode_salah($kode_salah), 'galat');
		}
		if ($v['tautan_contoh'] !== '' && !preg_match('#^https?://#i', $v['tautan_contoh'])) {
			$galat[] = 'Tautan contoh ciptaan harus diawali https://';
		}
		$kirim = ($_POST['aksi'] ?? '') === 'kirim';
		if (mb_strlen($v['judul']) < 3) {
			$galat[] = 'Isi judul ciptaan.';
		}
		if ($kirim) {
			if (mb_strlen($v['uraian']) < 20) {
				$galat[] = 'Isi uraian singkat ciptaan (minimal satu-dua kalimat).';
			}
			if ($v['tanggal_umum'] === '' || $v['tanggal_umum'] > date('Y-m-d')) {
				$galat[] = 'Isi tanggal pertama kali diumumkan (tidak boleh lewat dari hari ini).';
			}
			if ($v['tempat_umum'] === '') {
				$galat[] = 'Isi kota tempat ciptaan pertama kali diumumkan.';
			}
			if (!$pencipta) {
				$galat[] = 'Isi data minimal satu pencipta.';
			}
			foreach ($pencipta as $i => $p) {
				$ke = count($pencipta) > 1 ? ' pencipta ke-' . ($i + 1) : ' pencipta';
				$wni = mb_strtolower($p['kewarganegaraan'] ?: 'indonesia') === 'indonesia';
				foreach (['nama', 'email', 'hp', 'jenis_kelamin', ...($wni ? KOLOM_WILAYAH : []), 'alamat', 'kode_pos'] as $k) {
					if ($p[$k] === '') {
						$galat[] = 'Isi ' . mb_strtolower(KOLOM_PENCIPTA[$k]) . $ke . '.';
					}
				}
				if ($wni && strlen($p['nik']) !== 16) {
					$galat[] = 'NIK' . $ke . ' harus 16 angka.';
				}
				if ($p['email'] !== '' && !filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
					$galat[] = 'Email' . $ke . ' tidak valid.';
				}
			}
			if ($pemegang && ($pemegang['nama'] === '' || $pemegang['alamat'] === '')) {
				$galat[] = 'Isi nama dan alamat pemegang hak cipta.';
			}
			if (empty($_POST['setuju'])) {
				$galat[] = 'Centang pernyataan bahwa data yang diisi benar.';
			}
		}

		if (!$galat) {
			$data = [$v['jenis_ciptaan'], $v['judul'], $v['uraian'], $v['tanggal_umum'], $v['tempat_umum'], json_encode($pencipta, JSON_UNESCAPED_UNICODE), $pemegang ? json_encode($pemegang, JSON_UNESCAPED_UNICODE) : '', $v['tautan_contoh']];
			db()->beginTransaction();
			try {
				if ($h) {
					q('UPDATE hki SET jenis_ciptaan=?, judul=?, uraian=?, tanggal_umum=?, tempat_umum=?, pencipta=?, pemegang=?, tautan_contoh=?, kode_khusus=?, diubah=? WHERE id=?', [...$data, $kode, sekarang(), $h['id']]);
					$id = (int) $h['id'];
				} else {
					q('INSERT INTO hki (pengguna_id, pengajuan_id, jenis_ciptaan, judul, uraian, tanggal_umum, tempat_umum, pencipta, pemegang, tautan_contoh, kode_khusus, biaya, jenis_biaya, status, dibuat, diubah) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
						[$u['id'], $pj['id'] ?? null, ...$data, ...[$kode, $biaya_otomatis, $jenis_otomatis, 'DRAF', sekarang(), sekarang()]]);
					$id = (int) db()->lastInsertId();
					catat_hki($id, (int) $u['id'], 'Permohonan HKI dibuat' . ($pj ? ' untuk buku "' . $pj['judul'] . '"' : '') . '.', true);
				}
				foreach (['ktp', 'pernyataan', 'contoh', 'pengalihan'] as $j) {
					simpan_unggahan_hki($j, $j, $id);
				}
				// Foto KTP/NPWP tiap orang, lalu simpan id berkasnya di data pencipta/pemegang.
				foreach ($pencipta as $i => $p) {
					$pencipta[$i] = simpan_foto_orang($p, 'pc_' . ($p['_k'] ?? $i), $id);
				}
				if ($pemegang) {
					$pemegang = simpan_foto_orang($pemegang, 'pm', $id);
				}
				q('UPDATE hki SET pencipta = ?, pemegang = ? WHERE id = ?', [json_encode($pencipta, JSON_UNESCAPED_UNICODE), $pemegang ? json_encode($pemegang, JSON_UNESCAPED_UNICODE) : '', $id]);
				db()->commit();
			} catch (RuntimeException $ex) {
				db()->rollBack();
				$galat[] = $ex->getMessage();
				$id = $h ? (int) $h['id'] : 0;
			}
		}

		if (!$galat && $kirim) {
			$h = segarkan_biaya_hki(satu('SELECT * FROM hki WHERE id = ?', [$id]));
			if (!berkas_hki($id, 'ktp')) { // permohonan lama boleh memakai satu berkas KTP gabungan
				foreach ($pencipta as $i => $p) {
					if (empty($p['ktp_id'])) {
						$galat[] = 'Unggah foto KTP ' . (count($pencipta) > 1 ? 'pencipta ke-' . ($i + 1) : 'pencipta') . '.';
					}
				}
			}
			if (!berkas_hki($id, 'pernyataan')) {
				$galat[] = 'Unggah surat pernyataan hak cipta.';
			}
			if (!berkas_hki($id, 'contoh') && $h['tautan_contoh'] === '') {
				$galat[] = 'Unggah contoh ciptaan atau isi tautannya.';
			}
			if ($pemegang && !berkas_hki($id, 'pengalihan')) {
				$galat[] = 'Unggah surat pengalihan hak cipta (wajib bila pemegang hak bukan pencipta).';
			}
			if (!$galat) {
				if ($perbaikan) {
					ubah_status_hki($h, 'DIPERIKSA', 'Perbaikan dikirim.');
					pesan('Perbaikan terkirim. Admin akan memeriksanya kembali.');
				} elseif ((int) $h['biaya'] > 0) {
					ubah_status_hki($h, 'MENUNGGU_BAYAR', 'Permohonan dikirim.');
					pesan('Permohonan terkirim. Langkah berikutnya: bayar biaya layanan HKI.');
				} else {
					ubah_status_hki($h, 'DIPERIKSA', 'Permohonan dikirim (' . mb_strtolower(label_biaya_hki($h)) . ', tanpa biaya).');
					pesan('Permohonan terkirim. Admin akan memeriksa data dan berkas Anda.');
				}
				arahkan('/akun/hki/' . $id);
			}
			foreach ($galat as $g) {
				pesan($g, 'galat');
			}
			pesan('Data sudah tersimpan sebagai draf. Lengkapi kekurangannya lalu kirim lagi.', 'info');
			arahkan('/akun/hki/' . $id . '/ubah');
		} elseif (!$galat) {
			pesan('Draf tersimpan.');
			arahkan('/akun/hki/' . $id . '/ubah');
		}
	}

	$berkas_ada = [];
	if ($h) {
		foreach (array_keys(JENIS_BERKAS_HKI) as $j) {
			$b = berkas_hki((int) $h['id'], $j);
			$berkas_ada[$j] = $b ? '<p class="berkas-ada">Tersimpan: <a href="' . e(url('/hki/berkas/' . $b['id'])) . '">' . e($b['nama_asli']) . '</a></p>' : '';
		}
	}
	$ada = fn (string $j) => $berkas_ada[$j] ?? '';

	$baris_pencipta = fn (int $i, array $p): string => '<fieldset class="pencipta" data-pencipta><legend>Pencipta <span data-nomor>' . ($i + 1) . '</span></legend>
			' . kolom_orang('pencipta[' . $i . ']', 'pc-' . $i, 'pc_' . $i, $p, true) . '
			<button type="button" class="tautan-tombol" data-hapus-pencipta>Hapus pencipta ini</button>
		</fieldset>';
	$daftar_pencipta = '';
	foreach ($pencipta as $i => $p) {
		$daftar_pencipta .= $baris_pencipta($i, $p);
	}
	$templat = $baris_pencipta(999, ['kewarganegaraan' => 'Indonesia']);

	$opsi_jenis = '';
	if (!isset(jenis_ciptaan_daftar()[$v['jenis_ciptaan']])) {
		$opsi_jenis .= '<option value="' . e($v['jenis_ciptaan']) . '" selected>' . e(nama_jenis_ciptaan($v['jenis_ciptaan'])) . '</option>';
	}
	foreach (jenis_ciptaan_atur()['daftar'] as $jenis => $sub) {
		$opsi = '';
		foreach ($sub as $k => $d) {
			if (!empty($d['tampil'])) {
				$opsi .= '<option value="' . e((string) $k) . '"' . ((string) $k === $v['jenis_ciptaan'] ? ' selected' : '') . '>' . e($d['nama']) . '</option>';
			}
		}
		$opsi_jenis .= $opsi === '' ? '' : '<optgroup label="' . e($jenis) . '">' . $opsi . '</optgroup>';
	}
	$lain = (bool) $pemegang;
	$pm = $pemegang + ['jenis' => 'perorangan', 'kewarganegaraan' => 'Indonesia'];
	$daftar_galat = $galat ? '<ul class="pesan pesan--galat" role="alert">' . implode('', array_map(fn ($g) => '<li>' . e($g) . '</li>', $galat)) . '</ul>' : '';
	$judul = $perbaikan ? 'Perbaiki Permohonan HKI' : ($h ? 'Lengkapi Permohonan HKI' : 'Ajukan HKI');
	$biaya = $h ? (int) $h['biaya'] : $biaya_otomatis;
	$jenis_biaya = $h ? ($h['jenis_biaya'] ?? '') : $jenis_otomatis;
	$ket_khusus = match ($jenis_biaya) {
		'penulis' => ' <strong>Harga khusus penulis ' . e($GLOBALS['SITUS']['nama']) . '</strong>' . (harga_hki() > $biaya ? ' (harga umum ' . rupiah(harga_hki()) . ')' : '') . '.',
		'kode' => ' <strong>Harga khusus dengan kode ' . e($kode) . '</strong>' . (harga_hki() > $biaya ? ' (harga umum ' . rupiah(harga_hki()) . ')' : '') . '.',
		'manual' => ' Biaya ini sudah disesuaikan oleh admin.',
		default => '',
	};
	$info_biaya = $pj
		? ($biaya === 0
			? '<p class="pesan pesan--info">HKI untuk buku <strong>' . e($pj['judul']) . '</strong> ' . ($jenis_biaya === 'pustaka' ? 'sudah <strong>termasuk Paket Pustaka</strong>' : 'dibebaskan dari biaya') . '. Tidak ada biaya tambahan.</p>'
			: '<p class="pesan pesan--info">Pencatatan HKI untuk buku <strong>' . e($pj['judul']) . '</strong>. Biaya layanan ' . rupiah($biaya) . ', dibayar setelah formulir dikirim.' . $ket_khusus . '</p>')
		: ($biaya === 0
			? '<p class="pesan pesan--info">Permohonan HKI ini dibebaskan dari biaya layanan.</p>'
			: '<p class="catatan">Biaya layanan HKI <strong>' . rupiah($biaya) . '</strong>, sudah termasuk biaya pendaftaran ke DJKI. Dibayar melalui QRIS setelah formulir dikirim.' . $ket_khusus . '</p>');

	$isi = '<section class="panel">
	<p><a href="' . e(url($h ? '/akun/hki/' . $h['id'] : '/akun/hki')) . '">← ' . ($h ? 'Kembali ke permohonan' : 'Pengajuan HKI') . '</a></p>
	<h1>' . e($judul) . '</h1>
	' . ($perbaikan ? '<p class="pesan pesan--info">Baca catatan admin di halaman permohonan, perbaiki data atau unggah berkas pengganti, lalu tekan <strong>Kirim Perbaikan</strong>.</p>' : $info_biaya) . '
	' . $daftar_galat . '
	<form method="post" enctype="multipart/form-data" class="formulir formulir--lebar">' . csrf_field() . '
		' . ($boleh_kode && $jenis_biaya !== 'penulis' ? '<fieldset class="kode-khusus"><legend>Punya kode harga khusus?</legend>
			<label for="kode_khusus">Kode harga khusus <span class="catatan">(opsional, isi jika Anda mendapat kode dari kami)</span></label>
			<input id="kode_khusus" name="kode_khusus" maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false" style="text-transform:uppercase" placeholder="mis. MHS2026" value="' . e($kode_salah !== '' ? $kode_salah : $kode) . '">
			<p class="catatan">Kode yang berlaku mengubah biaya layanan menjadi ' . rupiah(harga_hki_penulis()) . ' dan langsung terlihat setelah Anda menekan Simpan Draf atau Kirim. Huruf besar/kecil dan spasi tidak berpengaruh. Lupa mengisi? Kode masih bisa dimasukkan di halaman pembayaran.</p>
		</fieldset>' : '') . '
		<fieldset><legend>Data ciptaan</legend>
			<label for="jenis_ciptaan">Jenis ciptaan *</label>
			<select id="jenis_ciptaan" name="jenis_ciptaan">' . $opsi_jenis . '</select>
			<span class="catatan">Pilih sub-jenis yang paling sesuai; daftar dikelompokkan menurut jenis ciptaan DJKI.</span>
			<label for="judul">Judul ciptaan *</label>
			<input id="judul" name="judul" required maxlength="255" value="' . e($v['judul']) . '">
			<label for="uraian">Uraian singkat ciptaan * <span class="catatan">(isi pokok, tujuan, atau gambaran karya)</span></label>
			<textarea id="uraian" name="uraian" rows="5">' . e($v['uraian']) . '</textarea>
			<div class="kolom-2">
				<div><label for="tanggal_umum">Tanggal pertama kali diumumkan *</label><input type="date" id="tanggal_umum" name="tanggal_umum" max="' . date('Y-m-d') . '" value="' . e($v['tanggal_umum']) . '"><span class="catatan">Tanggal karya pertama kali dipublikasikan, diterbitkan, atau dibagikan ke publik.</span></div>
				<div><label for="tempat_umum">Kota tempat pertama kali diumumkan *</label><input id="tempat_umum" name="tempat_umum" maxlength="150" placeholder="mis. Muara Bungo" value="' . e($v['tempat_umum']) . '"></div>
			</div>
		</fieldset>
		<fieldset><legend>Pencipta</legend>
			<p class="catatan">Isi semua orang yang menciptakan karya ini, sesuai KTP. Pencipta pertama dianggap pemohon utama.</p>
			<div data-daftar-pencipta>' . $daftar_pencipta . '</div>
			<template id="templat-pencipta">' . $templat . '</template>
			<button type="button" class="tombol tombol--kedua tombol--kecil" data-tambah-pencipta>' . ikon('tambah') . ' Tambah pencipta</button>
		</fieldset>
		<fieldset><legend>Pemegang hak cipta</legend>
			<label class="centang"><input type="radio" name="pemegang_tipe" value="pencipta"' . ($lain ? '' : ' checked') . ' data-pemegang> Sama dengan pencipta</label>
			<label class="centang"><input type="radio" name="pemegang_tipe" value="lain"' . ($lain ? ' checked' : '') . ' data-pemegang> Pihak lain (mis. instansi, sekolah, perusahaan)</label>
			<div data-pemegang-lain' . ($lain ? '' : ' hidden') . '>
				<label for="pm-jenis">Jenis pemegang hak</label><select id="pm-jenis" name="pemegang[jenis]"><option value="perorangan">Perorangan</option><option value="badan"' . ($pm['jenis'] === 'badan' ? ' selected' : '') . '>Badan hukum / instansi</option></select>
				' . kolom_orang('pemegang', 'pm', 'pm', $pm, false) . '
				<label for="pengalihan">Surat pengalihan hak cipta * <span class="catatan">(PDF/JPG/PNG, maks. 5 MB)</span></label>
				<p class="contoh-unduh">' . ikon('unduh') . '<span>Unduh contoh: <a href="' . e(url('/assets/unduh/surat-pengalihan-hak-cipta.doc')) . '" download>Word (bisa diisi)</a> · <a href="' . e(url('/assets/unduh/surat-pengalihan-hak-cipta.pdf')) . '" download>PDF (untuk dicetak)</a>. Diisi dan ditandatangani pencipta (Pihak I) dan pemegang hak cipta (Pihak II), dengan meterai Rp10.000, lalu pindai/foto dan unggah di sini.</span></p>
				' . $ada('pengalihan') . '<input type="file" id="pengalihan" name="pengalihan" accept=".pdf,.jpg,.jpeg,.png">
			</div>
		</fieldset>
		<fieldset><legend>Berkas</legend>
			' . ($ada('ktp') ? '<label for="ktp">Scan KTP gabungan <span class="catatan">(berkas lama; foto KTP sekarang diunggah per pencipta di atas)</span></label>' . $ada('ktp') . '<input type="file" id="ktp" name="ktp" accept=".pdf,.jpg,.jpeg,.png">' : '') . '
			<label for="pernyataan">Surat pernyataan hak cipta * <span class="catatan">(format DJKI, ditandatangani di atas meterai Rp10.000; PDF/JPG/PNG, maks. 5 MB)</span></label>
			<p class="contoh-unduh">' . ikon('unduh') . '<span>Belum punya suratnya? Pilih jumlah pemegang hak cipta, lalu unduh suratnya. Isi nama, kewarganegaraan, alamat, jenis dan judul ciptaan, lalu setiap pemegang hak cipta menandatangani di atas meterai Rp10.000. Pindai/foto dan unggah di sini.</span></p>
			' . unduh_surat_pernyataan_hki($lain ? 1 : max(1, count($pencipta))) . '
			' . $ada('pernyataan') . '<input type="file" id="pernyataan" name="pernyataan" accept=".pdf,.jpg,.jpeg,.png">
			<label for="contoh">Contoh ciptaan * <span class="catatan">(mis. PDF buku lengkap; PDF/DOC/DOCX/JPG/PNG, maks. 30 MB)</span></label>
			' . $ada('contoh') . '<input type="file" id="contoh" name="contoh" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
			<label for="tautan_contoh">Atau tautan contoh ciptaan <span class="catatan">(untuk lagu, video, aplikasi, atau berkas besar: Google Drive, YouTube, dll.)</span></label>
			<input type="url" id="tautan_contoh" name="tautan_contoh" placeholder="https://" value="' . e($v['tautan_contoh']) . '">
		</fieldset>
		<label class="centang siap-terbit"><input type="checkbox" name="setuju" value="1"> Saya menyatakan data dan berkas di atas benar, dan karya ini adalah ciptaan asli para pencipta yang tercantum.</label>
		<div class="formulir__tombol">
			<button type="submit" name="aksi" value="kirim" class="tombol">' . ($perbaikan ? 'Kirim Perbaikan' : 'Kirim Permohonan') . '</button>
			' . ($perbaikan ? '' : '<button type="submit" name="aksi" value="draf" class="tombol tombol--kedua">Simpan Draf</button>') . '
		</div>
	</form>
</section>
<script>(function(){var w=document.querySelector("[data-daftar-pencipta]"),t=document.getElementById("templat-pencipta"),maks=' . MAKS_PENCIPTA . ';
function nomori(){var f=w.querySelectorAll("[data-pencipta]");f.forEach(function(el,i){el.querySelector("[data-nomor]").textContent=i+1;el.querySelector("[data-hapus-pencipta]").hidden=f.length<2;});document.querySelector("[data-tambah-pencipta]").hidden=f.length>=maks;samakanSurat();}
function samakanSurat(){var k=document.querySelector("[data-pilih-surat]");if(!k||!k.atur||k.dataset.manual)return;var lain=document.querySelector("[data-pemegang]:checked");k.atur(lain&&lain.value==="lain"?1:Math.min(' . MAKS_PEMEGANG_SURAT . ',Math.max(1,w.querySelectorAll("[data-pencipta]").length)));}
var n=w.querySelectorAll("[data-pencipta]").length;
document.querySelector("[data-tambah-pencipta]").addEventListener("click",function(){var h=t.innerHTML.split("999").join(String(n++));w.insertAdjacentHTML("beforeend",h);nomori();});
w.addEventListener("click",function(e){if(e.target.matches("[data-hapus-pencipta]")){e.target.closest("[data-pencipta]").remove();nomori();}});
document.querySelectorAll("[data-pemegang]").forEach(function(r){r.addEventListener("change",function(){document.querySelector("[data-pemegang-lain]").hidden=document.querySelector("[data-pemegang]:checked").value!=="lain";samakanSurat();});});
nomori();})();</script>';
	tampil($judul, $isi, ['panel' => menu_pengaju($h ? '' : '/akun/hki')]);
}

/** Tahap HKI dan target waktu kerjanya (sesuai SOP). Nomor urut = kunci pengaturan waktu_hki_N. */
const TAHAP_HKI = [
	['Isi data', ['DRAF'], 'Oleh pemohon'],
	['Pembayaran', ['MENUNGGU_BAYAR', 'VERIFIKASI_BAYAR'], '1 hari kerja'],
	['Pemeriksaan', ['DIPERIKSA', 'PERLU_PERBAIKAN'], '2 hari kerja'],
	['Pendaftaran DJKI', ['DIAJUKAN'], '2–4 hari kerja'],
	['Sertifikat', ['SELESAI'], '1 hari kerja'],
];

function stepper_hki(array $h): string
{
	$tahap = [];
	foreach (TAHAP_HKI as $k => [$label, $daftar, $waktu]) {
		if ($k === 1 && (int) $h['biaya'] <= 0) {
			continue;
		}
		$tahap[] = [$label, $daftar, waktu_tahap('hki', $k, $waktu)];
	}
	$posisi = 0;
	foreach ($tahap as $i => [, $daftar]) {
		if (in_array($h['status'], $daftar, true)) {
			$posisi = $i;
		}
	}
	if ($h['status'] === 'SELESAI') {
		$posisi = count($tahap);
	}
	$out = '<ol class="stepper">';
	foreach ($tahap as $i => [$label, , $waktu]) {
		$kelas = $i < $posisi ? 'selesai' : ($i === $posisi ? 'sekarang' : '');
		$out .= '<li class="' . $kelas . '"' . ($i === $posisi ? ' aria-current="step"' : '') . '>' . e($label) . label_waktu_tahap($waktu) . '</li>';
	}
	return $out . '</ol>';
}

function daftar_berkas_hki(int $id, bool $staf): string
{
	$out = '';
	foreach (semua('SELECT * FROM hki_berkas WHERE hki_id = ? ORDER BY id DESC', [$id]) as $b) {
		$out .= '<li><a href="' . e(url('/hki/berkas/' . $b['id'])) . '">' . ikon('unduh') . e(JENIS_BERKAS_HKI[$b['jenis']][0] ?? $b['jenis']) . '</a> <span class="catatan">' . e($b['nama_asli']) . ' · ' . ukuran_berkas((int) $b['ukuran']) . ' · ' . e(tanggal($b['dibuat'])) . '</span></li>';
	}
	return $out ? '<ul class="daftar-berkas">' . $out . '</ul>' : '<p class="catatan">Belum ada berkas.</p>';
}

function riwayat_hki(int $id): string
{
	$out = '';
	foreach (semua('SELECT c.*, u.nama, u.peran FROM hki_catatan c LEFT JOIN pengguna u ON u.id = c.pengguna_id WHERE c.hki_id = ? ORDER BY c.id DESC', [$id]) as $c) {
		$siapa = $c['sistem'] ? 'Sistem' : (['admin' => 'Admin Penerbit', 'keuangan' => 'Keuangan Penerbit'][$c['peran']] ?? $c['nama']);
		$out .= '<li class="' . ($c['sistem'] ? 'riwayat--sistem' : ($c['peran'] === 'admin' ? 'riwayat--admin' : '')) . '"><span class="riwayat__siapa">' . e((string) $siapa) . ' · ' . e(tanggal($c['dibuat'])) . '</span><p>' . nl2br(e($c['isi'])) . '</p></li>';
	}
	return '<ul class="riwayat">' . $out . '</ul>';
}

/** Ringkasan data ciptaan, pencipta, dan pemegang hak. */
function data_hki(array $h): string
{
	$out = '<dl class="data-ringkas">
		<div><dt>No. permohonan</dt><dd>' . e(no_hki($h)) . '</dd></div>
		<div><dt>Jenis ciptaan</dt><dd>' . e(nama_jenis_ciptaan($h['jenis_ciptaan'])) . '</dd></div>
		<div><dt>Diumumkan</dt><dd>' . e($h['tanggal_umum'] ? date('d-m-Y', strtotime($h['tanggal_umum'])) : '-') . ($h['tempat_umum'] ? ', ' . e($h['tempat_umum']) : '') . '</dd></div>
		<div><dt>Biaya</dt><dd>' . ((int) $h['biaya'] ? rupiah($h['biaya']) . ' <span class="catatan">· ' . e(label_biaya_hki($h)) . '</span>' : e(($h['jenis_biaya'] ?? '') === 'manual' ? 'Dibebaskan admin' : 'Termasuk Paket Pustaka')) . '</dd></div>'
		. ($h['tautan_contoh'] ? '<div><dt>Tautan contoh</dt><dd><a href="' . e($h['tautan_contoh']) . '" target="_blank" rel="noopener">' . e($h['tautan_contoh']) . '</a></dd></div>' : '')
		. ($h['nomor_permohonan'] ? '<div><dt>No. permohonan DJKI</dt><dd>' . e($h['nomor_permohonan']) . ($h['tanggal_permohonan'] ? ' (' . e(date('d-m-Y', strtotime($h['tanggal_permohonan']))) . ')' : '') . '</dd></div>' : '')
		. ($h['nomor_pencatatan'] && $h['status'] === 'SELESAI' ? '<div><dt>No. pencatatan</dt><dd><strong>' . e($h['nomor_pencatatan']) . '</strong></dd></div>' : '')
		. '</dl><h3>Uraian</h3><p>' . nl2br(e($h['uraian'])) . '</p><h3>Pencipta</h3>';
	foreach (pencipta_hki($h) as $i => $p) {
		$out .= '<p><strong>' . ($i + 1) . '. ' . e($p['nama']) . '</strong><br><span class="catatan">' . ringkas_orang($p) . '</span></p>';
	}
	$pm = pemegang_hki($h);
	$out .= '<h3>Pemegang hak cipta</h3>' . ($pm
		? '<p><strong>' . e($pm['nama']) . '</strong> (' . ($pm['jenis'] === 'badan' ? 'badan hukum/instansi' : 'perorangan') . ')<br><span class="catatan">' . ringkas_orang($pm) . '</span></p>'
		: '<p>Sama dengan pencipta.</p>');
	return $out;
}

/** Alamat lengkap satu orang dalam satu baris: jalan, kelurahan, kecamatan, kabupaten, provinsi, kode pos. */
function alamat_orang(array $p): string
{
	$bagian = [$p['alamat'] ?? ''];
	foreach (array_reverse(KOLOM_WILAYAH) as $k) {
		$bagian[] = $p[$k] ?? '';
	}
	$t = implode(', ', array_filter(array_map('trim', $bagian), 'strlen'));
	return trim($t . (($p['kode_pos'] ?? '') !== '' ? ' ' . $p['kode_pos'] : ''));
}

/** Baris keterangan singkat (HTML) untuk satu pencipta/pemegang. */
function ringkas_orang(array $p): string
{
	$isi = array_filter([
		($p['nik'] ?? '') !== '' ? 'NIK ' . $p['nik'] : '',
		$p['jenis_kelamin'] ?? '',
		$p['kewarganegaraan'] ?? 'Indonesia',
		$p['email'] ?? '',
		$p['hp'] ?? '',
		($p['npwp'] ?? '') !== '' ? 'NPWP ' . $p['npwp'] : '',
	], 'strlen');
	$foto = [];
	foreach (['ktp' => 'foto KTP', 'npwp' => 'foto NPWP'] as $k => $label) {
		if ($b = foto_orang($p, $k)) {
			$foto[] = '<a href="' . e(url('/hki/berkas/' . $b['id'])) . '">' . $label . '</a>';
		}
	}
	return e(implode(' · ', $isi)) . '<br>' . e(alamat_orang($p)) . ($foto ? '<br>' . implode(' · ', $foto) : '');
}

function hki_detail(bool $post, string $id): void
{
	$u = wajib_masuk();
	if ($u['peran'] === 'admin') {
		arahkan('/admin/hki/' . (int) $id);
	}
	if ($u['peran'] !== 'pengaju') {
		arahkan(beranda_peran($u['peran']));
	}
	$h = segarkan_biaya_hki(hki_milik((int) $id, $u));
	$hid = (int) $h['id'];

	if ($post) {
		$aksi = $_POST['aksi'] ?? '';
		if ($aksi === 'catatan' && input('isi') !== '') {
			catat_hki($hid, (int) $u['id'], mb_substr(input('isi'), 0, 3000));
			notif_hki($h, 'Pesan baru: ' . mb_substr(input('isi'), 0, 200));
			q('UPDATE hki SET diubah = ? WHERE id = ?', [sekarang(), $hid]);
			pesan('Pesan terkirim ke admin.');
		} elseif ($aksi === 'kode' && boleh_kode_hki($h)) {
			$kode = rapikan_kode_hki(input('kode_khusus'));
			if ($kode === '') {
				pesan('Ketik kode harga khusus Anda terlebih dahulu.', 'galat');
			} elseif (!kode_hki_aktif($kode)) {
				pesan(str_replace(' Kode masih bisa dimasukkan di halaman pembayaran.', '', pesan_kode_salah(trim(mb_substr(input('kode_khusus'), 0, 30)))), 'galat');
			} else {
				q('UPDATE hki SET kode_khusus = ?, diubah = ? WHERE id = ?', [$kode, sekarang(), $hid]);
				$h = segarkan_biaya_hki(array_merge($h, ['kode_khusus' => $kode]));
				pesan('Kode ' . $kode . ' berhasil dipakai. Biaya layanan sekarang ' . rupiah($h['biaya']) . '.');
			}
		} elseif ($aksi === 'bukti' && $h['status'] === 'MENUNGGU_BAYAR') {
			try {
				$bid = simpan_unggahan_hki('bukti', 'bukti', $hid);
				if (!$bid) {
					throw new RuntimeException('Pilih berkas bukti pembayaran.');
				}
				q("UPDATE hki SET bayar_status = 'menunggu', bukti_berkas_id = ?, bukti_dibuat = ?, catatan_bayar = '', diverifikasi = NULL, pemeriksa_id = NULL WHERE id = ?", [$bid, sekarang(), $hid]);
				ubah_status_hki($h, 'VERIFIKASI_BAYAR', 'Bukti bayar ' . rupiah($h['biaya']) . ' diunggah.');
				notif_keuangan('Bukti bayar layanan HKI ' . rupiah($h['biaya']) . ' dari ' . $u['nama'] . ' ("' . $h['judul'] . '") perlu diverifikasi.');
				pesan('Bukti bayar terkirim. Bagian keuangan akan memverifikasinya.');
			} catch (RuntimeException $ex) {
				pesan($ex->getMessage(), 'galat');
			}
		}
		arahkan('/akun/hki/' . $hid);
	}

	$pj = $h['pengajuan_id'] ? satu('SELECT * FROM pengajuan WHERE id = ?', [$h['pengajuan_id']]) : null;
	$sertifikat = berkas_hki($hid, 'sertifikat');
	$langkah = match ($h['status']) {
		'DRAF' => '<p>Lengkapi data dan berkas, lalu kirim permohonan.</p><p><a class="tombol" href="' . e(url("/akun/hki/$hid/ubah")) . '">Lengkapi &amp; Kirim</a></p>',
		'MENUNGGU_BAYAR' => ($h['bayar_status'] === 'ditolak' ? '<p class="pesan pesan--galat">Bukti bayar sebelumnya ditolak: ' . e($h['catatan_bayar'] ?: 'tidak sesuai') . '. Silakan unggah ulang.</p>' : '')
			. '<div class="tagihan"><div><p>Biaya layanan HKI</p><p class="tagihan__nominal">' . rupiah($h['biaya']) . '</p><p class="catatan">Pindai QRIS dari aplikasi bank atau dompet digital apa pun, bayar tepat sesuai nominal, lalu unggah bukti bayarnya.</p>' . (boleh_kode_hki($h) ? form_kode_hki() : (($h['jenis_biaya'] ?? '') === 'kode' ? '<p class="pesan pesan--ok">Harga khusus dengan kode <strong>' . e($h['kode_khusus']) . '</strong> sudah dipakai.</p>' : '')) . form_bukti(0) . '</div>' . blok_qris((int) $h['biaya']) . '</div>',
		'VERIFIKASI_BAYAR' => '<p>Bukti pembayaran Anda sedang dicek bagian keuangan, biasanya dalam 1×24 jam kerja.</p>',
		'DIPERIKSA' => '<p>Admin sedang memeriksa data dan berkas Anda sebelum didaftarkan ke DJKI.' . ($pj && !in_array($pj['status'], ['MENUNGGU_BAYAR_2', 'VERIFIKASI_BAYAR_2', 'LUNAS', 'SELESAI'], true) ? ' HKI buku didaftarkan setelah buku terbit.' : '') . '</p>',
		'PERLU_PERBAIKAN' => '<p>Admin meminta perbaikan. Baca catatannya di bagian Riwayat, lalu kirim perbaikan.</p><p><a class="tombol" href="' . e(url("/akun/hki/$hid/ubah")) . '">Perbaiki Permohonan</a></p>',
		'DIAJUKAN' => '<p>Permohonan sudah didaftarkan ke DJKI' . ($h['nomor_permohonan'] ? ' dengan nomor <strong>' . e($h['nomor_permohonan']) . '</strong>' : '') . '. Kami akan memberi tahu Anda setelah sertifikat terbit.</p>',
		'SELESAI' => '<p>Sertifikat hak cipta sudah terbit' . ($h['nomor_pencatatan'] ? ' dengan nomor pencatatan <strong>' . e($h['nomor_pencatatan']) . '</strong>' : '') . '.</p>'
			. ($sertifikat ? '<p><a class="tombol" href="' . e(url('/hki/berkas/' . $sertifikat['id'])) . '">' . ikon('unduh') . ' Unduh Sertifikat</a></p>' : ''),
		'DITOLAK' => '<p>Permohonan ini tidak dapat diproses. Alasannya ada di bagian Riwayat.</p>',
		default => '',
	};

	$isi = '<section class="panel">
	<p><a href="' . e(url('/akun/hki')) . '">← Pengajuan HKI</a></p>
	<div class="judul-baris"><h1>' . e($h['judul']) . '</h1>' . label_hki($h['status']) . '</div>
	' . ($pj ? '<p class="catatan">Terhubung dengan pengajuan buku <a href="' . e(url('/akun/pengajuan/' . $pj['id'])) . '">' . e($pj['judul']) . '</a>' . ((int) $h['biaya'] === 0 && ($h['jenis_biaya'] ?? 'pustaka') === 'pustaka' ? ' (termasuk Paket Pustaka)' : '') . '.</p>' : '') . '
	' . ($h['status'] !== 'DITOLAK' ? stepper_hki($h) : '') . '
	<div class="kotak-langkah"><h2>Langkah berikutnya</h2>' . $langkah . '</div>
	<div class="dua-kolom">
		<section><h2>Data HKI</h2>' . data_hki($h) . '<h2>Berkas</h2>' . daftar_berkas_hki($hid, false) . '</section>
		<section><h2>Riwayat &amp; pesan</h2>' . form_catatan() . riwayat_hki($hid) . '</section>
	</div>
</section>';
	tampil($h['judul'], $isi, ['panel' => menu_pengaju('/akun/hki')]);
}

/** Kotak kecil memasukkan kode harga khusus di halaman pembayaran HKI. */
function form_kode_hki(): string
{
	return '<details class="kode-bayar"><summary>Punya kode harga khusus?</summary>
		<form method="post" class="formulir formulir--sebaris">' . csrf_field() . '<input type="hidden" name="aksi" value="kode">
			<label for="kode-bayar" class="tersembunyi">Kode harga khusus</label>
			<input id="kode-bayar" name="kode_khusus" maxlength="40" required autocomplete="off" autocapitalize="characters" spellcheck="false" style="text-transform:uppercase" placeholder="mis. MHS2026">
			<button type="submit" class="tombol tombol--kedua">Pakai Kode</button>
		</form>
		<p class="catatan">Biaya menjadi ' . rupiah(harga_hki_penulis()) . ' jika kodenya berlaku. Masukkan kode sebelum membayar.</p>
	</details>';
}

/** Kotak HKI di halaman pengajuan buku (penulis). */
function kotak_hki_pengajuan(array $p): string
{
	if (in_array($p['status'], ['DRAF', 'DITOLAK'], true)) {
		return '';
	}
	$h = hki_pengajuan((int) $p['id']);
	if ($h) {
		return '<div class="kotak-langkah"><h2>HKI (hak cipta)</h2><p>' . label_hki($h['status']) . ' ' . e(STATUS_HKI[$h['status']][1]) . '. <a href="' . e(url('/akun/hki/' . $h['id'])) . '">Lihat permohonan HKI</a></p></div>';
	}
	if (($p['paket'] ?? '') === 'pustaka') {
		return '<div class="kotak-langkah"><h2>HKI (hak cipta)</h2><p>Paket Pustaka sudah termasuk pencatatan hak cipta di DJKI. Isi data pencipta dan unggah berkasnya agar kami bisa mendaftarkannya setelah buku terbit.</p><p><a class="tombol" href="' . e(url('/akun/hki/baru?pengajuan=' . $p['id'])) . '">Isi Data HKI</a></p></div>';
	}
	[$biaya, $jenis] = biaya_hki_untuk((int) $p['pengguna_id'], $p);
	return '<div class="kotak-langkah"><h2>HKI (hak cipta)</h2><p>Lindungi buku Anda dengan pencatatan hak cipta di DJKI. Biaya layanan ' . rupiah($biaya) . ($jenis === 'penulis' ? ' (harga khusus penulis kami)' : '') . '.</p><p><a class="tombol tombol--kedua" href="' . e(url('/akun/hki/baru?pengajuan=' . $p['id'])) . '">Ajukan HKI untuk Buku Ini</a></p></div>';
}

function unduh_berkas_hki(bool $post, string $id): void
{
	$u = wajib_masuk();
	$b = satu('SELECT b.*, h.pengguna_id FROM hki_berkas b JOIN hki h ON h.id = b.hki_id WHERE b.id = ?', [(int) $id]);
	$boleh = $b && ($u['peran'] === 'admin'
		|| (int) $b['pengguna_id'] === (int) $u['id']
		|| ($u['peran'] === 'keuangan' && $b['jenis'] === 'bukti'));
	if (!$boleh) {
		tidak_ditemukan();
	}
	$inline = in_array(strtolower(pathinfo($b['path'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'pdf'], true);
	kirim_berkas($b['path'], $b['nama_asli'], $inline);
}

// ---------------------------------------------------------------------------
// Admin

function admin_hki(bool $post): void
{
	wajib_masuk('admin');
	if ($post) {
		$aksi = $_POST['aksi'] ?? '';
		if ($aksi === 'kode_baru') {
			$kode = strtoupper(trim(input('kode')));
			if (!preg_match('/^[A-Z0-9-]{3,30}$/', $kode)) {
				pesan('Kode harus 3-30 karakter: huruf, angka, atau tanda hubung (mis. MHS2026).', 'galat');
			} elseif (satu('SELECT id FROM hki_kode WHERE kode = ?', [$kode])) {
				pesan('Kode ' . $kode . ' sudah ada.', 'galat');
			} else {
				q('INSERT INTO hki_kode (kode, keterangan, aktif, dibuat) VALUES (?, ?, 1, ?)', [$kode, mb_substr(input('keterangan'), 0, 150), sekarang()]);
				pesan('Kode ' . $kode . ' dibuat. Bagikan ke pemohon yang berhak.');
			}
		} elseif ($aksi === 'kode_aktif') {
			q('UPDATE hki_kode SET aktif = ? WHERE id = ?', [input('aktif') === '1' ? 1 : 0, (int) input('id')]);
			pesan('Status kode diperbarui.');
		}
		arahkan('/admin/hki#kode-khusus');
	}
	$filter = (string) ($_GET['status'] ?? '');
	$cari = trim((string) ($_GET['cari'] ?? ''));
	$sql = "SELECT h.*, u.nama FROM hki h JOIN pengguna u ON u.id = h.pengguna_id WHERE h.status <> 'DRAF'";
	$par = [];
	if (isset(STATUS_HKI[$filter])) {
		$sql = 'SELECT h.*, u.nama FROM hki h JOIN pengguna u ON u.id = h.pengguna_id WHERE h.status = ?';
		$par[] = $filter;
	}
	if ($cari !== '') {
		$sql .= ' AND (h.judul LIKE ? OR u.nama LIKE ?)';
		array_push($par, "%$cari%", "%$cari%");
	}
	$daftar = semua($sql . ' ORDER BY h.diubah DESC', $par);
	$hitung = [];
	foreach (semua('SELECT status, COUNT(*) AS n FROM hki GROUP BY status') as $r) {
		$hitung[$r['status']] = (int) $r['n'];
	}
	$kotak = '';
	foreach (['VERIFIKASI_BAYAR', 'DIPERIKSA', 'PERLU_PERBAIKAN', 'DIAJUKAN', 'SELESAI'] as $k) {
		$n = $hitung[$k] ?? 0;
		$kotak .= '<a class="kotak-status' . ($k === 'DIPERIKSA' && $n ? ' kotak-status--tindakan' : '') . '" href="' . e(url('/admin/hki?status=' . $k)) . '"><span class="kotak-status__angka">' . $n . '</span><span>' . e(STATUS_HKI[$k][0]) . '</span></a>';
	}
	$opsi = '<option value="">Semua (kecuali draf)</option>';
	foreach (STATUS_HKI as $k => [$label]) {
		$opsi .= '<option value="' . $k . '"' . ($k === $filter ? ' selected' : '') . '>' . e($label) . '</option>';
	}
	$baris = '';
	foreach ($daftar as $h) {
		$baris .= '<tr><td><a href="' . e(url('/admin/hki/' . $h['id'])) . '"><strong>' . e($h['judul']) . '</strong></a><br><span class="catatan">' . e(no_hki($h)) . ' · ' . e(nama_jenis_ciptaan($h['jenis_ciptaan'])) . '</span></td><td>' . e($h['nama']) . '</td><td>' . ($h['pengajuan_id'] ? 'Buku' : 'HKI saja') . ' · ' . rupiah($h['biaya']) . '<br><span class="catatan">' . e(label_biaya_hki($h)) . '</span></td><td>' . label_hki($h['status']) . '</td><td class="angka">' . e(tanggal($h['diubah'])) . '</td></tr>';
	}
	$isi = '<section class="panel"><div class="judul-aksi"><h1>Pengajuan HKI</h1><a class="tombol tombol--kedua tombol--kecil" href="' . e(url('/admin/hki/jenis')) . '">' . ikon('atur') . ' Jenis ciptaan</a></div>
	<div class="kotak-status-grid">' . $kotak . '</div>
	<form method="get" class="filter filter--admin"><label class="filter__isian"><span class="tersembunyi">Status</span><select name="status">' . $opsi . '</select></label><label class="filter__isian"><span class="tersembunyi">Cari</span><input type="search" name="cari" placeholder="Judul atau nama pemohon" value="' . e($cari) . '"></label><div class="filter__tombol"><button class="tombol" type="submit">Tampilkan</button></div></form>
	' . ($baris ? '<div class="tabel-wadah"><table class="tabel"><thead><tr><th>Judul</th><th>Pemohon</th><th>Jalur</th><th>Status</th><th>Diperbarui</th></tr></thead><tbody>' . $baris . '</tbody></table></div>' : '<p class="catatan">Tidak ada permohonan HKI.</p>') . '
	<p class="catatan">Harga layanan HKI: umum ' . rupiah(harga_hki()) . ', khusus ' . rupiah(harga_hki_penulis()) . ' (ubah di <a href="' . e(url('/admin/pengaturan?tab=hki')) . '">Pengaturan</a>).</p></section>
	' . kelola_kode_hki();
	tampil('Pengajuan HKI', $isi, ['panel' => menu_admin('/admin/hki')]);
}

/** Daftar kode harga khusus HKI dan formulir membuat kode baru. */
function kelola_kode_hki(): string
{
	$baris = '';
	foreach (semua('SELECT k.*, (SELECT COUNT(*) FROM hki h WHERE h.kode_khusus = k.kode AND h.status <> \'DRAF\') AS dipakai FROM hki_kode k ORDER BY k.aktif DESC, k.dibuat DESC') as $k) {
		$baris .= '<tr><td><strong>' . e($k['kode']) . '</strong></td><td>' . e($k['keterangan']) . '</td><td class="angka">' . (int) $k['dipakai'] . '</td><td>' . ($k['aktif'] ? 'Aktif' : '<span class="catatan">Nonaktif</span>') . '</td><td><form method="post">' . csrf_field() . '<input type="hidden" name="aksi" value="kode_aktif"><input type="hidden" name="id" value="' . (int) $k['id'] . '"><input type="hidden" name="aktif" value="' . ($k['aktif'] ? '0' : '1') . '"><button type="submit" class="tombol tombol--kedua">' . ($k['aktif'] ? 'Nonaktifkan' : 'Aktifkan') . '</button></form></td></tr>';
	}
	return '<section class="panel" id="kode-khusus"><h2>Kode harga khusus</h2>
	<p class="catatan">Bagikan kode ke kerabat, kolega, atau mahasiswa. Pemohon yang mengisi kode aktif di formulir HKI membayar ' . rupiah(harga_hki_penulis()) . ' (harga umum ' . rupiah(harga_hki()) . '). Penulis yang sudah menerbitkan buku di sini mendapat harga ini otomatis tanpa kode. Kode tidak tampil di halaman publik.</p>
	' . ($baris ? '<div class="tabel-wadah"><table class="tabel"><thead><tr><th>Kode</th><th>Untuk</th><th>Dipakai</th><th>Status</th><th></th></tr></thead><tbody>' . $baris . '</tbody></table></div>' : '<p class="catatan">Belum ada kode.</p>') . '
	<form method="post" class="formulir">' . csrf_field() . '<input type="hidden" name="aksi" value="kode_baru">
		<div class="kolom-2"><div><label for="kode">Kode baru</label><input id="kode" name="kode" required maxlength="30" placeholder="mis. MHS2026" style="text-transform:uppercase"></div>
		<div><label for="keterangan">Untuk siapa</label><input id="keterangan" name="keterangan" maxlength="150" placeholder="mis. Mahasiswa kelas Metodologi 2026"></div></div>
		<button type="submit" class="tombol">Buat Kode</button>
	</form></section>';
}

/** Admin: atur daftar jenis ciptaan yang muncul di formulir HKI (tampilkan/sembunyikan, tambah, hapus). */
function admin_jenis_ciptaan(bool $post): void
{
	wajib_masuk('admin');
	$atur = jenis_ciptaan_atur();
	if ($post) {
		$aksi = $_POST['aksi'] ?? '';
		if (isset($_POST['hapus'])) {
			$k = (string) $_POST['hapus'];
			foreach ($atur['daftar'] as $jenis => $sub) {
				if (isset($sub[$k])) {
					$atur['arsip'][$k] = $sub[$k]['nama'] . ' (' . $jenis . ')';
					pesan('"' . $sub[$k]['nama'] . '" dihapus dari daftar. Permohonan lama yang memakainya tetap terbaca.');
					unset($atur['daftar'][$jenis][$k]);
					if (!$atur['daftar'][$jenis]) {
						unset($atur['daftar'][$jenis]);
					}
					break;
				}
			}
			simpan_jenis_ciptaan($atur);
		} elseif ($aksi === 'simpan') {
			$tampil = array_flip(array_map('strval', (array) ($_POST['tampil'] ?? [])));
			foreach ($atur['daftar'] as $jenis => $sub) {
				foreach ($sub as $k => $d) {
					$atur['daftar'][$jenis][$k]['tampil'] = isset($tampil[(string) $k]);
				}
			}
			simpan_jenis_ciptaan($atur);
			pesan('Daftar jenis ciptaan disimpan.');
		} elseif ($aksi === 'tambah') {
			$nama = trim(preg_replace('/\s+/', ' ', mb_substr(input('nama'), 0, 100)));
			$jenis = trim(preg_replace('/\s+/', ' ', mb_substr(input('jenis_baru'), 0, 80)));
			if ($jenis === '') {
				$jenis = input('jenis');
				if (!isset($atur['daftar'][$jenis])) {
					$jenis = '';
				}
			}
			if ($nama === '' || $jenis === '') {
				pesan('Isi nama sub-jenis dan pilih (atau tulis) jenis ciptaannya.', 'galat');
			} elseif (in_array(mb_strtolower($nama), array_map(fn ($d) => mb_strtolower($d['nama']), $atur['daftar'][$jenis] ?? []), true)) {
				pesan('"' . $nama . '" sudah ada di jenis ' . $jenis . '.', 'galat');
			} else {
				$dasar = substr(trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($nama)), '_'), 0, 24) ?: 'jenis';
				if (ctype_digit($dasar)) {
					$dasar = 'j_' . $dasar;
				}
				$terpakai = array_flip(array_merge(array_keys(jenis_ciptaan_daftar(true)), array_keys($atur['arsip']), array_keys(JENIS_CIPTAAN_LAMA), array_column(semua('SELECT DISTINCT jenis_ciptaan FROM hki'), 'jenis_ciptaan')));
				$k = $dasar;
				for ($i = 2; isset($terpakai[$k]); $i++) {
					$k = $dasar . '_' . $i;
				}
				$atur['daftar'][$jenis][$k] = ['nama' => $nama, 'tampil' => true];
				simpan_jenis_ciptaan($atur);
				pesan('"' . $nama . '" ditambahkan ke jenis ' . $jenis . '.');
			}
		} elseif ($aksi === 'pulihkan') {
			foreach (jenis_ciptaan_daftar(true) as $k => [$jenis, $nama]) {
				$atur['arsip'][$k] = $nama . ' (' . $jenis . ')';
			}
			simpan_pengaturan('hki_jenis_ciptaan', '');
			$baku = jenis_ciptaan_atur(true);
			$baku['arsip'] = array_diff_key($atur['arsip'], jenis_ciptaan_daftar(true));
			simpan_jenis_ciptaan($baku);
			pesan('Daftar dikembalikan ke daftar bawaan DJKI.');
		}
		arahkan('/admin/hki/jenis');
	}
	$dipakai = [];
	foreach (semua("SELECT jenis_ciptaan, COUNT(*) AS n FROM hki WHERE status <> 'DRAF' GROUP BY jenis_ciptaan") as $r) {
		$dipakai[$r['jenis_ciptaan']] = (int) $r['n'];
	}
	$total = count(jenis_ciptaan_daftar(true));
	$aktif = count(jenis_ciptaan_daftar());
	$kartu = '';
	$opsi_jenis = '';
	foreach ($atur['daftar'] as $jenis => $sub) {
		$opsi_jenis .= '<option value="' . e($jenis) . '">' . e($jenis) . '</option>';
		$baris = '';
		foreach ($sub as $k => $d) {
			$k = (string) $k;
			$n = $dipakai[$k] ?? 0;
			$baris .= '<li class="jenis-hki__baris"><label><input type="checkbox" name="tampil[]" value="' . e($k) . '"' . (!empty($d['tampil']) ? ' checked' : '') . '> <span>' . e($d['nama']) . '</span>' . ($n ? ' <span class="catatan">· ' . $n . ' permohonan</span>' : '') . '</label>'
				. '<button type="submit" name="hapus" value="' . e($k) . '" class="ikon-tombol ikon-tombol--hapus" title="Hapus ' . e($d['nama']) . '" aria-label="Hapus ' . e($d['nama']) . '" formnovalidate onclick="return confirm(\'Hapus ' . e(addslashes($d['nama'])) . ' dari daftar?\')">' . ikon('hapus') . '</button></li>';
		}
		$kartu .= '<div class="kartu-atur jenis-hki"><h3>' . e($jenis) . ' <span class="catatan">(' . count(array_filter($sub, fn ($d) => !empty($d['tampil']))) . '/' . count($sub) . ' tampil)</span></h3>'
			. '<p class="jenis-hki__semua"><button type="button" class="tautan-tombol" data-centang="1">Tampilkan semua</button> · <button type="button" class="tautan-tombol" data-centang="0">Sembunyikan semua</button></p>'
			. '<ul class="jenis-hki__daftar">' . $baris . '</ul></div>';
	}
	$isi = '<section class="panel">
	<p><a href="' . e(url('/admin/hki')) . '">← Pengajuan HKI</a></p>
	<h1>Jenis ciptaan HKI</h1>
	<p class="catatan">Pilihan yang dicentang muncul di kotak <strong>Jenis ciptaan</strong> pada formulir Ajukan HKI. Hapus centang untuk menyembunyikan sementara, atau tekan ikon tong sampah untuk menghapus. Permohonan lama tetap menampilkan jenis ciptaannya walau pilihannya disembunyikan atau dihapus. ' . $aktif . ' dari ' . $total . ' pilihan sedang tampil.</p>
	<form method="post" class="formulir-atur" data-ubah>' . csrf_field() . '<input type="hidden" name="aksi" value="simpan">
		<div class="kisi-atur kisi-atur--2">' . ($kartu ?: '<p class="catatan">Daftar kosong. Tambahkan jenis ciptaan di bawah.</p>') . '</div>
		<div class="bilah-simpan"><span>Ada perubahan yang belum disimpan.</span><button type="submit" class="tombol tombol--kecil">Simpan</button></div>
	</form>
	</section>
	<section class="panel" id="tambah-jenis"><h2>Tambah pilihan</h2>
	<form method="post" class="formulir">' . csrf_field() . '<input type="hidden" name="aksi" value="tambah">
		<label for="nama">Nama sub-jenis ciptaan *</label>
		<input id="nama" name="nama" required maxlength="100" placeholder="mis. Buku Cerita Anak">
		<div class="kolom-2"><div><label for="jenis">Masuk ke jenis</label><select id="jenis" name="jenis">' . $opsi_jenis . '</select></div>
		<div><label for="jenis_baru">atau jenis baru</label><input id="jenis_baru" name="jenis_baru" maxlength="80" placeholder="Kosongkan bila memakai jenis yang ada"></div></div>
		<button type="submit" class="tombol">' . ikon('tambah') . ' Tambahkan</button>
	</form>
	<form method="post" class="jenis-hki__pulih">' . csrf_field() . '<input type="hidden" name="aksi" value="pulihkan"><button type="submit" class="tautan-tombol" onclick="return confirm(\'Kembalikan daftar ke bawaan DJKI? Pilihan tambahan akan hilang dari formulir.\')">Kembalikan ke daftar bawaan DJKI</button></form>
	</section>
	<script>document.querySelectorAll("form[data-ubah]").forEach(function(f){var t=function(){f.classList.add("berubah")};f.addEventListener("input",t);f.addEventListener("change",t);});
	document.querySelectorAll("[data-centang]").forEach(function(b){b.addEventListener("click",function(){var on=b.dataset.centang==="1";b.closest(".jenis-hki").querySelectorAll("input[type=checkbox]").forEach(function(c){c.checked=on;});b.closest("form").classList.add("berubah");});});</script>';
	tampil('Jenis ciptaan HKI', $isi, ['panel' => menu_admin('/admin/hki')]);
}

/** Teks siap salin untuk mengisi formulir e-Hak Cipta DJKI. */
function teks_djki(array $h): string
{
	$t = "Jenis ciptaan: " . (jenis_ciptaan_daftar()[$h['jenis_ciptaan']][0] ?? nama_jenis_ciptaan($h['jenis_ciptaan'])) . (isset(jenis_ciptaan_daftar()[$h['jenis_ciptaan']]) ? "\nSub-jenis ciptaan: " . nama_jenis_ciptaan($h['jenis_ciptaan'], false) : '') . "\nJudul: {$h['judul']}\nUraian: {$h['uraian']}\n"
		. 'Tanggal diumumkan: ' . ($h['tanggal_umum'] ? date('d-m-Y', strtotime($h['tanggal_umum'])) : '-') . "\nTempat diumumkan: {$h['tempat_umum']}\n";
	foreach (pencipta_hki($h) as $i => $p) {
		$t .= "\nPencipta " . ($i + 1) . "\n" . teks_orang($p);
	}
	$pm = pemegang_hki($h);
	$t .= "\nPemegang hak cipta: " . ($pm ? ($pm['jenis'] === 'badan' ? 'badan hukum' : 'perorangan') . "\n" . teks_orang($pm) : "sama dengan pencipta\n");
	return $t;
}

/** Tanggal bentuk panjang, mis. 31 Mei 2024. */
function tanggal_panjang(string $ymd): string
{
	$ts = $ymd !== '' ? strtotime($ymd) : false;
	if (!$ts) {
		return '';
	}
	$bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
	return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Isi berkas Word "Data Pencipta dan Pemegang Hak Karya" untuk satu permohonan,
 * mengikuti templat penerbit (data karya, data tiap pencipta + foto KTP/NPWP,
 * dan data pemegang hak bila berbeda dengan pencipta).
 */
function docx_data_hki(array $h): string
{
	$urutan = ['pertama', 'kedua', 'ketiga', 'keempat', 'kelima', 'keenam', 'ketujuh', 'kedelapan', 'kesembilan', 'kesepuluh'];
	$ktp_gabungan = berkas_hki((int) $h['id'], 'ktp');
	$nilai = fn ($v) => ($v = trim((string) $v)) === '' ? '-' : $v;
	$foto = function (array $p, string $k) use ($ktp_gabungan): array {
		$b = foto_orang($p, $k);
		if ($b) {
			$file = DATA_DIR . '/berkas/' . $b['path'];
			return Docx::siapkan_gambar($file) ? ['gambar' => $file] : ['catatan' => 'Berkas ' . strtoupper(pathinfo($b['path'], PATHINFO_EXTENSION)) . ' tersimpan di website: ' . $b['nama_asli']];
		}
		if ($k === 'ktp' && $ktp_gabungan) {
			return ['catatan' => 'Lihat berkas KTP gabungan di website: ' . $ktp_gabungan['nama_asli']];
		}
		return ['catatan' => $k === 'npwp' ? 'Tidak ada' : 'Belum diunggah'];
	};
	$baris_orang = function (array $p, bool $badan) use ($nilai, $foto): array {
		return [
			['Nama lengkap', $nilai($p['nama'] ?? '')],
			[$badan ? 'NIK / NIB' : 'NIK', $nilai($p['nik'] ?? '')],
			['Email', $nilai($p['email'] ?? '')],
			['No. HP', $nilai($p['hp'] ?? '')],
			['Jenis Kelamin', $badan ? '-' : $nilai($p['jenis_kelamin'] ?? '')],
			['No. NPWP', $nilai($p['npwp'] ?? '')],
			['Alamat Lengkap', $nilai($p['alamat'] ?? '')],
			['Negara', $nilai($p['kewarganegaraan'] ?? 'Indonesia')],
			['Provinsi', $nilai($p['provinsi'] ?? '')],
			['Kabupaten/kota', $nilai($p['kabupaten'] ?? '')],
			['Kecamatan', $nilai($p['kecamatan'] ?? '')],
			['Kelurahan/Desa', $nilai($p['kelurahan'] ?? '')],
			['Kode Pos', $nilai($p['kode_pos'] ?? '')],
		];
	};

	$pm = pemegang_hki($h);
	$d = (new Docx())->judul('DATA KARYA')->paragraf()->tabel([
		['Judul Karya', $nilai($h['judul'])],
		['Jenis Ciptaan', $nilai(nama_jenis_ciptaan($h['jenis_ciptaan']))],
		['Tanggal terbit karya', $nilai(tanggal_panjang((string) $h['tanggal_umum']))],
		['Tempat terbit karya', $nilai($h['tempat_umum'])],
		['Deskripsi Karya', $nilai($h['uraian'])],
	]);
	foreach (pencipta_hki($h) as $i => $p) {
		$d->paragraf()->subjudul('DATA PENCIPTA')->subjudul('Nama ' . ($urutan[$i] ?? 'ke-' . ($i + 1)))->paragraf()
			->tabel([...$baris_orang($p, false),
				['Pemegang Hak cipta', $pm ? 'Tidak' : 'Ya'],
				['Foto KTP', $foto($p, 'ktp')],
				['Foto NPWP', $foto($p, 'npwp')],
			]);
	}
	if ($pm) {
		$badan = ($pm['jenis'] ?? '') === 'badan';
		$d->paragraf()->subjudul('DATA PEMEGANG HAK KARYA')->subjudul('Nama pertama' . ($badan ? ' (badan hukum/instansi)' : ''))->paragraf()
			->tabel([...$baris_orang($pm, $badan), ['Foto KTP', $foto($pm, 'ktp')], ['Foto NPWP', $foto($pm, 'npwp')]]);
	}
	$d->paragraf()->paragraf(no_hki($h) . ' · diunduh ' . tanggal(sekarang()) . ' dari ' . $GLOBALS['SITUS']['nama'] . '. File ini tetap dalam format Word (doc), jangan dijadikan PDF.', true);
	return $d->hasil();
}

/** Admin: unduh data pencipta & pemegang hak sebagai berkas Word. */
function unduh_data_hki(bool $post, string $id): void
{
	wajib_masuk('admin');
	$h = satu('SELECT * FROM hki WHERE id = ?', [(int) $id]);
	if (!$h) {
		tidak_ditemukan();
	}
	if (!Docx::tersedia()) {
		pesan('Server belum mendukung pembuatan berkas Word (ekstensi PHP zip belum aktif). Aktifkan di hPanel → Konfigurasi PHP → Ekstensi → zip.', 'galat');
		arahkan('/admin/hki/' . (int) $h['id']);
	}
	$isi = docx_data_hki($h);
	$judul = trim((string) preg_replace('/[^\p{L}\p{N} ._-]+/u', '', $h['judul'])) ?: 'HKI';
	$nama = 'DATA PENCIPTA DAN PEMEGANG HAK KARYA - ' . mb_substr($judul, 0, 80) . ' (' . no_hki($h) . ').docx';
	header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
	header('Content-Length: ' . strlen($isi));
	header('X-Content-Type-Options: nosniff');
	header("Content-Disposition: attachment; filename=\"" . preg_replace('/[^\x20-\x7E]/', '', str_replace('"', '', $nama)) . "\"; filename*=UTF-8''" . rawurlencode($nama));
	header('Cache-Control: private, no-store');
	echo $isi;
	exit;
}

function teks_orang(array $p): string
{
	$t = '';
	foreach (KOLOM_PENCIPTA as $k => $label) {
		$t .= $label . ': ' . ($p[$k] ?? '') . "\n";
	}
	return $t;
}

function admin_hki_detail(bool $post, string $id): void
{
	$admin = wajib_masuk('admin');
	$h = satu('SELECT * FROM hki WHERE id = ?', [(int) $id]);
	if (!$h) {
		tidak_ditemukan();
	}
	$h = segarkan_biaya_hki($h);
	$hid = (int) $h['id'];
	$aid = (int) $admin['id'];

	if ($post) {
		$aksi = $_POST['aksi'] ?? '';
		$catatan = mb_substr(input('catatan'), 0, 2000);
		$s = $h['status'];
		try {
			if ($aksi === 'catatan' && input('isi') !== '') {
				catat_hki($hid, $aid, mb_substr(input('isi'), 0, 3000));
				notif_hki($h, 'Pesan dari admin: ' . mb_substr(input('isi'), 0, 200));
				q('UPDATE hki SET diubah = ? WHERE id = ?', [sekarang(), $hid]);
				$pemilik = satu('SELECT * FROM pengguna WHERE id = ?', [$h['pengguna_id']]);
				kirim_email($pemilik['email'], 'Pesan baru untuk HKI "' . $h['judul'] . '"', "Halo {$pemilik['nama']},\n\nAdmin " . $GLOBALS['SITUS']['nama'] . " mengirim pesan:\n\n" . input('isi') . "\n\nBalas di: " . url_absolut("/akun/hki/$hid"));
				pesan('Pesan terkirim.');
			} elseif ($aksi === 'ubah_biaya') {
				ubah_biaya_hki($h, (int) preg_replace('/\D/', '', input('biaya_baru')), mb_substr(input('alasan_biaya'), 0, 500));
				pesan('Biaya permohonan diperbarui. Pemohon sudah diberi tahu.');
			} elseif (in_array($aksi, ['terima_bayar', 'tolak_bayar'], true) && $s === 'VERIFIKASI_BAYAR') {
				verifikasi_hki($h, $aksi === 'terima_bayar', $catatan);
				pesan('Status pembayaran diperbarui.');
			} elseif ($aksi === 'perbaikan' && in_array($s, ['DIPERIKSA', 'DIAJUKAN'], true)) {
				if ($catatan === '') {
					throw new RuntimeException('Tulis catatan perbaikan untuk pemohon.');
				}
				ubah_status_hki($h, 'PERLU_PERBAIKAN', $catatan);
				pesan('Permintaan perbaikan dikirim ke pemohon.');
			} elseif ($aksi === 'diajukan' && $s === 'DIPERIKSA') {
				$nomor = mb_substr(input('nomor_permohonan'), 0, 60);
				$tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', input('tanggal_permohonan')) ? input('tanggal_permohonan') : date('Y-m-d');
				if ($nomor === '') {
					throw new RuntimeException('Isi nomor permohonan dari DJKI.');
				}
				q('UPDATE hki SET nomor_permohonan = ?, tanggal_permohonan = ? WHERE id = ?', [$nomor, $tgl, $hid]);
				ubah_status_hki($h, 'DIAJUKAN', 'Nomor permohonan DJKI: ' . $nomor . '.');
				pesan('Permohonan ditandai sudah diajukan ke DJKI.');
			} elseif ($aksi === 'sertifikat' && in_array($s, ['DIAJUKAN', 'SELESAI'], true)) {
				$nomor = mb_substr(input('nomor_pencatatan'), 0, 60);
				if ($nomor === '') {
					throw new RuntimeException('Isi nomor pencatatan pada sertifikat.');
				}
				$bid = simpan_unggahan_hki('sertifikat', 'sertifikat', $hid);
				if (!$bid && !berkas_hki($hid, 'sertifikat')) {
					throw new RuntimeException('Unggah file sertifikat hak cipta.');
				}
				q('UPDATE hki SET nomor_pencatatan = ? WHERE id = ?', [$nomor, $hid]);
				if ($s === 'DIAJUKAN') {
					ubah_status_hki($h, 'SELESAI', 'Nomor pencatatan: ' . $nomor . '. Sertifikat bisa diunduh.');
					pesan('Sertifikat tersimpan. Pemohon sudah diberi tahu.');
				} else {
					catat_hki($hid, $aid, 'Data sertifikat diperbarui (nomor pencatatan ' . $nomor . ').', true);
					pesan('Data sertifikat diperbarui.');
				}
			} elseif ($aksi === 'mundur') {
				$tujuan = (string) ($_POST['tahap_tujuan'] ?? '');
				$alasan = mb_substr(input('alasan_mundur'), 0, 2000);
				if (!isset(tahap_mundur_hki($s)[$tujuan])) {
					throw new RuntimeException('Pilih tahap tujuan yang tersedia.');
				}
				if ($alasan === '') {
					throw new RuntimeException('Tulis alasannya agar pemohon tahu apa yang perlu diperbaiki.');
				}
				ubah_status_hki($h, $tujuan, 'Dikembalikan admin dari tahap "' . STATUS_HKI[$s][0] . '". Alasan: ' . $alasan);
				pesan('Permohonan dikembalikan ke tahap "' . STATUS_HKI[$tujuan][0] . '". Pemohon sudah diberi tahu.');
			} elseif ($aksi === 'tolak' && !in_array($s, ['SELESAI', 'DITOLAK'], true)) {
				if ($catatan === '') {
					throw new RuntimeException('Tulis alasan penolakan.');
				}
				ubah_status_hki($h, 'DITOLAK', $catatan);
				pesan('Permohonan HKI ditolak.');
			}
		} catch (RuntimeException $ex) {
			pesan($ex->getMessage(), 'galat');
		}
		arahkan('/admin/hki/' . $hid);
	}

	$pemohon = satu('SELECT * FROM pengguna WHERE id = ?', [$h['pengguna_id']]);
	$pj = $h['pengajuan_id'] ? satu('SELECT * FROM pengajuan WHERE id = ?', [$h['pengajuan_id']]) : null;
	$buku = $pj && $pj['buku_id'] ? satu('SELECT * FROM buku WHERE id = ?', [$pj['buku_id']]) : null;
	$form = fn (string $aksi, string $isi, string $tombol, string $kelas = 'tombol', bool $unggah = false) => '<form method="post" class="formulir"' . ($unggah ? ' enctype="multipart/form-data"' : '') . '>' . csrf_field() . '<input type="hidden" name="aksi" value="' . $aksi . '">' . $isi . '<button type="submit" class="' . $kelas . '">' . $tombol . '</button></form>';
	$catatan_input = fn (string $label, string $id) => '<label for="' . $id . '">' . $label . '</label><textarea id="' . $id . '" name="catatan" rows="3"></textarea>';
	$bukti = $h['bukti_berkas_id'] ? '<p>Nominal: <strong>' . rupiah($h['biaya']) . '</strong> · diunggah ' . e(tanggal($h['bukti_dibuat'])) . '</p><p><a class="tombol tombol--kedua" href="' . e(url('/hki/berkas/' . $h['bukti_berkas_id'])) . '" target="_blank">' . ikon('unduh') . ' Lihat bukti bayar</a></p>' : '';
	$form_sertifikat = fn (string $tombol) => $form('sertifikat', '<div class="kolom-2"><div><label for="nomor_pencatatan">Nomor pencatatan</label><input id="nomor_pencatatan" name="nomor_pencatatan" required value="' . e($h['nomor_pencatatan']) . '" placeholder="mis. 000123456"></div><div><label for="sertifikat">File sertifikat <span class="catatan">(PDF/JPG/PNG, maks. 10 MB)</span></label><input type="file" id="sertifikat" name="sertifikat" accept=".pdf,.jpg,.jpeg,.png"' . (berkas_hki($hid, 'sertifikat') ? '' : ' required') . '></div></div>', $tombol, 'tombol', true);

	$belum_terbit = $pj && !in_array($pj['status'], ['MENUNGGU_BAYAR_2', 'VERIFIKASI_BAYAR_2', 'LUNAS', 'SELESAI'], true);
	$aksi = match ($h['status']) {
		'DRAF' => '<p>Pemohon belum mengirim formulir.</p>',
		'MENUNGGU_BAYAR' => '<p>Menunggu pemohon membayar ' . rupiah($h['biaya']) . '.</p>',
		'VERIFIKASI_BAYAR' => '<p>Bukti bayar menunggu verifikasi <strong>bagian keuangan</strong> di <a href="' . e(url('/keuangan')) . '">Panel Keuangan</a>.</p>' . $bukti
			. '<details><summary>Verifikasi sendiri sebagai admin</summary><p class="catatan">Gunakan hanya jika bagian keuangan berhalangan.</p><div class="aksi-baris">' . $form('terima_bayar', '', 'Terima Pembayaran')
			. '<details><summary>Tolak bukti bayar</summary>' . $form('tolak_bayar', $catatan_input('Alasan (dikirim ke pemohon)', 'c-tolak-bayar'), 'Tolak Bukti', 'tombol tombol--bahaya') . '</details></div></details>',
		'DIPERIKSA' => ($belum_terbit ? '<p class="pesan pesan--info">Buku "' . e($pj['judul']) . '" belum terbit (' . e(STATUS[$pj['status']][0]) . '). Sebaiknya HKI didaftarkan setelah ISBN keluar.</p>' : '')
			. '<p>Periksa data dan berkas, lalu daftarkan di <a href="https://e-hakcipta.dgip.go.id" target="_blank" rel="noopener">e-hakcipta.dgip.go.id</a>. Setelah terdaftar, isi nomor permohonannya di sini.</p>'
			. $form('diajukan', '<div class="kolom-2"><div><label for="nomor_permohonan">Nomor permohonan DJKI</label><input id="nomor_permohonan" name="nomor_permohonan" required value="' . e((string) $h['nomor_permohonan']) . '" placeholder="mis. EC00202612345"></div><div><label for="tanggal_permohonan">Tanggal permohonan</label><input type="date" id="tanggal_permohonan" name="tanggal_permohonan" value="' . e($h['tanggal_permohonan'] ? date('Y-m-d', strtotime($h['tanggal_permohonan'])) : date('Y-m-d')) . '"></div></div>', 'Tandai Sudah Diajukan ke DJKI')
			. '<details><summary>Minta perbaikan ke pemohon</summary>' . $form('perbaikan', $catatan_input('Catatan perbaikan', 'c-perbaikan'), 'Kirim Permintaan Perbaikan', 'tombol tombol--kedua') . '</details>',
		'PERLU_PERBAIKAN' => '<p>Menunggu pemohon mengirim perbaikan.</p>',
		'DIAJUKAN' => '<p>Terdaftar di DJKI dengan nomor <strong>' . e($h['nomor_permohonan']) . '</strong>. Setelah sertifikat terbit, unggah di sini.</p>' . $form_sertifikat('Simpan Sertifikat &amp; Selesaikan'),
		'SELESAI' => '<p>Sertifikat terbit. Nomor pencatatan: <strong>' . e($h['nomor_pencatatan']) . '</strong>.</p><details><summary>Ganti file atau nomor sertifikat</summary>' . $form_sertifikat('Perbarui Sertifikat') . '</details>',
		'DITOLAK' => '<p>Permohonan ditolak.</p>',
		default => '',
	};
	if (in_array($h['status'], ['DRAF', 'MENUNGGU_BAYAR'], true)) {
		$aksi .= '<details><summary>Ubah biaya permohonan ini</summary><p class="catatan">Biaya sekarang <strong>' . rupiah($h['biaya']) . '</strong> (' . e(label_biaya_hki($h)) . '). Perubahan hanya berlaku untuk permohonan ini, dicatat di Riwayat, dan diberitahukan ke pemohon. Isi Rp0 untuk membebaskan biaya.</p>'
			. $form('ubah_biaya', '<label for="biaya_baru">Biaya baru (Rp)</label><input id="biaya_baru" name="biaya_baru" inputmode="numeric" data-rupiah required value="' . e((string) $h['biaya']) . '"><label for="alasan_biaya">Alasan (dikirim ke pemohon)</label><textarea id="alasan_biaya" name="alasan_biaya" rows="2" required placeholder="mis. Potongan untuk penulis yang menerbitkan lebih dari satu buku"></textarea>', 'Simpan Biaya Baru', 'tombol tombol--kedua') . '</details>';
	}
	$aksi .= form_mundur(tahap_mundur_hki($h['status']), 'pemohon');
	if (!in_array($h['status'], ['SELESAI', 'DITOLAK'], true)) {
		$aksi .= '<details class="bahaya"><summary>Tolak permohonan</summary>' . $form('tolak', $catatan_input('Alasan penolakan (dikirim ke pemohon)', 'c-tolak'), 'Tolak Permohonan', 'tombol tombol--bahaya') . '</details>';
	}

	// Daftar periksa berkas
	$cek = [['Surat pernyataan hak cipta', 'pernyataan'], ['Contoh ciptaan', 'contoh']];
	if (pemegang_hki($h)) {
		$cek[] = ['Surat pengalihan hak cipta', 'pengalihan'];
	}
	$li = '';
	$ktp_gabungan = berkas_hki($hid, 'ktp');
	foreach (pencipta_hki($h) as $i => $p) {
		$b = foto_orang($p, 'ktp') ?: $ktp_gabungan;
		$li .= '<li class="' . ($b ? 'ada' : 'belum') . '"><span class="periksa__tanda" aria-hidden="true">' . ($b ? '✓' : '') . '</span><span>KTP ' . e($p['nama'] ?: 'pencipta ' . ($i + 1))
			. ($b ? ' · <a href="' . e(url('/hki/berkas/' . $b['id'])) . '">' . e($b['nama_asli']) . '</a>' : ' · <em>belum ada</em>') . '</span></li>';
	}
	foreach ($cek as [$label, $j]) {
		$b = berkas_hki($hid, $j);
		$tautan = $j === 'contoh' && !$b && $h['tautan_contoh'] ? '<a href="' . e($h['tautan_contoh']) . '" target="_blank" rel="noopener">tautan</a>' : '';
		$ok = $b || $tautan;
		$li .= '<li class="' . ($ok ? 'ada' : 'belum') . '"><span class="periksa__tanda" aria-hidden="true">' . ($ok ? '✓' : '') . '</span><span>' . e($label)
			. ($b ? ' · <a href="' . e(url('/hki/berkas/' . $b['id'])) . '">' . e($b['nama_asli']) . '</a>' : ($tautan ? ' · ' . $tautan : ' · <em>belum ada</em>')) . '</span></li>';
	}

	$isi = '<section class="panel">
	<p><a href="' . e(url('/admin/hki')) . '">← Semua permohonan HKI</a></p>
	<div class="judul-baris"><h1>' . e($h['judul']) . '</h1>' . label_hki($h['status']) . '</div>
	' . ($h['status'] !== 'DITOLAK' ? stepper_hki($h) : '') . '
	<div class="kotak-langkah kotak-langkah--admin"><h2>Tindakan</h2>' . $aksi . '</div>
	<div class="kotak-langkah"><div class="judul-aksi"><h2>Berkas HKI</h2><a class="tombol tombol--kecil" href="' . e(url('/admin/hki/' . $hid . '/data.docx')) . '">' . ikon('unduh') . ' Unduh Data Pencipta (.docx)</a></div><ul class="periksa">' . $li . '</ul>
		<details><summary>Salin data untuk formulir DJKI</summary><textarea class="salin-djki" rows="14" readonly onclick="this.select()">' . e(teks_djki($h)) . '</textarea></details></div>
	<div class="dua-kolom">
		<section><h2>Pemohon</h2><dl class="data-ringkas">
			<div><dt>Nama</dt><dd>' . e($pemohon['nama']) . '</dd></div>
			<div><dt>Email</dt><dd>' . e($pemohon['email']) . '</dd></div>
			<div><dt>WhatsApp</dt><dd><a href="https://wa.me/' . e(preg_replace('/^0/', '62', (string) preg_replace('/\D/', '', $pemohon['whatsapp']))) . '" target="_blank">' . e($pemohon['whatsapp']) . '</a></dd></div>
			' . ($pj ? '<div><dt>Buku</dt><dd><a href="' . e(url('/admin/pengajuan/' . $pj['id'])) . '">' . e($pj['judul']) . '</a> · ' . e(STATUS[$pj['status']][0] ?? $pj['status']) . ($buku && $buku['isbn'] ? ' · ISBN ' . e($buku['isbn']) : '') . '</dd></div>' : '<div><dt>Jalur</dt><dd>Layanan HKI saja</dd></div>') . '
		</dl>
		<h2>Data HKI</h2>' . data_hki($h) . '
		<h2>Semua berkas</h2>' . daftar_berkas_hki($hid, true) . '</section>
		<section><h2>Riwayat &amp; pesan</h2>' . form_catatan() . riwayat_hki($hid) . '</section>
	</div>
</section>';
	tampil($h['judul'], $isi, ['panel' => menu_admin('/admin/hki')]);
}
