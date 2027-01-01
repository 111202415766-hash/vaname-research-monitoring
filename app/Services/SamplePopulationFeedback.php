<?php

namespace App\Services;

class SamplePopulationFeedback
{
    /**
     * @return array{sample_count: ?int, proportion_percent: ?float, high_warning: bool, error: ?string}
     */
    public function assess(mixed $sampleCount, ?int $population, ?float $warningThreshold, string $parameter): array
    {
        $label = strtolower($parameter);
        $count = $this->parseInteger($sampleCount);
        if ($count === null || $count < 1) {
            return [
                'sample_count' => null,
                'proportion_percent' => null,
                'high_warning' => false,
                'error' => 'Jumlah sampel ' . $label . ' wajib berupa bilangan bulat positif.',
            ];
        }

        if ($population !== null && $count > $population) {
            return [
                'sample_count' => $count,
                'proportion_percent' => $population > 0 ? (float) ($count / $population * 100) : null,
                'high_warning' => false,
                'error' => 'Jumlah sampel ' . $label . ' (' . $count . ' ekor) tidak boleh melebihi jumlah populasi (' . $population . ' ekor). Silakan periksa kembali data.',
            ];
        }

        $proportion = $population !== null && $population > 0
            ? (float) ($count / $population * 100)
            : null;

        return [
            'sample_count' => $count,
            'proportion_percent' => $proportion,
            'high_warning' => $proportion !== null
                && $warningThreshold !== null
                && $proportion >= $warningThreshold,
            'error' => null,
        ];
    }

    private function parseInteger(mixed $value): ?int
    {
        if (!is_scalar($value) || !preg_match('/^\d+$/D', (string) $value)) {
            return null;
        }

        $normalized = ltrim((string) $value, '0');
        $integer = filter_var($normalized === '' ? '0' : $normalized, FILTER_VALIDATE_INT);

        return $integer === false ? null : $integer;
    }
}
