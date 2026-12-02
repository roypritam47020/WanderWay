
<?php
require_once __DIR__ . '/../config/app.php';

require_admin();

$config = [

    'destinations' => [
        'title' => 'Destinations',
        'fields' => [
            'name' => 'Name',
            'country' => 'Country',
            'city' => 'City',
            'location' => 'Location',
            'description' => 'Description',
            'status' => 'Status'
        ]
    ],

    'packages' => [
        'title' => 'Packages',
        'fields' => [
            'destination_id' => 'Destination ID',
            'category_id' => 'Category ID',
            'title' => 'Title',
            'description' => 'Description',
            'price' => 'Price',
            'duration' => 'Duration',
            'available_seats' => 'Available Seats',
            'start_date' => 'Start Date',
            'end_date' => 'End Date',
            'status' => 'Status'
        ]
    ],

    'users' => [
        'title' => 'Users',
        'fields' => [
            'name' => 'Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'role_id' => 'Role ID'
        ]
    ],

    'coupons' => [
        'title' => 'Coupons',
        'fields' => [
            'code' => 'Code',
            'discount_type' => 'Discount Type',
            'discount_value' => 'Discount Value',
            'status' => 'Status'
        ]
    ],

    'hotels' => [
        'title' => 'Hotels',
        'fields' => [
            'name' => 'Name',
            'destination_id' => 'Destination ID',
            'address' => 'Address',
            'phone' => 'Phone',
            'status' => 'Status'
        ]
    ],

    'rooms' => [
        'title' => 'Rooms',
        'fields' => [
            'hotel_id' => 'Hotel ID',
            'room_type' => 'Room Type',
            'price_per_night' => 'Price Per Night',
            'capacity' => 'Capacity',
            'status' => 'Status'
        ]
    ],

    'transports' => [
        'title' => 'Transports',
        'fields' => [
            'transport_type' => 'Transport Type',
            'provider_name' => 'Provider',
            'price' => 'Price',
            'status' => 'Status'
        ]
    ],

    'tour_guides' => [
        'title' => 'Tour Guides',
        'fields' => [
            'name' => 'Name',
            'phone' => 'Phone',
            'email' => 'Email',
            'language' => 'Language',
            'status' => 'Status'
        ]
    ],

    'reviews' => [
        'title' => 'Reviews',
        'fields' => [
            'user_id' => 'User ID',
            'package_id' => 'Package ID',
            'rating' => 'Rating',
            'comment' => 'Comment',
            'status' => 'Status'
        ]
    ],

    'contacts' => [
        'title' => 'Messages',
        'fields' => [
            'name' => 'Name',
            'email' => 'Email',
            'subject' => 'Subject',
            'message' => 'Message',
            'status' => 'Status'
        ]
    ],

    'bookings' => [
        'title' => 'Bookings',
        'fields' => []
    ],

    'payments' => [
        'title' => 'Payments',
        'fields' => [
            'booking_id' => 'Booking',
            'amount' => 'Amount',
            'payment_method' => 'Payment Method',
            'transaction_id' => 'Transaction ID',
            'status' => 'Status'
        ]
    ]

];

$table = $_GET['table'] ?? 'destinations';

if (!isset($config[$table])) {
    http_response_code(404);
    exit('Unknown management table.');
}

$meta = $config[$table];
$error = '';


