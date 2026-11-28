<?php

namespace App\Contracts;

interface AiSummarizer
{
    /**
     * Ringkasi hasil deteksi duplikasi menggunakan AI.
     *
     * @param  array  $stats  Statistik deteksi (total baris, kelompok, dll.)
     * @param  array  $config  Konfigurasi analisis
     * @param  array  $samples  Sampel baris (maksimal 20)
     * @return array ['summary' => string|null, 'model' => string|null, 'error' => string|null]
     *
     * @throws \Throwable
     */
    public function summarize(array $stats, array $config, array $samples): array;
}
