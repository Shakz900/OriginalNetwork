param(
    [Parameter(Mandatory = $true, Position = 0)][string]$Task,
    [Parameter(Mandatory = $true, Position = 1)][string]$Prompt
)

$ErrorActionPreference = 'Stop'
$repo = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$gitRoot = [string](& git -C $repo rev-parse --show-toplevel 2>$null)
if ([string]::IsNullOrWhiteSpace($gitRoot)) { throw 'Codex runner must execute inside the OriginalNetwork Git repository.' }
$gitRoot = [IO.Path]::GetFullPath($gitRoot.Trim())
if ($gitRoot -ne $repo) { throw "Git root mismatch: expected $repo, found $gitRoot" }

$codex = Join-Path $env:APPDATA 'npm\codex.cmd'
if (!(Test-Path $codex)) { throw "Codex CLI shim not found: $codex" }

$taskId = $Task -replace '[^A-Za-z0-9._-]', '-'
if ([string]::IsNullOrWhiteSpace($taskId)) { throw 'Task identifier contains no usable characters.' }
$logRoot = Join-Path $repo 'dev-scaffolds\codex-logs'
New-Item -ItemType Directory -Path $logRoot -Force | Out-Null
$jsonlLog = Join-Path $logRoot ($taskId + '.jsonl')
$finalLog = Join-Path $logRoot ($taskId + '.final.txt')
$stderrLog = Join-Path $logRoot ($taskId + '.stderr.log')
$promptFile = Join-Path $logRoot ($taskId + '.prompt.txt')
$runnerFile = Join-Path $logRoot ($taskId + '.runner.cmd')
foreach($file in @($jsonlLog, $finalLog, $stderrLog, $promptFile, $runnerFile)){
    if(Test-Path $file){ throw "Refusing to overwrite existing task artifact: $file" }
}

# Use stdin via cmd.exe to preserve multi-line prompts and keep PowerShell from
# treating normal CLI stderr notices as terminating errors. Codex inherits its
# configured workspace-scoped permissions; no sandbox bypass or trust elevation.
[IO.File]::WriteAllText($promptFile, $Prompt, [Text.UTF8Encoding]::new($false))
$batch = "@echo off" + [Environment]::NewLine +
    "setlocal" + [Environment]::NewLine +
    'call "' + $codex + '" exec --sandbox workspace-write --json --cd "' + $repo + '" --output-last-message "' + $finalLog + '" - < "' + $promptFile + '" > "' + $jsonlLog + '" 2> "' + $stderrLog + '"' + [Environment]::NewLine +
    "exit /b %ERRORLEVEL%" + [Environment]::NewLine
[IO.File]::WriteAllText($runnerFile, $batch, [Text.Encoding]::ASCII)

$process = Start-Process -FilePath $env:ComSpec -ArgumentList @('/d', '/c', ('"' + $runnerFile + '"')) -Wait -PassThru -NoNewWindow
$codexExit = $process.ExitCode
if($codexExit -ne 0){
    if(Test-Path $stderrLog){ Get-Content $stderrLog | ForEach-Object { Write-Host $_ } }
    throw "Codex exited with status $codexExit. JSONL: $jsonlLog; final message: $finalLog"
}
if(!(Test-Path $finalLog)){ throw "Codex exited successfully without a final message file: $finalLog" }
Write-Host "Codex task completed. JSONL: $jsonlLog; final message: $finalLog"
exit 0
