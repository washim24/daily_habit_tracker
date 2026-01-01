<?php 
include 'config.php';

// Set timezone to India (IST)
date_default_timezone_set('Asia/Kolkata');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Log</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0; padding: 0;
            min-height: 100vh;
            display: flex; justify-content: center; align-items: center;
        }
        .box {
            background: white;
            width: 90%; max-width: 500px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        header {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white; padding: 30px; text-align: center;
        }
        h1 { margin: 0; font-size: 28px; }
        .date { padding: 20px; text-align: center; background: #f0f0f0; }
        input[type="date"] { padding: 12px; font-size: 18px; border-radius: 10px; border: 2px solid #ccc; width: 80%; }
        .list { padding: 20px; }
        .item {
            background: #f8f9fa; padding: 18px; margin-bottom: 12px;
            border-radius: 12px; display: flex; align-items: center;
        }
        .item input[type="checkbox"] {
            width: 26px; height: 26px; margin-right: 15px;
        }
        .emoji { font-size: 30px; margin-right: 12px; }
        .name { font-size: 18px; flex: 1; }
        textarea {
            width: 100%; padding: 10px; margin-top: 10px;
            border-radius: 10px; border: 1px solid #ccc;
            display: none; font-size: 16px;
        }
        .save-btn {
            padding: 20px; text-align: center; background: #f0f0f0;
        }
        button {
            background: #667eea; color: white; border: none;
            padding: 15px 40px; font-size: 18px; border-radius: 12px;
            cursor: pointer;
        }
        .links {
            padding: 20px; text-align: center; background: #f0f0f0;
        }
        .links a { color: #667eea; text-decoration: none; margin: 0 15px; font-weight: bold; }
    </style>
</head>
<body>

<div class="box">
    <header>
        <h1>Daily Habits</h1>
        <p>Check what you did today (IST)</p>
    </header>

    <!-- Choose Date -->
    <form method="GET" class="date">
        <input type="date" name="date" value="<?php echo $_GET['date'] ?? date('Y-m-d'); ?>" onchange="this.form.submit()">
    </form>

    <?php
    // Get selected date (today in IST if none chosen)
    $selected_date = $_GET['date'] ?? date('Y-m-d');

    // Save data when form submitted
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $date = $_POST['date'];

        // Loop through all habits
        $habits_result = $conn->query("SELECT id FROM habits");
        while ($h = $habits_result->fetch_assoc()) {
            $habit_id = $h['id'];
            $completed = isset($_POST['done'][$habit_id]) ? 1 : 0;
            $notes = $conn->real_escape_string($_POST['note'][$habit_id] ?? '');

            if ($completed) {
                // Save or update log
                $conn->query("REPLACE INTO logs (log_date, habit_id, completed, notes) 
                              VALUES ('$date', $habit_id, 1, '$notes')");
            } else {
                // Remove log if unchecked
                $conn->query("DELETE FROM logs WHERE log_date='$date' AND habit_id=$habit_id");
            }
        }

        // Go back to same date after saving
        header("Location: daily_log.php?date=$date");
        exit;
    }
    ?>

    <form method="POST">
        <input type="hidden" name="date" value="<?php echo $selected_date; ?>">

        <div class="list">
            <?php
            $result = $conn->query("SELECT * FROM habits");
            if ($result->num_rows == 0) {
                echo "<p style='text-align:center; color:#888;'>No habits yet. Add them in <a href='habits.php'>Manage Habits</a></p>";
            }

            while ($habit = $result->fetch_assoc()) {
                $habit_id = $habit['id'];

                // Check if this habit was done on selected date
                $log_result = $conn->query("SELECT completed, notes FROM logs WHERE log_date='$selected_date' AND habit_id=$habit_id");
                $log = $log_result->fetch_assoc();

                $checked = $log && $log['completed'] ? 'checked' : '';
                $notes = $log ? $log['notes'] : '';
                $show_textarea = $checked ? 'block' : 'none';

                echo "<div class='item'>
                        <input type='checkbox' name='done[$habit_id]' $checked onchange='showNote(this)'>
                        <div class='emoji'>{$habit['emoji']}</div>
                        <div class='name'>{$habit['name']}</div>
                      </div>
                      <textarea name='note[$habit_id]' placeholder='Add notes (optional)' style='display:$show_textarea;'>$notes</textarea>";
            }
            ?>
        </div>

        <div class="save-btn">
            <button type="submit">Save Today</button>
        </div>
    </form>

    <div class="links">
        <a href="habits.php">Manage Habits</a>
        <a href="dashboard.php">Dashboard</a>
    </div>
</div>

<script>
    function showNote(checkbox) {
        const textarea = checkbox.parentElement.nextElementSibling;
        if (textarea && textarea.tagName === 'TEXTAREA') {
            textarea.style.display = checkbox.checked ? 'block' : 'none';
        }
    }
</script>

</body>
</html>