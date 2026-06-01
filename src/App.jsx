import { BrowserRouter as Router, Routes, Route, Navigate } from 'react-router-dom'
import { RoomProvider } from './context/RoomContext'
import CreateRoom from './pages/createRoom/CreateRoom'
import GameRoom from './pages/gameRoom/GameRoom'
import './App.css'

export default function App() {
  return (
    <RoomProvider>
      <Router>
        <Routes>
          <Route path="/" element={<CreateRoom />} />
          <Route path="/room/:roomId" element={<GameRoom />} />
          <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
      </Router>
    </RoomProvider>
  )
}
