import { createContext, useState, useCallback, useRef } from 'react'
import { EVENTS, createMessage } from '../utils/events'
import { getOrCreateSessionId } from '../utils/storage'
import { DEFAULTS } from '../utils/constants'

export const RoomContext = createContext()

export function RoomProvider({ children }) {
  const [sessionId] = useState(() => getOrCreateSessionId())
  const [roomState, setRoomState] = useState(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState(null)
  const socketRef = useRef(null)

  // Computed permissions
  const isRoomOwner = roomState?.roomOwner === sessionId
  const userCount = roomState?.users?.length || 0
  const currentUser = roomState?.users?.find(u => u.sessionId === sessionId)

  // Permissões por ação
  const canEditColumns = isRoomOwner
  const canRevealCards = isRoomOwner

  const canVote = useCallback((columnId) => {
    if (!roomState) return false
    const votes = roomState.votes?.[sessionId]?.[columnId]
    const maxVotes = roomState.votesPerColumn || DEFAULTS.VOTES_PER_COLUMN
    const usedVotes = (votes?.likes || 0) + (votes?.dislikes || 0)
    return usedVotes < maxVotes
  }, [roomState, sessionId])

  const getRemainingVotes = useCallback((columnId) => {
    if (!roomState) return 0
    const votes = roomState.votes?.[sessionId]?.[columnId]
    const maxVotes = roomState.votesPerColumn || DEFAULTS.VOTES_PER_COLUMN
    const usedVotes = (votes?.likes || 0) + (votes?.dislikes || 0)
    return Math.max(0, maxVotes - usedVotes)
  }, [roomState, sessionId])

  const sendAction = useCallback((actionType, payload = {}) => {
    if (!socketRef.current || socketRef.current.readyState !== WebSocket.OPEN) {
      setError('Conectando ao servidor...')
      return
    }

    const message = createMessage(actionType, payload)
    try {
      socketRef.current.send(JSON.stringify(message))
    } catch (err) {
      console.error('Erro ao enviar ação:', err)
      setError('Erro ao comunicar com servidor')
    }
  }, [])

  const handleMessage = useCallback((event) => {
    try {
      const message = JSON.parse(event.data)
      
      switch (message.type) {
        case EVENTS.ROOM_STATE:
          // Estado inicial da sala
          setRoomState(message.payload)
          setLoading(false)
          setError(null)
          break

        case EVENTS.ROOM_SYNC:
          // Sincronização de ação
          setRoomState(message.payload)
          break

        case EVENTS.ERROR:
          setError(message.payload.message)
          break

        case EVENTS.FORBIDDEN:
          setError(message.payload.message)
          break

        case EVENTS.PONG:
          // Heartbeat resposta
          break

        default:
          console.warn('Evento desconhecido:', message.type)
      }
    } catch (err) {
      console.error('Erro ao processar mensagem:', err)
    }
  }, [])

  const connect = useCallback((wsUrl) => {
    if (socketRef.current?.readyState === WebSocket.OPEN) {
      return Promise.resolve(socketRef.current)
    }

    if (socketRef.current?.readyState === WebSocket.CONNECTING) {
      return new Promise((resolve, reject) => {
        socketRef.current.addEventListener('open', () => resolve(socketRef.current), { once: true })
        socketRef.current.addEventListener('error', reject, { once: true })
      })
    }

    try {
      const ws = new WebSocket(wsUrl)
      socketRef.current = ws
      
      const openPromise = new Promise((resolve, reject) => {
        ws.addEventListener('open', () => resolve(ws), { once: true })
        ws.addEventListener('error', reject, { once: true })
      })

      ws.onopen = () => {
        console.log('Conectado ao servidor WebSocket')
        socketRef.current = ws
      }

      ws.onmessage = handleMessage

      ws.onclose = () => {
        console.log('Desconectado do servidor')
        socketRef.current = null
      }

      ws.onerror = (err) => {
        console.error('Erro WebSocket:', err)
        setError('Erro na conexão')
      }
      return openPromise
    } catch (err) {
      console.error('Erro ao conectar:', err)
      setError('Falha ao conectar ao servidor')
      return Promise.reject(err)
    }
  }, [handleMessage])

  const disconnect = useCallback(() => {
    if (socketRef.current) {
      socketRef.current.close()
      socketRef.current = null
    }
  }, [])

  const value = {
    // Identificação
    sessionId,

    // Estado da sala
    roomState,
    userCount,
    currentUser,

    // Permissões (computed)
    isRoomOwner,
    canEditColumns,
    canRevealCards,
    canVote,
    getRemainingVotes,

    // WebSocket
    socket: socketRef.current,
    sendAction,
    connect,
    disconnect,

    // UI
    loading,
    error,
    setError,
  }

  return (
    <RoomContext.Provider value={value}>
      {children}
    </RoomContext.Provider>
  )
}
