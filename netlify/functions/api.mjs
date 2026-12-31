import { Readable } from 'node:stream';
import { getStore } from '@netlify/blobs';
import { handleApi } from '../../src/api.js';
import { useStore } from '../../src/store.js';

export const config = { path: '/api/*' };

export default async request => {
  const blobs = () => getStore({ name: 'sha-esp', consistency: 'strong' });
  useStore({
    get: key => blobs().get(key, { type: 'json' }),
    set: (key, value) => blobs().setJSON(key, value)
  });

  // Adaptor: Request (Netlify) -> req/res gaya Node yang dipakai handleApi
  const url = new URL(request.url);
  const body = Buffer.from(await request.arrayBuffer());
  const req = Readable.from(body.length ? [body] : []);
  req.method = request.method;
  req.headers = Object.fromEntries(request.headers);
  req.headers['x-forwarded-proto'] ??= url.protocol.replace(':', '');

  const headers = {};
  let status = 200;
  let payload = '';
  const res = {
    headersSent: false,
    setHeader(name, value) { headers[name] = value; },
    writeHead(code, extra = {}) { status = code; Object.assign(headers, extra); this.headersSent = true; },
    end(data = '') { payload = data; }
  };

  try {
    await handleApi(req, res, url);
  } catch (err) {
    console.error('Server error:', err);
    status = err.status || 500;
    payload = JSON.stringify({ error: err.message || 'Terjadi kesalahan pada server' });
    headers['Content-Type'] = 'application/json; charset=utf-8';
  }

  const out = new Headers();
  for (const [name, value] of Object.entries(headers)) {
    for (const v of [value].flat()) out.append(name, v);
  }
  return new Response(payload, { status, headers: out });
};
