<?php
// Panel pengaju (penulis): daftar pengajuan, formulir, detail, pembayaran.

declare(strict_types=1);

const URUTAN_STATUS = ['DRAF', 'MENUNGGU_BAYAR_1', 'VERIFIKASI_BAYAR_1', 'DITINJAU', 'PROSES_ISBN', 'MENUNGGU_BAYAR_2', 'VERIFIKASI_BAYAR_2', 'LUNAS', 'SELESAI'];

const TAHAP_TAMPIL = [
	['Kirim naskah', ['DRAF']],
	['Biaya awal', ['MENUNGGU_BAYAR_1', 'VERIFIKASI_BAYAR_1']],
	['Redaksi', ['DITINJAU', 'PERLU_REVISI']],
	['Proses ISBN', ['PROSES_ISBN']],
	['Pelunasan', ['MENUNGGU_BAYAR_2', 'VERIFIKASI_BAYAR_2']],
	['Cetak & kirim', ['LUNAS', 'SELESAI']],
];

/** Target waktu kerja tiap tahap (sesuai SOP), tampil di bawah stepper. Bisa diubah di Admin → Pengaturan. */
const WAKTU_TAHAP_BUKU = [
	'Oleh penulis',
	'1 hari kerja',
	'6 hari kerja',
	'7–18 hari kerja',
	'1 hari kerja',
	'11–18 hari kerja',
];

function waktu_tahap(string $jenis, int $i, string $bawaan): string
{
	return trim(pengaturan('waktu_' . $jenis . '_' . $i, $bawaan));
}

function label_waktu_tahap(string $teks): string
{
	return $teks === '' ? '' : '<small class="stepper__waktu">' . e($teks) . '</small>';
}


function pengajuan_milik(int $id, array $u): array
{
	$p = satu('SELECT * FROM pengajuan WHERE id = ?', [$id]);
	if (!$p || ((int) $p['pengguna_id'] !== (int) $u['id'] && $u['peran'] !== 'admin')) {
		tidak_ditemukan();
	}
	return $p;
}

function pengaju_daftar(bool $post): void
{
	$u = wajib_masuk();
	if ($u['peran'] !== 'pengaju') {
		arahkan(beranda_peran($u['peran']));
	}
	$daftar = semua('SELECT * FROM pengajuan WHERE pengguna_id = ? ORDER BY diubah DESC', [$u['id']]);
	if (!$daftar) {
		$isi = '<section class="panel kosong"><h1>Belum ada pengajuan</h1><p>Ajukan naskah buku Anda untuk diterbitkan oleh ' . e($GLOBALS['SITUS']['nama']) . '.</p><p class="tombol-baris"><a class="tombol" href="' . e(url('/akun/pengajuan/baru')) . '">Ajukan Buku Baru</a> <a class="tombol tombol--kedua" href="' . e(url('/akun/hki/baru')) . '">Ajukan HKI</a></p></section>';
	} else {
		$baris = '';
		foreach ($daftar as $p) {
			$baris .= baris_pengajuan_penulis($p);
		}
		$isi = '<section class="panel"><div class="judul-baris"><h1>Pengajuan Saya</h1><div class="tombol-baris"><a class="tombol tombol--kedua" href="' . e(url('/akun/hki/baru')) . '">Ajukan HKI</a><a class="tombol" href="' . e(url('/akun/pengajuan/baru')) . '">Ajukan Buku Baru</a></div></div><ul class="daftar-pengajuan">' . $baris . '</ul></section>';
	}
	tampil('Pengajuan Saya', $isi, ['panel' => menu_pengaju('/akun')]);
}

/** Satu kartu di daftar "Pengajuan Saya": sampul, ringkasan, tahap + waktu kerja, pembayaran, HKI, dan tombol tindakan. */
function baris_pengajuan_penulis(array $p): string
{
	$s = $p['status'];
	$giliran = STATUS[$s][2] === 'pengaju';
	$link = url('/akun/pengajuan/' . $p['id']);
	// Sampul: dari katalog bila sudah ada halaman buku, selain itu dari berkas unggahan.
	$buku = $p['buku_id'] ? satu('SELECT sampul FROM buku WHERE id = ?', [$p['buku_id']]) : null;
	$b = berkas_terakhir((int) $p['id'], 'sampul');
	$src = ($buku['sampul'] ?? '') !== '' ? url($buku['sampul']) : ($b ? url('/berkas/' . $b['id']) : '');
	$sampul = $src !== '' ? '<img src="' . e($src) . '" alt="" loading="lazy">' : '<span class="kartu-pengajuan__tanpa-sampul">' . ikon('buku') . '</span>';

	// Ringkasan buku
	$format = FORMAT_TERBIT[$p['format_terbit'] ?? ''][0] ?? 'Buku cetak';
	$eks = (int) ($p['jumlah_cetak'] ?: $p['jumlah_cetak_diminta']);
	$ringkas = [nama_paket((string) $p['paket']), $format];
	if (($p['format_terbit'] ?? '') !== 'ebook' && $eks > 0) {
		$ringkas[] = $eks . ' eksemplar';
	}

	// Tahap dan waktu kerja
	$tahap = '';
	if ($s === 'DITOLAK') {
		$tahap = '<span class="kartu-pengajuan__tahap">Pengajuan ditolak</span>';
	} else {
		$i = posisi_tahap($s);
		$waktu = $s === 'SELESAI' ? '' : waktu_tahap('buku', $i, WAKTU_TAHAP_BUKU[$i] ?? '');
		$titik = '';
		foreach (TAHAP_TAMPIL as $j => $_) {
			$titik .= '<i class="' . ($j < $i || $s === 'SELESAI' ? 'lewat' : ($j === $i ? 'kini' : '')) . '"></i>';
		}
		$tahap = '<span class="kartu-pengajuan__tahap"><span class="kartu-pengajuan__titik" aria-hidden="true">' . $titik . '</span>'
			. ($s === 'SELESAI' ? 'Semua tahap selesai' : 'Tahap ' . ($i + 1) . ' dari ' . count(TAHAP_TAMPIL) . ': ' . e(TAHAP_TAMPIL[$i][0]) . ($waktu !== '' ? ' · ' . e($waktu) : ''))
			. '</span>';
	}

	// Pembayaran
	$bayar = [];
	if (!in_array($s, ['DRAF', 'DITOLAK'], true)) {
		$awal = rupiah((int) pengaturan('biaya_awal', '250000'));
		$bayar[] = match ($s) {
			'MENUNGGU_BAYAR_1' => 'Biaya awal ' . $awal . ': <strong class="teks-tunggu">belum dibayar</strong>',
			'VERIFIKASI_BAYAR_1' => 'Biaya awal ' . $awal . ': sedang dicek',
			default => 'Biaya awal: <strong class="teks-lunas">lunas</strong>',
		};
		if ((int) $p['tagihan_2'] > 0 || in_array($s, ['MENUNGGU_BAYAR_2', 'VERIFIKASI_BAYAR_2', 'LUNAS', 'SELESAI'], true)) {
			$n = rupiah((int) $p['tagihan_2']);
			$bayar[] = match ($s) {
				'LUNAS', 'SELESAI' => 'Pelunasan ' . $n . ': <strong class="teks-lunas">lunas</strong>',
				'VERIFIKASI_BAYAR_2' => 'Pelunasan ' . $n . ': sedang dicek',
				'MENUNGGU_BAYAR_2' => 'Pelunasan ' . $n . ': <strong class="teks-tunggu">belum dibayar</strong>',
				default => 'Pelunasan ' . $n . ': dibayar setelah ISBN terbit',
			};
		}
	}

	// Tombol tindakan bila giliran penulis
	$tindakan = match ($s) {
		'DRAF' => ['Lanjutkan & kirim', url('/akun/pengajuan/' . $p['id'] . '/ubah')],
		'MENUNGGU_BAYAR_1' => ['Bayar biaya awal', $link],
		'PERLU_REVISI' => ['Kirim revisi', url('/akun/pengajuan/' . $p['id'] . '/ubah')],
		'MENUNGGU_BAYAR_2' => ['Bayar pelunasan ' . rupiah((int) $p['tagihan_2']), $link],
		default => null,
	};
	$tombol = $tindakan
		? '<a class="tombol tombol--kecil" href="' . e($tindakan[1]) . '">' . e($tindakan[0]) . '</a>'
		: '<a class="tombol tombol--kedua tombol--kecil" href="' . e($link) . '">Lihat detail</a>';

	return '<li class="daftar-pengajuan__item kartu-pengajuan' . ($giliran ? ' perlu-tindakan' : '') . '">
		<a class="kartu-pengajuan__sampul" href="' . e($link) . '" tabindex="-1" aria-hidden="true">' . $sampul . '</a>
		<div class="kartu-pengajuan__isi">
			<div class="kartu-pengajuan__kepala"><a href="' . e($link) . '"><strong>' . e($p['judul']) . '</strong></a> ' . label_status($s) . '</div>
			<span class="catatan">' . e(implode(' · ', $ringkas)) . '</span>
			' . $tahap . '
			<span class="catatan">' . e(STATUS[$s][1]) . ' · diperbarui ' . e(tanggal($p['diubah'])) . '</span>
			' . ($bayar ? '<span class="kartu-pengajuan__bayar">' . implode(' · ', $bayar) . '</span>' : '') . '
			' . hki_baris_pengajuan($p) . '
		</div>
		<div class="kartu-pengajuan__aksi">' . $tombol . '</div>
	</li>';
}

