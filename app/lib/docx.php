<?php
// Pembuat dokumen Word (.docx) sederhana: judul, paragraf, tabel 3 kolom
// (label : isi), dan gambar. Dipakai untuk "Data Pencipta dan Pemegang Hak Karya" HKI.
// Butuh ekstensi zip; gd dipakai bila ada untuk memutar dan mengecilkan foto.

declare(strict_types=1);

final class Docx
{
	/** Lebar kolom tabel (twip), sama dengan templat penerbit. */
	private const KOLOM = [1968, 281, 7016];

	private string $isi = '';
	/** @var list<array{nama:string, data:string}> */
	private array $media = [];

	public static function tersedia(): bool
	{
		return class_exists('ZipArchive');
	}

	public static function teks(string $t): string
	{
		$t = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $t);
		return htmlspecialchars($t, ENT_XML1 | ENT_QUOTES, 'UTF-8');
	}

	/** Isi run teks; baris baru menjadi <w:br/>. */
	private static function run(string $t, string $rpr = ''): string
	{
		$baris = preg_split('/\r\n|\r|\n/', $t) ?: [''];
		$out = '';
		foreach ($baris as $i => $b) {
			$out .= ($i ? '<w:br/>' : '') . '<w:t xml:space="preserve">' . self::teks($b) . '</w:t>';
		}
		return '<w:r>' . ($rpr ? "<w:rPr>$rpr</w:rPr>" : '') . $out . '</w:r>';
	}

	private static function p(string $runs, string $ppr = ''): string
	{
		return '<w:p>' . ($ppr ? "<w:pPr>$ppr</w:pPr>" : '') . $runs . '</w:p>';
	}

	public function judul(string $t): self
	{
		$this->isi .= self::p(self::run($t, '<w:b/><w:bCs/>'), '<w:jc w:val="center"/>');
		return $this;
	}

	public function subjudul(string $t): self
	{
		$this->isi .= self::p(self::run($t, '<w:b/><w:bCs/>'), '<w:jc w:val="center"/>');
		return $this;
	}

	public function paragraf(string $t = '', bool $miring = false): self
	{
		$this->isi .= self::p($t === '' ? '' : self::run($t, $miring ? '<w:i/><w:iCs/>' : ''));
		return $this;
	}

	public function pemisah_halaman(): self
	{
		$this->isi .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
		return $this;
	}

	/**
	 * Tabel "label : isi". Setiap baris [label, isi]; isi berupa teks, atau
	 * ['gambar' => path berkas, 'catatan' => teks bila gambar tidak bisa dipasang].
	 *
	 * @param list<array{0:string, 1:string|array}> $baris
	 */
	public function tabel(array $baris): self
	{
		[$a, $b, $c] = self::KOLOM;
		$tc = fn (int $w, string $isi) => '<w:tc><w:tcPr><w:tcW w:w="' . $w . '" w:type="dxa"/></w:tcPr>' . $isi . '</w:tc>';
		$x = '<w:tbl><w:tblPr><w:tblStyle w:val="TableGrid"/><w:tblW w:w="' . ($a + $b + $c) . '" w:type="dxa"/><w:tblLook w:val="04A0" w:firstRow="1" w:lastRow="0" w:firstColumn="1" w:lastColumn="0" w:noHBand="0" w:noVBand="1"/></w:tblPr>'
			. '<w:tblGrid><w:gridCol w:w="' . $a . '"/><w:gridCol w:w="' . $b . '"/><w:gridCol w:w="' . $c . '"/></w:tblGrid>';
		foreach ($baris as [$label, $isi]) {
			if (is_array($isi)) {
				$gambar = isset($isi['gambar']) ? $this->gambar((string) $isi['gambar']) : '';
				$sel = $gambar !== '' ? self::p($gambar) : self::p(self::run((string) ($isi['catatan'] ?? '-'), '<w:i/><w:iCs/><w:color w:val="666666"/>'));
			} else {
				$sel = self::p(self::run($isi));
			}
			$x .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>' . $tc($a, self::p(self::run($label))) . $tc($b, self::p(self::run(':'), '<w:jc w:val="center"/>')) . $tc($c, $sel) . '</w:tr>';
		}
		$this->isi .= $x . '</w:tbl>';
		return $this;
	}

	/** XML gambar sebaris (lebar maks. 7,5 cm, tinggi maks. 9 cm), atau '' bila bukan gambar. */
	private function gambar(string $file): string
	{
		$g = self::siapkan_gambar($file);
		if (!$g) {
			return '';
		}
		[$data, $ext, $w, $h] = $g;
		$no = count($this->media) + 1;
		$this->media[] = ['nama' => "gambar$no.$ext", 'data' => $data];
		$emu_cm = 360000;
		$cx = (int) (7.5 * $emu_cm);
		$cy = (int) round($cx * $h / max(1, $w));
		if ($cy > 9 * $emu_cm) {
			$cy = 9 * $emu_cm;
			$cx = (int) round($cy * $w / max(1, $h));
		}
		return '<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0"><wp:extent cx="' . $cx . '" cy="' . $cy . '"/><wp:docPr id="' . $no . '" name="Gambar ' . $no . '"/>'
			. '<wp:cNvGraphicFramePr><a:graphicFrameLocks noChangeAspect="1"/></wp:cNvGraphicFramePr>'
			. '<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic>'
			. '<pic:nvPicPr><pic:cNvPr id="' . $no . '" name="gambar' . $no . '.' . $ext . '"/><pic:cNvPicPr/></pic:nvPicPr>'
			. '<pic:blipFill><a:blip r:embed="rIdGambar' . $no . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
			. '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
			. '</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>';
	}

	/**
	 * Baca foto JPG/PNG: putar sesuai EXIF dan kecilkan ke maks. 1600 px bila gd tersedia.
	 *
	 * @return array{0:string, 1:string, 2:int, 3:int}|null [data, ext, lebar, tinggi]
	 */
	public static function siapkan_gambar(string $file): ?array
	{
		$info = is_file($file) ? @getimagesize($file) : false;
		if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
			return null;
		}
		$ext = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
		$data = (string) file_get_contents($file);
		if (!function_exists('imagecreatefromstring')) {
			return [$data, $ext, (int) $info[0], (int) $info[1]];
		}
		$img = @imagecreatefromstring($data);
		if (!$img) {
			return [$data, $ext, (int) $info[0], (int) $info[1]];
		}
		$ubah = false;
		if ($ext === 'jpg' && function_exists('exif_read_data')) {
			$o = (int) (@exif_read_data($file)['Orientation'] ?? 1);
			$sudut = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
			if ($sudut && ($putar = imagerotate($img, $sudut, 0))) {
				$img = $putar;
				$ubah = true;
			}
		}
		$w = imagesx($img);
		$h = imagesy($img);
		$maks = 1600;
		if (max($w, $h) > $maks) {
			$skala = $maks / max($w, $h);
			$kecil = imagescale($img, max(1, (int) round($w * $skala)), max(1, (int) round($h * $skala)));
			if ($kecil) {
				$img = $kecil;
				$w = imagesx($img);
				$h = imagesy($img);
				$ubah = true;
			}
		}
		if ($ubah || strlen($data) > 1500000) {
			ob_start();
			if ($ext === 'png') {
				imagepng($img, null, 6);
			} else {
				imagejpeg($img, null, 85);
			}
			$data = (string) ob_get_clean();
		}
		return [$data, $ext, $w, $h];
	}

	/** Susun berkas .docx dan kembalikan isinya (bytes). */
	public function hasil(): string
	{
		$ns = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"';
		$dokumen = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n<w:document $ns><w:body>" . $this->isi
			. '<w:sectPr><w:pgSz w:w="12240" w:h="15840"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="708" w:footer="708" w:gutter="0"/><w:cols w:space="708"/><w:docGrid w:linePitch="360"/></w:sectPr></w:body></w:document>';
		$rels = '';
		foreach ($this->media as $i => $m) {
			$rels .= '<Relationship Id="rIdGambar' . ($i + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/' . $m['nama'] . '"/>';
		}
		$gaya = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
			. '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:eastAsia="Calibri" w:cs="Calibri"/><w:sz w:val="24"/><w:szCs w:val="24"/><w:lang w:val="id-ID" w:eastAsia="en-US" w:bidi="ar-SA"/></w:rPr></w:rPrDefault><w:pPrDefault/></w:docDefaults>'
			. '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
			. '<w:style w:type="table" w:default="1" w:styleId="TableNormal"><w:name w:val="Normal Table"/><w:uiPriority w:val="99"/><w:semiHidden/><w:unhideWhenUsed/><w:tblPr><w:tblInd w:w="0" w:type="dxa"/><w:tblCellMar><w:top w:w="0" w:type="dxa"/><w:left w:w="108" w:type="dxa"/><w:bottom w:w="0" w:type="dxa"/><w:right w:w="108" w:type="dxa"/></w:tblCellMar></w:tblPr></w:style>'
			. '<w:style w:type="table" w:styleId="TableGrid"><w:name w:val="Table Grid"/><w:basedOn w:val="TableNormal"/><w:uiPriority w:val="39"/><w:tblPr><w:tblBorders>'
			. '<w:top w:val="single" w:sz="4" w:space="0" w:color="auto"/><w:left w:val="single" w:sz="4" w:space="0" w:color="auto"/><w:bottom w:val="single" w:sz="4" w:space="0" w:color="auto"/><w:right w:val="single" w:sz="4" w:space="0" w:color="auto"/><w:insideH w:val="single" w:sz="4" w:space="0" w:color="auto"/><w:insideV w:val="single" w:sz="4" w:space="0" w:color="auto"/>'
			. '</w:tblBorders></w:tblPr></w:style></w:styles>';

		$sementara = tempnam(sys_get_temp_dir(), 'docx');
		$zip = new ZipArchive();
		if ($sementara === false || $zip->open($sementara, ZipArchive::OVERWRITE) !== true) {
			throw new RuntimeException('Berkas Word tidak dapat dibuat di server.');
		}
		$zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="jpg" ContentType="image/jpeg"/><Default Extension="png" ContentType="image/png"/>'
			. '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/><Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/></Types>');
		$zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/></Relationships>');
		$zip->addFromString('docProps/core.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:title>Data Pencipta dan Pemegang Hak Karya</dc:title><dcterms:created xsi:type="dcterms:W3CDTF">' . gmdate('Y-m-d\TH:i:s\Z') . '</dcterms:created></cp:coreProperties>');
		$zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rIdGaya" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' . $rels . '</Relationships>');
		$zip->addFromString('word/document.xml', $dokumen);
		$zip->addFromString('word/styles.xml', $gaya);
		foreach ($this->media as $m) {
			$zip->addFromString('word/media/' . $m['nama'], $m['data']);
		}
		$zip->close();
		$hasil = (string) file_get_contents($sementara);
		@unlink($sementara);
		return $hasil;
	}
}
