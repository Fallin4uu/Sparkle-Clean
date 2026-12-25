<?php
require_once 'api/db_connect.php';
// Security check: If admin is not logged in, redirect to login page.
if (!is_admin()) {
    redirect("admin_login.php");
}

// Fetch all clients with pending NID verification
$sql = "SELECT id, full_name, nid_number, nid_front_url, nid_back_url FROM clients WHERE nid_verified = FALSE AND nid_front_url IS NOT NULL AND nid_back_url IS NOT NULL";
$pending_clients = $conn->query($sql);

$appointments = $conn->query("SELECT a.id, a.appointment_date, a.address, a.notes, a.status, c.full_name, c.phone_number, s.service_name
    FROM appointments a JOIN clients c ON c.id = a.client_id JOIN services s ON s.id = a.service_id
    ORDER BY FIELD(a.status, 'Pending', 'Confirmed', 'Completed', 'Cancelled'), a.appointment_date LIMIT 200");
$contact_messages = $conn->query("SELECT id, full_name, email, message, submitted_at, is_read FROM contact_messages ORDER BY is_read, submitted_at DESC LIMIT 100");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Dashboard - SparkleClean</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet" />
</head>

<body>
    <header class="main-header">
        <div class="container">
            <h1>SparkleClean - Admin Panel</h1>
            <nav>
                <ul>
                    <li><a href="#appointments">Appointments</a></li>
                    <li><a href="#messages">Messages</a></li>
                    <li><a href="api/logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container section">
        <h1 class="page-title">Pending NID Verifications</h1>

        <?php
        if (isset($_GET['status'])) {
            if ($_GET['status'] == 'success') {
                echo '<div class="alert alert-success">Saved.</div>';
            } elseif ($_GET['status'] == 'password_error') {
                echo '<div class="alert alert-danger">Password not changed. Check your current password and use at least 8 characters for the new one.</div>';
            } else {
                echo '<div class="alert alert-danger">An error occurred. Please try again.</div>';
            }
        }
        ?>

        <div class="admin-table-container">
            <?php if ($pending_clients->num_rows > 0): ?>
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Client Name</th>
                            <th>NID Number</th>
                            <th>NID Images</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($client = $pending_clients->fetch_assoc()): ?>
                            <tr>
                                <td data-label="Client Name"><?php echo htmlspecialchars($client['full_name']); ?></td>
                                <td data-label="NID Number"><?php echo htmlspecialchars($client['nid_number']); ?></td>
                                <td data-label="NID Images">
                                    <a href="api/nid_image.php?client=<?php echo $client['id']; ?>&amp;side=front" target="_blank"
                                        class="btn-secondary small-btn">View Front</a>
                                    <a href="api/nid_image.php?client=<?php echo $client['id']; ?>&amp;side=back" target="_blank"
                                        class="btn-secondary small-btn">View Back</a>
                                </td>
                                <td data-label="Action">
                                    <form action="api/admin_verify_handler.php" method="POST" style="display: inline;">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="client_id" value="<?php echo $client['id']; ?>">
                                        <button type="submit" name="action" value="approve"
                                            class="btn-success small-btn">Approve</button>
                                    </form>
                                    <form action="api/admin_verify_handler.php" method="POST" style="display: inline;">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="client_id" value="<?php echo $client['id']; ?>">
                                        <button type="submit" name="action" value="reject"
                                            class="btn-danger small-btn">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>There are no pending NID verifications at this time.</p>
            <?php endif; ?>
        </div>

        <h2 class="page-title" id="appointments">Appointments</h2>
        <div class="admin-table-container">
            <?php if ($appointments->num_rows > 0): ?>
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Service</th>
                            <th>Date &amp; Time</th>
                            <th>Address</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($appt = $appointments->fetch_assoc()): ?>
                            <tr>
                                <td data-label="Client"><?php echo h($appt['full_name']); ?><br><?php echo h($appt['phone_number']); ?></td>
                                <td data-label="Service"><?php echo h($appt['service_name']); ?></td>
                                <td data-label="Date"><?php echo date("F j, Y, g:i a", strtotime($appt['appointment_date'])); ?></td>
                                <td data-label="Address"><?php echo nl2br(h($appt['address'])); ?>
                                    <?php if ($appt['notes']): ?><br><em><?php echo nl2br(h($appt['notes'])); ?></em><?php endif; ?>
                                </td>
                                <td data-label="Status">
                                    <form action="api/admin_update.php" method="POST">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="appointment">
                                        <input type="hidden" name="id" value="<?php echo $appt['id']; ?>">
                                        <select name="appointment_status" aria-label="Status">
                                            <?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $status): ?>
                                                <option<?php echo $status === $appt['status'] ? ' selected' : ''; ?>><?php echo $status; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn-success small-btn">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No appointments yet.</p>
            <?php endif; ?>
        </div>

        <h2 class="page-title" id="messages">Contact Messages</h2>
        <div class="admin-table-container">
            <?php if ($contact_messages->num_rows > 0): ?>
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>From</th>
                            <th>Message</th>
                            <th>Sent</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($message = $contact_messages->fetch_assoc()): ?>
                            <tr>
                                <td data-label="From"><?php echo h($message['full_name']); ?><br><a href="mailto:<?php echo h($message['email']); ?>"><?php echo h($message['email']); ?></a></td>
                                <td data-label="Message"><?php echo nl2br(h($message['message'])); ?></td>
                                <td data-label="Sent"><?php echo date("F j, Y", strtotime($message['submitted_at'])); ?></td>
                                <td data-label="Action">
                                    <?php if ($message['is_read']): ?>
                                        Read
                                    <?php else: ?>
                                        <form action="api/admin_update.php" method="POST">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="message_read">
                                            <input type="hidden" name="id" value="<?php echo $message['id']; ?>">
                                            <button type="submit" class="btn-secondary small-btn">Mark as read</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No messages yet.</p>
            <?php endif; ?>
        </div>

        <div class="form-container auth-form" id="password">
            <h2>Change Admin Password</h2>
            <form action="api/admin_update.php" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="password">
                <div class="input-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                </div>
                <div class="input-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" minlength="8" autocomplete="new-password" required>
                </div>
                <button type="submit" class="btn-primary">Change Password</button>
            </form>
        </div>
    </main>
</body>

</html>