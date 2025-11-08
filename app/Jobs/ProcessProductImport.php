<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\ProductImport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessProductImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $import;

    /**
     * Create a new job instance.
     */
    public function __construct(ProductImport $import)
    {
        $this->import = $import;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Update status jadi processing
        $this->import->update([
            'status' => 'processing',
        ]);

        $path = 'imports/' . $this->import->stored_filename;

        if (!Storage::exists($path)) {
            $this->import->update([
                'status' => 'failed',
                'error_message' => 'File not found in storage',
            ]);

            return;
        }

        $fullPath = Storage::path($path);

        if (!file_exists($fullPath)) {
            $this->import->update([
                'status' => 'failed',
                'error_message' => 'File path invalid',
            ]);
            return;
        }

        $handle = fopen($fullPath, 'r');

        if (!$handle) {
            $this->import->update([
                'status' => 'failed',
                'error_message' => 'Unable to open file',
            ]);
            return;
        }

        $header = null;
        $total = 0;
        $processed = 0;
        $failed = 0;

        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            // Skip baris kosong
            if ($row === [null] || count($row) === 0) {
                continue;
            }
            // Baris pertama sebagai header
            if ($header === null) {
                $header = $row;
                continue;
            }

            $total++;

            try {
                $data = $this->mapRowToData($header, $row);

                $data = $this->cleanData($data);

                Product::updateOrCreate(
                    ['unique_key' => $data['unique_key']],
                    [
                        'product_title'          => $data['product_title'],
                        'product_description'    => $data['product_description'],
                        'style'                  => $data['style'],
                        'sanmar_mainframe_color' => $data['sanmar_mainframe_color'],
                        'size'                   => $data['size'],
                        'color_name'             => $data['color_name'],
                        'piece_price'            => $data['piece_price'],
                    ]
                );

                $processed++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error('Import row failed', [
                    'import_id' => $this->import->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        fclose($handle);

        $this->import->update([
            'status'         => 'completed',
            'total_rows'     => $total,
            'processed_rows' => $processed,
            'failed_rows'    => $failed,
        ]);
    }

    protected function mapRowToData(array $header, array $row): array
    {
        $mapped = [];

        foreach ($header as $index => $col) {
            $key = trim($col);

            $value = $row[$index] ?? null;

            switch ($key) {
                case 'UNIQUE_KEY':
                    $mapped['unique_key'] = $value;
                    break;
                case 'PRODUCT_TITLE':
                    $mapped['product_title'] = $value;
                    break;
                case 'PRODUCT_DESCRIPTION':
                    $mapped['product_description'] = $value;
                    break;
                case 'STYLE#':
                    $mapped['style'] = $value;
                    break;
                case 'SANMAR_MAINFRAME_COLOR':
                    $mapped['sanmar_mainframe_color'] = $value;
                    break;
                case 'SIZE':
                    $mapped['size'] = $value;
                    break;
                case 'COLOR_NAME':
                    $mapped['color_name'] = $value;
                    break;
                case 'PIECE_PRICE':
                    $mapped['piece_price'] = is_numeric($value) ? (float) $value : null;
                    break;
                default:
                    break;
            }
        }

        return $mapped;
    }
    
    protected function cleanData(array $data): array
    {
        foreach ($data as $k => $v) {
            if (is_string($v)) {
                $data[$k] = iconv('UTF-8', 'UTF-8//IGNORE', $v);
            }
        }

        return $data;
    }
}
