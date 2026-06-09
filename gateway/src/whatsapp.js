const path = require('path');
const fs = require('fs');
const pino = require('pino');
const qrcode = require('qrcode');
const {
  default: makeWASocket,
  useMultiFileAuthState,
  DisconnectReason,
  fetchLatestBaileysVersion,
  downloadMediaMessage,
  getContentType,
  Browsers,
} = require('@whiskeysockets/baileys');
const { Boom } = require('@hapi/boom');
const config = require('./config');
const { notifyLaravel } = require('./notify');

const SESSIONS_DIR = path.join(__dirname, '..', 'sessions');
const MEDIA_DIR = path.join(__dirname, '..', 'media');
for (const dir of [SESSIONS_DIR, MEDIA_DIR]) {
  if (!fs.existsSync(dir)) fs.mkdirSync(dir, { recursive: true });
}

const logger = pino({ level: config.logLevel });

// deviceId -> { sock, status, qr, phone }
const sessions = new Map();

// deviceId -> consecutive reconnect attempts (reset on a successful 'open')
const reconnectAttempts = new Map();
const MAX_RECONNECT = 5;

// Baileys numeric ack -> human status used by Laravel.
const ACK_STATUS = { 0: 'error', 1: 'pending', 2: 'sent', 3: 'delivered', 4: 'read', 5: 'read' };

const MIME_EXT = {
  'image/jpeg': 'jpg',
  'image/png': 'png',
  'image/webp': 'webp',
  'image/gif': 'gif',
  'video/mp4': 'mp4',
  'video/3gpp': '3gp',
  'audio/ogg': 'ogg',
  'audio/mpeg': 'mp3',
  'audio/mp4': 'm4a',
  'audio/aac': 'aac',
  'application/pdf': 'pdf',
  'application/zip': 'zip',
  'application/vnd.ms-excel': 'xls',
  'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': 'xlsx',
  'application/msword': 'doc',
  'application/vnd.openxmlformats-officedocument.wordprocessingml.document': 'docx',
  'text/plain': 'txt',
};

function sessionDir(deviceId) {
  return path.join(SESSIONS_DIR, String(deviceId));
}

function getState(deviceId) {
  const s = sessions.get(String(deviceId));
  if (!s) return { status: 'disconnected', qr: null, phone: null };
  return { status: s.status, qr: s.qr, phone: s.phone };
}

function extractText(message) {
  return (
    message.conversation ||
    message.extendedTextMessage?.text ||
    message.imageMessage?.caption ||
    message.videoMessage?.caption ||
    message.documentMessage?.caption ||
    message.buttonsResponseMessage?.selectedButtonId ||
    message.listResponseMessage?.singleSelectReply?.selectedRowId ||
    ''
  );
}

