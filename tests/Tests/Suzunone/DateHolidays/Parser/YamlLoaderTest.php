<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\Parser;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Parsers\YamlLoader;

/**
 * YamlLoaderTest tests.
 */
#[CoversClass(YamlLoader::class)]
class YamlLoaderTest extends TestCase
{
    private string $dataDir;

    protected function setUp(): void
    {
        // @source data/yaml/countries/JP.yaml - YAML
        $this->dataDir = dirname(__DIR__, 5) . '/data/yaml';
    }

    /**
     * Load data.
     */
    public function test_parseFile_returns_array(): void
    {
        $loader = new YamlLoader();
        $result = $loader->parseFile($this->dataDir . '/countries/JP.yaml');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('holidays', $result);
        $this->assertArrayHasKey('JP', $result['holidays']);
    }

    /**
     * Load data.
     */
    public function test_parseFile_returns_empty_for_empty_file(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'yaml_test_') . '.yaml';
        file_put_contents($tmpFile, '');

        try {
            $loader = new YamlLoader();
            $result = $loader->parseFile($tmpFile);
            $this->assertSame([], $result);
        } finally {
            unlink($tmpFile);
        }
    }

    /**
     * glob
     */
    public function test_glob_returns_files(): void
    {
        $loader = new YamlLoader();
        $files = $loader->glob($this->dataDir . '/countries/*.yaml');

        $this->assertIsArray($files);
        $this->assertNotEmpty($files);

        // JP.yaml
        $basenames = array_map(basename(...), $files);
        $this->assertContains('JP.yaml', $basenames);
    }

    /**
     * Verifies the expected behavior.
     */
    public function test_glob_returns_empty_for_no_match(): void
    {
        $loader = new YamlLoader();
        $files = $loader->glob(sys_get_temp_dir() . '/nonexistent_dir_xyz/*.yaml');

        $this->assertSame([], $files);
    }
}
