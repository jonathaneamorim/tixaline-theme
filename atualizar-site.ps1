<#
.SYNOPSIS
    Sincroniza e atualiza o tema Tixaline no LocalWP para refletir imediatamente todas as alterações de código.

.DESCRIPTION
    Executa automaticamente:
      1. Verifica/recria a Junction entre esta pasta e o LocalWP.
      2. Valida theme.json e a sintaxe de todos os arquivos PHP (php -l).
      3. Limpa caches do WordPress (theme.json, object cache, transients do tema e rewrite rules).
      4. Verifica se há modelos salvos no banco (Editor do Site) sobrescrevendo os arquivos .html.
      5. (Opcional) Com -LimparEditor, remove overrides de templates do tema salvos no banco.
      6. (Opcional) Com -Abrir, abre a Homepage no navegador com cache-busting.

.EXAMPLE
    .\atualizar-site.ps1
    .\atualizar-site.ps1 -Abrir
    .\atualizar-site.ps1 -LimparEditor -Abrir
#>
[CmdletBinding()]
param(
    [switch]$LimparEditor,
    [switch]$Abrir
)

$ErrorActionPreference = 'Stop'

$projectDir = $PSScriptRoot
$siteRoot   = Join-Path $env:USERPROFILE 'Local Sites\tixaline-theme\app\public'
$themeLink  = Join-Path $siteRoot 'wp-content\themes\tixaline-theme'
$siteUrl    = 'http://tixaline-theme.local'

Write-Host ''
Write-Host '=== Atualizando Tema Tixaline no LocalWP ===' -ForegroundColor Magenta

# 1. Verificar/criar Junction com o LocalWP
if (-not (Test-Path $siteRoot)) {
    Write-Error "Site LocalWP não encontrado em: $siteRoot"
    exit 1
}

if (-not (Test-Path $themeLink)) {
    New-Item -ItemType Junction -Path $themeLink -Target $projectDir | Out-Null
    Write-Host '[OK] Vínculo (Junction) criado no LocalWP.' -ForegroundColor Green
} else {
    $item = Get-Item $themeLink
    if ($item.LinkType -ne 'Junction') {
        Write-Warning "A pasta $themeLink existe mas NÃO é uma Junction. Remova ou renomeie ela para sincronizar automaticamente."
    } else {
        Write-Host '[OK] Vínculo (Junction) ativo e sincronizado.' -ForegroundColor Green
    }
}

# 2. Validar theme.json
$themeJsonPath = Join-Path $projectDir 'theme.json'
try {
    $null = Get-Content -Raw $themeJsonPath | ConvertFrom-Json
    Write-Host '[OK] theme.json válido.' -ForegroundColor Green
} catch {
    Write-Error "Erro de JSON em theme.json: $_"
    exit 1
}

# 3. Localizar PHP 64-bit e php.ini do LocalWP
$phpExe = Get-ChildItem "$env:APPDATA\Local\lightning-services\php-*" -Recurse -Filter 'php.exe' -ErrorAction SilentlyContinue |
    Where-Object { $_.FullName -match 'win64' } |
    Select-Object -First 1 -ExpandProperty FullName

if (-not $phpExe) {
    $phpExe = Get-ChildItem "$env:APPDATA\Local\lightning-services\php-*" -Recurse -Filter 'php.exe' -ErrorAction SilentlyContinue |
        Select-Object -First 1 -ExpandProperty FullName
}

$phpIni = Get-ChildItem "$env:APPDATA\Local\run" -Recurse -Filter 'php.ini' -ErrorAction SilentlyContinue |
    Select-Object -First 1 -ExpandProperty FullName

if (-not $phpExe) {
    Write-Warning 'Binário PHP do LocalWP não encontrado. Pulei o lint PHP e a limpeza de cache do WordPress.'
    exit 0
}

# 4. Lint de todos os arquivos PHP do tema
$phpFiles = Get-ChildItem -Path $projectDir -Recurse -Filter '*.php'
$lintErrors = @()
foreach ($f in $phpFiles) {
    $out = & $phpExe -d display_startup_errors=0 -l $f.FullName 2>&1
    if ($LASTEXITCODE -ne 0) {
        $lintErrors += ($out | Out-String).Trim()
    }
}

if ($lintErrors.Count -gt 0) {
    Write-Host '[ERRO] Falha de sintaxe PHP encontrada:' -ForegroundColor Red
    $lintErrors | ForEach-Object { Write-Host $_ -ForegroundColor Red }
    exit 1
}
Write-Host "[OK] Sintaxe PHP validada ($($phpFiles.Count) arquivos)." -ForegroundColor Green