/** Baris kecil HKI di daftar pengajuan buku: status HKI, atau tautan untuk mengajukannya. */
function hki_baris_pengajuan(array $p): string
{
	if (in_array($p['status'], ['DRAF', 'DITOLAK'], true) || ($p['format_terbit'] ?? '') === 'ebook' && ($p['paket'] ?? '') !== 'pustaka') {
		return '';
	}
	$h = hki_pengajuan((int) $p['id']);
	if ($h) {
		return '<span class="daftar-pengajuan__hki">HKI: <a href="' . e(url('/akun/hki/' . $h['id'])) . '">' . e(STATUS_HKI[$h['status']][0] ?? $h['status']) . '</a></span>';
	}
	return ($p['paket'] ?? '') === 'pustaka'
		? '<span class="daftar-pengajuan__hki">HKI termasuk Paket Pustaka · <a href="' . e(url('/akun/hki/baru?pengajuan=' . $p['id'])) . '">Isi data HKI</a></span>'
		: '<span class="daftar-pengajuan__hki"><a href="' . e(url('/akun/hki/baru?pengajuan=' . $p['id'])) . '">Ajukan HKI untuk buku ini</a></span>';
}

function pengaju_baru(bool $post): void
{
	$u = wajib_masuk(['pengaju', 'admin']);
	formulir_pengajuan($u, null, $post);
}

function pengaju_ubah(bool $post, string $id): void
{
	$u = wajib_masuk();
	$p = pengajuan_milik((int) $id, $u);
	if (!in_array($p['status'], ['DRAF', 'PERLU_REVISI'], true)) {
		pesan('Pengajuan ini sedang diproses dan tidak dapat diubah.', 'info');
		arahkan('/akun/pengajuan/' . $p['id']);
	}
	formulir_pengajuan($u, $p, $post);
}

