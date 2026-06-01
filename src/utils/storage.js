// localStorage helpers

import { STORAGE_KEYS } from './constants'
import { generateSessionId } from './id'

export function getOrCreateSessionId() {
  const existing = localStorage.getItem(STORAGE_KEYS.SESSION_ID)
  if (existing) return existing
  
  const newId = generateSessionId()
  localStorage.setItem(STORAGE_KEYS.SESSION_ID, newId)
  return newId
}

export function getLastRoom() {
  return localStorage.getItem(STORAGE_KEYS.LAST_ROOM)
}

export function setLastRoom(roomId) {
  localStorage.setItem(STORAGE_KEYS.LAST_ROOM, roomId)
}

export function getUserName() {
  return localStorage.getItem(STORAGE_KEYS.USER_NAME)
}

export function setUserName(userName) {
  localStorage.setItem(STORAGE_KEYS.USER_NAME, userName)
}

export function clearSession() {
  localStorage.removeItem(STORAGE_KEYS.SESSION_ID)
  localStorage.removeItem(STORAGE_KEYS.LAST_ROOM)
  localStorage.removeItem(STORAGE_KEYS.USER_NAME)
}
