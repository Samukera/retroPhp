<?php

// RoomManager.php - Factory + Cache de salas

class RoomManager {
    private $rooms = [];           // roomId => Room
    private $userRooms = [];       // sessionId => roomId (para track de usuários)
    private $config;

    public function __construct($config) {
        $this->config = $config;
    }

    public function createRoom($roomId, $sessionId, $userName, $roomName = null) {
        if (isset($this->rooms[$roomId])) {
            throw new Exception('Room already exists');
        }

        $room = new Room($roomId, $sessionId, $this->config['defaults']['votes_per_column'] ?? 3);
        $user = new User($sessionId, $userName);

        $room->addUser($user);
        $this->rooms[$roomId] = $room;
        $this->userRooms[$sessionId] = $roomId;

        return ['room' => $room, 'isNew' => true];
    }

    public function joinRoom($roomId, $sessionId, $userName, $fd = null) {
        if (!isset($this->rooms[$roomId])) {
            return ['error' => 'Room not found'];
        }

        $room = $this->rooms[$roomId];

        // Se user já na sala, just return
        $existingUser = $room->getUser($sessionId);
        if ($existingUser) {
            $existingUser->fd = $fd;
            return ['room' => $room, 'isNew' => false];
        }

        // Adicionar novo user
        $user = new User($sessionId, $userName, $fd);
        $room->addUser($user);
        $this->userRooms[$sessionId] = $roomId;

        return ['room' => $room, 'isNew' => true];
        

    }
    public function removeRoom($roomId) {
            unset($this->rooms[$roomId]);
        }

    public function leaveRoom($roomId, $sessionId) {
        if (!isset($this->rooms[$roomId])) {
            return;
        }

        $room = $this->rooms[$roomId];
        $room->removeUser($sessionId);
        unset($this->userRooms[$sessionId]);

        // Mantém sala vazia em memória para permitir refresh/reconexão por código.
        // A expiração definitiva deve acontecer por cleanup baseado em tempo.
    }

    public function getRoom($roomId) {
        return $this->rooms[$roomId] ?? null;
    }

    public function getUserRoom($sessionId) {
        return $this->userRooms[$sessionId] ?? null;
    }

    public function getRoomUsers($roomId) {
        $room = $this->getRoom($roomId);
        return $room ? array_values($room->users) : [];
    }

    // Ações
    public function handleAction($roomId, $sessionId, $action) {
        $room = $this->getRoom($roomId);
        if (!$room) {
            return ['error' => 'Room not found'];
        }

        $user = $room->getUser($sessionId);
        if (!$user) {
            return ['error' => 'User not in room'];
        }

        // Dispatch por tipo de ação
        switch ($action['type']) {
            // Coluna (owner)
            case 'column:create':
                if (!Permissions::canEditColumn($room, $sessionId)) {
                    return ['error' => 'Forbidden', 'code' => 'NOT_OWNER'];
                }
                $col = $room->createColumn($action['payload']['title'] ?? 'Nova coluna');
                return ['ok' => true, 'data' => $col];

            case 'column:rename':
                if (!Permissions::canEditColumn($room, $sessionId)) {
                    return ['error' => 'Forbidden', 'code' => 'NOT_OWNER'];
                }
                $col = $room->updateColumn($action['payload']['columnId'], $action['payload']['title']);
                return ['ok' => true, 'data' => $col];

            case 'column:delete':
                if (!Permissions::canEditColumn($room, $sessionId)) {
                    return ['error' => 'Forbidden', 'code' => 'NOT_OWNER'];
                }
                $room->deleteColumn($action['payload']['columnId']);
                return ['ok' => true];

            case 'board:reveal':
                if (!Permissions::canReveal($room, $sessionId)) {
                    return ['error' => 'Forbidden', 'code' => 'NOT_OWNER'];
                }
                $room->revealedAt = time();
                return ['ok' => true];

            // Card (qualquer user, mas só seus)
            case 'card:create':
                $card = $room->createCard(
                    $action['payload']['columnId'],
                    $sessionId,
                    $action['payload']['text'] ?? ''
                );
                return ['ok' => true, 'data' => $card];

            case 'card:update':
                if (!Permissions::canEditCard($room, $action['payload']['cardId'], $sessionId)) {
                    return ['error' => 'Forbidden', 'code' => 'NOT_CARD_OWNER'];
                }
                $card = $room->updateCard($action['payload']['cardId'], $action['payload']['text']);
                return ['ok' => true, 'data' => $card];

            case 'card:delete':
                if (!Permissions::canDeleteCard($room, $action['payload']['cardId'], $sessionId)) {
                    return ['error' => 'Forbidden', 'code' => 'NOT_CARD_OWNER'];
                }
                $room->deleteCard($action['payload']['cardId']);
                return ['ok' => true];

            // Votos
            case 'vote:set':
                if (!Permissions::canVote($room, $sessionId, $action['payload']['columnId'])) {
                    // Verificar se é toggle off (mesmo voto)
                    $col = $room->votes[$sessionId][$action['payload']['columnId']] ?? null;
                    $oldVote = $col['voteMap'][$action['payload']['cardId']] ?? null;
                    $newVote = $action['payload']['vote'];

                    if ($oldVote !== $newVote) {
                        return ['error' => 'Vote limit exceeded', 'code' => 'QUOTA_EXCEEDED'];
                    }
                }
                $room->setVote(
                    $sessionId,
                    $action['payload']['columnId'],
                    $action['payload']['cardId'],
                    $action['payload']['vote']
                );
                return ['ok' => true];

            default:
                return ['error' => 'Unknown action'];
        }
    }

    public function cleanup() {
        // Limpar usuários inativos
        foreach ($this->rooms as $roomId => &$room) {
            $timeout = $this->config['user_idle_timeout'] ?? 300;
            foreach ($room->users as $sessionId => $user) {
                if (!$user->isAlive($timeout)) {
                    $this->leaveRoom($roomId, $sessionId);
                }
            }
        }
    }

    public function getRoomsCount() {
        return count($this->rooms);
    }

    public function getAllRooms() {
        return array_keys($this->rooms);
    }
}
