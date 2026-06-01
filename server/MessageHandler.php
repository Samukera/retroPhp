<?php

// MessageHandler.php - Processa mensagens do WebSocket

class MessageHandler {
    private $roomManager;
    private $server;

    public function __construct($roomManager, $server) {
        $this->roomManager = $roomManager;
        $this->server = $server;
    }

    public function handle($fd, $data) {
        try {
            $message = json_decode($data, true);
            if (!$message) {
                $this->sendError($fd, 'Invalid JSON');
                return;
            }

            $type = $message['type'] ?? null;
            $payload = $message['payload'] ?? [];
            $messageId = $message['id'] ?? null;

            switch ($type) {
                case 'room:create':
                    $this->handleRoomCreate($fd, $payload);
                    break;

                case 'room:join':
                    $this->handleRoomJoin($fd, $payload);
                    break;

                case 'room:leave':
                    $this->handleRoomLeave($fd);
                    break;

                case 'ping':
                    $this->sendMessage($fd, 'pong', []);
                    break;

                // Actions que precisam de room
                default:
                    $this->handleRoomAction($fd, $type, $payload);
                    break;
            }
        } catch (Exception $e) {
            $this->sendError($fd, $e->getMessage());
        }
    }

    private function handleRoomCreate($fd, $payload) {
        $roomName = $payload['roomName'] ?? 'Retro';
        $userName = $payload['userName'] ?? 'Usuário';
        $sessionId = $payload['sessionId'] ?? null;
        
        if (!$sessionId) {
            $this->sendError($fd, 'sessionId required');
            return;
        }

        $roomId = $payload['roomId'] ?? strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $result = $this->roomManager->createRoom($roomId, $sessionId, $userName, $roomName);
        if (isset($result['error'])) {
            $this->sendError($fd, $result['error']);
            return;
        }

        $room = $result['room'];
        $room->getUser($sessionId)->fd = $fd;

        // Track fd -> sessionId/roomId
        $this->server->user_data = $this->server->user_data ?? [];
        $this->server->user_data[$fd] = [
            'sessionId' => $sessionId,
            'roomId' => $roomId,
        ];

        // Enviar estado da sala
        $this->sendMessage($fd, 'room:state', $room->toArray());

        // Broadcast: user joined
        $this->broadcastToRoom($roomId, 'user:joined', ['user' => $room->getUser($sessionId)->toArray()], $fd);
    }

    private function handleRoomJoin($fd, $payload) {
        $roomId = $payload['roomId'] ?? null;
        $userName = $payload['userName'] ?? 'Usuário';
        $sessionId = $payload['sessionId'] ?? null;

        if (!$sessionId || !$roomId) {
            $this->sendError($fd, 'sessionId and roomId required');
            return;
        }

        $result = $this->roomManager->joinRoom($roomId, $sessionId, $userName, $fd);
        if (isset($result['error'])) {
            $this->sendError($fd, $result['error']);
            return;
        }

        $room = $result['room'];
        $isNew = $result['isNew'] ?? false;

        // Track fd
        $this->server->user_data = $this->server->user_data ?? [];
        $this->server->user_data[$fd] = [
            'sessionId' => $sessionId,
            'roomId' => $roomId,
        ];

        // Enviar estado da sala
        $this->sendMessage($fd, 'room:state', $room->toArray());

        // Broadcast: user joined (se novo)
        if ($isNew) {
            $this->broadcastToRoom($roomId, 'user:joined', ['user' => $room->getUser($sessionId)->toArray()], $fd);
            $this->broadcastToRoom($roomId, 'room:sync', $room->toArray());
        }
    }

    private function handleRoomLeave($fd) {
        $userData = $this->server->user_data[$fd] ?? null;
        if (!$userData) return;

        $sessionId = $userData['sessionId'];
        $roomId = $userData['roomId'];

        $this->roomManager->leaveRoom($roomId, $sessionId);

        $room = $this->roomManager->getRoom($roomId);
        if ($room) {
            // Broadcast: user left
            $this->broadcastToRoom($roomId, 'user:left', ['sessionId' => $sessionId]);
        }

        unset($this->server->user_data[$fd]);
    }

    private function handleRoomAction($fd, $type, $payload) {
        $userData = $this->server->user_data[$fd] ?? null;
        if (!$userData) {
            $this->sendError($fd, 'Not in a room');
            return;
        }

        $sessionId = $userData['sessionId'];
        $roomId = $userData['roomId'];

        $result = $this->roomManager->handleAction($roomId, $sessionId, [
            'type' => $type,
            'payload' => $payload,
        ]);

        if (isset($result['error'])) {
            $this->sendError($fd, $result['error']);
            return;
        }

        $room = $this->roomManager->getRoom($roomId);
        if (!$room) return;

        // Broadcast: room sync com estado completo
        $this->broadcastToRoom($roomId, 'room:sync', $room->toArray());
    }

    private function sendMessage($fd, $type, $data) {
        if (!$this->server->isEstablished($fd)) {
            return;
        }

        $message = json_encode([
            'type' => $type,
            'payload' => $data,
            'timestamp' => time() * 1000,
        ]);
        $this->server->push($fd, $message);
    }

    private function sendError($fd, $message) {
        $this->sendMessage($fd, 'error', ['message' => $message]);
    }

    private function broadcastToRoom($roomId, $type, $data, $excludeFd = null) {
        $room = $this->roomManager->getRoom($roomId);
        if (!$room) return;

        foreach ($room->users as $user) {
            if ($excludeFd && $user->fd === $excludeFd) continue;
            $this->sendMessage($user->fd, $type, $data);
        }
    }
}
