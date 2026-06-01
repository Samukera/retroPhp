# CleitonRetro - Arquitetura do Sistema

**Última atualização:** 1 de junho de 2026  
**Status:** Em planejamento e implementação

---

## 📋 Regras de Negócio

### Cards
- ✅ **Anônimos**: Não mostra quem criou o card
- ✅ **Propriedade**: Cada usuário controla apenas seus próprios cards (evita concorrência)
- ✅ Operações permitidas: criar, editar, deletar (apenas owner)

### Usuários
- ✅ **Sem autenticação**: Apenas `sessionId` (UUID local, persistido em localStorage)
- ✅ **Nomeação**: Cada usuário tem um nome na sala
- ✅ **Contador**: Mostrar quantos players estão online na sala

### Votos
- ✅ **Limite**: 3 votos de like/dislike **por coluna** (configurável pelo dono)
- ✅ **Mutuamente exclusivos**: Like OU dislike, não ambos
- ✅ **Por card**: Um voto = like/dislike em um card específico

### Colunas
- ✅ **Controle**: Apenas o **dono da sala** pode adicionar/renomear/deletar colunas
- ✅ **Reveal**: Apenas o dono pode revelar os cards (blur global removido)

### Sala
- ✅ **Criação**: Primeiro usuário vira dono
- ✅ **Encerramento**: Quando todos saem, a sala é deletada da memória
- ✅ **Cache**: Em memória (sem banco de dados)
- ✅ **Duração**: Lifetime enquanto houver players conectados

---

## 🏗️ Arquitetura Frontend (React + Vite)

### Estrutura de Pastas

```
client-react/
├── public/
├── src/
│   ├── pages/
│   │   ├── createRoom/
│   │   │   ├── CreateRoom.jsx
│   │   │   └── CreateRoom.css
│   │   ├── gameRoom/
│   │   │   ├── GameRoom.jsx
│   │   │   └── GameRoom.css
│   │   └── NotFound.jsx
│   ├── components/          # UI components reutilizáveis
│   │   ├── Board.jsx
│   │   ├── Column.jsx
│   │   ├── Card.jsx
│   │   ├── Modal.jsx
│   │   ├── UserPresence.jsx  # Lista de players + status
│   │   ├── VoteCounter.jsx   # Mostrar votos restantes
│   │   └── RoomHeader.jsx
│   ├── hooks/              # Lógica reutilizável
│   │   ├── useWebSocket.js  # Reconexão, fallback, reconnect
│   │   ├── useRoom.js       # Sincronização de estado
│   │   └── usePermissions.js # Verificar permissões do user
│   ├── context/            # Estado global
│   │   ├── RoomContext.jsx  # Board, usuários, permissões, socket
│   │   └── NotificationContext.jsx
│   ├── services/           # Camada de API
│   │   └── api.js          # Chamadas para o servidor
│   ├── utils/
│   │   ├── storage.js      # localStorage helpers
│   │   ├── events.js       # Typed events/actions
│   │   ├── constants.js    # URLs, timeouts, defaults
│   │   └── id.js           # generateRoomId(), generateSessionId()
│   ├── App.jsx
│   ├── App.css
│   ├── index.css
│   └── main.jsx
├── index.html
├── package.json
├── vite.config.js
└── .env.example
```

### Context Structure

```javascript
// RoomContext.jsx
{
  // Session & identification
  sessionId: string,
  userName: string,
  
  // Room state
  roomId: string,
  roomOwner: string,
  userCount: number,
  users: Array<{sessionId, name, joinedAt}>,
  
  // Board state
  columns: Array<Column>,
  votes: {[sessionId]: {[columnId]: { likes, dislikes, voteMap }}},
  votesPerColumn: number,
  revealed: boolean,
  
  // Permissions (computed)
  isRoomOwner: boolean,
  canEditColumns: boolean,
  canRevealCards: boolean,
  canVote: (columnId) => boolean,
  
  // Socket & actions
  socket: WebSocket,
  sendAction: (actionType, payload) => void,
  
  // UI state
  loading: boolean,
  error: string | null,
}
```

---

## 🔧 Arquitetura Backend (PHP/Swoole)

### Estrutura de Pastas

```
server/
├── config.php          # Portas, timeouts, constantes
├── index.php           # Entry point, Swoole server setup
├── Room.php            # Classe: gerencia sala, board state, users
├── User.php            # Classe: usuário conectado (sessionId, name, fd)
├── MessageHandler.php  # Processa eventos do cliente
├── RoomManager.php     # Factory + cache de salas
├── Permissions.php     # Validações de permissão
├── VoteQuota.php       # Gerencia limite de votos/coluna/user
├── Cache.php           # Limpeza automática de salas vazias
└── events.json         # Schema de protocolo (documentação)
```

### Model: Board State