function formulir_pengajuan(array $u, ?array $p, bool $post): void
{
	$revisi = $p && $p['status'] === 'PERLU_REVISI';
	$v = $p ?: ['judul' => '', 'subjudul' => '', 'penulis' => $u['nama'], 'kategori' => '', 'sinopsis' => '', 'perkiraan_halaman' => '', 'jumlah_cetak_diminta' => PAKET['aksara'][1], 'jenis_karya' => 'asli', 'paket' => 'aksara', 'format_terbit' => 'cetak'] + cetak_bawaan();
	if ($p && !isset(FORMAT_TERBIT[$p['format_terbit'] ?? ''])) {
		$v['format_terbit'] = 'cetak';
	}
	if ($p && !paket_sah((string) ($p['paket'] ?? ''))) {
		$v['paket'] = 'aksara';
	}
	if ($p) { // pengajuan lama yang belum punya spesifikasi cetak
		foreach (cetak_bawaan() as $k => $bawaan) {
			$v[$k] = isset(PILIHAN_CETAK[$k][1][$v[$k] ?? '']) ? $v[$k] : $bawaan;
		}
	}
	$galat = [];

	if ($post) {
		$v = array_merge($v, [
			'judul' => input('judul'),
			'subjudul' => input('subjudul'),
			'penulis' => trim(preg_replace("/\r\n?/", "\n", input('penulis'))),
			'kategori' => input('kategori'),
			'sinopsis' => input('sinopsis'),
			'perkiraan_halaman' => (int) input('perkiraan_halaman'),
			'jumlah_cetak_diminta' => max(0, (int) input('jumlah_cetak_diminta')),
			'jenis_karya' => isset(JENIS_KARYA[input('jenis_karya')]) ? input('jenis_karya') : 'asli',
		]);
		foreach (PILIHAN_CETAK as $k => [, $opsi]) {
			$v[$k] = isset($opsi[input($k)]) ? input($k) : array_key_first($opsi);
		}
		$v['format_terbit'] = isset(FORMAT_TERBIT[input('format_terbit')]) ? input('format_terbit') : 'cetak';
		$v['paket'] = paket_sah(input('paket')) ? input('paket') : 'aksara';
		if (!in_array($v['paket'], paket_untuk_format($v['format_terbit']), true)) {
			$v['paket'] = paket_untuk_format($v['format_terbit'])[0];
		}
		if ($v['format_terbit'] === 'ebook') {
			$v['jumlah_cetak_diminta'] = 0;
		}
		$kirim = ($_POST['aksi'] ?? '') === 'kirim';
		// Paket Aksara/Pustaka hanya untuk buku yang memenuhi syarat spesifikasi; selain itu Tanpa paket.
		if ($v['format_terbit'] !== 'ebook' && isset(PAKET[$v['paket']])) {
			$v = array_merge($v, syarat_paket()); // paket: spesifikasi mengikuti syarat paket
		}
		$alasan = $v['format_terbit'] !== 'ebook' && isset(PAKET[$v['paket']]) ? alasan_tidak_paket($v, (int) $v['perkiraan_halaman']) : [];
		if ($alasan && $kirim) {
			$galat[] = PAKET[$v['paket']][0] . ' hanya untuk buku yang memenuhi syarat spesifikasi paket. Buku Anda: ' . implode(', ', $alasan) . '. Pilih Tanpa paket atau sesuaikan spesifikasinya.';
		} elseif ($alasan) {
			$v['paket'] = TANPA_PAKET;
		}
		if ($kirim && $v['format_terbit'] !== 'ebook' && $v['perkiraan_halaman'] < 1) {
			$galat[] = 'Isi perkiraan jumlah halaman (dipakai untuk mengecek syarat paket dan biaya cetak).';
		}
		if (mb_strlen($v['judul']) < 3) {
			$galat[] = 'Isi judul buku.';
		}
		if ($kirim) {
			foreach (['penulis' => 'nama penulis', 'kategori' => 'kategori', 'sinopsis' => 'sinopsis'] as $k => $label) {
				if ($v[$k] === '') {
					$galat[] = "Isi $label.";
				}
			}
			$min = eks_paket($v['paket']);
			if ($v['jumlah_cetak_diminta'] < $min) {
				$galat[] = ($v['paket'] === TANPA_PAKET ? 'Buku ber-ISBN wajib dicetak' : PAKET[$v['paket']][0] . ' mencakup cetak') . ' minimal ' . $min . ' eksemplar. Isi jumlah cetak ' . $min . ' atau lebih.';
			}
			if (empty($_POST['siap_terbit'])) {
				$galat[] = 'Centang pernyataan bahwa naskah dan sampul sudah siap terbit.';
			}
		}

		if (!$galat) {
			$kolom_cetak = array_merge(['paket', 'format_terbit'], array_keys(PILIHAN_CETAK));
			$nilai_cetak = array_map(fn ($k) => $v[$k], $kolom_cetak);
			db()->beginTransaction();
			try {
				if ($p) {
					q('UPDATE pengajuan SET judul=?, subjudul=?, penulis=?, kategori=?, sinopsis=?, perkiraan_halaman=?, ' . implode('=?, ', $kolom_cetak) . '=?, jumlah_cetak_diminta=?, jenis_karya=?, diubah=? WHERE id=?',
						[$v['judul'], $v['subjudul'], $v['penulis'], $v['kategori'], $v['sinopsis'], $v['perkiraan_halaman'], ...$nilai_cetak, ...[$v['jumlah_cetak_diminta'], $v['jenis_karya'], sekarang(), $p['id']]]);
					$id = (int) $p['id'];
				} else {
					q('INSERT INTO pengajuan (pengguna_id, judul, subjudul, penulis, kategori, sinopsis, perkiraan_halaman, ' . implode(', ', $kolom_cetak) . ', jumlah_cetak_diminta, jenis_karya, status, dibuat, diubah) VALUES (' . implode(',', array_fill(0, 12 + count($kolom_cetak), '?')) . ')',
						[$u['id'], $v['judul'], $v['subjudul'], $v['penulis'], $v['kategori'], $v['sinopsis'], $v['perkiraan_halaman'], ...$nilai_cetak, ...[$v['jumlah_cetak_diminta'], $v['jenis_karya'], 'DRAF', sekarang(), sekarang()]]);
					$id = (int) db()->lastInsertId();
					catat($id, (int) $u['id'], 'Pengajuan dibuat.', true);
				}
				$baru_naskah = simpan_unggahan('naskah', 'naskah', $id);
				$baru_lain = simpan_unggahan('pernyataan', 'pernyataan', $id);
				$baru_lain = simpan_unggahan('sampul', 'sampul', $id) ?: $baru_lain;
				$tambahan = JENIS_KARYA[$v['jenis_karya']][1];
				if ($tambahan) {
					$baru_lain = simpan_unggahan($tambahan, $tambahan, $id) ?: $baru_lain;
				}
				db()->commit();
			} catch (RuntimeException $ex) {
				db()->rollBack();
				$galat[] = $ex->getMessage();
				$id = $p ? (int) $p['id'] : 0;
			}
		}

		if (!$galat && $kirim) {
			$p = satu('SELECT * FROM pengajuan WHERE id = ?', [$id]);
			if (!berkas_terakhir($id, 'naskah')) {
				$galat[] = 'Unggah berkas naskah sebelum mengirim.';
			}
			if (!berkas_terakhir($id, 'sampul')) {
				$galat[] = 'Unggah desain sampul siap cetak sebelum mengirim.';
			}
			if (!berkas_terakhir($id, 'pernyataan')) {
				$galat[] = 'Unggah surat pernyataan keaslian sebelum mengirim.';
			}
			$tambahan = JENIS_KARYA[$v['jenis_karya']][1];
			if ($tambahan && !berkas_terakhir($id, $tambahan)) {
				$galat[] = 'Unggah ' . mb_strtolower(JENIS_BERKAS[$tambahan][0]) . ' (wajib untuk ' . mb_strtolower(JENIS_KARYA[$v['jenis_karya']][0]) . ').';
			}
			if ($revisi && empty($baru_naskah) && empty($baru_lain)) {
				$galat[] = 'Unggah naskah hasil revisi atau berkas yang diminta redaksi sebelum mengirim ulang.';
			}
			if (!$galat) {
				if ($revisi) {
					ubah_status($p, 'DITINJAU', 'Naskah revisi dikirim.');
					pesan('Naskah revisi terkirim. Redaksi akan meninjaunya kembali.');
				} else {
					ubah_status($p, 'MENUNGGU_BAYAR_1', 'Pengajuan baru dikirim.');
					pesan('Pengajuan terkirim. Langkah berikutnya: bayar biaya awal.');
				}
				arahkan('/akun/pengajuan/' . $id);
			}
			// Data & berkas sudah tersimpan sebagai draf: lanjutkan di halaman ubah
			// agar pengiriman ulang tidak membuat pengajuan ganda.
			foreach ($galat as $g) {
				pesan($g, 'galat');
			}
			pesan('Data sudah tersimpan sebagai draf. Lengkapi kekurangannya lalu kirim lagi.', 'info');
			arahkan('/akun/pengajuan/' . $id . '/ubah');
		} elseif (!$galat) {
			pesan('Draf tersimpan.');
			arahkan('/akun/pengajuan/' . $id . '/ubah');
		}
	}

	$berkas_ada = '';
	if ($p) {
		foreach (['naskah', 'pernyataan', 'sampul', 'izin_terjemah', 'pengalihan', 'keterangan_pd'] as $j) {
			$b = berkas_terakhir((int) $p['id'], $j);
			$berkas_ada .= $b ? '<p class="berkas-ada">' . e(JENIS_BERKAS[$j][0]) . ' tersimpan: <a href="' . e(url('/berkas/' . $b['id'])) . '">' . e($b['nama_asli']) . '</a></p>' : '';
		}
	}
	$pilihan_cetak = '';
	foreach (PILIHAN_CETAK as $k => [$judul, $opsi]) {
		$pilihan_cetak .= pilih_kartu($k, $judul, $opsi, (string) $v[$k]);
	}
	$kategori = array_column(semua("SELECT DISTINCT kategori FROM buku WHERE kategori <> '' ORDER BY kategori"), 'kategori');
	$daftar_kategori = implode('', array_map(fn ($k) => '<option value="' . e($k) . '">', array_unique(array_merge($kategori, ['Pendidikan', 'Metodologi Penelitian', 'Matematika dan Statistika', 'Pendidikan Digital', 'Sosial dan Humaniora', 'Agama', 'Kesehatan', 'Ekonomi dan Manajemen', 'Fiksi', 'Nonfiksi Umum', 'Anak dan Remaja', 'Bahasa dan Sastra', 'Teknologi']))));
	$daftar_galat = $galat ? '<ul class="pesan pesan--galat" role="alert">' . implode('', array_map(fn ($g) => '<li>' . e($g) . '</li>', $galat)) . '</ul>' : '';
	$judul = $revisi ? 'Kirim Naskah Revisi' : ($p ? 'Lengkapi Pengajuan' : 'Ajukan Buku Baru');

	$isi = '<section class="panel">
	<h1>' . e($judul) . '</h1>
	' . ($revisi ? '<p class="pesan pesan--info">Perbaiki data bila perlu, lalu unggah <strong>naskah hasil revisi atau berkas yang diminta redaksi</strong> (lihat catatannya di Riwayat) dan tekan Kirim Revisi. Berkas yang tidak diganti tetap dipakai.</p>' : '<p class="catatan">Isi data buku dan unggah berkasnya. Anda bisa menyimpan draf dan melanjutkannya nanti. Setelah dikirim, Anda akan diminta membayar biaya awal ' . rupiah(pengaturan('biaya_awal', '250000')) . '.</p>') . '
	' . $daftar_galat . '
	<form method="post" enctype="multipart/form-data" class="formulir formulir--lebar">' . csrf_field() . '
		<fieldset><legend>Jenis ISBN yang diajukan *</legend>
			<p class="catatan">Perpustakaan Nasional memberi ISBN terpisah untuk buku cetak dan e-book.</p>
			<div class="pilih-format-terbit">' . implode('', array_map(fn ($k, $f) => '<label class="pilih-format"><input type="radio" name="format_terbit" value="' . $k . '"' . ($k === $v['format_terbit'] ? ' checked' : '') . ' data-format-terbit> <span><strong>' . e($f[0]) . '</strong><br><span class="catatan">' . e($f[1]) . '</span></span></label>', array_keys(FORMAT_TERBIT), FORMAT_TERBIT)) . '</div>
		</fieldset>
		<fieldset><legend>Paket penerbitan</legend>
			<p class="catatan">Kami hanya menerima <strong>naskah siap terbit</strong>: isi sudah disunting dan di-layout, dan sampul sudah didesain. Kami tidak menyediakan jasa penyuntingan, tata letak, atau desain.</p>
			' . kartu_paket('paket', $v['paket']) . '
			<p class="pesan pesan--info" data-info-paket hidden></p>
			<p class="catatan">Biaya awal ' . rupiah(pengaturan('biaya_awal', '250000')) . ' adalah uang muka dan dipotong dari harga paket saat pelunasan. Untuk <strong>Tanpa paket</strong>, biaya awal adalah biaya proses penerbitan dan pelunasan berisi biaya cetak.</p>
		</fieldset>
		<fieldset><legend>Data buku</legend>
			<label for="judul">Judul buku *</label>
			<input id="judul" name="judul" required maxlength="255" value="' . e($v['judul']) . '">
			<label for="subjudul">Subjudul</label>
			<input id="subjudul" name="subjudul" maxlength="255" value="' . e($v['subjudul']) . '">
			<label for="penulis">Nama penulis beserta gelar * <span class="catatan">(satu nama per baris)</span></label>
			<textarea id="penulis" name="penulis" rows="3">' . e($v['penulis']) . '</textarea>
			<div class="kolom-2">
				<div><label for="kategori">Kategori *</label><input id="kategori" name="kategori" list="daftar-kategori" value="' . e($v['kategori']) . '"><datalist id="daftar-kategori">' . $daftar_kategori . '</datalist></div>
				<div><label for="perkiraan_halaman">Total halaman <span class="catatan">(romawi + angka)</span></label><input type="number" min="0" id="perkiraan_halaman" name="perkiraan_halaman" value="' . e($v['perkiraan_halaman'] ?: '') . '"></div>
			</div>
			<label for="sinopsis">Sinopsis / deskripsi buku *</label>
			<textarea id="sinopsis" name="sinopsis" rows="6">' . e($v['sinopsis']) . '</textarea>
		</fieldset>
		<fieldset data-hanya-cetak><legend>Spesifikasi cetak</legend>
			<p class="pesan pesan--info" data-info-kunci hidden>Spesifikasi terkunci sesuai syarat paket (A5, HVS hitam putih 2 sisi, soft cover, jilid lem panas). Lapisan cover boleh dipilih. Ingin spesifikasi lain? Pilih <strong>Tanpa paket</strong>.</p>
			<p class="catatan">Pilih spesifikasi buku cetak Anda. Gambar di setiap pilihan adalah ilustrasi untuk membantu membedakannya. Biaya pelunasan dihitung redaksi berdasarkan pilihan ini dan jumlah eksemplar.</p>
			' . $pilihan_cetak . '
			<label for="jumlah_cetak_diminta">Jumlah eksemplar dicetak * <span class="catatan">(minimal sesuai paket: <span data-min-eks>' . eks_paket($v['paket']) . '</span>)</span></label>
			<input type="number" min="' . eks_paket($v['paket']) . '" id="jumlah_cetak_diminta" name="jumlah_cetak_diminta" class="input-pendek" value="' . e($v['jumlah_cetak_diminta'] ?: '') . '">
			<div class="rincian-wajib">
				<p><strong>Minimal ' . CETAK_MIN . ' eksemplar</strong>, karena buku ber-ISBN wajib diserahkan sebagai berikut:</p>
				<ul>
					<li><span>2</span> Perpustakaan Nasional RI</li>
					<li><span>1</span> Perpustakaan Daerah (Perpusda)</li>
					<li><span>1</span> Arsip penerbit (' . e($GLOBALS['SITUS']['nama']) . ')</li>
					<li><span>1</span> Untuk penulis</li>
				</ul>
				<p class="catatan">Sisanya untuk penulis. Eksemplar di atas jumlah paket dikenai biaya cetak per buku. Tanpa paket: semua eksemplar dihitung per buku.</p>
			</div>
		</fieldset>
		<fieldset><legend>Berkas</legend>
			' . $berkas_ada . '
			<label for="naskah">' . ($revisi ? 'Naskah hasil revisi' : 'Naskah *') . ' <span class="catatan">(PDF/DOC/DOCX, maks. 30 MB)</span></label>
			<input type="file" id="naskah" name="naskah" accept=".pdf,.doc,.docx">
			<label for="pernyataan">Surat pernyataan keaslian naskah * <span class="catatan">(PDF/JPG/PNG, maks. 5 MB)</span></label>
			<p class="contoh-unduh">' . ikon('unduh') . '<span>Belum punya suratnya? Unduh contoh: <a href="' . e(url('/assets/unduh/surat-pernyataan-keaslian-naskah.docx')) . '" download>Word (bisa diisi)</a> · <a href="' . e(url('/assets/unduh/surat-pernyataan-keaslian-naskah.pdf')) . '" download>PDF (untuk dicetak)</a>. Format resmi Perpusnas. Isi data Anda, tanda tangani kolom <strong>Penulis</strong> di atas meterai Rp10.000 (setiap penulis menandatangani), lalu pindai/foto dan unggah di sini. Kolom Penanggung jawab Penerbit akan ditandatangani oleh ' . e($GLOBALS['SITUS']['nama']) . '.</span></p>
			<input type="file" id="pernyataan" name="pernyataan" accept=".pdf,.jpg,.jpeg,.png">
			<label for="jenis_karya">Jenis karya *</label>
			<select id="jenis_karya" name="jenis_karya" data-jenis-karya>' . implode('', array_map(fn ($k, $j) => '<option value="' . $k . '"' . ($k === $v['jenis_karya'] ? ' selected' : '') . '>' . e($j[0]) . '</option>', array_keys(JENIS_KARYA), JENIS_KARYA)) . '</select>
			' . implode('', array_map(fn ($k, $j) => $j[1] ? '<div class="berkas-tambahan" data-untuk="' . $k . '"' . ($k === $v['jenis_karya'] ? '' : ' hidden') . '><label for="' . $j[1] . '">' . e(JENIS_BERKAS[$j[1]][0]) . ' * <span class="catatan">(PDF/JPG/PNG, maks. 5 MB)</span></label><p class="catatan">' . e($j[2]) . '</p><input type="file" id="' . $j[1] . '" name="' . $j[1] . '" accept=".pdf,.jpg,.jpeg,.png"></div>' : '', array_keys(JENIS_KARYA), JENIS_KARYA)) . '
			<label for="sampul">Desain sampul siap cetak * <span class="catatan">(JPG/PNG/WebP, maks. 10 MB)</span></label>
			<input type="file" id="sampul" name="sampul" accept=".jpg,.jpeg,.png,.webp">
		</fieldset>
		<label class="centang siap-terbit"><input type="checkbox" name="siap_terbit" value="1"> Saya menyatakan naskah dan sampul yang diunggah sudah <strong>siap terbit</strong> (sudah disunting, di-layout, dan didesain) dan tidak memerlukan penyuntingan atau tata letak dari ' . e($GLOBALS['SITUS']['nama']) . '.</label>
		<div class="formulir__tombol">
			<button type="submit" name="aksi" value="kirim" class="tombol">' . ($revisi ? 'Kirim Revisi' : 'Kirim Pengajuan') . '</button>
			' . ($revisi ? '' : '<button type="submit" name="aksi" value="draf" class="tombol tombol--kedua">Simpan Draf</button>') . '
		</div>
	</form>
</section>';
	$isi .= '<script>(function(){var j=document.getElementById("jumlah_cetak_diminta");function pk(r){var m=parseInt(r.dataset.eks,10);j.min=m;if(m&&(parseInt(j.value,10)||0)<m)j.value=m;document.querySelectorAll("[data-min-eks]").forEach(function(s){s.textContent=m;});}document.querySelectorAll("input[name=paket]").forEach(function(r){r.addEventListener("change",function(){pk(r);});});function fmt(){var c=document.querySelector("[data-format-terbit]:checked"),eb=c&&c.value==="ebook";document.querySelectorAll("[data-untuk-ebook]").forEach(function(l){l.hidden=!eb;});document.querySelectorAll("[data-untuk-cetak]").forEach(function(l){l.hidden=eb;});document.querySelectorAll("[data-hanya-cetak]").forEach(function(d){d.hidden=eb;});var pilih=document.querySelector("input[name=paket]:checked");if(!pilih||pilih.closest("label").hidden){var r=document.querySelector((eb?"[data-untuk-ebook]":"[data-untuk-cetak]")+" input[name=paket]");if(r){r.checked=true;pk(r);}}if(eb)j.value=0;}document.querySelectorAll("[data-format-terbit]").forEach(function(r){r.addEventListener("change",fmt);});fmt();})();</script>';
	$isi .= '<script type="application/json" id="syarat-paket">' . json_encode(['spek' => syarat_paket(), 'batas' => batas_halaman_paket(), 'label' => array_map(fn ($g) => $g[0], PILIHAN_CETAK), 'opsi' => array_map(fn ($g) => array_map(fn ($o) => $o[0], $g[1]), PILIHAN_CETAK)], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) . '</script>'
		. '<script>(function(){var S=JSON.parse(document.getElementById("syarat-paket").textContent),info=document.querySelector("[data-info-paket]"),kunci=document.querySelector("[data-info-kunci]"),hal=document.getElementById("perkiraan_halaman");'
		. 'function cek(){var f=document.querySelector("[data-format-terbit]:checked"),eb=f&&f.value==="ebook",h=parseInt(hal.value,10)||0,tebal=!eb&&h>S.batas;'
		. 'document.querySelectorAll("[data-paket-std]").forEach(function(l){var r=l.querySelector("input");r.disabled=tebal;l.classList.toggle("paket--nonaktif",tebal);});'
		. 'var p=document.querySelector("input[name=paket]:checked");if(tebal&&(!p||p.disabled)){var t=document.querySelector("input[name=paket][value=' . TANPA_PAKET . ']");if(t){t.checked=true;t.dispatchEvent(new Event("change"));p=t;}}'
		. 'var pkt=!eb&&p&&p.closest("[data-paket-std]");'
		. 'Object.keys(S.spek).forEach(function(k){document.querySelectorAll("input[name="+k+"]").forEach(function(r){var std=r.value===String(S.spek[k]);if(pkt&&std)r.checked=true;r.disabled=!!pkt&&!std;var l=r.closest("label");if(l)l.classList.toggle("kartu-opsi--nonaktif",!!pkt&&!std);});});'
		. 'kunci.hidden=!pkt;info.hidden=!tebal;info.textContent=tebal?"Buku "+h+" halaman melebihi batas paket ("+S.batas+" halaman), jadi memakai Tanpa paket.":"";}'
		. 'document.querySelectorAll("input[name=paket],[data-format-terbit]").forEach(function(r){r.addEventListener("change",cek);});hal.addEventListener("input",cek);cek();})();</script>';
	$isi .= '<script>document.querySelectorAll("[data-jenis-karya]").forEach(function(s){function f(){document.querySelectorAll(".berkas-tambahan").forEach(function(d){d.hidden=d.dataset.untuk!==s.value;});}s.addEventListener("change",f);f();});</script>';
	tampil($judul, $isi, ['panel' => menu_pengaju($p ? '' : '/akun/pengajuan/baru')]);
}

