import { useContext, useState } from 'react'
import { RoomContext } from '../context/RoomContext'
import { EVENTS } from '../utils/events'
import { generateColumnId } from '../utils/id'
import Column from './Column'
import Modal from './Modal'

export default function Board({ room }) {
  const { isRoomOwner, sendAction } = useContext(RoomContext)
  const [modalState, setModalState] = useState(null)

  if (!room?.columns) return <div>Carregando board...</div>

  const handleAddColumn = () => {
    if (!isRoomOwner) {
      alert('Apenas o dono pode adicionar colunas')
      return
    }

    setModalState({
      type: 'text',
      title: 'Nova coluna',
      message: 'Digite o nome da coluna:',
      defaultValue: 'Nova coluna',
      onResolve: (title) => {
        if (title) {
          sendAction(EVENTS.COLUMN_CREATE, { title })
        }
        setModalState(null)
      },
    })
  }

  const handleRenameColumn = (columnId) => {
    const column = room.columns.find(c => c.id === columnId)
    if (!column) return

    setModalState({
      type: 'text',
      title: 'Renomear coluna',
      message: 'Digite o novo nome:',
      defaultValue: column.title,
      onResolve: (title) => {
        if (title) {
          sendAction(EVENTS.COLUMN_RENAME, { columnId, title })
        }
        setModalState(null)
      },
    })
  }

  const handleDeleteColumn = (columnId) => {
    const column = room.columns.find(c => c.id === columnId)
    if (!column) return

    setModalState({
      type: 'confirm',
      title: 'Remover coluna',
      message: `Remover coluna "${column.title}"?`,
      onResolve: (ok) => {
        if (ok) {
          sendAction(EVENTS.COLUMN_DELETE, { columnId })
        }
        setModalState(null)
      },
    })
  }

  return (
    <section className="board">
      {room.columns.map((column) => (
        <Column
          key={column.id}
          column={column}
          revealed={!!room.revealedAt}
          onRename={() => handleRenameColumn(column.id)}
          onDelete={() => handleDeleteColumn(column.id)}
        />
      ))}

      {isRoomOwner && (
        <button className="add-column-btn" onClick={handleAddColumn}>
          + Adicionar coluna
        </button>
      )}

      {modalState && (
        <Modal
          {...modalState}
          onClose={() => setModalState(null)}
        />
      )}
    </section>
  )
}
