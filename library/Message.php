<?php
class Message{
	
	public static function displayMessage(){
	
		if(isset($_SESSION['success'])){
			$class = 'alert-success';
			$message = $_SESSION['success'];
			unset ($_SESSION['success']);
		}

		if(isset($_SESSION['error'])){
			$class = 'alert-danger';
			$message = $_SESSION['error'];
			unset ($_SESSION['error']);
		}

		$output = '';
		if (isset($message)){
			$output .= "<div class='alert ".$class."'>";
			$output .= $message;
			$output .= "</div>";
		}
		return $output;
	}
}	