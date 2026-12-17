# Tugas 10 — OWASP ZAP Baseline

Matthew Hayunaji Priantara — 24/536179/SV/24400 — PLBB

Perbaikan: [a0dd131](https://github.com/matthewpriantara/uts-pl-24-536179-sv-24400/commit/a0dd131).

| Risiko (jenis alert) | Sebelum | Sesudah |
|---|---:|---:|
| High | 1 | 0 |
| Medium | 2 | 0 |
| Low | 6 | 3 |
| Informational | 2 | 2 |
| Total | 11 | 5 |

Target lokal: http://host.docker.internal:8081. Frontend localhost:8081, API localhost:8001. Gunakan `docker compose -f docker-compose.yml -f compose.zap.yml up -d --build db backend frontend` dari root repository. Pilihan port menjaga aplikasi mahasiswa lain pada 8080/8000 tetap berjalan.

PDF berisi analisis, screenshot proses Terminal macOS, Summary of Alerts kedua scan, perbaikan, tabel instance, dan alasan temuan tersisa. HTML/JSON adalah keluaran asli scanner. Baseline tanpa login hanya memeriksa permukaan publik frontend; bukan audit menyeluruh API atau fitur reservasi. Scan sebelum menggunakan kode awal 4cfc078 plus override port; sesudah memakai a0dd131. Pemindaian sama, hanya nama output yang berubah:

```sh
docker run --rm -v "$PWD":/zap/wrk/:rw -t ghcr.io/zaproxy/zaproxy:stable zap-baseline.py -t http://host.docker.internal:8081 -r zap-sebelum.html -J zap-sebelum.json -I
docker run --rm -v "$PWD":/zap/wrk/:rw -t ghcr.io/zaproxy/zaproxy:stable zap-baseline.py -t http://host.docker.internal:8081 -r zap-sesudah.html -J zap-sesudah.json -I
```

Jumlah WARN CLI 9→3 berbeda dari 11→5 jenis alert HTML karena varian rule 90004 digabung pada CLI. Nginx diperbarui 1.27.4→1.30.9 dan digest dipin; hilangnya alert versi pada ZAP bukan pembuktian seluruh CVE telah diuji.
