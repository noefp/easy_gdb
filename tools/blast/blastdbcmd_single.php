<?php

function getFastaFile($gids,$dbPath) {
  
  $dbPathArg = escapeshellarg($dbPath);
  
  exec("blastdbcmd -db {$dbPathArg} -entry " . escapeshellarg(implode(",",$gids)) ."| sed 's/lcl|//'" ,$ret);
  return implode("\n",$ret);
}


if (isset($_POST["gids"]) && is_string($_POST["gids"]) && strpos($_POST["gids"], "\0") === false) {

  if (isset($_POST["blast_db"]) && is_string($_POST["blast_db"]) && strpos($_POST["blast_db"], "\0") === false) {
    
		header('Content-Type: application/octet-stream');
		$filename="egdb_sequences_" . date("Y-m-d.His") . ".fasta";
		header("Content-Disposition: attachment;filename={$filename}");

    $gids=array_map(function($row) {
      return trim($row);
    },explode("\n",$_POST["gids"]));

		echo getFastaFile($gids,$_POST["blast_db"]);
  }
}

?>
