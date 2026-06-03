<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;
use Suzunone\DateHolidays\Holidays;
use Suzunone\DateHolidays\Parsers\Data;

#[CoversClass(Holidays::class)]
#[CoversClass(Data::class)]
class HolidaysLoadDataTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * Load data.
     */
    public function test_loadData_falls_back_to_yaml_directory(): void
    {
        $hd = Mockery::mock(Holidays::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $hd->shouldReceive('fileExists')->once()->andReturn(false);
        $hd->shouldReceive('isDir')->once()->andReturn(true);

        $data = $this->invokeLoadData($hd);

        $this->assertInstanceOf(Data::class, $data);
        $this->assertArrayHasKey('holidays', $data->getData());
    }

    /**
     * PHP YAML
     */
    public function test_loadData_throws_when_no_data_source_exists(): void
    {
        $hd = Mockery::mock(Holidays::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $hd->shouldReceive('fileExists')->once()->andReturn(false);
        $hd->shouldReceive('isDir')->once()->andReturn(false);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Could not locate holiday data.');

        $this->invokeLoadData($hd);
    }

    /**
     * isDir() PHP is_dir()
     */
    public function test_isDir_delegates_to_php_is_dir(): void
    {
        $hd = new class () extends Holidays {
            public function callIsDir(string $path): bool
            {
                return $this->isDir($path);
            }
        };

        $this->assertTrue($hd->callIsDir(dirname(__DIR__, 4) . '/data/yaml'));
    }

    /**
     * @param Holidays $hd
     */
    private function invokeLoadData(object $hd): Data
    {
        $method = (new ReflectionClass(Holidays::class))->getMethod('loadData');

        return $method->invoke($hd);
    }
}
