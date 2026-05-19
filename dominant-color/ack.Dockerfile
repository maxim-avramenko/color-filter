# ---------- BUILD STAGE ----------
FROM python:3.11-slim

ENV PYTHONPATH=/usr/local/lib/python3.11/site-packages

RUN apt-get update && apt-get install -y --no-install-recommends \
    build-essential \
    libvips-dev \
    libjpeg-dev \
    libpng-dev \
    libtiff-dev \
    libgif-dev \
    libwebp-dev \
    libffi-dev \
    python3-dev \
    && rm -rf /var/lib/apt/lists/*

RUN pip install --no-cache-dir pyvips numpy cffi

WORKDIR /app
COPY dominant.py .

CMD ["python3"]