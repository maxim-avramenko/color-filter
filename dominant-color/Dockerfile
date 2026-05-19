FROM python:3.11-slim

# Устанавливаем зависимости для сборки
RUN apt-get update && apt-get install -y --no-install-recommends \
    build-essential \
    cmake \
    git \
    pkg-config \
    libjpeg-dev \
    libpng-dev \
    libtiff-dev \
    libgif-dev \
    libwebp-dev \
    libexif-dev \
    libxml2-dev \
    glib-2.0 \
    libglib2.0-dev \
    gobject-introspection \
    python3-dev \
    libffi-dev \
    && rm -rf /var/lib/apt/lists/*

# Скачиваем исходники libvips
WORKDIR /usr/local/src
RUN git clone --branch v8.17.3 https://github.com/libvips/libvips.git

# Сборка libvips
WORKDIR /usr/local/src/libvips
RUN ./autogen.sh && \
    ./configure --prefix=/usr/local --enable-debug=no --enable-introspection=yes && \
    make -j$(nproc) && \
    make install && \
    ldconfig

# Устанавливаем Python-пакеты
RUN pip install --no-cache-dir pyvips numpy cffi

WORKDIR /app
COPY dominant_color.py .
COPY dominant.py .

CMD ["python3"]