<?php
declare(strict_types=1);
// Loaded only for an authorized PDF request, after record_detail applies all access rules.
require_once ROOT.'/library/tcpdf/tcpdf.php';

class PengajuanPdf extends TCPDF {
    public string $documentNumber='';
    public function Footer(): void {
        $this->SetY(-12);$this->SetFont('helvetica','',7);$this->SetTextColor(90,90,90);
        $this->Cell(130,5,'SIPENSA-RSPI | '.$this->documentNumber,0,0);
        $this->Cell(52,5,'Halaman '.$this->getAliasNumPage().' / '.$this->getAliasNbPages(),0,0,'R');
    }
}

function letter_date(?string $value,bool $time=false): string {
    if(!$value||!($timestamp=strtotime($value)))return 'Belum tercatat';
    $months=[1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return date('d',$timestamp).' '.$months[(int)date('n',$timestamp)].' '.date('Y',$timestamp).($time?' '.date('H:i',$timestamp).' '.date('T',$timestamp):'');
}
function letter_text(mixed $value): string {return nl2br(e($value===null||$value===''?'—':$value));}
function letter_plain(mixed $value): string {return preg_replace('/\s+/u',' ',trim((string)$value))?:'—';}
function letter_compact_date(?string $value,bool $time=false): string {
    $date=letter_date($value,$time);
    return strtr($date,['Januari'=>'Jan','Februari'=>'Feb','Maret'=>'Mar','April'=>'Apr','Juni'=>'Jun','Juli'=>'Jul','Agustus'=>'Agu','September'=>'Sep','Oktober'=>'Okt','November'=>'Nov','Desember'=>'Des']);
}
function letter_employee(?string $nik,?string $fallback=null): array {
    $nik=$nik??'';
    $name=$nik!==''?sql(db('SIMRS'),'SELECT nama FROM pegawai WHERE nik=?',[$nik])->fetchColumn():false;
    if(!$name&&$nik!=='')$name=sql(db(),'SELECT nama_tampilan FROM web_users WHERE nik=?',[$nik])->fetchColumn();
    return ['nik'=>$nik,'nama'=>$name?:($fallback?:'Nama belum tersedia')];
}
function letter_signers(array $r): array {
    $s=$r['tindak_lanjut'];$f=$r['validasi_keuangan'];
    // A source SIMRS status alone is not evidence of a named, dated web verification.
    $pjVerified=$s['status_proses']!=='Menunggu Verifikasi PJ'&&!empty($s['nik_pj_verifikator'])&&!empty($s['tgl_verifikasi_pj']);
    $signers=[
        ['peran'=>'Pengaju','person'=>['nik'=>$r['nik']??'','nama'=>$r['pemohon']?:'Nama belum tersedia'],'status'=>'Diajukan','waktu'=>$r['tanggal'],'authorized'=>true,'pending'=>'Identitas pengaju belum tersedia'],
        ['peran'=>'Penunjang (PJ)','person'=>letter_employee($pjVerified?$s['nik_pj_verifikator']:$r['nik_pj'],$pjVerified?null:$r['nama_pj']),'status'=>$s['status_proses'],'waktu'=>$pjVerified?$s['tgl_verifikasi_pj']:null,'authorized'=>$pjVerified,'pending'=>'Belum Diverifikasi'],
        ['peran'=>'Keuangan','person'=>$f?letter_employee($f['nik_validator']):['nik'=>'','nama'=>($r['keuangan_sudah_divalidasi']?'Rincian Keuangan dibatasi':'Menunggu pejabat Keuangan')],'status'=>$f['status_validasi']??'','waktu'=>$f['validated_at']??null,'authorized'=>$f!==null,'pending'=>$r['keuangan_sudah_divalidasi']?'Akses dibatasi':'Belum Divalidasi']
    ];
    foreach($signers as &$signer){
        $signer['qr']=null;
        if($signer['authorized']&&$signer['person']['nik']!==''&&$signer['waktu'])$signer['qr']=json_encode([
            'aplikasi'=>'SIPENSA-RSPI','no_pengajuan'=>$r['no_pengajuan'],'peran'=>$signer['peran'],
            'nama'=>$signer['person']['nama'],'nik'=>$signer['person']['nik'],'keputusan'=>$signer['status'],
            'waktu'=>$signer['waktu']
        ],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }
    return $signers;
}
function letter_image(string $bytes,bool $grayscale=false): ?array {
    // Re-encode only raster bytes, never use URLs or paths from document text.
    if(strlen($bytes)>5*1024*1024)return null;
    $info=@getimagesizefromstring($bytes);
    if(!$info||$info[0]<1||$info[1]<1||$info[0]*$info[1]>20000000||!in_array($info['mime'],['image/jpeg','image/png','image/webp'],true))return null;
    $source=@imagecreatefromstring($bytes);if(!$source)return null;
    $scale=min(1,1600/max($info[0],$info[1]));$width=max(1,(int)round($info[0]*$scale));$height=max(1,(int)round($info[1]*$scale));
    $image=imagecreatetruecolor($width,$height);imagefill($image,0,0,imagecolorallocate($image,255,255,255));
    imagecopyresampled($image,$source,0,0,0,0,$width,$height,$info[0],$info[1]);
    if($grayscale)imagefilter($image,IMG_FILTER_GRAYSCALE);
    ob_start();imagejpeg($image,null,90);$jpeg=ob_get_clean();imagedestroy($source);imagedestroy($image);
    return ['bytes'=>$jpeg,'width'=>$width,'height'=>$height];
}
function letter_draw_image(PengajuanPdf $pdf,array $image,float $x,float $y,float $width,float $height): void {
    $scale=min($width/$image['width'],$height/$image['height']);$w=$image['width']*$scale;$h=$image['height']*$scale;
    $pdf->Image('@'.$image['bytes'],$x+($width-$w)/2,$y+($height-$h)/2,$w,$h,'JPEG');
}
function letter_header(PengajuanPdf $pdf,array $hospital): void {
    $logo=!empty($hospital['logo'])?letter_image($hospital['logo']):null;
    if($logo)letter_draw_image($pdf,$logo,14,12,24,24);
    $left=$logo?42:14;$width=196-$left;$pdf->SetXY($left,12);
    $html='<div style="text-align:center"><b style="font-size:15pt">'.e(mb_strtoupper($hospital['nama_instansi'])).'</b><br><span style="font-size:9pt">'.e($hospital['alamat_instansi']).'<br>'.e(implode(', ',array_filter([$hospital['kabupaten'],$hospital['propinsi']]))).'<br>Kontak: '.e($hospital['kontak']).' | Email: '.e($hospital['email']).'</span></div>';
    $pdf->writeHTMLCell($width,0,$left,12,$html,0,1,false,true,'C');$bottom=max(36.5,$pdf->GetY()+2);
    $pdf->SetDrawColor(0,0,0);$pdf->SetLineWidth(.4);$pdf->Line(14,$bottom,196,$bottom);$pdf->SetLineWidth(.2);$pdf->Line(14,$bottom+1,196,$bottom+1);$pdf->SetXY(14,$bottom+3);
}
function letter_cell(float $width,string $text,bool $bold=false,bool $fill=false,string $align='L'): array {return compact('width','text','bold','fill','align');}
function letter_grid_heights(PengajuanPdf $pdf,array $rows,float $font): array {
    $heights=[];
    foreach($rows as $row){$height=6.0;foreach($row as $cell){$pdf->SetFont('helvetica',$cell['bold']?'B':'',$font);$height=max($height,$pdf->getStringHeight($cell['width'],$cell['text'])+.4);}$heights[]=$height;}
    return $heights;
}
function letter_grid(PengajuanPdf $pdf,array $rows,float $font): void {
    $heights=letter_grid_heights($pdf,$rows,$font);$y=$pdf->GetY();$pdf->SetTextColor(0,0,0);$pdf->SetDrawColor(80,80,80);
    foreach($rows as $index=>$row){$x=14;$height=$heights[$index];foreach($row as $cell){
        $pdf->SetFillColor($cell['fill']?239:255);$pdf->Rect($x,$y,$cell['width'],$height,'DF');
        $pdf->SetFont('helvetica',$cell['bold']?'B':'',$font);$pdf->MultiCell($cell['width'],$height,$cell['text'],0,$cell['align'],false,1,$x,$y);
        $x+=$cell['width'];
    }$y+=$height;}$pdf->SetXY(14,$y);
}
function letter_heading(PengajuanPdf $pdf,string $title): void {
    $y=$pdf->GetY();$pdf->SetFillColor(235);$pdf->Rect(14,$y,182,7,'F');$pdf->SetFillColor(0);$pdf->Rect(14,$y,1,7,'F');
    $pdf->SetTextColor(0);$pdf->SetFont('helvetica','B',9);$pdf->MultiCell(179,7,$title,0,'L',false,1,16,$y);$pdf->SetXY(14,$y+7);
}
function letter_main_grids(array $r,array $signers): array {
    $s=$r['tindak_lanjut'];$f=$r['validasi_keuangan'];$c='letter_cell';
    $final=$s['status_tindak_lanjut']!=='Belum Ditindaklanjuti'?$s['status_tindak_lanjut']:($f['status_validasi']??$s['status_proses']);
    $identity=[
        [$c(30,'Pemohon',true,true),$c(61,letter_plain($r['pemohon'])."\nNIP/NIK: ".letter_plain($r['nik'])),$c(30,'Tingkat Urgensi',true,true),$c(61,letter_plain($r['urgensi']),true)],
        [$c(30,'Unit / Departemen',true,true),$c(61,letter_plain($r['nama_departemen']?:$r['unit']).($r['unit']?' ('.$r['unit'].')':'')),$c(30,'Bidang',true,true),$c(61,letter_plain($r['bidang']))],
        [$c(30,'Status SIMRS',true,true),$c(61,letter_plain($r['status'])),$c(30,'Status Akhir',true,true),$c(61,$final,true)]
    ];
    $widths=[8,46,42,10,38,38];$headers=['No','Nama Barang / Pekerjaan','Spesifikasi','Jml','Harga Satuan','Total Estimasi'];$header=[];$item=[];
    $values=['1',letter_plain($r['nama_barang']),letter_plain($r['spesifikasi']),letter_plain($r['jumlah']),money($r['harga']),money($r['total'])];
    foreach($widths as $i=>$width){$header[]=$c($width,$headers[$i],true,true);$item[]=$c($width,$values[$i],$i===5,false,$i>=3?'R':'L');}
    $items=[$header,$item,[$c(54,'Latar Belakang',true,true),$c(128,letter_plain($r['latar_belakang']))],[$c(54,'Keterangan Tambahan',true,true),$c(128,letter_plain($r['keterangan']))]];
    $pjPerson=letter_plain($signers[1]['person']['nama'])."\nNIP/NIK: ".letter_plain($signers[1]['person']['nik']);
    $pjDecision=$signers[1]['authorized']?$s['status_proses']."\n".letter_compact_date($s['tgl_verifikasi_pj'],true):'Belum Diverifikasi';
    $pjNote=$signers[1]['authorized']?'Catatan PJ: '.letter_plain($s['catatan_pj']):'Belum dilakukan verifikasi teknis oleh Penanggung Jawab (PJ) / Penunjang.';
    $financeDecision=$f?$f['status_validasi']."\n".letter_compact_date($f['validated_at'],true):($r['keuangan_sudah_divalidasi']?'Rincian dibatasi':'Belum Divalidasi');
    $financeNote=$f?'Jml Disetujui: '.$f['jumlah_disetujui']."\nPagu Disetujui: ".money($f['anggaran_disetujui'])."\nCatatan Keuangan: ".letter_plain($f['catatan']):($r['keuangan_sudah_divalidasi']?'Validasi anggaran sudah tercatat. Rincian dan pengesahan Keuangan memerlukan izin Lihat validasi Keuangan.':'Belum dilakukan validasi anggaran oleh Bagian Keuangan.');
    $financePerson=$f?letter_plain($signers[2]['person']['nama'])."\nNIP/NIK: ".letter_plain($signers[2]['person']['nik']):$signers[2]['person']['nama'];
    $execution=$s['status_tindak_lanjut']."\nJenis: ".letter_plain($s['jenis_pelaksanaan']??null)."\nEstimasi: ".execution_date($s['estimasi_selesai']??null)."\nSelesai: ".execution_date($s['tgl_selesai']??null);
    $history=[
        [$c(43,'Tahapan Proses',true,true),$c(46,'Keputusan & Waktu',true,true),$c(93,'Rincian Nominal, Referensi & Catatan',true,true)],
        [$c(43,"1. Verifikasi Penunjang (PJ)\n".$pjPerson),$c(46,$pjDecision,true),$c(93,$pjNote)],
        [$c(43,"2. Validasi Keuangan\n".$financePerson),$c(46,$financeDecision,true),$c(93,$financeNote)],
        [$c(43,"3. Realisasi Pelaksanaan\nUnit Pelaksana / Pengadaan"),$c(46,$execution,true),$c(93,'Nilai Realisasi: '.realization_label($s['nilai_realisasi'])."\nNo. SPK/Faktur: ".letter_plain($s['no_referensi_pengadaan'])."\nCatatan Pelaksanaan: ".letter_plain($s['catatan_tindak_lanjut']))]
    ];
    return ['I. IDENTITAS PEMOHON & STATUS PENGAJUAN'=>$identity,'II. RINCIAN BARANG / PEKERJAAN & JUSTIFIKASI'=>$items,'III. RIWAYAT VERIFIKASI TEKNIS, VALIDASI ANGGARAN & REALISASI'=>$history];
}
function letter_signature_layout(PengajuanPdf $pdf,array $signers): array {
    $titles=['Diajukan Oleh (Pemohon)','Diverifikasi Oleh (Penunjang / PJ)','Divalidasi Oleh (Keuangan)'];$w=182/3;$header=7.0;$name=5.0;$status=5.0;
    foreach($signers as $i=>$s){
        $pdf->SetFont('helvetica','B',8);$header=max($header,$pdf->getStringHeight($w,$titles[$i])+.4);$name=max($name,$pdf->getStringHeight($w,letter_plain($s['person']['nama']))+.4);
        $pdf->SetFont('helvetica','',7.5);$value=$s['qr']?$s['status']."\n".letter_compact_date($s['waktu'],$i!==0):$s['pending'];$status=max($status,$pdf->getStringHeight($w,$value)+.4);
    }
    return ['titles'=>$titles,'header'=>$header,'name'=>$name,'status'=>$status,'height'=>$header+39+$name+5+$status];
}
function letter_signatures(PengajuanPdf $pdf,array $signers,array $layout): void {
    $y=$pdf->GetY();$w=182/3;$pdf->SetDrawColor(80);$pdf->SetTextColor(0);
    foreach($signers as $i=>$signer){
        $x=14+$i*$w;$pdf->SetFillColor(239);$pdf->Rect($x,$y,$w,$layout['header'],'DF');$pdf->Rect($x,$y+$layout['header'],$w,$layout['height']-$layout['header']);
        $pdf->SetFont('helvetica','B',8);$pdf->MultiCell($w,$layout['header'],$layout['titles'][$i],0,'C',false,1,$x,$y);
        $qrY=$y+$layout['header']+1;
        if($signer['qr'])$pdf->write2DBarcode($signer['qr'],'QRCODE,M',$x+($w-36)/2,$qrY,36,36,['border'=>false,'padding'=>4,'fgcolor'=>[0,0,0],'bgcolor'=>[255,255,255]],'N');
        else{$pdf->SetFont('helvetica','',8);$pdf->MultiCell($w,7,$signer['pending'],0,'C',false,1,$x,$qrY+13);}
        $nameY=$y+$layout['header']+39;$pdf->SetFont('helvetica','B',8);$pdf->MultiCell($w,$layout['name'],letter_plain($signer['person']['nama']),0,'C',false,1,$x,$nameY);
        $pdf->SetFont('helvetica','',7.5);$pdf->MultiCell($w,5,'NIP/NIK: '.letter_plain($signer['person']['nik']),0,'C',false,1,$x,$nameY+$layout['name']);
        $value=$signer['qr']?$signer['status']."\n".letter_compact_date($signer['waktu'],$i!==0):$signer['pending'];
        $pdf->MultiCell($w,$layout['status'],$value,0,'C',false,1,$x,$nameY+$layout['name']+5);
    }
    $pdf->SetXY(14,$y+$layout['height']);
}
function letter_attachment_path(array $attachment): ?string {
    $base=realpath(storage_root().'/uploads');$path=realpath(storage_root().'/'.$attachment['path_file']);
    return $base&&$path&&str_starts_with($path,$base.DIRECTORY_SEPARATOR)&&is_file($path)&&filesize($path)<=5*1024*1024?$path:null;
}
function letter_photos(PengajuanPdf $pdf,array $r): void {
    // record_detail already removed disallowed categories and premature BAST evidence.
    $allowed=array_column($r['lampiran'],'id_lampiran');if(!$allowed)return;
    $rows=sql(db(),'SELECT id_lampiran,jenis_lampiran,nama_file_asli,path_file,keterangan_gambar FROM lampiran_pengajuan_inventaris WHERE no_pengajuan=? ORDER BY id_lampiran',[$r['no_pengajuan']])->fetchAll();
    $rows=array_values(array_filter($rows,fn($a)=>in_array($a['id_lampiran'],$allowed,true)));
    if(!$rows)return;
    $newPage=function()use($pdf,$r){
        $pdf->AddPage();$pdf->SetTextColor(0);$pdf->SetFont('helvetica','B',10);
        $pdf->MultiCell(120,6,'LAMPIRAN DOKUMENTASI FOTO PENGAJUAN',0,'L',false,1,14,14);
        $pdf->SetFont('helvetica','',8);$pdf->MultiCell(62,6,'No. Pengajuan: '.$r['no_pengajuan'],0,'R',false,1,134,14);
        $pdf->SetDrawColor(0);$pdf->Line(14,22,196,22);$pdf->SetXY(14,25);
    };
    $newPage();
    foreach(['SURVEI_TEKNIS'=>'A. DOKUMENTASI SURVEI TEKNIS (SURVEI_TEKNIS)','BUKTI_SERAH_TERIMA'=>'B. BUKTI SERAH TERIMA BARANG / PEKERJAAN (BUKTI_SERAH_TERIMA)'] as $type=>$title){
        $photos=array_values(array_filter($rows,fn($a)=>$a['jenis_lampiran']===$type));if(!$photos)continue;
        foreach(array_chunk($photos,2) as $index=>$pair){
            $captions=[];$rowHeight=0;$pdf->SetFont('helvetica','',9);
            foreach($pair as $i=>$a){$caption=($index*2+$i+1).'. '.letter_plain(trim((string)$a['keterangan_gambar'])?:$a['nama_file_asli']);$captions[]=$caption;$rowHeight=max($rowHeight,67+$pdf->getStringHeight(88,$caption)+4);}
            if($pdf->GetY()+$rowHeight+($index===0?9:0)>279){$newPage();letter_heading($pdf,$title.($index?' (lanjutan)':''));$pdf->Ln(2);}
            elseif($index===0){letter_heading($pdf,$title);$pdf->Ln(2);}
            $y=$pdf->GetY();
            foreach($pair as $i=>$a){
                $x=14+$i*94;$path=letter_attachment_path($a);$image=$path?letter_image((string)file_get_contents($path),true):null;
                $pdf->SetDrawColor(180);$pdf->Rect($x,$y,88,64);
                if($image)letter_draw_image($pdf,$image,$x+3,$y+3,82,58);
                else{$pdf->SetXY($x,$y+32);$pdf->MultiCell(88,5,'Foto tidak tersedia',0,'C');}
                $pdf->SetXY($x,$y+67);$pdf->SetFont('helvetica','',9);$pdf->MultiCell(88,4.5,$captions[$i],0,'L');
            }
            $pdf->SetXY(14,$y+$rowHeight);
        }
    }
}
function pengajuan_pdf(array $r): PengajuanPdf {
    $hospital=sql(db('SIMRS'),'SELECT nama_instansi,alamat_instansi,kabupaten,propinsi,kontak,email,logo FROM setting LIMIT 1')->fetch();
    if(!$hospital||trim((string)$hospital['nama_instansi'])==='')fail('Kop rumah sakit pada tabel setting SIMRS belum tersedia.',503);
    $signers=letter_signers($r);$grids=letter_main_grids($r,$signers);
    $pdf=new PengajuanPdf('P','mm','A4',true,'UTF-8',false);$pdf->documentNumber=$r['no_pengajuan'];$pdf->setPrintHeader(false);$pdf->setPrintFooter(true);$pdf->SetCreator('SIPENSA-RSPI');$pdf->SetTitle('Surat Pengajuan Pengadaan '.$r['no_pengajuan']);$pdf->SetMargins(14,14,14);$pdf->SetAutoPageBreak(false,18);$pdf->SetFont('helvetica','',9);$pdf->SetTextColor(0);$pdf->AddPage();letter_header($pdf,$hospital);
    $pdf->SetCellPaddings(1,.6,1,.6);$pdf->setCellHeightRatio(1.15);$pdf->SetFont('helvetica','B',11);
    $pdf->MultiCell(182,6.5,'SURAT PENGAJUAN PENGADAAN SARANA & PRASARANA',0,'C');$pdf->SetFont('helvetica','',9);
    $pdf->MultiCell(182,5.5,'Nomor Pengajuan: '.$r['no_pengajuan'].' | Tanggal: '.letter_date($r['tanggal']),0,'C');$pdf->Ln(1);
    $layout=letter_signature_layout($pdf,$signers);$available=281-$pdf->GetY();$font=9.0;$required=0;
    do{$required=7+$layout['height'];foreach($grids as $rows)$required+=8+array_sum(letter_grid_heights($pdf,$rows,$font));if($required<=$available)break;$font-=.5;}while($font>=6);
    if($required>$available)fail('Isi pengajuan terlalu panjang untuk satu halaman A4. Periksa panjang isian pengajuan sebelum mencetak.',422);
    // Measure first: no page break or text truncation can move sections I-IV off page one.
    foreach($grids as $title=>$rows){letter_heading($pdf,$title);letter_grid($pdf,$rows,$font);$pdf->Ln(1);}
    letter_heading($pdf,'IV. PENGESAHAN ELEKTRONIK PIHAK TERKAIT');letter_signatures($pdf,$signers,$layout);
    letter_photos($pdf,$r);return $pdf;
}
function export_pengajuan(array $r): never {
    $pdf=pengajuan_pdf($r);if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
    $bytes=$pdf->Output('','S');$filename='pengajuan-'.preg_replace('/[^A-Za-z0-9_-]/','_',$r['no_pengajuan']).'.pdf';
    header('Content-Type: application/pdf');header('Content-Disposition: inline; filename="'.$filename.'"');
    header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');header('Content-Length: '.strlen($bytes));
    echo $bytes;exit;
}
