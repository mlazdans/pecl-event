--TEST--
Check that an EventBase destroyed before the Event bound to it at shutdown doesn't crash
--FILE--
<?php
(function () {
	$baseClass  = EVENT_NS . '\\EventBase';
	$eventClass = EVENT_NS . '\\Event';

	$base1 = new $baseClass();
	$event = new $eventClass($base1, -1, $eventClass::TIMEOUT, function () {});

	// Created after $event, so PHP's final sweep of the objects frees it first
	// (in reverse creation order, regardless of the references)
	$base2 = new $baseClass();
	$event->set($base2, null);

	// Reference cycle: the array is the only owner of the objects until the final sweep
	$keep = [$base1, $event, $base2];
	$keep[] = &$keep;
})();
echo "done\n";
?>
--EXPECT--
done
