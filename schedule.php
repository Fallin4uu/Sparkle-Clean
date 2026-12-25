<?php require_once 'api/db_connect.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Schedule a Cleaning - SparkleClean</title>
  <link rel="stylesheet" href="style.css" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet" />
</head>

<body>
    <?php include 'header.php'; ?>

  <main class="container section">
    <h1 class="page-title">Book Your Cleaning Appointment</h1>
    <div class="form-container">
      <?php
      $errors = [
        'validation_error' => 'Please choose a service and enter the address.',
        'bad_date' => 'Please choose a date and time in the future.',
      ];
      if (isset($errors[$_GET['status'] ?? ''])) {
        echo '<div class="alert alert-danger">' . $errors[$_GET['status']] . '</div>';
      }
      $verified = false;
      if (isset($_SESSION['client_id'])) {
        $stmt = $conn->prepare("SELECT nid_verified FROM clients WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['client_id']);
        $stmt->execute();
        $verified = !empty($stmt->get_result()->fetch_assoc()['nid_verified']);
      }
      ?>
      <?php if (isset($_SESSION['client_id']) && !$verified): ?>
        <p>We need to verify your National ID before your first booking. Please upload it, or check its status, on your <a
            href="dashboard.php">dashboard</a>.</p>
      <?php elseif ($verified): ?>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['client_name']); ?>! Fill out the form below to request an
          appointment. We will contact you to confirm.</p>
        <form action="api/schedule_appointment.php" method="POST">
<?php echo csrf_field(); ?>
          <div class="input-group">
            <label for="service">Select Service</label>
            <select id="service" name="service_id" required>
              <option value="">-- Choose a service --</option>
              <?php
              $result = $conn->query("SELECT id, service_name FROM services ORDER BY service_name");
              while ($service = $result->fetch_assoc()) {
                $selected = (int) ($_GET['service'] ?? 0) === (int) $service['id'] ? ' selected' : '';
                echo '<option value="' . $service['id'] . '"' . $selected . '>' . h($service['service_name']) . '</option>';
              }
              ?>
            </select>
          </div>
          <div class="input-group">
            <label for="date">Preferred Date & Time</label>
            <input type="datetime-local" id="date" name="appointment_date" min="<?php echo date('Y-m-d\TH:i'); ?>" required>
          </div>
          <div class="input-group">
            <label for="address">Cleaning Address</label>
            <textarea id="address" name="address" rows="3" required
              placeholder="Enter the full address for the cleaning service..."></textarea>
          </div>
          <div class="input-group">
            <label for="notes">Additional Notes</label>
            <textarea id="notes" name="notes" rows="4"
              placeholder="Any special instructions? (e.g., pets in the home, specific areas to focus on)"></textarea>
          </div>
          <button type="submit" class="btn-primary">Request Appointment</button>
        </form>
      <?php else: ?>
        <p>You must be <a href="login.php">logged in</a> to schedule a cleaning service. Please log in or <a
            href="registration.php">create an account</a>.</p>
      <?php endif; ?>
    </div>
  </main>

  <footer class="main-footer">
    <div class="container">
      <p>&copy; <?php echo date("Y"); ?> SparkleClean Services. All rights reserved.</p>
    </div>
  </footer>
</body>

</html>