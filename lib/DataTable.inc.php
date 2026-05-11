<?php

class DataTable {
  var $table;
  var $fields;
  var $db;
  var $env;

  function DataTable($db, $table="", $fields="", $where="") {
  $this->db = $db;
  $this->env = $db->env;
  $this->table = $table;
  $this->fields = $fields;
  $this->where = $where;
  #$this->env->log_msg("datatable ctor");
  }

  
function process($input, $table="", $fields="", $where="") {
  #$this->env->log_msg($input);
  if ($table) $this->table=$table; 
  if ($fields) $this->fields=$fields; 
  if ($where) $this->where=$where; 

	$limit="";
  if (!$input['iDisplayLength'])
    $input['iDisplayLength']=25;
  if ($input['iDisplayLength'] > 0) {
	  $limit = "limit " . $input['iDisplayLength'];
	  if ($input['iDisplayStart'])
		 $limit = "limit " . $input['iDisplayStart'] . "," . $input['iDisplayLength'];
		}

 
  $conditions = array();
  if ($input['sSearch']) {
    for ($i=0;$i<$input['iColumns'];$i++) {
      $field = "bSearchable_" . $i;
      #$this->env->log_msg($field);
      if ($input[$field] == "true") {
        $conditions[] = $this->fields[$i]  . " like '" . $input['sSearch'] . "%'";
        }
      }
    }

  $where="where ";
  if ($this->where)
    $where .= $this->where;

  #$this->env->log_msg($conditions);

  $search_condition = "";
  if (count($conditions) > 0)
    $search_condition = "(" . implode(" or ", $conditions) . ")";

  $where="";
  if ($search_condition) {
    if ($this->where) {
      $where = "where " . $search_condition ." AND " . $this->where ;
      }
	else {
    	$where = "where " . $search_condition;
		}
    }
  else if ($this->where) {
      $where="where " . $this->where;
    }

  #$this->env->log_msg($search_condition);

  $sql = "select count(*) num from " . $this->table . " $where";
  #$this->env->log_msg($sql);
  $data = $this->db->query_one($sql,MYSQL_ASSOC);
  $total  = $data['num'];


	# set the data table configs like this.  This will be the initial (default) sort order
	# "aaSortingFixed": [[0,'desc']],

  $index = $input['iSortCol_0'];
  $f = $this->fields[$index];
  if ($input['iSortCol_0']) $order_by = "order by $f";
  if ($input['sSortDir_0']) $order_by = "order by $f " . $input['sSortDir_0'];

  $index = $input['iSortCol_1'];
	if ($index > 0) {
	  $f = $this->fields[$index];
	  	  
	  /*HACK TO HANDLE THE SUBQUERY COLUMN SORTING - BEGINS*/
	  $find_me = "SELECT";
	  $pos = strpos($f,$find_me);	  
	  if($pos){
	  	 $stringArray = explode("as", $f);	  	 
	  	 $f = $stringArray[1];
	  }
	  /*HACK TO HANDLE THE SUBQUERY COLUMN SORTING - ENDS*/	  
	  
  		if ($input['iSortCol_1']) $order_by = "order by $f";
  		if ($input['sSortDir_1']) $order_by = "order by $f " . $input['sSortDir_1'];
	}

  $field_list = implode(",",$this->fields);
  $table = $this->table;
  $sql = "select SQL_CALC_FOUND_ROWS $field_list from $table $where $order_by $limit";
 $this->env->log_msg($sql);
  $records = $this->db->query($sql,MYSQL_NUM);

	if (!$records) $records = array();   # must return some type of array

  // This will assign an ID to each <tr>
  for ($i=0;$i<count($records);$i++) {
    $records[$i]['DT_RowId'] = $records[$i][0];
    }

  $sql = "select found_rows() num";
  $data = $this->db->query_one($sql, MYSQL_ASSOC);
  $display_num = $data['num'];
  

  $output = array(
                "sEcho" => $input['sEcho'],
                "iTotalRecords" => $total,
                "iTotalDisplayRecords" => $display_num,
                "aaData" => $records
        );

  
   return json_encode( $output );
   } // end process

} // end class

?>
