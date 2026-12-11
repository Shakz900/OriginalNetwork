<?php
// Build OriginalNetwork.phar from source: plugin.yml (from plugin.yml.build)
// + src/ + resources/. Dev deps, vendor/, tests/, tools/, docs excluded.
// Usage: /tmp/axolotl-server/bin/php7/bin/php -d phar.readonly=0 /tmp/build-plugin-phar.php [out.phar]
// Durable copy: ~/workspace/OriginalNetwork/tools/build-plugin-phar.php
declare(strict_types=1);

$repo = "/home/hatch/workspace/OriginalNetwork";
$out = $argv[1] ?? "/tmp/OriginalNetwork.phar";
if(file_exists($out)){ unlink($out); }
$phar = new Phar($out);
$phar->startBuffering();
$phar->addFile($repo . "/plugin.yml.build", "plugin.yml");
$addDir = static function(string $dir, string $prefix) use ($phar, $repo) : void{
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach($it as $file){
        /** @var SplFileInfo $file */
        if(!$file->isFile()){ continue; }
        $rel = substr($file->getPathname(), strlen($repo) + 1);
        $phar->addFile($file->getPathname(), $rel);
    }
};
$addDir($repo . "/src", "src");
$addDir($repo . "/resources", "resources");
$phar->setStub("<?php __HALT_COMPILER();");
$phar->stopBuffering();
$count = iterator_count(new RecursiveIteratorIterator($phar));
echo "Built $out: " . filesize($out) . " bytes, $count files" . PHP_EOL;
