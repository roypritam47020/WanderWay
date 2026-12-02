
<?php
require_once __DIR__ . '/../config/app.php';

require_login();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $pid = (int)($_POST['package_id'] ?? 0);
    $persons = (int)($_POST['total_persons'] ?? 0);
    $date = trim($_POST['travel_date'] ?? '');
    $request = trim($_POST['special_request'] ?? '');

    try {
        if ($pid <= 0 || $persons <= 0 || empty($date)) {
            throw new RuntimeException('Please fill in all required fields.');
        }

        // Validate date format
        $travelDate = DateTime::createFromFormat('Y-m-d', $date);

        if (!$travelDate || $travelDate->format('Y-m-d') !== $date) {
            throw new RuntimeException('Invalid travel date.');
        }

        $db->beginTransaction();

        // Lock selected package
        $stmt = $db->prepare(
            "SELECT * FROM packages WHERE id = ? FOR UPDATE"
        );

        $stmt->execute([$pid]);
        $package = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$package) {
            throw new RuntimeException('Selected package not found.');
        }

        if (strtolower(trim($package['status'])) !== 'active') {
            throw new RuntimeException('This package is not active.');
        }

        if ($persons > (int)$package['available_seats']) {
            throw new RuntimeException('Not enough seats available.');
        }

        if (
            empty($package['start_date']) ||
            empty($package['end_date']) ||
            $package['start_date'] === '0000-00-00' ||
            $package['end_date'] === '0000-00-00'
        ) {
            throw new RuntimeException('Package travel dates are not configured.');
        }

        if (
            $date < $package['start_date'] ||
            $date > $package['end_date']
        ) {
            throw new RuntimeException(
                'Please select a date between ' .
                $package['start_date'] . ' and ' .
                $package['end_date']
            );
        }

        // Generate booking code
        $code = 'WW' . date('ymd') .
                strtoupper(bin2hex(random_bytes(3)));

        $totalAmount = $persons * (float)$package['price'];

        // Save booking
        $insert = $db->prepare("
            INSERT INTO bookings (
                booking_code,
                user_id,
                package_id,
                coupon_id,
                booking_date,
                travel_date,
                total_persons,
                total_amount,
                status,
                special_request
            )
            VALUES (?, ?, ?, NULL, CURDATE(), ?, ?, ?, 'Pending', ?)
        ");

        $insert->execute([
            $code,
            $_SESSION['user_id'],
            $pid,
            $date,
            $persons,
            $totalAmount,
            $request
        ]);

        // Update available seats
        $update = $db->prepare("
            UPDATE packages
            SET available_seats = available_seats - ?
            WHERE id = ?
        ");

        $update->execute([$persons, $pid]);

        $db->commit();

        flash("Booking submitted successfully! Booking Code: $code");
        redirect('dashboard.php');

    } catch (Throwable $e) {

        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $error = $e->getMessage();
    }
}

// Get available packages
$stmt = $db->query("
    SELECT id, title, price, available_seats,
           start_date, end_date
    FROM packages
    WHERE LOWER(TRIM(status)) = 'active'
      AND available_seats > 0
    ORDER BY title
");

$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../app/header.php';
?>

<div class="form-wrap">

    <h1>Book a trip</h1>

    <?php if ($error): ?>
        <p class="flash error">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <?php if (!$packages): ?>

        <p>No available packages right now.</p>

    <?php else: ?>

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf_token()) ?>"
            >

            <div class="field">
                <label>Package</label>

                <select name="package_id" required>

                    <?php foreach ($packages as $p): ?>

                        <option
                            value="<?= (int)$p['id'] ?>"
                            <?= ((int)($_GET['package_id'] ?? 0) === (int)$p['id']) ? 'selected' : '' ?>
                        >
                            <?= e($p['title']) ?>
                            — ৳<?= e($p['price']) ?>
                            (<?= (int)$p['available_seats'] ?> seats)
                            | <?= e($p['start_date']) ?>
                            to <?= e($p['end_date']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="field">
                <label>Travel date</label>

                <input
                    type="date"
                    name="travel_date"
                    min="<?= e(min(array_column($packages, 'start_date'))) ?>"
                    max="<?= e(max(array_column($packages, 'end_date'))) ?>"
                    required
                >
            </div>

            <div class="field">
                <label>Number of persons</label>

                <input
                    type="number"
                    min="1"
                    name="total_persons"
                    value="1"
                    required
                >
            </div>

            <div class="field">
                <label>Special request</label>

                <textarea name="special_request"></textarea>
            </div>

            <button class="btn" type="submit">
                Submit Booking
            </button>

        </form>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../app/footer.php'; ?>
