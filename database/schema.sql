CREATE TABLE web_users (
 id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nik VARCHAR(20) NULL UNIQUE,
 nama_tampilan VARCHAR(100) NOT NULL, username VARCHAR(50) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, keterangan_jabatan VARCHAR(100) NOT NULL DEFAULT '',
 is_active TINYINT NOT NULL DEFAULT 1, must_change_password TINYINT NOT NULL DEFAULT 0,
 session_version INT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE master_permissions (kode_permission VARCHAR(50) PRIMARY KEY,nama_permission VARCHAR(100) NOT NULL,modul VARCHAR(50) NOT NULL,deskripsi VARCHAR(255) NULL,urutan INT NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE user_permissions (id_user INT UNSIGNED NOT NULL,kode_permission VARCHAR(50) NOT NULL,granted_by_nik VARCHAR(20) NULL,granted_at DATETIME NOT NULL,PRIMARY KEY(id_user,kode_permission),FOREIGN KEY(id_user) REFERENCES web_users(id_user) ON DELETE CASCADE,FOREIGN KEY(kode_permission) REFERENCES master_permissions(kode_permission)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE tindak_lanjut_pengajuan (
 no_pengajuan VARCHAR(20) PRIMARY KEY,status_proses ENUM('Menunggu Verifikasi PJ','Cek Teknis','Disetujui PJ','Ditolak PJ') NOT NULL DEFAULT 'Menunggu Verifikasi PJ',
 jenis_pelaksanaan ENUM('Pembelian / Pengadaan','Pengerjaan / Jasa','Perbaikan / Penggantian Unit RS') NULL,
 status_tindak_lanjut ENUM('Belum Ditindaklanjuti','Sedang Diproses','Selesai') NOT NULL DEFAULT 'Belum Ditindaklanjuti',
 nik_pj_verifikator VARCHAR(20) NULL,catatan_pj VARCHAR(255) NULL,tgl_verifikasi_pj DATETIME NULL,
 nilai_realisasi DECIMAL(15,2) NULL,no_referensi_pengadaan VARCHAR(100) NULL,catatan_tindak_lanjut VARCHAR(255) NULL,
 estimasi_selesai DATE NULL,tgl_selesai DATETIME NULL,KEY idx_jenis_pelaksanaan(jenis_pelaksanaan),KEY idx_estimasi_selesai(estimasi_selesai),
 version INT UNSIGNED NOT NULL DEFAULT 0,updated_at DATETIME NOT NULL,KEY(status_proses),KEY(status_tindak_lanjut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE validasi_pengajuan_inventaris (no_pengajuan VARCHAR(20) PRIMARY KEY,nik_validator VARCHAR(20) NOT NULL,validated_at DATETIME NOT NULL,status_validasi ENUM('Disetujui Keuangan','Disetujui Sebagian','Ditolak Keuangan') NOT NULL,jumlah_disetujui DECIMAL(15,2) NOT NULL DEFAULT 0,anggaran_disetujui DECIMAL(15,2) NOT NULL DEFAULT 0,catatan VARCHAR(200) NOT NULL,KEY(status_validasi)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE lampiran_pengajuan_inventaris (id_lampiran BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,no_pengajuan VARCHAR(20) NOT NULL,nik_uploader VARCHAR(20) NOT NULL,jenis_lampiran ENUM('SURVEI_TEKNIS','BUKTI_SERAH_TERIMA') NOT NULL,nama_file_asli VARCHAR(150) NOT NULL,path_file VARCHAR(255) NOT NULL,mime_type VARCHAR(50) NOT NULL,ukuran_file INT NOT NULL,keterangan_gambar VARCHAR(200) NULL,uploaded_at DATETIME NOT NULL,KEY(no_pengajuan),KEY(jenis_lampiran)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE log_status_pengajuan (id_log BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,no_pengajuan VARCHAR(20) NULL,nik_aktor VARCHAR(20) NULL,id_user_aktor INT UNSIGNED NOT NULL,aksi_permission VARCHAR(50) NOT NULL,status_proses VARCHAR(30) NULL,status_validasi VARCHAR(30) NULL,status_tindak_lanjut VARCHAR(50) NULL,catatan_log VARCHAR(255) NOT NULL,created_at DATETIME NOT NULL,KEY(no_pengajuan),KEY(created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE login_attempts (attempt_key CHAR(64) PRIMARY KEY,failures INT NOT NULL DEFAULT 0,locked_until DATETIME NULL,updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE sync_jobs (id_job BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,no_pengajuan VARCHAR(20) NOT NULL,nik_aktor VARCHAR(20) NOT NULL,id_user_aktor INT UNSIGNED NOT NULL,target_pj VARCHAR(30) NOT NULL,target_simrs VARCHAR(20) NOT NULL,source_status VARCHAR(20) NOT NULL,expected_version INT NOT NULL,catatan VARCHAR(255) NOT NULL,status ENUM('pending','applied','failed','review') NOT NULL DEFAULT 'pending',error_message VARCHAR(255) NULL,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,sync_stage ENUM('pj','finance') NOT NULL DEFAULT 'pj',target_finance ENUM('Disetujui Keuangan','Disetujui Sebagian','Ditolak Keuangan') NULL,jumlah_disetujui DECIMAL(15,2) NULL,anggaran_disetujui DECIMAL(15,2) NULL,KEY(no_pengajuan,status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