/** Pilihan bergambar (radio) untuk spesifikasi cetak. */
function pilih_kartu(string $nama, string $judul, array $opsi, string $terpilih): string
{
	$out = '<fieldset class="pilih-kartu"><legend>' . e($judul) . ' *</legend><div class="pilih-kartu__grid">';
	foreach ($opsi as $nilai => [$label, $ket, $gambar]) {
		$out .= '<label class="kartu-opsi"><input type="radio" name="' . e($nama) . '" value="' . e((string) $nilai) . '"' . ((string) $nilai === $terpilih ? ' checked' : '') . '>'
			. '<img src="' . e(url('/assets/img/cetak/' . $gambar . '.svg')) . '" alt="" width="160" height="120" loading="lazy">'
			. '<strong>' . e($label) . '</strong><span>' . e($ket) . '</span></label>';
	}
	return $out . '</div></fieldset>';
}

/** Indeks tahap (0-5) tempat status berada. SELESAI dianggap di tahap terakhir. */
function posisi_tahap(string $status): int
{
	foreach (TAHAP_TAMPIL as $i => [, $daftar]) {
		if (in_array($status, $daftar, true)) {
			return $i;
		}
	}
	return 0;
}

/** Tahap yang sedang dibuka: ?tahap=N (hanya tahap yang sudah dicapai), selain itu tahap sekarang. */
function tahap_dipilih(string $status): int
{
	$sekarang = posisi_tahap($status);
	$minta = filter_var($_GET['tahap'] ?? '', FILTER_VALIDATE_INT);
	return is_int($minta) && $minta >= 0 && $minta <= $sekarang ? $minta : $sekarang;
}

