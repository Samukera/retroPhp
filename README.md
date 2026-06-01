# CleitonRetro - Retros Colaborativas e Anonimas

Aplicacao web para retrospectivas em time, com salas colaborativas, cards anonimos, votos limitados e sincronizacao em tempo real via WebSocket.

## Features

- Cards anonimos: a UI nao mostra quem criou cada feedback.
- Edicao segura: cada usuario edita e remove apenas os proprios cards.
- Controle do dono: quem cria a sala gerencia colunas e revela cards.
- Votos limitados: 3 votos por coluna por usuario.
- Presenca em tempo real: usuarios conectados aparecem na sala.
- Sem login: o app usa `sessionId` salvo no `localStorage`.
- Sincronizacao real-time: mudancas sao propagadas por WebSocket.
- UI responsiva: funciona em desktop, tablet e mobile.

## Stack

Frontend:

- React 18
- Vite
- React Router
- CSS

Backend:

- PHP com extensao Swoole
- Servidor WebSocket
- Estado em memoria via `RoomManager`

## Arquitetura

O CleitonRetro e uma SPA em React conectada a um backend WebSocket em PHP/Swoole. O frontend nao chama uma API HTTP para manipular salas; todas as operacoes de sala passam pelo socket.

```text
Browser / React
  ├─ CreateRoom.jsx
  ├─ GameRoom.jsx
  └─ RoomContext.jsx
        │
        │ WebSocket JSON
        ▼
server/index.php
  └─ MessageHandler.php
        │
        ├─ RoomManager.php
        │    └─ Room.php
        │         └─ User.php
        │
        └─ Permissions.php
```

### Frontend

O frontend fica em `src/` e e responsavel por renderizar a experiencia, guardar identificacao local e enviar acoes para o backend.

- `RoomContext.jsx` concentra `sessionId`, `roomState`, permissao derivada, conexao WebSocket e `sendAction`.
- `CreateRoom.jsx` cria ou entra em salas e salva `userName`/ultima sala no `localStorage`.
- `GameRoom.jsx` entra automaticamente na sala da URL (`/room/:roomId`) usando o mesmo `sessionId`.
- `events.js` define os nomes dos eventos usados no protocolo.
- `storage.js` guarda `sessionId`, nome do usuario e ultima sala no navegador.

O estado da UI vem principalmente de `roomState`. Quando o backend envia `room:state` ou `room:sync`, o contexto substitui o estado local pelo estado completo recebido.

### Backend

O backend fica em `server/` e roda um processo Swoole WebSocket.

- `index.php` inicializa o servidor, registra eventos de conexao/mensagem/fechamento e instancia os managers.
- `MessageHandler.php` decodifica mensagens JSON, roteia eventos como `room:create`, `room:join`, `card:create` e envia respostas.
- `RoomManager.php` guarda as salas em memoria, cria/entra/remove usuarios e aplica acoes de sala.
- `Room.php` representa o estado de uma sala: colunas, cards, votos, usuarios, dono e reveal.
- `Permissions.php` valida regras de dono da sala, dono do card e limite de voto.
- `User.php` representa um usuario conectado, com `sessionId`, nome, `fd` e timestamps.

### Fluxo de Dados

Criar sala:

```text
CreateRoom.jsx
  -> sendAction("room:create", { roomId, sessionId, roomName, userName })
  -> MessageHandler
  -> RoomManager::createRoom()
  -> Room::toArray()
  -> "room:state"
  -> RoomContext atualiza roomState
```

Entrar ou atualizar pagina da sala:

```text
GameRoom.jsx le roomId da URL
  -> sendAction("room:join", { roomId, sessionId, userName })
  -> RoomManager::joinRoom()
  -> "room:state"
  -> componentes renderizam RoomHeader, UserPresence e Board
```

Alterar board:

```text
Componente envia acao
  -> MessageHandler::handleRoomAction()
  -> RoomManager::handleAction()
  -> Permissions valida
  -> Room e alterada em memoria
  -> broadcast "room:sync" com estado completo
```

