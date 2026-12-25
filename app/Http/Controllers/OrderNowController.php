<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Product;
use App\Models\OngkosKirim;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OrderNowController extends Controller
{
    public function index(Request $request, Branch $branch = null)
    {
        $query = Product::query()->where('is_active', true)->where('is_public', true);

        $perpage = (int) $request->get('per_page', 100);
        $allowedSorts = ['random', 'name', 'price', 'stock', 'created_at', 'updated_at'];
        $sortBy = $request->get('sort_by', 'updated_at');
        if (! in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'updated_at';
        }
        $sortDirection = $request->get('sort_direction', 'desc') === 'asc' ? 'asc' : 'desc';

        if (!$branch) {
            $storeId = (int) $request->get('store', 1);
            $branch = Branch::with('partner')
                ->where('is_active', true)
                ->find($storeId);
        } else {
            $branch->load('partner');
            if (!$branch->is_active) {
                return redirect()->route('partner.index');
            }
        }

        if (!$branch) {
            return redirect()->route('partner.index');
        }

        $storeId = $branch?->id ?? 1;

        $query->where('branch_id', $storeId);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('categories')) {
            $categoryIds = explode(',', $request->categories);
            $query->whereHas('categories', function ($q) use ($categoryIds) {
                $q->whereIn('categories.id', $categoryIds);
            });
        }

        if ($request->filled('brands')) {
            $brandIds = explode(',', $request->brands);
            $query->whereIn('brand_id', $brandIds);
        }

        $products = $query
            ->whereIsActive(true)
            ->with(['categories:id,name', 'brand:id,name'])
            ->when($sortBy === 'random', fn($q) => $q->inRandomOrder(),
                fn($q) => $q->orderBy($sortBy, $sortDirection))
            ->paginate($perpage)
            ->withQueryString();

        // Jangan kirim gambar yang filenya tidak ada, agar tidak memicu 403.
        $products->getCollection()->transform(function ($product) {
            $product->images = collect($product->images ?? [])
                ->filter(fn ($image) => Storage::disk('public')->exists(ltrim($image, '/')))
                ->values()
                ->all();

            return $product;
        });

        $userName = Auth::check() ? Auth::user()->username : '';

        return Inertia::render('OrderNow/Index', [
            'userName'     => $userName,
            'products'     => $products,
            'validImages'  => Product::where('is_active', true)
                ->where('is_public', true)
                ->pluck('images')
                ->flatten()
                ->filter(fn ($image) => is_string($image) && Storage::disk('public')->exists(ltrim($image, '/')))
                ->unique()
                ->values(),
            'search'       => $request->get('search', ''),
            'categories'   => Category::whereIn('id',
                DB::table('category_product')
                    ->join('products', 'products.id', '=', 'category_product.product_id')
                    ->where('products.branch_id', $storeId)
                    ->select('category_product.category_id')
                    ->distinct()
                    ->pluck('category_id')
            )->select('id', 'name')->get(),
            'brands'       => Brand::whereIn('id',
                Product::where('branch_id', $storeId)
                    ->select('brand_id')
                    ->distinct()
                    ->pluck('brand_id')
            )->select('id', 'name')->get(),
            'stores'       => Branch::with('partner')->where('is_active', true)->get(),
            'currentStore' => $branch,
            'ongkosKirim'  => OngkosKirim::orderBy('id')
                ->get(['id', 'village_name', 'district_name', 'city_name', 'cost']),
        ]);
    }
}
