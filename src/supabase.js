function getSupabaseConfig() {
  const url = (process.env.SUPABASE_URL || '').replace(/\/+$/, '');
  const key = (process.env.SUPABASE_KEY || '').trim();
  if (!url || !key) {
    throw new Error('SUPABASE_URL dan SUPABASE_KEY belum dikonfigurasi di .env');
  }
  return { url, key };
}

async function sbFetch(path, options = {}) {
  const { url, key } = getSupabaseConfig();
  const headers = {
    apikey: key,
    'Content-Type': 'application/json',
    ...(options.token ? { Authorization: `Bearer ${options.token}` } : {}),
    ...(options.headers || {})
  };

  const res = await fetch(`${url}${path}`, {
    method: options.method || 'GET',
    headers,
    body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
    signal: AbortSignal.timeout(10000)
  });

  const text = await res.text();
  let data = null;
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      data = text;
    }
  }

  if (!res.ok) {
    const msg = data?.msg || data?.message || data?.error_description || data?.error || `Supabase HTTP ${res.status}`;
    const err = new Error(msg);
    err.status = res.status;
    err.data = data;
    throw err;
  }

  return data;
}

export async function signUp(email, password, metadata = {}) {
  return sbFetch('/auth/v1/signup', {
    method: 'POST',
    body: { email, password, data: metadata }
  });
}

export async function signIn(email, password) {
  return sbFetch('/auth/v1/token?grant_type=password', {
    method: 'POST',
    body: { email, password }
  });
}

export async function refreshSession(refreshToken) {
  return sbFetch('/auth/v1/token?grant_type=refresh_token', {
    method: 'POST',
    body: { refresh_token: refreshToken }
  });
}

export async function signOut(accessToken) {
  return sbFetch('/auth/v1/logout', {
    method: 'POST',
    token: accessToken
  }).catch(() => {});
}

export async function getAuthUser(accessToken) {
  return sbFetch('/auth/v1/user', {
    method: 'GET',
    token: accessToken
  });
}

export async function restSelect(table, query, token) {
  return sbFetch(`/rest/v1/${table}${query ? '?' + query : ''}`, {
    method: 'GET',
    token
  });
}

export async function restInsert(table, row, token) {
  return sbFetch(`/rest/v1/${table}`, {
    method: 'POST',
    token,
    headers: { Prefer: 'return=representation' },
    body: row
  });
}

export async function restUpdate(table, query, patch, token) {
  return sbFetch(`/rest/v1/${table}?${query}`, {
    method: 'PATCH',
    token,
    headers: { Prefer: 'return=representation' },
    body: patch
  });
}

export async function restDelete(table, query, token) {
  return sbFetch(`/rest/v1/${table}?${query}`, {
    method: 'DELETE',
    token,
    headers: { Prefer: 'return=representation' }
  });
}

