<?php
  class DBMgr {
    var $hostname;
    var $username;
    var $password;
    var $database;
    var $connection;
    var $env;
    var $salt;
    var $last_insert_id;
    var $fields=array();
    var $values=array();
    var $encrypt=array();
    var $do_md5=array();
    var $force_save_as_text=array();


function DBMgr($env) {
  $this->env = $env;
  $this->hostname=$env->db['hostname'];
  $this->username=$env->db['username'];
  $this->password=$env->db['password'];
  $this->database=$env->db['name'];
  if (isset($env->db['encrypt_salt_value']))
  		$this->salt=$env->db['encrypt_salt_value'];
    $this->fields=array();
    $this->values=array();
    $this->encrypt=array();
    $this->do_md5=array();
    $force_save_as_text=array();
  }

function execute($sql, $result_type=MYSQL_BOTH) {
  if (!$this->connect())
    return false;
  $rv = $this->query($sql,$result_type);
  $this->close();
  return $rv;
  }

function execute_one($sql, $result_type=MYSQL_BOTH) {
  $rv = $this->execute($sql,$result_type);
  return $rv[0];
  }

function connect() {
  $this->connection = mysqli_connect($this->hostname, $this->username, $this->password);
  if (!$this->connection) {
		$msg = "DB ERROR: could not connect.";  $this->env->log_msg($msg); throw new Exception("Error - could not connect to the database.",1001);
     }
  if (!mysqli_select_db($this->connection,$this->database ))  {
		$msg = "DB ERROR: could not select the db.";  $this->env->log_msg($msg); throw new Exception("Error - could not select the database.",1002);
     }
  return true;
  }

function insert($sql) {
  $result = mysqli_query($this->connection, $sql );
  if (mysqli_errno($this->connection)) {  $msg = "DB ERROR: " . mysqli_error($this->connection) . "  SQL: " . $sql;  $this->env->log_msg($msg); throw new Exception("Error - problem inserting data into the database.",1003);  }
  $insert_id = mysqli_insert_id($this->connection);
  return $insert_id;
  }

function update($sql) {
  $result = mysqli_query($this->connection, $sql );
  if (mysqli_errno($this->connection)) {  $msg = "DB ERROR: " . mysqli_error($this->connection) . "  SQL: " . $sql;  $this->env->log_msg($msg); throw new Exception("Error - problem updating data into the database.",1004);  }

  $num_rows = mysqli_affected_rows($this->connection);
  return $num_rows;
  }

function delete($table,$where_clause) {
  $sql = "delete from $table where " . $where_clause;
  $deleted_rows = $this->update($sql);
  return $deleted_rows;
  }

function query_one($sql, $result_type=MYSQL_BOTH) {

  $result = mysqli_query($this->connection,$sql );
  if (mysqli_errno($this->connection)) {  $msg = "DB ERROR: " . mysqli_error($this->connection) . "  SQL: " . $sql;  $this->env->log_msg($msg); throw new Exception("Error - problem getting data from the database.",1005);  }
  $num_rows = mysqli_num_rows($result);
  if ($num_rows == 0) {
    return 0;
    }

  $row = mysqli_fetch_array( $result, $result_type );

  mysqli_free_result($result);
  return $row;
  }

function query($sql, $result_type=MYSQL_BOTH) {

  $rows=array();
  $result = mysqli_query($this->connection,$sql );
  if (mysqli_errno($this->connection)) {  $msg = "DB ERROR: " . mysqli_error($this->connection) . "  SQL: " . $sql;  $this->env->log_msg($msg); throw new Exception("Error - problem getting data from the database.");  }
  if (!$result)
    return null;
  $num_rows = mysqli_num_rows($result);
  if ($num_rows == 0) {
    return null;
    }

  $row = mysqli_fetch_array( $result, $result_type );

  #if ($num_rows == 1) {
  #  mysql_free_result($result);
  #  return $row;
  #  }

  $i=0;
  while ($row) {
    $rows[$i++] = $row;
    $row = mysqli_fetch_array( $result, $result_type);
    }

  mysqli_free_result($result);
  return $rows;
  }


function close() {
  mysqli_close($this->connection);
  }

function clear() {
  unset($this->values);
  unset($this->fields);
  unset($this->encrypt);
  unset($this->do_md5);
  unset($this->force_save_as_text);
  }

function add_encrypt($field, $value, $force_save_as_text=false) {
  $this->add($field, $value, true,$force_save_as_text);
  }
function add_md5($field, $value) {
  $this->add($field, $value, false, true, true);
  }

function add($field, $value, $encrypt=false, $force_save_as_text=false, $do_md5=false) {
  $num=count($this->fields);
  $this->fields[$num] = $field;
  $num=count($this->values);
  $this->values[$num] = $value;
  $num=count($this->encrypt);
  $this->encrypt[$num] = $encrypt;
  $num=count($this->force_save_as_text);
  $this->force_save_as_text[$num] = $force_save_as_text;
  $num=count($this->do_md5);
  $this->do_md5[$num] = $do_md5;
  }

function get_insert_sql($table) {
  $sql = "insert into $table (";
  $n=count($this->fields);
  $last=$n-1;
  for ($i=0;$i<$last; $i++) {
    $sql .= $this->fields[$i];
    $sql .= ", ";
    }
  $sql .= $this->fields[$last];
  $sql .= ") values (";

  $n=count($this->values);
  $last=$n-1;
  for ($i=0;$i<$last; $i++) {
    if ($this->force_save_as_text[$i])
      $value = "'". $this->values[$i] . "'";
    else
      $value = $this->quote_smart($this->values[$i]);
    if ($this->encrypt[$i])
      $sql .= "encode(" . $value . ", '" . $this->salt . "')";
    else if ($this->do_md5[$i])
      $sql .= "md5(" . $value . ")";
    else
      $sql .= $value;
    $sql .= ", ";
    }
  if ($this->force_save_as_text[$last])
      $value = "'". $this->values[$last] . "'";
  else
    $value = $this->quote_smart($this->values[$last]);
  if ($this->encrypt[$last])
    $sql .= "encode(" . $value . ", '" . $this->salt . "')";
  else if ($this->do_md5[$last])
    $sql .= "md5(" . $value . ")";
  else
    $sql .= $value;
  $sql .= ")";
  return $sql;
  }

function get_replace_sql($table, $where_clause) {
  $sql = "replace into $table (";
  $n=count($this->fields);
  $last=$n-1;
  for ($i=0;$i<$last; $i++) {
    $sql .= $this->fields[$i];
    $sql .= ", ";
    }
  $sql .= $this->fields[$last];
  $sql .= ") values (";

  $n=count($this->values);
  $last=$n-1;
  for ($i=0;$i<$last; $i++) {
    $sql .= $this->quote_smart($this->values[$i]);
    $sql .= ", ";
    }
  $sql .= $this->quote_smart($this->values[$last]);
  $sql .= ")";
  $sql .= " where " . $where_clause;
  return $sql;
  }

function get_update_sql($table, $where_clause="") {
  $sql = "update $table set ";
  $n=count($this->fields);
  $last=$n-1;
  for ($i=0;$i<$last; $i++) {
    $sql .= $this->fields[$i];
    $sql .= "=";
    if ($this->force_save_as_text[$i])
      $value = "'". $this->values[$i] . "'";
    else
      $value = $this->quote_smart($this->values[$i]);
    if ($this->encrypt[$i])
      $sql .= "encode(" . $value . ", '" . $this->salt . "')";
    else if ($this->do_md5[$i])
      $sql .= "md5(" . $value . ")";
    else
      $sql .= $value;
    $sql .= ", ";
    }
  $sql .= $this->fields[$last];
  $sql .= "=";
  if ($this->force_save_as_text[$last])
     $value = "'". $this->values[$last] . "'";
  else
    $value = $this->quote_smart($this->values[$last]);
    if ($this->encrypt[$last])
      $sql .= "encode(" . $value . ", '" . $this->salt . "')";
    else if ($this->do_md5[$last])
      $sql .= "md5(" . $value . ")";
    else
      $sql .= $value;
  if ($where_clause)
    $sql .= " where " . $where_clause;
  return $sql;
  }

// Quote variable to make safe
function quote_smart($value) {
   if ($value == "now()")
     return $value;
   if ($value == "NOW()")
     return $value;

   // Stripslashes
   if (get_magic_quotes_gpc()) {
       $value = stripslashes($value);
   }
   // Quote if not a number or a numeric string
   if (!is_numeric($value)) {
       $value = "'" . mysqli_real_escape_string($this->connection,$value) . "'";
   }
   return $value;
}

 function sanitize($input) {
  $data = array();
  while (list($n,$v) = each($input)) {
     $data[$n] = mysqli_real_escape_string($this->connection,$v);
     $data[$n] = stripslashes($v);
     }
  return $data;
  }

function encrypt( $input ){
    $cryptKey  = 'qJB0rGtIn5UB1xG03efyCp';
    $qEncoded      = base64_encode( mcrypt_encrypt( MCRYPT_RIJNDAEL_256, md5( $cryptKey ), $input, MCRYPT_MODE_CBC, md5( md5( $cryptKey ) ) ) );
    return( $qEncoded );
}

function decrypt( $input ){
    $cryptKey  = 'qJB0rGtIn5UB1xG03efyCp';
    $qDecoded      = rtrim( mcrypt_decrypt( MCRYPT_RIJNDAEL_256, md5( $cryptKey ), base64_decode( $input ), MCRYPT_MODE_CBC, md5( md5( $cryptKey ) ) ), "\0");
    return( $qDecoded );
}


}
?>
