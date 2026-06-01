<?php

// Permissions.php - Validar permissões de ações

class Permissions {
    public static function canEditColumn($room, $sessionId) {
        return $room->roomOwner === $sessionId;
    }

    public static function canReveal($room, $sessionId) {
        return $room->roomOwner === $sessionId;
    }

    public static function canEditCard($room, $cardId, $sessionId) {
        $card = $room->getCard($cardId);
        if (!$card) return false;
        return $card['createdBy'] === $sessionId;
    }

    public static function canDeleteCard($room, $cardId, $sessionId) {
        return self::canEditCard($room, $cardId, $sessionId);
    }

    public static function canVote($room, $sessionId, $columnId) {
        $remaining = $room->getRemainingVotes($sessionId, $columnId);
        return $remaining > 0;
    }

    public static function canSetVoteConfig($room, $sessionId) {
        return $room->roomOwner === $sessionId;
    }
}
