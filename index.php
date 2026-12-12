<?php
$origin = 'https://extract-audio.vercel.app';
header("Access-Control-Allow-Origin: $origin");
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD']==='OPTIONS') {http_response_code(204);exit;}
if ($_SERVER['REQUEST_METHOD']==='GET') {header('Content-Type: application/json');echo '{"status":"ok"}';exit;}
function fail($code,$msg){http_response_code($code);header('Content-Type: application/json');echo json_encode(['error'=>$msg]);exit;}
$d=json_decode(file_get_contents('php://input',false,null,0,4096),true);
$url=$d['url']??'';$q=(int)($d['quality']??192);
$u=parse_url($url);
$hosts=['youtube.com','www.youtube.com','m.youtube.com','youtu.be','tiktok.com','www.tiktok.com','vm.tiktok.com','instagram.com','www.instagram.com','facebook.com','www.facebook.com','fb.watch'];
if(($u['scheme']??'')!=='https'||!in_array(strtolower($u['host']??''),$hosts,true)||isset($u['user'])||isset($u['port'])||!in_array($q,[128,192,256,320],true))fail(400,'Invalid URL or quality');
$lock=fopen('/tmp/extract.lock','c');if(!flock($lock,LOCK_EX|LOCK_NB))fail(429,'Server busy');
$dir=sys_get_temp_dir().'/extract-'.bin2hex(random_bytes(12));mkdir($dir,0700);
register_shutdown_function(function()use($dir){foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);});
$cmd=['timeout','100','yt-dlp','--ignore-config','--no-playlist','--no-cache-dir','--socket-timeout','10','--retries','0','--max-filesize','50M','--match-filter','duration <= 600','-f','bestaudio/best','-x','--audio-format','mp3','--audio-quality',$q.'K','-o',$dir.'/audio.%(ext)s','--',$url];
$p=proc_open($cmd,[0=>['file','/dev/null','r'],1=>['file',$dir.'/log','w'],2=>['file',$dir.'/err','w']],$pipes);
if(!is_resource($p))fail(500,'Unable to start extractor');
$status=proc_close($p);$file=$dir.'/audio.mp3';
if($status!==0||!is_file($file))fail(422,'Extraction failed. Platform may block cloud requests or video exceeds limits.');
header('Content-Type: audio/mpeg');header('Content-Disposition: attachment; filename="extract.mp3"');header('Cache-Control: no-store');header('Content-Length: '.filesize($file));readfile($file);
