// Eventos WebSocket - Protocolo tipado

export const EVENTS = {
  // CLIENT → SERVER
  ROOM_CREATE: 'room:create',
  ROOM_JOIN: 'room:join',
  ROOM_LEAVE: 'room:leave',
  
  // Coluna (apenas dono)
  COLUMN_CREATE: 'column:create',
  COLUMN_RENAME: 'column:rename',
  COLUMN_DELETE: 'column:delete',
  BOARD_REVEAL: 'board:reveal',
  
  // Card (qualquer user, mas só seus)
  CARD_CREATE: 'card:create',
  CARD_UPDATE: 'card:update',
  CARD_DELETE: 'card:delete',
  
  // Votos
  VOTE_SET: 'vote:set',
  VOTE_CONFIG_SET: 'vote:config:set',
  
  // Heartbeat
  PING: 'ping',
  
  // SERVER → CLIENT
  ROOM_STATE: 'room:state',
  ROOM_SYNC: 'room:sync',
  USER_JOINED: 'user:joined',
  USER_LEFT: 'user:left',
  ERROR: 'error',
  FORBIDDEN: 'forbidden',
  PONG: 'pong',
}

export const createMessage = (type, payload = {}) => ({
  type,
  payload,
  timestamp: Date.now(),
  id: `msg-${Date.now()}-${Math.random().toString(36).substring(2, 9)}`,
})
