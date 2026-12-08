<?php
declare(strict_types=1);
const REPORT_TITLE='Rekapitulasi Pengadaan';
function report_basename(array $filters): string {
    $from=$filters['from']??'';$to=$filters['to']??'';
    if($from!==''&&$to!==''&&$from===date('Y-m-01',strtotime($from))&&$to===date('Y-m-t',strtotime($from)))$period=substr($from,0,7);
    elseif($from!==''&&$to!=='')$period=$from.'_sd_'.$to;
    elseif($from!=='')$period='Mulai_'.$from;
    elseif($to!=='')$period='Sampai_'.$to;
    else $period='Semua_Periode';
    return 'Rekapitulasi_Pengadaan_'.$period;
}
function report_columns(): array {return ['No. Pengajuan','Tanggal','Unit','Pemohon','Barang / Pekerjaan','Status PJ','Status Keuangan','Progres','Jumlah Pengajuan','Estimasi Awal','Jumlah ACC','Pagu ACC','Realisasi','Jenis Pelaksanaan','Estimasi Selesai','Tanggal Selesai'];}
function report_values(array $r): array {return [$r['no_pengajuan'],$r['tanggal'],$r['unit'],$r['pemohon'],$r['nama_barang'],$r['tindak_lanjut']['status_proses'],$r['validasi_keuangan']['status_validasi']??'Belum Validasi',$r['tindak_lanjut']['status_tindak_lanjut'],(float)$r['jumlah'],(float)$r['total'],(float)($r['validasi_keuangan']['jumlah_disetujui']??0),(float)($r['validasi_keuangan']['anggaran_disetujui']??0),isset($r['tindak_lanjut']['nilai_realisasi'])?(float)$r['tindak_lanjut']['nilai_realisasi']:null,$r['tindak_lanjut']['jenis_pelaksanaan']??null,empty($r['tindak_lanjut']['estimasi_selesai'])?null:execution_date($r['tindak_lanjut']['estimasi_selesai']),empty($r['tindak_lanjut']['tgl_selesai'])?null:execution_date($r['tindak_lanjut']['tgl_selesai'])];}
function realization_label(mixed $value): string {return $value===null?'—':money($value);}
function report_totals(array $rows): array {$t=['estimate'=>0.0,'budget'=>0.0,'actual'=>0.0];foreach($rows as $r){$t['estimate']+=(float)$r['total'];$t['budget']+=(float)($r['validasi_keuangan']['anggaran_disetujui']??0);$t['actual']+=(float)($r['tindak_lanjut']['nilai_realisasi']??0);}return $t;}
function zip_document(array $files): string {
    $body='';$directory='';$offset=0;foreach($files as $name=>$data){$compressed=gzdeflate($data);$crc=crc32($data);$len=strlen($compressed);$size=strlen($data);$n=strlen($name);
        $local=pack('VvvvvvVVVvv',0x04034b50,20,0,8,0,0,$crc,$len,$size,$n,0).$name.$compressed;
        $directory.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,8,0,0,$crc,$len,$size,$n,0,0,0,0,0,$offset).$name;$body.=$local;$offset+=strlen($local);
    }return $body.$directory.pack('VvvvvVVv',0x06054b50,0,0,count($files),count($files),strlen($directory),strlen($body),0);
}
function xlsx_bytes(array $rows): string {
    $data=[[REPORT_TITLE],report_columns()];foreach($rows as $r)$data[]=report_values($r);$totals=report_totals($rows);$data[]=['TOTAL','','','','','','','',null,$totals['estimate'],null,$totals['budget'],$totals['actual'],null,null,null];
    $sheet='<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><dimension ref="A1:P'.count($data).'"/><sheetViews><sheetView workbookViewId="0"><pane ySplit="2" topLeftCell="A3" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A3" sqref="A3"/></sheetView></sheetViews><cols><col min="1" max="16" width="24" customWidth="1"/></cols><sheetData>';
    foreach($data as $i=>$row){$style=$i===0?' s="1"':($i===1||$i===count($data)-1?' s="2"':'');$sheet.='<row r="'.($i+1).'"'.($i===0?' ht="25" customHeight="1"':'').'>';foreach($row as $j=>$v){$cell=chr(65+$j).($i+1);if(is_float($v)||is_int($v))$sheet.='<c r="'.$cell.'"'.$style.'><v>'.$v.'</v></c>';else $sheet.='<c r="'.$cell.'"'.$style.' t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars((string)$v,ENT_XML1|ENT_QUOTES,'UTF-8').'</t></is></c>';}$sheet.='</row>';}$sheet.='</sheetData><autoFilter ref="A2:P'.max(2,count($data)-1).'"/><mergeCells count="1"><mergeCell ref="A1:P1"/></mergeCells></worksheet>';
    return zip_document([
        '[Content_Types].xml'=>'<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        '_rels/.rels'=>'<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml'=>'<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="'.REPORT_TITLE.'" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels'=>'<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
        'xl/styles.xml'=>'<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
        'xl/worksheets/sheet1.xml'=>$sheet]);
}
function export_report(string $format,array $rows,array $f): never {
    $filename=report_basename($f);header('Cache-Control: no-store');
    if($format==='xlsx'){header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');header('Content-Disposition: attachment; filename="'.$filename.'.xlsx"');echo xlsx_bytes($rows);exit;}
    if($format!=='pdf')fail('Format ekspor tidak tersedia.',404);
    if(is_file(ROOT.'/library/tcpdf/tcpdf.php'))require_once ROOT.'/library/tcpdf/tcpdf.php';elseif(is_file(ROOT.'/vendor/autoload.php'))require_once ROOT.'/vendor/autoload.php';
    if(!class_exists('TCPDF'))fail('Pustaka PDF belum terpasang. Jalankan composer install.',503);
    $pdf=new TCPDF('L','mm','A4',true,'UTF-8',false);$pdf->setPrintHeader(false);$pdf->setPrintFooter(true);$pdf->SetCreator('SIPENSA-RSPI');$pdf->SetTitle(REPORT_TITLE);$pdf->SetMargins(10,12,10);$pdf->SetAutoPageBreak(true,14);$pdf->AddPage();$pdf->SetFont('helvetica','',8);
    $html='<h2 style="color:#1766ad">SIPENSA-RSPI — '.REPORT_TITLE.'</h2><p>Periode '.e($f['from']?:'Awal').' s.d. '.e($f['to']?:'Akhir').' | '.count($rows).' pengajuan | Dicetak '.date('d/m/Y H:i').' '.e(date('T')).'</p><table border="1" cellpadding="4"><thead><tr style="background-color:#e8f3ff">';
    $headers=['No. Pengajuan','Tanggal / Unit','Barang / Pekerjaan','PJ / Keuangan','Progres','Estimasi','Pagu ACC','Realisasi'];foreach($headers as $h)$html.='<th>'.e($h).'</th>';$html.='</tr></thead><tbody>';
    foreach($rows as $r){$html.='<tr>';foreach([$r['no_pengajuan'],$r['tanggal'].' / '.$r['unit'],$r['nama_barang'],$r['tindak_lanjut']['status_proses'].' / '.($r['validasi_keuangan']['status_validasi']??'Belum Validasi'),$r['tindak_lanjut']['status_tindak_lanjut'].' / '.($r['tindak_lanjut']['jenis_pelaksanaan']??'—').' | Estimasi: '.execution_date($r['tindak_lanjut']['estimasi_selesai']??null).' | Selesai: '.execution_date($r['tindak_lanjut']['tgl_selesai']??null),money($r['total']),money($r['validasi_keuangan']['anggaran_disetujui']??0),realization_label($r['tindak_lanjut']['nilai_realisasi']??null)] as $v)$html.='<td>'.e($v).'</td>';$html.='</tr>';}
    if(!$rows)$html.='<tr><td colspan="8">Tidak ada pengajuan pada filter ini.</td></tr>';$t=report_totals($rows);$html.='<tr style="background-color:#e8f3ff"><td colspan="5">TOTAL</td><td>'.money($t['estimate']).'</td><td>'.money($t['budget']).'</td><td>'.money($t['actual']).'</td></tr></tbody></table>';
    $pdf->writeHTML($html);$pdf->Output($filename.'.pdf','D');exit;
}
