<?php
  $page_title = 'Add Sale';
  require_once('includes/load.php');
  // Checkin What level user has permission to view this page
   page_require_level(3);
?>
<?php

  if(isset($_POST['add_sale'])){
    $req_fields = array('s_id','quantity','price','total', 'date' );
    validate_fields($req_fields);
        if(empty($errors)){
          $p_id_raw  = (int)$_POST['s_id'];
          $s_qty_raw = (int)$_POST['quantity'];
          $s_total_raw = $_POST['total'];
          $date_raw  = $_POST['date'];

          // Escape for SQL
          $p_id   = $db->escape($p_id_raw);
          $s_qty  = $db->escape($s_qty_raw);
          $s_total= $db->escape($s_total_raw);
          $s_date = make_date();

          // Compute SHA-256 hashes in PHP
          $product_id_hash = hash('sha256', (string)$p_id_raw);
          $qty_hash        = hash('sha256', (string)$s_qty_raw);
          $price_hash      = hash('sha256', (string)$s_total_raw);
          $date_hash       = hash('sha256', $s_date);

          // Escape hashes
          $product_id_hash_db = $db->escape($product_id_hash);
          $qty_hash_db        = $db->escape($qty_hash);
          $price_hash_db      = $db->escape($price_hash);
          $date_hash_db       = $db->escape($date_hash);

          $sql = "CALL add_sale('{$p_id}','{$s_qty}','{$s_total}','{$s_date}','{$product_id_hash_db}','{$qty_hash_db}','{$price_hash_db}','{$date_hash_db}')";
                if($db->query($sql)){
                  update_product_qty($s_qty,$p_id);
                  $session->msg('s',"Sale added. ");
                  redirect('add_sale.php', false);
                } else {
                  $session->msg('d',' Sorry failed to add!');
                  redirect('add_sale.php', false);
                }
        } else {
           $session->msg("d", $errors);
           redirect('add_sale.php',false);
        }
  }

?>
<?php include_once('layouts/header.php'); ?>
<div class="row">
  <div class="col-md-6">
    <?php echo display_msg($msg); ?>
    <form method="post" action="ajax.php" autocomplete="off" id="sug-form">
        <div class="form-group">
          <div class="input-group">
            <span class="input-group-btn">
              <button type="submit" class="btn btn-primary">Find It</button>
            </span>
            <input type="text" id="sug_input" class="form-control" name="title"  placeholder="Search for product name">
         </div>
         <div id="result" class="list-group"></div>
        </div>
    </form>
  </div>
</div>
<div class="row">

  <div class="col-md-12">
    <div class="panel panel-default">
      <div class="panel-heading clearfix">
        <strong>
          <span class="glyphicon glyphicon-th"></span>
          <span>Sale Eidt</span>
       </strong>
      </div>
      <div class="panel-body">
        <form method="post" action="add_sale.php">
         <table class="table table-bordered">
           <thead>
            <th> Item </th>
            <th> Price </th>
            <th> Qty </th>
            <th> Total </th>
            <th> Date</th>
            <th> Action</th>
           </thead>
             <tbody  id="product_info"> </tbody>
         </table>
       </form>
      </div>
    </div>
  </div>

</div>

<?php include_once('layouts/footer.php'); ?>
