const express = require('express');
const cors = require('cors');
const config = require('./config');
const wa = require('./whatsapp');

const app = express();
app.use(cors());
app.use(express.json({ limit: '5mb' }));

// Incoming media files are served statically so Laravel can reference them by URL.
app.use('/media', express.static(wa.MEDIA_DIR));

// Simple shared-secret auth between Laravel and the gateway.
app.use((req, res, next) => {
  if (req.path === '/health' || req.path.startsWith('/media/')) return next();
  if (req.headers['x-gateway-secret'] !== config.gatewaySecret) {
    return res.status(401).json({ ok: false, error: 'Unauthorized' });
  }
  next();
});

app.get('/health', (req, res) => res.json({ ok: true, uptime: process.uptime() }));

app.post('/sessions/:deviceId/start', async (req, res) => {
  try {
    const state = await wa.startSession(req.params.deviceId);
    res.json({ ok: true, ...state });
  } catch (e) {
    res.status(500).json({ ok: false, error: e.message });
  }
});

app.get('/sessions/:deviceId/status', (req, res) => {
  res.json({ ok: true, ...wa.getState(req.params.deviceId) });
});

// Alias kept for clarity — returns the same payload (status + qr).
app.get('/sessions/:deviceId/qr', (req, res) => {
  res.json({ ok: true, ...wa.getState(req.params.deviceId) });
});

app.post('/sessions/:deviceId/send', async (req, res) => {
  try {
    const { to, ...spec } = req.body || {};
    if (!to) {
      return res.status(422).json({ ok: false, error: 'Field "to" is required' });
    }
    // Backward compatible: `message` is the text body for type=text.
    if (spec.message != null && spec.text == null) spec.text = spec.message;
    const type = spec.type || 'text';
    if (type === 'text' && !spec.text) {
      return res.status(422).json({ ok: false, error: 'Field "message"/"text" is required for text' });
    }
    if (['image', 'video', 'audio', 'document'].includes(type) && !spec.url) {
      return res.status(422).json({ ok: false, error: `Field "url" is required for type "${type}"` });
    }
    if (type === 'location' && (spec.latitude == null || spec.longitude == null)) {
      return res.status(422).json({ ok: false, error: 'Fields "latitude" and "longitude" are required for location' });
    }
    const result = await wa.sendMessage(req.params.deviceId, to, spec);
    res.json({ ok: true, ...result });
  } catch (e) {
    res.status(500).json({ ok: false, error: e.message });
  }
});

app.post('/sessions/:deviceId/check', async (req, res) => {
  try {
    const numbers = req.body?.numbers ?? req.body?.number;
    if (!numbers) {
      return res.status(422).json({ ok: false, error: 'Field "number" or "numbers" is required' });
    }
    const result = await wa.checkNumbers(req.params.deviceId, numbers);
    res.json({ ok: true, results: result });
  } catch (e) {
    res.status(500).json({ ok: false, error: e.message });
  }
});

app.get('/sessions/:deviceId/profile', async (req, res) => {
  try {
    const result = await wa.getProfile(req.params.deviceId);
    res.json({ ok: true, ...result });
  } catch (e) {
    res.status(500).json({ ok: false, error: e.message });
  }
});

app.post('/sessions/:deviceId/logout', async (req, res) => {
  try {
    const result = await wa.logout(req.params.deviceId);
    res.json({ ok: true, ...result });
  } catch (e) {
    res.status(500).json({ ok: false, error: e.message });
  }
});

app.listen(config.port, () => {
  console.log(`✅ WA Gateway listening on http://localhost:${config.port}`);
  console.log(`   Laravel backend: ${config.laravelUrl}`);
  wa.restoreSessions();
});
