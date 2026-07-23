<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class LegalPageController extends BaseApiController
{
    public function terms(): JsonResponse
    {
        return $this->success([
            'ar' => Setting::get('legal_terms_ar', ''),
            'en' => Setting::get('legal_terms_en', ''),
        ]);
    }

    public function privacy(): JsonResponse
    {
        return $this->success([
            'ar' => Setting::get('legal_privacy_ar', ''),
            'en' => Setting::get('legal_privacy_en', ''),
        ]);
    }
}
