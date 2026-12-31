<?php
declare(strict_types=1);
// No form submission, live room, database or credits transaction.
namespace GDO\Form { abstract class MethodForm {} }
namespace GDO\LinkUUp {
    final class Module_LinkUUp {
        public static int $rate = 250;
        public static function instance(): self { return new self(); }
        public function cfgCreditsViewKM(): int { return self::$rate; }
    }
}
namespace {
    use GDO\LinkUUp\Method\BookVisibility;
    use GDO\LinkUUp\Module_LinkUUp;
    require dirname(__DIR__).'/Method/BookVisibility.php';
    $cost = new ReflectionMethod(BookVisibility::class, 'cost');
    $method = new BookVisibility();
    $count = 0;
    $check = static function(float $from, float $to, int $rate, int $expected) use ($cost, $method, &$count): void {
        Module_LinkUUp::$rate = $rate;
        $actual = $cost->invoke($method, $from, $to);
        if ($actual !== $expected) {
            throw new RuntimeException("$from -> $to at $rate: expected $expected, got $actual");
        }
        ++$count;
    };
    foreach ([10,70,100,500,1000,2371,10000,41999951] as $start) {
        foreach ([0,100,250,333] as $rate) {
            for ($m=0; $m<50; $m++) {
                $check($start/1000, ($start+$m)/1000, $rate, intdiv($m*$rate+999,1000));
            }
        }
    }
    $check(1, .999, 250, 0);
    $check(1, 1.0041, 250, 2);
    $check(1.0001, 1.0041, 250, 1);
    $check(41999.996, 42000, 250, 1);
    $check(0.01, 42000, 250, 10499998);
    echo "$count cost cases passed\n";
}
