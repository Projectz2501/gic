<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GIC</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/vendor/bootstrap/bootstrap.min.css'), 'attr') ?>">
</head>
<body class="bg-body-tertiary">
    <main class="container py-5">
        <div class="card border-0 shadow-sm mx-auto" style="max-width: 44rem">
            <div class="card-body p-4 p-md-5">
                <span class="badge text-bg-primary mb-3">GIC</span>
                <h1 class="h2">Your project is running.</h1>
                <p class="text-secondary">CodeIgniter 4, Bootstrap 5 and MySQL, managed with Docker Compose.</p>
                <a class="btn btn-primary" href="<?= esc(site_url('health'), 'attr') ?>">Check database connection</a>
                <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#nextSteps" aria-expanded="false" aria-controls="nextSteps">Next steps</button>
                <div class="collapse mt-3" id="nextSteps">
                    <p class="mb-0">Edit the application in src/app and commit your changes with Git.</p>
                </div>
            </div>
        </div>
    </main>
    <script src="<?= esc(base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js'), 'attr') ?>"></script>
</body>
</html>
