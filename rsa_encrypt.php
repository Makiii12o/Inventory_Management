<?php
/**
 * RSA Encryption/Decryption Functions
 * Secure password encryption using OpenSSL with complete error handling
 */

// Define key file paths
define('PRIVATE_KEY_FILE', __DIR__ . '/Keys/private_key.pem');
define('PUBLIC_KEY_FILE', __DIR__ . '/Keys/public_key.pem');

// Use environment variable for passphrase (more secure)
define('KEY_PASSPHRASE', getenv('RSA_KEY_PASSPHRASE') ?: 'YourStrongPassphraseHere');

/**
 * Validate that key files exist
 */
function validateKeyFiles() {
    if (!file_exists(PRIVATE_KEY_FILE)) {
        throw new Exception("Private key file not found at: " . PRIVATE_KEY_FILE);
    }
    if (!file_exists(PUBLIC_KEY_FILE)) {
        throw new Exception("Public key file not found at: " . PUBLIC_KEY_FILE);
    }
}

/**
 * Encrypt a string (password) using the public key
 * @param string $password - Plain text password to encrypt
 * @return string - Base64 encoded encrypted password
 * @throws Exception
 */
function encryptPassword($password) {
    try {
        // Validate inputs
        if (empty($password)) {
            throw new Exception("Password cannot be empty");
        }

        // Validate key files exist
        validateKeyFiles();

        // Read the public key
        $publicKeyContent = file_get_contents(PUBLIC_KEY_FILE);
        if ($publicKeyContent === false) {
            throw new Exception("Unable to read public key file");
        }

        // Get public key resource
        $publicKey = openssl_pkey_get_public($publicKeyContent);
        if ($publicKey === false) {
            throw new Exception("Invalid public key format: " . openssl_error_string());
        }

        // Encrypt the password
        $encrypted = '';
        $encryptionResult = openssl_public_encrypt($password, $encrypted, $publicKey);
        
        if ($encryptionResult === false) {
            throw new Exception("Encryption failed: " . openssl_error_string());
        }

        // Free the key resource
        openssl_free_key($publicKey);

        // Return base64 encoded encrypted data
        return base64_encode($encrypted);

    } catch (Exception $e) {
        error_log("Encryption Error: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Decrypt a string (password) using the private key
 * @param string $encryptedPassword - Base64 encoded encrypted password
 * @return string - Plain text decrypted password
 * @throws Exception
 */
function decryptPassword($encryptedPassword) {
    try {
        // Validate inputs
        if (empty($encryptedPassword)) {
            throw new Exception("Encrypted password cannot be empty");
        }

        // Validate key files exist
        validateKeyFiles();

        // Decode from base64
        $encryptedData = base64_decode($encryptedPassword, true);
        if ($encryptedData === false) {
            throw new Exception("Invalid base64 encoded data");
        }

        // Read the private key
        $privateKeyContent = file_get_contents(PRIVATE_KEY_FILE);
        if ($privateKeyContent === false) {
            throw new Exception("Unable to read private key file");
        }

        // Get private key resource with passphrase
        $privateKey = openssl_pkey_get_private($privateKeyContent, KEY_PASSPHRASE);
        if ($privateKey === false) {
            throw new Exception("Invalid private key or incorrect passphrase: " . openssl_error_string());
        }

        // Decrypt the password
        $decrypted = '';
        $decryptionResult = openssl_private_decrypt($encryptedData, $decrypted, $privateKey);
        
        if ($decryptionResult === false) {
            throw new Exception("Decryption failed: " . openssl_error_string());
        }

        // Free the key resource
        openssl_free_key($privateKey);

        return $decrypted;

    } catch (Exception $e) {
        error_log("Decryption Error: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Verify if an encrypted password matches a plain text password
 * @param string $plainPassword - Plain text password to verify
 * @param string $encryptedPassword - Base64 encoded encrypted password
 * @return boolean - True if passwords match
 */
function verifyPassword($plainPassword, $encryptedPassword) {
    try {
        $decrypted = decryptPassword($encryptedPassword);
        return $plainPassword === $decrypted;
    } catch (Exception $e) {
        error_log("Password Verification Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Generate RSA key pair (Run this once to generate your keys)
 * @return array - Array with 'private_key' and 'public_key'
 * @throws Exception
 */
function generateRSAKeyPair($passphrase = 'YourStrongPassphraseHere') {
    try {
        $config = array(
            "digest_alg" => "sha256",
            "private_key_bits" => 2048,
            "private_key_type" => OPENSSL_KEYTYPE_RSA,
        );

        // Generate new private/public key pair
        $resource = openssl_pkey_new($config);
        
        if ($resource === false) {
            throw new Exception("Failed to generate key pair: " . openssl_error_string());
        }

        // Extract private key
        $privateKey = '';
        openssl_pkey_export($resource, $privateKey, $passphrase);

        // Extract public key
        $keyDetails = openssl_pkey_get_details($resource);
        $publicKey = $keyDetails["key"];

        // Free resource
        openssl_free_key($resource);

        return array(
            'private_key' => $privateKey,
            'public_key' => $publicKey
        );

    } catch (Exception $e) {
        error_log("Key Generation Error: " . $e->getMessage());
        throw $e;
    }
}

?>