// Geração de IDs e identidades

export function generateSessionId() {
  return `session-${Date.now()}-${Math.random().toString(36).substring(2, 9)}`
}

export function generateRoomId() {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'
  let result = ''
  for (let i = 0; i < 6; i++) {
    result += chars.charAt(Math.floor(Math.random() * chars.length))
  }
  return result
}

export function generateCardId() {
  return `card-${Date.now()}-${Math.random().toString(36).substring(2, 9)}`
}

export function generateColumnId() {
  return `col-${Date.now()}-${Math.random().toString(36).substring(2, 9)}`
}
