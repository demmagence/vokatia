/**
 * Kompresi foto di sisi klien sebelum diunggah.
 *
 * Foto kamera HP bisa berukuran 3-8 MB. Dengan resize ke sisi terpanjang 1280px dan
 * kualitas JPEG 0.8, ukuran turun menjadi ~150-400 KB sehingga hemat kuota siswa
 * dan lolos validasi server (maks 2 MB).
 *
 * @param {File} file
 * @param {number} maxSize Panjang sisi terpanjang (px)
 * @param {number} quality Kualitas JPEG 0-1
 * @returns {Promise<File>}
 */
export async function compressImage(file, maxSize = 1280, quality = 0.8) {
    if (!file || !file.type.startsWith('image/')) {
        return file;
    }

    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, maxSize / Math.max(bitmap.width, bitmap.height));
    const width = Math.round(bitmap.width * scale);
    const height = Math.round(bitmap.height * scale);

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    canvas.getContext('2d').drawImage(bitmap, 0, 0, width, height);
    bitmap.close();

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));

    // Gunakan hasil kompresi hanya bila memang lebih kecil.
    if (!blob || blob.size >= file.size) {
        return file;
    }

    const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';

    return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
}

/**
 * Mengganti isi <input type="file"> dengan file hasil kompresi agar ikut terkirim pada submit form biasa.
 *
 * @param {HTMLInputElement} input
 * @param {File} file
 */
export function replaceInputFile(input, file) {
    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;
}

/**
 * Format ukuran file untuk ditampilkan (mis. "245 KB").
 */
export function formatBytes(bytes) {
    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}
