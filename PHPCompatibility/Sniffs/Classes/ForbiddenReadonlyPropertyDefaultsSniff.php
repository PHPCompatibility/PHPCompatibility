<?php
/**
 * PHPCompatibility, an external standard for PHP_CodeSniffer.
 *
 * @package   PHPCompatibility
 * @copyright 2012-2026 PHPCompatibility Contributors
 * @license   https://opensource.org/licenses/LGPL-3.0 LGPL3
 * @link      https://github.com/PHPCompatibility/PHPCompatibility
 */

namespace PHPCompatibility\Sniffs\Classes;

use PHP_CodeSniffer\Files\File;
use PHPCompatibility\Helpers\ScannedCode;
use PHPCompatibility\Sniff;
use PHPCSUtils\Exceptions\ValueError;
use PHPCSUtils\Tokens\Collections;
use PHPCSUtils\Utils\ObjectDeclarations;
use PHPCSUtils\Utils\Variables;

/**
 * Detects readonly properties which have a default value.
 *
 * Readonly properties cannot have a default value. Declaring one is a compile-time error.
 * This applies to properties declared with the `readonly` keyword and to all properties
 * declared in a readonly class.
 *
 * Constructor property promotion is not affected: a default value on a promoted
 * parameter is a parameter default, which is allowed.
 *
 * PHP version 8.1
 * PHP version 8.2
 * PHP version 8.3
 * PHP version 8.4
 * PHP version 8.5
 *
 * @link https://www.php.net/manual/en/language.oop5.properties.php#language.oop5.properties.readonly-properties
 * @link https://wiki.php.net/rfc/readonly_properties_v2
 * @link https://wiki.php.net/rfc/readonly_classes
 *
 * @since 10.0.0
 */
final class ForbiddenReadonlyPropertyDefaultsSniff extends Sniff
{

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @since 10.0.0
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return Collections::ooPropertyScopes();
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @since 10.0.0
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the current token in the
     *                                               stack passed in $tokens.
     *
     * @return void
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        // This should run between 8.1 (introduction of readonly)
        // and 8.6 (default values are possible).
        if (ScannedCode::shouldRunOnOrAbove('8.1') === false) {
            return;
        }

        if (ScannedCode::shouldRunOnOrBelow('8.5') === false) {
            return;
        }

        $tokens          = $phpcsFile->getTokens();
        $isReadonlyClass = $this->isReadonlyClass($phpcsFile, $stackPtr);

        $ooProperties = ObjectDeclarations::getDeclaredProperties($phpcsFile, $stackPtr);
        foreach ($ooProperties as $varToken) {
            try {
                $properties = Variables::getMemberProperties($phpcsFile, $varToken);
            } catch (ValueError $e) {
                // Constructor property promotion. A default value on a promoted parameter is allowed.
                continue;
            }

            if ($isReadonlyClass === false && $properties['is_readonly'] === false) {
                // Not a readonly property.
                continue;
            }

            if ($this->hasDefaultValue($phpcsFile, $varToken) === false) {
                continue;
            }

            $phpcsFile->addError(
                'Readonly properties cannot have a default value. Property %s has a default value.',
                $varToken,
                'Found',
                [$tokens[$varToken]['content']]
            );
        }
    }

    /**
     * Determine whether the OO structure is declared as a readonly class.
     *
     * @since 10.0.0
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the OO structure token.
     *
     * @return bool
     */
    private function isReadonlyClass(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();

        if ($tokens[$stackPtr]['code'] === \T_CLASS) {
            $classProperties = ObjectDeclarations::getClassProperties($phpcsFile, $stackPtr);
            return $classProperties['is_readonly'];
        }

        if ($tokens[$stackPtr]['code'] === \T_ANON_CLASS) {
            $prevToken = $phpcsFile->findPrevious(\T_WHITESPACE, ($stackPtr - 1), null, true);
            return ($prevToken !== false && $tokens[$prevToken]['code'] === \T_READONLY);
        }

        // Interfaces, traits and enums cannot be declared readonly.
        return false;
    }

    /**
     * Determine whether a property declaration has a default value.
     *
     * The default value, if present, is the first `=` after the variable name,
     * before the variable name's declaration ends (at a comma, semicolon or brace).
     *
     * @since 10.0.0
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $varToken  The stack pointer to the property variable.
     *
     * @return bool
     */
    private function hasDefaultValue(File $phpcsFile, int $varToken): bool
    {
        $tokens = $phpcsFile->getTokens();

        $endTokens = [
            \T_COMMA               => true,
            \T_SEMICOLON           => true,
            \T_OPEN_CURLY_BRACKET  => true,
            \T_CLOSE_CURLY_BRACKET => true,
            \T_CLOSE_TAG           => true,
        ];

        for ($i = ($varToken + 1); isset($tokens[$i]); $i++) {
            if ($tokens[$i]['code'] === \T_EQUAL) {
                return true;
            }

            if (isset($endTokens[$tokens[$i]['code']]) === true) {
                return false;
            }
        }

        return false;
    }
}
