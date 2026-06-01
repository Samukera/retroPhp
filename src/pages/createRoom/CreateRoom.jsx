import { useState, useContext } from 'react'
import { useNavigate } from 'react-router-dom'
import { RoomContext } from '../../context/RoomContext'
import { EVENTS } from '../../utils/events'
import { WS_URL } from '../../utils/constants'
import { setLastRoom, setUserName } from '../../utils/storage'
import { generateRoomId } from '../../utils/id'
import './CreateRoom.css'

export default function CreateRoom() {
  const navigate = useNavigate()
  const { connect, sendAction, sessionId } = useContext(RoomContext)
  
  const [userName, setUserName] = useState('')
  const [joinRoomId, setJoinRoomId] = useState('')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')

  const handleCreateRoom = async (e) => {
    e.preventDefault()
    if (!userName.trim()) {
      setError('Digite um nome')
      return
    }

    setLoading(true)
    setError('')

    const roomId = generateRoomId()
    
    try {
      await connect(WS_URL)
      sendAction(EVENTS.ROOM_CREATE, {
        roomId,
        sessionId,
        roomName: `Retro - ${new Date().toLocaleDateString()}`,
        userName: userName.trim(),
      })
      
      setLastRoom(roomId)
      setUserName(userName.trim())
      navigate(`/room/${roomId}`)
      setLoading(false)
    } catch {
      setError('Falha ao conectar ao servidor')
      setLoading(false)
    }
  }

  const handleJoinRoom = async (e) => {
    e.preventDefault()
    if (!userName.trim()) {
      setError('Digite um nome')
      return
    }
    if (!joinRoomId.trim()) {
      setError('Digite o código da sala')
      return
    }

    setLoading(true)
    setError('')

    try {
      await connect(WS_URL)
      const normalizedRoomId = joinRoomId.trim().toUpperCase()
      sendAction(EVENTS.ROOM_JOIN, {
        roomId: normalizedRoomId,
        sessionId,
        userName: userName.trim(),
      })
      
      setLastRoom(normalizedRoomId)
      setUserName(userName.trim())
      navigate(`/room/${normalizedRoomId}`)
      setLoading(false)
    } catch {
      setError('Falha ao conectar ao servidor')
      setLoading(false)
    }
  }

  return (
    <div className="create-room-page">
      <div className="container">
        <header className="page-header">
          <h1>🎯 CleitonRetro</h1>
          <p>Retros colaborativas e anônimas</p>
        </header>

        <div className="forms-grid">
          {/* Criar sala */}
          <form className="form-section" onSubmit={handleCreateRoom}>
            <h2>Criar nova sala</h2>
            <div className="form-group">
              <label>Seu nome:</label>
              <input
                type="text"
                value={userName}
                onChange={(e) => setUserName(e.target.value)}
                placeholder="Ex: João"
                disabled={loading}
              />
            </div>
            <button type="submit" className="btn btn-primary" disabled={loading}>
              {loading ? 'Criando...' : '+ Criar sala'}
            </button>
          </form>

          {/* Entrar em sala */}
          <form className="form-section" onSubmit={handleJoinRoom}>
            <h2>Entrar em sala</h2>
            <div className="form-group">
              <label>Seu nome:</label>
              <input
                type="text"
                value={userName}
                onChange={(e) => setUserName(e.target.value)}
                placeholder="Ex: Maria"
                disabled={loading}
              />
            </div>
            <div className="form-group">
              <label>Código da sala:</label>
              <input
                type="text"
                value={joinRoomId}
                onChange={(e) => setJoinRoomId(e.target.value)}
                placeholder="Ex: ABC123"
                maxLength="6"
                disabled={loading}
              />
            </div>
            <button type="submit" className="btn btn-secondary" disabled={loading}>
              {loading ? 'Entrando...' : 'Entrar'}
            </button>
          </form>
        </div>

        {error && <div className="error-message">{error}</div>}
      </div>
    </div>
  )
}
