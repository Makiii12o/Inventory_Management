<?php
// backfill_hashes.php
// Run once to generate hashes for existing products, sales, categories, user_groups, and users.

require_once 'includes/load.php';
global $db;

/**
 * PRODUCTS
 */
function backfill_product_hashes() {
  global $db;
  $products = find_all('products');
  if (!$products) {
    echo "No products found.\n";
    return;
  }

  foreach ($products as $product) {
    if (!empty($product['name_hash']) &&
        !empty($product['quantity_hash']) &&
        !empty($product['buy_price_hash']) &&
        !empty($product['sale_price_hash']) &&
        !empty($product['date_hash'])) {
      continue;
    }

    $p_id       = (int)$product['id'];
    $p_name_raw = $product['name'];
    $p_qty_raw  = $product['quantity'];
    $p_buy_raw  = $product['buy_price'];
    $p_sale_raw = $product['sale_price'];
    $p_cat      = (int)$product['categorie_id'];
    $media_id   = (int)$product['media_id'];
    $date_val   = $product['date'];

    $name_hash       = hash('sha256', $p_name_raw);
    $quantity_hash   = hash('sha256', (string)$p_qty_raw);
    $buy_price_hash  = hash('sha256', (string)$p_buy_raw);
    $sale_price_hash = hash('sha256', (string)$p_sale_raw);
    $date_hash       = hash('sha256', $date_val);

    $p_name_db       = $db->escape($p_name_raw);
    $p_qty_db        = $db->escape($p_qty_raw);
    $p_buy_db        = $db->escape($p_buy_raw);
    $p_sale_db       = $db->escape($p_sale_raw);
    $date_db         = $db->escape($date_val);
    $name_hash_db       = $db->escape($name_hash);
    $quantity_hash_db   = $db->escape($quantity_hash);
    $buy_price_hash_db  = $db->escape($buy_price_hash);
    $sale_price_hash_db = $db->escape($sale_price_hash);
    $date_hash_db       = $db->escape($date_hash);

    // Uses stored procedure edit_product
    $sql = "CALL edit_product('{$p_id}','{$p_name_db}','{$p_qty_db}','{$p_buy_db}','{$p_sale_db}','{$p_cat}','{$media_id}', '{$date_db}', '{$name_hash_db}', '{$quantity_hash_db}', '{$buy_price_hash_db}', '{$sale_price_hash_db}', '{$date_hash_db}')";
    $result = $db->query($sql);

    echo $result ? "Updated product ID {$p_id}\n" : "Failed to update product ID {$p_id}\n";
  }
}

/**
 * SALES
 */
function backfill_sales_hashes() {
  global $db;
  $sales = find_all('sales');
  if (!$sales) {
    echo "No sales found.\n";
    return;
  }

  foreach ($sales as $sale) {
    if (!empty($sale['product_id_hash']) &&
        !empty($sale['qty_hash']) &&
        !empty($sale['price_hash']) &&
        !empty($sale['date_hash'])) {
      continue;
    }

    $id_raw         = (int)$sale['id'];
    $product_id_raw = (int)$sale['product_id'];
    $qty_raw        = $sale['qty'];
    $price_raw      = $sale['price'];
    $date_raw       = $sale['date'];  // Y-m-d

    $product_id_hash = hash('sha256', (string)$product_id_raw);
    $qty_hash        = hash('sha256', (string)$qty_raw);
    $price_hash      = hash('sha256', (string)$price_raw);
    $date_hash       = hash('sha256', $date_raw);

    $product_id_db      = $db->escape($product_id_raw);
    $qty_db             = $db->escape($qty_raw);
    $price_db           = $db->escape($price_raw);
    $date_db            = $db->escape($date_raw);
    $product_id_hash_db = $db->escape($product_id_hash);
    $qty_hash_db        = $db->escape($qty_hash);
    $price_hash_db      = $db->escape($price_hash);
    $date_hash_db       = $db->escape($date_hash);

    // Uses stored procedure edit_sale
    $sql = "CALL edit_sale('{$id_raw}','{$product_id_db}','{$qty_db}','{$price_db}','{$date_db}','{$product_id_hash_db}','{$qty_hash_db}','{$price_hash_db}','{$date_hash_db}')";
    $result = $db->query($sql);

    echo $result ? "Updated sale ID {$id_raw}\n" : "Failed to update sale ID {$id_raw}\n";
  }
}

