<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BannerImage;

class HomeController extends Controller
{
    public function index()
    {
        $bannerImages = BannerImage::all();
        $featuredSamples = \App\Models\Sample::where('is_active', true)->orderBy('sort_order')->orderBy('id')->take(8)->get();
        return view('pages.home', compact('bannerImages', 'featuredSamples'));
    }
}
