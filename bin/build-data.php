#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * YAML 祝日データを PHP 配列ファイルにビルドするスクリプト。
 *
 * 実行例:
 *   php bin/build-data.php
 *   php bin/build-data.php --source=data/yaml --output=data/php/holidays.php
 *
 * 出力ファイルは require で読み込める PHP 配列ファイル（`<?php return [...];` 形式）。
 * Holidays クラスはこのファイルが存在する場合、YAML パースをスキップして高速ロードする。
 */

require __DIR__ . '/../vendor/autoload.php';

use Suzunone\DateHolidays\Parsers\YamlLoader;

// --- オプション解析 ---
$opts = getopt('', ['source:', 'output:']);
$sourceDir = $opts['source'] ?? __DIR__ . '/../data/yaml';
$outputFile = $opts['output'] ?? __DIR__ . '/../data/php/holidays.php';

$sourceDir  = rtrim(realpath($sourceDir) ?: $sourceDir, '/');
$outputDir  = dirname($outputFile);

// --- 入力チェック ---
if (!is_dir($sourceDir)) {
    fwrite(STDERR, "Error: source directory not found: {$sourceDir}\n");
    exit(1);
}

if (!is_dir($outputDir) && !mkdir($outputDir, 0755, true)) {
    fwrite(STDERR, "Error: cannot create output directory: {$outputDir}\n");
    exit(1);
}

echo "Building holiday data...\n";
echo "  Source : {$sourceDir}\n";
echo "  Output : {$outputFile}\n";

$loader = new YamlLoader();

// --- names.yaml の読み込み ---
$data = ['holidays' => [], 'names' => []];

$namesFile = $sourceDir . '/names.yaml';
if (file_exists($namesFile)) {
    $parsed = $loader->parseFile($namesFile);
    $data['names'] = $parsed['names'] ?? [];
    echo "  Loaded : names.yaml\n";
}

// --- countries/*.yaml の読み込み ---
$files = $loader->glob($sourceDir . '/countries/*.yaml');
$count = 0;
foreach ($files as $file) {
    $parsed = $loader->parseFile($file);
    if (isset($parsed['holidays'])) {
        foreach ($parsed['holidays'] as $code => $value) {
            $data['holidays'][(string)$code] = $value;
        }
        $count++;
    }
}
echo "  Loaded : {$count} country files\n";

// --- PHP ファイル出力 ---
$exported = var_export($data, true);

$date = date('Y-m-d H:i:s');

$phpContent = <<<PHP
<?php

/**
 * 祝日データキャッシュ（自動生成）。
 *
 * このファイルは bin/build-data.php によって生成されます。
 * 手動で編集しないでください。
 *
 * 生成日時: {$date}
 * ソース  : {$sourceDir}
 */

return {$exported};
PHP;

if (file_put_contents($outputFile, $phpContent) === false) {
    fwrite(STDERR, "Error: cannot write output file: {$outputFile}\n");
    exit(1);
}

$size = round(filesize($outputFile) / 1024);
echo "  Done   : {$outputFile} ({$size} KB)\n";
echo "Build complete.\n";
