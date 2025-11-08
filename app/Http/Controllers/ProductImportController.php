<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessProductImport;
use App\Models\ProductImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Http\Resources\ProductImportResource;


class ProductImportController extends Controller
{
    /**
     * Halaman utama: upload + list history
     */
    public function index()
    {
        $imports = ProductImport::orderBy('created_at', 'desc')->get();
        return view('product_import.index', compact('imports'));
    }

    /**
     * Handle upload CSV
     */
    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt',
        ]);

        $file = $request->file('file');

        $storedName = time() . '_' . $file->getClientOriginalName();

        $file->storeAs('imports', $storedName);

        $import = ProductImport::create([
            'original_filename' => $file->getClientOriginalName(),
            'stored_filename' => $storedName,
            'status' => 'pending',
        ]);

        ProcessProductImport::dispatch($import);

        return redirect()->route('product_import.index')
            ->with('success', 'File upload berhasil, sedang diproses di background.');
    }

    /**
     * Endpoint untuk polling status (JSON)
     */
    public function status()
    {
        $imports = ProductImport::orderBy('created_at', 'desc')->get();

        // Resource collection → otomatis bungkus dalam { data: [...] }
        return ProductImportResource::collection($imports);
    }
}
