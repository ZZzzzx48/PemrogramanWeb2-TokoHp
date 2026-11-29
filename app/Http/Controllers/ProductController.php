<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use App\Exports\ProductsExport;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Ambil parameter sorting dari URL
        $sort = $request->get('sort', 'id');
        $direction = $request->get('direction', 'asc');

        // Whitelist kolom yang boleh di-sort (mencegah SQL injection)
        $allowedSorts = ['id', 'nama_barang', 'harga', 'stok'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'id';
        }
        if (!in_array($direction, ['asc', 'desc'])) {
            $direction = 'asc';
        }

        // Data tabel dengan sorting + pagination
        $products = \App\Models\Product::orderBy($sort, $direction)->paginate(10);

        // Data grafik (semua produk, tanpa pagination)
        $allProducts = \App\Models\Product::all();
        $chartLabels = $allProducts->pluck('nama_barang')->toArray();
        $chartStok   = $allProducts->pluck('stok')->toArray();
        $statusTersedia    = $allProducts->where('stok', '>', 5)->count();
        $statusHampirHabis = $allProducts->whereBetween('stok', [1, 5])->count();
        $statusHabis       = $allProducts->where('stok', 0)->count();

        return view('products.index', compact(
            'products',
            'chartLabels',
            'chartStok',
            'statusTersedia',
            'statusHampirHabis',
            'statusHabis',
            'sort',
            'direction'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required',
            'harga'       => 'required|numeric',
            'stok'        => 'required|numeric',
            'deskripsi'   => 'required',
            'foto'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048'
        ]);

        $data = $request->all();

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('product-photos', 'public');
        }

        \App\Models\Product::create($data);

        return redirect()
            ->route('products.index')
            ->with('success', 'barang berhasil ditambahkan');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'nama_barang' => 'required',
            'harga'       => 'required|numeric',
            'stok'        => 'required|numeric',
            'deskripsi'   => 'required',
            'foto'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048'
        ]);

        $product = \App\Models\Product::findOrFail($id);
        $data = $request->all();

        if ($request->hasFile('foto')) {
            if ($product->foto && Storage::disk('public')->exists($product->foto)) {
                Storage::disk('public')->delete($product->foto);
            }
            $data['foto'] = $request->file('foto')->store('product-photos', 'public');
        }

        $product->update($data);

        return redirect()
            ->route('products.index')
            ->with('success', 'barang berhasil diupdate');
    }

    /**
     * Remove the specified resource from storage (soft delete).
     */
    public function destroy(string $id)
    {
        $product = \App\Models\Product::findOrFail($id);
        $product->delete(); // Soft delete — foto tetap aman

        return redirect()
            ->route('products.index')
            ->with('success', 'barang berhasil dihapus');
    }

    /**
     * Tampilkan daftar produk yang terhapus (sampah).
     */
    public function trash()
    {
        $products = \App\Models\Product::onlyTrashed()
            ->latest('deleted_at')
            ->paginate(10);

        return view('products.trash', compact('products'));
    }

    /**
     * Pulihkan produk yang terhapus.
     */
    public function restore($id)
    {
        $product = \App\Models\Product::onlyTrashed()->findOrFail($id);
        $product->restore();

        return redirect()->route('products.trash')
            ->with('success', 'Produk berhasil dipulihkan!');
    }

    /**
     * Hapus produk secara permanen.
     */
    public function forceDelete($id)
    {
        $product = \App\Models\Product::onlyTrashed()->findOrFail($id);

        // Hapus file foto dari storage (baru di sini karena permanen)
        if ($product->foto && Storage::disk('public')->exists($product->foto)) {
            Storage::disk('public')->delete($product->foto);
        }

        $product->forceDelete();

        return redirect()->route('products.trash')
            ->with('success', 'Produk berhasil dihapus permanen!');
    }

    /**
     * Download laporan PDF semua produk.
     */
    public function downloadPdf()
    {
        $products = \App\Models\Product::all();
        $pdf = Pdf::loadView('products.product_pdf', compact('products'));
        return $pdf->download('Laporan-Data-Product-MyToko.pdf');
    }

    /**
     * Export produk ke Excel (.xlsx).
     */
    public function exportExcel()
    {
        return Excel::download(new ProductsExport, 'Laporan-Produk-MyStok.xlsx');
    }
}