/**
 * Langkah-langkah pengajuan. Bila $tautan diisi, tahap yang sudah dicapai
 * bisa diklik untuk membuka halamannya ($tautan . '?tahap=N').
 */
function stepper(string $status, string $tautan = '', ?int $dipilih = null): string
{
	$posisi = posisi_tahap($status);
	$selesai_semua = $status === 'SELESAI';
	$out = '<ol class="stepper' . ($tautan !== '' ? ' stepper--tautan' : '') . '">';
	foreach (TAHAP_TAMPIL as $i => [$label]) {
		$kelas = ($i < $posisi || $selesai_semua) ? 'selesai' : ($i === $posisi ? 'sekarang' : '');
		if ($dipilih === $i) {
			$kelas .= ' dipilih';
		}
		$teks = e($label);
		if ($tautan !== '' && $i <= $posisi) {
			$teks = '<a href="' . e(url($tautan . ($i === $posisi ? '' : '?tahap=' . $i))) . '"' . ($dipilih === $i ? ' aria-current="page"' : '') . '>' . $teks . '</a>';
		}
		$teks .= label_waktu_tahap(waktu_tahap('buku', $i, WAKTU_TAHAP_BUKU[$i] ?? ''));
		$out .= '<li class="' . trim($kelas) . '"' . ($i === $posisi && !$selesai_semua ? ' aria-current="step"' : '') . '>' . $teks . '</li>';
	}
	return $out . '</ol>';
}

