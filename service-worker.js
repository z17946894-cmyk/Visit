const CACHE_NAME = "visit-cache-v2"; // naikkan versi supaya cache lama dibuang

// PENTING: sesuaikan daftar ini dengan file yang BENAR-BENAR ada di server kamu.
// Jangan masukkan halaman dinamis seperti loginn.php / registerr.php ke sini,
// karena isinya berubah-ubah (pesan error, CSRF, session) - kalau di-cache,
// user bisa melihat versi lama/basi dari halaman login.
const urlsToCache = ["/visit/", "/visit/assets/css/style.css"];

self.addEventListener("install", (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      // addAll bersifat "all or nothing" - kalau 1 saja gagal (404),
      // semuanya gagal. Makanya kita cache satu per satu dan lewati yang gagal,
      // supaya instalasi Service Worker tidak pernah rusak total.
      return Promise.all(
        urlsToCache.map((url) => {
          return cache.add(url).catch((err) => {
            console.warn("Gagal cache:", url, err);
          });
        }),
      );
    }),
  );
  self.skipWaiting();
});

self.addEventListener("activate", (event) => {
  // Bersihkan cache versi lama supaya tidak menumpuk
  event.waitUntil(
    caches
      .keys()
      .then((keys) =>
        Promise.all(
          keys
            .filter((key) => key !== CACHE_NAME)
            .map((key) => caches.delete(key)),
        ),
      ),
  );
  self.clients.claim();
});

self.addEventListener("fetch", (event) => {
  const { request } = event;

  // KUNCI PERBAIKAN:
  // Hanya proses request GET. Biarkan POST/PUT/DELETE (login, register,
  // form apapun) langsung ke jaringan tanpa dicampuri Service Worker.
  if (request.method !== "GET") {
    return; // tidak memanggil respondWith() -> browser tangani sendiri seperti biasa
  }

  // Jangan cache halaman dinamis (PHP dengan proses login/session)
  const url = new URL(request.url);
  const isDynamicPage =
    url.pathname.endsWith("loginn.php") ||
    url.pathname.endsWith("registerr.php") ||
    url.pathname.includes("/admin/");

  if (isDynamicPage) {
    return; // langsung ke jaringan, tidak lewat cache sama sekali
  }

  event.respondWith(
    caches.match(request).then((cached) => {
      return (
        cached ||
        fetch(request).catch(() => {
          // Kalau offline & tidak ada di cache, jangan bikin error keras
          return new Response("Offline", { status: 503 });
        })
      );
    }),
  );
});
