<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\Request;

class LegalController extends Controller
{
    public function privacy()
    {
        $content = AppSetting::where('key', 'legal.privacy')->value('value');

        return view('legal.privacy', [
            'content' => $content,
        ]);
    }

    public function terms()
    {
        $content = AppSetting::where('key', 'legal.terms')->value('value');

        return view('legal.terms', [
            'content' => $content,
        ]);
    }
}
