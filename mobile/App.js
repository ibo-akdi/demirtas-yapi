import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { ActivityIndicator, AppState, FlatList, KeyboardAvoidingView, Platform, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context';
import { StatusBar } from 'expo-status-bar';
import NetInfo from '@react-native-community/netinfo';
import Constants from 'expo-constants';
import { request } from './src/api';
import { storage } from './src/storage';
import { downloadMasterData, enqueueOrder, refreshStatuses, syncQueue } from './src/sync';
import { estimate, tl, unitPrice } from './src/calc';

const C = { brand: '#c2410c', ink: '#111827', muted: '#6b7280', line: '#e5e7eb', bg: '#f5f6f8', ok: '#15803d', warn: '#b45309', bad: '#b91c1c', nav: '#1c1917' };
const RISK = { ok: ['Risk uygun', C.ok], warning: ['Limite yakın', C.warn], over: ['Limit aşıldı', C.bad], undefined: ['Limit tanımsız', C.warn], blocked: ['SATIŞ BLOKELİ', C.bad] };
const fmtTime = (iso) => (iso ? new Date(iso).toLocaleString('tr-TR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }) : '—');

export default function App() {
  const [session, setSession] = useState(null);
  const [booting, setBooting] = useState(true);
  const [online, setOnline] = useState(true);
  const [screen, setScreen] = useState({ name: 'customers' });
  const [customers, setCustomers] = useState({ list: [], syncedAt: null });
  const [products, setProducts] = useState({ list: [], syncedAt: null });
  const [queue, setQueue] = useState([]);
  const [busy, setBusy] = useState(false);
  const [msg, setMsg] = useState(null);

  const loadLocal = useCallback(async () => {
    setCustomers(await storage.getCustomers());
    setProducts(await storage.getProducts());
    setQueue(await storage.getQueue());
  }, []);

  useEffect(() => {
    (async () => {
      setSession(await storage.getSession());
      await loadLocal();
      setBooting(false);
    })();
  }, [loadLocal]);

  const sync = useCallback(async (full = false) => {
    if (!session) return;
    setBusy(true);
    try {
      const r = await syncQueue(session);
      if (full) {
        await downloadMasterData(session);
        await refreshStatuses(session);
      }
      await loadLocal();
      if (r.sent) setMsg(r.sent + ' sipariş sunucuya gönderildi.');
      else if (full) setMsg('Müşteri ve ürün listesi güncellendi.');
    } catch (e) {
      setMsg(e.message);
    } finally {
      await loadLocal();
      setBusy(false);
    }
  }, [session, loadLocal]);

  // bağlantı gelince ve uygulama öne gelince kuyruğu gönder
  const syncRef = useRef(sync);
  syncRef.current = sync;
  useEffect(() => {
    const unsub = NetInfo.addEventListener((s) => {
      const on = !!s.isConnected; // erişilebilirlik testi (google ping) bazı ağlarda yanlış negatif verir
      setOnline((prev) => {
        if (on && !prev) syncRef.current(false);
        return on;
      });
    });
    const sub = AppState.addEventListener('change', (st) => { if (st === 'active') syncRef.current(false); });
    return () => { unsub(); sub.remove(); };
  }, []);

  if (booting) return <Center><ActivityIndicator color={C.brand} /></Center>;
  if (!session) return <Login onLogin={async (s) => { await storage.setSession(s); setSession(s); setBusy(true); try { await downloadMasterData(s); } catch (e) { setMsg(e.message); } await loadLocal(); setBusy(false); }} />;

  const pending = queue.filter((q) => q.status === 'pending').length;
  const go = (name, params = {}) => { setMsg(null); setScreen({ name, ...params }); };

  return (
    <SafeAreaProvider>
      <SafeAreaView style={{ flex: 1, backgroundColor: C.bg }} edges={['top', 'bottom']}>
        <StatusBar style="light" />
        <View style={s.header}>
          <View>
            <Text style={s.hTitle}>Demirtaş Saha</Text>
            <Text style={s.hSub}>{session.user.name} · {online ? 'Çevrimiçi' : 'ÇEVRİMDIŞI'}{pending ? ' · ' + pending + ' bekleyen' : ''}</Text>
          </View>
          <Pressable style={[s.syncBtn, !online && { opacity: 0.7 }]} disabled={busy} onPress={() => sync(true)}>
            {busy ? <ActivityIndicator color="#fff" /> : <Text style={{ color: '#fff', fontWeight: '700' }}>Eşitle</Text>}
          </Pressable>
        </View>
        {!online && <View style={s.offline}><Text style={{ color: '#fff', fontSize: 12 }}>İnternet yok. Siparişler cihazda saklanır, bağlantı gelince otomatik gönderilir.</Text></View>}
        {msg && <Pressable onPress={() => setMsg(null)} style={s.msg}><Text style={{ color: C.ink }}>{msg}</Text></Pressable>}

        <View style={{ flex: 1 }}>
          {screen.name === 'customers' && <Customers data={customers} queue={queue} onPick={(c) => go('order', { customer: c })} />}
          {screen.name === 'order' && (
            <OrderEntry customer={screen.customer} products={products} queue={queue}
              onCancel={() => go('customers')}
              onSave={async (payload, meta) => {
                await enqueueOrder(payload, meta);
                await loadLocal();
                go('orders');
                setMsg(online ? 'Sipariş kaydedildi, gönderiliyor…' : 'Sipariş cihaza kaydedildi; bağlantı gelince gönderilecek.');
                if (online) sync(false);
              }} />
          )}
          {screen.name === 'orders' && <Orders queue={queue} onRetry={async () => { const q = await storage.getQueue(); q.forEach((i) => { if (i.status === 'failed') { i.status = 'pending'; i.error = null; } }); await storage.setQueue(q); sync(false); }} />}
        </View>

        <View style={s.tabs}>
          <Tab label="Müşteriler" on={screen.name === 'customers' || screen.name === 'order'} onPress={() => go('customers')} />
          <Tab label={'Siparişlerim' + (pending ? ' (' + pending + ')' : '')} on={screen.name === 'orders'} onPress={() => go('orders')} />
          <Tab label="Çıkış" onPress={async () => { if (pending) { setMsg('Gönderilmemiş sipariş varken çıkış yapılamaz.'); return; } await storage.clearSession(); setSession(null); }} />
        </View>
      </SafeAreaView>
    </SafeAreaProvider>
  );
}

function Login({ onLogin }) {
  const [apiUrl, setApiUrl] = useState(Constants.expoConfig?.extra?.apiUrl || 'https://');
  const [username, setU] = useState('');
  const [password, setP] = useState('');
  const [err, setErr] = useState(null);
  const [busy, setBusy] = useState(false);
  return (
    <SafeAreaProvider><SafeAreaView style={{ flex: 1, backgroundColor: C.nav }}>
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1, justifyContent: 'center', padding: 24 }}>
        <Text style={{ color: '#fff', fontSize: 26, fontWeight: '800' }}>Demirtaş Saha</Text>
        <Text style={{ color: '#a8a29e', marginBottom: 24 }}>Saha satış · çevrimdışı sipariş</Text>
        <View style={s.card}>
          <Field label="Sunucu adresi" value={apiUrl} onChangeText={setApiUrl} autoCapitalize="none" keyboardType="url" />
          <Field label="Kullanıcı adı" value={username} onChangeText={setU} autoCapitalize="none" />
          <Field label="Parola" value={password} onChangeText={setP} secureTextEntry />
          {err && <Text style={{ color: C.bad, marginBottom: 8 }}>{err}</Text>}
          <Btn label={busy ? 'Giriş yapılıyor…' : 'Giriş yap'} disabled={busy} onPress={async () => {
            setBusy(true); setErr(null);
            try {
              const r = await request(apiUrl, '/api/v1/login', { method: 'POST', body: { username: username.trim(), password, device: Platform.OS } });
              await onLogin({ token: r.token, user: r.user, apiUrl: apiUrl.replace(/\/+$/, '') });
            } catch (e) { setErr(e.message); } finally { setBusy(false); }
          }} />
        </View>
        <Text style={{ color: '#a8a29e', fontSize: 12, marginTop: 14 }}>İlk girişte internet gerekir; sonrasında müşteri ve ürün listesi cihazda saklanır.</Text>
      </KeyboardAvoidingView>
    </SafeAreaView></SafeAreaProvider>
  );
}

function Customers({ data, queue, onPick }) {
  const [q, setQ] = useState('');
  const list = useMemo(() => {
    const t = q.toLocaleLowerCase('tr');
    return data.list.filter((c) => !t || c.title.toLocaleLowerCase('tr').includes(t) || c.code.includes(t));
  }, [q, data]);
  const pendingBy = useMemo(() => {
    const m = {};
    queue.filter((i) => i.status === 'pending').forEach((i) => { m[i.payload.account_id] = (m[i.payload.account_id] || 0) + (i.meta?.estimate || 0); });
    return m;
  }, [queue]);
  return (
    <View style={{ flex: 1 }}>
      <TextInput placeholder="Müşteri ara" value={q} onChangeText={setQ} style={[s.input, { margin: 12 }]} />
      <Text style={s.mutedSmall}>  {list.length} müşteri · son güncelleme {fmtTime(data.syncedAt)}</Text>
      <FlatList data={list} keyExtractor={(c) => String(c.id)} contentContainerStyle={{ padding: 12 }}
        renderItem={({ item: c }) => {
          const [label, color] = RISK[c.risk_state] || RISK.ok;
          return (
            <Pressable style={s.card} onPress={() => onPick(c)}>
              <Text style={{ fontWeight: '700', color: C.ink }}>{c.title}</Text>
              <Text style={s.mutedSmall}>{c.code} · {c.district} / {c.city}</Text>
              <View style={s.rowBetween}>
                <Text>Bakiye: <Text style={{ fontWeight: '700' }}>{tl(c.balance)}</Text></Text>
                <Text style={{ color, fontWeight: '700' }}>{label}</Text>
              </View>
              <Text style={s.mutedSmall}>
                Limit: {c.risk_unlimited ? 'limitsiz' : c.risk_limit ? tl(c.risk_limit) : 'tanımsız'}
                {c.available !== null && !c.risk_unlimited ? ' · Kullanılabilir: ' + tl(Number(c.available) - (pendingBy[c.id] || 0)) : ''}
                {Number(c.overdue) > 0 ? ' · Vadesi geçen: ' + tl(c.overdue) : ''}
              </Text>
              {c.blocked && <Text style={{ color: C.bad, marginTop: 4 }}>{c.block_reason}</Text>}
            </Pressable>
          );
        }} />
    </View>
  );
}

function OrderEntry({ customer, products, queue, onCancel, onSave }) {
  const [lines, setLines] = useState([]);
  const [q, setQ] = useState('');
  const [gd, setGd] = useState('0');
  const [notes, setNotes] = useState('');
  const results = useMemo(() => {
    if (q.length < 2) return [];
    const t = q.toLocaleLowerCase('tr');
    return products.list.filter((p) => p.name.toLocaleLowerCase('tr').includes(t) || p.code.toLowerCase().includes(t)).slice(0, 20);
  }, [q, products]);
  const est = estimate(lines.map((l) => ({ qty: l.qty || '0', price: unitPrice(l.product, l.unit) || '0', discount: l.discount, vat: l.product.vat_rate })), gd);
  const pendingSame = queue.filter((i) => i.status === 'pending' && i.payload.account_id === customer.id).reduce((a, i) => a + (i.meta?.estimate || 0), 0);
  const avail = customer.risk_unlimited || customer.available === null ? null : Number(customer.available) - pendingSame;
  const willNeedApproval = customer.blocked || customer.risk_state === 'undefined' || (avail !== null && est.total > avail);
  const add = (p) => { setLines([...lines, { product: p, unit: p.base_unit, qty: '1', discount: '0' }]); setQ(''); };
  const upd = (i, patch) => setLines(lines.map((l, j) => (j === i ? { ...l, ...patch } : l)));
  const valid = lines.length > 0 && lines.every((l) => Number(String(l.qty).replace(',', '.')) > 0 && unitPrice(l.product, l.unit) !== null);

  return (
    <ScrollView contentContainerStyle={{ padding: 12, paddingBottom: 40 }} keyboardShouldPersistTaps="handled">
      <View style={s.card}>
        <Text style={{ fontWeight: '800', fontSize: 16 }}>{customer.title}</Text>
        <Text style={s.mutedSmall}>Bakiye {tl(customer.balance)} · Risk {tl(customer.risk_total)} · {customer.risk_unlimited ? 'Limitsiz' : 'Limit ' + (customer.risk_limit ? tl(customer.risk_limit) : 'tanımsız')}</Text>
        {customer.blocked && <Text style={{ color: C.bad, fontWeight: '700', marginTop: 6 }}>Satış blokeli: {customer.block_reason}</Text>}
      </View>
      <TextInput placeholder="Ürün ara (kod veya ad, en az 2 harf)" value={q} onChangeText={setQ} style={s.input} />
      {results.map((p) => (
        <Pressable key={p.id} style={s.result} onPress={() => add(p)}>
          <Text style={{ fontWeight: '600' }}>{p.code} · {p.name}</Text>
          <Text style={s.mutedSmall}>{p.sale_price ? tl(p.sale_price) + ' / ' + p.base_unit : 'fiyat yok'} · stok {Object.values(p.stock || {}).reduce((a, b) => a + Number(b), 0).toLocaleString('tr-TR')} {p.base_unit}</Text>
        </Pressable>
      ))}
      {lines.map((l, i) => (
        <View key={i} style={s.card}>
          <View style={s.rowBetween}><Text style={{ fontWeight: '700', flex: 1 }}>{l.product.name}</Text><Pressable onPress={() => setLines(lines.filter((_, j) => j !== i))}><Text style={{ color: C.bad }}>Sil</Text></Pressable></View>
          <View style={[s.row, { marginTop: 8 }]}>
            {Object.keys(l.product.units).map((u) => (
              <Pressable key={u} onPress={() => upd(i, { unit: u })} style={[s.chip, l.unit === u && { backgroundColor: C.brand, borderColor: C.brand }]}><Text style={{ color: l.unit === u ? '#fff' : C.ink }}>{u}</Text></Pressable>
            ))}
          </View>
          <View style={s.row}>
            <View style={{ flex: 1 }}><Field label="Miktar" value={l.qty} onChangeText={(v) => upd(i, { qty: v })} keyboardType="decimal-pad" /></View>
            <View style={{ width: 12 }} />
            <View style={{ flex: 1 }}><Field label="İskonto %" value={l.discount} onChangeText={(v) => upd(i, { discount: v })} keyboardType="decimal-pad" /></View>
          </View>
          <Text style={s.mutedSmall}>Birim fiyat {unitPrice(l.product, l.unit) ? tl(unitPrice(l.product, l.unit)) : 'yok'} / {l.unit} · KDV %{Number(l.product.vat_rate)}</Text>
        </View>
      ))}
      {lines.length > 0 && (
        <View style={s.card}>
          <Field label="Genel iskonto %" value={gd} onChangeText={setGd} keyboardType="decimal-pad" />
          <Field label="Not" value={notes} onChangeText={setNotes} />
          <Text>Matrah: {tl(est.net)}   KDV: {tl(est.vat)}</Text>
          <Text style={{ fontSize: 18, fontWeight: '800', marginTop: 4 }}>Tahmini toplam: {tl(est.total)}</Text>
          <Text style={s.mutedSmall}>Kesin tutar ve risk kontrolü sunucuda yapılır.</Text>
          {willNeedApproval && <Text style={{ color: C.warn, fontWeight: '700', marginTop: 6 }}>Bu sipariş büyük olasılıkla PATRON ONAYINA düşecek{avail !== null ? ' (kullanılabilir limit ' + tl(avail) + ')' : ''}.</Text>}
        </View>
      )}
      <View style={s.row}>
        <View style={{ flex: 1 }}><Btn label="Vazgeç" secondary onPress={onCancel} /></View>
        <View style={{ width: 12 }} />
        <View style={{ flex: 2 }}><Btn label="Siparişi kaydet" disabled={!valid} onPress={() => onSave({
          account_id: customer.id,
          order_date: new Date().toISOString().slice(0, 10),
          general_discount_rate: gd.replace(',', '.') || '0',
          notes,
          lines: lines.map((l) => ({ product_id: Number(l.product.id), unit: l.unit, qty: String(l.qty).replace(',', '.'), discount_rate: String(l.discount || '0').replace(',', '.') })),
        }, { customer: customer.title, estimate: est.total, lines: lines.length })} /></View>
      </View>
    </ScrollView>
  );
}

function Orders({ queue, onRetry }) {
  const label = (i) => {
    if (i.status === 'pending') return ['Gönderilmeyi bekliyor', C.warn];
    if (i.status === 'failed') return ['Reddedildi', C.bad];
    const st = i.server?.status;
    return [(i.server?.order_no || '') + ' · ' + (i.server?.status_label || 'Gönderildi'), st === 'pending_approval' ? C.warn : st === 'rejected' ? C.bad : C.ok];
  };
  return (
    <FlatList data={queue} keyExtractor={(i) => i.client_uuid} contentContainerStyle={{ padding: 12 }}
      ListHeaderComponent={queue.some((i) => i.status === 'failed') ? <Btn label="Reddedilenleri tekrar dene" secondary onPress={onRetry} /> : null}
      ListEmptyComponent={<Text style={s.mutedSmall}>Henüz sipariş yok.</Text>}
      renderItem={({ item: i }) => {
        const [l, color] = label(i);
        return (
          <View style={s.card}>
            <Text style={{ fontWeight: '700' }}>{i.meta?.customer}</Text>
            <Text style={s.mutedSmall}>{fmtTime(i.created_at)} · {i.meta?.lines} kalem · {i.server ? tl(i.server.grand_total) : '~' + tl(i.meta?.estimate)}</Text>
            <Text style={{ color, fontWeight: '700', marginTop: 4 }}>{l}</Text>
            {i.server?.approval_reason ? <Text style={s.mutedSmall}>{i.server.approval_reason}</Text> : null}
            {i.error && i.status !== 'sent' ? <Text style={{ color: C.bad, fontSize: 12 }}>{i.error}</Text> : null}
            <Text style={[s.mutedSmall, { fontSize: 10 }]}>Kimlik: {i.client_uuid}{i.duplicate ? ' (daha önce ulaşmış — tekrar kaydedilmedi)' : ''}</Text>
          </View>
        );
      }} />
  );
}

const Center = ({ children }) => <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center' }}>{children}</View>;
const Field = ({ label, ...p }) => (<View style={{ marginBottom: 10 }}><Text style={s.label}>{label}</Text><TextInput style={s.input} {...p} /></View>);
const Btn = ({ label, onPress, disabled, secondary }) => (
  <Pressable onPress={onPress} disabled={disabled} style={[s.btn, secondary && s.btn2, disabled && { opacity: 0.5 }]}>
    <Text style={{ color: secondary ? C.ink : '#fff', fontWeight: '700' }}>{label}</Text>
  </Pressable>
);
const Tab = ({ label, on, onPress }) => (
  <Pressable onPress={onPress} style={{ flex: 1, alignItems: 'center', paddingVertical: 12 }}>
    <Text style={{ color: on ? C.brand : C.muted, fontWeight: on ? '800' : '600' }}>{label}</Text>
  </Pressable>
);

const s = StyleSheet.create({
  header: { backgroundColor: C.nav, padding: 14, flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  hTitle: { color: '#fff', fontSize: 18, fontWeight: '800' },
  hSub: { color: '#d6d3d1', fontSize: 12, marginTop: 2 },
  syncBtn: { backgroundColor: C.brand, paddingHorizontal: 14, paddingVertical: 8, borderRadius: 8, minWidth: 70, alignItems: 'center' },
  offline: { backgroundColor: C.bad, padding: 8 },
  msg: { backgroundColor: '#fff7ed', padding: 10, borderBottomWidth: 1, borderColor: '#fed7aa' },
  card: { backgroundColor: '#fff', borderRadius: 10, padding: 12, marginBottom: 10, borderWidth: 1, borderColor: C.line },
  result: { backgroundColor: '#fff', padding: 10, borderBottomWidth: 1, borderColor: C.line },
  input: { backgroundColor: '#fff', borderWidth: 1, borderColor: '#d1d5db', borderRadius: 8, paddingHorizontal: 10, paddingVertical: 8, fontSize: 15, marginBottom: 6 },
  label: { fontSize: 12, color: C.muted, fontWeight: '600', marginBottom: 4 },
  mutedSmall: { color: C.muted, fontSize: 12, marginTop: 2 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginTop: 6 },
  row: { flexDirection: 'row', flexWrap: 'wrap', alignItems: 'flex-end' },
  chip: { borderWidth: 1, borderColor: C.line, borderRadius: 99, paddingHorizontal: 12, paddingVertical: 5, marginRight: 6, marginBottom: 6 },
  btn: { backgroundColor: C.brand, padding: 13, borderRadius: 9, alignItems: 'center', marginTop: 6 },
  btn2: { backgroundColor: '#fff', borderWidth: 1, borderColor: C.line },
  tabs: { flexDirection: 'row', borderTopWidth: 1, borderColor: C.line, backgroundColor: '#fff' },
});
