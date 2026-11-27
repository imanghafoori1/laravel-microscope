<?php

namespace Imanghafoori\LaravelMicroscope\Features\CheckPsr12;

use Imanghafoori\LaravelMicroscope\Check;
use Imanghafoori\LaravelMicroscope\Foundations\PhpFileDescriptor;

class CurlyBracesCheck implements Check
{
    public static $command;

    public static function check(PhpFileDescriptor $file)
    {
        self::addPublicKeyword($file);
    }

    private static function addPublicKeyword($file)
    {
        $tokens = $file->getTokens();

        $level = 0;
        $isInSideClass = false;
        $ct = count($tokens);
        $i = 0;
        while ($i < $ct - 1) {
            $i++;
            $token = $tokens[$i];
            in_array($token[0], [T_CURLY_OPEN, '{'], true) && $level++;
            if ($token[0] === '}') {
                $level--;
                ($isInSideClass === true && $level === 0) && ($isInSideClass = false);
            }
            if (self::isGoingInsideClass($level, $token[0], $tokens[$i - 1][0])) {
                $isInSideClass = true;
            }
            self::openCurly($token, $level, $tokens, $i, $file);

            [$tokens, $i] = self::writePublic($level, $token, $isInSideClass, $i, $tokens, $file);
        }
    }

    private static function openCurly($token, $level, $tokens, $i, PhpFileDescriptor $file)
    {
        if ($token !== '{' || in_array($tokens[$i - 1][0], [T_DOUBLE_COLON, T_OBJECT_OPERATOR])) {
            return;
        }
        $sp = str_repeat('    ', $level);
        if ($tokens[$i + 1][0] === T_WHITESPACE) {
            if ($tokens[$i + 1][1] !== PHP_EOL.$sp && $tokens[$i + 1][1] !== "\n".$sp) {
                $tokens[$i + 1][1] = PHP_EOL.$sp;
                $file->saveTokens($tokens);
            } else {
                //
            }
        } else {
            array_splice($tokens, $i + 1, 0, [[T_WHITESPACE, PHP_EOL.$sp]]);
            $file->saveTokens($tokens);
        }
    }

    private static function writePublic($level, $token, $isInClass, $i, $tokens, PhpFileDescriptor $file)
    {
        if (($level !== 1) || ($token[0] !== T_FUNCTION) || ! $isInClass) {
            return [$tokens, $i];
        }

        $t = $i;
        if (in_array($tokens[$t - 2][0], [T_STATIC])) {
            $t = $t - 2;
        }

        if (! in_array($tokens[$t - 2][0], [T_PUBLIC, T_PROTECTED, T_PRIVATE], true)) {
            array_splice($tokens, $t, 0, [[T_WHITESPACE, ' ']]);
            array_splice($tokens, $t, 0, [[T_PUBLIC, 'public']]);
            $i++;
            $i++;
            $file->saveTokens($tokens);
        }

        return [$tokens, $i];
    }

    private static function isGoingInsideClass($level, $tokenType, $previousToken): bool
    {
        return $level === 0 && in_array($tokenType, [T_CLASS, T_TRAIT, T_INTERFACE], true) && $previousToken !== T_DOUBLE_COLON;
    }
}
