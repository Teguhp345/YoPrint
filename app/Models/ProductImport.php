<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImport extends Model
{
    protected $fillable = [
        'original_filename',
        'stored_filename',
        'status',
        'total_rows',
        'processed_rows',
        'failed_rows',
        'error_message',
    ];
}
