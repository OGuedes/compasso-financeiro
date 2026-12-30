# Site (React) servido pelo Caddy, com HTTPS automático (T-106). Contexto: ./web
FROM node:22-alpine AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
# Mesmo domínio: o site chama a API em /api/v1, sem CORS.
ENV VITE_API_URL=/api/v1
RUN npm run build

FROM caddy:2-alpine
COPY --from=build /app/dist /srv
COPY Caddyfile /etc/caddy/Caddyfile