/**
 * Bingkai halaman satu tahap. Tahap sekarang disorot; tahap yang sudah lewat
 * diberi tautan kembali ke tahap sekarang.
 */
function halaman_tahap(int $i, string $status, string $isi, string $tautan, string $kelas_sekarang = 'kotak-langkah'): string
{
	$sekarang = posisi_tahap($status);
	$lewat = $i < $sekarang;
	$judul = 'Tahap ' . ($i + 1) . ': ' . e(TAHAP_TAMPIL[$i][0]);
	return '<div class="' . ($lewat ? 'kotak-langkah kotak-langkah--lewat' : $kelas_sekarang) . '" id="tahap">'
		. '<div class="judul-tahap"><h2>' . $judul . '</h2>' . ($lewat ? '<span class="lencana lencana--selesai">Sudah selesai</span>' : '') . '</div>'
		. $isi
		. ($lewat ? '<p class="kembali-tahap"><a href="' . e(url($tautan)) . '">Kembali ke tahap sekarang: ' . e(TAHAP_TAMPIL[$sekarang][0]) . ' →</a></p>' : '')
		. '</div>';
}

/** Riwayat & pesan dalam bentuk lipatan, supaya halaman tahap tetap ringkas. */
function lipatan_riwayat(int $pid, bool $buka): string
{
	$n = (int) (satu('SELECT COUNT(*) AS n FROM catatan WHERE pengajuan_id = ?', [$pid])['n'] ?? 0);
	return '<details class="kotak-langkah lipatan-riwayat"' . ($buka ? ' open' : '') . '><summary><strong>Riwayat &amp; pesan</strong> <span class="catatan">(' . $n . ')</span></summary>' . form_catatan() . riwayat($pid) . '</details>';
}

/** Daftar berkas pengajuan untuk jenis tertentu saja. */
function daftar_berkas_jenis(int $id, array $jenis): string
{
	$out = '';
	foreach (semua('SELECT * FROM berkas WHERE pengajuan_id = ? ORDER BY id DESC', [$id]) as $b) {
		if (in_array($b['jenis'], $jenis, true)) {
			$out .= '<li><a href="' . e(url('/berkas/' . $b['id'])) . '">' . ikon('unduh') . e(JENIS_BERKAS[$b['jenis']][0] ?? $b['jenis']) . '</a> <span class="catatan">' . e($b['nama_asli']) . ' · ' . ukuran_berkas((int) $b['ukuran']) . ' · ' . e(tanggal($b['dibuat'])) . '</span></li>';
		}
	}
	return $out ? '<ul class="daftar-berkas">' . $out . '</ul>' : '<p class="catatan">Belum ada berkas.</p>';
}

/** Bukti bayar terakhir untuk tahap pembayaran 1 atau 2. */
function ringkas_bayar(int $pid, int $tahap): string
{
	$b = satu('SELECT py.*, b.id AS bid FROM pembayaran py LEFT JOIN berkas b ON b.id = py.berkas_id WHERE py.pengajuan_id = ? AND py.tahap = ? ORDER BY py.id DESC LIMIT 1', [$pid, $tahap]);
	if (!$b) {
		return '';
	}
	return '<p>Nominal: <strong>' . rupiah($b['nominal']) . '</strong> · diunggah ' . e(tanggal($b['dibuat']))
		. ($b['bid'] ? ' · <a href="' . e(url('/berkas/' . $b['bid'])) . '" target="_blank">lihat bukti bayar</a>' : '') . '</p>';
}

function daftar_berkas(int $id): string
{
	$out = '';
	foreach (semua('SELECT * FROM berkas WHERE pengajuan_id = ? ORDER BY id DESC', [$id]) as $b) {
		$out .= '<li><a href="' . e(url('/berkas/' . $b['id'])) . '">' . ikon('unduh') . e(JENIS_BERKAS[$b['jenis']][0] ?? $b['jenis']) . '</a> <span class="catatan">' . e($b['nama_asli']) . ' · ' . ukuran_berkas((int) $b['ukuran']) . ' · ' . e(tanggal($b['dibuat'])) . '</span></li>';
	}
	return $out ? '<ul class="daftar-berkas">' . $out . '</ul>' : '<p class="catatan">Belum ada berkas.</p>';
}

function riwayat(int $id): string
{
	$out = '';
	foreach (semua('SELECT c.*, u.nama, u.peran FROM catatan c LEFT JOIN pengguna u ON u.id = c.pengguna_id WHERE c.pengajuan_id = ? ORDER BY c.id DESC', [$id]) as $c) {
		$siapa = $c['sistem'] ? 'Sistem' : (['admin' => 'Admin Penerbit', 'keuangan' => 'Keuangan Penerbit'][$c['peran']] ?? $c['nama']);
		$out .= '<li class="' . ($c['sistem'] ? 'riwayat--sistem' : ($c['peran'] === 'admin' ? 'riwayat--admin' : '')) . '"><span class="riwayat__siapa">' . e((string) $siapa) . ' · ' . e(tanggal($c['dibuat'])) . '</span><p>' . nl2br(e($c['isi'])) . '</p></li>';
	}
	return '<ul class="riwayat">' . $out . '</ul>';
}

