import { useContext } from 'react'
import { RoomContext } from '../context/RoomContext'
import { EVENTS } from '../utils/events'

export default function RoomHeader({ room, roomId }) {
  const { isRoomOwner, canRevealCards, sendAction } = useContext(RoomContext)

  const handleReveal = () => {
    if (canRevealCards) {
      sendAction(EVENTS.BOARD_REVEAL, {})
    }
  }

  const copyRoomId = () => {
    navigator.clipboard.writeText(roomId)
    alert('Código copiado!')
  }

  return (
    <header className="room-header">
      <div className="room-header-left">
        <h1>🎯 Retro Kanban</h1>
        <div className="room-info">
          <span className="room-id">Sala: <strong>{roomId}</strong></span>
          <button className="copy-btn" onClick={copyRoomId} title="Copiar código">📋</button>
        </div>
      </div>

      <div className="room-header-right">
        {isRoomOwner && (
          <button 
            className="btn-reveal"
            onClick={handleReveal}
            title="Revelar todos os cards (apenas dono)"
          >
            {room.revealedAt ? '👁️ Ocultar' : '👁️ Revelar'}
          </button>
        )}
      </div>
    </header>
  )
}
