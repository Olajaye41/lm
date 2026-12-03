<?php
require __DIR__ . '/layout/header.php';
/** @var array $items */
/** @var App\Models\User $user */
?>

<div class="contentbank-header">
    <div class="contentbank-title-row">
        <div>
            <h1>Content Bank</h1>
            <p class="text-muted">Author, store, version, and reuse interactive H5P packages across all courses.</p>
        </div>
        <div class="contentbank-actions">
            <span class="badge bg-primary">Repository Items: <?= count($items) ?></span>
        </div>
    </div>
</div>

<div class="contentbank-grid">
    <?php foreach ($items as $item): ?>
        <div class="contentbank-card">
            <div class="card-top">
                <span class="content-icon">
                    <?= match($item->contenttype_plugin) {
                        'H5P.Flashcards' => '🃏',
                        'H5P.InteractiveVideo' => '🎬',
                        'H5P.BranchingScenario' => '🔀',
                        default => '📦'
                    } ?>
                </span>
                <span class="plugin-pill"><?= htmlspecialchars($item->contenttype_plugin) ?></span>
                <span class="version-tag">v<?= $item->version ?></span>
            </div>

            <h3 class="card-title"><?= htmlspecialchars($item->name) ?></h3>
            <p class="card-desc">Interactive e-learning package stored in the Content Bank. Ready for deployment and xAPI tracking.</p>

            <div class="card-meta">
                <span>Updated: <?= date('M j, Y', strtotime($item->updated_at)) ?></span>
                <span class="status-online">● Ready</span>
            </div>

            <div class="card-actions">
                <a href="/contentbank/<?= $item->id ?>/view" class="btn btn-primary w-100">
                    ▶ Launch Interactive Player
                </a>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
