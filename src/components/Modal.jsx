import { useState, useEffect } from 'react'

export default function Modal({
  type = 'text',
  title,
  message,
  defaultValue = '',
  onResolve,
  onClose,
}) {
  const [value, setValue] = useState(defaultValue)

  useEffect(() => {
    const handleKeyDown = (e) => {
      if (e.key === 'Enter') handleOk()
      if (e.key === 'Escape') handleCancel()
    }

    document.addEventListener('keydown', handleKeyDown)
    return () => document.removeEventListener('keydown', handleKeyDown)
  }, [value])

  const handleOk = () => {
    if (type === 'text' && !value.trim()) return
    onResolve?.(type === 'text' ? value.trim() : true)
    onClose?.()
  }

  const handleCancel = () => {
    onResolve?.(type === 'text' ? null : false)
    onClose?.()
  }

  return (
    <div className="modal-overlay" onClick={handleCancel}>
      <div className="modal" onClick={(e) => e.stopPropagation()}>
        <h3 className="modal-title">{title}</h3>
        <p className="modal-message">{message}</p>

        {type === 'text' && (
          <input
            className="modal-input"
            type="text"
            value={value}
            onChange={(e) => setValue(e.target.value)}
            placeholder="Digite aqui..."
            autoFocus
          />
        )}

        <div className="modal-actions">
          <button className="btn btn-cancel" onClick={handleCancel}>
            Cancelar
          </button>
          <button className="btn btn-ok" onClick={handleOk}>
            {type === 'text' ? 'OK' : 'Confirmar'}
          </button>
        </div>
      </div>
    </div>
  )
}
