<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vaname Research Monitoring System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #eff6ff 0%, #ecfeff 100%);
        }
        .vrms-card {
            max-width: 760px;
            border: 0;
            border-radius: 1rem;
            box-shadow: 0 1rem 3rem rgba(15, 23, 42, 0.12);
        }
        .brand-icon {
            width: 4.5rem;
            height: 4.5rem;
        }
    </style>
</head>
<body class="d-flex align-items-center">
<main class="container py-5">
    <section class="vrms-card card mx-auto">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex flex-column flex-md-row align-items-md-center gap-4">
                <div class="brand-icon rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0">
                    <i data-lucide="microscope" aria-hidden="true"></i>
                </div>
                <div>
                    <span class="badge text-bg-primary mb-2">VRMS</span>
                    <h1 class="h2 mb-3">Vaname Research Monitoring System</h1>
                    <p class="text-secondary mb-0">
                        Aplikasi pemantauan penelitian udang Vannamei untuk pencatatan observasi,
                        pengukuran sampel, populasi, dan transaksi pemberian feed secara manual.
                    </p>
                </div>
            </div>
        </div>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    if (window.lucide) {
        lucide.createIcons();
    }
</script>
</body>
</html>
