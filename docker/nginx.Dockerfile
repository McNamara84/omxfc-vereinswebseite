FROM nginx:1.31.11-alpine3.24-slim@sha256:16e1ee2677b0d3bd86f318c5d92e53e77fd84ee60a51313f712b805367059865 AS nginx

# Keep the reviewed Nginx release and apply Alpine fixes published since its image.
RUN apk upgrade --no-cache

COPY docker/nginx-gzip.conf /etc/nginx/conf.d/gzip.conf