```javascript
{
  roomId: "room-abc123",
  roomOwner: "sessionId-xyz",    // quem criou a sala
  revealedAt: timestamp | null,  // quando foi revelado
  votesPerColumn: 3,             // configurável pelo dono
  
  columns: [
    {
      id: "col-good",
      title: "O que foi bom?",
      createdAt: timestamp,
      cards: [
        {
          id: "card-123",
          createdBy: "sessionId-user1",  // owner do card
          text: "Bom demais!",
          createdAt: timestamp,
        }
      ]
    }
  ],
  
  votes: {
    "sessionId-user1": {
      "col-good": {
        likes: 2,         // quantos likes usou nessa coluna
        dislikes: 1,      // quantos dislikes usou
        voteMap: {
          "card-123": "like",  // card-specific vote
        }
      }
    }
  },
  
  users: [
    { 
      sessionId: "sessionId-user1", 
      name: "João", 
      fd: 1,              // Swoole connection fd
      joinedAt: timestamp,
      lastHeartbeat: timestamp
    }
  ]
}
```

---

## 📡 Protocolo WebSocket

### Eventos

#### Client → Server (Requests)

```javascript
// Sala
ROOM_CREATE: { roomName?, userName }
ROOM_JOIN: { roomId, userName }
ROOM_LEAVE: -

// Coluna (apenas dono)
COLUMN_CREATE: { title }
COLUMN_RENAME: { columnId, title }
COLUMN_DELETE: { columnId }
BOARD_REVEAL: {}

// Card (qualquer user, mas só seus)
CARD_CREATE: { columnId, text }
CARD_UPDATE: { cardId, text }
CARD_DELETE: { cardId }

// Votos
VOTE_SET: { cardId, vote: 'like' | 'dislike' | null }
VOTE_CONFIG_SET: { votesPerColumn }  // only roomOwner

// Heartbeat
PING: {}
```

#### Server → Client (Responses & Broadcasting)

```javascript
// On join
ROOM_STATE: { 
  roomId, 
  board, 
  users, 
  isOwner, 
  votesPerColumn 
}

// Sincronização
ROOM_SYNC: { action, payload, timestamp }

// Presença
USER_JOINED: { user }
USER_LEFT: { sessionId }

// Erros
ERROR: { code, message }
FORBIDDEN: { message }

// Heartbeat
PONG: {}
```

### Estrutura de Mensagem

```javascript
{
  type: string,              // ROOM_CREATE, CARD_UPDATE, etc
  payload: object,           // dados da ação
  timestamp: number,         // milissegundos
  id: string,                // msg-{timestamp}-{random}
  sessionId?: string,        // adicionado pelo servidor
}
```

---

## 🔐 Permissões & Validações

### Backend (RoomManager)

```php
// Validações por tipo de ação
COLUMN_CREATE     → Apenas roomOwner
COLUMN_RENAME     → Apenas roomOwner
COLUMN_DELETE     → Apenas roomOwner
BOARD_REVEAL      → Apenas roomOwner
VOTE_CONFIG_SET   → Apenas roomOwner

CARD_CREATE       → Qualquer user
CARD_UPDATE       → Apenas createdBy
CARD_DELETE       → Apenas createdBy

VOTE_SET          → Qualquer user + check quota (3/coluna)
```

### Frontend (RoomContext)

```javascript
isRoomOwner        → roomState.roomOwner === sessionId
canEditColumns     → isRoomOwner
canRevealCards     → isRoomOwner
canVote(columnId)  → usedVotes[columnId] < votesPerColumn
canEditCard(cardId) → card.createdBy === sessionId
```

---

## 🔄 Fluxos Principais

### 1. Criar Sala

```
User abre CreateRoom → Digite nome + clica "Criar"
  ↓
Client gera roomId + sessionId, salva em localStorage
  ↓
Client envia ROOM_CREATE { roomName, userName }
  ↓
Server cria Room, adiciona User(sessionId, name), responde ROOM_STATE
  ↓
Client redireciona para /room/roomId, renderiza GameRoom
```

### 2. Entrar em Sala

```
User input roomId + name → clica "Entrar"
  ↓
Client carrega ou gera sessionId de localStorage
  ↓
Client envia ROOM_JOIN { roomId, userName }
  ↓
Server valida roomId exists, adiciona User, responde ROOM_STATE
  ↓
Server broadcast USER_JOINED para todos na sala
  ↓
Client redireciona, renderiza GameRoom
```

### 3. Criar Card

```
User digita texto + clica "Salvar"
  ↓
Client envia CARD_CREATE { columnId, text }
  ↓
Server valida permissão, cria card com createdBy=sessionId, aplica ao state
  ↓
Server broadcast ROOM_SYNC { action: 'card:created', payload: {card} }
  ↓
Cliente recebe, atualiza state, re-render
```

### 4. Editar Card (próprio)

```
User clica ✏ → edita texto → clica "Salvar"
  ↓
Client envia CARD_UPDATE { cardId, text }
  ↓
Server valida createdBy === sessionId, atualiza card.text
  ↓
Server broadcast ROOM_SYNC { action: 'card:updated', payload: {cardId, text} }
  ↓
Todos recebem + re-render
```

### 5. Votar (com limite)

