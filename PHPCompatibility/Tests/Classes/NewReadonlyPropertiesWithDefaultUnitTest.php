<?php
/**
 * PHPCompatibility, an external standard for PHP_CodeSniffer.
 *
 * @package   PHPCompatibility
 * @copyright 2012-2026 PHPCompatibility Contributors
 * @license   https://opensource.org/licenses/LGPL-3.0 LGPL3
 * @link      https://github.com/PHPCompatibility/PHPCompatibility
 */

namespace PHPCompatibility\Tests\Classes;

use PHPCompatibility\Tests\BaseSniffTestCase;

/**
 * Test the NewReadonlyPropertiesWithDefault sniff.
 *
 * @group newReadonlyPropertiesWithDefault
 * @group classes
 *
 * @covers \PHPCompatibility\Sniffs\Classes\NewReadonlyPropertiesWithDefaultSniff
 *
 * @since 10.0.0
 */
final class NewReadonlyPropertiesWithDefaultUnitTest extends BaseSniffTestCase
{

    /**
     * Verify that readonly properties with a default value are correctly detected.
     *
     * @dataProvider dataNewReadonlyPropertiesWithDefault
     *
     * @param int $line The line number.
     *
     * @return void
     */
    public function testNewReadonlyPropertiesWithDefault($line)
    {
        $file = $this->sniffFile(__FILE__, '8.5');
        $this->assertError($file, $line, 'Readonly properties cannot have a default value in PHP 8.5 or earlier.');
    }

    /**
     * Data provider.
     *
     * @see testNewReadonlyPropertiesWithDefault()
     *
     * @return array<array<int>>
     */
    public static function dataNewReadonlyPropertiesWithDefault()
    {
        return self::getMarkedLines('// ERROR');
    }


    /**
     * Verify there are no false positives for similar syntaxes.
     *
     * @dataProvider dataNoFalsePositives
     *
     * @param int $line The line number.
     *
     * @return void
     */
    public function testNoFalsePositives($line)
    {
        $file = $this->sniffFile(__FILE__, '8.5');
        $this->assertNoViolation($file, $line);
    }

    /**
     * Data provider.
     *
     * @see testNoFalsePositives()
     *
     * @return array<array<int>>
     */
    public static function dataNoFalsePositives()
    {
        return self::getMarkedLines('// OK');
    }

    /**
     * Get the line numbers and expected error counts of the fixture lines carrying an `// ERRORS: N` marker.
     *
     * @return array<array<int>> One array per marked line: the line number, then the expected count.
     */
    private static function getMarkedCounts()
    {
        $fixture = \substr(__FILE__, 0, -\strlen('.php')) . '.inc';
        $lines   = \file($fixture, \FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new \RuntimeException('Unable to read the fixture file ' . $fixture);
        }

        $data = [];
        foreach ($lines as $index => $content) {
            if (\preg_match('`// ERRORS: (\d+)`', $content, $matches) === 1) {
                $data[] = [($index + 1), (int) $matches[1]];
            }
        }

        if (empty($data) === true) {
            throw new \RuntimeException('No lines marked with "// ERRORS: N" in ' . $fixture);
        }

        return $data;
    }

    /**
     * Get the line numbers of the fixture lines carrying a marker comment.
     *
     * The fixture is searched for the marker, so lines can be added or removed
     * in the fixture without updating the expected line numbers here.
     *
     * @param string $marker The marker to search for, such as `// ERROR`.
     *
     * @return array<array<int>> One array per marked line, containing its line number.
     */
    private static function getMarkedLines($marker)
    {
        $fixture = \substr(__FILE__, 0, -\strlen('.php')) . '.inc';
        $lines   = \file($fixture, \FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new \RuntimeException('Unable to read the fixture file ' . $fixture);
        }

        $data = [];
        foreach ($lines as $index => $content) {
            if (\strpos($content, $marker) !== false) {
                $data[] = [($index + 1)];
            }
        }

        if (empty($data) === true) {
            throw new \RuntimeException('No lines marked with "' . $marker . '" in ' . $fixture);
        }

        return $data;
    }

    /**
     * Verify that each default value in a multiple property declaration is reported once.
     *
     * @dataProvider dataMultiDeclarationErrorCount
     *
     * @param int $line  The line number.
     * @param int $count The number of errors expected on that line.
     *
     * @return void
     */
    public function testMultiDeclarationErrorCount($line, $count)
    {
        $file   = $this->sniffFile(__FILE__, '8.5');
        $errors = $this->gatherErrors($file);

        $this->assertArrayHasKey($line, $errors, 'No error found on line ' . $line);
        $this->assertCount($count, $errors[$line], 'Unexpected number of errors on line ' . $line);
    }

    /**
     * Data provider.
     *
     * @see testMultiDeclarationErrorCount()
     *
     * @return array<array<int>>
     */
    public static function dataMultiDeclarationErrorCount()
    {
        return self::getMarkedCounts();
    }

    /**
     * Verify no notices are thrown at all.
     *
     * @return void
     */
    public function testNoViolationsInFileOnValidVersion()
    {
        $file = $this->sniffFile(__FILE__, '8.6');
        $this->assertNoViolation($file);
    }
}
