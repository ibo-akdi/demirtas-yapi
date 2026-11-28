// Cihazda kalıcı veri: oturum, önbellek (müşteri/ürün) ve gönderilmeyi bekleyen sipariş kuyruğu.
import AsyncStorage from '@react-native-async-storage/async-storage';

const K = {
  session: 'dmr.session',      // { token, user, apiUrl }
  customers: 'dmr.customers',  // { list, syncedAt }
  products: 'dmr.products',    // { list, syncedAt }
  queue: 'dmr.queue',          // [{ client_uuid, status, payload, ... }]
};

async function get(key, fallback) {
  try {
    const v = await AsyncStorage.getItem(key);
    return v ? JSON.parse(v) : fallback;
  } catch {
    return fallback;
  }
}
const set = (key, value) => AsyncStorage.setItem(key, JSON.stringify(value));

export const storage = {
  getSession: () => get(K.session, null),
  setSession: (s) => set(K.session, s),
  clearSession: () => AsyncStorage.multiRemove([K.session, K.customers, K.products]),
  getCustomers: () => get(K.customers, { list: [], syncedAt: null }),
  setCustomers: (c) => set(K.customers, c),
  getProducts: () => get(K.products, { list: [], syncedAt: null }),
  setProducts: (p) => set(K.products, p),
  getQueue: () => get(K.queue, []),
  setQueue: (q) => set(K.queue, q),
};
