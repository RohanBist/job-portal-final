<?php
class Upload
{
	private static $_upload_path = null;
	private static $_upload_size = null;
	private static $_upload_ext = array();
	private static $_upload_error = [
		1 => 'Larger than upload max_file_size',
		2 => 'MAX_FILE_SIZE',
		3 => 'Partial Uplaod',
		4 => 'No File',
		6 => 'No Temporary Directory',
		7 => 'Can\'t write to disk',
		8 => 'File Upload Prevented by Extension' 
	];
	private static $_errors = [];	

	public static function initialize($configs=array()){
		if(empty($configs)) throw new Exception("Please provide necessary configurations.");
		self::$_upload_ext = explode('|', $configs['upload_ext']);
		self::$_upload_path = rtrim($configs['upload_path'],'/').'/';
		self::$_upload_size = $configs['upload_size'];
		
	}

	public static function load($file=array()){
		if (empty($file)) throw new Exception("File Details Not Found");
		$ext = strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
		$filename = md5(time().rand()).'.'.$ext;
		$tmp = $file['tmp_name'];
		$size = $file['size'];
		$error = (int)$file['error'];

		if ($error !== 0){
			self::$_errors = self::$_upload_error[$error];
			return false;
		}

		if ($size > self::$_upload_size){
			self::$_errors = 'Maximum upload size is' . (self::$_upload_size / 1000000) . 'mb';
			return false;
		}

		if(!in_array($ext, self::$_upload_ext)){
			self::$_errors = 'Extension not allowed. Allowed file type is '.implode(',',self::$_upload_ext);
			return false;
		}

		if(!move_uploaded_file($tmp, self::$_upload_path.$filename)) throw new Exception("Problem while Uploading");
			return $filename;
	}

	public static function getErrors(){
		return self::$_errors;
	}
}	