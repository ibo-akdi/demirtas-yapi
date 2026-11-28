// Sunucu API istemcisi. Ağ hatası (çevrimdışı) ile sunucunun reddi (4xx) ayrı ayrı bildirilir:
// ağ hatasında sipariş kuyrukta bekler, 4xx'te tekrar denenmez (aynı veri yine reddedilir).
export class NetworkError extends Error {}
export class ApiError extends Error {
  constructor(message, status) {
    super(message);
    this.status = status;
  }
}

export async function request(apiUrl, path, { token, method = 'GET', body, timeoutMs = 15000 } = {}) {
  const ctrl = new AbortController();
  const t = setTimeout(() => ctrl.abort(), timeoutMs);
  let res;
  try {
    res = await fetch(apiUrl.replace(/\/+$/, '') + path, {
      method,
      signal: ctrl.signal,
      headers: {
        Accept: 'application/json',
        ...(body ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: 'Bearer ' + token } : {}),
      },
      body: body ? JSON.stringify(body) : undefined,
    });
  } catch (e) {
    throw new NetworkError('Sunucuya ulaşılamadı');
  } finally {
    clearTimeout(t);
  }
  let data = null;
  try {
    data = await res.json();
  } catch {
    data = null;
  }
  if (res.status >= 500) throw new NetworkError((data && data.error) || 'Sunucu hatası (' + res.status + ')');
  if (!res.ok) throw new ApiError((data && data.error) || 'İstek reddedildi (' + res.status + ')', res.status);
  return data;
}
