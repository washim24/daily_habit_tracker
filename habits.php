<?php
include 'config.php';

// === ALL ACTIONS HAPPEN HERE AT THE TOP (NO HTML YET) ===

// Save or Update Habit
if (isset($_POST['save_habit'])) {
    $id = (int)($_POST['id'] ?? 0);
    $name = $conn->real_escape_string($_POST['name']);
    $emoji = $conn->real_escape_string($_POST['emoji']);

    if ($id > 0) {
        $conn->query("UPDATE habits SET name='$name', emoji='$emoji' WHERE id=$id");
    } else {
        $conn->query("INSERT INTO habits (name, emoji) VALUES ('$name', '$emoji')");
    }
    header("Location: habits.php");
    exit; // Stop script after redirect
}

// Delete Habit
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM habits WHERE id=$id");
    header("Location: habits.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Habits</title>
    <!-- Lightweight Animation Library: Animate.css (CDN) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        :root {
            --primary: #4facfe;
            --secondary: #00f2fe;
            --accent: #667eea;
            --bg-light: #f8f9fa;
            --text-dark: #333;
            --text-light: #fff;
            --shadow: rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            color: var(--text-dark);
        }

        .box {
            background: var(--text-light);
            width: 100%;
            max-width: 800px;
            border-radius: 20px;
            box-shadow: 0 15px 35px var(--shadow);
            overflow: hidden;
            animation: fadeInUp 0.6s ease-out;
        }

        header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: var(--text-light);
            padding: 40px 20px;
            text-align: center;
        }

        h1 {
            margin: 0;
            font-size: 32px;
            letter-spacing: 1px;
        }

        .form {
            padding: 30px 20px;
        }

        input {
            width: 100%;
            padding: 14px;
            margin: 12px 0;
            border-radius: 10px;
            border: 1px solid #ddd;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        input:focus {
            border-color: var(--accent);
            outline: none;
        }

        button {
            background: var(--accent);
            color: var(--text-light);
            border: none;
            padding: 16px;
            width: 100%;
            font-size: 18px;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        button:hover {
            background: #5a6fd8;
            transform: translateY(-2px);
        }

        .list {
            padding: 20px;
        }

        .item {
            background: var(--bg-light);
            padding: 18px;
            margin-bottom: 15px;
            border-radius: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 10px var(--shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            animation: fadeIn 0.5s ease-in-out;
        }

        .item:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px var(--shadow);
        }

        .item span {
            font-size: 18px;
            font-weight: 500;
        }

        .item a {
            color: var(--accent);
            text-decoration: none;
            margin-left: 15px;
            font-weight: bold;
            transition: color 0.3s ease;
        }

        .item a:hover {
            color: #5a6fd8;
        }

        .links {
            padding: 25px;
            text-align: center;
            background: var(--bg-light);
        }

        .links a {
            color: var(--accent);
            text-decoration: none;
            margin: 0 20px;
            font-weight: bold;
            font-size: 16px;
            transition: color 0.3s ease;
        }

        .links a:hover {
            color: #5a6fd8;
        }

        /* Responsive Design for Mobile/Tablet */
        @media (max-width: 768px) {
            h1 { font-size: 28px; }
            .form, .list { padding: 20px 15px; }
            .item { flex-direction: column; text-align: center; gap: 10px; }
            .item div { margin-top: 10px; }
            .links a { display: block; margin: 10px 0; }
        }

        @media (max-width: 480px) {
            body { padding: 10px; }
            h1 { font-size: 24px; }
            input, button { font-size: 16px; }
        }

        /* Keyframe Animations (built-in, no extra library needed beyond Animate.css) */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div class="box animate__animated animate__fadeInUp">
    <header class="animate__animated animate__fadeIn">
        <h1>Manage Habits</h1>
        <p>Add or edit your daily habits</p>
    </header>

    <div class="form animate__animated animate__fadeIn">
        <form method="POST">
            <input type="hidden" name="id" id="edit-id" value="">
            <input type="text" name="name" id="habit-name" placeholder="Habit name (e.g. Wake up at 6AM)" required>
            <input type="text" name="emoji" id="habit-emoji" placeholder="Emoji (e.g. ☀️)" maxlength="10">
            <button type="submit" name="save_habit">Save Habit</button>
        </form>
    </div>

    <div class="list">
        <?php
        $result = $conn->query("SELECT * FROM habits ORDER BY id");
        if ($result->num_rows == 0) {
            echo "<p style='text-align:center; color:#888; animation: fadeIn 0.5s ease;'>No habits yet. Add one above!</p>";
        } else {
            $delay = 0.1; // Staggered animation for list items
            while ($row = $result->fetch_assoc()) {
                echo "<div class='item animate__animated animate__fadeIn' style='animation-delay: {$delay}s;'>
                        <span>{$row['emoji']} {$row['name']}</span>
                        <div>
                            <a href='#' onclick='editHabit({$row['id']}, \"{$row['name']}\", \"{$row['emoji']}\")'>Edit</a>
                            <a href='?delete={$row['id']}' onclick='return confirm(\"Delete this habit?\")'>Delete</a>
                        </div>
                      </div>";
                $delay += 0.1; // Increase delay for next item
            }
        }
        ?>
    </div>

    <div class="links animate__animated animate__fadeIn">
        <a href="daily_log.php">Daily Log</a>
        <a href="dashboard.php">Dashboard</a>
    </div>
</div>

<script>
    function editHabit(id, name, emoji) {
        document.getElementById('edit-id').value = id;
        document.getElementById('habit-name').value = name;
        document.getElementById('habit-emoji').value = emoji;
    }
</script>

</body>
</html>