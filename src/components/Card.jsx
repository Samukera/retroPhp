import { useContext, useState } from 'react'
import { RoomContext } from '../context/RoomContext'
import { EVENTS } from '../utils/events'

export default function Card({ card, columnId, revealed, isOwner }) {
  const { sessionId, sendAction, canVote, getRemainingVotes, roomState } = useContext(RoomContext)
  const [editing, setEditing] = useState(!card.text)
  const [text, setText] = useState(card.text)

  const userVote = roomState?.votes?.[sessionId]?.[columnId]?.voteMap?.[card.id]
  const remainingVotes = getRemainingVotes(columnId)

  const handleSave = () => {
    if (!text.trim()) return

    if (editing) {
      sendAction(EVENTS.CARD_UPDATE, {
        cardId: card.id,
        text: text.trim(),
      })
    }
    setEditing(false)
  }

  const handleDelete = () => {
    if (confirm('Remover card?')) {
      sendAction(EVENTS.CARD_DELETE, { cardId: card.id })
    }
  }

  const handleVote = (voteType) => {
    if (!canVote(columnId)) {
      alert(`Você atingiu o limite de votos nesta coluna (${getRemainingVotes(columnId) + 1} votos)`)
      return
    }

    const newVote = userVote === voteType ? null : voteType
    sendAction(EVENTS.VOTE_SET, {
      columnId,
      cardId: card.id,
      vote: newVote,
    })
  }

  return (
    <div className={`card ${editing ? 'editing' : ''}`}>
      <div className="card-top">
        {isOwner && (
          <button
            className="icon-btn delete-btn"
            onClick={handleDelete}
            title="Remover card"
          >
            ✕
          </button>
        )}
      </div>

      {editing ? (
        <>
          <textarea
            value={text}
            onChange={(e) => setText(e.target.value)}
            placeholder="Escreva aqui..."
            autoFocus
            className="card-textarea"
          />
          <button className="save-btn" onClick={handleSave}>
            Salvar
          </button>
        </>
      ) : (
        <>
          <p className={`card-text ${revealed ? '' : 'blurred'}`}>
            {card.text || '(vazio)'}
          </p>
          <div className="card-footer">
            <div className="card-actions">
              <button
                className={`reaction-btn ${userVote === 'like' ? 'active' : ''}`}
                onClick={() => handleVote('like')}
                disabled={!canVote(columnId) && userVote !== 'like'}
                title={`Gostei (${remainingVotes} votos restantes)`}
              >
                👍
              </button>
              <button
                className={`reaction-btn ${userVote === 'dislike' ? 'active' : ''}`}
                onClick={() => handleVote('dislike')}
                disabled={!canVote(columnId) && userVote !== 'dislike'}
                title={`Não gostei (${remainingVotes} votos restantes)`}
              >
                👎
              </button>
            </div>
            {isOwner && (
              <button
                className="icon-btn edit-btn"
                onClick={() => setEditing(true)}
                title="Editar card"
              >
                ✏
              </button>
            )}
          </div>
        </>
      )}
    </div>
  )
}
