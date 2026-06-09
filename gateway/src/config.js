const path = require('path');

// Always load gateway/.env regardless of the current working directory.
require('dotenv').config({ path: path.join(__dirname, '..', '.env') });

const port = process.env.PORT || 3001;

module.exports = {
  port,
  gatewaySecret: process.env.GATEWAY_SECRET || 'change-this-secret',
  laravelUrl: (process.env.LARAVEL_URL || 'http://localhost:8000').replace(/\/$/, ''),
  // Base URL the gateway is reachable at — used to build media URLs for incoming files.
  publicUrl: (process.env.GATEWAY_PUBLIC_URL || `http://localhost:${port}`).replace(/\/$/, ''),
  logLevel: process.env.LOG_LEVEL || 'silent',
  defaultCountryCode: process.env.DEFAULT_COUNTRY_CODE || '62',
  // Forward incoming group messages to Laravel too (off by default).
  forwardGroups: String(process.env.FORWARD_GROUPS || 'false').toLowerCase() === 'true',
};
