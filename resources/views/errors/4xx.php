<?php

$code = isset($exception) ? (int) $exception->getStatusCode() : 400;
require __DIR__ . '/status.php';
