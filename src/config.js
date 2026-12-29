// Konfigurasi terpusat untuk aplikasi frontend FlipPlay.
// Base URL API dapat dioverride melalui window.__ENV__.API_BASE_URL
// atau nilai default lokal Laravel (`php artisan serve`).
window.FLIPPLAY_CONFIG = {
  API_BASE_URL:
    window.__ENV__?.API_BASE_URL ||
    "http://127.0.0.1:8000/api",
};
