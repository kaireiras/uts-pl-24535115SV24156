# Stage 1: Build Vue dengan Node 22 Slim terkunci (mendukung Vite 8 & Rolldown)
FROM node:22.14.0-slim AS build
WORKDIR /app
COPY package.json ./
RUN npm install
COPY . .
RUN npm run build

# Stage 2: Serve dengan Nginx Unprivileged Alpine versi terkunci (non-root)
FROM nginxinc/nginx-unprivileged:1.27.4-alpine

USER root
RUN apk update && apk upgrade --no-cache

COPY --from=build --chown=nginx:nginx /app/dist /usr/share/nginx/html
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

EXPOSE 8080

USER nginx

CMD ["nginx", "-g", "daemon off;"]
