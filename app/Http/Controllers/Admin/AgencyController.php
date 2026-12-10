<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AgencyController extends Controller
{
    private const CATEGORIES = ['training', 'financing', 'market_access'];

    public function index(): View
    {
        return view('admin.agencies.index', [
            'agencies' => Agency::query()->orderBy('display_order')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.agencies.form', [
            'agency' => new Agency(['is_active' => true]),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Agency::create($this->validatedAgency($request));

        return redirect()->route('admin.agencies.index')->with('status', 'Agency created.');
    }

    public function edit(Agency $agency): View
    {
        return view('admin.agencies.form', [
            'agency' => $agency,
            'categories' => self::CATEGORIES,
        ]);
    }

    public function update(Request $request, Agency $agency): RedirectResponse
    {
        $agency->update($this->validatedAgency($request));

        return redirect()->route('admin.agencies.index')->with('status', 'Agency updated.');
    }

    public function destroy(Agency $agency): RedirectResponse
    {
        if ($agency->businessProfiles()->exists()) {
            $agency->update(['is_active' => false]);

            return redirect()->route('admin.agencies.index')
                ->with('status', 'Agency has usage records and was deactivated instead of deleted.');
        }

        $agency->delete();

        return redirect()->route('admin.agencies.index')->with('status', 'Agency deleted.');
    }

    private function validatedAgency(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'website_url' => ['nullable', 'url:https', 'max:2048'],
            'logo_url' => ['nullable', 'url:https', 'max:2048'],
            'display_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
