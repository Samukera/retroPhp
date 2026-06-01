import { useContext } from 'react'
import { RoomContext } from '../context/RoomContext'

export default function VoteCounter({ columnId }) {
  const { getRemainingVotes, roomState } = useContext(RoomContext)

  const remaining = getRemainingVotes(columnId)
  const max = roomState?.votesPerColumn || 3

  return (
    <div className="vote-counter">
      <span className="votes-remaining">
        {remaining}/{max} votos
      </span>
    </div>
  )
}
