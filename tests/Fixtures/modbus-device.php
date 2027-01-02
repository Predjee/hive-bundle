<?php

declare(strict_types=1);

/*
 * modbus-device.php echo|refuse|silent: one device that speaks Modbus TCP. It says its port, and then what it hears, without the number each question has.
 */
$behaviour = $_SERVER['argv'][1] ?? 'echo';
$server = stream_socket_server('tcp://127.0.0.1:0') ?: exit(1);
echo (int) substr((string) strrchr((string) stream_socket_get_name($server, false), ':'), 1), \PHP_EOL;
$line = stream_socket_accept($server, 10) ?: exit(1);
while (($question = (string) stream_get_contents($line, 12)) !== '') {
    echo bin2hex(substr($question, 2)), \PHP_EOL;
    if ($behaviour === 'silent') {
        break;
    }
    fwrite($line, $behaviour === 'echo' ? $question : substr($question, 0, 4) . pack('nCCC', 3, ord($question[6]), 0x85, 2));
}
echo \PHP_EOL;
