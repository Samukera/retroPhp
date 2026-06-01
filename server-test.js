#!/usr/bin/env node

/**
 * WebSocket Client Test - Servidor CleitonRetro
 * 
 * Uso: node server-test.js
 * 
 * Testa:
 * 1. Conexão ao servidor
 * 2. Criar sala
 * 3. Um segundo cliente entrando na sala
 * 4. Criar card
 * 5. Votar
 * 6. Revelar
 */

const WebSocket = require('ws');

const WS_URL = 'ws://localhost:8081';

// Cores para output
const colors = {
    reset: '\x1b[0m',
    bright: '\x1b[1m',
    green: '\x1b[32m',
    yellow: '\x1b[33m',
    red: '\x1b[31m',
    blue: '\x1b[34m',
};

function log(msg, color = 'reset') {
    console.log(`${colors[color]}${msg}${colors.reset}`);
}

function send(ws, action, payload = {}) {
    const message = JSON.stringify({ action, payload });
    console.log(`  → Sending: ${action}`);
    ws.send(message);
}

async function test() {
    log('\n🧪 CleitonRetro Server Test Suite\n', 'bright');

    try {
        // 1. Conectar primeiro cliente (owner)
        log('Test 1: Conectar first client...', 'blue');
        const client1 = new WebSocket(WS_URL);

        await new Promise((resolve, reject) => {
            client1.on('open', () => {
                log('✅ Client 1 connected', 'green');
                resolve();
            });
            client1.on('error', reject);
            setTimeout(() => reject(new Error('Connection timeout')), 5000);
        });

        // 2. Criar sala
        log('\nTest 2: Criar sala...', 'blue');
        const roomId = 'test-room-' + Date.now();
        const sessionId1 = 'user-1-' + Date.now();

        send(client1, 'ROOM_CREATE', {
            roomId,
            sessionId: sessionId1,
            userName: 'João (Owner)',
        });

        const roomState = await new Promise((resolve, reject) => {
            const handler = (data) => {
                const msg = JSON.parse(data);
                if (msg.action === 'ROOM_STATE') {
                    client1.removeListener('message', handler);
                    resolve(msg.payload);
                }
            };
            client1.on('message', handler);
            setTimeout(() => reject(new Error('No ROOM_STATE received')), 5000);
        });

        log(`✅ Sala criada: ${roomId}`, 'green');
        log(`   Colunas: ${roomState.columns.length}`, 'yellow');

        // 3. Segundo cliente entra na sala
        log('\nTest 3: Segundo cliente entra na sala...', 'blue');
        const client2 = new WebSocket(WS_URL);
        const sessionId2 = 'user-2-' + Date.now();

        await new Promise((resolve) => {
            client2.on('open', () => {
                send(client2, 'ROOM_JOIN', {
                    roomId,
                    sessionId: sessionId2,
                    userName: 'Maria (Member)',
                });
                resolve();
            });
        });

        const roomState2 = await new Promise((resolve, reject) => {
            const handler = (data) => {
                const msg = JSON.parse(data);
                if (msg.action === 'ROOM_STATE') {
                    client2.removeListener('message', handler);
                    resolve(msg.payload);
                }
            };
            client2.on('message', handler);
            setTimeout(() => reject(new Error('No ROOM_STATE received')), 5000);
        });

        log(`✅ Client 2 entrou na sala`, 'green');
        log(`   Usuários online: ${roomState2.users.length}`, 'yellow');

        // Ambos devem receber USER_JOINED
        await new Promise((resolve) => {
            const handler = (data) => {
                const msg = JSON.parse(data);
                if (msg.action === 'USER_JOINED') {
                    client1.removeListener('message', handler);
                    log(`✅ Client 1 recebeu USER_JOINED`, 'green');
                    resolve();
                }
            };
            client1.on('message', handler);
        });

        // 4. Criar card como Client 2
        log('\nTest 4: Criar card como Client 2...', 'blue');
        const columnId = roomState.columns[0].id;

        send(client2, 'CARD_CREATE', {
            columnId,
            text: 'Teste de card criado por Maria',
        });

        const syncMsg = await new Promise((resolve, reject) => {
            const handler = (data) => {
                const msg = JSON.parse(data);
                if (msg.action === 'ROOM_SYNC' && msg.payload.type === 'CARD_CREATED') {
                    client1.removeListener('message', handler);
                    resolve(msg.payload);
                }
            };
            client1.on('message', handler);
            setTimeout(() => reject(new Error('No ROOM_SYNC received')), 5000);
        });

        log(`✅ Card criado`, 'green');
        log(`   Card ID: ${syncMsg.card.id}`, 'yellow');
        const cardId = syncMsg.card.id;

        // 5. Votar como Client 1
        log('\nTest 5: Votar como Client 1...', 'blue');

        send(client1, 'VOTE_SET', {
            columnId,
            cardId,
            voteType: 'like',
        });

        const voteSync = await new Promise((resolve, reject) => {
            const handler = (data) => {
                const msg = JSON.parse(data);
                if (msg.action === 'ROOM_SYNC' && msg.payload.type === 'VOTE_SET') {
                    client2.removeListener('message', handler);
                    resolve(msg.payload);
                }
            };
            client2.on('message', handler);
            setTimeout(() => reject(new Error('No vote update received')), 5000);
        });

        log(`✅ Voto registrado`, 'green');
        log(`   Vote: ${voteSync.voteType} por ${voteSync.sessionId.slice(0, 8)}...`, 'yellow');

        // 6. Revelar (só owner pode)
        log('\nTest 6: Revelar cards (owner)...', 'blue');

        send(client1, 'REVEAL_CARDS', { columnId });

        const revealSync = await new Promise((resolve, reject) => {
            const handler = (data) => {
                const msg = JSON.parse(data);
                if (msg.action === 'ROOM_SYNC' && msg.payload.type === 'CARDS_REVEALED') {
                    client2.removeListener('message', handler);
                    resolve(msg.payload);
                }
            };
            client2.on('message', handler);
            setTimeout(() => reject(new Error('No reveal update received')), 5000);
        });

        log(`✅ Cards revelados`, 'green');
        log(`   Timestamp: ${new Date(revealSync.revealedAt * 1000).toLocaleTimeString()}`, 'yellow');

        // 7. Tentar operação sem permissão
        log('\nTest 7: Tentar ação sem permissão (Client 2 tenta revelar)...', 'blue');

        send(client2, 'REVEAL_CARDS', { columnId });

        const forbiddenMsg = await new Promise((resolve, reject) => {
            const handler = (data) => {
                const msg = JSON.parse(data);
                if (msg.action === 'FORBIDDEN') {
                    client2.removeListener('message', handler);
                    resolve(msg.payload);
                }
            };
            client2.on('message', handler);
            setTimeout(() => reject(new Error('No FORBIDDEN received')), 5000);
        });

        log(`✅ Permissão negada corretamente`, 'green');
        log(`   Ação: ${forbiddenMsg.action}`, 'yellow');

        // Cleanup
        log('\n✅ Todos os testes passaram!', 'green');
        log('📊 Resumo:', 'bright');
        log('  ✓ Conexão WebSocket', 'green');
        log('  ✓ Criar sala', 'green');
        log('  ✓ Múltiplos clientes', 'green');
        log('  ✓ Criar card', 'green');
        log('  ✓ Votação', 'green');
        log('  ✓ Revelar cards', 'green');
        log('  ✓ Validação de permissões', 'green');

        client1.close();
        client2.close();
    } catch (error) {
        log(`\n❌ Teste falhou: ${error.message}`, 'red');
        process.exit(1);
    }
}

test();
