<?php require_once 'api/db_connect.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Our Services - SparkleClean</title>
  <link rel="stylesheet" href="style.css" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet" />
</head>

<body>
    <?php include 'header.php'; ?>

  <main class="container section">
    <h1 class="page-title">Our Cleaning Services</h1>
    <div class="grid-3">
      <?php
                // Fetch all services from the database
                $sql = "SELECT id, service_name, description, icon_url FROM services";
                $result = $conn->query($sql);

                if ($result->num_rows > 0) {
                    while($service = $result->fetch_assoc()) {
                        echo '<article class="service-card-full">';
                        echo '    <img src="' . htmlspecialchars($service['icon_url']) . '" alt="" aria-hidden="true"/>';
                        echo '    <h3>' . htmlspecialchars($service['service_name']) . '</h3>';
                        echo '    <p>' . htmlspecialchars($service['description']) . '</p>';
                        echo '    <a href="schedule.php?service=' . $service['id'] . '" class="btn-secondary">Book Now</a>';
                        echo '</article>';
                    }
                } else {
                    echo "<p>No services are currently available.</p>";
                }
            ?>
    </div>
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