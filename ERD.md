# ERD LibManage

```mermaid
erDiagram
    users ||--o| members : "punya profil"
    users ||--o{ loans : "petugas memproses"
    members ||--o{ loans : melakukan
    members ||--o{ reservations : membuat
    categories ||--o{ books : mengelompokkan
    authors ||--o{ books : menulis
    publishers ||--o{ books : menerbitkan
    books ||--o{ loan_details : dipinjam
    books ||--o{ reservations : direservasi
    loans ||--|{ loan_details : berisi
    loans ||--o| fines : "dikenai denda"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin, petugas, anggota"
    }
    members {
        bigint id PK
        bigint user_id FK
        string member_code UK
        string phone
        text address
        enum status "aktif, nonaktif"
        date joined_at
    }
    categories {
        bigint id PK
        string name UK
        string slug UK
    }
    authors {
        bigint id PK
        string name
    }
    publishers {
        bigint id PK
        string name
    }
    books {
        bigint id PK
        string isbn UK
        string title
        bigint category_id FK
        bigint author_id FK
        bigint publisher_id FK
        smallint year
        text description
        int stock
        decimal price
        string cover_path
        string ebook_path
    }
    loans {
        bigint id PK
        bigint member_id FK
        bigint officer_id FK
        date loan_date
        date due_date
        date returned_at
        enum status "dipinjam, dikembalikan, terlambat"
    }
    loan_details {
        bigint id PK
        bigint loan_id FK
        bigint book_id FK
        date returned_at
    }
    fines {
        bigint id PK
        bigint loan_id FK
        int days_late
        decimal amount
        enum status "belum_lunas, lunas"
        datetime paid_at
    }
    reservations {
        bigint id PK
        bigint member_id FK
        bigint book_id FK
        enum status "menunggu, siap_diambil, diambil, kedaluwarsa, dibatalkan"
        datetime ready_at
        datetime expires_at
    }
```

## Catatan
- Tabel `users` memakai migrasi bawaan Laravel; migrasi di sini hanya menambah kolom `role`.
- `loan_details` memungkinkan satu transaksi meminjam beberapa buku (maks 3 aktif per anggota).
- `fines.amount` dihitung algoritma denda: hari terlambat x tarif per hari.
- Antrean reservasi FIFO diurutkan dari `reservations.created_at` untuk status `menunggu`.
