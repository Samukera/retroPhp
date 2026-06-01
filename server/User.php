<?php

// User.php - Representa um usuário conectado a uma sala

class User {
    public $sessionId;
    public $name;
    public $fd;       // Swoole connection file descriptor
    public $joinedAt;
    public $lastHeartbeat;

    public function __construct($sessionId, $name, $fd = null) {
        $this->sessionId = $sessionId;
        $this->name = $name;
        $this->fd = $fd;
        $this->joinedAt = time();
        $this->lastHeartbeat = time();
    }

    public function setFileDescriptor($fd) {
        $this->fd = $fd;
        return $this;
    }

    public function toArray() {
        return [
            'sessionId' => $this->sessionId,
            'name' => $this->name,
            'joinedAt' => $this->joinedAt,
        ];
    }

    public function updateHeartbeat() {
        $this->lastHeartbeat = time();
    }

    public function isAlive($timeout = 300) {
        return (time() - $this->lastHeartbeat) < $timeout;
    }
}
