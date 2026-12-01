--TEST--
Check that an EventHttpRequest is invalid after its callback returns (libevent frees it)
--SKIPIF--
<?php
if (!class_exists(EVENT_NS . '\\EventHttpRequest')) die("skip Event extra functions are disabled");
?>
--FILE--
<?php
(function () {
	$baseClass = EVENT_NS . '\\EventBase';
	$httpClass = EVENT_NS . '\\EventHttp';
	$connClass = EVENT_NS . '\\EventHttpConnection';
	$reqClass  = EVENT_NS . '\\EventHttpRequest';

	$host = '127.0.0.1';
	$srv = stream_socket_server('tcp://127.0.0.1:0'); // kernel picks a free port
	$port = (int)substr(strrchr(stream_socket_get_name($srv, false), ':'), 1);

	$base = new $baseClass();
	$http = new $httpClass($base);
	$http->setDefaultCallback(function ($req) {
		$req->sendReply(200, 'OK');
	});
	$http->accept($srv);

	$conn = new $connClass($base, null, $host, $port);
	$req = new $reqClass(function ($req) use ($base) {
		// Libevent frees the request when the callback returns
		echo "in callback: ", $req->getResponseCode(), "\n";
		$base->exit();
	});
	$conn->makeRequest($req, $reqClass::CMD_GET, '/');
	$base->loop();

	var_dump($req->getResponseCode());
})();
?>
--EXPECTF--
in callback: 200

Warning: %s::getResponseCode(): Invalid HTTP request object in %s on line %d
bool(false)
