<?php
// get_messages.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // adapter en prod

$file = __DIR__ . '/messages.json';
if (!file_exists($file)) {
    echo json_encode(['messages' => []]);
    exit;
}

// optionally accept since_id param to return only newer messages
$since_id = isset($_GET['since_id']) ? $_GET['since_id'] : null;

$fp = fopen($file, 'r');
if (!$fp) {
    echo json_encode(['messages' => []]);
    exit;
}
flock($fp, LOCK_SH);
$contents = stream_get_contents($fp);
flock($fp, LOCK_UN);
fclose($fp);

$data = json_decode($contents, true);
if (!$data || !isset($data['messages'])) $data = ['messages' => []];

if ($since_id !== null) {
    // return messages with id > since_id (string compare)
    $filtered = [];
    foreach ($data['messages'] as $m) {
        if ($m['id'] > $since_id) $filtered[] = $m;
    }
    echo json_encode(['messages' => $filtered]);
} else {
    echo json_encode($data);
}
