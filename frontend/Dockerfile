# Tahap 1: Kompilasi aset Vue dengan Node.js versi terkunci
FROM node:22.23.5-alpine3.25 AS builder

WORKDIR /app

# Salin definisi dependensi dan pasang paket secara deterministik
COPY package*.json ./
RUN npm ci

# Salin seluruh kode frontend
COPY . ./

# Build aplikasi Vue untuk tahap produksi
ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=$VITE_API_BASE_URL
RUN npm run build

# Tahap 2: Penyajian aplikasi via Nginx versi terkunci dengan user non-root
FROM nginx:1.31.10-alpine AS runner

# Terapkan pembaruan keamanan paket OS dan sesuaikan izin runtime non-root
RUN apk upgrade --no-cache \
    && sed -i '/^user /d' /etc/nginx/nginx.conf \
    && sed -i 's|/run/nginx.pid|/tmp/nginx.pid|' /etc/nginx/nginx.conf \
    && chown -R nginx:nginx /var/cache/nginx /var/log/nginx /etc/nginx/conf.d

# Salin konfigurasi Nginx dan hasil build dengan kepemilikan nginx
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf
COPY --chown=nginx:nginx --from=builder /app/dist /usr/share/nginx/html

USER nginx

# Expose port unprivileged HTTP (8080)
EXPOSE 8080

# Jalankan Nginx di foreground
CMD ["nginx", "-g", "daemon off;"]
