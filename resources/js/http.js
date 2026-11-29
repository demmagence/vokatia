/**
 * Utilitas HTTP: request JSON/FormData dengan CSRF token Laravel.
 */
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * Mengirim FormData ke server dan mengembalikan { ok, status, data }.
 * Header Accept: application/json membuat Laravel mengembalikan error validasi/aturan bisnis sebagai JSON 422.
 */
export async function postForm(url, formData) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken(),
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: formData,
        credentials: 'same-origin',
    });

    let data = {};
    try {
        data = await response.json();
    } catch {
        data = { message: 'Terjadi kesalahan pada server. Silakan coba lagi.' };
    }

    // Ambil pesan validasi pertama bila ada (format error bawaan Laravel).
    if (!response.ok && data.errors) {
        data.message = Object.values(data.errors)[0]?.[0] ?? data.message;
    }

    return { ok: response.ok, status: response.status, data };
}
