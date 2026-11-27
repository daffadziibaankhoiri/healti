<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * Lapisan kedua anti-XSS: tag HTML dibuang dari semua input teks sebelum divalidasi dan disimpan,
 * jadi `<script>` tidak pernah masuk database. Lapisan pertama tetap escape `{{ }}` di Blade.
 *
 * Hanya pola tag sungguhan (`<huruf`, `</`, `<!`) yang dibuang, supaya teks seperti "<5 tahun" tetap utuh.
 */
class BersihkanInputHtml extends TransformsRequest
{
    /**
     * Password di-hash dan tidak pernah ditampilkan, jadi tidak diubah.
     *
     * @var list<string>
     */
    protected array $kecuali = ['password', 'password_confirmation', 'current_password'];

    protected function transform($key, $value): mixed
    {
        if (! is_string($value) || in_array($key, $this->kecuali, true)) {
            return $value;
        }

        $tanpaBlokScript = preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', '', $value) ?? $value;

        // Browser hanya membaca tag bila `<` langsung diikuti huruf, `/`, atau `!`.
        return preg_replace('#<(?:/|!|[a-z])[^>]*>?#i', '', $tanpaBlokScript) ?? $tanpaBlokScript;
    }
}
