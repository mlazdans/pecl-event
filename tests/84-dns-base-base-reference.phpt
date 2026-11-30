--TEST--
Check that EventDnsBase keeps its EventBase alive until it is freed
--SKIPIF--
<?php
if (!class_exists(EVENT_NS . '\\EventDnsBase')) die("skip Event extra functions are disabled");
?>
--FILE--
<?php
$baseClass    = EVENT_NS . '\\EventBase';
$dnsBaseClass = EVENT_NS . '\\EventDnsBase';

function check($label, WeakReference $wr) {
	printf("%s: %s\n", $label, $wr->get() !== null ? 'alive' : 'released');
}

// Destroying the DNS base releases the event base
$base = new $baseClass();
$wr = WeakReference::create($base);
$dns = new $dnsBaseClass($base, false);
unset($base);
check('after unset(base)', $wr);
unset($dns);
check('after unset(dns)', $wr);

// A base variable that is destroyed before the DNS base variable: the DNS base must
// be freed while the event base is still alive (a use-after-free crash on Windows otherwise)
(function () use ($baseClass, $dnsBaseClass) {
	$base = new $baseClass();
	$dns = new $dnsBaseClass($base, false);
})();
echo "done\n";
?>
--EXPECT--
after unset(base): alive
after unset(dns): released
done