function formatJid(target) {
  let t = String(target).replace(/[^0-9]/g, '');
  if (t.startsWith('0')) t = config.defaultCountryCode + t.slice(1);
  return `${t}@s.whatsapp.net`;
}

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function startSession(deviceId) {
  deviceId = String(deviceId);
  const existing = sessions.get(deviceId);
  if (existing && (existing.status === 'connected' || existing.status === 'connecting')) {
    return getState(deviceId);
  }

  const { state, saveCreds } = await useMultiFileAuthState(sessionDir(deviceId));
  const { version } = await fetchLatestBaileysVersion();

  const sock = makeWASocket({
    version,
    auth: state,
    logger,
    browser: Browsers.appropriate('WA-API Gateway'),
    syncFullHistory: false,
    markOnlineOnConnect: false,
  });

  const session = { sock, status: 'connecting', qr: null, phone: null };
  sessions.set(deviceId, session);

  sock.ev.on('creds.update', saveCreds);

  sock.ev.on('connection.update', async (update) => {
    const { connection, lastDisconnect, qr } = update;

    const statusCode =
      lastDisconnect?.error instanceof Boom
        ? lastDisconnect.error.output?.statusCode
        : lastDisconnect?.error?.output?.statusCode;
    console.log(
      `[device ${deviceId}] update: connection=${connection || '-'} qr=${qr ? 'yes' : 'no'}` +
        (connection === 'close' ? ` statusCode=${statusCode} reason="${lastDisconnect?.error?.message || ''}"` : '')
    );

    if (qr) {
      try {
        session.qr = await qrcode.toDataURL(qr);
      } catch (e) {
        session.qr = null;
      }
      session.status = 'connecting';
      notifyLaravel(deviceId, 'qr', { qr: session.qr });
    }

    if (connection === 'open') {
      session.status = 'connected';
      session.qr = null;
      reconnectAttempts.delete(deviceId); // healthy connection — reset backoff
      const jid = sock.user?.id || '';
      session.phone = jid.split(':')[0].split('@')[0] || null;
      notifyLaravel(deviceId, 'connected', { phone: session.phone });
    }

    if (connection === 'close') {
      const reasonText = (lastDisconnect?.error?.message || '').toLowerCase();
      // A "conflict"/"replaced" is another session taking over — NOT a real logout.
      const isConflict =
        statusCode === DisconnectReason.connectionReplaced ||
        reasonText.includes('conflict') ||
        reasonText.includes('replaced');
      const isLoggedOut = statusCode === DisconnectReason.loggedOut && !isConflict;

      // Drop the dead socket so a fresh startSession() can recreate it.
      sessions.delete(deviceId);

      if (isLoggedOut) {
        // Genuine logout (device removed from the phone) — wipe the saved session.
        reconnectAttempts.delete(deviceId);
        try {
          fs.rmSync(sessionDir(deviceId), { recursive: true, force: true });
        } catch (_) {}
        notifyLaravel(deviceId, 'disconnected', { reason: 'logged_out' });
        console.log(`[device ${deviceId}] logged out — session removed`);
        return;
      }

      // Transient (conflict / restartRequired / connection lost) — keep session, reconnect.
      const attempts = (reconnectAttempts.get(deviceId) || 0) + 1;
      reconnectAttempts.set(deviceId, attempts);

      if (attempts > MAX_RECONNECT) {
        reconnectAttempts.delete(deviceId);
        notifyLaravel(deviceId, 'disconnected', { reason: 'reconnect_failed' });
        console.log(`[device ${deviceId}] gave up after ${MAX_RECONNECT} reconnect attempts (${reasonText})`);
        return;
      }

      // On conflict, wait longer so the other connection times out server-side.
      const delay = isConflict ? 15000 : 3000;
      notifyLaravel(deviceId, 'disconnected', { reason: 'reconnecting' });
      console.log(`[device ${deviceId}] reconnecting in ${delay}ms (attempt ${attempts}/${MAX_RECONNECT}, ${reasonText || 'closed'})`);
      setTimeout(() => startSession(deviceId).catch((e) => logger.error(e)), delay);
    }
  });

  // Delivery / read receipts for messages we sent — forwarded to Laravel as "status".
  sock.ev.on('messages.update', (updates) => {
    for (const u of updates) {
      const code = u.update?.status;
      if (code == null) continue;
      notifyLaravel(deviceId, 'status', {
        wa_message_id: u.key?.id,
        status: ACK_STATUS[code] || 'sent',
      });
    }
  });

  sock.ev.on('messages.upsert', async ({ messages, type }) => {
    if (type !== 'notify') return;
    for (const msg of messages) {
      if (!msg.message || msg.key.fromMe) continue;
      const remoteJid = msg.key.remoteJid || '';
      if (remoteJid === 'status@broadcast') continue;
      const isGroup = remoteJid.endsWith('@g.us');
      if (isGroup && !config.forwardGroups) continue;

      await handleIncoming(deviceId, session, sock, msg, remoteJid, isGroup);
    }
  });

  return getState(deviceId);
}

/** Normalise one incoming message (downloading media if any) and push it to Laravel. */
async function handleIncoming(deviceId, session, sock, msg, remoteJid, isGroup) {
  const mtype = getContentType(msg.message) || '';
  const node = msg.message[mtype];

  let kind = 'text';
  let mediaUrl = null;
  let mime = null;
  let filename = null;

  const mediaMap = {
    imageMessage: 'image',
    videoMessage: 'video',
    audioMessage: 'audio',
    documentMessage: 'document',
    stickerMessage: 'sticker',
  };

  if (mediaMap[mtype]) {
    kind = mediaMap[mtype];
    try {
      const buffer = await downloadMediaMessage(
        msg,
        'buffer',
        {},
        { logger, reuploadRequest: sock.updateMediaMessage }
      );
      mime = node?.mimetype || null;
      const ext = node?.fileName?.split('.').pop() || MIME_EXT[mime] || 'bin';
      const dir = path.join(MEDIA_DIR, String(deviceId));
      if (!fs.existsSync(dir)) fs.mkdirSync(dir, { recursive: true });
      filename = node?.fileName || `${msg.key.id}.${ext}`;
      const safe = `${msg.key.id}.${ext}`.replace(/[^\w.\-]/g, '_');
      fs.writeFileSync(path.join(dir, safe), buffer);
      mediaUrl = `${config.publicUrl}/media/${deviceId}/${safe}`;
    } catch (e) {
      console.error(`[device ${deviceId}] media download failed: ${e.message}`);
    }
  } else if (mtype === 'locationMessage') {
    kind = 'location';
  }

  notifyLaravel(deviceId, 'message', {
    wa_message_id: msg.key.id,
    from: remoteJid.replace(/@.+/, ''),
    to: session.phone,
    type: kind,
    body: extractText(msg.message),
    media_url: mediaUrl,
    mime,
    filename,
    latitude: msg.message.locationMessage?.degreesLatitude ?? null,
    longitude: msg.message.locationMessage?.degreesLongitude ?? null,
    is_group: isGroup,
    group_jid: isGroup ? remoteJid : null,
    pushname: msg.pushName || null,
    timestamp: Number(msg.messageTimestamp) || null,
  });
}