// POST ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        verify_csrf();

        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);


        // DELETE RECORD
        if ($action === 'delete') {

            if ($table === 'users' && $id === (int)$_SESSION['user_id']) {
                throw new RuntimeException('You cannot delete your own account.');
            }

            $s = $db->prepare("DELETE FROM `$table` WHERE id = ?");
            $s->execute([$id]);

            flash('Record deleted.');

            redirect('manage.php?table=' . $table);
        }


        // UPDATE BOOKING STATUS
        if ($action === 'status' && $table === 'bookings') {

            $allowedStatuses = [
                'Pending',
                'Approved',
                'Cancelled',
                'Completed'
            ];

            $status = $_POST['status'] ?? '';

            if (!in_array($status, $allowedStatuses, true)) {
                throw new RuntimeException('Invalid booking status.');
            }

            $s = $db->prepare("
                UPDATE bookings
                SET status = ?
                WHERE id = ?
            ");

            $s->execute([$status, $id]);

            flash('Booking status updated.');

            redirect('manage.php?table=bookings');
        }


        // SAVE RECORD
        if ($action === 'save') {

            $fields = $meta['fields'];
            $data = [];

            foreach ($fields as $f => $label) {
                $data[$f] = trim($_POST[$f] ?? '');
            }


            // PAYMENT VALIDATION
            if ($table === 'payments') {

                $bookingId = (int)($data['booking_id'] ?? 0);
                $amount = (float)($data['amount'] ?? 0);

                if ($bookingId <= 0) {
                    throw new RuntimeException('Please select a valid booking.');
                }

                if ($amount <= 0) {
                    throw new RuntimeException('Payment amount must be greater than zero.');
                }

                $check = $db->prepare("
                    SELECT id
                    FROM bookings
                    WHERE id = ?
                ");

                $check->execute([$bookingId]);

                if (!$check->fetch()) {
                    throw new RuntimeException('Selected booking does not exist.');
                }

                $data['booking_id'] = $bookingId;
                $data['amount'] = $amount;

                $allowedPaymentStatuses = [
                    'Pending',
                    'Paid',
                    'Failed'
                ];

                if (!in_array($data['status'], $allowedPaymentStatuses, true)) {
                    throw new RuntimeException('Invalid payment status.');
                }
            }


            // NEW USER
            if ($table === 'users' && $id === 0) {

                $data['role_id'] = (int)$data['role_id'];

                $password = $_POST['password'] ?? '';

                if (strlen($password) < 8) {
                    throw new RuntimeException('Password must be at least 8 characters.');
                }

                $data['password'] = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );
            }


            // UPDATE EXISTING RECORD
            if ($id > 0) {

                $sets = [];
                $values = [];

                foreach ($data as $field => $value) {

                    $sets[] = "`$field` = ?";
                    $values[] = $value;
                }


                // OPTIONAL USER PASSWORD UPDATE
                if ($table === 'users' && !empty($_POST['password'])) {

                    if (strlen($_POST['password']) < 8) {
                        throw new RuntimeException('Password must be at least 8 characters.');
                    }

                    $sets[] = 'password = ?';

                    $values[] = password_hash(
                        $_POST['password'],
                        PASSWORD_DEFAULT
                    );
                }

                $values[] = $id;

                $sql = "
                    UPDATE `$table`
                    SET " . implode(', ', $sets) . "
                    WHERE id = ?
                ";

                $s = $db->prepare($sql);
                $s->execute($values);

            } else {

                // INSERT NEW RECORD

                $columns = array_keys($data);

                $placeholders = array_fill(
                    0,
                    count($columns),
                    '?'
                );

                $sql = "
                    INSERT INTO `$table`
                    (`" . implode('`,`', $columns) . "`)
                    VALUES (" . implode(',', $placeholders) . ")
                ";

                $s = $db->prepare($sql);
                $s->execute(array_values($data));
            }

            flash('Record saved successfully.');

            redirect('manage.php?table=' . $table);
        }

    } catch (Throwable $e) {

        $error = $e->getMessage();
    }
}


// EDIT RECORD
$edit = null;

