<?php
// post_message.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // adapter en prod

$input = $_POST; // pseudo, message, server (optionnel)
$pseudo = isset($input['pseudo']) ? trim($input['pseudo']) : 'Anonyme';
$message = isset($input['message']) ? trim($input['message']) : '';
$server = isset($input['server']) ? trim($input['server']) : '';

if ($message === '') {
    echo json_encode(['success' => false, 'error' => 'Empty message']);
    exit;
}

$dir = __DIR__;
$file = $dir . '/messages.json';

if (!file_exists($file)) {
    file_put_contents($file, json_encode(['messages' => []], JSON_PRETTY_PRINT));
}

// create entry
$entry = [
    'id' => time() . rand(1000,9999), // simple unique id
    'pseudo' => $pseudo,
    'message' => $message,
    'server' => $server,
    'ts' => date('c') // ISO 8601
];

// Append safely using locking
$fp = fopen($file, 'c+');
if (!$fp) {
    echo json_encode(['success' => false, 'error' => 'Cannot open file']);
    exit;
}

flock($fp, LOCK_EX);
$contents = stream_get_contents($fp);
if ($contents === '') $data = ['messages' => []];
else $data = json_decode($contents, true) ?: ['messages' => []];

$data['messages'][] = $entry;

// rewind and truncate then write
ftruncate($fp, 0);
rewind($fp);
fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);

echo json_encode(['success' => true, 'entry' => $entry]);
