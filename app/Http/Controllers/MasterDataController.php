<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * CRUD data master sederhana (kolom: name). Diturunkan oleh Category/Author/Publisher.
 * Tabel buku dipakai untuk menghitung jumlah buku dan mencegah penghapusan data yang masih dipakai.
 */
abstract class MasterDataController extends Controller
{
    /** @var class-string<\Illuminate\Database\Eloquent\Model> */
    protected string $model;
    protected string $table;
    protected string $foreignKey;   // kolom di tabel books, mis. category_id
    protected string $routeBase;    // mis. categories
    protected string $label;        // mis. Kategori

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $items = $this->model::query()
            ->select($this->table . '.*')
            ->selectSub(
                DB::table('books')->selectRaw('count(*)')->whereColumn('books.' . $this->foreignKey, $this->table . '.id'),
                'books_count'
            )
            ->when($q !== '', fn ($query) => $query->where($this->table . '.name', 'like', '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%'))
            ->orderBy($this->table . '.name')
            ->paginate(10)
            ->withQueryString();

        return view('master.index', $this->meta() + compact('items', 'q'));
    }

    public function create()
    {
        return view('master.form', $this->meta() + ['item' => new $this->model()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        (new $this->model())->forceFill($data)->save();

        return redirect()->route($this->routeBase . '.index')->with('success', $this->label . ' berhasil ditambahkan.');
    }

    public function edit($id)
    {
        return view('master.form', $this->meta() + ['item' => $this->model::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        $item = $this->model::findOrFail($id);
        $item->forceFill($request->validate($this->rules($item->getKey())))->save();

        return redirect()->route($this->routeBase . '.index')->with('success', $this->label . ' berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $item = $this->model::findOrFail($id);

        if (DB::table('books')->where($this->foreignKey, $item->getKey())->exists()) {
            return back()->with('error', $this->label . ' tidak dapat dihapus karena masih dipakai oleh buku.');
        }

        $item->delete();

        return redirect()->route($this->routeBase . '.index')->with('success', $this->label . ' dihapus.');
    }

    protected function rules($ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique($this->table, 'name')->ignore($ignoreId)],
        ];
    }

    private function meta(): array
    {
        return ['label' => $this->label, 'routeBase' => $this->routeBase];
    }
}
