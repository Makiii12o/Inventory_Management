<?php
define('PRIVATE_KEY_FILE', __DIR__ . '/Keys/private_key.pem');;
define('PUBLIC_KEY_FILE', __DIR__ . '/Keys/public_key.pem');
define('KEY_PASSPHRASE', 'YourStrongPassphraseHere');

if (!file_exists(PRIVATE_KEY_FILE) || !file_exists(PUBLIC_KEY_FILE)) {

    $config = [
        "private_key_bits" => 2048,
        "private_key_type" => OPENSSL_KEYTYPE_RSA,
        "config" => "C:/xampp/php/extras/ssl/openssl.cnf", // full path to openssl.cnf
    ];

    $privateKeyResource = openssl_pkey_new($config);

    if (!$privateKeyResource) {
        die('Failed to generate private key: ' . openssl_error_string());
    }

    openssl_pkey_export($privateKeyResource, $privateKey, KEY_PASSPHRASE, $config);
    file_put_contents(PRIVATE_KEY_FILE, $privateKey);

    $keyDetails = openssl_pkey_get_details($privateKeyResource);
    $publicKey = $keyDetails['key'];
    file_put_contents(PUBLIC_KEY_FILE, $publicKey);

    echo "RSA keys generated successfully!\n";
} else {
    echo "RSA keys already exist.\n";
}
?>