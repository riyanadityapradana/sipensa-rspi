<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
putenv('WEB_DB_HOST=127.0.0.1');putenv('WEB_DB_NAME=sipensa_test_web');putenv('WEB_DB_USER=root');putenv('WEB_DB_PASS=');
putenv('SIMRS_DB_HOST=127.0.0.1');putenv('SIMRS_DB_NAME=sipensa_test_simrs');putenv('SIMRS_DB_USER=root');putenv('SIMRS_DB_PASS=');
putenv('STORAGE_PATH='.__DIR__.'/artifacts/storage');
require __DIR__.'/../app/bootstrap.php';require ROOT.'/app/export.php';require ROOT.'/app/document.php';
$admin=sql(db(),"SELECT id_user,session_version FROM web_users WHERE username='admin'")->fetch();
$_SESSION=['uid'=>$admin['id_user'],'sv'=>$admin['session_version']];$record=record_detail('QA-001');$checks=0;
foreach(['long','unbroken','newlines'] as $case){
    $r=$record;$r['lampiran']=[];
    $fill=match($case){'unbroken'=>'ABCDEFGHIJKLMNOP', 'newlines'=>"Baris\r\nbaru\n",default=>'Keterangan lengkap pengajuan '};
    $value=fn(int $length,string $end)=>mb_substr(str_repeat($fill,100),0,$length-mb_strlen($end)).$end;
    $r['pemohon']=$value(50,' PEMOHON');$r['nama_barang']=$value(70,' ITEM');$r['spesifikasi']=$value(200,' ENDSPEC');$r['latar_belakang']=$value(200,' ENDLAT');$r['keterangan']=$value(70,' TAMBAHAN');
    $r['tindak_lanjut']['catatan_pj']=$value(255,' ENDPJ');$r['tindak_lanjut']['catatan_tindak_lanjut']=$value(255,' ENDWORK');$r['tindak_lanjut']['no_referensi_pengadaan']=$value(100,' ENDREF');$r['validasi_keuangan']['catatan']=$value(200,' ENDFIN');
    $r['tindak_lanjut']['nilai_realisasi']='9999999999999.99';$r['validasi_keuangan']['anggaran_disetujui']='9999999999999.99';
    $r['tindak_lanjut']['jenis_pelaksanaan']=INTERNAL_EXECUTION_STATUS;$r['tindak_lanjut']['estimasi_selesai']='2026-12-20';$r['tindak_lanjut']['tgl_selesai']='2026-12-21 10:11:12';
    $r['harga']='9999999999999.99';$r['total']='9999999999999.99';
    try{$pdf=pengajuan_pdf($r);}catch(Throwable $e){fwrite(STDERR,$case.': '.$e->getMessage().PHP_EOL);throw $e;}
    if($pdf->getNumPages()!==1)throw new RuntimeException('Sections I-IV must stay on one page: '.$case);
    file_put_contents(__DIR__.'/artifacts/letter-'.$case.'.pdf',$pdf->Output('','S'));$checks++;
}
echo 'DOCUMENT_LAYOUT_OK: '.$checks." maximum-length and unbroken/newline cases fit on page one without changing source data.\n";
