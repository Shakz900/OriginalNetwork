<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitorAbstract;
use PhpParser\NodeTraverser;
use PhpParser\ParserFactory;

$root = dirname(__DIR__);
$sourceRoot = $root . DIRECTORY_SEPARATOR . 'src';
$jsonPath = null;
for($i = 1; $i < $argc; ++$i){
    if($argv[$i] === '--json' && isset($argv[$i + 1])){ $jsonPath = $argv[++$i]; }
}
$parser = (new ParserFactory())->createForNewestSupportedVersion();
$report = [
    'schema_version' => 1,
    'generated_at' => gmdate(DATE_ATOM),
    'source_root' => 'src',
    'classes' => [],
    'commands' => [],
    'listeners' => [],
    'registrations' => ['commands' => [], 'listeners' => [], 'scheduler' => []],
    'unregistered' => ['commands' => [], 'listeners' => []],
    'config_keys' => [],
    'parse_errors' => [],
    'warnings' => [],
    'limits' => [
        'Uses static AST inspection; dynamic class names, helper wrappers, runtime plugin discovery and registrations outside Main.php may not be resolved.',
        'A class is classified from its direct declared parent/interface names; indirect inheritance and aliases may be missed.',
        'Only literal string arguments to getNested() are reported. Computed keys are intentionally omitted.',
        'Registration checks identify class construction passed directly to recognized Main.php registration calls; conditional/dynamic registration can be misclassified.'
    ]
];
$fileData = [];
$declarations = [];
$phpFileCount = 0;
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sourceRoot, FilesystemIterator::SKIP_DOTS));
foreach($iterator as $file){
    if(!$file->isFile() || strtolower($file->getExtension()) !== 'php'){ continue; }
    ++$phpFileCount;
    $path = $file->getPathname();
    $relative = str_replace('\\', '/', substr($path, strlen($sourceRoot) + 1));
    try{
        $ast = $parser->parse((string) file_get_contents($path));
        if($ast === null){ $report['parse_errors'][] = $relative . ': parser returned no syntax tree'; continue; }
    }catch(Error $error){ $report['parse_errors'][] = $relative . ': ' . $error->getMessage(); continue; }
    $collector = new class extends NodeVisitorAbstract{
        public array $classes = [];
        public array $calls = [];
        public array $properties = [];
        public function enterNode(Node $node) : ?int{
            if($node instanceof ClassLike && $node->name !== null){
                $parent = $node instanceof Class_ ? $node->extends?->toString() : null;
                $interfaces = $node instanceof Class_ ? array_map(static fn(Name $n) => $n->toString(), $node->implements) : [];
                $this->classes[] = ['name' => $node->namespacedName?->toString() ?? $node->name->toString(), 'parent' => $parent, 'interfaces' => $interfaces, 'line' => $node->getStartLine()];
            }
            if($node instanceof MethodCall && $node->name instanceof Identifier){
                $args = [];
                foreach($node->args as $arg){
                    if($arg->value instanceof New_){ $args[] = ['class' => $arg->value->class instanceof Name ? $arg->value->class->toString() : null]; }
                    elseif($arg->value instanceof PropertyFetch && $arg->value->name instanceof Identifier){ $args[] = ['property' => $arg->value->name->toString()]; }
                    elseif($arg->value instanceof String_){ $args[] = ['string' => $arg->value->value]; }
                    else{ $args[] = ['expression' => $arg->value->getType()]; }
                }
                $this->calls[] = ['method' => $node->name->toString(), 'args' => $args, 'line' => $node->getStartLine()];
            }
            if($node instanceof Assign && $node->var instanceof PropertyFetch && $node->var->name instanceof Identifier && $node->expr instanceof New_ && $node->expr->class instanceof Name){
                $this->properties[$node->var->name->toString()] = $node->expr->class->toString();
            }
            return null;
        }
    };
    $traverser = new NodeTraverser();
    $traverser->addVisitor(new NameResolver());
    $traverser->addVisitor($collector);
    $traverser->traverse($ast);
    $fileData[$relative] = ['classes' => $collector->classes, 'calls' => $collector->calls, 'properties' => $collector->properties];
    foreach($collector->classes as $class){
        $fqcn = $class['name'];
        if(isset($declarations[$fqcn])){
            $report['parse_errors'][] = 'Duplicate declaration ' . $fqcn . ' in ' . $relative . ' and ' . $declarations[$fqcn];
        }else{
            $declarations[$fqcn] = $relative;
        }
        $record = ['class' => $fqcn, 'file' => $relative, 'line' => $class['line']];
        $report['classes'][] = $record;
        $parent = strtolower((string) $class['parent']);
        $interfaces = array_map('strtolower', $class['interfaces']);
        if(str_ends_with($parent, '\\command') || $parent === 'command'){$report['commands'][] = $record;}
        if(in_array('pocketmine\\event\\listener', $interfaces, true) || in_array('listener', $interfaces, true)){$report['listeners'][] = $record;}
    }
    foreach($collector->calls as $call){
        if($call['method'] === 'getNested' && isset($call['args'][0]['string'])){
            $report['config_keys'][] = ['key' => $call['args'][0]['string'], 'file' => $relative, 'line' => $call['line']];
        }
    }
}
$main = $fileData['Main.php']['calls'] ?? [];
$mainProperties = $fileData['Main.php']['properties'] ?? [];
$shortToFqcn = [];
foreach($report['classes'] as $entry){ $shortToFqcn[substr($entry['class'], strrpos($entry['class'], '\\') + 1)] = $entry['class']; }
foreach($main as $call){
    $argument = $call['method'] === 'register' ? ($call['args'][1] ?? []) : ($call['args'][0] ?? []);
    $classArgument = $argument['class'] ?? (isset($argument['property']) ? ($mainProperties[$argument['property']] ?? null) : null);
    if($classArgument === null && str_starts_with($call['method'], 'schedule') && isset($call['args'][0]['property'])){
        $classArgument = $mainProperties[$call['args'][0]['property']] ?? null;
    }
    if(in_array($call['method'], ['register', 'registerEvents'], true) && $classArgument !== null){
        $name = ltrim($classArgument, '\\');
        $fqcn = $shortToFqcn[$name] ?? $name;
        $kind = $call['method'] === 'registerEvents' ? 'listeners' : 'commands';
        $report['registrations'][$kind][] = ['class' => $fqcn, 'line' => $call['line']];
    }
    if(str_starts_with($call['method'], 'schedule') && isset($call['args'][0])){
        $report['registrations']['scheduler'][] = ['method' => $call['method'], 'target' => $classArgument ?? ($call['args'][0]['expression'] ?? 'dynamic'), 'line' => $call['line']];
    }
}
$registeredCommands = array_column($report['registrations']['commands'], 'class');
$registeredListeners = array_column($report['registrations']['listeners'], 'class');
foreach($report['commands'] as $command){ if(!in_array($command['class'], $registeredCommands, true) && !in_array(substr($command['class'], strrpos($command['class'], '\\') + 1), $registeredCommands, true)){$report['unregistered']['commands'][] = $command;}}
foreach($report['listeners'] as $listener){ if(!in_array($listener['class'], $registeredListeners, true) && !in_array(substr($listener['class'], strrpos($listener['class'], '\\') + 1), $registeredListeners, true)){$report['unregistered']['listeners'][] = $listener;}}
foreach(['classes', 'commands', 'listeners', 'config_keys'] as $key){ usort($report[$key], static fn(array $a, array $b) => [$a['file'], $a['line']] <=> [$b['file'], $b['line']]); }
if($jsonPath === null){ $jsonPath = 'dev-scaffolds' . DIRECTORY_SEPARATOR . 'migration-audit.json'; }
$jsonPath = str_starts_with($jsonPath, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:[\\\\\/]/', $jsonPath) ? $jsonPath : $root . DIRECTORY_SEPARATOR . $jsonPath;
$jsonDir = dirname($jsonPath);
if(!is_dir($jsonDir) && !mkdir($jsonDir, 0777, true) && !is_dir($jsonDir)){ throw new RuntimeException('Could not create JSON report directory: ' . $jsonDir); }
$rootReal = realpath($root);
$jsonDirReal = realpath($jsonDir);
if($rootReal === false || $jsonDirReal === false || !str_starts_with($jsonDirReal, $rootReal . DIRECTORY_SEPARATOR) || is_link($jsonPath)){ throw new RuntimeException('JSON report path must remain inside the repository and cannot be a symlink.'); }
if(file_put_contents($jsonPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL, LOCK_EX) === false){ throw new RuntimeException('Could not write JSON report: ' . $jsonPath); }
echo 'Migration audit: ' . $phpFileCount . ' PHP files, ' . count($report['classes']) . ' named declarations, ' . count($report['commands']) . ' commands, ' . count($report['listeners']) . ' listeners, ' . count($report['registrations']['scheduler']) . ' scheduler registrations, ' . count($report['config_keys']) . ' literal config keys.' . PHP_EOL;
echo 'Unregistered command/listener classes: ' . (count($report['unregistered']['commands']) + count($report['unregistered']['listeners'])) . '. JSON: ' . $jsonPath . PHP_EOL;
if($report['unregistered']['commands'] !== [] || $report['unregistered']['listeners'] !== []){ foreach(array_merge($report['unregistered']['commands'], $report['unregistered']['listeners']) as $item){ echo '[WARN] ' . $item['class'] . ' (' . $item['file'] . ':' . $item['line'] . ') is not registered in Main.php' . PHP_EOL; } }
if($report['parse_errors'] !== []){ foreach($report['parse_errors'] as $error){fwrite(STDERR, '[ERROR] ' . $error . PHP_EOL);} exit(1); }
echo 'AST migration report written; dynamic patterns may require manual review.' . PHP_EOL;
