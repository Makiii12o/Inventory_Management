<?php
$page_title = 'Add User';
require_once('includes/load.php');
page_require_level(1);
include 'rsa_encrypt.php'; // RSA functions
$groups = find_all('user_groups');

if(isset($_POST['add_user'])){
    $req_fields = array('full-name','username','password','level');
    validate_fields($req_fields);

    if(empty($errors)){
        $name       = remove_junk($db->escape($_POST['full-name']));
        $username   = remove_junk($db->escape($_POST['username']));
        $password_plain = remove_junk($_POST['password']);

        // Validate password strength
        if(strlen($password_plain) < 6) {
            $session->msg('d', 'Password must be at least 6 characters long');
            redirect('add_user.php', false);
            exit();
        }

        // Check if username already exists
        $query = "SELECT id FROM users WHERE username = '{$username}' LIMIT 1";
        $result = $db->query($query);
        $num_rows = $db->num_rows($result);
        
        if($num_rows > 0) {
            $session->msg('d', 'Username already exists. Please choose another.');
            redirect('add_user.php', false);
            exit();
        }

        // Encrypt password with RSA
        try {
            $password_encrypted = encryptPassword($password_plain);
            $password_db_safe = $db->escape($password_encrypted);
        } catch (Exception $e) {
            $session->msg('d', 'Password encryption failed. Please try again.');
            error_log("Add user encryption error: " . $e->getMessage());
            redirect('add_user.php', false);
            exit();
        }

        // Generate hashes for new fields
        $name_hash = hash('sha256', $_POST['full-name']);
        $username_hash = hash('sha256', $_POST['username']);
        $image_hash = hash('sha256', 'no_image.jpg');
        $status_hash = hash('sha256', '1');

        $user_level = (int)$db->escape($_POST['level']);

        // Insert user with hashes
        $insertSql = "INSERT INTO users (name, username, password, user_level, status, name_hash, username_hash, image_hash, status_hash) 
                      VALUES ('{$name}', '{$username}', '{$password_db_safe}', {$user_level}, 1, '{$name_hash}', '{$username_hash}', '{$image_hash}', '{$status_hash}')";
        
        if($db->query($insertSql)){
            $session->msg('s',"User account has been created successfully!");
            redirect('add_user.php', false);
        } else {
            $session->msg('d','Sorry, failed to create account!');
            error_log("Database insert error: " . $db->error);
            redirect('add_user.php', false);
        }
    } else {
        $session->msg("d", $errors);
        redirect('add_user.php', false);
    }
}
?>

<?php include_once('layouts/header.php'); ?>
<?php echo display_msg($msg); ?>
<div class="row">
  <div class="panel panel-default">
    <div class="panel-heading">
      <strong><span class="glyphicon glyphicon-th"></span> Add New User</strong>
    </div>
    <div class="panel-body">
      <div class="col-md-6">
        <form method="post" action="add_user.php">
          <div class="form-group">
              <label for="name">Full Name</label>
              <input type="text" class="form-control" name="full-name" placeholder="Full Name" required>
          </div>
          <div class="form-group">
              <label for="username">Username</label>
              <input type="text" class="form-control" name="username" placeholder="Username" required minlength="3">
          </div>
          <div class="form-group">
              <label for="password">Password</label>
              <input type="password" class="form-control" name="password" placeholder="Password (Min 6 characters)" required minlength="6">
          </div>
          <div class="form-group">
              <label for="level">User Role</label>
              <select class="form-control" name="level" required>
                <option value="">-- Select Role --</option>
                <?php foreach ($groups as $group ):?>
                   <option value="<?php echo $group['group_level'];?>"><?php echo ucwords($group['group_name']);?></option>
                <?php endforeach;?>
              </select>
          </div>
          <div class="form-group clearfix">
            <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
          </div>
      </form>
      </div>
    </div>
  </div>
</div>
<?php include_once('layouts/footer.php'); ?>