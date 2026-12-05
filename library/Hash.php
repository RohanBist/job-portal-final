<?php
class Hash
{
	public static function make($string=""){
		return password_hash($string,PASSWORD_DEFAULT);
	}

	public static function decrypt($hash,$string){
		return password_verify($string,$hash);
	}
}	