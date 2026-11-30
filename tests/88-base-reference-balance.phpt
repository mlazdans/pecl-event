--TEST--
Check that EventBufferEvent, EventHttp and EventHttpConnection release their EventBase
--SKIPIF--
<?php
if (!class_exists(EVENT_NS . '\\EventHttpConnection')) die("skip Event extra functions are disabled");
?>
--FILE--
<?php
$baseClass = EVENT_NS . '\\EventBase';
$bevClass  = EVENT_NS . '\\EventBufferEvent';
$httpClass = EVENT_NS . '\\EventHttp';
$connClass = EVENT_NS . '\\EventHttpConnection';

function check($label, WeakReference $wr) {
	printf("%s: %s\n", $label, $wr->get() !== null ? 'alive' : 'released');
}

function newBase($baseClass, &$wr) {
	$base = new $baseClass();
	$wr = WeakReference::create($base);
	return $base;
}

// EventBufferEvent::__construct()
$base = newBase($baseClass, $wr);
$bev = new $bevClass($base);
unset($base);
check('bufferevent, alive', $wr);
unset($bev);
check('bufferevent, after unset', $wr);

// EventBufferEvent::free() releases the base while the object is alive
$base = newBase($baseClass, $wr);
$bev = new $bevClass($base);
unset($base);
$bev->free();
check('bufferevent, after free()', $wr);
unset($bev);

// EventBufferEvent::createPair(): both objects hold the base. They refer to themselves,
// so they are released by free(), not by unset()
$base = newBase($baseClass, $wr);
[$a, $b] = $bevClass::createPair($base);
unset($base);
check('pair, alive', $wr);
$a->free();
check('pair, after the first free()', $wr);
$b->free();
check('pair, after the second free()', $wr);

// EventHttp, with a callback (it keeps its own reference to the base)
$base = newBase($baseClass, $wr);
$http = new $httpClass($base);
$http->setCallback('/x', function () {});
unset($base);
check('http, alive', $wr);
unset($http);
check('http, after unset', $wr);

// EventHttpConnection
$base = newBase($baseClass, $wr);
$conn = new $connClass($base, null, '127.0.0.1', 1);
unset($base);
check('http connection, alive', $wr);
unset($conn);
check('http connection, after unset', $wr);
?>
--EXPECT--
bufferevent, alive: alive
bufferevent, after unset: released
bufferevent, after free(): released
pair, alive: alive
pair, after the first free(): alive
pair, after the second free(): released
http, alive: alive
http, after unset: released
http connection, alive: alive
http connection, after unset: released
