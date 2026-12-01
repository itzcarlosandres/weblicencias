<?php

namespace App\Services;

use App\Models\License;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LicenseService
{
    /** Import account credentials only after validating every CSV row. */
    public function importAccounts(Product $product, string $csv): array
    {
        $rows = preg_split('/\R/u', $csv);
        $accounts = [];
        foreach ($rows as $index => $line) {
            if (trim($line) === '') continue;
            $fields = str_getcsv($line, ',', '"', '');
            if (count($fields) !== 2 || trim($fields[0]) === '' || $fields[1] === '') {
                throw ValidationException::withMessages(['data.accounts' => 'La fila '.($index + 1).' debe contener usuario y contraseña en dos columnas CSV.']);
            }
            $username = trim($fields[0]);
            $fingerprint = hash_hmac('sha256', $username, config('app.key'));
            $accounts[$fingerprint] = ['username' => $username, 'password' => $fields[1]];
        }
        if (! count($accounts)) throw ValidationException::withMessages(['data.accounts' => 'Añade al menos una cuenta válida.']);

        return DB::transaction(function () use ($product, $accounts, $rows) {
            Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $imported = 0;
            foreach ($accounts as $fingerprint => $credentials) {
                if (License::where('product_id', $product->id)->where('account_fingerprint', $fingerprint)->exists()) continue;
                License::create([
                    'product_id' => $product->id, 'key' => 'account:'.Str::uuid(), 'delivery_type' => 'account',
                    'account_credentials' => $credentials, 'account_fingerprint' => $fingerprint, 'status' => 'available',
                ]);
                $imported++;
            }
            $product->update(['stock' => $this->getAvailableCount($product)]);
            return ['imported' => $imported, 'skipped' => count(array_filter($rows, fn ($row) => trim($row) !== '')) - $imported];
        });
    }
    public function getAvailableLicense(Product $product): ?License
    {
        return License::where('product_id', $product->id)
            ->where('status', 'available')
            ->first();
    }

    public function getAvailableCount(Product $product): int
    {
        return License::where('product_id', $product->id)
            ->where('status', 'available')
            ->count();
    }

    public function importLicenses(Product $product, array $keys): int
    {
        $imported = 0;

        foreach ($keys as $key) {
            $key = trim($key);
            if (empty($key)) continue;

            // Check for duplicates
            $exists = License::where('product_id', $product->id)
                ->where('key', $key)
                ->exists();

            if (!$exists) {
                License::create([
                    'product_id' => $product->id,
                    'key' => $key,
                    'status' => 'available',
                ]);
                $imported++;
            }
        }

        // Update product stock
        $product->update([
            'stock' => $this->getAvailableCount($product),
        ]);

        return $imported;
    }

    public function importFromCsv(Product $product, string $csvContent): int
    {
        $lines = explode("\n", $csvContent);
        $keys = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                // Handle CSV with or without headers
                $parts = str_getcsv($line);
                if (count($parts) > 0) {
                    $keys[] = $parts[0]; // First column is the key
                }
            }
        }

        return $this->importLicenses($product, $keys);
    }

    public function getLicensesStats(Product $product): array
    {
        $available = License::where('product_id', $product->id)
            ->where('status', 'available')
            ->count();

        $sold = License::where('product_id', $product->id)
            ->where('status', 'sold')
            ->count();

        $used = License::where('product_id', $product->id)
            ->where('status', 'used')
            ->count();

        return [
            'available' => $available,
            'sold' => $sold,
            'used' => $used,
            'total' => $available + $sold + $used,
        ];
    }
}
