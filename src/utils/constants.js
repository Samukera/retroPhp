// Constantes da aplicação

export const WS_URL = import.meta.env.VITE_WS_URL || 'ws://localhost:8081'
export const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:8081'

export const STORAGE_KEYS = {
  SESSION_ID: 'cleiton:sessionId',
  LAST_ROOM: 'cleiton:lastRoom',
  USER_NAME: 'cleiton:userName',
}

export const DEFAULTS = {
  VOTES_PER_COLUMN: 3,
  HEARTBEAT_INTERVAL: 30000,  // 30s
  RECONNECT_DELAY: 3000,      // 3s
  RECONNECT_MAX_ATTEMPTS: 10,
}

export const HTTP_STATUS = {
  FORBIDDEN: 403,
  NOT_FOUND: 404,
  CONFLICT: 409,
}
