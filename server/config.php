<?php

// config.php - Configuração centralizada

return [
    // Swoole Server
    'swoole' => [
        'host' => '0.0.0.0',
        'port' => 8081,
        // RoomManager guarda salas em memória; use 1 worker até trocar para storage compartilhado.
        'worker_num' => 1,
        'backlog' => 128,
        'max_connection' => 10000,
    ],

    // Timeouts
    'heartbeat_interval' => 30,      // segundos
    'user_idle_timeout' => 300,      // 5 minutos
    'room_cleanup_interval' => 60,   // 1 minuto
    'room_expiration' => 3600,       // 1 hora sem activity

    // Defaults de sala
    'defaults' => [
        'votes_per_column' => 3,
        'max_column_title_length' => 100,
        'max_card_text_length' => 500,
    ],

    // Logging
    'log_level' => 'info', // debug, info, warn, error
    'log_file' => __DIR__ . '/server.log',
];
