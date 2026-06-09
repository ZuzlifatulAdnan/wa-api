const axios = require('axios');
const config = require('./config');

/**
 * Push an event from the gateway to the Laravel backend.
 * Events: qr | connected | disconnected | message
 * Failures are swallowed (Laravel might be temporarily down) but logged.
 */
async function notifyLaravel(deviceId, event, data) {
  try {
    await axios.post(
      `${config.laravelUrl}/api/internal/gateway-event`,
      { device_id: deviceId, event, data },
      {
        headers: { 'x-gateway-secret': config.gatewaySecret },
        timeout: 15000,
      }
    );
  } catch (err) {
    console.error(`[notify] "${event}" for device ${deviceId} failed:`, err.response?.status || err.message);
  }
}

module.exports = { notifyLaravel };
