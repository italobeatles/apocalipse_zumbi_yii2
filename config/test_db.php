<?php
$db = require __DIR__ . '/db.php';
// Use isolated SQLite for tests; schema is created/seeded in test bootstrap.
$db['dsn'] = 'sqlite:@app/runtime/test.db';
$db['username'] = null;
$db['password'] = null;

return $db;
