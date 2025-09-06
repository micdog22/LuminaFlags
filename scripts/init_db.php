<?php
require __DIR__ . '/../app/Bootstrap.php';
@unlink((require __DIR__ . '/../config/config.php')['db_path']);
DB::init((require __DIR__ . '/../config/config.php')['db_path']);
DB::migrate();
echo "Banco recriado.\n";
