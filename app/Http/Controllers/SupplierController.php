<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Supplier;
use Illuminate\Support\Facades\Hash;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::all();
        return view('supplier.supplier-index', compact('suppliers'));
    }

    // ADD SUPPLIER
    public function store(Request $request)
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'contact' => 'required|string|max:255',
            'email' => 'required|email',
            'address' => 'required|string',
        ]);

        Supplier::create([
            'company_name' => $request->company_name,
            'contact' => $request->contact,
            'email' => $request->email,
            'address' => $request->address,
        ]);

        return redirect()->back()->with('success', 'Supplier added successfully!');
    }

    // UPDATE SUPPLIER
    public function update(Request $request, $id)
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'contact' => 'required|string|max:255',
            'email' => 'required|email',
            'address' => 'required|string',
        ]);

        $supplier = Supplier::findOrFail($id);

        $supplier->update([
            'company_name' => $request->company_name,
            'contact' => $request->contact,
            'email' => $request->email,
            'address' => $request->address,
        ]);

        return redirect()->back()->with('success', 'Supplier updated successfully!');
    }

    // DELETE SUPPLIER
    public function destroy(Request $request, $id)
    {
        // Optional: password check
        if (!Hash::check($request->password, auth()->user()->password)) {
            return redirect()->back()->with('error', 'Incorrect password.');
        }

        Supplier::findOrFail($id)->delete();

        return redirect()->back()->with('success', 'Supplier deleted successfully!');
    }
}
