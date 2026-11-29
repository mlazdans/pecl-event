--TEST--
Check that Event releases its reference to EventBase
--SKIPIF--
<?php
if (PHP_VERSION_ID < 80000) die("skip Events hold a reference to the EventBase in PHP 8 only");
?>
--FILE--
<?php
$baseClass  = EVENT_NS . '\\EventBase';
$eventClass = EVENT_NS . '\\Event';

function check($label, WeakReference $wr) {
    printf("%s: %s\n", $label, $wr->get() !== null ? 'alive' : 'released');
}

// Event keeps its base alive; Event::free() releases it
$base = new $baseClass();
$wr = WeakReference::create($base);
$e = new $eventClass($base, -1, $eventClass::TIMEOUT, function () {});
unset($base);
check('after unset(base)', $wr);
$e->free();
check('after Event::free()', $wr);

// Destroying the Event releases the base
$base = new $baseClass();
$wr = WeakReference::create($base);
$e = $eventClass::timer($base, function () {});
unset($base);
check('timer, before unset(event)', $wr);
unset($e);
check('timer, after unset(event)', $wr);

// Event::set() moves the reference to the new base
$base1 = new $baseClass();
$base2 = new $baseClass();
$wr1 = WeakReference::create($base1);
$wr2 = WeakReference::create($base2);
$e = new $eventClass($base1, -1, $eventClass::TIMEOUT, function () {});
$e->set($base2, null);
unset($base1, $base2);
check('set, old base', $wr1);
check('set, new base', $wr2);
unset($e);
check('set, new base after unset(event)', $wr2);

// Base freed explicitly: no crash and no leaked reference
$base = new $baseClass();
$wr = WeakReference::create($base);
$e = new $eventClass($base, -1, $eventClass::TIMEOUT, function () {});
$base->free();
unset($base);
check('freed base, before unset(event)', $wr);
unset($e);
check('freed base, after unset(event)', $wr);
?>
--EXPECT--
after unset(base): alive
after Event::free(): released
timer, before unset(event): alive
timer, after unset(event): released
set, old base: released
set, new base: alive
set, new base after unset(event): released
freed base, before unset(event): alive
freed base, after unset(event): released
