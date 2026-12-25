<?php require_once 'api/db_connect.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Our Team - SparkleClean</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet" />
</head>

<body>
    <?php include 'header.php'; ?>
    <main class="container section">
        <h1 class="page-title">Meet Our Professional Team</h1>
        <?php
        if (($_GET['status'] ?? '') === 'success') {
            echo '<div class="alert alert-success">Thank you! Your rating has been saved.</div>';
        } elseif (($_GET['status'] ?? '') === 'invalid') {
            echo '<div class="alert alert-danger">Please choose a rating from 1 to 5 stars.</div>';
        }
        ?>
        <div class="grid-3">
            <?php
            // Fetch all active workers from the database
            $sql = "SELECT w.id, w.full_name, w.specialty, w.bio, w.photo_url, AVG(r.rating) AS average, COUNT(r.id) AS votes
                    FROM workers w LEFT JOIN ratings r ON r.worker_id = w.id
                    WHERE w.is_active = TRUE GROUP BY w.id ORDER BY w.id";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                while ($worker = $result->fetch_assoc()) {
                    echo '<div class="worker-card">';
                    echo '    <img src="' . htmlspecialchars($worker['photo_url']) . '" alt="Photo of ' . htmlspecialchars($worker['full_name']) . '">';
                    echo '    <h3>' . htmlspecialchars($worker['full_name']) . '</h3>';
                    echo '    <h4>' . htmlspecialchars($worker['specialty']) . '</h4>';
                    echo '    <p>' . htmlspecialchars($worker['bio']) . '</p>';
                    echo '    <p class="worker-rating">' . ($worker['votes']
                        ? '★ ' . number_format($worker['average'], 1) . ' (' . $worker['votes'] . ($worker['votes'] == 1 ? ' rating)' : ' ratings)')
                        : 'No ratings yet') . '</p>';
                    if (isset($_SESSION['client_id'])) {
                        echo '    <form action="ratings.php" method="POST" class="rate-form">' . csrf_field();
                        echo '        <input type="hidden" name="worker_id" value="' . $worker['id'] . '">';
                        echo '        <select name="rating" aria-label="Rate ' . htmlspecialchars($worker['full_name']) . '" required><option value="">Rate...</option>';
                        for ($stars = 5; $stars >= 1; $stars--) {
                            echo '<option value="' . $stars . '">' . str_repeat('★', $stars) . '</option>';
                        }
                        echo '</select> <button type="submit" class="btn-secondary small-btn">Save</button></form>';
                    }
                    echo '</div>';
                }
            } else {
                echo "<p>Our team information is currently being updated.</p>";
            }
            ?>
        </div>
    </main>
    <footer class="main-footer">
        <div class="container">
            <p>&copy; <?php echo date("Y"); ?> SparkleClean Services. All rights reserved.</p>
        </div>
    </footer>
</body>

</html>