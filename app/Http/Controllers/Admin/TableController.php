<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TableStoreRequest;
use App\Models\Table;
use Illuminate\Http\Request;

use function Ramsey\Uuid\v1;

class TableController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $tables = Table::where('user_id', auth()->id())->get();
        return view('admin.tables.index', compact('tables'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.tables.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(TableStoreRequest $request)
    {
        Table::create([
            'user_id' => auth()->id(),
            'name' => $request->name,
            'guest_number' => $request->guest_number,
            'status' => $request->status,
            'location' => $request->location,
        ]);

        return to_route('admin.tables.index')->with('success', 'Table created successfully.');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit(Table $table)
    {
        $this->pastikanPemilik($table);
        return view('admin.tables.edit', compact('table'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(TableStoreRequest $request, Table $table)
    {
        $this->pastikanPemilik($table);
        $table->update($request->validated());

        return to_route('admin.tables.index')->with('success', 'Table updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Table $table)
    {
        $this->pastikanPemilik($table);
        $table->delete();

        return to_route('admin.tables.index')->with('danger', 'Table daleted successfully.');
    }

    /**
     * Kedai hanya boleh mengubah atau menghapus mejanya sendiri.
     */
    /**
     * Lembar QR satu meja, untuk dicetak dan ditempel di meja.
     */
    public function qr(Table $table)
    {
        $this->pastikanPemilik($table);

        return view('admin.tables.qr', ['daftar' => collect([$table]), 'kedai' => auth()->user()]);
    }

    /**
     * Lembar QR semua meja kedai sekaligus.
     */
    public function qrSemua()
    {
        $daftar = Table::where('user_id', auth()->id())->orderBy('name')->get();

        return view('admin.tables.qr', ['daftar' => $daftar, 'kedai' => auth()->user()]);
    }

    /**
     * Ganti token QR (mis. QR lama tersebar). QR lama otomatis tidak berlaku.
     */
    public function resetQr(Table $table)
    {
        $this->pastikanPemilik($table);
        $table->update(['qr_token' => Table::tokenBaru()]);

        return redirect()->route('admin.tables.index')->with('success', "QR meja {$table->name} diganti. Cetak ulang QR-nya.");
    }

    private function pastikanPemilik(Table $table): void
    {
        abort_unless((int) $table->user_id === (int) auth()->id(), 403);
    }
}
