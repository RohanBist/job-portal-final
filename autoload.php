<?php
function autoload($class){
    $filepath = ROOT.'library/'.$class.'.php';
    if(is_file($filepath))
    {
        require_once ($filepath);
    }
    else{
         die("File not found");
    }
}
spl_autoload_register('autoload');