### Estado e Escalabilidade

No estado atual, as salas ficam apenas em memoria no processo do backend. Isso simplifica o desenvolvimento, mas traz algumas consequencias:

- `worker_num` deve ficar em `1`.
- Salas desaparecem ao reiniciar o backend.
- Salas vazias continuam em memoria para permitir refresh/reconexao.
- Para escalar com multiplos workers ou multiplas instancias, e necessario mover o estado para armazenamento compartilhado, como Redis ou banco de dados.

## Estrutura

```text
CleitonRetro/
├── index.html
├── vite.config.js
├── package.json
├── .env.example
├── README.md
├── ARQUITETURA.md
├── SERVER_SETUP.md
│
├── src/
│   ├── main.jsx
│   ├── App.jsx
│   ├── App.css
│   ├── index.css
│   ├── components/
│   │   ├── Board.jsx
│   │   ├── Card.jsx
│   │   ├── Column.jsx
│   │   ├── Modal.jsx
│   │   ├── RoomHeader.jsx
│   │   ├── UserPresence.jsx
│   │   └── VoteCounter.jsx
│   ├── context/
│   │   └── RoomContext.jsx
│   ├── hooks/
│   │   ├── useRoom.js
│   │   └── useWebSocket.js
│   ├── pages/
│   │   ├── createRoom/
│   │   │   ├── CreateRoom.jsx
│   │   │   └── CreateRoom.css
│   │   └── gameRoom/
│   │       ├── GameRoom.jsx
│   │       └── GameRoom.css
│   └── utils/
│       ├── constants.js
│       ├── events.js
│       ├── id.js
│       └── storage.js
│
└── server/
    ├── config.php
    ├── index.php
    ├── MessageHandler.php
    ├── Permissions.php
    ├── Room.php
    ├── RoomManager.php
    └── User.php
```

## Como Rodar

Pre-requisitos:

- Node.js
- PHP com extensao Swoole instalada

Instale as dependencias do frontend:

```bash
npm install
```

Copie as variaveis de ambiente, se ainda nao existir `.env`:

```bash
cp .env.example .env
```

Suba o backend WebSocket:

```bash
php server/index.php
```

Em outro terminal, suba o frontend:

```bash
npm run dev
```

Acesse:

```text
http://localhost:5173
```

Por padrao, o frontend usa:

```text
VITE_WS_URL=ws://localhost:8081
VITE_API_URL=http://localhost:8081
```

## Configuracao do Backend

As configuracoes ficam em [server/config.php](server/config.php).

Ponto importante da arquitetura atual:

```php
'worker_num' => 1,
```

O `RoomManager` guarda salas em memoria no processo PHP. Por isso o servidor deve usar 1 worker enquanto nao houver armazenamento compartilhado, como Redis ou banco de dados. Com mais de 1 worker, uma sala criada em um worker pode nao existir em outro.

As salas tambem nao sobrevivem a restart do backend. Se `php server/index.php` for encerrado, as salas em memoria somem.

## Protocolo WebSocket

Todas as mensagens usam o formato:

```js
{
  type: "room:create",
  payload: {},
  timestamp: 1234567890,
  id: "msg-1234567890-abc123"
}
```

### Cliente para servidor

| Evento | Payload |
| --- | --- |
| `room:create` | `{ roomId, sessionId, roomName, userName }` |
| `room:join` | `{ roomId, sessionId, userName }` |
| `room:leave` | `{}` |
| `column:create` | `{ title }` |
| `column:rename` | `{ columnId, title }` |
| `column:delete` | `{ columnId }` |
| `board:reveal` | `{}` |
| `card:create` | `{ columnId, text }` |
| `card:update` | `{ cardId, text }` |
| `card:delete` | `{ cardId }` |
| `vote:set` | `{ columnId, cardId, vote }` |
| `ping` | `{}` |

`vote` pode ser `"like"`, `"dislike"` ou `null`.

### Servidor para cliente

