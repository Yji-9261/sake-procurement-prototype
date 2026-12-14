<?php

namespace App\Http\Controllers;

use App\Models\Sake;
use Illuminate\Http\Request;

class SakeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('sakes.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('sakes.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        return view('edit.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Sake $sake)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Sake $sake)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Sake $sake)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Sake $sake)
    {
        //
    }
}
