<?php

/**
 * Framework-free self-check of the refund rules. Run anywhere with PHP 8.2+:   php tools/refund_selfcheck.php
 * (the same cases live in tests/Unit/RefundPolicyTest.php for PHPUnit).
 */

require __DIR__.'/../app/Support/RefundPolicy.php';

use App\Support\RefundPolicy as P;

if (! function_exists('__')) {
    function __(string $k, array $r = []): string { return strtr($k, array_combine(array_map(fn ($x) => ':'.$x, array_keys($r)), array_values($r)) ?: []); }
}

$fail = 0;
$check = function (string $name, $actual, $expected) use (&$fail) {
    $ok = $actual === $expected;
    $fail += $ok ? 0 : 1;
    echo ($ok ? 'ok   ' : 'FAIL ').$name.($ok ? '' : ' expected '.var_export($expected, true).' got '.var_export($actual, true))."\n";
};
$S = 1_800_000_000;
$H = 3600;

$p = new P(true, 24, 'percent', 50);
$check('boundary exactly at window is free', $p->evaluate($S, 10000, 3000, 3000, $S - 24 * $H)['refundable_cents'], 3000);
$check('one second inside the window pays the fee (capped at paid)', $p->evaluate($S, 10000, 3000, 3000, $S - 24 * $H + 1)['refundable_cents'], 0);
$check('percent fee deducted', (new P(true, 24, 'percent', 10))->evaluate($S, 10000, 5000, 5000, $S - 2 * $H)['refundable_cents'], 4000);
$check('fee larger than paid never goes negative', (new P(true, 24, 'fixed', 9000))->evaluate($S, 10000, 2500, 2500, $S - $H)['refundable_cents'], 0);
$check('zero paid', $p->evaluate($S, 10000, 0, 0, $S - $H)['reason'], 'nothing_paid');
$check('percent rounding 12% of 1999', (new P(true, 24, 'percent', 12))->fee(1999), 240);
$check('percent rounding 50% of 1 (half up)', (new P(true, 24, 'percent', 50))->fee(1), 1);
$check('percent rounding 25% of 6 (half up)', (new P(true, 24, 'percent', 25))->fee(6), 2);
$check('refunds disabled', (new P(false))->evaluate($S, 10000, 3000, 3000, $S - 72 * $H)['refundable_cents'], 0);
$check('salon cancel always full even when disabled', (new P(false, 24, 'percent', 100))->evaluate($S, 10000, 3000, 2000, $S + $H, 'salon')['refundable_cents'], 3000);
$check('no-show keeps deposit', (new P(true, 24, 'none', 0, true))->evaluate($S, 10000, 3000, 3000, $S + 600, 'no_show')['retained_cents'], 3000);
$check('no-show refunds when setting off', (new P(true, 24, 'none', 0, false))->evaluate($S, 10000, 3000, 3000, $S + 600, 'no_show')['refundable_cents'], 3000);
$r = (new P)->evaluate($S, 10000, 7000, 3000, $S - 48 * $H);
$check('online/cash split: online part', $r['online_refund_cents'], 3000);
$check('online/cash split: cash due in person', $r['cash_due_cents'], 4000);

echo $fail ? "\n$fail check(s) FAILED\n" : "\nAll refund checks passed\n";
exit($fail ? 1 : 0);
