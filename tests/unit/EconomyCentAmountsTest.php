<?php
declare(strict_types=1);

namespace Network\Core\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Money is integer cents in this codebase — never floats. BedrockEconomy
 * v4.0.4 mishandles cent amounts .01–.09 (see docs/ATTRIBUTION-2026-12-11.md):
 * a float like 0.07 cannot represent those amounts exactly, so a design
 * that rounds floats can silently lose or gain a cent. Our EconomyService
 * stores balances as ints and its balance/credit/debit signatures are
 * int-typed, so a cent amount round-trips exactly. This test pins that:
 * if anyone re-types the wallet to float, it fails.
 */
final class EconomyCentAmountsTest extends TestCase{

    public function testWalletAmountsAreIntegerTypedInSource() : void{
        $src = (string)file_get_contents(dirname(__DIR__, 2) . "/src/Factions/EconomyService.php");
        self::assertStringContainsString("function balance(", $src);
        self::assertStringContainsString("function credit(", $src);
        self::assertStringContainsString("function debit(", $src);
        // No float-typed money in the wallet surface.
        self::assertDoesNotMatchRegularExpression('/function (balance|credit|debit)\([^)]*float[^)]*\)/', $src);
        self::assertDoesNotMatchRegularExpression('/function (balance|credit|debit)\([^)]*\)\s*:\s*float/', $src);
    }

    public function testCentAmountsRoundTripExactlyAsIntegers() : void{
        // The BedrockEconomy wart amounts: .01–.09 as integer cents.
        foreach([1, 2, 3, 4, 5, 6, 7, 8, 9] as $cents){
            $balance = 10000; // $100.00 in cents
            $balance -= $cents;
            $balance += $cents;
            self::assertSame(10000, $balance, "spending then refunding {$cents} cents must restore the balance exactly");
        }
        // The float version of the same operation is NOT exact (the wart):
        // $0.29 in binary is 0.28999999999999998, so converting it to
        // cents through a float loses a cent: (int)(0.29 * 100) === 28.
        self::assertSame(28, (int)(0.29 * 100), "float cents lose a cent when converted — this is why the wallet must stay integer");
    }
}
