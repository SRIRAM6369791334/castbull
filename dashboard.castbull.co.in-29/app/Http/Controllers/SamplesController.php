<?php

namespace App\Http\Controllers;

use App\Models\Sample;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class SamplesController extends Controller
{
    public function index()
    {
        $samples = Sample::orderBy('sort_order', 'asc')->get();
        return view('pages.samples', compact('samples'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'image' => 'required|mimes:png,jpg,webp,jpeg',
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'description' => 'required|string',
            'badge' => 'required|string|max:255',
            'badge_type' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'sizes' => 'required|string', // Expecting comma-separated or JSON string
            'features' => 'required|string', // Expecting comma-separated or JSON string
            'is_active' => 'required|integer',
            'sort_order' => 'required|integer',
            'cloth_types' => 'required|string',
            'gsm' => 'required|string',
            'colors' => 'required',
        ]);

        $data = $request->all();
        $data['stocks'] = 999999;
        $data['sizes'] = $this->validatedOptions(explode(',', $request->sizes), 'sizes');
        $data['colors'] = $this->validatedOptions(is_array($request->colors) ? $request->colors : explode(',', $request->colors), 'colors');

        if ($request->hasFile('image')) {
            $imageName = time() . '.' . $request->image->extension();
            $request->image->move(public_path('images/samples'), $imageName);
            $data['image'] = 'samples/' . $imageName;
        }

        // Handle JSON fields if they come as strings
        $data['features'] = explode(',', $request->features);
        $data['gsm'] = explode(',', $request->gsm);

        Sample::create($data);

        $samples = Sample::orderBy('sort_order', 'asc')->get();
        return response()->json([
            'message' => 'Sample Created Successfully',
            'samples' => $samples
        ]);
    }

    public function update(Request $request, $id)
    {
        $sample = Sample::findOrFail($id);

        $request->validate([
            'image' => $request->hasFile('image') ? 'required|mimes:png,jpg,webp,jpeg' : '',
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'description' => 'required|string',
            'badge' => 'required|string|max:255',
            'badge_type' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'sizes' => 'required|string',
            'features' => 'required|string',
            'is_active' => 'required|integer',
            'sort_order' => 'required|integer',
            'cloth_types' => 'required|string',
            'gsm' => 'required|string',
            'colors' => 'required',
        ]);

        $data = $request->all();
        $data['stocks'] = 999999;
        $data['sizes'] = $this->validatedOptions(explode(',', $request->sizes), 'sizes');
        $data['colors'] = $this->validatedOptions(is_array($request->colors) ? $request->colors : explode(',', $request->colors), 'colors');

        if ($request->hasFile('image')) {
            $previousImage = $sample->image;
            $imageName = time() . '.' . $request->image->extension();
            $request->image->move(public_path('images/samples'), $imageName);
            $data['image'] = 'samples/' . $imageName;
        }

        $data['features'] = explode(',', $request->features);
        $data['gsm'] = explode(',', $request->gsm);

        $sample->update($data);
        if (isset($previousImage) && $previousImage !== $sample->image) {
            $this->deleteUnusedSampleImage($previousImage);
        }

        $samples = Sample::orderBy('sort_order', 'asc')->get();
        return response()->json([
            'message' => 'Sample Updated Successfully',
            'samples' => $samples
        ]);
    }

    private function validatedOptions(array $values, string $field): array
    {
        $options = array_values(array_filter(array_map('trim', array_filter($values, 'is_string')), 'strlen'));
        if (!$options || count(array_unique(array_map('mb_strtolower', $options))) !== count($options)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => "Enter at least one option for {$field} and remove duplicates.",
            ]);
        }

        return $options;
    }

    public function destroy($id)
    {
        $sample = Sample::findOrFail($id);

        $image = $sample->image;
        $sample->delete();
        $this->deleteUnusedSampleImage($image);

        $samples = Sample::orderBy('sort_order', 'asc')->get();
        return response()->json([
            'message' => 'Sample Deleted Successfully',
            'samples' => $samples
        ]);
    }

    private function deleteUnusedSampleImage(?string $image): void
    {
        if ($image && preg_match('~\Asamples/[a-z0-9_.-]+\.(?:jpe?g|png|webp)\z~i', $image)
            && !Sample::where('image', $image)->exists()) {
            File::delete(public_path('images/'.$image));
        }
    }
}