function form_catatan(): string
{
	return '<form method="post" class="formulir formulir--catatan">' . csrf_field() . '<input type="hidden" name="aksi" value="catatan"><label for="isi-catatan">Kirim pesan</label><textarea id="isi-catatan" name="isi" rows="3" required></textarea><button type="submit" class="tombol tombol--kedua">Kirim Pesan</button></form>';
}

function form_bukti(int $tahap): string
{
	return '<form method="post" enctype="multipart/form-data" class="formulir">' . csrf_field() . '
		<input type="hidden" name="aksi" value="bukti">
		<label for="bukti">Unggah bukti pembayaran <span class="catatan">(foto/screenshot JPG/PNG atau PDF, maks. 5 MB)</span></label>
		<input type="file" id="bukti" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required>
		<button type="submit" class="tombol">Kirim Bukti Bayar</button>
	</form>';
}

function pembayaran_ditolak(int $id, int $tahap): string
{
	$b = satu('SELECT * FROM pembayaran WHERE pengajuan_id = ? AND tahap = ? ORDER BY id DESC LIMIT 1', [$id, $tahap]);
	return $b && $b['status'] === 'ditolak' ? '<p class="pesan pesan--galat">Bukti bayar sebelumnya ditolak: ' . e($b['catatan'] ?: 'tidak sesuai') . '. Silakan unggah ulang.</p>' : '';
}

function pengaju_detail(bool $post, string $id): void
{
	$u = wajib_masuk();
	if ($u['peran'] === 'admin') {
		arahkan('/admin/pengajuan/' . (int) $id);
	}
	if ($u['peran'] !== 'pengaju') {
		arahkan(beranda_peran($u['peran']));
	}
	$p = pengajuan_milik((int) $id, $u);
	$pid = (int) $p['id'];

	if ($post) {
		$aksi = $_POST['aksi'] ?? '';
		if ($aksi === 'catatan' && input('isi') !== '') {
			catat($pid, (int) $u['id'], mb_substr(input('isi'), 0, 3000));
			notif_pengajuan($p, 'Pesan baru: ' . mb_substr(input('isi'), 0, 200));
			q('UPDATE pengajuan SET diubah = ? WHERE id = ?', [sekarang(), $pid]);
			pesan('Pesan terkirim ke admin.');
		} elseif ($aksi === 'bukti' && in_array($p['status'], ['MENUNGGU_BAYAR_1', 'MENUNGGU_BAYAR_2'], true)) {
			$tahap = $p['status'] === 'MENUNGGU_BAYAR_1' ? 1 : 2;
			try {
				$bid = simpan_unggahan('bukti', 'bukti_' . $tahap, $pid);
				if (!$bid) {
					throw new RuntimeException('Pilih berkas bukti pembayaran.');
				}
				$nominal = $tahap === 1 ? (int) pengaturan('biaya_awal', '250000') : (int) $p['tagihan_2'];
				q('INSERT INTO pembayaran (pengajuan_id, tahap, nominal, berkas_id, status, dibuat) VALUES (?, ?, ?, ?, ?, ?)', [$pid, $tahap, $nominal, $bid, 'menunggu', sekarang()]);
				ubah_status($p, 'VERIFIKASI_BAYAR_' . $tahap, 'Bukti bayar ' . rupiah($nominal) . ' diunggah.');
				notif_keuangan('Bukti bayar ' . (TAHAP_BAYAR[$tahap] ?? '') . ' ' . rupiah($nominal) . ' dari ' . $u['nama'] . ' ("' . $p['judul'] . '") perlu diverifikasi.');
				pesan('Bukti bayar terkirim. Bagian keuangan akan memverifikasinya.');
			} catch (RuntimeException $ex) {
				pesan($ex->getMessage(), 'galat');
			}
		}
		arahkan('/akun/pengajuan/' . $pid);
	}

	$biaya_awal = (int) pengaturan('biaya_awal', '250000');
	$buku = $p['buku_id'] ? satu('SELECT * FROM buku WHERE id = ?', [$p['buku_id']]) : null;
	$langkah = match ($p['status']) {
		'DRAF' => '<p>Lengkapi data dan berkas, lalu kirim pengajuan.</p><p><a class="tombol" href="' . e(url("/akun/pengajuan/$pid/ubah")) . '">Lengkapi &amp; Kirim</a></p>',
		'MENUNGGU_BAYAR_1' => pembayaran_ditolak($pid, 1) . '<div class="tagihan"><div><p>Biaya awal penerbitan</p><p class="tagihan__nominal">' . rupiah($biaya_awal) . '</p><p class="catatan">Pindai QRIS dari aplikasi bank atau dompet digital apa pun, bayar tepat sesuai nominal, lalu unggah bukti bayarnya. Biaya ini tidak dapat dikembalikan.</p>' . form_bukti(1) . '</div>' . blok_qris($biaya_awal) . '</div>',
		'VERIFIKASI_BAYAR_1', 'VERIFIKASI_BAYAR_2' => '<p>Bukti pembayaran Anda sedang dicek bagian keuangan, biasanya dalam 1×24 jam kerja.</p>',
		'DITINJAU' => '<p>Naskah sedang diproses redaksi: penyuntingan, tata letak, dan desain sampul. Admin akan menghubungi Anda bila ada catatan.</p>',
		'PERLU_REVISI' => '<p>Redaksi meminta perbaikan naskah. Baca catatan di bagian Riwayat &amp; pesan di bawah, lalu kirim naskah revisi.</p><p><a class="tombol" href="' . e(url("/akun/pengajuan/$pid/ubah")) . '">Kirim Naskah Revisi</a></p>',
		'PROSES_ISBN' => '<p>Naskah selesai diproses dan sedang diajukan ISBN ke Perpustakaan Nasional.</p>' . ($buku ? '<p>Halaman buku Anda: <a href="' . e(url(buku_url($buku))) . '">' . e(url_absolut(buku_url($buku))) . '</a></p>' : '')
			. ($p['tagihan_2'] ? '<p class="catatan">Tagihan pelunasan ' . rupiah($p['tagihan_2']) . ' dibayar setelah ISBN terbit.</p>' : ''),
		'MENUNGGU_BAYAR_2' => pembayaran_ditolak($pid, 2) . '<div class="tagihan"><div><p>Pelunasan biaya cetak</p><p class="tagihan__nominal">' . rupiah($p['tagihan_2']) . '</p><p class="catatan">' . e($p['jumlah_cetak'] . ' eksemplar' . ($p['rincian_tagihan_2'] ? ' · ' . $p['rincian_tagihan_2'] : '')) . '</p><p class="catatan">Spesifikasi: ' . e(ringkas_cetak($p)) . '</p>' . form_bukti(2) . '</div>' . blok_qris((int) $p['tagihan_2']) . '</div>',
		'LUNAS' => '<p>Pembayaran lunas. Buku Anda masuk antrean cetak.</p>',
		'SELESAI' => '<p>Buku sudah dicetak dan dikirim.' . ($p['resi'] ? ' Nomor resi: <strong>' . e($p['resi']) . '</strong>' : '') . '</p>' . ($buku ? '<p>Halaman buku: <a href="' . e(url(buku_url($buku))) . '">' . e(url_absolut(buku_url($buku))) . '</a></p>' : ''),
		'DITOLAK' => '<p>Pengajuan ini tidak dapat diproses. Alasannya ada di bagian Riwayat.</p>',
		default => '',
	};

	$isbn = $buku && $buku['isbn'] ? '<div><dt>ISBN</dt><dd>' . e($buku['isbn']) . '</dd></div>' : '';
	$isbn .= $buku && ($buku['eisbn'] ?? '') !== '' ? '<div><dt>e-ISBN</dt><dd>' . e($buku['eisbn']) . '</dd></div>' : '';
	$data_buku = '<div class="dua-kolom">
		<section><h3>Data buku</h3><dl class="data-ringkas">
			<div><dt>Penulis</dt><dd>' . nl2br(e($p['penulis'])) . '</dd></div>
			<div><dt>Kategori</dt><dd>' . e($p['kategori']) . '</dd></div>
			<div><dt>Jenis ISBN</dt><dd>' . e(FORMAT_TERBIT[$p['format_terbit'] ?? 'cetak'][0] ?? '-') . '</dd></div>
			<div><dt>Paket</dt><dd>' . e(nama_paket((string) $p['paket'])) . '</dd></div>
			' . data_cetak($p) . '
			<div><dt>Jumlah cetak</dt><dd>' . (($p['format_terbit'] ?? 'cetak') === 'ebook' ? 'Tanpa cetak (e-book)' : e((string) ($p['jumlah_cetak'] ?: $p['jumlah_cetak_diminta'])) . ' eksemplar') . '</dd></div>' . $isbn . '
		</dl></section>
		<section><h3>Berkas</h3>' . daftar_berkas($pid) . '</section>
	</div>';

	$tautan = '/akun/pengajuan/' . $pid;
	$status = $p['status'];
	if ($status === 'DITOLAK') {
		$halaman = '<div class="kotak-langkah"><h2>Pengajuan ditolak</h2>' . $langkah . $data_buku . '</div>';
	} else {
		$sekarang = posisi_tahap($status);
		$dipilih = tahap_dipilih($status);
		// Ringkasan tahap yang sudah lewat.
		$lewat = [
			0 => '<p>Pengajuan sudah dikirim.</p>',
			1 => '<p>Biaya awal ' . rupiah($biaya_awal) . ' sudah diterima.</p>' . ringkas_bayar($pid, 1),
			2 => '<p>Naskah sudah disetujui redaksi.</p>' . ($p['tagihan_2'] ? '<p>Tagihan pelunasan: <strong>' . rupiah($p['tagihan_2']) . '</strong>' . ($p['jumlah_cetak'] ? ' (' . e((string) $p['jumlah_cetak']) . ' eksemplar)' : '') . '</p>' : ''),
			3 => '<p>ISBN sudah terbit.</p>' . ($isbn ? '<dl class="data-ringkas">' . $isbn . '</dl>' : '') . ($buku ? '<p>Halaman buku: <a href="' . e(url(buku_url($buku))) . '">' . e(url_absolut(buku_url($buku))) . '</a></p>' : ''),
			4 => '<p>Pelunasan ' . rupiah($p['tagihan_2']) . ' sudah diterima.</p>' . ringkas_bayar($pid, 2),
		];
		if ($dipilih === $sekarang) {
			$isi_tahap = $langkah . kotak_hki_pengajuan($p);
		} else {
			$isi_tahap = $lewat[$dipilih] ?? '';
		}
		if ($dipilih === 0) {
			$isi_tahap .= $data_buku;
		}
		$halaman = halaman_tahap($dipilih, $status, $isi_tahap, $tautan);
	}

	$isi = '<section class="panel">
	<p><a href="' . e(url('/akun')) . '">← Pengajuan Saya</a></p>
	<div class="judul-baris"><h1>' . e($p['judul']) . '</h1>' . label_status($p['status']) . '</div>
	' . ($status !== 'DITOLAK' ? stepper($status, $tautan, $dipilih) : '') . '
	' . $halaman . '
	' . lipatan_riwayat($pid, in_array($status, ['PERLU_REVISI', 'DITOLAK'], true)) . '
</section>';
	tampil($p['judul'], $isi, ['panel' => menu_pengaju('')]);
}

