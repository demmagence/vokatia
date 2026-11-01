<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Dilempar oleh Service Class ketika sebuah aturan bisnis dilanggar
 * (mis. jurnal melewati batas H+2, presensi ganda, di luar radius).
 *
 * Exception ini merender dirinya sendiri, sehingga controller tetap tipis:
 * - request AJAX/JSON  -> HTTP 422 berisi pesan + konteks tambahan,
 * - request form biasa -> kembali ke halaman sebelumnya dengan pesan error.
 */
class BusinessRuleException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $context  Data tambahan untuk klien (mis. jarak dalam meter)
     */
    public function __construct(string $message, private readonly array $context = [])
    {
        parent::__construct($message);
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return $this->context;
    }

    /**
     * Mengubah exception menjadi respons HTTP yang ramah pengguna.
     */
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage(), ...$this->context], 422);
        }

        return back()->withInput()->withErrors(['business' => $this->getMessage()]);
    }
}
