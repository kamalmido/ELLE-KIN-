<?php
$mysqli = new mysqli('localhost','root','', 'kine');
if ($mysqli->connect_errno) { die('Erreur MySQL: '.$mysqli->connect_error); }
$mysqli->set_charset('utf8mb4');
session_start();
?>
