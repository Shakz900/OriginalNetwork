<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use PhpParser\Error;
use PhpParser\ParserFactory;

$root = dirname(__DIR__);
$kind = $argv[1] ?? '';
$name = $argv[2] ?? '';
$apply = in_array('--apply', $argv, true);
$configKey = null;
foreach($argv as $argument){ if(str_starts_with($argument, '--config=')){ $configKey = substr($argument, 9); } }
if(!in_array($kind, ['command', 'listener', 'service'], true) || !preg_match('/^[A-Z][A-Za-z0-9]{2,48}$/', $name)){
    fwrite(STDERR, "Usage: php tools/scaffold-feature.php <command|listener|service> <PascalCaseName> [--config=section.key] [--apply]\n");
    exit(2);
}
if($configKey !== null && !preg_match('/^[a-z][a-z0-9_-]*(\.[a-z][a-z0-9_-]*)+$/', $configKey)){
    throw new InvalidArgumentException('Config key must be a dotted lowercase path.');
}
$suffix = $kind === 'command' ? 'Command' : ($kind === 'listener' ? 'Listener' : 'Service');
if(str_ends_with($name, $suffix)){ $class = $name; $base = substr($name, 0, -strlen($suffix)); }
else{ $base = $name; $class = $name . $suffix; }
$namespace = $kind === 'command' ? 'Network\\Core\\Commands' : 'Network\\Core\\' . ($kind === 'listener' ? 'Factions' : 'Services');
$directory = $kind === 'command' ? 'Commands' : ($kind === 'listener' ? 'Factions' : 'Services');
$classCode = "<?php\ndeclare(strict_types=1);\n\nnamespace {$namespace};\n\n";
if($kind === 'command'){
    $classCode .= "use pocketmine\\command\\Command;\nuse pocketmine\\command\\CommandSender;\n\nfinal class {$class} extends Command{\n    public function __construct(){\n        parent::__construct(" . var_export(strtolower($base), true) . ", 'Generated command scaffold', '/" . strtolower($base) . "');\n    }\n\n    public function execute(CommandSender \$sender, string \$commandLabel, array \$args) : bool{\n        // INCOMPLETE SCAFFOLD: define permissions, validation and behavior before production use.\n        return false;\n    }\n}\n";
    $registration = "// Review permission and command metadata, then add in Main::registerCommands():\n\$commandMap->register('originalnetwork', new \\Network\\Core\\Commands\\{$class}());\n";
}elseif($kind === 'listener'){
    $classCode .= "use pocketmine\\event\\Listener;\n\nfinal class {$class} implements Listener{\n    // INCOMPLETE SCAFFOLD: add typed event handlers and validate event behavior.\n}\n";
    $registration = "// Add in Main::registerListeners():\n\$manager->registerEvents(new \\Network\\Core\\Factions\\{$class}(), \$this);\n";
}else{
    $classCode .= "final class {$class}{\n    // INCOMPLETE SCAFFOLD: define dependencies, invariants and complete service behavior.\n}\n";
    $registration = "// Review lifecycle and dependencies before wiring this service into Main.\n";
}
$parser = (new ParserFactory())->createForNewestSupportedVersion();
try{ $parser->parse($classCode); }catch(Error $error){ throw new RuntimeException('Generated source did not parse: ' . $error->getMessage(), 0, $error); }
$slug = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $base));
$targetDir = $root . DIRECTORY_SEPARATOR . 'dev-scaffolds';
$writes = [
    'source/' . $directory . '/' . $class . '.php' => $classCode,
    $slug . '.registration.php.txt' => $registration,
    $slug . '.phpunit.incomplete.php' => "<?php\ndeclare(strict_types=1);\n\nuse PHPUnit\\Framework\\TestCase;\n\n/** INCOMPLETE scaffold. Kept outside tests/unit and excluded from the normal PHPUnit suite. */\nfinal class {$class}ScaffoldTest extends TestCase{\n    public function testFeatureBehaviorMustBeSpecified() : void{\n        self::markTestIncomplete('Add behavior-specific assertions before moving this test into the suite.');\n    }\n}\n"
];
if($configKey !== null){
    $segments = explode('.', $configKey);
    $yaml = '';
    foreach($segments as $index => $segment){
        $indent = str_repeat('  ', $index);
        $yaml .= $indent . $segment . ($index === count($segments) - 1 ? ": null # Set a validated default before enabling this option.\n" : ":\n");
    }
    $writes[$slug . '.config.yml.txt'] = $yaml;
}
$destinations = [];
if(is_link($targetDir)){ throw new RuntimeException('Refusing a symlinked scaffold output directory.'); }
foreach($writes as $relative => $content){
    $target = $targetDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if(file_exists($target) || is_link($target)){ throw new RuntimeException('Refusing to overwrite existing output: ' . $target); }
    $destinations[$target] = $content;
}
echo ($apply ? 'Preflight passed; writing' : 'Dry run; would write') . ' ' . count($destinations) . " scaffold files under {$targetDir}:\n";
foreach($destinations as $target => $content){ echo '  ' . substr($target, strlen($targetDir) + 1) . ' (' . strlen($content) . " bytes)\n"; }
if(!$apply){ echo "Use --apply to create these files. No source, Main.php, config or PHPUnit suite files are modified.\n"; exit(0); }
foreach($destinations as $target => $content){
    $relativeDir = substr(dirname($target), strlen($targetDir) + 1);
    $dir = $targetDir;
    foreach(explode(DIRECTORY_SEPARATOR, $relativeDir) as $part){
        $dir .= DIRECTORY_SEPARATOR . $part;
        if(is_link($dir)){ throw new RuntimeException('Refusing symlink in scaffold output path: ' . $dir); }
        if(!is_dir($dir) && !mkdir($dir, 0777) && !is_dir($dir)){ throw new RuntimeException('Could not create scaffold directory: ' . $dir); }
    }
    $handle = @fopen($target, 'x');
    if($handle === false){ throw new RuntimeException('Refusing overwrite or unable to create: ' . $target); }
    try{ if(fwrite($handle, $content) !== strlen($content)){ throw new RuntimeException('Incomplete write: ' . $target); } }finally{ fclose($handle); }
}
echo "Scaffolds created. Review and complete them before any production integration.\n";
