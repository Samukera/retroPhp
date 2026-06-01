export default function UserPresence({ users, userCount }) {
  return (
    <div className="user-presence">
      <span className="user-count">👥 {userCount} {userCount === 1 ? 'player' : 'players'} na sala</span>
      <div className="user-list">
        {users?.map((user) => (
          <div key={user.sessionId} className="user-badge">
            {user.name}
          </div>
        ))}
      </div>
    </div>
  )
}
