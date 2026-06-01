<?php

// Room.php - Gerencia uma sala e seu estado

class Room {
    public $roomId;
    public $roomOwner;     // sessionId do dono
    public $createdAt;
    public $revealedAt;    // null ou timestamp quando foi revelado
    public $votesPerColumn;
    
    public $users = [];     // sessionId => User object
    public $columns = [];   // id => [ 'id', 'title', 'cards' => [...] ]
    public $votes = [];     // sessionId => [ columnId => [ likes, dislikes, voteMap ] ]

    public function __construct($roomId, $roomOwner, $votesPerColumn = 3) {
        $this->roomId = $roomId;
        $this->roomOwner = $roomOwner;
        $this->createdAt = time();
        $this->revealedAt = null;
        $this->votesPerColumn = $votesPerColumn;

        // Criar colunas padrão
        $this->columns = [
            [
                'id' => 'col-good',
                'title' => 'O que foi bom?',
                'createdAt' => time(),
                'cards' => [],
            ],
            [
                'id' => 'col-improve',
                'title' => 'O que podemos melhorar?',
                'createdAt' => time(),
                'cards' => [],
            ],
            [
                'id' => 'col-actions',
                'title' => 'Ações',
                'createdAt' => time(),
                'cards' => [],
            ],
        ];
    }

    public function addUser($user) {
        $this->users[$user->sessionId] = $user;
    }

    public function removeUser($sessionId) {
        unset($this->users[$sessionId]);
        unset($this->votes[$sessionId]);
    }

    public function getUser($sessionId) {
        return $this->users[$sessionId] ?? null;
    }

    public function isEmpty() {
        return count($this->users) === 0;
    }

    // Cards
    public function createCard($columnId, $sessionId, $text) {
        foreach ($this->columns as &$col) {
            if ($col['id'] === $columnId) {
                $card = [
                    'id' => 'card-' . time() . '-' . bin2hex(random_bytes(4)),
                    'createdBy' => $sessionId,
                    'text' => $text,
                    'createdAt' => time(),
                ];
                $col['cards'][] = $card;
                return $card;
            }
        }
        return null;
    }

    public function updateCard($cardId, $text) {
        foreach ($this->columns as &$col) {
            foreach ($col['cards'] as &$card) {
                if ($card['id'] === $cardId) {
                    $card['text'] = $text;
                    return $card;
                }
            }
        }
        return null;
    }

    public function deleteCard($cardId) {
        foreach ($this->columns as &$col) {
            $col['cards'] = array_filter($col['cards'], fn($c) => $c['id'] !== $cardId);
            $col['cards'] = array_values($col['cards']); // re-index
        }

        // Limpar votos desse card
        foreach ($this->votes as &$userVotes) {
            foreach ($userVotes as &$colVotes) {
                unset($colVotes['voteMap'][$cardId]);
            }
        }
    }

    public function getCard($cardId) {
        foreach ($this->columns as $col) {
            foreach ($col['cards'] as $card) {
                if ($card['id'] === $cardId) return $card;
            }
        }
        return null;
    }

    // Colunas
    public function createColumn($title) {
        $col = [
            'id' => 'col-' . time() . '-' . bin2hex(random_bytes(4)),
            'title' => substr($title, 0, 100),
            'createdAt' => time(),
            'cards' => [],
        ];
        $this->columns[] = $col;
        return $col['id'];
    }

    public function updateColumn($columnId, $title) {
        foreach ($this->columns as &$col) {
            if ($col['id'] === $columnId) {
                $col['title'] = substr($title, 0, 100);
                return $col;
            }
        }
        return null;
    }

    public function renameColumn($columnId, $newTitle) {
        return $this->updateColumn($columnId, $newTitle);
    }

    public function deleteColumn($columnId) {
        $this->columns = array_filter($this->columns, fn($c) => $c['id'] !== $columnId);
        $this->columns = array_values($this->columns); // re-index

        // Limpar votos dessa coluna
        foreach ($this->votes as &$userVotes) {
            unset($userVotes[$columnId]);
        }
    }

    public function getColumn($columnId) {
        foreach ($this->columns as $col) {
            if ($col['id'] === $columnId) return $col;
        }
        return null;
    }

    // Votos
    public function setVote($sessionId, $columnId, $cardId, $voteType) {
        // Validar limite
        if (!isset($this->votes[$sessionId])) {
            $this->votes[$sessionId] = [];
        }
        if (!isset($this->votes[$sessionId][$columnId])) {
            $this->votes[$sessionId][$columnId] = [
                'likes' => 0,
                'dislikes' => 0,
                'voteMap' => [],
            ];
        }

        $col = &$this->votes[$sessionId][$columnId];
        $oldVote = $col['voteMap'][$cardId] ?? null;

        // Se é o mesmo voto, toggle off
        if ($oldVote === $voteType) {
            unset($col['voteMap'][$cardId]);
            if ($oldVote === 'like') $col['likes']--;
            if ($oldVote === 'dislike') $col['dislikes']--;
            return;
        }

        // Se tó removendo voto anterior
        if ($oldVote) {
            if ($oldVote === 'like') $col['likes']--;
            if ($oldVote === 'dislike') $col['dislikes']--;
        }

        // Se voto é null (remover), pronto
        if ($voteType === null) return;

        // Adicionar novo voto
        if ($voteType === 'like') $col['likes']++;
        if ($voteType === 'dislike') $col['dislikes']++;
        $col['voteMap'][$cardId] = $voteType;
    }

    public function getRemainingVotes($sessionId, $columnId) {
        $col = $this->votes[$sessionId][$columnId] ?? null;
        if (!$col) return $this->votesPerColumn;

        $used = $col['likes'] + $col['dislikes'];
        return max(0, $this->votesPerColumn - $used);
    }

    // State serialization
    public function toArray($withCards = true) {
        $columns = $this->columns;
        if (!$withCards) {
            $columns = array_map(fn($col) => [
                'id' => $col['id'],
                'title' => $col['title'],
                'createdAt' => $col['createdAt'],
                'cards' => [],  // Ocultar cards
            ], $columns);
        }

        return [
            'roomId' => $this->roomId,
            'roomOwner' => $this->roomOwner,
            'createdAt' => $this->createdAt,
            'revealedAt' => $this->revealedAt,
            'votesPerColumn' => $this->votesPerColumn,
            'columns' => $columns,
            'votes' => $this->votes,
            'users' => array_values(array_map(fn($u) => $u->toArray(), $this->users)),
        ];
    }

    // Helpers
    public function getState() {
        return $this->toArray();
    }

    public function getUsers() {
        return $this->users;
    }

    public function getCards() {
        $cards = [];
        foreach ($this->columns as $col) {
            foreach ($col['cards'] as $card) {
                $cards[$card['id']] = $card;
            }
        }
        return $cards;
    }

    public function getOwnerId() {
        return $this->roomOwner;
    }

    public function getRevealedAt() {
        return $this->revealedAt;
    }

    public function revealCards() {
        $this->revealedAt = time();
    }
}
