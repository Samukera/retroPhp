import { useContext } from 'react'
import { RoomContext } from '../context/RoomContext'
import { EVENTS } from '../utils/events'
import { generateCardId } from '../utils/id'
import Card from './Card'

export default function Column({ column, revealed, onRename, onDelete }) {
  const { isRoomOwner, sessionId, sendAction } = useContext(RoomContext)

  const handleAddCard = () => {
    sendAction(EVENTS.CARD_CREATE, {
      columnId: column.id,
      text: '',
    })
  }

  return (
    <article className={`column ${revealed ? 'revealed' : 'hidden'}`}>
      <div className="column-header">
        <h2 className="column-title">{column.title}</h2>
        <div className="column-controls">
          {isRoomOwner && (
            <>
              <button
                className="icon-btn rename-btn"
                onClick={onRename}
                title="Renomear"
              >
                ✎
              </button>
              <button
                className="icon-btn delete-btn"
                onClick={onDelete}
                title="Remover"
              >
                🗑
              </button>
            </>
          )}
          <button
            className="add-btn"
            onClick={handleAddCard}
            title="Adicionar card"
          >
            +
          </button>
        </div>
      </div>

      <div className="cards">
        {column.cards?.map((card) => (
          <Card
            key={card.id}
            card={card}
            columnId={column.id}
            revealed={revealed}
            isOwner={card.createdBy === sessionId}
          />
        ))}
      </div>
    </article>
  )
}
