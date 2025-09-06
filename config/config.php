<?php
return [
    // Nome da aplicação
    'app_name'   => 'LuminaFlags',
    // Ambiente default caso ?env não seja fornecido
    'default_env'=> 'default',

    // Credenciais do painel (senha com hash)
    // Troque-as antes de publicar!
    'admin_user' => 'admin@local',
    // hash de "admin123"
    'admin_pass_hash' => '$2y$10$J1oUrGKRGxmhpJ4uIDydeee.jQR3zeb9WClmRrx1ZV/sCCI96CUxC',

    // Caminhos
    'data_dir'   => __DIR__ . '/../data',
    'db_path'    => __DIR__ . '/../data/app.sqlite',

    // CSRF
    'csrf_key'   => 'luminaflags_csrf',

    // Sessão
    'session_name' => 'luminaflags_sess',
];
