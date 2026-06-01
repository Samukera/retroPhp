<?php

// server/index.php - Servidor Swoole WebSocket

require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Room.php';
require_once __DIR__ . '/Permissions.php';
require_once __DIR__ . '/RoomManager.php';
require_once __DIR__ . '/MessageHandler.php';

$config = require __DIR__ . '/config.php';

// Criar servidor WebSocket
$server = new Swoole\WebSocket\Server($config['swoole']['host'], $config['swoole']['port']);

// Configurações do Swoole
$server->set([
    'worker_num' => $config['swoole']['worker_num'],
    'max_connection' => $config['swoole']['max_connection'] ?? 10000,
    'open_http_protocol' => false,  // Somente WebSocket
]);

// Inicializar managers
$roomManager = new RoomManager($config);
$messageHandler = new MessageHandler($roomManager, $server);

// Storage de user sessions (fd -> userData)
$server->user_sessions = [];

// Log helper
function log_msg($msg) {
    $ts = date('Y-m-d H:i:s');
    echo "[$ts] $msg\n";
}

// Send response para um client
function send_to_client($server, $fd, $action, $payload = []) {
    if ($server->isEstablished($fd)) {
        $message = json_encode([
            'action' => $action,
            'payload' => $payload,
            'timestamp' => microtime(true)
        ]);
        $server->push($fd, $message);
    }
}

// Broadcast para todos exceto remetente
function broadcast_to_room($server, $roomId, $action, $payload = [], $excludeFd = null) {
    global $roomManager;
    $room = $roomManager->getRoom($roomId);
    
    if (!$room) {
        return;
    }

    // Obter todos os FDs da sala via user_sessions
    foreach ($server->user_sessions as $fd => $sessionData) {
        if ($sessionData['roomId'] === $roomId && $fd !== $excludeFd) {
            send_to_client($server, $fd, $action, $payload);
        }
    }
}

// Event: Start
$server->on('Start', function (Swoole\WebSocket\Server $server) use ($config) {
    log_msg('🚀 WebSocket server started');
    log_msg('  Host: ' . $config['swoole']['host']);
    log_msg('  Port: ' . $config['swoole']['port']);
    log_msg('  Workers: ' . $config['swoole']['worker_num']);
});

// Event: Open (nova conexão)
$server->on('Open', function (Swoole\WebSocket\Server $server, Swoole\Http\Request $request) {
    $fd = $request->fd;
    log_msg("✅ Client connected: fd=$fd");
});

// Event: Message (mensagem recebida)
$server->on('Message', function (Swoole\WebSocket\Server $server, Swoole\WebSocket\Frame $frame) use ($messageHandler, $roomManager, $config) {
    $fd = $frame->fd;
    $data = $frame->data;

    $messageHandler->handle($fd, $data);
    return;

    try {
        $message = json_decode($data, true);
        
        if (!is_array($message)) {
            log_msg("⚠️  Invalid JSON from $fd");
            send_to_client($server, $fd, 'ERROR', ['message' => 'Invalid JSON']);
            return;
        }

        $action = $message['action'] ?? null;
        $payload = $message['payload'] ?? [];

        log_msg("📨 Message from $fd: $action");

        // Processar ação
        $result = handle_action($server, $fd, $action, $payload, $roomManager);

        if (!$result['success']) {
            send_to_client($server, $fd, 'ERROR', $result);
        }

    } catch (Exception $e) {
        log_msg("❌ Exception: " . $e->getMessage());
        send_to_client($server, $fd, 'ERROR', ['message' => $e->getMessage()]);
    }
});

// Event: Close (desconexão)
$server->on('Close', function (Swoole\WebSocket\Server $server, $fd) use ($roomManager, $config) {
    log_msg("🔌 Client disconnected: fd=$fd");

    if (isset($server->user_data[$fd])) {
        $sessionData = $server->user_data[$fd];
        $roomId = $sessionData['roomId'];
        $sessionId = $sessionData['sessionId'];

        $roomManager->leaveRoom($roomId, $sessionId);

        $room = $roomManager->getRoom($roomId);
        if ($room) {
            foreach ($room->users as $user) {
                if ($user->fd !== $fd && $server->isEstablished($user->fd)) {
                    $server->push($user->fd, json_encode([
                        'type' => 'user:left',
                        'payload' => ['sessionId' => $sessionId],
                        'timestamp' => time() * 1000,
                    ]));
                }
            }
        }

        unset($server->user_data[$fd]);
        return;
    }
    
    // Remover user da sala
    if (isset($server->user_sessions[$fd])) {
        $sessionData = $server->user_sessions[$fd];
        $roomId = $sessionData['roomId'];
        $sessionId = $sessionData['sessionId'];

        // Remover user
        $room = $roomManager->getRoom($roomId);
        if ($room) {
            $room->removeUser($sessionId);

            // Notificar outros clients
            broadcast_to_room(
                $server,
                $roomId,
                'USER_LEFT',
                [
                    'sessionId' => $sessionId,
                    'userCount' => count($room->getUsers())
                ],
                $fd
            );

            // Se sala vazia, remover
            if (count($room->getUsers()) === 0) {
                $roomManager->removeRoom($roomId);
                log_msg("🗑️  Room $roomId deleted (empty)");
            }
        }

        unset($server->user_sessions[$fd]);
    }
});

