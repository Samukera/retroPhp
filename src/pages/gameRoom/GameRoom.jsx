import { useContext, useEffect } from 'react'
import { useParams } from 'react-router-dom'
import { RoomContext } from '../../context/RoomContext'
import { WS_URL } from '../../utils/constants'
import { EVENTS } from '../../utils/events'
import { getUserName } from '../../utils/storage'
import Board from '../../components/Board'
import RoomHeader from '../../components/RoomHeader'
import UserPresence from '../../components/UserPresence'
import './GameRoom.css'

export default function GameRoom() {
  const { roomId } = useParams()
  const { roomState, loading, error, connect, sendAction, sessionId } = useContext(RoomContext)

  useEffect(() => {
    if (!roomId || roomState?.roomId === roomId) return

    connect(WS_URL)
      .then(() => {
        sendAction(EVENTS.ROOM_JOIN, {
          roomId,
          sessionId,
          userName: getUserName() || 'Usuário',
        })
      })
      .catch(() => {})
  }, [connect, roomId, roomState?.roomId, sendAction, sessionId])

  if (!roomId) {
    return <div className="error-screen">Sala não encontrada</div>
  }

  if (loading) {
    return <div className="loading-screen">Entrando na sala...</div>
  }

  if (error) {
    return <div className="error-screen">{error}</div>
  }

  if (!roomState) {
    return <div className="loading-screen">Carregando sala...</div>
  }

  return (
    <div className="game-room-page">
      <RoomHeader room={roomState} roomId={roomId} />
      <UserPresence users={roomState.users} userCount={roomState.users?.length || 0} />
      <Board room={roomState} />
    </div>
  )
}
