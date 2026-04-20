<?php
require_once 'vendor/autoload.php';
require_once 'config/bpjs_config.php';
require_once 'lib/BpjsBridge.php';

// Masukkan kredensial ke array
$configArr = [
    'cons_id' => $cons_id, 'secret_key' => $secret_key, 'user_key' => $user_key,
    'base_url' => $base_url, 'auth_user' => $auth_user, 'auth_pass' => $auth_pass,
    'kd_aplikasi' => $kd_aplikasi
];

/**
 * 1. QUERY DATA
 * Mencari pasien yang no_ktp (NIK) ada, tapi no_peserta (Noka) kosong/kosong string.
 * Kita beri LIMIT agar proses tidak berat jika datanya puluhan ribu.
 */
$sql = "SELECT no_rkm_medis, nm_pasien, no_ktp , no_peserta
        FROM pasien 
        WHERE (no_peserta IS NULL OR no_peserta = '' OR no_peserta = '-' OR no_peserta = '0') 
        AND (no_ktp IS NOT NULL AND no_ktp != '' AND no_ktp != '-')
        LIMIT 4000";

$result = $conn->query($sql);

echo "====================================================\n";
echo "   SINKRONISASI NOKA BPJS VIA NIK (TABLE: PASIEN)   \n";
echo "====================================================\n";

if ($result->num_rows > 0) {
    $successCount = 0;
    $failCount = 0;

    while ($row = $result->fetch_assoc()) {
        $norm = $row['no_rkm_medis'];
        $nik  = trim($row['no_ktp']);
        $nama = $row['nm_pasien'];

        // Bersihkan NIK dari karakter non-angka jika ada
        $nik_clean = preg_replace('/[^0-9]/', '', $nik);

        echo "[$norm] $nama ($nik_clean) -> ";

        // Validasi NIK standar (16 digit)
        if (strlen($nik_clean) != 16) {
            echo "GAGAL: NIK tidak valid (bukan 16 digit)\n";
            $failCount++;
            continue;
        }

        // 2. REQUEST KE BPJS
        $res = BpjsBridge::getPeserta('nik', $nik_clean, $configArr);

        if ($res['status']) {
            $noka_dari_bpjs = $res['data']['noKartu'];
            
            // 3. UPDATE KE TABEL PASIEN
            // Kita gunakan no_rkm_medis sebagai acuan update agar lebih akurat
            $stmt = $conn->prepare("UPDATE pasien SET no_peserta = ? WHERE no_rkm_medis = ?");
            $stmt->bind_param("ss", $noka_dari_bpjs, $norm);
            
            if ($stmt->execute()) {
                echo "BERHASIL (Noka: $noka_dari_bpjs)\n";
                $successCount++;
            } else {
                echo "GAGAL UPDATE DB: " . $conn->error . "\n";
                $failCount++;
            }
            $stmt->close();
        } else {
            echo "GAGAL BPJS: " . $res['msg'] . "\n";
            $failCount++;
        }

        // Jeda 300ms agar tidak terkena DDoS protection BPJS
        usleep(300000);
    }

    echo "----------------------------------------------------\n";
    echo "Selesai! Berhasil: $successCount, Gagal: $failCount\n";
    echo "====================================================\n";

} else {
    echo "Tidak ada data pasien yang perlu diupdate.\n";
}

$conn->close();