// Çevrimdışı sipariş kuyruğu ve eşitleme.
//
// Mükerrer kayıt nasıl önlenir?
//  1) Her sipariş OLUŞTURULDUĞU anda cihazda bir UUID (client_uuid) alır ve kuyruğa yazılır.
//  2) Gönderim her denendiğinde AYNI UUID kullanılır (yanıt kaybolsa, uygulama kapansa bile).
//  3) Sunucuda orders.client_uuid UNIQUE: aynı UUID ikinci kez gelirse yeni kayıt açılmaz,
//     mevcut sipariş döner (HTTP 200, created:false). Cihaz bu yanıtı "gönderildi" sayar.
//  4) Aynı anda iki eşitleme çalışmasın diye bellek içi kilit (syncing) var.
import * as Crypto from 'expo-crypto';
import { request, ApiError, NetworkError } from './api';
import { storage } from './storage';

let syncing = false;

export async function enqueueOrder(payload, meta) {
  const q = await storage.getQueue();
  const item = {
    client_uuid: Crypto.randomUUID(),
    created_at: new Date().toISOString(),
    status: 'pending', // pending | sent | failed
    attempts: 0,
    payload,
    meta, // ekranda göstermek için: müşteri adı, tahmini tutar
  };
  q.unshift(item);
  await storage.setQueue(q);
  return item;
}

export async function syncQueue(session) {
  if (syncing || !session) return { sent: 0, failed: 0, skipped: true };
  syncing = true;
  let sent = 0;
  let failed = 0;
  try {
    const q = await storage.getQueue();
    for (const item of q) {
      if (item.status !== 'pending') continue;
      item.attempts += 1;
      try {
        const res = await request(session.apiUrl, '/api/v1/orders', {
          token: session.token,
          method: 'POST',
          body: { ...item.payload, client_uuid: item.client_uuid },
        });
        item.status = 'sent';
        item.server = res.order;
        item.duplicate = res.created === false; // daha önce ulaşmış ama yanıtı kaybolmuş
        sent++;
      } catch (e) {
        if (e instanceof ApiError && e.status !== 401) {
          item.status = 'failed';
          item.error = e.message;
          failed++;
        } else if (e instanceof ApiError && e.status === 401) {
          item.error = 'Oturum süresi doldu, tekrar giriş yapın';
          break;
        } else if (e instanceof NetworkError) {
          item.error = 'Bağlantı yok — bağlantı gelince gönderilecek';
          break; // ağ yoksa diğerlerini denemenin anlamı yok
        }
      }
      await storage.setQueue(q); // her sipariş sonrası kaydet (uygulama kapanırsa durum kaybolmasın)
    }
    await storage.setQueue(q);
  } finally {
    syncing = false;
  }
  return { sent, failed };
}

export async function refreshStatuses(session) {
  // gönderilmiş siparişlerin güncel durumunu (patron onayı vb.) çek
  const data = await request(session.apiUrl, '/api/v1/orders', { token: session.token });
  const byUuid = new Map((data.orders || []).map((o) => [o.client_uuid, o]));
  const q = await storage.getQueue();
  q.forEach((i) => {
    if (i.status === 'sent' && byUuid.has(i.client_uuid)) i.server = { ...i.server, ...byUuid.get(i.client_uuid) };
  });
  await storage.setQueue(q);
  return data.orders || [];
}

export async function downloadMasterData(session) {
  const [c, p] = await Promise.all([
    request(session.apiUrl, '/api/v1/customers', { token: session.token, timeoutMs: 45000 }),
    request(session.apiUrl, '/api/v1/products', { token: session.token, timeoutMs: 45000 }),
  ]);
  await storage.setCustomers({ list: c.customers, syncedAt: c.synced_at });
  await storage.setProducts({ list: p.products, syncedAt: p.synced_at });
  return { customers: c.customers, products: p.products };
}
