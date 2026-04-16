<?php
require_once('includes/load.php');
include 'rsa_encrypt.php';

// WARNING: You must know the plaintext passwords of your old users
$old_users = [
    'Admin' => 'admin',  // replace with actual passwords
    

];

foreach($old_users as $username => $plaintextPassword){
    // Encrypt password using RSA
    $passwordRSA = encryptPassword($plaintextPassword);

    // Escape for MySqli_DB
    $passwordDB = $db->escape($passwordRSA);
    $usernameDB = $db->escape($username);

    // Update password in DB
    $sql = "UPDATE users SET password='{$passwordDB}' WHERE username='{$usernameDB}'";
    if($db->query($sql)){
        echo "Password for '{$username}' converted to RSA successfully.<br>";
    } else {
        echo "Failed to convert password for '{$username}'.<br>";
    }
}

echo "<br>All selected old users are now RSA-encrypted!";
?>