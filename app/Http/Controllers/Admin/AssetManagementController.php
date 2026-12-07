<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Category;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** F-02 Kelola aset dan kategori (Admin Sarpras dan Super Admin). */
class AssetManagementController extends Controller
{
    public function index(Request $request)
    {
        $assets = Asset::with('category')
            ->when($request->input('type'), fn ($query, $type) => $query->where('type', $type))
            ->when($request->input('q'), fn ($query, $term) => $query->where(fn ($query) => $query
                ->where('code', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('admin.assets.index', compact('assets', 'categories'));
    }

    public function create()
    {
        return view('admin.assets.form', ['asset' => new Asset(['type' => Asset::PRASARANA, 'condition_status' => 'baik', 'stock' => 1]), 'categories' => Category::orderBy('name')->get()]);
    }

    public function edit(Asset $asset)
    {
        return view('admin.assets.form', ['asset' => $asset, 'categories' => Category::orderBy('name')->get(), 'borrowed' => $this->borrowedNow($asset)]);
    }

    /** Unit yang sedang dipinjam (Ongoing) saat ini. */
    private function borrowedNow(Asset $asset): int
    {
        return (int) BookingDetail::where('asset_id', $asset->id)
            ->whereHas('booking', fn ($query) => $query->where('status', Booking::ONGOING))
            ->sum('quantity');
    }

    public function store(Request $request)
    {
        $data = $this->validatedAsset($request);
        $category = Category::findOrFail($data['category_id']);
        if ($category->type !== $data['type']) {
            return back()->withErrors(['category_id' => 'Kategori harus sesuai dengan jenis aset.'])->withInput();
        }

        $asset = Asset::create($this->assetAttributes($data, $request));
        Notifier::log(null, $request->user(), 'asset_created', "Aset {$asset->code} ditambahkan.");

        return redirect()->route('admin.assets.index')->with('success', 'Aset berhasil ditambahkan.');
    }

    public function update(Request $request, Asset $asset)
    {
        $data = $this->validatedAsset($request, $asset);
        $category = Category::findOrFail($data['category_id']);
        if ($category->type !== $data['type']) {
            return back()->withErrors(['category_id' => 'Kategori harus sesuai dengan jenis aset.'])->withInput();
        }

        $hasActiveBookings = $asset->details()->whereHas('booking', fn ($query) => $query->whereIn('status', Booking::ACTIVE))->exists();
        if ($hasActiveBookings && $asset->type !== $data['type']) {
            return back()->withErrors(['type' => 'Jenis aset tidak dapat diubah selama ada pengajuan aktif.'])->withInput();
        }

        if ($data['type'] === Asset::SARANA) {
            $borrowed = $this->borrowedNow($asset);
            if ($data['stock'] < $borrowed) {
                return back()->withErrors(['stock' => "Stok tidak boleh kurang dari unit yang sedang dipinjam ({$borrowed})."])->withInput();
            }
        }

        $oldPhoto = $asset->photo_path;
        $asset->update($this->assetAttributes($data, $request, $asset));
        if ($request->hasFile('photo') && $oldPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }
        Notifier::log(null, $request->user(), 'asset_updated', "Aset {$asset->code} diperbarui.");

        return redirect()->route('admin.assets.index')->with('success', 'Aset berhasil diperbarui.');
    }

    public function destroy(Request $request, Asset $asset)
    {
        if ($asset->details()->whereHas('booking', fn ($query) => $query->whereIn('status', Booking::ACTIVE))->exists()) {
            return back()->with('error', 'Aset dengan pengajuan aktif tidak dapat dihapus.');
        }

        $asset->delete();
        if ($asset->photo_path) {
            Storage::disk('public')->delete($asset->photo_path);
        }
        Notifier::log(null, $request->user(), 'asset_deleted', "Aset {$asset->code} dihapus.");

        return redirect()->route('admin.assets.index')->with('success', 'Aset berhasil dihapus.');
    }

    public function categories()
    {
        $categories = Category::withCount('assets')->orderBy('name')->get();

        return view('admin.assets.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('categories')->where('type', $request->input('type'))],
            'type' => ['required', Rule::in([Asset::PRASARANA, Asset::SARANA])],
        ]);
        $category = Category::create($data);
        Notifier::log(null, $request->user(), 'category_created', "Kategori {$category->name} ditambahkan.");

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('categories')->where('type', $request->input('type'))->ignore($category->id)],
            'type' => ['required', Rule::in([Asset::PRASARANA, Asset::SARANA])],
        ]);
        if ($category->assets()->exists() && $category->type !== $data['type']) {
            return back()->withErrors(['type' => 'Jenis kategori tidak dapat diubah selama masih digunakan aset.'])->withInput();
        }
        $category->update($data);
        Notifier::log(null, $request->user(), 'category_updated', "Kategori {$category->name} diperbarui.");

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroyCategory(Request $request, Category $category)
    {
        if ($category->assets()->exists()) {
            return back()->with('error', 'Kategori yang masih digunakan aset tidak dapat dihapus.');
        }
        $name = $category->name;
        $category->delete();
        Notifier::log(null, $request->user(), 'category_deleted', "Kategori {$name} dihapus.");

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil dihapus.');
    }

    private function validatedAsset(Request $request, ?Asset $asset = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('assets', 'code')->ignore($asset?->id)],
            'name' => ['required', 'string', 'max:100'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'type' => ['required', Rule::in([Asset::PRASARANA, Asset::SARANA])],
            'capacity' => ['nullable', 'integer', 'min:1', 'required_if:type,prasarana'],
            'stock' => ['nullable', 'integer', 'min:1', 'required_if:type,sarana'],
            'location' => ['nullable', 'string', 'max:100'],
            'condition_status' => ['required', Rule::in(['baik', 'maintenance', 'rusak'])],
            'description' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:' . config('sarpras.asset_photo_max_kilobytes')],
        ]);
    }

    private function assetAttributes(array $data, Request $request, ?Asset $asset = null): array
    {
        $photoPath = $asset?->photo_path;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('assets', 'public');
        }

        return [
            'code' => $data['code'],
            'name' => $data['name'],
            'category_id' => $data['category_id'],
            'type' => $data['type'],
            'capacity' => $data['type'] === Asset::PRASARANA ? $data['capacity'] : null,
            'stock' => $data['type'] === Asset::SARANA ? $data['stock'] : 1,
            'location' => $data['location'] ?? null,
            'condition_status' => $data['condition_status'],
            'description' => $data['description'] ?? null,
            'photo_path' => $photoPath,
        ];
    }
}