if (isset($_GET['edit'])) {

    $s = $db->prepare("
        SELECT *
        FROM `$table`
        WHERE id = ?
    ");

    $s->execute([(int)$_GET['edit']]);

    $edit = $s->fetch();

    if (!$edit) {
        $error = 'Record not found.';
    }
}


// GET ALL RECORDS
$rows = $db->query("
    SELECT *
    FROM `$table`
    ORDER BY id DESC
    LIMIT 200
")->fetchAll();


include __DIR__ . '/../app/header.php';
?>

<main class="container">

    <p>
        <a href="<?= BASE_URL ?>/admin.php">
            ← Admin Dashboard
        </a>
    </p>

    <h1><?= e($meta['title']) ?> Management</h1>


    <?php if ($error): ?>

        <p class="flash error">
            <?= e($error) ?>
        </p>

    <?php endif; ?>


    <?php if ($table !== 'bookings'): ?>

        <div class="panel" style="padding:20px;margin:18px 0">

            <h2>
                <?= $edit ? 'Edit' : 'Add' ?>
                <?= e($meta['title']) ?>
            </h2>


            <form method="post">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e(csrf_token()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="save"
                >

                <input
                    type="hidden"
                    name="id"
                    value="<?= e($edit['id'] ?? 0) ?>"
                >


                <div class="grid">

                    <?php foreach ($meta['fields'] as $f => $label): ?>

                        <div class="field">

                            <label><?= e($label) ?></label>


                            <?php if ($f === 'booking_id' && $table === 'payments'): ?>

                                <?php
                                $bookingList = $db->query("
                                    SELECT id, booking_code, total_amount
                                    FROM bookings
                                    ORDER BY id DESC
                                ")->fetchAll();
                                ?>

                                <select name="booking_id" required>

                                    <option value="">
                                        Select Booking
                                    </option>

                                    <?php foreach ($bookingList as $booking): ?>

                                        <option
                                            value="<?= (int)$booking['id'] ?>"
                                            <?= ((int)($edit['booking_id'] ?? 0) === (int)$booking['id']) ? 'selected' : '' ?>
                                        >

                                            <?= e($booking['booking_code']) ?>

                                            - Booking ID:
                                            <?= (int)$booking['id'] ?>

                                            - ৳<?= e($booking['total_amount']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>


                            <?php elseif ($f === 'status' && $table === 'payments'): ?>

                                <select name="status" required>

                                    <?php
                                    $paymentStatuses = [
                                        'Pending',
                                        'Paid',
                                        'Failed'
                                    ];

                                    $currentStatus = $edit['status'] ?? 'Pending';
                                    ?>

                                    <?php foreach ($paymentStatuses as $status): ?>

                                        <option
                                            value="<?= e($status) ?>"
                                            <?= $currentStatus === $status ? 'selected' : '' ?>
                                        >
                                            <?= e($status) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>


                            <?php elseif (
                                $f === 'description' ||
                                $f === 'comment' ||
                                $f === 'message' ||
                                $f === 'address'
                            ): ?>

                                <textarea
                                    name="<?= e($f) ?>"
                                ><?= e($edit[$f] ?? '') ?></textarea>


                            <?php else: ?>

                                <input
                                    name="<?= e($f) ?>"
                                    value="<?= e($edit[$f] ?? '') ?>"
                                    <?= in_array($f, [
                                        'price',
                                        'price_per_night',
                                        'discount_value',
                                        'available_seats',
                                        'capacity',
                                        'rating',
                                        'destination_id',
                                        'category_id',
                                        'role_id',
                                        'hotel_id',
                                        'user_id',
                                        'package_id',
                                        'booking_id',
                                        'amount'
                                    ]) ? 'type="number" step="any"' : 'type="text"' ?>
                                    required
                                >

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>


                    <?php if ($table === 'users'): ?>

                        <div class="field">

                            <label>
                                Password (new user or optional reset)
                            </label>

                            <input
                                type="password"
                                name="password"
                                minlength="8"
                                <?= !$edit ? 'required' : '' ?>
                            >

                        </div>

                    <?php endif; ?>

                </div>


                <button class="btn" type="submit">
                    Save
                </button>

            </form>

        </div>

    <?php endif; ?>


    <div class="table-wrap">

        <table class="data">

            <tr>

                <?php foreach (array_keys($rows[0] ?? ['id' => '']) as $col): ?>

                    <th><?= e($col) ?></th>

                <?php endforeach; ?>

                <th>Actions</th>

            </tr>


            <?php foreach ($rows as $r): ?>

                <tr>

                    <?php foreach ($r as $v): ?>

                        <td>
                            <?= e(mb_strimwidth((string)$v, 0, 55, '…')) ?>
                        </td>

                    <?php endforeach; ?>


                    <td class="actions">

                        <?php if ($table !== 'bookings'): ?>

                            <a href="?table=<?= e($table) ?>&edit=<?= (int)$r['id'] ?>">
                                Edit
                            </a>

                        <?php endif; ?>


                        <form
                            method="post"
                            onsubmit="return confirm('Delete this record?')"
                        >

                            <input
                                type="hidden"
                                name="csrf"
                                value="<?= e(csrf_token()) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="delete"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int)$r['id'] ?>"
                            >

                            <button class="btn btn-small" type="submit">
                                Delete
                            </button>

                        </form>


                        <?php if ($table === 'bookings'): ?>

                            <form method="post">

                                <input
                                    type="hidden"
                                    name="csrf"
                                    value="<?= e(csrf_token()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="status"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int)$r['id'] ?>"
                                >

                                <select name="status">

                                    <option>Pending</option>
                                    <option>Approved</option>
                                    <option>Cancelled</option>
                                    <option>Completed</option>

                                </select>

                                <button class="btn btn-small" type="submit">
                                    Update
                                </button>

                            </form>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>

</main>

<?php include __DIR__ . '/../app/footer.php'; ?>