/**
 * CATEGORIES
 */
function backfill_category_hashes() {
  global $db;
  $cats = find_all('categories');
  if (!$cats) {
    echo "No categories found.\n";
    return;
  }

  foreach ($cats as $cat) {
    if (!empty($cat['name_hash'])) {
      continue;
    }

    $id_raw   = (int)$cat['id'];
    $name_raw = $cat['name'];
    $name_hash = hash('sha256', $name_raw);

    $name_hash_db = $db->escape($name_hash);
    $id_db        = (int)$id_raw;

    $sql = "UPDATE categories SET name_hash = '{$name_hash_db}' WHERE id = {$id_db} LIMIT 1";
    $result = $db->query($sql);

    echo $result ? "Updated category ID {$id_raw}\n" : "Failed to update category ID {$id_raw}\n";
  }
}

/**
 * USER_GROUPS
 */
function backfill_user_group_hashes() {
  global $db;
  $groups = find_all('user_groups');
  if (!$groups) {
    echo "No user_groups found.\n";
    return;
  }

  foreach ($groups as $group) {
    if (!empty($group['group_name_hash']) &&
        !empty($group['group_level_hash']) &&
        !empty($group['group_status_hash'])) {
      continue;
    }

    $id_raw     = (int)$group['id'];
    $name_raw   = $group['group_name'];
    $level_raw  = $group['group_level'];
    $status_raw = $group['group_status'];

    $name_hash   = hash('sha256', $name_raw);
    $level_hash  = hash('sha256', (string)$level_raw);
    $status_hash = hash('sha256', (string)$status_raw);

    $name_hash_db   = $db->escape($name_hash);
    $level_hash_db  = $db->escape($level_hash);
    $status_hash_db = $db->escape($status_hash);
    $id_db          = (int)$id_raw;

    $sql = "UPDATE user_groups
            SET group_name_hash = '{$name_hash_db}',
                group_level_hash = '{$level_hash_db}',
                group_status_hash = '{$status_hash_db}'
            WHERE id = {$id_db} LIMIT 1";
    $result = $db->query($sql);

    echo $result ? "Updated user_group ID {$id_raw}\n" : "Failed to update user_group ID {$id_raw}\n";
  }
}

/**
 * USERS  (password already hashed, we hash the other fields)
 */
function backfill_user_hashes() {
  global $db;
  $users = find_all('users');
  if (!$users) {
    echo "No users found.\n";
    return;
  }

  foreach ($users as $user) {
    if (!empty($user['name_hash']) &&
        !empty($user['username_hash']) &&
        !empty($user['image_hash']) &&
        !empty($user['status_hash']) &&
        (!isset($user['last_login']) || !empty($user['last_login_hash']))) {
      continue;
    }

    $id_raw       = (int)$user['id'];
    $name_raw     = $user['name'];
    $username_raw = $user['username'];
    $image_raw    = $user['image'];
    $status_raw   = $user['status'];
    $last_login   = $user['last_login']; // can be NULL

    $name_hash        = hash('sha256', $name_raw);
    $username_hash    = hash('sha256', $username_raw);
    $image_hash       = hash('sha256', $image_raw);
    $status_hash      = hash('sha256', (string)$status_raw);
    $last_login_hash  = $last_login ? hash('sha256', $last_login) : null;

    $name_hash_db        = $db->escape($name_hash);
    $username_hash_db    = $db->escape($username_hash);
    $image_hash_db       = $db->escape($image_hash);
    $status_hash_db      = $db->escape($status_hash);
    $id_db               = (int)$id_raw;
    $last_login_hash_sql = $last_login_hash ? "'" . $db->escape($last_login_hash) . "'" : "NULL";

    $sql = "UPDATE users
            SET name_hash = '{$name_hash_db}',
                username_hash = '{$username_hash_db}',
                image_hash = '{$image_hash_db}',
                status_hash = '{$status_hash_db}',
                last_login_hash = {$last_login_hash_sql}
            WHERE id = {$id_db} LIMIT 1";
    $result = $db->query($sql);

    echo $result ? "Updated user ID {$id_raw}\n" : "Failed to update user ID {$id_raw}\n";
  }
}

// Run all backfills
backfill_product_hashes();
backfill_sales_hashes();
backfill_category_hashes();
backfill_user_group_hashes();
backfill_user_hashes();

echo "All backfills done.\n";