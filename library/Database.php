<?php
class Database{

	private $_connect = null;
    private static $_instance;

    public function __construct(){
        $this->openConnection();
    }	

	private function openConnection()
	{
        try{
        $this->_connect = new PDO('mysql:host='.Config::get('database/host').';dbname='.Config::get('database/name'),Config::get('database/username'),Config::get('database/password'));

        $this->_connect->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    }catch(PDOException $e){
        die($e->getMessage());
    }	
	}
public function insert($table, $data = array())
{
    if (empty($table) || empty($data)) {
        return false;
    }

    $fields = implode(',', array_keys($data));

    $placeholders = implode(',', array_fill(0, count($data), '?'));

    $sql = "INSERT INTO " . $table .
           " (" . $fields . ") VALUES (" . $placeholders . ")";

    $stmt = $this->_connect->prepare($sql);

    try {
        $result = $stmt->execute(array_values($data));

        if ($result) {
            return $this->_connect->lastInsertId();
        }

        return false;

    } catch (PDOException $e) {
        // Log the error without exposing message contents.
        error_log("Database insert failed: " . $e->getMessage());
        throw $e;
    }
}


	public function select($table,$column="*",$criteria="",$value=array(),$clause=""){
        if (empty($table)) return false;
        
        $sql = "SELECT " . $column . " FROM " . $table;
        if (!empty($criteria)){
            $sql .= " WHERE " . $criteria;
        }
        if (!empty($clause)){
            $sql .= " " . $clause;
        }

        $stmt = $this->_connect->prepare($sql);

        try{
            if($stmt->execute($value)){
                return $stmt->fetchAll(PDO::FETCH_CLASS);
            }
            return false;			
        }catch(PDOException $e){
            die($e->getMessage());
        }
    }

	public function count($table="",$criteria="",$value=array()){
	
        if (empty($table)) throw new Exception("Error Processing Request");
            $sql = "SELECT count(*) FROM " .$table;
        if(!empty($criteria) && !empty($value)){
            $sql .= " WHERE " . $criteria;
        }

        $stmt = $this->_connect->prepare($sql);

        try{
            if($stmt->execute($value)){
                $result = $stmt->fetchAll(PDO::FETCH_COLUMN);
                return $result[0];
            }
            return false;			
        }catch(PDOException $e){
            die($e->getMessage());
        }
    }	

	public function update($table,$data=array(),$criteria="",$value=array()){
        if(empty($table) || empty($data) || empty($criteria) || empty($value)) return false;
        $fields = implode('= ?,',array_keys($data));
        
        $sql = "UPDATE " . $table ." SET " . $fields;
        $sql .= " = ? WHERE " .$criteria;

        $fieldvalues = array_merge(array_values($data),$value);

        $stmt = $this->_connect->prepare($sql);

        try{
            $stmt->execute($fieldvalues);
            return true;
        }catch(PDOException $e){
            die($e->getMessage());
        }
    }	

	public function delete($table,$criteria,$value=array()){
        if(empty($table) || empty($criteria)) return false;
        
        $sql = "DELETE FROM ". $table . " WHERE " . $criteria;		

        $stmt = $this->_connect->prepare($sql);

        try{
            $stmt->execute($value);
            return true;
        }catch(PDOException $e){
            die($e->getMessage());
        }
    }
    public function debugDelete($table, $criteria, $value = array()) {
    if(empty($table) || empty($criteria)) return false;
    
    $sql = "DELETE FROM ". $table . " WHERE " . $criteria;		
    error_log("Delete SQL: " . $sql);
    error_log("Delete values: " . print_r($value, true));

    $stmt = $this->_connect->prepare($sql);

    try{
        $result = $stmt->execute($value);
        error_log("Delete executed successfully: " . ($result ? "true" : "false"));
        return $result;
    }catch(PDOException $e){
        error_log("Delete error: " . $e->getMessage());
        throw $e;
    }
}	

    public static function instantiate(){
        if(!isset(self::$_instance)){
            return self::$_instance = new Database();
        }else{
            return self::$_instance;
        }
    }	
}