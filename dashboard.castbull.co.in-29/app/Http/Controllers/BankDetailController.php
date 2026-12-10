<?php

namespace App\Http\Controllers;

use App\Models\BankDetail;
use Illuminate\Http\Request;

class BankDetailController extends Controller
{
    public function index()
    {
        $bankDetails = BankDetail::all();
        return view('pages.bank_details', compact('bankDetails'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'bank_country' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        BankDetail::create($this->bankFields($request));

        return redirect()->back()->with('success', 'Bank details added successfully!');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'bank_country' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $bankDetail = BankDetail::findOrFail($id);
        $bankDetail->update($this->bankFields($request));

        return redirect()->back()->with('success', 'Bank details updated successfully!');
    }

    public function destroy($id)
    {
        $bankDetail = BankDetail::findOrFail($id);
        $bankDetail->delete();

        return redirect()->back()->with('success', 'Bank details deleted successfully!');
    }

    private function bankFields(Request $request): array
    {
        $fields = $request->all();
        if (array_key_exists('description', $fields)) {
            $raw = $fields['description'] ?? '';
            $text = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (!preg_match('/[^\s\p{Z}]/u', $text) && !preg_match('/<img\b/i', $raw)) {
                $fields['description'] = null;
            }
        }

        return $fields;
    }
}
