--TEST--
Check that EventListener keeps its EventBase alive until it is freed
--SKIPIF--
<?php
if (!class_exists(EVENT_NS . '\\EventListener')) die("skip Event extra functions are disabled");
?>
--FILE--
<?php
$baseClass     = EVENT_NS . '\\EventBase';
$listenerClass = EVENT_NS . '\\EventListener';

function check($label, WeakReference $wr) {
	printf("%s: %s\n", $label, $wr->get() !== null ? 'alive' : 'released');
}

function listener($base, $listenerClass) {
	return new $listenerClass($base, function () {}, null,
		$listenerClass::OPT_CLOSE_ON_FREE | $listenerClass::OPT_REUSEABLE, -1, '127.0.0.1:0');
}

// The listener keeps the base; EventListener::free() releases it
$base = new $baseClass();
$wr = WeakReference::create($base);
$l = listener($base, $listenerClass);
unset($base);
check('after unset(base)', $wr);
$l->free();
check('after EventListener::free()', $wr);

// Destroying the listener releases the base
$base = new $baseClass();
$wr = WeakReference::create($base);
$l = listener($base, $listenerClass);
unset($base);
check('before unset(listener)', $wr);
unset($l);
check('after unset(listener)', $wr);

// A base variable that is destroyed before the listener variable: the listener must
// be freed while the base is still alive (a use-after-free crash on Windows otherwise)
(function () use ($baseClass, $listenerClass) {
	$base = new $baseClass();
	$l = listener($base, $listenerClass);
})();
echo "done\n";
?>
--EXPECT--
after unset(base): alive
after EventListener::free(): released
before unset(listener): alive
after unset(listener): released
done