function pengaju_profil(bool $post): void
{
	$u = wajib_masuk();
	if ($post) {
		$nama = input('nama');
		$wa = preg_replace('/[^0-9+]/', '', input('whatsapp'));
		if (mb_strlen($nama) >= 3) {
			q('UPDATE pengguna SET nama = ?, whatsapp = ? WHERE id = ?', [$nama, $wa, $u['id']]);
		}
		$lama = (string) ($_POST['sandi_lama'] ?? '');
		$baru = (string) ($_POST['sandi_baru'] ?? '');
		if ($baru !== '') {
			if (!password_verify($lama, $u['sandi'])) {
				pesan('Kata sandi lama salah. Kata sandi tidak diubah.', 'galat');
				arahkan('/akun/profil');
			}
			if (strlen($baru) < 8) {
				pesan('Kata sandi baru minimal 8 karakter.', 'galat');
				arahkan('/akun/profil');
			}
			q('UPDATE pengguna SET sandi = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
		}
		pesan('Profil tersimpan.');
		arahkan('/akun/profil');
	}
	$isi = '<section class="panel panel--sempit"><h1>Profil</h1>
	<form method="post" class="formulir">' . csrf_field() . '
		<label for="nama">Nama lengkap</label><input id="nama" name="nama" value="' . e($u['nama']) . '" required>
		<label for="email">Email</label><input id="email" value="' . e($u['email']) . '" disabled>
		<label for="whatsapp">Nomor WhatsApp</label><input id="whatsapp" name="whatsapp" value="' . e($u['whatsapp']) . '">
		<fieldset><legend>Ganti kata sandi (opsional)</legend>
			<label for="sandi_lama">Kata sandi lama</label><input type="password" id="sandi_lama" name="sandi_lama" autocomplete="current-password">
			<label for="sandi_baru">Kata sandi baru</label><input type="password" id="sandi_baru" name="sandi_baru" minlength="8" autocomplete="new-password">
		</fieldset>
		<button type="submit" class="tombol">Simpan</button>
	</form></section>';
	tampil('Profil', $isi, ['panel' => menu_peran($u, '/akun/profil')]);
}

function unduh_berkas(bool $post, string $id): void
{
	$u = wajib_masuk();
	$b = satu('SELECT b.*, p.pengguna_id FROM berkas b JOIN pengajuan p ON p.id = b.pengajuan_id WHERE b.id = ?', [(int) $id]);
	$boleh = $b && ($u['peran'] === 'admin'
		|| (int) $b['pengguna_id'] === (int) $u['id']
		|| ($u['peran'] === 'keuangan' && in_array($b['jenis'], ['bukti_1', 'bukti_2'], true)));
	if (!$boleh) {
		tidak_ditemukan();
	}
	$inline = in_array(strtolower(pathinfo($b['path'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true);
	kirim_berkas($b['path'], $b['nama_asli'], $inline);
}
