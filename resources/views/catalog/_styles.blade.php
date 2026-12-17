<style>
    /* ===== Katalog: tampilan kartu buku ===== */
    .lib-hero {
        background: linear-gradient(135deg, #1e293b 0%, #3730a3 55%, #7c3aed 100%);
        color: #fff;
        border-radius: 1rem;
        padding: 1.75rem 1.75rem 1.5rem;
        box-shadow: 0 10px 30px rgba(55, 48, 163, .25);
    }
    .lib-hero-title { font-weight: 700; letter-spacing: -.02em; margin-bottom: .25rem; }
    .lib-hero-sub { color: rgba(255, 255, 255, .8); }
    .lib-search .form-control { border: 0; }
    .lib-search .form-control:focus { box-shadow: none; }
    .lib-search .form-check-label { color: rgba(255, 255, 255, .9); }

    .lib-chips { display: flex; flex-wrap: wrap; gap: .5rem; }
    .lib-chip {
        display: inline-block;
        padding: .35rem .9rem;
        border-radius: 999px;
        background: #fff;
        border: 1px solid #dee2e6;
        color: #495057;
        font-size: .875rem;
        text-decoration: none;
        transition: all .15s ease;
    }
    .lib-chip:hover { border-color: #6366f1; color: #4338ca; }
    .lib-chip.active { background: #4338ca; border-color: #4338ca; color: #fff; }

    .lib-section-title { font-weight: 700; letter-spacing: -.01em; }
    .lib-section-title small { font-weight: 400; }

    .book-card {
        display: block;
        background: #fff;
        border-radius: .75rem;
        overflow: hidden;
        color: inherit;
        border: 1px solid rgba(0, 0, 0, .06);
        box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .book-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(15, 23, 42, .15);
        color: inherit;
    }
    .book-cover { position: relative; aspect-ratio: 2 / 3; background: #e9ecef; }
    .book-cover img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .book-cover-empty {
        width: 100%; height: 100%;
        display: flex; align-items: center; justify-content: center;
        color: #6c757d; font-size: .85rem; text-align: center; padding: .5rem;
    }
    .book-badge {
        position: absolute; top: .5rem; right: .5rem;
        padding: .2rem .55rem; border-radius: 999px;
        font-size: .7rem; font-weight: 600; color: #fff;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .25);
    }
    .book-badge.is-ok { background: #15803d; }
    .book-badge.is-out { background: #6b7280; }
    .book-info { padding: .65rem .75rem .8rem; }
    .book-cat { font-size: .68rem; text-transform: uppercase; letter-spacing: .06em; color: #6366f1; font-weight: 600; }
    .book-title {
        font-weight: 600; font-size: .9rem; line-height: 1.3; margin: .15rem 0;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        min-height: 2.35em;
    }
    .book-author { font-size: .8rem; color: #6c757d; }
    .book-reason { font-size: .72rem; color: #4338ca; margin-top: .3rem; }

    /* ===== Halaman detail buku ===== */
    .detail-cover {
        aspect-ratio: 2 / 3; border-radius: .75rem; overflow: hidden; background: #e9ecef;
        box-shadow: 0 14px 30px rgba(15, 23, 42, .25);
    }
    .detail-cover img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .detail-title { font-weight: 700; letter-spacing: -.02em; }
    .detail-author { font-size: 1.1rem; color: #6c757d; }
    .detail-meta dt { color: #6c757d; font-weight: 500; }
    .detail-meta dd { margin-bottom: .35rem; }
</style>
