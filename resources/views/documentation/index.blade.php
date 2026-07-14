@extends('layouts.app')

@section('content')
    <style>
        .doc-h { font-weight: 800; margin-top: 3rem; margin-bottom: 1rem; display: flex; align-items: center; gap: .6rem; font-size: 1.35rem; color: var(--theme-accent, #0d6efd); border-bottom: 2px solid color-mix(in srgb, var(--theme-accent, #0d6efd) 25%, transparent); padding-bottom: .6rem; }
        .doc-h i { font-size: 1.5rem; }
        .doc-p { font-size: 1.05rem; margin-bottom: .75rem; }

        .doc-legend { display: flex; flex-wrap: wrap; align-items: center; gap: 1.25rem; background: color-mix(in srgb, var(--theme-accent, #0d6efd) 6%, transparent); border: 1px solid color-mix(in srgb, var(--theme-accent, #0d6efd) 25%, transparent); border-radius: 12px; padding: 1.1rem 1.4rem; margin-bottom: 1.75rem; }
        .doc-legend-demo { display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }
        .doc-legend-badge { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; background: #ff9500; color: #fff; font-weight: 800; font-size: 1.05rem; border: 2px solid #fff; box-shadow: 0 0 0 2px #ff3b30; }
        .doc-legend-arrow { display: inline-block; width: 0; height: 0; border-top: 9px solid transparent; border-bottom: 9px solid transparent; border-left: 15px solid #ff3b30; }
        .doc-legend-box { border: 3px solid #ff3b30; border-radius: 8px; padding: .35rem .8rem; font-weight: 700; }
        .doc-legend-text { flex: 1 1 320px; font-size: 1rem; }

        .doc-toc { background: color-mix(in srgb, var(--theme-accent, #0d6efd) 5%, transparent); border: 1px solid color-mix(in srgb, var(--theme-accent, #0d6efd) 20%, transparent); border-radius: 12px; padding: 1.25rem 1.4rem; margin-bottom: 1.5rem; }
        .doc-toc-title { font-weight: 700; text-transform: uppercase; font-size: .85rem; letter-spacing: .04em; margin-bottom: .9rem; color: var(--theme-accent, #0d6efd); }
        .doc-module-nav { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: .75rem; }
        .doc-module-nav a { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .4rem; text-decoration: none; background: var(--bs-body-bg, #fff); border: 1px solid var(--border-color, rgba(148,163,184,.35)); border-radius: 10px; padding: .9rem .5rem; color: inherit; font-weight: 600; font-size: .82rem; text-align: center; transition: transform .15s, box-shadow .15s; }
        .doc-module-nav a:hover { transform: translateY(-2px); box-shadow: 0 8px 18px rgba(0,0,0,.1); border-color: var(--theme-accent, #0d6efd); }
        .doc-module-nav i { font-size: 1.7rem; color: var(--theme-accent, #0d6efd); }

        .doc-steps { display: flex; flex-direction: column; gap: .5rem; margin: 1rem 0 1.25rem; }
        .doc-step { display: flex; align-items: center; gap: .7rem; font-size: 1.08rem; background: color-mix(in srgb, #ff9500 7%, transparent); border-radius: 8px; padding: .6rem .9rem; }
        .doc-step-num { flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%; background: #ff9500; color: #fff; font-weight: 800; box-shadow: 0 0 0 2px #ff3b30; }

        table.doc-catalogue { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        table.doc-catalogue th, table.doc-catalogue td { border: 1px solid var(--border-color, rgba(148,163,184,.4)); padding: .65rem .8rem; text-align: left; }
        table.doc-catalogue th { background: color-mix(in srgb, var(--theme-accent, #0d6efd) 10%, transparent); font-weight: 700; }
        table.doc-catalogue i { font-size: 1.3rem; color: var(--theme-accent, #0d6efd); }

        .doc-shot { margin: 1.25rem 0 2rem; text-align: center; }
        .doc-shot img { max-width: 100%; height: auto; border-radius: 12px; border: 1px solid var(--border-color, rgba(148,163,184,.4)); box-shadow: 0 6px 20px rgba(0,0,0,.14); }

        @media (max-width: 575.98px) { .doc-module-nav { grid-template-columns: repeat(3, 1fr); } }
    </style>

    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Support</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="bi bi-house-door"></i></a></li>
                    <li class="breadcrumb-item active" aria-current="page">Documentation Utilisateur</li>
                </ol>
            </nav>
        </div>
        <div class="ms-auto">
            <div class="btn-group">
                <a href="{{ route('documentation.download', 'pdf') }}" class="btn btn-danger">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Télécharger en PDF
                </a>
                <a href="{{ route('documentation.download', 'word') }}" class="btn btn-primary">
                    <i class="bi bi-file-earmark-word me-1"></i> Télécharger en Word
                </a>
            </div>
        </div>
    </div>

    <div class="card theme-card shadow-sm mb-4">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-5">
                <h2 class="fw-bold" style="color: var(--theme-accent, #0d6efd);">GUIDE D'UTILISATION <span style="color:#0dcaf0;">ATELIKO</span></h2>
                <p class="lead text-muted">Les images et les flèches vous montrent quoi toucher, étape par étape</p>
            </div>

            @include('documentation.content')

        </div>
    </div>
@endsection
