<?php
declare(strict_types=1);

namespace Network\Core\Storage;

/** Windows-safe JSON persistence with a locked fallback and recovery copy. */
final class JsonFileStore{
    public static function write(string $path, string $json): bool{
        $directory=dirname($path);
        if(!is_dir($directory) && !@mkdir($directory,0777,true) && !is_dir($directory)){error_log('OriginalNetwork: cannot create persistence directory: '.$directory);return false;}
        try{$suffix=getmypid().'.'.bin2hex(random_bytes(4));}catch(\Throwable){$suffix=getmypid().'.'.str_replace('.','',uniqid('',true));}
        $tmp=$path.'.tmp.'.$suffix;
        $written=@file_put_contents($tmp,$json,LOCK_EX);
        if($written===false || $written!==strlen($json)){@unlink($tmp);error_log('OriginalNetwork: temporary JSON write failed: '.$path);return false;}
        if(@rename($tmp,$path)){return true;}
        if(is_file($path)){@copy($path,$path.'.bak');}
        $handle=@fopen($path,'c+b');
        if($handle===false){error_log('OriginalNetwork: rename and direct-open fallback failed: '.$path.'; recovery data: '.$tmp);return false;}
        $ok=false;
        if(@flock($handle,LOCK_EX)){
            $ok=@ftruncate($handle,0);
            if($ok){@rewind($handle);$offset=0;$length=strlen($json);while($offset<$length){$n=@fwrite($handle,substr($json,$offset));if($n===false || $n===0){$ok=false;break;}$offset+=$n;}$ok=$ok && $offset===$length && @fflush($handle);}
            @flock($handle,LOCK_UN);
        }
        @fclose($handle);
        if($ok && is_file($path) && @filesize($path)===strlen($json) && @file_get_contents($path)===$json){@unlink($tmp);return true;}
        error_log('OriginalNetwork: JSON persistence fallback failed: '.$path.'; recovery data: '.$tmp);return false;
    }

    /**
     * Read + decode JSON with corruption recovery (2.4): main file,
     * then .bak recovery copy; invalid schema (version mismatch or
     * missing required keys) is rejected, never partially applied.
     * Returns decoded array or null.
     */
    public static function readJson(string $path, ?int $expectedVersion = null, array $requiredKeys = []): ?array{
        foreach([$path, $path . '.bak'] as $candidate){
            if(!is_file($candidate)){ continue; }
            $decoded = json_decode((string)@file_get_contents($candidate), true);
            if(!is_array($decoded)){ continue; }
            if($expectedVersion !== null && ($decoded['version'] ?? null) !== $expectedVersion){ continue; }
            $ok = true;
            foreach($requiredKeys as $key){ if(!array_key_exists($key, $decoded)){ $ok = false; break; } }
            if($ok){ return $decoded; }
        }
        return null;
    }

    /** Idempotency guard: true first time a key is seen in a ledger array. */
    public static function claimOnce(array &$ledger, string $key): bool{
        if(isset($ledger[$key])){ return false; }
        $ledger[$key] = time();
        return true;
    }
}
