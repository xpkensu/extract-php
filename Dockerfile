FROM node:22-bookworm-slim AS js
FROM php:8.3-cli-bookworm
COPY --from=js /usr/local/bin/node /usr/local/bin/node
RUN apt-get update && apt-get install -y --no-install-recommends ffmpeg python3 python3-venv ca-certificates && python3 -m venv /opt/yt && /opt/yt/bin/pip install --no-cache-dir --upgrade "yt-dlp[default]" && rm -rf /var/lib/apt/lists/*
ENV PATH="/opt/yt/bin:$PATH"
RUN node --version && yt-dlp --version && python3 --version && /opt/yt/bin/python -c "import yt_dlp_ejs" && ffmpeg -v error -f lavfi -i sine=frequency=440:duration=1 -c:a libmp3lame -y /tmp/smoke.mp3 && test -s /tmp/smoke.mp3 && rm /tmp/smoke.mp3
WORKDIR /app
COPY index.php .
RUN php -l index.php
CMD ["sh","-c","php -S 0.0.0.0:${PORT:-10000} index.php"]
