import { useContext, useEffect } from 'react'
import { RoomContext } from '../context/RoomContext'
import { EVENTS } from '../utils/events'

export function useRoom(roomId, userName, wsUrl) {
  const { connect, disconnect, sendAction, roomState } = useContext(RoomContext)

  useEffect(() => {
    if (!roomId || !userName || !wsUrl) return

    // Conectar ao WebSocket
    connect(wsUrl)

    // Enviar pedido de entrada na sala
    sendAction(EVENTS.ROOM_JOIN, {
      roomId,
      userName,
    })

    return () => {
      // Ao desmontar, desconectar
      // (Na prática, talvez queira enviar ROOM_LEAVE antes)
      // disconnect()
    }
  }, [roomId, userName, wsUrl, connect, sendAction])

  return roomState
}
