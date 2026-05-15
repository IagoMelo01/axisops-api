Param(
    [ValidateSet('All', 'Unit', 'Feature')]
    [string] $Suite = 'All',

    [string] $Filter = '',

    [switch] $Coverage,

    [switch] $Parallel,

    [switch] $Profile,

    [switch] $StopOnFailure,

    [switch] $RecreateDatabases
)

$ErrorActionPreference = 'Stop'

$repoRoot = Resolve-Path (Join-Path $PSScriptRoot '..')
Set-Location $repoRoot

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Host 'PHP nao encontrado no PATH.' -ForegroundColor Red
    exit 1
}

if (-not (Test-Path 'vendor/autoload.php')) {
    Write-Host 'Dependencias ausentes: vendor/autoload.php nao encontrado.' -ForegroundColor Red
    Write-Host 'Execute composer install antes de rodar a rotina de testes.' -ForegroundColor Yellow
    exit 1
}

$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
$env:CACHE_DRIVER = 'array'
$env:MAIL_MAILER = 'array'
$env:QUEUE_CONNECTION = 'sync'
$env:SESSION_DRIVER = 'array'
$env:TELESCOPE_ENABLED = 'false'
$env:PULSE_ENABLED = 'false'

if ($Coverage) {
    $env:XDEBUG_MODE = 'coverage'
} else {
    $env:XDEBUG_MODE = 'off'
}

Write-Host '==> Limpando caches do Laravel para o ambiente de teste...'
& php artisan optimize:clear --env=testing
if ($LASTEXITCODE -ne 0) {
    exit $LASTEXITCODE
}

$testArgs = @('artisan', 'test')

if ($Suite -ne 'All') {
    $testArgs += "--testsuite=$Suite"
}

if ($Filter.Trim() -ne '') {
    $testArgs += "--filter=$Filter"
}

if ($Coverage) {
    $testArgs += '--coverage'
}

if ($Parallel) {
    $testArgs += '--parallel'
}

if ($Profile) {
    $testArgs += '--profile'
}

if ($StopOnFailure) {
    $testArgs += '--stop-on-failure'
}

if ($RecreateDatabases) {
    $testArgs += '--recreate-databases'
}

Write-Host "==> Executando: php $($testArgs -join ' ')"
& php @testArgs
$exitCode = $LASTEXITCODE

if ($exitCode -eq 0) {
    Write-Host '==> Testes concluidos com sucesso.' -ForegroundColor Green
} else {
    Write-Host "==> Testes falharam com codigo $exitCode." -ForegroundColor Red
}

exit $exitCode