| Evento | Payload |
| --- | --- |
| `room:state` | Estado completo da sala, enviado ao criar/entrar |
| `room:sync` | Estado completo atualizado da sala |
| `user:joined` | `{ user }` |
| `user:left` | `{ sessionId }` |
| `error` | `{ message }` |
| `forbidden` | `{ message }` |
| `pong` | `{}` |

Hoje `room:sync` envia o estado completo, nao um patch incremental.

## Estado da Sala

O backend serializa a sala neste formato:

```js
{
  roomId: "ABC123",
  roomOwner: "session-...",
  createdAt: 1780337386,
  revealedAt: null,
  votesPerColumn: 3,
  columns: [
    {
      id: "col-good",
      title: "O que foi bom?",
      createdAt: 1780337386,
      cards: [
        {
          id: "card-...",
          createdBy: "session-...",
          text: "Feedback",
          createdAt: 1780337386
        }
      ]
    }
  ],
  votes: {
    "session-...": {
      "col-good": {
        likes: 1,
        dislikes: 0,
        voteMap: {
          "card-...": "like"
        }
      }
    }
  },
  users: [
    {
      sessionId: "session-...",
      name: "Usuario",
      joinedAt: 1780337386
    }
  ]
}
```

## Regras de Permissao

| Acao | Quem pode |
| --- | --- |
| Criar card | Qualquer usuario na sala |
| Editar card | Criador do card |
| Deletar card | Criador do card |
| Criar coluna | Dono da sala |
| Renomear coluna | Dono da sala |
| Deletar coluna | Dono da sala |
| Revelar cards | Dono da sala |
| Votar | Qualquer usuario na sala, respeitando limite |

## Comportamento de Salas

- O primeiro usuario que cria a sala vira `roomOwner`.
- A sala fica em memoria no backend.
- Atualizar a pagina reconecta usando o mesmo `sessionId`.
- Uma sala vazia continua em memoria para permitir refresh e reconexao.
- A sala desaparece quando o backend reinicia.
- Persistencia historica ainda nao foi implementada.

## Testando Localmente

Teste basico:

1. Rode `php server/index.php`.
2. Rode `npm run dev`.
3. Abra `http://localhost:5173`.
4. Crie uma sala.
5. Copie o codigo da sala.
6. Abra outra aba ou outro navegador.
7. Entre com o codigo.
8. Crie cards, vote e revele os cards.

Teste de refresh:

1. Crie uma sala.
2. Atualize a pagina da sala.
3. A mesma sala deve carregar novamente enquanto o backend continuar rodando.

## Build

```bash
npm run build
```

A saida fica em `dist/`.

## Troubleshooting

### Frontend fica em "Conectando ao servidor" ou "Carregando sala"

Confirme se o backend Swoole esta rodando:

```bash
php server/index.php
```

Confirme se a URL no `.env` aponta para o WebSocket:

```text
VITE_WS_URL=ws://localhost:8081
```

### Porta 8081 em uso

Encontre o processo:

```bash
lsof -i :8081
```

Encerre o processo antigo ou altere a porta em `server/config.php` e no `.env`.

### "Room not found"

Possiveis causas:

- O codigo da sala esta errado.
- O backend foi reiniciado e perdeu as salas em memoria.
- O servidor nao esta usando `worker_num = 1`.
- A sala foi criada em outra instancia do backend.

### Swoole nao encontrado

Verifique:

```bash
php -m | grep swoole
```

Se nao aparecer, instale/habilite a extensao Swoole no PHP usado pelo terminal.

## Roadmap

Implementado:

- Frontend React + Vite
- Criar e entrar em salas
- Sincronizacao via WebSocket
- Criar, editar e deletar cards
- Criar, renomear e deletar colunas pelo dono
- Votacao com limite por coluna
- Reveal dos cards pelo dono
- Reconexao por refresh enquanto backend estiver ativo

Proximos passos:

- Persistencia com Redis ou banco de dados
- Cleanup por expiracao de salas antigas
- Reconexao automatica mais robusta no frontend
- Testes automatizados end-to-end
- Deploy com HTTPS/WSS
- TypeScript

## Licenca

MIT
