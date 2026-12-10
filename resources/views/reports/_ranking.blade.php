{{-- Tabel peringkat. Variabel: $rows (hasil Ranking::top), $columns (kunci => judul kolom). --}}
<div class="table-responsive">
    <table class="table table-sm table-hover mb-0 align-middle">
        <thead class="table-light">
            <tr>
                <th style="width: 3rem">#</th>
                @foreach ($columns as $title)
                    <th @class(['text-end' => ! $loop->first])>{{ $title }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['rank'] }}</td>
                    @foreach (array_keys($columns) as $key)
                        <td @class(['text-end' => ! $loop->first])>
                            {{ $row[$key] }}
                            @if ($loop->first && ! empty($row['author']))
                                <div class="small text-muted">{{ $row['author'] }}</div>
                            @endif
                            @if ($loop->first && ! empty($row['member_code']))
                                <div class="small text-muted">{{ $row['member_code'] }}</div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 1 }}" class="text-muted text-center py-3">Belum ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
