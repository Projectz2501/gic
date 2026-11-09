<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<?php foreach (['user_notice' => 'success', 'role_notice' => 'success', 'user_error' => 'warning'] as $key => $color): ?>
    <?php if ($message = session()->getFlashdata($key)): ?>
        <div class="alert alert-<?= esc($color, 'attr') ?>" role="status"><?= esc($message) ?></div>
    <?php endif; ?>
<?php endforeach; ?>
<div class="card border-0 shadow-sm" style="max-width: 44rem">
    <div class="card-body p-4 p-md-5">
        <h1 class="h2">Welcome to GIC</h1>
        <p class="text-secondary">CodeIgniter 4, Bootstrap 5 and MySQL, managed with Docker Compose.</p>
        <a class="btn btn-primary" href="<?= esc(site_url('health'), 'attr') ?>">Check database connection</a>
        <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#nextSteps"
            aria-expanded="false" aria-controls="nextSteps">Next steps</button>
        <div class="collapse mt-3" id="nextSteps">
            <p class="mb-0">Edit the application in src/app and commit your changes with Git.</p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
