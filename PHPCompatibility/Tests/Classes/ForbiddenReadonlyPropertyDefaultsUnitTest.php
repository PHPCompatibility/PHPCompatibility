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
 * Test the ForbiddenReadonlyPropertyDefaults sniff.
 *
 * @group forbiddenReadonlyPropertyDefaults
 * @group classes
 *
 * @covers \PHPCompatibility\Sniffs\Classes\ForbiddenReadonlyPropertyDefaultsSniff
 *
 * @since 10.0.0
 */
final class ForbiddenReadonlyPropertyDefaultsUnitTest extends BaseSniffTestCase
{

    /**
     * Verify that readonly properties with a default value are correctly detected.
     *
     * @dataProvider dataForbiddenReadonlyPropertyDefaults
     *
     * @param int $line The line number.
     *
     * @return void
     */
    public function testForbiddenReadonlyPropertyDefaults($line)
    {
        $file = $this->sniffFile(__FILE__, '8.1');
        $this->assertError($file, $line, 'Readonly properties cannot have a default value.');
    }

    /**
     * Data provider.
     *
     * @see testForbiddenReadonlyPropertyDefaults()
     *
     * @return array<array<int>>
     */
    public static function dataForbiddenReadonlyPropertyDefaults()
    {
        return [
            // Readonly class (PHP 8.2+): every property is readonly.
            [7],
            [8],
            [9],
            [14],
            // Readonly keyword on the property.
            [23],
            [24],
            [25],
            [27],
            [28],
            [29],
            // Trait and anonymous class.
            [55],
            [59],
            [64],
            // Readonly property with property hooks (PHP 8.4).
            [99],
            // Interface with a hooked readonly property that has a default.
            [122],
        ];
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
        $file = $this->sniffFile(__FILE__, '8.1');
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
        return [
            // Readonly class without defaults.
            [10],
            [18],
            [19],
            // Readonly property without a default.
            [26],
            // Non-readonly properties, with and without defaults.
            [33],
            [34],
            [35],
            [37],
            // Constructor promotion: parameter defaults are allowed.
            [42],
            [43],
            [44],
            [50],
            [107],
            [108],
            [114],
            [115],
            [70],
            // Trait: readonly property without a default, and non-readonly property with a default.
            [65],
            [66],
            // Interface and enum: constants, cases and methods, no properties.
            [75],
            [80],
            [81],
            // Property hooks without readonly, with and without defaults.
            [89],
            [92],
            [96],
            [97],
            // Interface hooked property without a default.
            [121],
        ];
    }


    /**
     * Verify no violations are thrown when the target version is below PHP 8.1.
     *
     * @return void
     */
    public function testNoViolationsBelowPHP81()
    {
        $file = $this->sniffFile(__FILE__, '8.0');
        $this->assertNoViolation($file);
    }

    /**
     * Verify no violations are thrown when the target version is below PHP 8.6.
     *
     * @return void
     */
    public function testNoViolationsBelowPHP86()
    {
        $file = $this->sniffFile(__FILE__, '8.6');
        $this->assertNoViolation($file);
    }
}
