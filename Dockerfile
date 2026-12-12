FROM php:8.3-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends ffmpeg nodejs python3 python3-venv ca-certificates && python3 -m venv /opt/yt && /opt/yt/bin/pip install --no-cache-dir --upgrade "yt-dlp[default]" && rm -rf /var/lib/apt/lists/*
ENV PATH="/opt/yt/bin:$PATH"
WORKDIR /app
COPY index.php .
CMD ["sh","-c","php -S 0.0.0.0:${PORT:-10000} index.php"]
