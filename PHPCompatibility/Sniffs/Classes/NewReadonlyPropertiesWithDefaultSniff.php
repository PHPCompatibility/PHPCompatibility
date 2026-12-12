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
use PHP_CodeSniffer\Util\Tokens;
use PHPCompatibility\Helpers\ScannedCode;
use PHPCompatibility\Sniff;
use PHPCSUtils\Exceptions\ValueError;
use PHPCSUtils\Tokens\Collections;
use PHPCSUtils\Utils\ObjectDeclarations;
use PHPCSUtils\Utils\Parentheses;
use PHPCSUtils\Utils\Variables;

/**
 * Detects readonly properties which have a default value.
 *
 * Readonly properties cannot have a default value until PHP 8.6. Declaring one is a compile-time error.
 * This applies to properties declared with the `readonly` keyword and to all properties
 * declared in a readonly class.
 *
 * Constructor property promotion is not affected: a default value on a promoted
 * parameter is a parameter default, and not a property default, which is allowed.
 *
 * PHP version 8.6
 *
 * @link https://www.php.net/manual/en/language.oop5.properties.php#language.oop5.properties.readonly-properties
 * @link https://wiki.php.net/rfc/readonly_properties_v2
 * @link https://wiki.php.net/rfc/readonly_classes
 *
 * @since 10.0.0
 */
final class NewReadonlyPropertiesWithDefaultSniff extends Sniff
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
        if (ScannedCode::shouldRunOnOrBelow('8.5') === false) {
            return;
        }

        $tokens          = $phpcsFile->getTokens();
        $isReadonlyClass = $this->isReadonlyClass($phpcsFile, $stackPtr);

        $skipUntil    = -1;
        $ooProperties = ObjectDeclarations::getDeclaredProperties($phpcsFile, $stackPtr);
        foreach ($ooProperties as $propertyName => $varToken) {
            if ($varToken < $skipUntil) {
                // Already handled as part of a constructor's promoted parameters.
                continue;
            }

            try {
                $properties = Variables::getMemberProperties($phpcsFile, $varToken);
            } catch (ValueError $e) {
                // Constructor property promotion. A default value on a promoted parameter is allowed.
                // All the other promoted parameters are in the same signature, so skip to its closing parenthesis.
                $deepestOpen = Parentheses::getLastOpener($phpcsFile, $varToken);
                if ($deepestOpen !== false
                    && Parentheses::isOwnerIn($phpcsFile, $deepestOpen, \T_FUNCTION) === true
                    && isset($tokens[$deepestOpen]['parenthesis_closer']) === true
                ) {
                    $skipUntil = $tokens[$deepestOpen]['parenthesis_closer'];
                }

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
                'Readonly properties cannot have a default value in PHP 8.5 or earlier. Found default value for property: %s.',
                $varToken,
                'Found',
                [$propertyName]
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
            // Skip comments as well as whitespace, so `new readonly /* c */ class` is still detected.
            $prevToken = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
            return ($tokens[$prevToken]['code'] === \T_READONLY);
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

        $nextNonEmpty = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($varToken + 1), null, true);
        return ($nextNonEmpty !== false && $tokens[$nextNonEmpty]['code'] === \T_EQUAL);
    }
}
