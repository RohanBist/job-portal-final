<?php
class Config
{
	public static function get($getString){
		if(empty($getString)) return false;
		$getValue = explode('/',$getString);
		$globals = isset($GLOBALS['configs']) ? $GLOBALS['configs'] : [];

		foreach($getValue as $glo){
			if(isset($globals[$glo])){
				$globals = $globals[$glo];
			}
			
			if(!is_array($globals)){
				return $globals;
			}
		}
		return false;
	}	
}	