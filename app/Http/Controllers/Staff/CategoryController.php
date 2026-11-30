<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ConcernCategory;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status');
        $categories = ConcernCategory::query()
            ->when($q !== '', fn ($query) => $query->where('name','like','%'.$q.'%')->orWhere('key','like','%'.$q.'%'))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')->get();
        return view('staff.categories', compact('categories','q','status'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:120'],
            'key' => ['required','string','max:32','alpha_dash','unique:concern_categories,key'],
            'color' => ['nullable','string','max:20'],
            'keywords_en' => ['nullable','string','max:500'],
        ]);
        ConcernCategory::create([
            'key' => strtolower($data['key']),
            'name' => $data['name'],
            'color' => ($data['color'] ?? null) ?: '#64748b',
            'keywords_en' => $this->keywords($data['keywords_en'] ?? ''),
            'is_active' => true,
        ]);

        return back()->with('status','Category added.');
    }

    public function update(Request $request, ConcernCategory $category)
    {
        $data = $request->validate([
            'name' => ['required','string','max:120'],
        ]);
        $category->update(['name' => $data['name']]);

        return back()->with('status','Category name updated.');
    }

    public function toggle(ConcernCategory $category)
    {
        if ($category->key === 'other') {
            return back()->withErrors(['category' => 'The Others category cannot be deactivated.']);
        }
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('status','Category status updated.');
    }

    protected function keywords(string $text): array
    {
        return collect(preg_split('/[,\\n]+/', $text))
            ->map(fn ($value) => mb_strtolower(trim($value)))
            ->filter()->unique()->values()->all();
    }
}
