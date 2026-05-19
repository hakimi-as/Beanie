<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::latest()->paginate(15);
        return view('admin.products.index', compact('products'));
    }
public function updateQuantity(Request $request, $id)
    {
        $request->validate(['quantity' => 'required|integer|min:0']);
        Product::findOrFail($id)->update(['quantity' => $request->quantity]);
        return redirect()->back()->with('success', 'Stock updated.');
    }
    public function create()
    {
        return view('admin.products.create');
    }

    public function store(StoreProductRequest $request)
    {
        $data = $request->safe()->only('name', 'desc', 'price', 'quantity', 'category');

        if ($request->hasFile('img')) {
            $data['img'] = $request->file('img')->store('products', 'public');
        }

        Product::create($data);

        return redirect()->route('admin.products.index')->with('success', 'Product added successfully!');
    }

    public function edit($id)
    {
        $product = Product::findOrFail($id);
        return view('admin.products.edit', compact('product'));
    }

    public function update(UpdateProductRequest $request, $id)
    {
        $product = Product::findOrFail($id);
        $data = $request->safe()->only('name', 'desc', 'price', 'quantity', 'category');

        if ($request->hasFile('img') && $product->img) {
            Storage::disk('public')->delete($product->img);
        }

        if ($request->hasFile('img')) {
            $data['img'] = $request->file('img')->store('products', 'public');
        }

        $product->update($data);

        return redirect()->route('admin.products.index')->with('success', 'Product updated!');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    public function toggleSpecial($id)
    {
        $product = Product::findOrFail($id);
        if (!$product->is_special) {
            Product::where('is_special', true)->update(['is_special' => false]);
        }
        $product->is_special = !$product->is_special;
        $product->save();

        $msg = $product->is_special
            ? "'{$product->name}' is now Today's Special."
            : 'Special removed.';
        return redirect()->back()->with('success', $msg);
    }
}
