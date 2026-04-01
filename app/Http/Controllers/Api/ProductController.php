<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($products);
    }

    public function show(Request $request, Product $product)
    {
        // Authorize user
        if ($product->user_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($product);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0.01',
            'product_type' => 'sometimes|in:Digital,Physical',
            'checkout_url' => 'required|url',
            'image' => 'nullable|image|max:5242880',
        ]);

        $image = null;

        // Handle image upload
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '-' . $file->getClientOriginalName();
            $path = $file->storeAs('uploads', $filename, 'public');
            $image = $filename;
        }

        $product = Product::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'price' => $validated['price'],
            'product_type' => $validated['product_type'] ?? 'Digital',
            'checkout_url' => $validated['checkout_url'],
            'image' => $image
        ]);

        return response()->json($product, 201);
    }

    public function update(Request $request, Product $product)
    {
        // Authorize user
        if ($product->user_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:150',
            'description' => 'nullable|string',
            'price' => 'sometimes|numeric|min:0.01',
            'product_type' => 'sometimes|in:Digital,Physical',
            'checkout_url' => 'sometimes|url',
            'image' => 'nullable|image|max:5242880',
        ]);

        // Handle image upload
        if ($request->hasFile('image')) {
            // Delete old image
            if ($product->image) {
                Storage::disk('public')->delete('uploads/' . $product->image);
            }

            $file = $request->file('image');
            $filename = time() . '-' . $file->getClientOriginalName();
            $path = $file->storeAs('uploads', $filename, 'public');
            $validated['image'] = $filename;
        }

        $product->update($validated);

        return response()->json($product);
    }

    public function destroy(Request $request, Product $product)
    {
        // Authorize user
        if ($product->user_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Delete image
        if ($product->image) {
            Storage::disk('public')->delete('uploads/' . $product->image);
        }

        $product->delete();

        return response()->json(['message' => 'Product deleted'], 204);
    }
}
