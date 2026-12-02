<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Rules\SafeHttpUrl;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PortfolioController extends Controller
{
    public function index()
    {
        $portfolios = Portfolio::latest()->paginate(10);
        return view('admin.portfolios.index', compact('portfolios'));
    }

    public function create()
    {
        return view('admin.portfolios.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'tech_stack' => 'nullable|string|max:255',
            'description' => 'required|string',
            'project_url' => ['nullable', 'string', 'max:255', new SafeHttpUrl],
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120|dimensions:min_width=10,min_height=10,max_width=6000,max_height=6000',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'canonical_url' => 'nullable|url|max:255',
            'og_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072|dimensions:width=1200,height=630',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $slug = Str::slug($validated['title']) . '-' . Str::random(5);
        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = ImageUploadService::store($request->file('image'), 'portfolios');
        }

        $ogImagePath = $request->hasFile('og_image')
            ? ImageUploadService::store($request->file('og_image'), 'seo')
            : null;

        Portfolio::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'category' => $validated['category'],
            'tech_stack' => $validated['tech_stack'] ?? null,
            'description' => $validated['description'],
            'project_url' => $validated['project_url'] ?? null,
            'image_path' => $imagePath,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'og_image' => $ogImagePath,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'is_featured' => $request->has('is_featured'),
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('admin.portfolios.index')->with('success', 'Portfolio created successfully.');
    }

    public function edit(Portfolio $portfolio)
    {
        return view('admin.portfolios.edit', compact('portfolio'));
    }

    public function update(Request $request, Portfolio $portfolio)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'tech_stack' => 'nullable|string|max:255',
            'description' => 'required|string',
            'project_url' => ['nullable', 'string', 'max:255', new SafeHttpUrl],
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120|dimensions:min_width=10,min_height=10,max_width=6000,max_height=6000',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'canonical_url' => 'nullable|url|max:255',
            'og_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072|dimensions:width=1200,height=630',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $imagePath = ImageUploadService::update(
            $request->file('image'),
            'portfolios',
            $portfolio->image_path
        );

        $ogImagePath = ImageUploadService::update(
            $request->file('og_image'),
            'seo',
            $portfolio->og_image
        );

        $portfolio->update([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'tech_stack' => $validated['tech_stack'] ?? null,
            'description' => $validated['description'],
            'project_url' => $validated['project_url'] ?? null,
            'image_path' => $imagePath,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'og_image' => $ogImagePath,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'is_featured' => $request->has('is_featured'),
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('admin.portfolios.index')->with('success', 'Portfolio updated successfully.');
    }

    public function destroy(Portfolio $portfolio)
    {
        $oldImagePath = $portfolio->image_path;
        $oldOgImage = $portfolio->og_image;
        $portfolio->delete();
        ImageUploadService::delete($oldImagePath);
        ImageUploadService::delete($oldOgImage);

        return redirect()->route('admin.portfolios.index')->with('success', 'Portfolio deleted successfully.');
    }

    /**
     * Toggle project visibility without deleting it.
     */
    public function toggleStatus(Portfolio $portfolio)
    {
        $portfolio->update(['is_active' => !$portfolio->is_active]);
        $status = $portfolio->is_active ? 'diaktifkan' : 'disembunyikan';

        return redirect()->route('admin.portfolios.index')->with('success', "Portofolio berhasil {$status}.");
    }
}
