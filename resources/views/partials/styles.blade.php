<style>
    :root { --brand: #1f4e79; --brand-2: #e8711c; }
    body { background: #f4f6f9; font-size: .925rem; }
    .bg-brand { background: var(--brand) !important; }
    .btn-brand { background: var(--brand); color: #fff; }
    .btn-brand:hover { background: #173b5c; color: #fff; }
    .sidebar { width: 245px; min-height: calc(100vh - 56px); background: #fff; border-right: 1px solid #e3e6ea; }
    .sidebar .nav-link { color: #344050; padding: .5rem 1rem; border-left: 3px solid transparent; }
    .sidebar .nav-link i { width: 1.4rem; display: inline-block; }
    .sidebar .nav-link.active, .sidebar .nav-link:hover { background: #eef3f9; color: var(--brand); border-left-color: var(--brand); }
    .nav-section { font-size: .7rem; text-transform: uppercase; letter-spacing: .08em; color: #8a94a3; padding: 1rem 1rem .25rem; }
    .main-content { min-width: 0; }
    .card { border: 0; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
    .card-header { background: #fff; font-weight: 600; }
    .stat-card { text-decoration: none; color: inherit; display: block; border-left: 4px solid; transition: transform .1s; }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card .num { font-size: 1.6rem; font-weight: 700; }
    .table th { font-size: .78rem; text-transform: uppercase; color: #5b6575; white-space: nowrap; }
    .table td { vertical-align: middle; }
    .status-danger { background:#dc3545 } .status-info { background:#0dcaf0; color:#05323c } .status-warning { background:#ffc107; color:#3d2e00 }
    .status-primary { background:#0d6efd } .status-indigo { background:#6610f2 } .status-orange { background:#fd7e14 }
    .status-teal { background:#20c997; color:#053d2c } .status-purple { background:#6f42c1 } .status-success { background:#198754 }
    .status-secondary { background:#6c757d } .status-dark { background:#212529 }
    .border-danger-s { border-color:#dc3545 !important } .border-info-s { border-color:#0dcaf0 !important } .border-warning-s { border-color:#ffc107 !important }
    .border-primary-s { border-color:#0d6efd !important } .border-indigo-s { border-color:#6610f2 !important } .border-orange-s { border-color:#fd7e14 !important }
    .border-teal-s { border-color:#20c997 !important } .border-purple-s { border-color:#6f42c1 !important } .border-secondary-s { border-color:#6c757d !important }
    .timeline { border-left: 2px solid #dee2e6; padding-left: 1rem; }
    .timeline .item { position: relative; margin-bottom: .75rem; }
    .timeline .item:before { content:''; position:absolute; left:-1.42rem; top:.35rem; width:.7rem; height:.7rem; border-radius:50%; background: var(--brand); }
    .form-label { font-weight: 500; margin-bottom: .2rem; }
    .req:after { content: ' *'; color: #dc3545; }
    .dl-grid { display:grid; grid-template-columns: 150px 1fr; gap:.25rem .75rem; }
    .dl-grid dt { color:#6c757d; font-weight: 500; }
    @media (max-width: 991px) { .sidebar { width: 260px; } }
    @media print { .main-content { padding: 0 !important; } body { background: #fff; } }
</style>
