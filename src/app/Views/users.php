<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<h1 class="h2 mb-4">Users</h1>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" aria-label="Registered users">
            <thead class="table-light">
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Full name</th>
                    <th scope="col">Username</th>
                    <th scope="col">Email</th>
                    <th scope="col">Created by</th>
                    <th scope="col">Created at</th>
                    <th scope="col">Updated by</th>
                    <th scope="col">Updated at</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= esc($user['user_id']) ?></td>
                        <th scope="row"><?= esc($user['name']) ?></th>
                        <td><?= esc($user['username'] ?? '—') ?></td>
                        <td><?= esc($user['email']) ?></td>
                        <td><?= esc($user['created_by'] ?? '—') ?></td>
                        <td class="text-nowrap"><?= esc($user['created_at']) ?></td>
                        <td><?= esc($user['updated_by'] ?? '—') ?></td>
                        <td class="text-nowrap"><?= esc($user['updated_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
