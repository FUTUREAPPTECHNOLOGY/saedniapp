<?php

namespace App\Http\Controllers\Web;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LegalPageController extends BaseWebController
{
    public function edit(): View
    {
        $pages = [
            'terms_ar'   => Setting::get('legal_terms_ar', ''),
            'terms_en'   => Setting::get('legal_terms_en', ''),
            'privacy_ar' => Setting::get('legal_privacy_ar', ''),
            'privacy_en' => Setting::get('legal_privacy_en', ''),
        ];

        return view('legal.edit', compact('pages'));
    }

    public function terms(): View
    {
        $content = Setting::get('legal_terms_ar', '');

        return view('landing.legal', [
            'title'      => __('messages.terms_title', [], 'ar'),
            'otherTitle' => __('messages.privacy_title', [], 'ar'),
            'otherRoute' => route('legal.privacy'),
            'content'    => $content,
        ]);
    }

    public function privacy(): View
    {
        $content = Setting::get('legal_privacy_ar', '');

        return view('landing.legal', [
            'title'      => __('messages.privacy_title', [], 'ar'),
            'otherTitle' => __('messages.terms_title', [], 'ar'),
            'otherRoute' => route('legal.terms'),
            'content'    => $content,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'terms_ar'   => ['nullable', 'string'],
            'terms_en'   => ['nullable', 'string'],
            'privacy_ar' => ['nullable', 'string'],
            'privacy_en' => ['nullable', 'string'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::set("legal_{$key}", (string) $value);
        }

        return redirect()->route('legal.edit')->with('success', __('admin.settings_updated'));
    }
}