```
User clica 👍 em um card
  ↓
Client check canVote('col-id') → true, envia VOTE_SET { cardId, vote: 'like' }
  ↓
Server valida quota (< 3/coluna), incrementa votes[sessionId][columnId].likes
  ↓
Server broadcast ROOM_SYNC { action: 'vote:set', payload: {cardId, sessionId, vote} }
  ↓
Todos re-render, counter atualiza
```

### 6. Revelar Cards (owner)

```
Dono clica "Revelar Cards"
  ↓
Client envia BOARD_REVEAL {}
  ↓
Server valida roomOwner, set revealedAt = now(), broadcast ROOM_SYNC
  ↓
Todos recebem, removem blur de todos os cards
```

---

## 📊 Data Flow & State Management

### Sincronização Bidirecional

```
User Action (UI)
  ↓
RoomContext.sendAction(type, payload)
  ↓
socket.send({ type, payload, sessionId })
  ↓
Server recebe, valida, aplica ao Room.state
  ↓
Server broadcast ROOM_SYNC para todos
  ↓
Client recebe, RoomContext.setRoomState(new)
  ↓
Componentes re-render (Board, Column, Card)
  ↓
UI sincronizada em todos os clientes
```

### Estado Local vs Global

```
Global (RoomContext):
  - roomState (board, columns, cards, votes, users)
  - sessionId, userName
  - socket connection
  - isRoomOwner, canEditColumns, etc

Local (Component):
  - editing mode (Card editing state)
  - modal open/close
  - loading states
  - UI animations
```

---

## ⚙️ Implementação: Ordem Recomendada

### Phase 1: Setup (P0)
- [ ] 1.1 React + Vite + estrutura de pastas
- [ ] 1.2 RoomContext + hooks base
- [ ] 1.3 Páginas: CreateRoom, GameRoom
- [ ] 1.4 Componentes: Board, Column, Card, Modal

### Phase 2: Backend (P0)
- [ ] 2.1 Classes: Room, User, MessageHandler
- [ ] 2.2 RoomManager (factory + cache)
- [ ] 2.3 Protocolo WebSocket (events.json + handler)
- [ ] 2.4 Permissões (Permissions.php)

### Phase 3: Sincronização (P0)
- [ ] 3.1 Conectar frontend ao WebSocket
- [ ] 3.2 ROOM_CREATE e ROOM_JOIN (criar/entrar sala)
- [ ] 3.3 CARD_CREATE, CARD_UPDATE, CARD_DELETE
- [ ] 3.4 VOTE_SET + quota validation

### Phase 4: Controle de Coluna (P0)
- [ ] 4.1 COLUMN_CREATE, COLUMN_RENAME, COLUMN_DELETE (owner)
- [ ] 4.2 BOARD_REVEAL (owner)
- [ ] 4.3 UI: mostrar badges de owner, disable buttons se não owner

### Phase 5: Reconexão & Polish (P1)
- [ ] 5.1 Reconexão automática
- [ ] 5.2 Heartbeat (PING/PONG)
- [ ] 5.3 Error handling + notificações
- [ ] 5.4 Limpeza de salas vazias

### Phase 6: Testes & Deploy (P2)
- [ ] 6.1 Testes manuais (múltiplas abas, reconexão)
- [ ] 6.2 Validação + edge cases
- [ ] 6.3 Performance + otimizações
- [ ] 6.4 Deploy (build + server)

---

## 🧪 Cenários de Teste Críticos

### Concorrência
- [ ] User A e B criam cards simultaneamente na mesma coluna
- [ ] User A edita card enquanto B tenta deletar
- [ ] Esperado: sem conflitos, ordem preservada, estado consistente

### Votos
- [ ] User A clica like 3x em cards diferentes, depois tenta 4ª vez
- [ ] Esperado: 4ª tentativa é bloqueada (quota atingida)
- [ ] User B clica dislike no mesmo card onde A clicou like
- [ ] Esperado: ambos votos aparecem, contadores corretos

### Propriedade
- [ ] User A cria card, User B tenta editar
- [ ] Esperado: erro FORBIDDEN, card não muda
- [ ] User A tenta renomear coluna (não é owner)
- [ ] Esperado: erro FORBIDDEN

### Presença
- [ ] User A entra → broadcast USER_JOINED
- [ ] User B vê que agora tem 2 players
- [ ] User A sai → broadcast USER_LEFT
- [ ] Esperado: counter volta pra 1

### Reveal
- [ ] Cards aparecem com blur (cards-hidden)
- [ ] Owner clica "Revelar" → blur remove pra todos
- [ ] Non-owner não consegue revelar
- [ ] Esperado: erro ou botão disabled

---

## 📝 Próximos Passos Imediatos

1. ✅ **Criar este documento** (PRONTO)
2. ⏳ **Setup React + Vite** (next)
3. ⏳ **Estruturar Context + componentes** (next)
4. ⏳ **Implementar backend classes** (next)
5. ⏳ **Conectar WebSocket** (next)

---

**Última modificação:** 1 de junho de 2026  
**By:** CleitonRetro Team
