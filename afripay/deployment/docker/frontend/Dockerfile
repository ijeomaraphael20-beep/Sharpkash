# =============================================================================
# AfriPay Frontend — Multi-Stage Production Build (Node 20 -> Nginx Alpine)
# =============================================================================

# Stage 1: Build React + TypeScript + Vite SPA
FROM node:20-alpine AS builder

WORKDIR /app

# Build-time API URL (override via docker-compose build args)
ARG VITE_API_URL=/api/v1
ENV VITE_API_URL=${VITE_API_URL}

# Install dependencies with deterministic lockfile when present
COPY package.json package-lock.json* ./
RUN if [ -f package-lock.json ]; then npm ci; else npm install; fi

# Copy application source and build optimized production bundle
COPY . .
RUN npm run build

# Stage 2: Serve static bundle via lightweight Nginx
FROM nginx:1.25-alpine AS runner

# Remove default Nginx site config
RUN rm -f /etc/nginx/conf.d/default.conf

# Configure SPA routing, asset caching, gzip, and healthcheck
RUN cat <<'EOF' > /etc/nginx/conf.d/default.conf
server {
    listen 80;
    listen [::]:80;
    server_name _;

    root /usr/share/nginx/html;
    index index.html;

    gzip on;
    gzip_vary on;
    gzip_min_length 256;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml image/svg+xml;

    location = /health {
        access_log off;
        add_header Content-Type text/plain;
        return 200 "ok\n";
    }

    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|webp|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
        try_files $uri =404;
    }

    location / {
        try_files $uri $uri/ /index.html;
    }
}
EOF

# Copy compiled static assets from build stage
COPY --from=builder /app/dist /usr/share/nginx/html

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD wget --no-verbose --tries=1 --spider http://127.0.0.1/health || exit 1

CMD ["nginx", "-g", "daemon off;"]
