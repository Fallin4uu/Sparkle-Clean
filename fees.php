<?php require_once 'api/db_connect.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Our Fees - SparkleClean</title>
  <link rel="stylesheet" href="style.css" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet" />
</head>

<body>
    <?php include 'header.php'; ?>

  <main class="container section">
    <h1 class="page-title">Our Pricing</h1>
    <p class="page-subtitle">Transparent pricing for our professional cleaning services. Custom quotes are available for
      large commercial spaces.</p>
    <table class="fees-table">
      <thead>
        <tr>
          <th>Service</th>
          <th>Description</th>
          <th>Starting Fee</th>
        </tr>
      </thead>
      <tbody>
        <?php
                    $result = $conn->query("SELECT service_name, description, base_fee FROM services ORDER BY base_fee");
                    while($service = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td data-label='Service'><strong>" . htmlspecialchars($service['service_name']) . "</strong></td>";
                        echo "<td data-label='Description'>" . htmlspecialchars($service['description']) . "</td>";
                        echo "<td data-label='Starting Fee'>৳" . number_format($service['base_fee'], 2) . "</td>";
                        echo "</tr>";
                    }
                ?>
      </tbody>
    </table>
  </main>
  <footer class="main-footer">
    <div class="container">
      <p>&copy;
        <?php echo date("Y"); ?> SparkleClean Services. All rights reserved.
      </p>
    </div>
  </footer>
</body>

</html>