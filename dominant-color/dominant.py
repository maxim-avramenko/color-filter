import pyvips
import numpy as np
import sys
import json
from collections import Counter

def extract_foreground_mask(image, k=2):
    """
    Создает маску foreground-пикселей с помощью k-means (quantize).
    Возвращает булев массив: True = объект, False = фон.
    """
    palette = image.quantize(n=k)

    arr = np.ndarray(
        buffer=palette.write_to_memory(),
        dtype=np.uint8,
        shape=[palette.height, palette.width, palette.bands]
    )

    pixels = arr.reshape(-1, 3)
    unique, counts = np.unique(pixels, axis=0, return_counts=True)
    bg_color = unique[np.argmax(counts)]

    orig_arr = np.ndarray(
        buffer=image.write_to_memory(),
        dtype=np.uint8,
        shape=[image.height, image.width, image.bands]
    )

    mask = ~(np.all(orig_arr == bg_color, axis=2))
    return mask

def rgb_to_hex(rgb):
    return "#{:02X}{:02X}{:02X}".format(*rgb)

def rgb_to_lab(rgb):
    """
    Конвертация RGB -> LAB через pyvips
    """
    arr = np.array([[rgb]], dtype=np.uint8)
    img = pyvips.Image.new_from_memory(arr.tobytes(), 1, 1, 3, "uchar")
    lab = img.colourspace("lab")
    lab_arr = np.ndarray(buffer=lab.write_to_memory(), dtype=np.uint8, shape=[1,1,3])
    return tuple(int(v) for v in lab_arr[0,0])

def get_dominant_colors(image_path, n_colors=5, thumb_size=200):
    """
    Возвращает список из n доминирующих цветов с RGB, HEX и LAB.
    """
    img = pyvips.Image.new_from_file(image_path, access="sequential").thumbnail_image(thumb_size)
    if img.bands == 4:
        img = img[:3]

    mask = extract_foreground_mask(img)

    arr = np.ndarray(
        buffer=img.write_to_memory(),
        dtype=np.uint8,
        shape=[img.height, img.width, img.bands]
    )

    fg_pixels = arr[mask]
    if fg_pixels.size == 0:
        fg_pixels = np.array([[255,255,255]], dtype=np.uint8)

    h = len(fg_pixels)
    fg_image = pyvips.Image.new_from_memory(fg_pixels.tobytes(), h, 1, 3, "uchar")
    palette = fg_image.quantize(n=n_colors)

    pal_arr = np.ndarray(
        buffer=palette.write_to_memory(),
        dtype=np.uint8,
        shape=[palette.height, palette.width, palette.bands]
    )

    unique = np.unique(pal_arr.reshape(-1,3), axis=0)
    results = []
    for color in unique[:n_colors]:
        rgb = tuple(int(c) for c in color)
        hex_code = rgb_to_hex(rgb)
        lab = rgb_to_lab(rgb)
        results.append({
            "rgb": rgb,
            "hex": hex_code,
            "lab": lab
        })
    return results

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("Usage: python dominant_color.py <image> [n_colors]")
        sys.exit(1)

    image_path = sys.argv[1]
    n = int(sys.argv[2]) if len(sys.argv) > 2 else 5

    colors = get_dominant_colors(image_path, n_colors=n)
    print(json.dumps(colors, indent=2))