
<?php

require_once __DIR__ . '/../config/app.php';

require_admin();


// Dashboard Statistics
$counts = [];

foreach (
    [
        'users'        => 'Users',
        'destinations' => 'Destinations',
        'packages'     => 'Packages',
        'bookings'     => 'Bookings',
        'payments'     => 'Payments',
        'reviews'      => 'Reviews',
        'contacts'     => 'Messages'
    ] as $t => $label
) {

    $counts[$label] = (int) $db
        ->query("SELECT COUNT(*) FROM `$t`")
        ->fetchColumn();

}


// Recent Bookings
$bookingRows = $db->query("
    SELECT
        b.id,
        b.booking_code,
        u.name AS customer,
        p.title,
        b.travel_date,
        b.total_persons,
        b.total_amount,
        b.status

    FROM bookings b

    LEFT JOIN users u
        ON u.id = b.user_id

    LEFT JOIN packages p
        ON p.id = b.package_id

    ORDER BY b.id DESC

    LIMIT 10

")->fetchAll();


// Header
include __DIR__ . '/../app/header.php';

?>

<main class="container">

    <h1>Admin Dashboard</h1>

    <p>Manage the WanderWay platform.</p>

    <div class="admin-layout">


        <!-- Sidebar -->
        <aside class="side">

            <h3>Management</h3>

            <?php

            $menuItems = [
                'users'        => 'Users',
                'destinations' => 'Destinations',
                'packages'     => 'Packages',
                'bookings'     => 'Bookings',
                'payments'     => 'Payments',
                'coupons'      => 'Coupons',
                'hotels'       => 'Hotels',
                'rooms'        => 'Rooms',
                'transports'   => 'Transports',
                'tour_guides'  => 'Tour Guides',
                'reviews'      => 'Reviews',
                'contacts'     => 'Messages'
            ];

            foreach ($menuItems as $key => $label):

            ?>

                <a href="<?= BASE_URL ?>/manage.php?table=<?= $key ?>">
                    <?= e($label) ?>
                </a>

            <?php endforeach; ?>

            <a href="<?= BASE_URL ?>/logout.php">
                Logout
            </a>

        </aside>


        <!-- Dashboard Content -->
        <section>


            <!-- Statistics -->
            <div class="stats">

                <?php foreach ($counts as $label => $n): ?>

                    <div class="stat">

                        <span class="muted">
                            <?= e($label) ?>
                        </span>

                        <strong>
                            <?= $n ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

            </div>


            <!-- Recent Bookings -->
            <h2>Recent Bookings</h2>

            <div class="table-wrap">

                <table class="data">

                    <tr>
                        <th>Code</th>
                        <th>Customer</th>
                        <th>Package</th>
                        <th>Date</th>
                        <th>Persons</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>

                    <?php foreach ($bookingRows as $r): ?>

                        <tr>

                            <td>
                                <?= e($r['booking_code']) ?>
                            </td>

                            <td>
                                <?= e($r['customer'] ?? '') ?>
                            </td>

                            <td>
                                <?= e($r['title'] ?? '') ?>
                            </td>

                            <td>
                                <?= e($r['travel_date']) ?>
                            </td>

                            <td>
                                <?= e($r['total_persons']) ?>
                            </td>

                            <td>
                                ৳<?= e($r['total_amount']) ?>
                            </td>

                            <td>
                                <?= e($r['status']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </table>

            </div>

        </section>

    </div>

</main>

<?php

// Footer
include __DIR__ . '/../app/footer.php';

?>
