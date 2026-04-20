<?php
use LZCompressor\LZString;

class BpjsBridge {
    public static function getPeserta($jenis, $nomor, $config) {
        date_default_timezone_set('UTC');
        $tstamp = time();
        
        // 1. Generate Signature
        $data = $config['cons_id'] . "&" . $tstamp;
        $signature = base64_encode(hash_hmac('sha256', $data, $config['secret_key'], true));
        $authorization = "Basic " . base64_encode($config['auth_user'].":".$config['auth_pass'].":".$config['kd_aplikasi']);

        $url = $config['base_url'] . "peserta/$jenis/$nomor";

        // 2. HTTP Request
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                "X-cons-id: " . $config['cons_id'],
                "X-timestamp: " . $tstamp,
                "X-signature: " . $signature,
                "X-authorization: " . $authorization,
                "user_key: " . $config['user_key']
            ],
        ]);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) return ["status" => false, "msg" => "CURL Error: " . $err];

        $res = json_decode($response, true);
        if ($res['metaData']['code'] != 200) {
            return ["status" => false, "msg" => $res['metaData']['message']];
        }

        // 3. Decrypt & Decompress
        $key = $config['cons_id'] . $config['secret_key'] . $tstamp;
        $decrypted = self::stringDecrypt($key, $res['response']);
        $original = LZString::decompressFromEncodedURIComponent($decrypted);
        
        return [
            "status" => true,
            "data" => json_decode($original, true)
        ];
    }

    private static function stringDecrypt($key, $string) {
        $key_hash = hex2bin(hash('sha256', $key));
        $iv = substr($key_hash, 0, 16);
        return openssl_decrypt(base64_decode($string), 'AES-256-CBC', $key_hash, OPENSSL_RAW_DATA, $iv);
    }
}