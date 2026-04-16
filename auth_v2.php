<?php
require_once('includes/load.php');
include 'rsa_encrypt.php'; // RSA functions

// Check if form was submitted
if(isset($_POST['username']) && isset($_POST['password'])) {

    $username = remove_junk($_POST['username']);
    $passwordInput = remove_junk($_POST['password']);

    // Validate inputs
    if(empty($username) || empty($passwordInput)) {
        $session->msg('d', 'Please fill in all fields');
        redirect('login.php', false);
        exit();
    }

    try {
        // Fetch user from database
        $query = "SELECT * FROM users WHERE username = '{$username}' LIMIT 1";
        $result = $db->query($query);
        $num_rows = $db->num_rows($result);

        if($num_rows == 0) {
            // User not found
            $session->msg('d', 'Invalid username or password');
            redirect('login.php', false);
            exit();
        }

        $userResult = $db->fetch_assoc($result);
        $storedPassword = $userResult['password'];
        $passwordMatched = false;

        // Check if password is old bcrypt format (migration case)
        if(str_starts_with($storedPassword, '$2y$') || str_starts_with($storedPassword, '$2a$') || str_starts_with($storedPassword, '$2b$')) {
            // Old bcrypt password - verify with bcrypt
            if(password_verify($passwordInput, $storedPassword)) {
                $passwordMatched = true;

                // Convert to RSA encryption for future logins
                try {
                    $passwordRSA = encryptPassword($passwordInput);
                    $passwordRSA_safe = $db->escape($passwordRSA);
                    $sqlUpdate = "UPDATE users SET password = '{$passwordRSA_safe}' WHERE id = {$userResult['id']}";
                    $db->query($sqlUpdate);
                    error_log("Password migrated from bcrypt to RSA for user: " . $username);
                } catch (Exception $e) {
                    error_log("Password migration failed for user: " . $username . " - " . $e->getMessage());
                    // Don't fail login, but user will need to re-login next time with RSA
                }
            }
        } else {
            // Already RSA encrypted - decrypt and compare
            try {
                $decryptedPassword = decryptPassword($storedPassword);
                if($passwordInput === $decryptedPassword) {
                    $passwordMatched = true;
                }
            } catch (Exception $e) {
                error_log("Password decryption failed for user: " . $username . " - " . $e->getMessage());
                $session->msg('d', 'Login error. Please try again.');
                redirect('login.php', false);
                exit();
            }
        }

        // Check if password matched
        if($passwordMatched) {
            // Check user status
            if($userResult['status'] == 0) {
                $session->msg('d', 'Your account has been deactivated. Contact administrator.');
                redirect('login.php', false);
                exit();
            }

            // Successful login
            $session->login($userResult['id']);
            
            // Update last login timestamp
            $sqlLastLogin = "UPDATE users SET last_login = NOW() WHERE id = {$userResult['id']}";
            $db->query($sqlLastLogin);

            $session->msg('s', 'Welcome ' . $userResult['name'] . '!');
            redirect('index.php', false);
        } else {
            // Invalid password
            $session->msg('d', 'Invalid username or password');
            redirect('login.php', false);
            exit();
        }

    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        $session->msg('d', 'An error occurred during login. Please try again.');
        redirect('login.php', false);
        exit();
    }

} else {
    // Check if user is already logged in
    if($session->isUserLoggedIn()) {
        redirect('index.php', false);
        exit();
    }
}
?>

<?php include_once('layouts/header.php'); ?>
<?php echo display_msg($msg); ?>

<div class="container">
  <div class="row">
    <div class="col-md-4 col-md-offset-4">
      <div class="panel panel-default" style="margin-top: 50px;">
        <div class="panel-heading">
          <h3 class="panel-title"><strong>User Login</strong></h3>
        </div>
        <div class="panel-body">
          <form method="post" action="login.php">
            <div class="form-group">
              <label for="username">Username</label>
              <input type="text" class="form-control" id="username" name="username" placeholder="Enter your username" required>
            </div>
            <div class="form-group">
              <label for="password">Password</label>
              <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include_once('layouts/footer.php'); ?>