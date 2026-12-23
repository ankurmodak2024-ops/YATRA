<?php
require_once __DIR__ . '/includes/bootstrap.php';

[$notice, $noticeType] = admin_handle_post_action($pdo, $dbError ?? '', $csrfToken);

$usersState = admin_load_users($pdo);
$usersTableMissing = $usersState['missing'];
$usersList = $usersState['rows'];

$activeAdminPage = 'users';
include "../includes/header.php";
?>

<div class="container py-4 py-lg-5">
    <div class="admin-shell">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main>
            <div class="admin-topbar d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="small text-secondary mb-1">
                        YATRA / Admin Console / <span class="fw-semibold">Registered Users</span>
                    </div>
                    <h3 class="fw-bold mb-0">User Accounts Management</h3>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="route-badge d-inline-flex align-items-center px-3 py-2">
                        <?= count($usersList) ?> Registered User(s)
                    </span>
                </div>
            </div>

            <?php if ($notice !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($noticeType) ?> rounded-4 p-3 mb-4">
                    <?= htmlspecialchars($notice) ?>
                </div>
            <?php endif; ?>

            <?php if (!$dbConnected): ?>
                <div class="alert alert-warning rounded-4 p-4 mb-4 small">
                    <i class="bi bi-database-exclamation me-2"></i>
                    <?= htmlspecialchars($dbError ?: 'MySQL database yatra_db is not connected. Start MySQL to manage user accounts.') ?>
                </div>
            <?php elseif ($usersTableMissing): ?>
                <div class="result-card mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h6 class="fw-bold mb-1">Initialize Users Table</h6>
                        <p class="small text-secondary mb-0">
                            Connected to <code>yatra_db</code>, but the <code>users</code> table is not created yet.
                        </p>
                    </div>
                    <form method="POST" action="users.php" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="action" value="init_tables">
                        <button type="submit" class="btn btn-cta-amber btn-sm px-4">
                            <i class="bi bi-database-add me-1"></i> Create Users Table
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <!-- ADD NEW USER -->
                <div class="result-card mb-4">
                    <h5 class="fw-bold mb-3">Create New User</h5>
                    <form method="POST" action="users.php" class="booking-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="action" value="create_user">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label for="usr-name">FULL NAME</label>
                                <input type="text" id="usr-name" name="name" class="form-control" placeholder="Traveler name" required>
                            </div>
                            <div class="col-md-4">
                                <label for="usr-email">EMAIL ADDRESS</label>
                                <input type="email" id="usr-email" name="email" class="form-control" placeholder="traveler@example.com" required>
                            </div>
                            <div class="col-md-3">
                                <label for="usr-pass">PASSWORD</label>
                                <input type="password" id="usr-pass" name="password" class="form-control" placeholder="Min 6 chars" minlength="6" required>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="search-btn w-100">Add User</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- USERS LIST -->
                <div class="result-card">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-0">Registered Users</h5>
                            <small class="text-secondary">Accounts created via email registration or Google Sign-In</small>
                        </div>
                        <input type="search" class="form-control admin-search-input"
                            placeholder="Filter users..."
                            oninput="filterAdminTable(this.value, 'users-page-table')">
                    </div>

                    <?php if (!$usersList): ?>
                        <p class="small text-secondary mb-0">No registered users yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small" id="users-page-table">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($usersList as $u): ?>
                                        <tr>
                                            <td>#<?= (int) $u['id'] ?></td>
                                            <td><strong><?= htmlspecialchars((string) $u['name']) ?></strong></td>
                                            <td><?= htmlspecialchars((string) $u['email']) ?></td>
                                            <td class="text-end">
                                                <form method="POST" action="users.php" class="d-inline"
                                                      onsubmit="return confirm('Delete user #<?= (int) $u['id'] ?>?');">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                                                        Remove
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
    function filterAdminTable(query, tableId) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const term = (query || "").trim().toLowerCase();
        table.querySelectorAll("tbody tr").forEach(row => {
            row.style.display = (row.textContent || "").toLowerCase().includes(term) ? "" : "none";
        });
    }
</script>

<?php include "../includes/footer.php"; ?>
