<?php

$code = isset($exception) ? (int) $exception->getStatusCode() : 500;
require __DIR__ . '/status.php';
