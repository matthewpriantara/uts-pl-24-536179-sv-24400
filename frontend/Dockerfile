# ==========================================
# Tahap 1: Builder (Node.js Alpine versi terkunci)
# ==========================================
FROM node:20.19.0-alpine3.21 AS builder

WORKDIR /app

# Layer Caching dependensi npm
COPY package.json package-lock.json ./
RUN npm ci

# Salin kode sumber frontend
COPY . .

# Argument build untuk URL API (bukan rahasia, dapat dioverride via docker build arg)
ARG VITE_API_BASE_URL=http://localhost:8000/api
ENV VITE_API_BASE_URL=${VITE_API_BASE_URL}

# Bangun aplikasi Vue.js menjadi aset statis di folder dist/
RUN npm run build

# ==========================================
# Tahap 2: Runner (Nginx Alpine versi terkunci, non-root)
# Bebas node_modules, hanya menyajikan berkas dist/
# ==========================================
FROM nginx@sha256:83cc137be6094da4a311e2882a048eb15d463ff06250f4c05dd611d27468bdce AS runner

# Patch paket OS Alpine terbaru untuk menutup CVE CRITICAL/HIGH pada base image
RUN apk update && apk upgrade --no-cache

# Salin hasil kompilasi statis dari builder dengan ownership non-root
COPY --from=builder --chown=nginx:nginx /app/dist /usr/share/nginx/html

# Salin konfigurasi Nginx SPA (listen port non-privileged 8080)
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

# Sesuaikan nginx.conf utama agar berjalan mulus sebagai user non-root (nginx)
RUN sed -i '/^user /d' /etc/nginx/nginx.conf \
    && sed -i 's|^pid .*;|pid /tmp/nginx.pid;|' /etc/nginx/nginx.conf \
    && chown -R nginx:nginx /var/cache/nginx /var/log/nginx /etc/nginx/conf.d

# Jalankan container sebagai user non-root (least privilege)
USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
