--TEST--
Check for Event::free() when the event's base was freed first
--FILE--
<?php
$baseClass  = EVENT_NS . '\\EventBase';
$eventClass = EVENT_NS . '\\Event';

$base = new $baseClass();
$e = new $eventClass($base, -1, $eventClass::TIMEOUT, function () {});

$base->free();
$e->free();
$e->free();
echo "done\n";
?>
--EXPECT--
done
