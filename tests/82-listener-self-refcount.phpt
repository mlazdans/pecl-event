--TEST--
Check that EventListener's self zval doesn't unbalance the object's refcount at shutdown
--SKIPIF--
<?php
if (!class_exists(EVENT_NS . '\\EventListener')) die("skip Event extra functions are disabled");
?>
--FILE--
<?php
$GLOBALS['callbacks'] = 0;

(function () {
	$baseClass     = EVENT_NS . '\\EventBase';
	$listenerClass = EVENT_NS . '\\EventListener';

	$port = 20000 + ((getmypid() + 4) % 20000);
	$base = new $baseClass();

	$listener = new $listenerClass($base, function () {
		$GLOBALS['callbacks']++;
	}, null, $listenerClass::OPT_CLOSE_ON_FREE | $listenerClass::OPT_REUSEABLE, -1, "127.0.0.1:$port");

	// Created after $listener, so at shutdown its destructor runs after the listener's
	$flusher = new class($base, $port) {
		function __construct(private $base, private $port) {}
		function __destruct() {
			// An accepted connection triggers the listener's callback,
            // which gets the listener as an argument and releases that reference when it returns.
            // The listener must survive that.
			foreach (range(1, 2) as $i) {
				$client[$i] = stream_socket_client("tcp://127.0.0.1:{$this->port}");
				$this->base->exit(0.3);
				$this->base->loop();
			}
			echo "callbacks: ", $GLOBALS['callbacks'], "\n";
		}
	};

	// Reference cycle: the array is the only owner of both objects until the shutdown destructors
	$keep = [$listener, $flusher];
	$keep[] = &$keep;
})();
echo "end\n";
?>
--EXPECT--
end
callbacks: 2
