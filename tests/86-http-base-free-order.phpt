--TEST--
Check that EventHttp is freed before its EventBase's native base
--SKIPIF--
<?php
if (!class_exists(EVENT_NS . '\\EventHttp')) die("skip Event extra functions are disabled");
?>
--FILE--
<?php
$baseClass = EVENT_NS . '\\EventBase';
$class     = EVENT_NS . '\\EventHttp';

function make($base, $class) {
	return new $class($base);
}

// The native base is released when the last object bound to it is freed, not by EventBase::free()
$base = new $baseClass();
$obj = make($base, $class);
$base->free();
unset($obj);
echo "freed\n";

// A base variable that is destroyed before the object variable
(function () use ($baseClass, $class) {
	$base = new $baseClass();
	$obj = make($base, $class);
})();
echo "done\n";
?>
--EXPECT--
freed
done