# 5. Limpar caches do WordPress (e opcionalmente overrides do Site Editor)
$clearEditorFlag = if ($LimparEditor) { '1' } else { '0' }
$wpLoadPath = (Join-Path $siteRoot 'wp-load.php').Replace('\', '/')

$phpScript = @'
<?php
error_reporting(E_ERROR | E_PARSE);
$_SERVER['HTTP_HOST'] = 'tixaline-theme.local';
$_SERVER['REQUEST_URI'] = '/';
require '__WP_LOAD__';

// Garante que o tema ativo seja tixaline-theme
if (get_stylesheet() !== 'tixaline-theme') {
    switch_theme('tixaline-theme');
    echo "INFO: Tema tixaline-theme ativado.\n";
}

// Limpa caches de blocos, theme.json, transients do tema e rewrites
if (class_exists('WP_Theme_JSON_Resolver') && method_exists('WP_Theme_JSON_Resolver', 'clean_cached_data')) {
    WP_Theme_JSON_Resolver::clean_cached_data();
}
delete_transient('tixaline_live_status_v1');
delete_transient('tixaline_twitch_app_token_v1');
delete_site_transient('theme_roots');
wp_cache_flush();
flush_rewrite_rules(false);

if (function_exists('opcache_reset')) {
    @opcache_reset();
}

// Verifica personalizações salvas no banco para o tema tixaline-theme
$saved = get_posts([
    'post_type'      => ['wp_template', 'wp_template_part'],
    'post_status'    => 'any',
    'posts_per_page' => 50,
    'tax_query'      => [[
        'taxonomy' => 'wp_theme',
        'field'    => 'slug',
        'terms'    => 'tixaline-theme',
    ]],
]);

$clearEditor = '__CLEAR_EDITOR__' === '1';
if ($clearEditor && !empty($saved)) {
    foreach ($saved as $p) {
        wp_delete_post($p->ID, true);
    }
    echo "CLEARED: " . count($saved) . " personalizacao(oes) do Editor do Site removida(s).\n";
} elseif (!empty($saved)) {
    $names = array_map(fn($p) => $p->post_name, $saved);
    echo "OVERRIDES: " . implode(', ', $names) . "\n";
} else {
    echo "CLEAN_DB: 0 overrides no banco (lendo 100% dos arquivos do codigo).\n";
}
echo "WP_CACHE_OK\n";
'@
$phpScript = $phpScript.Replace('__WP_LOAD__', $wpLoadPath).Replace('__CLEAR_EDITOR__', $clearEditorFlag)

$phpArgs = @('-d', 'display_startup_errors=0')
if ($phpIni) {
    $phpArgs = @('-c', $phpIni, '-d', 'display_startup_errors=0')
}

$wpOutput = $phpScript | & $phpExe @phpArgs 2>$null
$wpLines  = ($wpOutput | Out-String) -split "`r?`n" | Where-Object { $_.Trim() -ne '' }

$cacheOk = $false
foreach ($line in $wpLines) {
    if ($line -eq 'WP_CACHE_OK') {
        $cacheOk = $true
    } elseif ($line -like 'OVERRIDES:*') {
        $list = $line.Substring(10).Trim()
        Write-Host "[AVISO] Modelos personalizados no Editor do Site: $list" -ForegroundColor Yellow
        Write-Host '        Eles sobrescrevem os arquivos .html. Para descartá-los e ler do código, rode: .\atualizar-site.ps1 -LimparEditor' -ForegroundColor Yellow
    } elseif ($line -like 'CLEARED:*') {
        Write-Host "[OK] $($line.Substring(8).Trim())" -ForegroundColor Green
    } elseif ($line -like 'CLEAN_DB:*') {
        Write-Host "[OK] $($line.Substring(9).Trim())" -ForegroundColor Green
    } elseif ($line -like 'INFO:*') {
        Write-Host "[INFO] $($line.Substring(5).Trim())" -ForegroundColor Cyan
    }
}

if ($cacheOk) {
    Write-Host '[OK] Cache do WordPress (theme.json, transients e rotas) limpo.' -ForegroundColor Green
} else {
    Write-Warning 'Não foi possível conectar ao banco do LocalWP. Verifique se o site está ligado (Running) no LocalWP.'
}

$stamp = [DateTimeOffset]::Now.ToUnixTimeSeconds()
$freshHome  = "$siteUrl/?v=$stamp"
$freshRedes = "$siteUrl/redes/?v=$stamp"

Write-Host ''
Write-Host 'Pronto! Recarregue no navegador com Ctrl + F5:' -ForegroundColor Cyan
Write-Host "  Home:   $freshHome"
Write-Host "  /redes: $freshRedes"
Write-Host ''

if ($Abrir) {
    Start-Process $freshHome
}
