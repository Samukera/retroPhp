# 🚀 Setup & Execução do Servidor

## Pré-requisitos

- **PHP 8.0+** com extensão Swoole instalada
- **Linux/Mac** (Swoole não funciona nativamente no Windows)

### Verificar instalação

```bash
# Verificar versão do PHP
php -v

# Verificar se Swoole está instalado
php -m | grep swoole
```

Se Swoole não aparece, instale:

```bash
# macOS (Homebrew)
brew install php swoole

# Linux (Debian/Ubuntu)
sudo apt-get install php php-dev
pecl install swoole
```

## Estrutura de pastas

```
server/
  ├── index.php           # Servidor WebSocket principal
  ├── config.php          # Configurações centralizadas
  ├── User.php            # Classe de usuário
  ├── Room.php            # Classe de sala
  ├── Permissions.php     # Validações de permissão
  ├── RoomManager.php     # Factory de salas
  ├── MessageHandler.php  # Handler de mensagens
  └── server.log          # Log do servidor (gerado automaticamente)

client/
  ├── index.html          # HTML entry point
  ├── package.json        # Dependências Node
  ├── vite.config.js      # Config Vite
  ├── .env.example        # Variáveis de ambiente exemplo
  └── src/                # Código React
```

## Instalação e Execução

### 1. Backend (Servidor WebSocket)

```bash
# Navegar para o diretório
cd CleitonRetro

# Rodar servidor na porta 8081
php server/index.php
```

**Esperado:** Um banner mostrando que o servidor iniciou

```
[2024-01-10 14:32:15] 🔧 Starting CleitonRetro WebSocket Server...
[2024-01-10 14:32:15] 🚀 WebSocket server started
  Host: 0.0.0.0
  Port: 8081
  Workers: 2
```

### 2. Frontend (React + Vite)

Em outro terminal:

```bash
# Navegar para o diretório
cd CleitonRetro/client

# Instalar dependências (primeira vez)
npm install

# Rodar dev server (por padrão localhost:5173)
npm run dev
```

**Esperado:**
```
VITE v5.0.8 ready in X ms

Event server listening on
  http://localhost:5173/
```

### 3. Abrir navegador

Abra `http://localhost:5173` e comece a usar!

## Troubleshooting

### Erro: "Port 8081 already in use"

```bash
# Encontrar processo usando porta 8081
lsof -i :8081

# Matar processo
kill -9 <PID>

# Ou mudar porta em server/config.php
```

### Erro: "Class 'Swoole\WebSocket\Server' not found"

Swoole não está instalado. Instale conforme seção "Pré-requisitos".

### Frontend não conecta ao servidor

1. Verificar que servidor está rodando (`php server/index.php`)
2. Verificar que arquivo `.env` no client/ tem URL correta:
   ```
   VITE_WS_URL=ws://localhost:8081
   ```
3. Verificar CORS/firewall (porta 8081 deve estar acessível)

## Logs

Logs do servidor são salvos em `server/server.log` (configurável em `config.php`).

Para ver logs em tempo real:

```bash
tail -f server/server.log
```

## Desenvolvimento

### Estrutura de mensagens WebSocket

```json
{
  "action": "ROOM_CREATE",
  "payload": {
    "roomId": "room-123",
    "sessionId": "sess-456",
    "userName": "João"
  }
}
```

### Eventos Server → Client

- `ROOM_STATE` — Estado completo da sala após JOIN
- `ROOM_SYNC` — Atualização incremental (um usuário criou card, votou, etc)
- `USER_JOINED` — Novo usuário entrou
- `USER_LEFT` — Usuário saiu
- `FORBIDDEN` — Ação negada (permissão)
- `ERROR` — Erro genérico

### Permissões

- **Owner da sala:** criar/renomear/deletar colunas, revelar cards
- **Criador do card:** editar/deletar seu card
- **Qualquer membro:** criar cards, votar
- **Votos:** máximo 3 votos por coluna (configurável em `config.php`)

## Performance

Swoole pode suportar **milhares de conexões simultâneas** em um único servidor.

Para stress-test:

```bash
# Instalar ab (Apache Bench)
ab -n 1000 -c 100 http://localhost:8081/
```

## Segurança

⚠️ **IMPORTANTE:** Esse setup é para desenvolvimento/produção sem autenticação. Para production:

1. Adicione JWT/OAuth2
2. Use HTTPS/WSS
3. Adicione rate limiting
4. Valide todos os inputs
5. Use firewall para limitar IPs
6. Configure CORS adequadamente

---

**Próximas observações:**

- [x] Servidor Swoole integrado
- [ ] Testar fluxo end-to-end (create → join → action → sync)
- [ ] Adicionar desconexão automática se inativo > 5 min
- [ ] Offline-first queue (se WebSocket cair)
