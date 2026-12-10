<?php

namespace App\Http\Controllers;

use App\Models\BannerImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BannerImagesController extends Controller {
    /**
    * Display a listing of the resource.
    *
    * @return \Illuminate\Http\Response
    */

    public function index() {
        $bannerImages =  BannerImage::orderBy( 'id', 'asc' )->get();
        return view( 'pages.banner_images', compact( 'bannerImages' ) );
    }

    /**
    * Show the form for creating a new resource.
    *
    * @return \Illuminate\Http\Response
    */

    public function create() {
        //
    }

    /**
    * Store a newly created resource in storage.
    *
    * @param  \Illuminate\Http\Request  $request
    * @return \Illuminate\Http\Response
    */

    public function store( Request $request ) {
        $request->validate( [
            'banner_image' => 'required|mimes:png,jpg,webp,jpeg',
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'button_url' => ['nullable', 'string', 'max:500', $this->destinationRule()],
        ] );

        if ( $request->hasFile( 'banner_image' ) ) {
            $bannerImage = $request->file( 'banner_image' );
            $path =  $bannerImage->store( 'banner_images', 'public' );
            BannerImage::create( [
                'banner_image' =>  $path,
                'title' => $request->title,
                'subtitle' => $request->subtitle,
                'button_url' => $request->input('button_url')
            ] );

            return $this->bannerResponse('Banner image added successfully');
        }
        return redirect( 'bannerImages' )->with( 'error', 'No Image found' );
    }

    /**
    * Display the specified resource.
    *
    * @param  int  $id
    * @return \Illuminate\Http\Response
    */

    public function show( $id ) {
        //
    }

    /**
    * Show the form for editing the specified resource.
    *
    * @param  int  $id
    * @return \Illuminate\Http\Response
    */

    public function edit( $id ) {
        //
    }

    /**
    * Update the specified resource in storage.
    *
    * @param  \Illuminate\Http\Request  $request
    * @param  int  $id
    * @return \Illuminate\Http\Response
    */

    public function update(Request $request, $id)
    {
        $banner = BannerImage::findOrFail($id);
        $data = $request->validate([
            'banner_image' => 'nullable|mimes:png,jpg,webp,jpeg',
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'button_url' => ['nullable', 'string', 'max:500', $this->destinationRule()],
        ]);
        $previousImage = $banner->banner_image;
        if ($request->hasFile('banner_image')) {
            $data['banner_image'] = $request->file('banner_image')->store('banner_images', 'public');
        }

        $banner->update($data);
        if ($previousImage !== $banner->banner_image && $previousImage && !BannerImage::where('banner_image', $previousImage)->exists()) {
            File::delete(public_path('images/'.$previousImage));
        }

        return $this->bannerResponse('Banner image updated successfully');
    }

    public function updateimage(Request $request, $id)
    {
        return $this->update($request, $id);
    }

    /**
    * Remove the specified resource from storage.
    *
    * @param  int  $id
    * @return \Illuminate\Http\Response
    */

    public function destroy( $id ) {
        $banner = BannerImage::findOrFail( $id );

        $path = $banner->banner_image;
        $banner->delete();
        if ($path && !BannerImage::where('banner_image', $path)->exists()) {
            File::delete(public_path('images/'.$path));
        }

        return $this->bannerResponse('Banner deleted successfully');
    }

    private function bannerResponse(string $message)
    {
        $images = BannerImage::orderBy('id')->get();
        return response()->json(['message' => $message, 'bannerImages' => $images, 'webbannerImages' => $images]);
    }

    private function destinationRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            $local = str_starts_with($value, '/') && !str_starts_with($value, '//') && !str_contains($value, '\\');
            $secure = str_starts_with($value, 'https://') && filter_var($value, FILTER_VALIDATE_URL);
            if (!$local && !$secure) {
                $fail('Enter a website path beginning with / or a valid HTTPS link.');
            }
        };
    }

    // web banner delete

    public function destroyweb($id)
    {
        return $this->destroy($id);
    }

    public function updateOrder( Request $request ) {
        $newOrder = $request->input( 'order' );
        foreach ( $newOrder as $position => $bannerId ) {
            BannerImage::where( 'id', $bannerId )->update( [ 'banner_position' => $position ] );
        }
        return response()->json( [ 'success' => true ] );
    }

    public function addbanner(Request $request)
    {
        return $this->store($request);
    }
}