/**
 * Build a Baileys message content object from a normalised spec.
 *   spec = { type, text, url, filename, caption, mimetype, ptt, latitude, longitude }
 */
function buildContent(spec) {
  const type = spec.type || 'text';
  const caption = spec.caption ?? spec.text ?? undefined;

  switch (type) {
    case 'image':
      return { image: { url: spec.url }, caption };
    case 'video':
      return { video: { url: spec.url }, caption };
    case 'audio':
      return { audio: { url: spec.url }, mimetype: spec.mimetype || 'audio/mp4', ptt: !!spec.ptt };
    case 'document':
      return {
        document: { url: spec.url },
        mimetype: spec.mimetype || 'application/octet-stream',
        fileName: spec.filename || 'file',
        caption,
      };
    case 'location':
      return {
        location: {
          degreesLatitude: Number(spec.latitude),
          degreesLongitude: Number(spec.longitude),
          name: spec.name || undefined,
          address: spec.address || undefined,
        },
      };
    case 'text':
    default:
      return { text: spec.text ?? '' };
  }
}

async function sendMessage(deviceId, target, spec = {}) {
  deviceId = String(deviceId);
  const session = sessions.get(deviceId);
  if (!session || session.status !== 'connected') {
    throw new Error('Device is not connected');
  }
  const jid = formatJid(target);
  const content = buildContent(typeof spec === 'string' ? { type: 'text', text: spec } : spec);

  // Optional "typing…" presence to look more natural before delivering.
  const delay = Math.min(Number(spec.delay) || 0, 30000);
  if (delay > 0) {
    try {
      await session.sock.presenceSubscribe(jid);
      await session.sock.sendPresenceUpdate('composing', jid);
      await sleep(delay);
      await session.sock.sendPresenceUpdate('paused', jid);
    } catch (_) {}
  }

  const sent = await session.sock.sendMessage(jid, content);
  return { wa_message_id: sent?.key?.id || null, to: jid.replace(/@.+/, '') };
}

/** Check whether one or more numbers are registered on WhatsApp. */
async function checkNumbers(deviceId, numbers) {
  deviceId = String(deviceId);
  const session = sessions.get(deviceId);
  if (!session || session.status !== 'connected') {
    throw new Error('Device is not connected');
  }
  const list = (Array.isArray(numbers) ? numbers : [numbers]).filter(Boolean);
  const jids = list.map((n) => formatJid(n));
  const results = await session.sock.onWhatsApp(...jids);
  return list.map((number, i) => {
    const match = results.find((r) => r.jid === jids[i]) || null;
    return { number, exists: !!match?.exists, jid: match?.jid || null };
  });
}

/** Connected account profile (name, number, picture). */
async function getProfile(deviceId) {
  deviceId = String(deviceId);
  const session = sessions.get(deviceId);
  if (!session || session.status !== 'connected') {
    throw new Error('Device is not connected');
  }
  const jid = session.sock.user?.id;
  let picture = null;
  try {
    picture = await session.sock.profilePictureUrl(jid, 'image');
  } catch (_) {}
  return {
    phone: session.phone,
    name: session.sock.user?.name || null,
    jid,
    picture,
  };
}

async function logout(deviceId) {
  deviceId = String(deviceId);
  const session = sessions.get(deviceId);
  if (session?.sock) {
    try {
      await session.sock.logout();
    } catch (_) {}
  }
  sessions.delete(deviceId);
  try {
    fs.rmSync(sessionDir(deviceId), { recursive: true, force: true });
  } catch (_) {}
  notifyLaravel(deviceId, 'disconnected', { reason: 'logged_out' });
  return { status: 'disconnected' };
}

/** Re-open only fully-paired sessions on boot (skip half-finished QR sessions). */
function restoreSessions() {
  if (!fs.existsSync(SESSIONS_DIR)) return;
  for (const entry of fs.readdirSync(SESSIONS_DIR, { withFileTypes: true })) {
    if (!entry.isDirectory()) continue;

    let registered = false;
    try {
      const creds = JSON.parse(fs.readFileSync(path.join(SESSIONS_DIR, entry.name, 'creds.json'), 'utf8'));
      registered = creds?.registered === true;
    } catch (_) {}

    if (registered) {
      console.log(`[restore] reconnecting device ${entry.name}`);
      startSession(entry.name).catch((e) => logger.error(`restore ${entry.name} failed: ${e.message}`));
    } else {
      console.log(`[restore] skip device ${entry.name} (belum ter-pairing)`);
    }
  }
}

module.exports = {
  startSession,
  sendMessage,
  checkNumbers,
  getProfile,
  logout,
  getState,
  restoreSessions,
  MEDIA_DIR,
};