// Handler de ações
function handle_action($server, $fd, $action, $payload, $roomManager) {
    global $config;

    // Ações que não requerem room (ROOM_CREATE, ROOM_JOIN)
    if ($action === 'ROOM_CREATE') {
        $roomId = $payload['roomId'] ?? null;
        $sessionId = $payload['sessionId'] ?? null;
        $userName = $payload['userName'] ?? 'Anonymous';

        if (!$roomId || !$sessionId) {
            return ['success' => false, 'message' => 'Missing roomId or sessionId'];
        }

        // Criar room
        try {
            $room = $roomManager->createRoom($roomId, $sessionId, $userName);
            
            // Registrar session
            $server->user_sessions[$fd] = [
                'roomId' => $roomId,
                'sessionId' => $sessionId,
                'userName' => $userName
            ];

            // Enviar ROOM_STATE para cliente
            send_to_client($server, $fd, 'ROOM_STATE', $room->getState());
            
            log_msg("✨ Room created: $roomId by $sessionId");
            return ['success' => true];

        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    if ($action === 'ROOM_JOIN') {
        $roomId = $payload['roomId'] ?? null;
        $sessionId = $payload['sessionId'] ?? null;
        $userName = $payload['userName'] ?? 'Anonymous';

        if (!$roomId || !$sessionId) {
            return ['success' => false, 'message' => 'Missing roomId or sessionId'];
        }

        try {
            $room = $roomManager->getRoom($roomId);
            if (!$room) {
                return ['success' => false, 'message' => 'Room not found'];
            }

            // Criar user e adicionar
            $user = new User($sessionId, $userName);
            $user->setFileDescriptor($fd);
            $room->addUser($user);

            // Registrar session
            $server->user_sessions[$fd] = [
                'roomId' => $roomId,
                'sessionId' => $sessionId,
                'userName' => $userName
            ];

            // Enviar ROOM_STATE para novo cliente
            send_to_client($server, $fd, 'ROOM_STATE', $room->getState());

            // Broadcast USER_JOINED
            broadcast_to_room(
                $server,
                $roomId,
                'USER_JOINED',
                [
                    'sessionId' => $sessionId,
                    'userName' => $userName,
                    'userCount' => count($room->getUsers())
                ],
                $fd
            );

            log_msg("👤 User joined: $sessionId -> $roomId");
            return ['success' => true];

        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // Outras ações requerem room válida
    if (!isset($server->user_sessions[$fd])) {
        return ['success' => false, 'message' => 'Not in any room. Join a room first.'];
    }

    $sessionData = $server->user_sessions[$fd];
    $roomId = $sessionData['roomId'];
    $sessionId = $sessionData['sessionId'];

    $room = $roomManager->getRoom($roomId);
    if (!$room) {
        return ['success' => false, 'message' => 'Room not found'];
    }

    // Validar permissão
    if (!validate_permission($room, $sessionId, $action, $payload)) {
        send_to_client($server, $fd, 'FORBIDDEN', ['action' => $action]);
        return ['success' => false];
    }

    // Aplicar ação
    try {
        if ($action === 'ROOM_LEAVE') {
            // Desconectar cliente
            $server->close($fd);
            return ['success' => true];
        }

        if ($action === 'COLUMN_CREATE') {
            $title = $payload['title'] ?? 'Untitled';
            $columnId = $room->createColumn($title);
            
            broadcast_to_room(
                $server,
                $roomId,
                'ROOM_SYNC',
                ['type' => 'COLUMN_CREATED', 'column' => compact('columnId', 'title')]
            );

            return ['success' => true];
        }

        if ($action === 'COLUMN_RENAME') {
            $columnId = $payload['columnId'] ?? null;
            $newTitle = $payload['newTitle'] ?? '';
            
            if (!$columnId) {
                return ['success' => false, 'message' => 'Missing columnId'];
            }

            $room->renameColumn($columnId, $newTitle);

            broadcast_to_room(
                $server,
                $roomId,
                'ROOM_SYNC',
                ['type' => 'COLUMN_RENAMED', 'columnId' => $columnId, 'newTitle' => $newTitle]
            );

            return ['success' => true];
        }

        if ($action === 'COLUMN_DELETE') {
            $columnId = $payload['columnId'] ?? null;
            
            if (!$columnId) {
                return ['success' => false, 'message' => 'Missing columnId'];
            }

            $room->deleteColumn($columnId);

            broadcast_to_room(
                $server,
                $roomId,
                'ROOM_SYNC',
                ['type' => 'COLUMN_DELETED', 'columnId' => $columnId]
            );

            return ['success' => true];
        }

        if ($action === 'CARD_CREATE') {
            $columnId = $payload['columnId'] ?? null;
            $text = $payload['text'] ?? '';
            
            if (!$columnId) {
                return ['success' => false, 'message' => 'Missing columnId'];
            }

            $cardId = $room->createCard($columnId, $sessionId, $text);

            broadcast_to_room(
                $server,
                $roomId,
                'ROOM_SYNC',
                ['type' => 'CARD_CREATED', 'columnId' => $columnId, 'card' => ['id' => $cardId, 'text' => $text, 'createdBy' => $sessionId]]
            );

            return ['success' => true];
        }

        if ($action === 'CARD_UPDATE') {
            $cardId = $payload['cardId'] ?? null;
            $newText = $payload['newText'] ?? '';
            
            if (!$cardId) {
                return ['success' => false, 'message' => 'Missing cardId'];
            }

            $room->updateCard($cardId, $newText);

            broadcast_to_room(
                $server,
                $roomId,
                'ROOM_SYNC',
                ['type' => 'CARD_UPDATED', 'cardId' => $cardId, 'newText' => $newText]
            );

            return ['success' => true];
        }

        if ($action === 'CARD_DELETE') {
            $cardId = $payload['cardId'] ?? null;
            
            if (!$cardId) {
                return ['success' => false, 'message' => 'Missing cardId'];
            }

            $room->deleteCard($cardId);

            broadcast_to_room(
                $server,
                $roomId,
                'ROOM_SYNC',
                ['type' => 'CARD_DELETED', 'cardId' => $cardId]
            );

            return ['success' => true];
        }

        if ($action === 'VOTE_SET') {
            $columnId = $payload['columnId'] ?? null;
            $cardId = $payload['cardId'] ?? null;
            $voteType = $payload['voteType'] ?? 'like';  // like, dislike
            
            if (!$columnId || !$cardId) {
                return ['success' => false, 'message' => 'Missing columnId or cardId'];
            }

            $room->setVote($sessionId, $columnId, $cardId, $voteType);

            broadcast_to_room(
                $server,
                $roomId,
                'ROOM_SYNC',
                ['type' => 'VOTE_SET', 'sessionId' => $sessionId, 'columnId' => $columnId, 'cardId' => $cardId, 'voteType' => $voteType]
            );

            return ['success' => true];
        }

        if ($action === 'REVEAL_CARDS') {
            $room->revealCards();

            broadcast_to_room(
                $server,
                $roomId,
                'ROOM_SYNC',
                ['type' => 'CARDS_REVEALED', 'revealedAt' => $room->getRevealedAt()]
            );

            return ['success' => true];
        }

        return ['success' => false, 'message' => "Unknown action: $action"];

    } catch (Exception $e) {
        log_msg("❌ Action error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Validar permissão
function validate_permission($room, $sessionId, $action, $payload) {
    $isOwner = ($room->getOwnerId() === $sessionId);

    switch ($action) {
        case 'COLUMN_CREATE':
        case 'COLUMN_RENAME':
        case 'COLUMN_DELETE':
        case 'REVEAL_CARDS':
            return $isOwner;

        case 'CARD_CREATE':
        case 'CARD_UPDATE':
        case 'CARD_DELETE':
            // Se editando, validar que é owner do card
            if (in_array($action, ['CARD_UPDATE', 'CARD_DELETE'])) {
                $cardId = $payload['cardId'] ?? null;
                if ($cardId && isset($room->getCards()[$cardId])) {
                    $card = $room->getCards()[$cardId];
                    return $card['createdBy'] === $sessionId;
                }
                return false;
            }
            return true;

        case 'VOTE_SET':
            $columnId = $payload['columnId'] ?? null;
            $remaining = $room->getRemainingVotes($sessionId, $columnId);
            return $remaining > 0;

        default:
            return true;
    }
}

// Start server
log_msg('🔧 Starting CleitonRetro WebSocket Server...');
$server->start();
