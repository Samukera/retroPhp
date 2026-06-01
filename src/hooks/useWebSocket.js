import { useContext, useEffect, useRef } from 'react'
import { RoomContext } from '../context/RoomContext'
import { EVENTS } from '../utils/events'
import { DEFAULTS } from '../utils/constants'

export function useWebSocket(wsUrl) {
  const { socket, connect, disconnect } = useContext(RoomContext)
  const heartbeatRef = useRef(null)

  useEffect(() => {
    if (!wsUrl) return

    // Conectar
    connect(wsUrl)

    // Heartbeat
    const startHeartbeat = () => {
      if (heartbeatRef.current) clearInterval(heartbeatRef.current)
      heartbeatRef.current = setInterval(() => {
        if (socket?.readyState === WebSocket.OPEN) {
          socket.send(JSON.stringify({ type: EVENTS.PING, payload: {} }))
        }
      }, DEFAULTS.HEARTBEAT_INTERVAL)
    }

    if (socket?.readyState === WebSocket.OPEN) {
      startHeartbeat()
    }

    return () => {
      if (heartbeatRef.current) clearInterval(heartbeatRef.current)
      // N desconecter aqui; deixar persistente
    }
  }, [wsUrl, socket, connect, disconnect])

  return socket
}
