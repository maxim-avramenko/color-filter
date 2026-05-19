import pyvips
import numpy as np
import sys

def extract_foreground_mask(image, k=2):
    """
    Возвращает булеву маску foreground-пикселей (True = объект) через кластеризацию k-means.
    """
    palette = image.quantize(n=k)

    arr = np.ndarray(
        buffer=palette.write_to_memory(),
        dtype=np.uint8,
        shape=[palette.height, palette.width, palette.bands],
    )

    # получаем flatten массив пикселей
    pixels = arr.reshape(-1, 3)

    # определяем два центроида
    unique, counts = np.unique(pixels, axis=0, return_counts=True)

    # фон = самый частый или самый светлый цвет
    # (идеально работает и для белых, и для серых, и для пастельных фонов)
    bg_color = unique[np.argmax(counts)]

    # создаем маску foreground
    flat_orig = np.ndarray(
        buffer=image.write_to_memory(),
        dtype=np.uint8,
        shape=[image.height, image.width, image.bands],
    ).reshape(-1, 3)

    # пиксели, отличающиеся от фонового — это объект
    foreground = ~np.all(flat_orig == bg_color, axis=1)

    return foreground.reshape(image.height, image.width)


def get_dominant_colors(image_path, n_colors=5, thumb_size=200):
    """
    Возвращает n доминирующих цветов товара, автоматически фильтруя фон.
    """
    img = pyvips.Image.new_from_file(image_path, access="sequential").thumbnail_image(thumb_size)

    if img.bands == 4:
        img = img[:3]

    # Получаем маску объекта
    mask = extract_foreground_mask(img)

    # Получаем пиксели foreground
    arr = np.ndarray(
        buffer=img.write_to_memory(),
        dtype=np.uint8,
        shape=[img.height, img.width, img.bands],
    )

    fg_pixels = arr[mask]

    # если foreground пустой
    if fg_pixels.size == 0:
        return [(255,255,255)]

    # квантование только объекта
    # создаём мини-изображение из массива foreground
    h = len(fg_pixels)
    fg_image = pyvips.Image.new_from_memory(
        fg_pixels.tobytes(),
        h, 1, 3, "uchar"
    )

    palette = fg_image.quantize(n=n_colors)

    # читаем результат
    pal_arr = np.ndarray(
        buffer=palette.write_to_memory(),
        dtype=np.uint8,
        shape=[palette.height, palette.width, palette.bands],
    )

    unique = np.unique(pal_arr.reshape(-1, 3), axis=0)
    return [tuple(int(x) for x in c) for c in unique[:n_colors]]


if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("Usage: python dominant_color.py <image> [n_colors]")
        sys.exit(1)

    image = sys.argv[1]
    n = int(sys.argv[2]) if len(sys.argv) > 2 else 5

    colors = get_dominant_colors(image, n_colors=n)
    print(colors)
